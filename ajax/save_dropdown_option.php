<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
$type = $_POST['type'] ?? '';
$value = trim($_POST['value'] ?? '');
if (!$type || !$value) {
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}
$table_map = [
    'sales_rep' => 'tblsales_reps',
    'type' => 'tblload_types',
    'carrier_driver' => 'tblcarrier_driver_types',
    'equipment_type' => 'tblequipment_types',
    'truck' => 'tbltrucks',
    'trailer' => 'tbltrailers',
];
if (!isset($table_map[$type])) {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}
$table = $table_map[$type];
try {
    $stmt = $conn->prepare("INSERT INTO $table (name) VALUES (?)");
    $stmt->execute([$value]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 