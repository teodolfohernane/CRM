<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$task_id = $_GET['id'] ?? null;

if (!$task_id) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
    exit();
}

try {
    // Get task details
    $stmt = $conn->prepare("
        SELECT ct.*, 
               CASE 
                   WHEN ct.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = ct.created_by)
                   WHEN ct.created_by IN (SELECT id FROM tbluser) THEN (SELECT name FROM tbluser WHERE id = ct.created_by)
                   ELSE ct.created_by_name
               END as creator_name,
               'Unknown' as completed_by_name
        FROM completed_tasks ct 
        WHERE ct.id = ?
    ");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$task) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        exit();
    }
    
    // Get assigned users names
    $assigned_users_names = 'Unassigned';
    if (!empty($task['assigned_users'])) {
        $assigned = json_decode($task['assigned_users'], true);
        if ($assigned && is_array($assigned)) {
            $user_names = [];
            $user_stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
            
            foreach ($assigned as $user_id) {
                $user_stmt->execute([$user_id]);
                $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
                if ($user) {
                    $user_names[] = $user['name'];
                }
            }
            
            if (!empty($user_names)) {
                $assigned_users_names = implode(', ', $user_names);
            }
        }
    }
    
    $task['assigned_users_names'] = $assigned_users_names;
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'task' => $task
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
