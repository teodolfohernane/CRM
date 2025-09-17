<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db_connect.php';
$data = json_decode(file_get_contents('php://input'), true);
$load_id = isset($data['load_id']) ? intval($data['load_id']) : 0;
if (!$load_id) {
    echo json_encode(['success' => false, 'message' => 'Missing load_id']);
    exit;
}
try {
    $stmt = $conn->prepare('UPDATE tbldispatch SET is_sent_to_driver = 1 WHERE id = ?');
    $stmt->execute([$load_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
