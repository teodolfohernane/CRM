<?php

require_once '../config/db_connect.php';
session_start();


if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$response = ['success' => false, 'message' => 'Fuel entry not found'];

try {
    $fuel_id = $_GET['id'] ?? 0;

    if (!$fuel_id) {
        throw new Exception('Invalid fuel entry ID');
    }

    $stmt = $conn->prepare("
        SELECT * FROM tblfuel_logs 
        WHERE id = ?
    ");
    $stmt->execute([$fuel_id]);
    $fuel = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fuel) {
        $response = [
            'success' => true,
            'fuel' => $fuel
        ];
    } else {
        throw new Exception('Fuel entry not found');
    }

} catch (Exception $e) {
    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
?>