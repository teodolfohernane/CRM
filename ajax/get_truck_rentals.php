<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

try {
    // Get all rentals with driver names and total payments
    $query = "
        SELECT 
            r.id,
            u.name as driver_name,
            r.truck_number,
            r.vin_number,
            r.rental_amount,
            COALESCE(SUM(CASE WHEN p.status = 'Confirmed' THEN p.amount ELSE 0 END), 0) as total_paid
        FROM truck_rentals r
        LEFT JOIN tbluser u ON r.driver_id = u.id
        LEFT JOIN truck_rental_payments p ON r.id = p.rental_id
        GROUP BY r.id
        ORDER BY r.agreement_date DESC, r.id DESC
    ";

    $stmt = $conn->query($query);
    $rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Filter out rentals with remaining balance 0.00 or less
    $filtered = array_filter($rentals, function ($rental) {
        $remaining = floatval($rental['rental_amount']) - floatval($rental['total_paid']);
        return $remaining > 0.00;
    });
    $filtered = array_values($filtered); // reindex

    echo json_encode([
        'status' => 'success',
        'rentals' => $filtered
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
