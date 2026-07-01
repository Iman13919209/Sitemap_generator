<?php
// public/job_status.php
require __DIR__ . '/includes/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

$id = $_GET['id'] ?? '';
if ($id === '') {
    echo json_encode(['success' => false, 'error' => 'Missing job id']);
    exit;
}

$stmt = $mysqli->prepare("SELECT * FROM sitemap_jobs WHERE id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$res = $stmt->get_result();
$job = $res->fetch_assoc();
$stmt->close();

if (!$job) {
    echo json_encode(['success' => false, 'error' => 'Job not found']);
    exit;
}

$data = [
    'success'     => true,
    'status'      => $job['status'],
    'crawled'     => (int)$job['crawled'],
    'discovered'  => (int)$job['discovered'],
    'max_pages'   => (int)$job['max_pages'],
    'result_file' => $job['result_file'],
    'error'       => $job['error'] ?? null,
];

// fetch_xml=1 হলে XML text ও পাঠাই
if (!empty($_GET['fetch_xml']) && $job['status'] === 'done' && $job['result_file']) {
    $path = __DIR__ . '/files/' . $job['result_file'];
    if (is_file($path)) {
        $data['xml'] = file_get_contents($path);
    }
}

echo json_encode($data);
