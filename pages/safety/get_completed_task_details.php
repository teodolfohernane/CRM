<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in and is safety type
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'safety') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if task ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid task ID']);
    exit();
}

$task_id = (int)$_GET['id'];

try {
    // Get task details from completed_tasks table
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
        echo json_encode(['success' => false, 'message' => 'Safety task not found']);
        exit();
    }
    
    // Get assigned users names
    $assigned_users_names = 'Unassigned';
    if (!empty($task['assigned_users'])) {
        $assigned = json_decode($task['assigned_users'], true);
        if (is_array($assigned) && !empty($assigned)) {
            $assigned_names = [];
            
            // Get user names from tbluser table
            $user_ids = implode(',', array_map('intval', $assigned));
            $users_stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE id IN ($user_ids)");
            $users_stmt->execute();
            $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get admin names from tbladmin table
            $admin_stmt = $conn->prepare("SELECT id, name FROM tbladmin WHERE id IN ($user_ids)");
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Combine all names
            foreach ($assigned as $user_id) {
                foreach ($users as $user) {
                    if ($user['id'] == $user_id) {
                        $assigned_names[] = $user['name'];
                        break;
                    }
                }
                foreach ($admins as $admin) {
                    if ($admin['id'] == $user_id) {
                        $assigned_names[] = $admin['name'];
                        break;
                    }
                }
            }
            
            if (!empty($assigned_names)) {
                $assigned_users_names = implode(', ', $assigned_names);
            }
        }
    }
    
    // Add assigned users names to task data
    $task['assigned_users_names'] = $assigned_users_names;
    
    echo json_encode([
        'success' => true,
        'task' => $task
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
