<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');
session_start();
$role = $_SESSION['user_type'] ?? null;
try {
    $stmt = $conn->prepare("SELECT * FROM tblfuel_reports WHERE role = ? ORDER BY uploaded_at DESC, id DESC");
    $stmt->execute([$role]);
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'reports' => $reports]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
