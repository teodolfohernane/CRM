<?php
session_start();
require_once '../../../config/db_connect.php';

// Check if driver is logged in
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$driver_id = $_SESSION['driver_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Get unread notifications with file details
        $stmt = $conn->prepare("
            SELECT 
                n.id as notification_id,
                n.created_at,
                n.message,
                f.original_name,
                f.file_type,
                u.name as sent_by_name
            FROM rate_confirmation_notifications n
            JOIN rate_confirmation_files f ON n.file_id = f.id
            LEFT JOIN tbluser u ON f.uploaded_by = u.id
            WHERE n.driver_id = ? AND n.is_read = 0
            ORDER BY n.created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$driver_id]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get count of unread notifications
        $count_stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM rate_confirmation_notifications 
            WHERE driver_id = ? AND is_read = 0
        ");
        $count_stmt->execute([$driver_id]);
        $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => intval($count_result['count'])
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?> 