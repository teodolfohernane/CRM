<?php
session_start();
header('Content-Type: application/json');

// Debug: Log session info
error_log("Upload handler: Session user_id: " . ($_SESSION['user_id'] ?? 'not set'));

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'error'=>'Not logged in.']);
    exit;
}

require_once '../../../config/db_connect.php';
$user_id = $_SESSION['user_id'];

if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success'=>false,'error'=>'No file uploaded.']);
    exit;
}

$file = $_FILES['profile_photo'];
$allowed_types = ['image/jpeg','image/png','image/gif','image/webp'];
$max_size = 5*1024*1024;

if (!in_array($file['type'],$allowed_types)) {
    echo json_encode(['success'=>false,'error'=>'Invalid file type.']);
    exit;
}

if ($file['size'] > $max_size) {
    echo json_encode(['success'=>false,'error'=>'File too large.']);
    exit;
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'safety_' . $user_id . '_' . time() . '.' . $ext;
$upload_dir = '../../../uploads/profile_photos/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir,0777,true);
}

$filepath = $upload_dir . $filename;
$db_path = 'uploads/profile_photos/' . $filename;

// Debug: Log the paths
error_log("Upload handler: Filepath: $filepath");
error_log("Upload handler: DB path: $db_path");

// Remove old photo if exists
$stmt = $conn->prepare('SELECT profile_photo FROM tbluser WHERE id = ?');
$stmt->execute([$user_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!empty($row['profile_photo']) && file_exists('../../../' . $row['profile_photo'])) {
    unlink('../../../' . $row['profile_photo']);
    error_log("Upload handler: Removed old photo: " . $row['profile_photo']);
}

if (move_uploaded_file($file['tmp_name'],$filepath)) {
    $stmt = $conn->prepare('UPDATE tbluser SET profile_photo = ? WHERE id = ?');
    $stmt->execute([$db_path,$user_id]);
    
    // Debug: Log the update
    error_log("Upload handler: Updated database with path: $db_path for user: $user_id");
    
    echo json_encode(['success'=>true,'photo_url'=>'../../'.$db_path]);
} else {
    error_log("Upload handler: Failed to move uploaded file");
    echo json_encode(['success'=>false,'error'=>'Failed to save photo.']);
} 