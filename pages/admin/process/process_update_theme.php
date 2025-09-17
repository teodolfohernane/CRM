<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['user_type']) || !isset($_SESSION['admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$user_type = $_SESSION['user_type'];
$user_id = $_SESSION['admin_id'];
$theme_color = trim($_POST['theme'] ?? '');

$allowed = ['green', 'blue', 'light', 'dark'];
if (!in_array($theme_color, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid theme selected.']);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM tbladmin WHERE id = ?");
$stmt->execute([$user_id]);
if ($stmt->fetch()) {
    $usertype = 'super_admin';
} else {
    $stmt = $conn->prepare("SELECT id FROM tbluser WHERE id = ? AND user_type = 'admin'");
    $stmt->execute([$user_id]);
    if ($stmt->fetch()) {
        $usertype = 'admin';
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
        exit;
    }
}

$stmt = $conn->prepare("SELECT id FROM tbl_system_theme WHERE user_id = ? AND usertype = ?");
$stmt->execute([$user_id, $usertype]);
if ($stmt->fetch()) {
    $stmt = $conn->prepare("UPDATE tbl_system_theme SET theme_color = ?, updated_at = NOW() WHERE user_id = ? AND usertype = ?");
    $stmt->execute([$theme_color, $user_id, $usertype]);
} else {
    $stmt = $conn->prepare("INSERT INTO tbl_system_theme (user_id, theme_color, usertype) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $theme_color, $usertype]);
}

echo json_encode(['status' => 'success', 'message' => 'Theme preference saved!']);