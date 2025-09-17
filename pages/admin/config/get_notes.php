<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin or safety
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['admin', 'safety'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit();
}

try {
    // Determine user_id from session
    $user_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
    if (!$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
        exit();
    }
    // Get notes for the current user, ordered by creation date
    $stmt = $conn->prepare("
        SELECT * FROM tblusernotes 
        WHERE user_id = ? AND status = 'active'
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user_id]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Get total count of notes
    $countStmt = $conn->prepare("
        SELECT COUNT(*) as total FROM tblusernotes 
        WHERE user_id = ? AND status = 'active'
    ");
    $countStmt->execute([$user_id]);
    $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo json_encode([
        'status' => 'success',
        'notes' => $notes,
        'total_count' => $totalCount
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
