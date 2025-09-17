<?php

session_start();
require_once '../config/db_connect.php';
require_once '../helper/user_module_access.php';

// Check authentication and access
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    exit('Unauthorized access.');
}

if (!has_access('accounting-admin')) {
    http_response_code(403);
    exit('Access denied.');
}

$fuel_id = isset($_GET['fuel_id']) ? intval($_GET['fuel_id']) : 0;

if (!$fuel_id) {
    http_response_code(400);
    exit('Invalid fuel log ID.');
}

// Get fuel log and receipt path
$stmt = $conn->prepare("
    SELECT f.receipt_path, d.name as driver_name, f.fuel_date
    FROM tblfuel_logs f
    LEFT JOIN tbluser d ON f.driver_id = d.id
    WHERE f.id = ?
");
$stmt->execute([$fuel_id]);
$fuel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fuel || empty($fuel['receipt_path'])) {
    http_response_code(404);
    exit('Receipt not found.');
}

// Only allow filename from the receipt path, no directory traversal
$file = basename($fuel['receipt_path']);

// Define the uploads directory
$uploadsDir = '../../../uploads/fuel_receipts/';
if (!is_dir($uploadsDir)) {
    http_response_code(500);
    exit('Uploads directory not found.');
}

$fullPath = $uploadsDir . DIRECTORY_SEPARATOR . $file;

if (!file_exists($fullPath)) {
    http_response_code(404);
    exit('Receipt file not found on server.');
}

// Security: Ensure file is inside uploadsDir
if (strpos(realpath($fullPath), realpath($uploadsDir)) !== 0) {
    http_response_code(403);
    exit('Access denied.');
}

// Log the download action
try {
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $driver_name = $fuel['driver_name'] ?: 'Unknown Driver';
    $fuel_date = date('M d, Y', strtotime($fuel['fuel_date']));
    $description = "Downloaded fuel receipt for {$driver_name} on {$fuel_date} (Fuel ID: {$fuel_id})";
    $stmt->execute([$_SESSION['admin_id'], $_SESSION['user_type'] ?? 'admin', 'download', $description, 'fuel management']);
} catch (Exception $e) {
    // Continue with download even if logging fails
}

// Generate a descriptive filename
$driver_name_clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fuel['driver_name'] ?: 'Unknown');
$date_clean = date('Y-m-d', strtotime($fuel['fuel_date']));
$file_info = pathinfo($fullPath);
$file_extension = strtolower($file_info['extension']);
$download_filename = "fuel_receipt_{$driver_name_clean}_{$date_clean}_ID{$fuel_id}.{$file_extension}";

// Set appropriate headers based on file type
$content_types = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp'
];

$content_type = $content_types[$file_extension] ?? 'application/octet-stream';

// Output headers
header('Content-Description: File Transfer');
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $download_filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($fullPath));

// Clean output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Output file
readfile($fullPath);
exit();
?>