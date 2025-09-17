<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is either admin or accounting
$is_admin = isset($_SESSION['admin_id']) && $_SESSION['user_type'] === 'admin';
$is_accounting = isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'accounting';

if (!$is_admin && !$is_accounting) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $payroll_ids = $_POST['payroll_ids'] ?? null;

    if (!$payroll_ids) {
        throw new Exception('Payroll IDs are required');
    }

    // Decode JSON array
    $payroll_ids = json_decode($payroll_ids, true);

    if (!is_array($payroll_ids) || empty($payroll_ids)) {
        throw new Exception('Invalid payroll IDs format');
    }

    // Get sent pay stubs
    $placeholders = str_repeat('?,', count($payroll_ids) - 1) . '?';
    $stmt = $conn->prepare("SELECT payroll_id FROM tblpaystub_notifications WHERE payroll_id IN ($placeholders)");
    $stmt->execute($payroll_ids);
    $sent_payrolls = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success' => true,
        'sent_payrolls' => $sent_payrolls
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
