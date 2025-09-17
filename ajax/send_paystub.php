<?php
session_start();
require_once '../config/db_connect.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the request
error_log("send_paystub.php called with POST data: " . print_r($_POST, true));

// Check if user is logged in and is either admin or accounting
$is_admin = isset($_SESSION['admin_id']) && $_SESSION['user_type'] === 'admin';
$is_accounting = isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'accounting';

error_log("User check - is_admin: " . ($is_admin ? 'true' : 'false') . ", is_accounting: " . ($is_accounting ? 'true' : 'false'));

if (!$is_admin && !$is_accounting) {
    error_log("Unauthorized access attempt");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid method: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $payroll_id = $_POST['payroll_id'] ?? null;

    error_log("Processing payroll_id: " . $payroll_id);

    if (!$payroll_id) {
        throw new Exception('Payroll ID is required');
    }

    // Get payroll details
    $stmt = $conn->prepare("SELECT p.*, u.name as driver_name, u.email as driver_email 
                           FROM tblpayroll p 
                           JOIN tbluser u ON p.driver_id = u.id 
                           WHERE p.id = ? AND p.status = 'Finalized'");
    $stmt->execute([$payroll_id]);
    $payroll = $stmt->fetch();

    if (!$payroll) {
        throw new Exception('Payroll not found or not finalized');
    }

    error_log("Found payroll for driver: " . $payroll['driver_name']);

    // Check if pay stub already sent
    $stmt = $conn->prepare("SELECT id FROM tblpaystub_notifications WHERE payroll_id = ?");
    $stmt->execute([$payroll_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        throw new Exception('Pay stub already sent to this driver');
    }

    // Determine sender info
    $sent_by = $is_admin ? $_SESSION['admin_id'] : $_SESSION['user_id'];
    $sent_by_type = $is_admin ? 'admin' : 'accounting';

    error_log("Inserting notification - sent_by: $sent_by, sent_by_type: $sent_by_type");

    // Insert notification record
    $stmt = $conn->prepare("INSERT INTO tblpaystub_notifications 
                           (payroll_id, driver_id, sent_by, sent_by_type) 
                           VALUES (?, ?, ?, ?)");
    $stmt->execute([$payroll_id, $payroll['driver_id'], $sent_by, $sent_by_type]);

    error_log("Pay stub sent successfully");

    $attachment_path = null;

    // Handle file upload if present
    if (isset($_FILES['payroll_attachment']) && $_FILES['payroll_attachment']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['payroll_attachment'];
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 10 * 1024 * 1024; // 10MB
        if (!in_array($file['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF, JPG, PNG, GIF, WEBP allowed.']);
            exit();
        }
        if ($file['size'] > $max_size) {
            echo json_encode(['success' => false, 'message' => 'File too large. Max 10MB.']);
            exit();
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_name = 'payroll_' . $payroll_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $upload_dir = '../uploads/payroll_attachments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $target_path = $upload_dir . $new_name;
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload file.']);
            exit();
        }
        $attachment_path = 'uploads/payroll_attachments/' . $new_name;
        // Update tblpayroll with attachment path
        $stmt = $conn->prepare('UPDATE tblpayroll SET payroll_attachment = ? WHERE id = ?');
        $stmt->execute([$attachment_path, $payroll_id]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Pay stub sent successfully to ' . $payroll['driver_name'] . ($attachment_path ? ' File uploaded.' : '')
    ]);
} catch (Exception $e) {
    error_log("Error in send_paystub.php: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
