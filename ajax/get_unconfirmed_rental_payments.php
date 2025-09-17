<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

try {
    // Get unconfirmed payments with rental and driver details
    $query = "
        SELECT 
            p.id,
            p.amount,
            p.payment_date,
            p.settlement_week,
            p.notes,
            p.created_at,
            r.truck_number,
            r.vin_number,
            u.name as driver_name
        FROM truck_rental_payments p
        JOIN truck_rentals r ON p.rental_id = r.id
        JOIN tbluser u ON r.driver_id = u.id
        WHERE p.status = 'Unconfirmed'
        ORDER BY p.created_at DESC
    ";

    $stmt = $conn->query($query);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'payments' => $payments
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
