<?php
require_once '../../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    http_response_code(403);
    exit('Access denied.');
}

$user_id = $_SESSION['admin_id'];

// Handle file_id parameter
if (isset($_GET['file_id'])) {
    $file_id = intval($_GET['file_id']);
    
    // Fetch file details from database
    $stmt = $conn->prepare("SELECT * FROM tbl_files WHERE id = ? AND user_id = ? AND is_deleted = 0");
    $stmt->execute([$file_id, $user_id]);
    $file_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$file_record) {
        http_response_code(404);
        exit('File not found or access denied.');
    }
    
    $file = $file_record['unique_name'];
    $original_name = $file_record['file_name'];
} elseif (isset($_GET['file'])) {
    // Handle direct file parameter for backward compatibility
    $file = basename($_GET['file']);
    $original_name = $file;
} else {
    http_response_code(400);
    exit('No file specified.');
}

// Security: Only allow filename, no path
$file = basename($file);

$uploadsDir = '../../../uploads/';
if (!is_dir($uploadsDir)) {
    http_response_code(500);
    exit('Uploads directory not found.');
}

$fullPath = $uploadsDir . $file;

if (!file_exists($fullPath)) {
    http_response_code(404);
    exit('File not found.');
}

// Security: Ensure file is inside uploadsDir
if (strpos(realpath($fullPath), realpath($uploadsDir)) !== 0) {
    http_response_code(403);
    exit('Access denied.');
}

// Get MIME type
$mime = mime_content_type($fullPath);

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . ($original_name ?? basename($fullPath)) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($fullPath));

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Read and output the file
readfile($fullPath);
exit;
?>
