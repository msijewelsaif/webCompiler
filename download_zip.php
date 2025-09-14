<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }

$html = $_POST['html'] ?? '';
$css  = $_POST['css']  ?? '';
$js   = $_POST['js']   ?? '';

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wc_' . bin2hex(random_bytes(5));
if (!mkdir($tmpDir, 0777, true)) { die('Failed to create temp dir'); }

// Create files
file_put_contents($tmpDir . '/index.html', $html);
file_put_contents($tmpDir . '/style.css', $css);
file_put_contents($tmpDir . '/script.js', $js);

// Create ZIP
$zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'project_' . bin2hex(random_bytes(5)) . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== TRUE) { die('Could not create ZIP'); }

$zip->addFile($tmpDir . '/index.html', 'index.html');
$zip->addFile($tmpDir . '/style.css', 'style.css');
$zip->addFile($tmpDir . '/script.js', 'script.js');
$zip->close();

// Send ZIP to browser
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="project.zip"');
header('Content-Length: ' . filesize($zipPath));
readfile($zipPath);

// Cleanup
@unlink($tmpDir . '/index.html');
@unlink($tmpDir . '/style.css');
@unlink($tmpDir . '/script.js');
@rmdir($tmpDir);
@unlink($zipPath);
exit;
