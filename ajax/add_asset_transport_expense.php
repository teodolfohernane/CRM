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
    $conn->beginTransaction();

    // Shared data for all expense items
    $vendor = $_POST['vendor'];
    $date = $_POST['date'];
    $status = $_POST['status'];
    $unique_id = $_POST['unique_id'];
    $payment_account_number = $_POST['payment_account_number'];

    // Expense items - these are arrays
    $expense_names = $_POST['expense_name'];
    $amounts = $_POST['amount'];
    $descriptions = $_POST['description'];

    $stmt = $conn->prepare(
        "INSERT INTO tblasset_transport_expenses 
        (vendor, expense_date, status, unique_id, payment_account_number, expense_name, amount, description) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    // Loop through each expense item and insert it into the database
    for ($i = 0; $i < count($expense_names); $i++) {
        // Ensure all required fields for the item are present
        if (!empty($expense_names[$i]) && !empty($amounts[$i])) {
            $stmt->execute([
                $vendor,
                $date,
                $status,
                $unique_id,
                $payment_account_number,
                $expense_names[$i],
                $amounts[$i],
                $descriptions[$i] ?? null
            ]);
        }
    }

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Asset transport expenses added successfully.']);
} catch (PDOException $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
