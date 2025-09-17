<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_type']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$admin_id = $_SESSION['admin_id'];
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

if ($new_password === '' || $confirm_password === '') {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}
if ($new_password !== $confirm_password) {
    echo json_encode(['status' => 'error', 'message' => 'Passwords do not match.']);
    exit;
}
if (strlen($new_password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters.']);
    exit;
}

// Try tbladmin first
$stmt = $conn->prepare("SELECT password FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

$table = null;
if ($current) {
    $table = 'tbladmin';
} else {
    $stmt = $conn->prepare("SELECT password FROM tbluser WHERE id = ? AND user_type = 'admin'");
    $stmt->execute([$admin_id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($current) {
        $table = 'tbluser';
    }
}

if (!$table) {
    echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    exit;
}

if (password_verify($new_password, $current['password'])) {
    echo json_encode(['status' => 'error', 'message' => 'New password cannot be the same as the old password.']);
    exit;
}

$hashed = password_hash($new_password, PASSWORD_DEFAULT);

if ($table === 'tbladmin') {
    $stmt = $conn->prepare("UPDATE tbladmin SET password = ? WHERE id = ?");
    $stmt->execute([$hashed, $admin_id]);
} else {
    $stmt = $conn->prepare("UPDATE tbluser SET password = ? WHERE id = ? AND user_type = 'admin'");
    $stmt->execute([$hashed, $admin_id]);
}

echo json_encode(['status' => 'success', 'message' => 'Password changed successfully!']);