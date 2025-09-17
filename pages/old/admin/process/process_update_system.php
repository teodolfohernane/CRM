<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$logo_file = $_FILES['logo_file'] ?? null;
$logo_url = null;

if ($logo_file && $logo_file['tmp_name']) {
    $ext = strtolower(pathinfo($logo_file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file type.']);
        exit;
    }
    $filename = 'logo' . time() . '.' . $ext;
    $logo_url = '/uploads/system-settings/' . $filename;
    $upload_dir = '../../../uploads/system-settings/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    $upload_path = $upload_dir . $filename;
    if (!move_uploaded_file($logo_file['tmp_name'], $upload_path)) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload logo.']);
        exit;
    }

    $stmt = $conn->prepare("REPLACE INTO tblsystem_settings (`setting_key`, `setting_value`) VALUES (?, ?)");
    $stmt->execute(['logo_url', $logo_url]);
}

echo json_encode(['status' => 'success', 'message' => 'System settings updated!']);