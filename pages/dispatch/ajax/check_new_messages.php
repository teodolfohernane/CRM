<?php
session_start();
require_once '../../../config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'check_unread_count') {
    $current_user_id = $_SESSION['admin_id'];
    $current_user_type = $_SESSION['user_type'] ?? 'dispatch';
    
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tblmessages WHERE receiver_id = ? AND receiver_type = ? AND seen = 0");
        $stmt->execute([$current_user_id, $current_user_type]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $unread_count = $result['count'];
        
        echo json_encode([
            'success' => true, 
            'unread_count' => $unread_count
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database error'
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid action'
    ]);
}
?> 