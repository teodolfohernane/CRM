<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/projectasset1/config/db_connect.php';
header('Content-Type: application/json');

try {
    // Fetch all active drivers
    $stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE status = 'active' AND user_type = 'driver' ORDER BY name");
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'drivers' => $drivers
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} 