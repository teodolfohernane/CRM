<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../../../config/db_connect.php';

if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}
$driver_id = $_SESSION['driver_id'];

if (!isset($_POST['rate_file_id']) || !isset($_FILES['response_file'])) {
    echo json_encode(['success' => false, 'error' => 'Missing data.']);
    exit();
}
$rate_file_id = intval($_POST['rate_file_id']);
$file = $_FILES['response_file'];

// Validate file
$allowed_types = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg', 'image/png', 'image/gif',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation'
];
if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'File upload error.']);
    exit();
}
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'error' => 'Invalid file type.']);
    exit();
}
if ($file['size'] > 20 * 1024 * 1024) { // 20MB limit
    echo json_encode(['success' => false, 'error' => 'File too large.']);
    exit();
}

$upload_dir = __DIR__ . '/../../../uploads/rate_confirmation_responses/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$unique_name = uniqid('response_' . $rate_file_id . '_') . '.' . $ext;
$target_path = $upload_dir . $unique_name;
if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    echo json_encode(['success' => false, 'error' => 'Failed to save file.']);
    exit();
}

// Save to DB
try {
    $stmt = $conn->prepare("INSERT INTO rate_confirmation_responses (rate_file_id, driver_id, file_path, original_name, file_size, file_type, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $rate_file_id,
        $driver_id,
        'uploads/rate_confirmation_responses/' . $unique_name,
        $file['name'],
        $file['size'],
        $file['type']
    ]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error.']);
} 

