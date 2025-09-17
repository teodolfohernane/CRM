<?php
session_start();
require_once '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

try {
    $expense_name = $_POST['expense_name'];
    $date = $_POST['date'];
    $amount = $_POST['amount'];
    $category = $_POST['category']; // 'Personal' or 'Expense' from form
    $unique_id = $_POST['unique_id'];
    $payment_account_number = $_POST['payment_account_number'];
    $description = $_POST['description'] ?? null;

    // The ENUM in the database is 'personal' or 'business'.
    // The form sends 'Personal' or 'Expense'. 'Expense' should map to 'business'.
    $db_expense_type = strtolower($category) === 'expense' ? 'business' : 'personal';

    $stmt = $conn->prepare(
        "INSERT INTO tblexpenses (expense_name, expense_date, amount, expense_type, unique_id, payment, description) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $expense_name,
        $date,
        $amount,
        $db_expense_type,
        $unique_id,
        $payment_account_number,
        $description
    ]);

    echo json_encode(['status' => 'success', 'message' => 'Expense added successfully.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
