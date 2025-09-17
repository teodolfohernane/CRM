<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['payment_id'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Payment ID is required'
    ]);
    exit;
}

$payment_id = filter_var($input['payment_id'], FILTER_VALIDATE_INT);

if (!$payment_id) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid payment ID'
    ]);
    exit;
}

try {
    // Start transaction
    $conn->beginTransaction();

    // Verify payment exists and is unconfirmed
    $stmt = $conn->prepare("SELECT id, status FROM truck_rental_payments WHERE id = ?");
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception('Payment not found');
    }

    if ($payment['status'] === 'Confirmed') {
        throw new Exception('Payment is already confirmed');
    }

    // Update payment status to confirmed
    $stmt = $conn->prepare("UPDATE truck_rental_payments SET status = 'Confirmed' WHERE id = ?");
    $stmt->execute([$payment_id]);

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Payment confirmed successfully'
    ]);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
