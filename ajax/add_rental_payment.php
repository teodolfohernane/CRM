<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Validate input
if (!isset($_POST['rental_id']) || !isset($_POST['amount']) || !isset($_POST['payment_date']) || !isset($_POST['settlement_week'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields'
    ]);
    exit;
}

$rental_id = filter_input(INPUT_POST, 'rental_id', FILTER_VALIDATE_INT);
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
$payment_date = filter_input(INPUT_POST, 'payment_date', FILTER_SANITIZE_STRING);
$settlement_week = filter_input(INPUT_POST, 'settlement_week', FILTER_SANITIZE_STRING);
$notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING);

if (!$rental_id || !$amount || !$payment_date || !$settlement_week) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid input data'
    ]);
    exit;
}

try {
    // Start transaction
    $conn->beginTransaction();

    // Verify rental exists and get rental amount
    $stmt = $conn->prepare("SELECT rental_amount FROM truck_rentals WHERE id = ?");
    $stmt->execute([$rental_id]);
    $rental = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rental) {
        throw new Exception('Rental not found');
    }

    // Get total payments made so far
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM truck_rental_payments WHERE rental_id = ?");
    $stmt->execute([$rental_id]);
    $total_paid = $stmt->fetchColumn();

    // Check if payment would exceed rental amount
    if (($total_paid + $amount) > $rental['rental_amount']) {
        throw new Exception('Payment amount would exceed total rental amount');
    }

    // Insert payment
    $stmt = $conn->prepare("
        INSERT INTO truck_rental_payments 
        (rental_id, amount, payment_date, settlement_week, notes, status) 
        VALUES (?, ?, ?, ?, ?, 'Unconfirmed')
    ");

    $stmt->execute([
        $rental_id,
        $amount,
        $payment_date,
        $settlement_week,
        $notes
    ]);

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Payment added successfully'
    ]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
