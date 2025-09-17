<?php
session_start();
 require_once '../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT id, driver_id, truck_id, fuel_date, gallons, cost_per_gallon, odometer, notes, receipt_path, created_at, created_by, role FROM tblfuel_logs ORDER BY fuel_date ASC");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}