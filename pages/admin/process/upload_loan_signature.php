<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helper/user_module_access.php';

if (!isset($_SESSION['admin_id'])) {
	echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
	exit;
}

if (!has_access('accounting-admin', 'update')) {
	echo json_encode(['success' => false, 'message' => 'Permission denied.']);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
	exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$role = isset($_POST['role']) ? strtolower(trim($_POST['role'])) : '';

if (!$id || !in_array($role, ['borrower', 'guarantor'], true)) {
	echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
	exit;
}

if (!isset($_FILES['signature']) || $_FILES['signature']['error'] !== UPLOAD_ERR_OK) {
	echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
	exit;
}

// Validate file type
$allowedMime = ['image/png', 'image/jpeg', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['signature']['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowedMime, true)) {
	echo json_encode(['success' => false, 'message' => 'Invalid file type.']);
	exit;
}

// Ensure directory
$uploadDir = __DIR__ . '/../uploads/loan_signatures/';
if (!is_dir($uploadDir)) {
	@mkdir($uploadDir, 0775, true);
}

$ext = pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION);
if (!$ext) {
	$ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
}
$filename = 'signature_' . $role . '_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
$targetPath = $uploadDir . $filename;
$publicPath = 'uploads/loan_signatures/' . $filename;

if (!move_uploaded_file($_FILES['signature']['tmp_name'], $targetPath)) {
	echo json_encode(['success' => false, 'message' => 'Failed to save file.']);
	exit;
}

try {
	$field = $role === 'borrower' ? 'borrower_signature' : 'guarantor_signature';
	$dateField = $role === 'borrower' ? 'borrower_date' : 'guarantor_date';
	$stmt = $conn->prepare("UPDATE tblloan_requests SET `$field` = ?, `$dateField` = CURDATE() WHERE id = ?");
	$stmt->execute([$publicPath, $id]);
	echo json_encode(['success' => true, 'message' => 'Signature uploaded.', 'url' => $publicPath]);
} catch (Exception $e) {
	@unlink($targetPath);
	echo json_encode(['success' => false, 'message' => 'Database error.']);
}


