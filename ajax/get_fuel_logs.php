<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
session_start();
$role = $_SESSION['user_type'] ?? null;
try {
    $stmt = $conn->prepare("SELECT f.*, u.name as driver_name FROM tblfuel_logs f LEFT JOIN tbluser u ON f.driver_id = u.id WHERE f.role = ? ORDER BY f.fuel_date DESC, f.id DESC");
    $stmt->execute([$role]);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'logs' => $logs]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
