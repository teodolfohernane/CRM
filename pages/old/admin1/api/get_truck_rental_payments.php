<?php
 require_once '../config/db_connect.php';
header('Content-Type: application/json');

try {
    $stmt = $conn->prepare("SELECT `id`, `rental_id`, `amount`, `payment_date`, `settlement_week`, `week_number`, `notes`, `status`, `created_by`, `created_at` FROM `truck_rental_payments` WHERE 1");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}