<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid driver ID.']);
    exit;
}
$id = (int)$_GET['id'];
$stmt = $conn->prepare('SELECT * FROM driver_profile WHERE id = ?');
$stmt->execute([$id]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);
if ($driver) {
    echo json_encode(['success' => true, 'driver' => $driver]);
} else {
    echo json_encode(['success' => false, 'error' => 'Driver not found.']);
}
