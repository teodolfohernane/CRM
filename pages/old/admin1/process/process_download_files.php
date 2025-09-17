<?php
if (!isset($_GET['file'])) {
    http_response_code(400);
    exit('No file specified.');
}

// Only allow filename, no path
$file = basename($_GET['file']);


$uploadsDir = '../../../uploads/files/';
if (!is_dir($uploadsDir)) {
    http_response_code(500);
    exit('Uploads directory not found.');
}

$fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $file;

if (!file_exists($fullPath)) {
    http_response_code(404);
    exit('File not found.');
}

// Security: Ensure file is inside uploadsDir
if (strpos(realpath($fullPath), realpath($uploadsDir)) !== 0) {
    http_response_code(403);
    exit('Access denied.');
}

$mime = mime_content_type($fullPath);
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;