<?php
require_once '../config/db_connect.php';

$driver_id = $_POST['driver_id'] ?? 0;
$provider = $_POST['provider'] ?? '';
$amount = $_POST['amount'] ?? 0;

if (empty($driver_id) || empty($provider) || empty($amount)) {
    echo json_encode(['success' => false, 'error' => 'Please fill out all fields.']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO driver_insurance (driver_id, provider, amount) VALUES (?, ?, ?)");
$result = $stmt->execute([$driver_id, $provider, $amount]);

if ($result) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database insert failed.']);
}
?> 