<?php
// public/includes/functions.php

// Generate a UUID v4 (36 chars)
function generate_uuid_v4() {
    // PHP 7+
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // set version to 0100
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // set bits 6-7 to 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// Validate absolute http/https URL and block internal/private IPs (basic SSRF protection)
function is_valid_public_domain($url) {
    // Quick dev-mode: allow localhost and 127.0.0.1 for local testing
    // REMOVE or guard this in production!
    if (strpos($url, 'localhost') !== false || strpos($url, '127.0.0.1') !== false) {
        return true;
    }

    // original checks...
    $u = filter_var($url, FILTER_VALIDATE_URL);
    if (!$u) return false;
    $parts = parse_url($u);
    if (!in_array($parts['scheme'], ['http','https'])) return false;
    // keep DNS/private IP blocking if desired
    $host = $parts['host'];
    $records = dns_get_record($host, DNS_A + DNS_AAAA);
    if (!$records) return false;
    foreach ($records as $rec) {
        $ip = $rec['ip'] ?? ($rec['ipv6'] ?? null);
        if ($ip && is_private_ip($ip)) return false;
    }
    return true;
}


function is_private_ip($ip) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $long = ip2long($ip);
        $ranges = [
            ['0.0.0.0','0.255.255.255'],
            ['10.0.0.0','10.255.255.255'],
            ['127.0.0.0','127.255.255.255'],
            ['169.254.0.0','169.254.255.255'],
            ['172.16.0.0','172.31.255.255'],
            ['192.168.0.0','192.168.255.255'],
            ['224.0.0.0','239.255.255.255']
        ];
        foreach ($ranges as $r) {
            if ($long >= ip2long($r[0]) && $long <= ip2long($r[1])) return true;
        }
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        // basic checks for local IPv6
        if (strpos($ip, '::1') !== false) return true;
        $prefix = strtolower(substr($ip,0,2));
        if ($prefix === 'fc' || $prefix === 'fd' || $prefix === 'fe') return true;
    }
    return false;
}

// Return sanitized filename
function safe_filename($s) {
    $s = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $s);
    return $s;
}
