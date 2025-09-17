<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in and is admin
if(!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

switch($action) {
    case 'create_project':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tblprojects (name, description, start_date, end_date, status, created_by)
                VALUES (?, ?, ?, ?, 'active', ?)
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['start_date'],
                $_POST['end_date'] ?: null,
                $_SESSION['admin_id']
            ]);
            $project_id = $conn->lastInsertId();
            
            // Add creator as project member
            $stmt = $conn->prepare("
                INSERT INTO tblproject_members (project_id, user_id, role)
                VALUES (?, ?, 'admin')
            ");
            $stmt->execute([$project_id, $_SESSION['admin_id']]);
            
            $response = ['success' => true, 'project_id' => $project_id];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'delete_project':
        try {
            $stmt = $conn->prepare("DELETE FROM tblprojects WHERE id = ? AND created_by = ?");
            $stmt->execute([$_POST['project_id'], $_SESSION['admin_id']]);
            $response = ['success' => true];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'create_task':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tblproject_tasks (project_id, title, description, assigned_to, due_date, priority, status)
                VALUES (?, ?, ?, ?, ?, ?, 'todo')
            ");
            $stmt->execute([
                $_POST['project_id'],
                $_POST['title'],
                $_POST['description'],
                $_POST['assigned_to'] ?: null,
                $_POST['due_date'],
                $_POST['priority']
            ]);
            $response = ['success' => true, 'task_id' => $conn->lastInsertId()];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'update_task_status':
        try {
            $stmt = $conn->prepare("
                UPDATE tblproject_tasks 
                SET status = ? 
                WHERE id = ? AND project_id = ?
            ");
            $stmt->execute([
                $_POST['status'],
                $_POST['task_id'],
                $_POST['project_id']
            ]);
            $response = ['success' => true];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'add_task_comment':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tbltask_comments (task_id, user_id, comment)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $_POST['task_id'],
                $_SESSION['admin_id'],
                $_POST['comment']
            ]);
            $response = ['success' => true, 'comment_id' => $conn->lastInsertId()];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'create_message':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tblproject_messages (project_id, user_id, title, message)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['project_id'],
                $_SESSION['admin_id'],
                $_POST['title'],
                $_POST['message']
            ]);
            $response = ['success' => true, 'message_id' => $conn->lastInsertId()];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'create_event':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tblproject_events (project_id, title, description, start_datetime, end_datetime, event_type, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['project_id'],
                $_POST['title'],
                $_POST['description'],
                $_POST['start_datetime'],
                $_POST['end_datetime'],
                $_POST['event_type'],
                $_SESSION['admin_id']
            ]);
            $response = ['success' => true, 'event_id' => $conn->lastInsertId()];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'upload_file':
        try {
            if (!isset($_FILES['file'])) {
                throw new Exception('No file uploaded');
            }

            $file = $_FILES['file'];
            $file_name = $file['name'];
            $file_size = $file['size'];
            $file_tmp = $file['tmp_name'];
            $file_type = $file['type'];

            // Generate unique filename
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $new_file_name = uniqid() . '.' . $file_ext;
            $upload_path = '../../uploads/project_files/' . $new_file_name;

            // Create directory if it doesn't exist
            if (!file_exists('../../uploads/project_files/')) {
                mkdir('../../uploads/project_files/', 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_path)) {
                $stmt = $conn->prepare("
                    INSERT INTO tblproject_files (project_id, file_name, file_path, file_size, file_type, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_POST['project_id'],
                    $file_name,
                    $new_file_name,
                    $file_size,
                    $file_type,
                    $_SESSION['admin_id']
                ]);
                $response = ['success' => true, 'file_id' => $conn->lastInsertId()];
            } else {
                throw new Exception('Failed to move uploaded file');
            }
        } catch(Exception $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'submit_checkin':
        try {
            $stmt = $conn->prepare("
                INSERT INTO tblproject_checkins (project_id, user_id, question_id, answer)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['project_id'],
                $_SESSION['admin_id'],
                $_POST['question_id'],
                $_POST['answer']
            ]);
            $response = ['success' => true, 'checkin_id' => $conn->lastInsertId()];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;

    case 'get_project_stats':
        try {
            $project_id = $_POST['project_id'];
            
            // Get task statistics
            $stmt = $conn->prepare("
                SELECT 
                    COUNT(*) as total_tasks,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_tasks,
                    SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) as todo_tasks,
                    SUM(CASE WHEN status = 'review' THEN 1 ELSE 0 END) as review_tasks
                FROM tblproject_tasks
                WHERE project_id = ?
            ");
            $stmt->execute([$project_id]);
            $task_stats = $stmt->fetch();

            // Get overdue tasks
            $stmt = $conn->prepare("
                SELECT t.*, u.name as assigned_to_name
                FROM tblproject_tasks t
                LEFT JOIN tbluser u ON t.assigned_to = u.id
                WHERE t.project_id = ? 
                AND t.due_date < CURDATE()
                AND t.status != 'completed'
                ORDER BY t.due_date ASC
            ");
            $stmt->execute([$project_id]);
            $overdue_tasks = $stmt->fetchAll();

            // Get team workload
            $stmt = $conn->prepare("
                SELECT u.name, COUNT(t.id) as task_count
                FROM tblproject_members pm
                JOIN tbluser u ON pm.user_id = u.id
                LEFT JOIN tblproject_tasks t ON t.assigned_to = u.id AND t.project_id = pm.project_id
                WHERE pm.project_id = ?
                GROUP BY u.id, u.name
            ");
            $stmt->execute([$project_id]);
            $team_workload = $stmt->fetchAll();

            $response = [
                'success' => true,
                'task_stats' => $task_stats,
                'overdue_tasks' => $overdue_tasks,
                'team_workload' => $team_workload
            ];
        } catch(PDOException $e) {
            $response = ['success' => false, 'message' => $e->getMessage()];
        }
        break;
}

header('Content-Type: application/json');
echo json_encode($response);
?> 