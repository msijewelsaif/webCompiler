<?php
session_start();
include("config.php");

// Check admin session
if (empty($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit;
}

// Validate POST data
$submission_id = intval($_POST['submission_id'] ?? 0);
$remarks = trim($_POST['remarks'] ?? '');

if (!$submission_id || empty($remarks)) {
    die("Invalid submission or empty remarks.");
}

// Prepare insert query
$stmt = $conn->prepare("INSERT INTO remarks (submission_id, admin_id, remark_text) VALUES (?, ?, ?)");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$admin_id = $_SESSION['admin']['id'];
$stmt->bind_param("iis", $submission_id, $admin_id, $remarks);

if ($stmt->execute()) {
    // Redirect back to admin editor with success message
    header("Location: admin_editor.php?id=$submission_id&msg=Remark+added+successfully");
    exit;
} else {
    die("Failed to save remark: " . $stmt->error);
}
