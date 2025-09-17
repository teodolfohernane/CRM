<?php
header('Content-Type: application/json');
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();
try {
    $stmt = $db->prepare("SELECT id, name FROM tbluser WHERE status = 'active' AND user_type = 'driver' ORDER BY name");
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'drivers' => $drivers]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} 