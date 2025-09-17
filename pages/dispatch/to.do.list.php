<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    header('Location: ../sign-in.php');
    exit();
}

$current_user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];

// Fetch users for assignment dropdown
// Get user types from tbluser - exclude drivers
$dept_stmt = $conn->prepare("SELECT DISTINCT user_type FROM tbluser WHERE user_type IS NOT NULL AND user_type != '' AND user_type != 'driver' ORDER BY user_type");
$dept_stmt->execute();
$user_types = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all users for initial display (including profile photo) - exclude drivers
$stmt = $conn->prepare("SELECT id, name, user_type, profile_photo FROM tbluser WHERE user_type != 'driver' ORDER BY user_type, name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form actions using switch statement for clarity
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add_todo':
    $project_name = trim($_POST['project_name'] ?? '');
    $task_name = trim($_POST['task_name'] ?? '');
    $subtask_name = trim($_POST['subtask_name'] ?? '');
    $assigned_users = $_POST['assigned_users'] ?? [];
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $created_by = $current_user_id;
    
    if (!empty($project_name) && !empty($task_name) && !empty($start_date) && !empty($end_date)) {
        $stmt = $conn->prepare("INSERT INTO todo_list (project_name, task_name, subtask_name, assigned_users, start_date, end_date, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $assigned_users_json = json_encode($assigned_users);
        $stmt->execute([$project_name, $task_name, $subtask_name, $assigned_users_json, $start_date, $end_date, $created_by]);
    }
        break;
        
    case 'edit_todo':
        $edit_todo_id = $_POST['edit_todo_id'] ?? null;
        $edit_project_name = trim($_POST['edit_project_name'] ?? '');
        $edit_task_name = trim($_POST['edit_task_name'] ?? '');
        $edit_subtask_name = trim($_POST['edit_subtask_name'] ?? '');
        $edit_assigned_users = $_POST['edit_assigned_users'] ?? [];
        $edit_start_date = $_POST['edit_start_date'] ?? '';
        $edit_end_date = $_POST['edit_end_date'] ?? '';
        
        if ($edit_todo_id && !empty($edit_project_name) && !empty($edit_task_name) && !empty($edit_start_date) && !empty($edit_end_date)) {
            try {
                $stmt = $conn->prepare("UPDATE todo_list SET project_name = ?, task_name = ?, subtask_name = ?, assigned_users = ?, start_date = ?, end_date = ? WHERE id = ?");
                $edit_assigned_users_json = json_encode($edit_assigned_users);
                $result = $stmt->execute([$edit_project_name, $edit_task_name, $edit_subtask_name, $edit_assigned_users_json, $edit_start_date, $edit_end_date, $edit_todo_id]);
                
                if ($result) {
                    $_SESSION['status_message'] = 'Task updated successfully!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $_SESSION['error_message'] = 'Failed to update task.';
                }
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = 'Please fill in all required fields.';
        }
        break;
        
    case 'delete_todo':
        $delete_todo_id = $_POST['todo_id'] ?? null;
        
        if ($delete_todo_id) {
            try {
                $stmt = $conn->prepare("DELETE FROM todo_list WHERE id = ?");
                $result = $stmt->execute([$delete_todo_id]);
                
                if ($result) {
                    $_SESSION['status_message'] = 'Task deleted successfully!';
                    header('Location: ' . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    $_SESSION['error_message'] = 'Failed to delete task.';
                }
            } catch (Exception $e) {
                $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
            }
        } else {
            $_SESSION['error_message'] = 'Invalid task ID.';
        }
        break;
}

// Handle status updates
if ($_POST['action'] ?? '' === 'update_status') {
    $todo_id = $_POST['todo_id'] ?? null;
    $is_completed = isset($_POST['is_completed']) ? ($_POST['is_completed'] ? 1 : 0) : 0;
    
    if ($todo_id) {
        try {
            // First check if the is_completed column exists, if not create it
            $check_columns = $conn->query("SHOW COLUMNS FROM todo_list LIKE 'is_completed'");
            if ($check_columns->rowCount() == 0) {
                $conn->exec("ALTER TABLE todo_list ADD COLUMN is_completed TINYINT(1) DEFAULT 0");
                $conn->exec("ALTER TABLE todo_list ADD COLUMN completed_at DATETIME NULL");
            }
            
            if ($is_completed) {
                // Task is being marked as completed
                // First update the status in todo_list
                $update_stmt = $conn->prepare("UPDATE todo_list SET is_completed = 1, completed_at = NOW() WHERE id = ?");
                $update_result = $update_stmt->execute([$todo_id]);
                
                if ($update_result) {
                    // Now move it to completed_tasks table
                    $get_task = $conn->prepare("SELECT * FROM todo_list WHERE id = ?");
                    $get_task->execute([$todo_id]);
                    $task = $get_task->fetch(PDO::FETCH_ASSOC);
                    
                    if ($task) {
                        // Get creator name
                        $creator_name = '';
                        if ($task['created_by']) {
                            $creator_stmt = $conn->prepare("SELECT name FROM tbladmin WHERE id = ?");
                            $creator_stmt->execute([$task['created_by']]);
                            $creator_result = $creator_stmt->fetch(PDO::FETCH_ASSOC);
                            if (!$creator_result) {
                                $creator_stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
                                $creator_stmt->execute([$task['created_by']]);
                                $creator_result = $creator_stmt->fetch(PDO::FETCH_ASSOC);
                            }
                            $creator_name = $creator_result['name'] ?? 'Unknown';
                        }
                        
                        // Insert into completed_tasks table
                        $insert_completed = $conn->prepare("
                            INSERT INTO completed_tasks (
                                original_task_id, project_name, task_name, subtask_name, 
                                assigned_users, start_date, end_date, created_by, 
                                created_by_name, created_at, completed_at, completed_by, completion_notes
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)
                        ");
                        
                        $insert_result = $insert_completed->execute([
                            $task['id'],
                            $task['project_name'],
                            $task['task_name'],
                            $task['subtask_name'],
                            $task['assigned_users'],
                            $task['start_date'],
                            $task['end_date'],
                            $task['created_by'],
                            $creator_name,
                            $task['created_at'],
                            $current_user_id,
                            $completion_notes
                        ]);
                        
                        if ($insert_result) {
                            // Now delete from todo_list table
                            $delete_stmt = $conn->prepare("DELETE FROM todo_list WHERE id = ?");
                            $delete_result = $delete_stmt->execute([$todo_id]);
                            
                            if ($delete_result) {
                                $_SESSION['status_message'] = 'Task completed and moved to completed tasks!';
                            } else {
                                $_SESSION['error_message'] = 'Task completed but failed to remove from active list.';
                            }
                        } else {
                            $_SESSION['error_message'] = 'Failed to move task to completed list.';
                        }
                    }
                } else {
                    $_SESSION['error_message'] = 'Failed to update task status.';
                }
            } else {
                // Task is being marked as pending - just update the status
                $stmt = $conn->prepare("UPDATE todo_list SET is_completed = 0, completed_at = NULL WHERE id = ?");
                $result = $stmt->execute([$todo_id]);
                
                if ($result) {
                    $_SESSION['status_message'] = 'Task marked as pending successfully!';
                } else {
                    $_SESSION['error_message'] = 'Failed to update task status.';
                }
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($_POST['action'] ?? '' === 'delete_todo') {
    $todo_id = $_POST['todo_id'] ?? null;
    
    if ($todo_id) {
        $stmt = $conn->prepare("DELETE FROM todo_list WHERE id = ?");
        $stmt->execute([$todo_id]);
    }
}

// Fetch todo items (only pending tasks)
$stmt = $conn->prepare("
    SELECT tl.*, 
           CASE WHEN tl.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = tl.created_by)
                ELSE (SELECT name FROM tbluser WHERE id = tl.created_by) END as created_by_name
    FROM todo_list tl 
    WHERE tl.is_completed = 0 OR tl.is_completed IS NULL
    ORDER BY tl.created_at DESC
");
$stmt->execute();
$todo_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>To-Do List - Asset Transport</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }

        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }

        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }

        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }

        .todo-card {
            border: none;
            border-radius: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 1.5rem;
            height: 380px;
            display: flex;
            flex-direction: column;
        }
        .todo-card:hover {
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
        }
        .todo-card.completed {
            opacity: 0.6;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .todo-card.completed .task-name {
            text-decoration: line-through;
            color: #6c757d;
        }
        .todo-card .card-body {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .assigned-users {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 0.5rem;
        }
        .user-badge {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            color: #1565c0;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: 1px solid rgba(21, 101, 192, 0.1);
        }
        .date-range {
            color: #495057;
            font-size: 0.85rem;
            font-weight: 500;
            background: rgba(108, 117, 125, 0.1);
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .status-badge {
            font-size: 0.7rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-control, .form-select {
            border-radius: 12px;
            border: 2px solid #e9ecef;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.25);
        }
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #4338ca 0%, #5855eb 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.3);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #868e96 100%);
            border: none;
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268 0%, #727b84 100%);
            transform: translateY(-2px);
        }
        .modal-content {
            border-radius: 20px;
            border: none;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        .modal-header {
            border-bottom: 1px solid #e9ecef;
            padding: 1.5rem 2rem;
            border-radius: 20px 20px 0 0;
        }
        .modal-body {
            padding: 2rem;
        }
        .modal-footer {
            border-top: 1px solid #e9ecef;
            padding: 1.5rem 2rem;
            border-radius: 0 0 20px 20px;
        }
        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .task-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
        }
        .project-info {
            background: rgba(79, 70, 229, 0.1);
            padding: 8px 12px;
            border-radius: 8px;
            margin-bottom: 0.75rem;
        }
        .project-info strong {
            color: #4f46e5;
            font-weight: 600;
        }
        .dropdown-menu {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .dropdown-item {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin: 2px 8px;
            transition: all 0.2s ease;
        }
                 .dropdown-item:hover {
             background: rgba(79, 70, 229, 0.1);
             color: #4f46e5;
         }
         
         .user-selection-container {
             background: rgba(255, 255, 255, 0.8) !important;
             border: 2px solid #e9ecef !important;
             transition: all 0.3s ease;
         }
         
         .user-selection-container:hover {
             border-color: #4f46e5 !important;
             box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.1);
         }
         
         .form-check-input {
             width: 1.2rem;
             height: 1.2rem;
             margin-top: 0.1rem;
             border: 2px solid #d1d5db;
             border-radius: 4px;
             transition: all 0.2s ease;
         }
         
         .form-check-input:checked {
             background-color: #4f46e5;
             border-color: #4f46e5;
             box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.25);
         }
         
         .form-check-input:focus {
             border-color: #4f46e5;
             box-shadow: 0 0 0 0.2rem rgba(79, 70, 229, 0.25);
         }
         
         .form-check-label {
             font-size: 0.95rem;
             padding-left: 0.5rem;
             transition: color 0.2s ease;
         }
         
         .form-check-label:hover {
             color: #4f46e5 !important;
         }
         
         .user-item {
             transition: all 0.2s ease;
             border-radius: 8px;
             padding: 0.5rem;
         }
         
         .user-item:hover {
             background: rgba(79, 70, 229, 0.05);
             transform: translateX(2px);
         }
         
         .user-avatar img,
         .user-avatar div {
             transition: all 0.2s ease;
         }
         
         .user-item:hover .user-avatar img,
         .user-item:hover .user-avatar div {
             transform: scale(1.05);
             border-color: #4f46e5;
         }
         
         .user-info {
             line-height: 1.2;
         }
         
         .form-check-input:checked + .d-flex .user-avatar img,
         .form-check-input:checked + .d-flex .user-avatar div {
             border-color: #10b981;
             box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
         }

        .page-header {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(8px);
        }

        .page-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            font-size: 1.1rem;
            color: #4f5d75;
            font-weight: 500;
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
                padding: 1rem;
                border-radius: 0 0 24px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <!-- Page Header -->
                <?php if (isset($_SESSION['status_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['status_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['status_message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <div class="page-header mb-4 mt-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="page-title">
                                <i class="fas fa-list-check me-2"></i>To-Do List
                            </div>
                            <div class="page-subtitle">Manage your tasks and projects</div>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTodoModal">
                            <i class="fas fa-plus me-2"></i>Add New Task
                        </button>
                    </div>
                </div>

                <!-- Todo Items -->
                <div class="row">
                    <?php foreach ($todo_items as $item): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card todo-card <?php echo $item['is_completed'] ? 'completed' : ''; ?>">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       onchange="updateStatus(<?php echo $item['id']; ?>, this.checked)">
                                            </div>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" onclick="editTodo(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['project_name']); ?>', '<?php echo htmlspecialchars($item['task_name']); ?>', '<?php echo htmlspecialchars($item['subtask_name'] ?? ''); ?>', '<?php echo htmlspecialchars($item['start_date']); ?>', '<?php echo htmlspecialchars($item['end_date']); ?>', '<?php echo htmlspecialchars($item['assigned_users']); ?>')">
                                                    <i class="fas fa-edit me-2"></i>Edit
                                                </a></li>
                                                    <li><a class="dropdown-item" href="#" onclick="deleteTodo(<?php echo $item['id']; ?>)">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        
                                        <h6 class="card-title task-name"><?php echo htmlspecialchars($item['task_name']); ?></h6>
                                        
                                        <div class="project-info">
                                            <strong>Project:</strong> <?php echo htmlspecialchars($item['project_name']); ?>
                                        </div>
                                        
                                        <?php if (!empty($item['subtask_name'])): ?>
                                            <div class="project-info" style="background: rgba(34, 197, 94, 0.1);">
                                                <strong style="color: #22c55e;">Subtask:</strong> <?php echo htmlspecialchars($item['subtask_name']); ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="date-range mb-2">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('M j', strtotime($item['start_date'])); ?> - 
                                            <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                        </div>
                                        
                                        <?php if (!empty($item['assigned_users'])): ?>
                                            <div class="assigned-users mb-3">
                                                <div style="font-size: 0.8rem; font-weight: 600; color: #374151; margin-bottom: 0.5rem;">Assigned Team Members:</div>
                                                <?php 
                                                $assigned = json_decode($item['assigned_users'], true);
                                                foreach ($assigned as $user_id):
                                                    $user_name = '';
                                                    foreach ($users as $user) {
                                                        if ($user['id'] == $user_id) {
                                                            $user_name = $user['name'];
                                                            break;
                                                        }
                                                    }
                                                ?>
                                                    <span class="user-badge"><?php echo htmlspecialchars($user_name); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <span class="status-badge bg-warning">
                                                ⏳ Pending
                                            </span>
                                            <small class="text-muted" style="font-size: 0.8rem; font-weight: 500;">
                                                <i class="fas fa-user me-1"></i>Created by <?php echo htmlspecialchars($item['created_by_name']); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Todo Modal -->
    <div class="modal fade" id="addTodoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                                 <div class="modal-header">
                     <h5 class="modal-title" style="font-weight: 700; color: #1f2937;">
                         <i class="fas fa-plus me-2" style="color: #4f46e5;"></i>Create New Task
                     </h5>
                     <button type="button" class="btn-close" data-bs-dismiss="modal" style="font-size: 1.2rem;"></button>
                 </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_todo">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Project Name *</label>
                                <input type="text" class="form-control" name="project_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Task Name *</label>
                                <input type="text" class="form-control" name="task_name" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subtask Name</label>
                            <input type="text" class="form-control" name="subtask_name">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" required>
                            </div>
                        </div>
                                                 <div class="mb-3">
                             <label class="form-label">
                                 <i class="fas fa-users me-2"></i>User Type
                                         </label>
                             <select class="form-select" id="userTypeSelect" onchange="filterUsersByUserType()">
                                 <option value="">👥 All User Types</option>
                                 <?php foreach ($user_types as $type): ?>
                                     <option value="<?php echo htmlspecialchars($type['user_type']); ?>">
                                         👤 <?php echo htmlspecialchars($type['user_type']); ?>
                                     </option>
                                 <?php endforeach; ?>
                             </select>
                             <small class="text-muted">Select a user type to see users from that category</small>
                             </div>
                         <div class="mb-3">
                             <label class="form-label">
                                 <i class="fas fa-users me-2"></i>Assign To
                                 <span id="userCount" class="badge bg-primary ms-2"><?php echo count($users); ?> users</span>
                             </label>
                             <div class="user-selection-container" style="max-height: 200px; overflow-y: auto; border: 2px solid #e9ecef; border-radius: 12px; padding: 1rem; background: #f8fafc;">
                                 <div id="noUsersMessage" class="text-center text-muted py-3" style="display: none;">
                                     <i class="fas fa-users-slash fa-2x mb-2"></i>
                                     <p class="mb-0">No users found in this department</p>
                         </div>
                                 <?php foreach ($users as $user): ?>
                                     <div class="form-check mb-3 user-item" data-user-type="<?php echo htmlspecialchars($user['user_type'] ?? ''); ?>">
                                         <div class="d-flex align-items-center">
                                             <input class="form-check-input me-3" type="checkbox" name="assigned_users[]" value="<?php echo $user['id']; ?>" id="user_<?php echo $user['id']; ?>">
                                             <div class="d-flex align-items-center flex-grow-1">
                                                 <div class="user-avatar me-3">
                                                     <?php if (!empty($user['profile_photo'])): ?>
                                                         <?php
                                                         // Handle different profile photo path formats
                                                         $photo_path = $user['profile_photo'];
                                                         if (strpos($photo_path, 'uploads/') === 0) {
                                                             // Path starts with 'uploads/' - add project path
                                                             $photo_src = '/projectasset/' . $photo_path;
                                                         } elseif (strpos($photo_path, '/') === 0) {
                                                             // Path starts with '/' - already absolute
                                                             $photo_src = $photo_path;
                                                         } else {
                                                             // Just filename - assume it's in profile_photos folder
                                                             $photo_src = '/projectasset/uploads/profile_photos/' . $photo_path;
                                                         }
                                                         ?>
                                                         <img src="<?php echo htmlspecialchars($photo_src); ?>" 
                                                              alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                                              class="rounded-circle" 
                                                              style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #e2e8f0;">
                                                     <?php else: ?>
                                                         <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                                              style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: 600; font-size: 14px; border: 2px solid #e2e8f0;">
                                                             <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                                                     <?php endif; ?>
                     </div>
                                                 <div class="user-info">
                                                     <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></div>
                                                     <?php if (!empty($user['user_type'])): ?>
                                                         <small class="text-muted"><?php echo htmlspecialchars($user['user_type']); ?></small>
                                                     <?php endif; ?>
            </div>
        </div>
    </div>
                </div>
                                 <?php endforeach; ?>
                             </div>
                             <small class="text-muted">Check the boxes for users you want to assign this task to</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                         <button type="submit" class="btn btn-primary">
                             <i class="fas fa-check me-2"></i>Create Task
                    </button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function updateStatus(todoId, isCompleted) {
            // Get the checkbox element
            const checkbox = document.querySelector(`input[type="checkbox"][onchange*="${todoId}"]`);
            
            if (isCompleted) {
                // First ask for confirmation before completing the task
                Swal.fire({
                    title: 'Complete Task?',
                    text: 'Are you sure you want to mark this task as complete?',
                    icon: 'question',
                    confirmButtonText: 'Yes, Complete',
                    showCancelButton: true,
                    cancelButtonText: 'Cancel',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    confirmButtonColor: '#10b981',
                    cancelButtonColor: '#6b7280'
                }).then((confirmResult) => {
                    if (confirmResult.isConfirmed) {
                        // User confirmed completion - now show success and ask about redirect
                        Swal.fire({
                            title: 'Task Completed!',
                            text: 'Great job! This task has been marked as complete.',
                            icon: 'success',
                            confirmButtonText: 'View Completed Tasks',
                            showCancelButton: true,
                            cancelButtonText: 'Stay Here',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            confirmButtonColor: '#10b981',
                            cancelButtonColor: '#6b7280'
                        }).then((redirectResult) => {
                            // Now submit the form after user makes choice about redirect
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.innerHTML = `
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="todo_id" value="${todoId}">
                                <input type="hidden" name="is_completed" value="1">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                            
                            // Redirect if user chose to view completed tasks
                            if (redirectResult.isConfirmed) {
                                setTimeout(() => {
                                    window.location.href = 'complete_task.php';
                                }, 100);
                            }
                        });
            } else {
                        // User cancelled - uncheck the checkbox to restore original state
                        if (checkbox) {
                            checkbox.checked = false;
                        }
                    }
                });
            } else {
                // For unchecking (marking as pending), submit immediately
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="todo_id" value="${todoId}">
                    <input type="hidden" name="is_completed" value="0">
            `;
            document.body.appendChild(form);
            form.submit();
        }
        }

        function deleteTodo(todoId) {
            if (confirm('Are you sure you want to delete this task?')) {
                // Create a simple form for deletion only
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_todo">
                    <input type="hidden" name="todo_id" value="${todoId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Set default dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const nextWeek = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
            
            document.querySelector('input[name="start_date"]').value = today;
            document.querySelector('input[name="end_date"]').value = nextWeek;
        });
        
        function filterUsersByUserType() {
            const selectedUserType = document.getElementById('userTypeSelect').value;
            const userItems = document.querySelectorAll('.user-item');
            const noUsersMessage = document.getElementById('noUsersMessage');
            const userCount = document.getElementById('userCount');
            
            let visibleCount = 0;
            let hasVisibleUsers = false;
            
            userItems.forEach(item => {
                const userType = item.getAttribute('data-user-type');
                
                if (selectedUserType === '' || userType === selectedUserType) {
                    item.style.display = 'block';
                    visibleCount++;
                    hasVisibleUsers = true;
                } else {
                    item.style.display = 'none';
                    // Uncheck hidden users
                    const checkbox = item.querySelector('input[type="checkbox"]');
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }
            });
            
            // Update user count badge
            if (userCount) {
                userCount.textContent = `${visibleCount} users`;
                userCount.className = selectedUserType ? 'badge bg-info ms-2' : 'badge bg-primary ms-2';
            }
            
            // Show/hide no users message
            if (noUsersMessage) {
                if (hasVisibleUsers) {
                    noUsersMessage.style.display = 'none';
                } else {
                    noUsersMessage.style.display = 'block';
                }
            }
            
            // Update user type select styling
            const userTypeSelect = document.getElementById('userTypeSelect');
            if (userTypeSelect) {
                if (selectedUserType) {
                    userTypeSelect.classList.add('border-success');
                    userTypeSelect.classList.remove('border-primary');
                } else {
                    userTypeSelect.classList.remove('border-success');
                    userTypeSelect.classList.add('border-primary');
                }
            }
        }

        function editTodo(todoId, projectName, taskName, subtaskName, startDate, endDate, assignedUsers) {
            // Populate the edit modal with current values
            document.getElementById('edit_todo_id').value = todoId;
            document.getElementById('edit_project_name').value = projectName;
            document.getElementById('edit_task_name').value = taskName;
            document.getElementById('edit_subtask_name').value = subtaskName;
            document.getElementById('edit_start_date').value = startDate;
            document.getElementById('edit_end_date').value = endDate;
            
            // Clear previous selections
            const editUserCheckboxes = document.querySelectorAll('#editTodoModal input[name="edit_assigned_users[]"]');
            editUserCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            
            // Check the previously assigned users
            if (assignedUsers && assignedUsers !== 'null') {
                try {
                    const assigned = JSON.parse(assignedUsers);
                    assigned.forEach(userId => {
                        const checkbox = document.querySelector(`#editTodoModal input[name="edit_assigned_users[]"][value="${userId}"]`);
                        if (checkbox) {
                            checkbox.checked = true;
                        }
                    });
                } catch (e) {
                    console.error('Error parsing assigned users:', e);
                }
            }
            
            // Show the edit modal
            const editModal = new bootstrap.Modal(document.getElementById('editTodoModal'));
            editModal.show();
        }

        function filterEditUsersByUserType() {
            const selectedUserType = document.getElementById('edit_userTypeSelect').value;
            const userItems = document.querySelectorAll('#editTodoModal .user-item');
            const noUsersMessage = document.getElementById('edit_noUsersMessage');
            const userCount = document.getElementById('edit_userCount');
            
            let visibleCount = 0;
            let hasVisibleUsers = false;
            
            userItems.forEach(item => {
                const userType = item.getAttribute('data-user-type');
                
                if (selectedUserType === '' || userType === selectedUserType) {
                    item.style.display = 'block';
                    visibleCount++;
                    hasVisibleUsers = true;
                } else {
                    item.style.display = 'none';
                    // Uncheck hidden users
                    const checkbox = item.querySelector('input[type="checkbox"]');
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }
            });
            
            // Update user count badge
            if (userCount) {
                userCount.textContent = `${visibleCount} users`;
                userCount.className = selectedUserType ? 'badge bg-info ms-2' : 'badge bg-primary ms-2';
            }
            
            // Show/hide no users message
            if (noUsersMessage) {
                if (hasVisibleUsers) {
                    noUsersMessage.style.display = 'none';
                } else {
                    noUsersMessage.style.display = 'block';
                }
            }
            
            // Update user type select styling
            const userTypeSelect = document.getElementById('edit_userTypeSelect');
            if (userTypeSelect) {
                if (selectedUserType) {
                    userTypeSelect.classList.add('border-success');
                    userTypeSelect.classList.remove('border-primary');
                } else {
                    userTypeSelect.classList.remove('border-success');
                    userTypeSelect.classList.add('border-primary');
                }
            }
        }
    </script>

    <!-- Edit Todo Modal -->
    <div class="modal fade" id="editTodoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" style="font-weight: 700; color: #1f2937;">
                        <i class="fas fa-edit me-2" style="color: #4f46e5;"></i>Edit Task
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_todo">
                        <input type="hidden" name="edit_todo_id" id="edit_todo_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-project-diagram me-2"></i>Project Name
                                    </label>
                                    <input type="text" class="form-control" name="edit_project_name" id="edit_project_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-tasks me-2"></i>Task Name
                                    </label>
                                    <input type="text" class="form-control" name="edit_task_name" id="edit_task_name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-list-ul me-2"></i>Subtask (Optional)
                            </label>
                            <input type="text" class="form-control" name="edit_subtask_name" id="edit_subtask_name" placeholder="Enter subtask details if any">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-calendar-plus me-2"></i>Start Date
                                    </label>
                                    <input type="date" class="form-control" name="edit_start_date" id="edit_start_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-calendar-check me-2"></i>End Date
                                    </label>
                                    <input type="date" class="form-control" name="edit_end_date" id="edit_end_date" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-users me-2"></i>User Type
                            </label>
                            <select class="form-select" id="edit_userTypeSelect" onchange="filterEditUsersByUserType()">
                                <option value="">👥 All User Types</option>
                                <?php foreach ($user_types as $type): ?>
                                    <option value="<?php echo htmlspecialchars($type['user_type']); ?>">
                                        👤 <?php echo htmlspecialchars($type['user_type']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Select a user type to see users from that category</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-users me-2"></i>Assign To
                                <span id="edit_userCount" class="badge bg-primary ms-2"><?php echo count($users); ?> users</span>
                            </label>
                            <div class="user-selection-container" style="max-height: 200px; overflow-y: auto; border: 2px solid #e9ecef; border-radius: 12px; padding: 1rem; background: #f8fafc;">
                                <div id="edit_noUsersMessage" class="text-center text-muted py-3" style="display: none;">
                                    <i class="fas fa-users-slash fa-2x mb-2"></i>
                                    <p class="mb-0">No users found in this department</p>
                                </div>
                                <?php foreach ($users as $user): ?>
                                    <div class="form-check mb-3 user-item" data-user-type="<?php echo htmlspecialchars($user['user_type'] ?? ''); ?>">
                                        <div class="d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="edit_assigned_users[]" value="<?php echo $user['id']; ?>" id="edit_user_<?php echo $user['id']; ?>">
                                            <div class="d-flex align-items-center flex-grow-1">
                                                <div class="user-avatar me-3">
                                                    <?php if (!empty($user['profile_photo'])): ?>
                                                        <?php
                                                        // Handle different profile photo path formats
                                                        $photo_path = $user['profile_photo'];
                                                        if (strpos($photo_path, 'uploads/') === 0) {
                                                            // Path starts with 'uploads/' - add project path
                                                            $photo_src = '/projectasset/' . $photo_path;
                                                        } elseif (strpos($photo_path, '/') === 0) {
                                                            // Path starts with '/' - already absolute
                                                            $photo_src = $photo_path;
                                                        } else {
                                                            // Just filename - assume it's in profile_photos folder
                                                            $photo_src = '/projectasset/uploads/profile_photos/' . $photo_path;
                                                        }
                                                        ?>
                                                        <img src="<?php echo htmlspecialchars($photo_src); ?>" 
                                                             alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                                             class="rounded-circle" 
                                                             style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #e2e8f0;">
                                                    <?php else: ?>
                                                        <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                                             style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-weight: 600; font-size: 14px; border: 2px solid #e2e8f0;">
                                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-info">
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></div>
                                                    <?php if (!empty($user['user_type'])): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['user_type']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Check the boxes for users you want to assign this task to</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
