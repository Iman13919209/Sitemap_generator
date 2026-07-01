<?php
// worker.php  (run from CLI: php worker.php <job_id>)

if (php_sapi_name() !== 'cli') {
    die("Run this script from CLI only.\n");
}

$jobId = $argv[1] ?? '';
if ($jobId === '') {
    die("Usage: php worker.php <job_id>\n");
}

require __DIR__ . '/public/includes/db.php';

function wlog(string $msg): void {
    echo '[' . date('H:i:s') . "] $msg\n";
}

// ---- load job ----
$stmt = $mysqli->prepare("SELECT * FROM sitemap_jobs WHERE id = ?");
$stmt->bind_param("s", $jobId);
$stmt->execute();
$res = $stmt->get_result();
$job = $res->fetch_assoc();
$stmt->close();

if (!$job) {
    die("Job not found: {$jobId}\n");
}

if ($job['status'] !== 'queued') {
    wlog("Job {$jobId} status is '{$job['status']}', not queued. Exiting.");
    exit;
}

// mark running
$mysqli->query("
    UPDATE sitemap_jobs
    SET status='running', error=NULL, started_at=NOW(), crawled=0, discovered=0
    WHERE id='".$mysqli->real_escape_string($jobId)."'
");

// ---- helpers ----
function base_host(?string $host): string {
    $host = strtolower($host ?? '');
    if ($host === '') return '';
    if (strpos($host, 'www.') === 0) $host = substr($host, 4);
    $parts = explode('.', $host);
    if (count($parts) >= 3) {
        $host = $parts[count($parts)-2] . '.' . $parts[count($parts)-1];
    }
    return $host;
}

function url_to_absolute_simple(string $base, string $rel): ?string {
    $rel = trim($rel);
    if ($rel === '') return null;

    // already absolute
    if (parse_url($rel, PHP_URL_SCHEME)) return $rel;

    $lower = strtolower($rel);
    if (str_starts_with($lower, 'javascript:') ||
        str_starts_with($lower, 'mailto:') ||
        str_starts_with($lower, 'tel:')) {
        return null;
    }

    $parts = parse_url($base);
    if (empty($parts['scheme']) || empty($parts['host'])) return null;

    $scheme   = $parts['scheme'];
    $host     = $parts['host'];
    $port     = isset($parts['port']) ? ':' . $parts['port'] : '';
    $basePath = $parts['path'] ?? '/';

    // protocol-relative: //example.com/path
    if (strpos($rel, '//') === 0) {
        return $scheme . ':' . $rel;
    }

    // only query: ?page=2
    if ($rel[0] === '?') {
        $p = $basePath ?: '/';
        return $scheme . '://' . $host . $port . $p . $rel;
    }

    $relParts = parse_url($rel);
    $relPath  = $relParts['path'] ?? '';
    $relQuery = isset($relParts['query']) ? '?' . $relParts['query'] : '';

    if ($relPath === '') {
        $path = $basePath ?: '/';
    } elseif ($relPath[0] === '/') {
        $path = $relPath;
    } else {
        $dir  = preg_replace('#/[^/]*$#', '/', $basePath ?: '/');
        $path = $dir . $relPath;
    }

    // normalize ./ and ../
    $segments = explode('/', $path);
    $out = [];
    foreach ($segments as $seg) {
        if ($seg === '' || $seg === '.') continue;
        if ($seg === '..') { array_pop($out); continue; }
        $out[] = $seg;
    }
    $path = '/' . implode('/', $out);
    if ($path === '') $path = '/';

    return $scheme . '://' . $host . $port . $path . $relQuery;
}

function fetch_html_worker(string $url): ?string {
    // prefer cURL
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_USERAGENT      =>
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ' .
                'AppleWebKit/537.36 (KHTML, like Gecko) ' .
                'Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSLVERSION     => defined('CURL_SSLVERSION_TLSv1_2')
                                      ? CURL_SSLVERSION_TLSv1_2 : 0,
            CURLOPT_ENCODING       => '',
            CURLOPT_HEADER         => false,
            CURLOPT_HTTPHEADER     => [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9',
            ],
        ]);
        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            wlog("cURL error for {$url}: {$err}");
            curl_close($ch);
            return null;
        }
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) {
            wlog("HTTP {$code} for {$url}");
            return null;
        }
        return $body;
    }

    // fallback: file_get_contents
    if (!ini_get('allow_url_fopen')) {
        wlog("allow_url_fopen is OFF, cannot fetch {$url}");
        return null;
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'header'  => "User-Agent: Mozilla/5.0\r\n"
        ],
        'ssl'  => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        wlog("file_get_contents failed for {$url}");
        return null;
    }
    return $body;
}

// ---- run crawl ----
try {
    $domain = trim($job['domain'] ?? '');
    if ($domain === '') {
        throw new Exception('Job domain is empty');
    }
    if (!preg_match('#^https?://#i', $domain)) {
        $domain = 'https://' . $domain;
    }
    $domain = rtrim($domain, '/');

    // ----------- LIMIT SETTINGS -----------
    // DB থেকে যা আসে
    $max_pages = (int)($job['max_pages'] ?? 0);

    // যদি max_pages খুব ছোট হয় (অথবা 0) → 2000 ধরব
    // if ($max_pages < 1 || $max_pages < 10000) {
    //     $max_pages = 10000;
    // }

    // depth_limit = 0 মানে depth check অফ (unlimited depth)
    $depth_limit = 0;

    // time limit বন্ধ (চাইলে 600 দিলে 10 মিনিট হবে)
    $startTime = microtime(true);
    $maxSecs   = 0;
    // --------------------------------------

    $changefreq       = $job['changefreq'];
    $default_priority = $job['default_priority'];
    $modified_option  = $job['modified_option'];
    $modified_date    = $job['modified_date'];
    $include_lastmod  = (bool)$job['include_lastmod'];
    $include_changefreq = (bool)$job['include_changefreq'];
    $include_priority = (bool)$job['include_priority'];

    $rootHost = base_host(parse_url($domain, PHP_URL_HOST));
    $seen = [];
    $results = [];
    $queue = new SplQueue();
    $queue->enqueue([$domain, 0]);

    wlog("Crawling {$domain} (max_pages={$max_pages}, depth_limit=" . ($depth_limit ?: 'none') . ")");

    while (!$queue->isEmpty() && count($results) < $max_pages) {
        if ($maxSecs > 0 && (microtime(true) - $startTime) > $maxSecs) {
            wlog("Time limit reached, stopping crawl.");
            break;
        }

        [$url, $depth] = $queue->dequeue();

        // seen চেক আগে
        if (isset($seen[$url])) {
            continue;
        }

        // depth_limit > 0 হলে তবেই চেক করব
        if ($depth_limit > 0 && $depth > $depth_limit) {
            $seen[$url] = true;
            continue;
        }

        $uHost = parse_url($url, PHP_URL_HOST);
        if (base_host($uHost) !== $rootHost) {
            $seen[$url] = true;
            continue;
        }

        $html = fetch_html_worker($url);
        $seen[$url] = true;
        if ($html === null) {
            wlog("Fetch failed: {$url}");
            continue;
        }

        // lastmod
        $lastmod = null;
        if ($include_lastmod) {
            if ($modified_option === 'today') {
                $lastmod = gmdate('Y-m-d');
            } elseif ($modified_option === 'custom' && $modified_date) {
                $lastmod = $modified_date;
            }
        }

        $entry = [
            'loc'        => rtrim($url, '/'),
            'lastmod'    => $lastmod,
            'changefreq' => ($include_changefreq && $changefreq !== 'none') ? $changefreq : '',
            'priority'   => ($include_priority && $default_priority !== '') ? $default_priority : '',
        ];
        $results[] = $entry;

        $crawled    = count($results);
        $discovered = $crawled + $queue->count();
        $mysqli->query("
            UPDATE sitemap_jobs
            SET crawled={$crawled}, discovered={$discovered}
            WHERE id='".$mysqli->real_escape_string($jobId)."'
        ");

        // parse links
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        @$dom->loadHTML($html);
        libxml_clear_errors();

        $anchors = $dom->getElementsByTagName('a');
        foreach ($anchors as $a) {
            if (!($a instanceof DOMElement)) continue;
            $href = trim($a->getAttribute('href'));
            if ($href === '' || $href === '#') continue;

            $hrefNoHash = trim(preg_replace('/#.*/', '', $href));
            if ($hrefNoHash === '') continue;

            $abs = url_to_absolute_simple($url, $hrefNoHash);
            if (!$abs) continue;
            $abs = rtrim($abs, '/');

            $aHost = parse_url($abs, PHP_URL_HOST);
            if (base_host($aHost) !== $rootHost) continue;
            if (isset($seen[$abs])) continue;
            if (count($results) + $queue->count() >= $max_pages) continue;

            $queue->enqueue([$abs, $depth + 1]);
        }
    }

    // build XML
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->formatOutput = true;
    $urlset = $dom->createElement('urlset');
    $urlset->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $dom->appendChild($urlset);

    foreach ($results as $r) {
        $u = $dom->createElement('url');
        $loc = $dom->createElement('loc');
        $loc->appendChild($dom->createTextNode($r['loc']));
        $u->appendChild($loc);
        if (!empty($r['lastmod'])) {
            $u->appendChild($dom->createElement('lastmod', $r['lastmod']));
        }
        if (!empty($r['changefreq'])) {
            $u->appendChild($dom->createElement('changefreq', $r['changefreq']));
        }
        if (!empty($r['priority'])) {
            $u->appendChild($dom->createElement('priority', $r['priority']));
        }
        $urlset->appendChild($u);
    }

    $xml = $dom->saveXML();

    $dir = __DIR__ . '/public/files';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $filename = 'sitemap-' . date('Ymd-His') . '-' . $jobId . '.xml';
    file_put_contents($dir . '/' . $filename, $xml);

    $c = (int)count($results);
    $stmt = $mysqli->prepare("
        UPDATE sitemap_jobs
        SET status='done',
            result_file=?,
            crawled=?,
            discovered=?,
            finished_at=NOW()
        WHERE id=?
    ");
    $stmt->bind_param("siis", $filename, $c, $c, $jobId);
    $stmt->execute();
    $stmt->close();

    wlog("Job {$jobId} done. {$c} URLs, file={$filename}");

} catch (Throwable $e) {
    $msg = $mysqli->real_escape_string($e->getMessage());
    $mysqli->query("
        UPDATE sitemap_jobs
        SET status='failed', error='{$msg}', finished_at=NOW()
        WHERE id='".$mysqli->real_escape_string($jobId)."'
    ");
    wlog("Job {$jobId} FAILED: ".$e->getMessage());
    exit(1);
}
