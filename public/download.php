<?php
// public/download.php
$fname = $_GET['file'] ?? '';
if ($fname === '') {
    http_response_code(400);
    echo "Missing file parameter";
    exit;
}
$path = __DIR__ . '/files/' . basename($fname);
if (!is_file($path)) {
    http_response_code(404);
    echo "File not found";
    exit;
}

header('Content-Type: application/xml');
header('Content-Disposition: attachment; filename="sitemap.xml"');
readfile($path);
