<?php
// runner.php - run one queued sitemap job automatically
// Run from CLI: php runner.php

if (php_sapi_name() !== 'cli') {
    die("Run from CLI only\n");
}

require __DIR__ . '/public/includes/db.php';

echo "[" . date('H:i:s') . "] Checking for queued jobs...\n";

// 1) একটা oldest queued job বের করি
$sql = "SELECT id FROM sitemap_jobs 
        WHERE status='queued' 
        ORDER BY created_at ASC 
        LIMIT 1";
$res = $mysqli->query($sql);
$job = $res ? $res->fetch_assoc() : null;

if (!$job) {
    echo "[" . date('H:i:s') . "] No queued jobs.\n";
    exit;
}

$jobId = $job['id'];
echo "[" . date('H:i:s') . "] Found job: {$jobId}\n";

// 2) worker.php কে CLI দিয়ে চালাই
// তোমার CLI PHP path এখানে বসাও:
$phpBin   = 'C:\\php_cli\\php.exe';             // <-- এটা তুমি আগে ব্যবহার করছিলে
$worker   = __DIR__ . '\\worker.php';

$cmd = '"' . $phpBin . '" "' . $worker . '" "' . $jobId . '"';
echo "[" . date('H:i:s') . "] Running: {$cmd}\n\n";

// worker কে একই process এ চালাতে চাইলে:
passthru($cmd);

// যদি background এ চালাতে চাও (output দরকার না), তাহলে উপরের passthru এর বদলে নিচের লাইন:
// pclose(popen('start /B ' . $cmd, 'r'));

echo "\n[" . date('H:i:s') . "] Done runner.\n";
