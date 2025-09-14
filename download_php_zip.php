<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }

// Get PHP code from POST
$phpCode = $_POST['php'] ?? '';
$additionalFiles = $_POST['files'] ?? []; // optional extra files as associative array

// Create temp folder
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'php_' . bin2hex(random_bytes(5));
if (!mkdir($tmpDir, 0777, true)) { die('Failed to create temp dir'); }

// Main PHP file
file_put_contents($tmpDir . '/index.php', $phpCode);

// Additional files if any
foreach ($additionalFiles as $filename => $content) {
    file_put_contents($tmpDir . '/' . basename($filename), $content);
}

// Create ZIP
$zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'php_project_' . bin2hex(random_bytes(5)) . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) { die('Could not create ZIP'); }

// Add all files from temp folder
$files = scandir($tmpDir);
foreach ($files as $file) {
    if ($file === '.' || $file === '..') continue;
    $zip->addFile($tmpDir . '/' . $file, $file);
}
$zip->close();

// Send ZIP to browser
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="php_project.zip"');
header('Content-Length: ' . filesize($zipPath));
readfile($zipPath);

// Cleanup
foreach ($files as $file) {
    if ($file === '.' || $file === '..') continue;
    @unlink($tmpDir . '/' . $file);
}
@rmdir($tmpDir);
@unlink($zipPath);
exit;
