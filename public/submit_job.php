<?php
// public/submit_job.php
// Job create kore DB-r sitemap_jobs table-e insert kore

require __DIR__ . '/includes/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

// -------- 1. Input read + validate --------
$domain            = trim($_POST['domain'] ?? '');
$max_pages         = (int)($_POST['max_pages'] ?? 50);
$depth             = (int)($_POST['depth'] ?? 3); // future use, jodi table-e depth column boshano hoy
$changefreq        = $_POST['changefreq'] ?? 'none';
$default_priority  = $_POST['default_priority'] ?? '';
$modified_option   = $_POST['modified_option'] ?? 'none';
$modified_date_raw = trim($_POST['modified_date'] ?? '');
$include_lastmod   = !empty($_POST['include_lastmod']) ? 1 : 0;
$include_changefreq= !empty($_POST['include_changefreq']) ? 1 : 0;
$include_priority  = !empty($_POST['include_priority']) ? 1 : 0;

// domain validate
if (!filter_var($domain, FILTER_VALIDATE_URL)) {
    echo json_encode([
        'success' => false,
        'error'   => 'Please enter a full URL with http:// or https://'
    ]);
    exit;
}

$max_pages = max(1, min($max_pages, 5000));

// -------- 2. modified_date parse (-> YYYY-mm-dd or NULL) --------
$modified_date = null;
if ($modified_option === 'custom' && $modified_date_raw !== '') {
    $parts = preg_split('/[.\-\/]/', $modified_date_raw);
    if (count($parts) === 3) {
        $d = (int)$parts[0];
        $m = (int)$parts[1];
        $y = (int)$parts[2];
        if ($y < 100) { $tmp = $d; $d = $y; $y = $tmp; }
        if (checkdate($m, $d, $y)) {
            $modified_date = sprintf('%04d-%02d-%02d', $y, $m, $d);
        }
    }
}

// -------- 3. UUID v4 for job id --------
function uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$id   = uuid_v4();
$rate = 0.6;   // crawl rate (seconds between requests), future use

// default_priority decimal(2,1) -> string/NULL
$default_priority_db = ($default_priority === '') ? null : $default_priority;

// -------- 4. INSERT into sitemap_jobs --------
// NB: columns must match your table:
// id, domain, modified_option, modified_date, changefreq,
// default_priority, max_pages, status, rate,
// include_lastmod, include_changefreq, include_priority,
// crawled, discovered

$sql = "INSERT INTO sitemap_jobs
    (id, domain, modified_option, modified_date, changefreq,
     default_priority, max_pages, status, rate,
     include_lastmod, include_changefreq, include_priority,
     crawled, discovered)
VALUES (?, ?, ?, ?, ?, ?, ?, 'queued', ?, ?, ?, ?, 0, 0)";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    echo json_encode([
        'success' => false,
        'error'   => 'DB error: ' . $mysqli->error
    ]);
    exit;
}

// types: s s s s s d i d i i i
//        1 2 3 4 5 6 7 8 9 10 11
$stmt->bind_param(
    "sssssdidiii",
    $id,
    $domain,
    $modified_option,
    $modified_date,
    $changefreq,
    $default_priority_db,
    $max_pages,
    $rate,
    $include_lastmod,
    $include_changefreq,
    $include_priority
);

if (!$stmt->execute()) {
    echo json_encode([
        'success' => false,
        'error'   => 'DB error: ' . $stmt->error
    ]);
    $stmt->close();
    exit;
}
$stmt->close();

// -------- 5. Return job_id to frontend --------
echo json_encode([
    'success' => true,
    'job_id'  => $id
]);
