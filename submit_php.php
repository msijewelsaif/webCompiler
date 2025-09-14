<?php
session_start();
include("config.php");

header('Content-Type: application/json');

if (empty($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? 'Untitled';
    $php_code = $_POST['php'] ?? '';

    $title = htmlspecialchars($title, ENT_QUOTES);
    $php_code = htmlspecialchars($php_code, ENT_QUOTES);

    $sql = "INSERT INTO php_submissions (user_id, title, php_code, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
        exit;
    }

    $stmt->bind_param("iss", $user_id, $title, $php_code);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Submission saved successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
}
?>
