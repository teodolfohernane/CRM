<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

if (!isset($_FILES['fuel_report_file']) || $_FILES['fuel_report_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'No file uploaded or upload error.']);
    exit;
}

$file = $_FILES['fuel_report_file'];
if ($file['size'] > 50 * 1024 * 1024) { // 50MB
    echo json_encode(['status' => 'error', 'message' => 'File size exceeds 50MB limit.']);
    exit;
}
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'xls', 'xlsx', 'csv', 'doc', 'docx'];
if (!in_array(strtolower($ext), $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid file type.']);
    exit;
}
$upload_dir = '../uploads/fuel_reports/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
$filename = uniqid('fuel_report_') . '.' . $ext;
$target = $upload_dir . $filename;
if (!move_uploaded_file($file['tmp_name'], $target)) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to upload file.']);
    exit;
}
$file_path = 'uploads/fuel_reports/' . $filename;

session_start();
$uploaded_by = $_SESSION['admin_id'] ?? $_SESSION['accounting_id'] ?? null;
$role = $_SESSION['user_type'] ?? null;

try {
    $stmt = $conn->prepare("INSERT INTO tblfuel_reports (file_name, file_path, uploaded_by, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$file['name'], $file_path, $uploaded_by, $role]);
    echo json_encode(['status' => 'success', 'message' => 'Fuel report uploaded successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
