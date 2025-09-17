<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

// Validate required fields
$required = ['driver_id', 'truck_number', 'vin_number', 'rental_rate', 'agreement_date'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing field: ' . $field]);
        exit;
    }
}

$driver_id = $_POST['driver_id'];
$truck_number = trim($_POST['truck_number']);
$vin_number = trim($_POST['vin_number']);
$rental_rate = $_POST['rental_rate'];
$agreement_date = $_POST['agreement_date'];
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

try {
    $stmt = $conn->prepare("INSERT INTO truck_rentals (driver_id, truck_number, vin_number, agreement_date, rental_amount, notes, is_confirmed, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW(), NOW())");
    $stmt->execute([$driver_id, $truck_number, $vin_number, $agreement_date, $rental_rate, $notes]);
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
