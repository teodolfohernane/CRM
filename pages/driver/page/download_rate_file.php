<?php
session_start();
require_once '../../../config/db_connect.php';

if (!isset($_SESSION['driver_id'])) {
    http_response_code(403);
    exit('Forbidden');
}

if (!isset($_GET['file']) || !is_numeric($_GET['file'])) {
    http_response_code(400);
    exit('Invalid request');
}

$file_id = (int)$_GET['file'];
$driver_id = $_SESSION['driver_id'];

// Check if this file was sent to this driver
$stmt = $conn->prepare("
    SELECT f.original_name, f.file_path
    FROM rate_confirmation_sends s
    JOIN rate_confirmation_files f ON s.file_id = f.id
    WHERE s.driver_id = ? AND s.file_id = ?
    LIMIT 1
");
$stmt->execute([$driver_id, $file_id]);
$file = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$file) {
    http_response_code(404);
    exit('File not found or not authorized');
}

// Fix the file path - remove the relative path prefix and construct correct path
$file_path = $file['file_path'];
// Remove any relative path prefixes like ../../uploads/
if (strpos($file_path, 'uploads/') !== false) {
    $file_path = substr($file_path, strpos($file_path, 'uploads/'));
} elseif (strpos($file_path, '../uploads/') !== false) {
    $file_path = substr($file_path, strpos($file_path, 'uploads/'));
} elseif (strpos($file_path, '../../uploads/') !== false) {
    $file_path = substr($file_path, strpos($file_path, 'uploads/'));
}

$full_path = '../../../' . $file_path;
error_log('Trying to download: ' . $full_path);
if (!file_exists($full_path)) {
    http_response_code(404);
    exit('File not found on server: ' . $full_path);
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['original_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($full_path));
readfile($full_path);
exit; 

