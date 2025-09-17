<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['driver_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$driver_id = $_SESSION['driver_id'];

$stmt = $conn->prepare('SELECT id, equipment_name, equipment_type, plate_number, created_at FROM driver_equipment WHERE driver_id = ? ORDER BY created_at DESC');
$stmt->execute([$driver_id]);
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['success' => true, 'equipment' => $equipment]); 