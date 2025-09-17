<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
try {
    $stmt = $conn->prepare("SELECT * FROM insurance_policies ORDER BY provider, policy_number");
    $stmt->execute();
    $policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'policies' => $policies]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} 