<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid toll ID']);
    exit();
}

$toll_id = $_GET['id'];

try {
    // Get toll details with driver name
    $stmt = $conn->prepare("
        SELECT t.*, u.name as driver_name 
        FROM tbltolls_violations t 
        LEFT JOIN tbluser u ON t.driver_id = u.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$toll_id]);
    $toll = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$toll) {
        echo json_encode(['success' => false, 'message' => 'Toll not found']);
        exit();
    }

    // Return success response with toll data
    echo json_encode([
        'success' => true,
        'toll' => $toll
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
