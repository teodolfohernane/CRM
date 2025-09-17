<?php
session_start();
require_once '../../../config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'accounting') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$expense_id = $_GET['expense_id'] ?? '';

if (empty($expense_id)) {
    echo json_encode(['success' => false, 'message' => 'Expense ID required']);
    exit();
}

try {
    // Get expense items
    $stmt = $conn->prepare("
        SELECT * FROM tbl_driver_expense_items 
        WHERE driver_expense_id = ? 
        ORDER BY created_at ASC
    ");
    $stmt->execute([$expense_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'items' => $items]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error loading expense items: ' . $e->getMessage()]);
}
