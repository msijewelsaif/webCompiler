<?php
session_start();
include("config.php");
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
$user = $_SESSION['user'];

$title = trim($_POST['title'] ?? 'Untitled');
$html  = $_POST['html'] ?? '';
$css   = $_POST['css'] ?? '';
$js    = $_POST['js'] ?? '';

$storageDir = __DIR__ . '/storage/zips';
if (!is_dir($storageDir)) { mkdir($storageDir, 0775, true); }

$basename = 'submission_' . $user['id'] . '_' . time();
$zipFileRelative = 'storage/zips/' . $basename . '.zip';
$zipFileAbsolute = __DIR__ . '/' . $zipFileRelative;

$zip = new ZipArchive();
if ($zip->open($zipFileAbsolute, ZipArchive::CREATE) !== TRUE) { die('Could not create ZIP'); }
$zip->addFromString('index.html', $html);
$zip->addFromString('style.css', $css);
$zip->addFromString('script.js', $js);
$zip->close();

$stmt = $conn->prepare('INSERT INTO submissions (user_id, title, html, css, js, zip_path) VALUES (?,?,?,?,?,?)');
$stmt->bind_param('isssss', $user['id'], $title, $html, $css, $js, $zipFileRelative);

if ($stmt->execute()) {
    header('Location: editor.php');
    exit;
} else {
    echo 'Failed to submit assignment: ' . htmlspecialchars($conn->error);
}
