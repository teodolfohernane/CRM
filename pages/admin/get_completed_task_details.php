<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$task_id = $_GET['id'] ?? null;

if (!$task_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
    exit();
}

try {
    $stmt = $conn->prepare("
        SELECT ct.*, 
               CASE 
                   WHEN ct.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = ct.created_by)
                   WHEN ct.created_by IN (SELECT id FROM tbluser) THEN (SELECT name FROM tbluser WHERE id = ct.created_by)
                   ELSE ct.created_by_name
               END as creator_name,
               CASE 
                   WHEN ct.completed_by IS NOT NULL THEN 
                       COALESCE(
                           (SELECT name FROM tbluser WHERE id = ct.completed_by),
                           (SELECT name FROM tbladmin WHERE id = ct.completed_by),
                           'Unknown'
                       )
                   ELSE 'Unknown'
               END as completed_by_name
        FROM completed_tasks ct 
        WHERE ct.id = ?
    ");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$task) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'task' => $task
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
