<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (!isset($_SESSION['driver_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$driver_id = $_SESSION['driver_id'];

$name = trim($_POST['equipment_name'] ?? '');
$type = trim($_POST['equipment_type'] ?? '');
$plate = trim($_POST['plate_number'] ?? '');

if ($name === '' || $type === '' || $plate === '') {
    echo json_encode(['success' => false, 'error' => 'All fields required']);
    exit;
}

$stmt = $conn->prepare('INSERT INTO driver_equipment (driver_id, equipment_name, equipment_type, plate_number) VALUES (?, ?, ?, ?)');
$ok = $stmt->execute([$driver_id, $name, $type, $plate]);

if ($ok) {
    $id = $conn->lastInsertId();
    echo json_encode([
        'success' => true,
        'equipment' => [
            'id' => $id,
            'equipment_name' => $name,
            'equipment_type' => $type,
            'plate_number' => $plate,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'DB error']);
} 