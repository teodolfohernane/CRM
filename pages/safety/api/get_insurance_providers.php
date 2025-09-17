<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/projectasset1/config/db_connect.php';
header('Content-Type: application/json');
try {
    $stmt = $conn->prepare("SELECT DISTINCT provider FROM insurance_policies ORDER BY provider ASC");
    $stmt->execute();
    $providers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['status' => 'success', 'providers' => $providers]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} 