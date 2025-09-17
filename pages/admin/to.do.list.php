<?php

require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'helper/user_module_access.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: sign-in.php");
    exit();
}

$current_user_id = $_SESSION['admin_id'];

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
            $_SESSION['status_message'] = 'Task created successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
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
        
    case 'update_status':
        $todo_id = $_POST['todo_id'] ?? null;
        $is_completed = isset($_POST['is_completed']) ? ($_POST['is_completed'] ? 1 : 0) : 0;
        $completion_notes = $_POST['completion_notes'] ?? '';
        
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
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        break;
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
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>To-Do List - Asset Transport</title>
  <?php include 'includes/header_includes.php'; ?>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Status Messages -->
            <?php if (isset($_SESSION['status_message'])): ?>
                <script>
                    Swal.fire({
                        position: 'top-end',
                        icon: 'success',
                        title: '<?php echo $_SESSION['status_message']; ?>',
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true,
                        background: '#d1edff',
                        color: '#0c5460'
                    });
                </script>
                <?php unset($_SESSION['status_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <script>
                    Swal.fire({
                        position: 'top-end',
                        icon: 'error',
                        title: '<?php echo $_SESSION['error_message']; ?>',
                        showConfirmButton: false,
                        timer: 4000,
                        toast: true,
                        background: '#f8d7da',
                        color: '#721c24'
                    });
                </script>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <div class="d-lg-flex">
                                <div>
                                    <h5 class="mb-0 text-dark">📋 To-Do List</h5>
                                    <p class="text-sm mb-0 text-dark">Manage your tasks and projects</p>
                                </div>
                                <div class="ms-auto my-auto mt-lg-0 mt-4">
                                    <div class="ms-auto my-auto">
                                        <a href="complete_task.php" class="btn bg-gradient-success btn-sm mb-0">
                                            <i class="fas fa-check-circle"></i>&nbsp;&nbsp;View Completed
                                        </a>
                                        <button class="btn bg-gradient-primary btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#addTodoModal">
                                            <i class="fas fa-plus"></i>&nbsp;&nbsp;Add Task
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Todo Items -->
            <div class="row">
                <?php if (empty($todo_items)): ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-clipboard-list fa-3x text-secondary mb-3"></i>
                                <h5 class="text-secondary">No active tasks found</h5>
                                <p class="text-muted">Start by creating your first task!</p>
                                <button class="btn bg-gradient-primary" data-bs-toggle="modal" data-bs-target="#addTodoModal">
                                    <i class="fas fa-plus me-2"></i>Create New Task
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($todo_items as $item): ?>
                        <div class="col-xl-3 col-md-6 mb-xl-0 mb-4">
                            <div class="card card-blog card-plain" style="height: 380px; display: flex; flex-direction: column;">
                                <div class="position-relative">
                                    <div class="d-flex align-items-center p-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   onchange="updateStatus(<?php echo $item['id']; ?>, this.checked)"
                                                   <?php echo $item['is_completed'] ? 'checked' : ''; ?>
                                                   id="status_<?php echo $item['id']; ?>">
                                            <label for="status_<?php echo $item['id']; ?>" class="form-check-label">
                                                Mark as completed
                                            </label>
                                        </div>
                                        <div class="ms-auto">
                                            <div class="dropdown">
                                                <button class="btn btn-link text-secondary mb-0" data-bs-toggle="dropdown" id="dropdownMenuButton_<?php echo $item['id']; ?>">
                                                    <i class="fa fa-ellipsis-v text-xs"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton_<?php echo $item['id']; ?>">
                                                    <a class="dropdown-item" href="#" onclick="editTodo(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['project_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['task_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['subtask_name'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['start_date'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['end_date'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['assigned_users'], ENT_QUOTES); ?>')">
                                                        <i class="fas fa-edit me-2"></i>Edit
                                                    </a>
                                                    <a class="dropdown-item text-danger" href="#" onclick="deleteTodo(<?php echo $item['id']; ?>)">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body px-3 pt-0">
                                    <h5 class="font-weight-bolder"><?php echo htmlspecialchars($item['task_name']); ?></h5>
                                    <div class="text-gradient text-primary text-uppercase text-xs font-weight-bold mb-2">
                                        📁 <?php echo htmlspecialchars($item['project_name']); ?>
                                    </div>
                                    
                                    <?php if (!empty($item['subtask_name'])): ?>
                                        <div class="text-gradient text-success text-uppercase text-xs font-weight-bold mb-2">
                                            📝 <?php echo htmlspecialchars($item['subtask_name']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <p class="text-sm">
                                        <i class="fas fa-calendar text-primary me-1"></i>
                                        <?php echo date('M j', strtotime($item['start_date'])); ?> - 
                                        <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                    </p>
                                    
                                    <?php if (!empty($item['assigned_users'])): ?>
                                        <div class="mb-3">
                                            <p class="text-xs font-weight-bold mb-2">Assigned Team:</p>
                                            <div class="d-flex flex-wrap">
                                                <?php 
                                                $assigned = json_decode($item['assigned_users'], true);
                                                if ($assigned) {
                                                    foreach ($assigned as $user_id):
                                                        $user_name = '';
                                                        foreach ($users as $user) {
                                                            if ($user['id'] == $user_id) {
                                                                $user_name = $user['name'];
                                                                break;
                                                            }
                                                        }
                                                ?>
                                                    <span class="badge badge-sm bg-gradient-info me-1 mb-1"><?php echo htmlspecialchars($user_name); ?></span>
                                                <?php 
                                                    endforeach; 
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge badge-sm bg-gradient-warning">⏳ Pending</span>
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($item['created_by_name']); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Todo Modal -->
    <div class="modal fade" id="addTodoModal" tabindex="-1" role="dialog" aria-labelledby="addTodoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addTodoModalLabel">
                        <i class="fas fa-plus me-2 text-primary"></i>Create New Task
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_todo">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Project Name *</label>
                                    <input type="text" class="form-control" name="project_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Task Name *</label>
                                    <input type="text" class="form-control" name="task_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">Subtask Name (Optional)</label>
                            <input type="text" class="form-control" name="subtask_name">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Start Date *</label>
                                    <input type="date" class="form-control" name="start_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">End Date *</label>
                                    <input type="date" class="form-control" name="end_date" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">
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
                            <small class="form-text text-muted">Select a user type to see users from that category</small>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">
                                <i class="fas fa-users me-2"></i>Assign To
                                <span id="userCount" class="badge bg-primary ms-2"><?php echo count($users); ?> users</span>
                            </label>
                            <div class="user-selection-container border rounded p-3" style="max-height: 250px; overflow-y: auto; background: #f8f9fa;">
                                <div id="noUsersMessage" class="text-center text-muted py-3" style="display: none;">
                                    <i class="fas fa-users-slash fa-2x mb-2"></i>
                                    <p class="mb-0">No users found in this department</p>
                                </div>
                                <?php foreach ($users as $user): ?>
                                    <div class="form-check mb-2 user-item" data-user-type="<?php echo htmlspecialchars($user['user_type'] ?? ''); ?>">
                                        <div class="d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="assigned_users[]" value="<?php echo $user['id']; ?>" id="user_<?php echo $user['id']; ?>">
                                            <div class="d-flex align-items-center flex-grow-1">
                                                <div class="user-avatar me-3">
                                                    <?php if (!empty($user['profile_photo'])): ?>
                                                        <?php
                                                        $photo_path = $user['profile_photo'];
                                                        if (strpos($photo_path, 'uploads/') === 0) {
                                                            $photo_src = '/projectasset/' . $photo_path;
                                                        } elseif (strpos($photo_path, '/') === 0) {
                                                            $photo_src = $photo_path;
                                                        } else {
                                                            $photo_src = '/projectasset/uploads/profile_photos/' . $photo_path;
                                                        }
                                                        ?>
                                                        <img src="<?php echo htmlspecialchars($photo_src); ?>" 
                                                             alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                                             class="avatar avatar-sm rounded-circle">
                                                    <?php else: ?>
                                                        <div class="avatar avatar-sm rounded-circle bg-gradient-primary d-flex align-items-center justify-content-center text-white font-weight-bold">
                                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-info">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($user['name']); ?></h6>
                                                    <?php if (!empty($user['user_type'])): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['user_type']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="form-text text-muted">Check the boxes for users you want to assign this task to</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn bg-gradient-primary">
                            <i class="fas fa-check me-2"></i>Create Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Todo Modal -->
    <div class="modal fade" id="editTodoModal" tabindex="-1" role="dialog" aria-labelledby="editTodoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTodoModalLabel">
                        <i class="fas fa-edit me-2 text-primary"></i>Edit Task
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_todo">
                    <input type="hidden" name="edit_todo_id" id="edit_todo_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Project Name *</label>
                                    <input type="text" class="form-control" name="edit_project_name" id="edit_project_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Task Name *</label>
                                    <input type="text" class="form-control" name="edit_task_name" id="edit_task_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">Subtask Name (Optional)</label>
                            <input type="text" class="form-control" name="edit_subtask_name" id="edit_subtask_name">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">Start Date *</label>
                                    <input type="date" class="form-control" name="edit_start_date" id="edit_start_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-control-label">End Date *</label>
                                    <input type="date" class="form-control" name="edit_end_date" id="edit_end_date" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">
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
                            <small class="form-text text-muted">Select a user type to see users from that category</small>
                        </div>
                        <div class="form-group">
                            <label class="form-control-label">
                                <i class="fas fa-users me-2"></i>Assign To
                                <span id="edit_userCount" class="badge bg-primary ms-2"><?php echo count($users); ?> users</span>
                            </label>
                            <div class="user-selection-container border rounded p-3" style="max-height: 250px; overflow-y: auto; background: #f8f9fa;">
                                <div id="edit_noUsersMessage" class="text-center text-muted py-3" style="display: none;">
                                    <i class="fas fa-users-slash fa-2x mb-2"></i>
                                    <p class="mb-0">No users found in this department</p>
                                </div>
                                <?php foreach ($users as $user): ?>
                                    <div class="form-check mb-2 user-item" data-user-type="<?php echo htmlspecialchars($user['user_type'] ?? ''); ?>">
                                        <div class="d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="edit_assigned_users[]" value="<?php echo $user['id']; ?>" id="edit_user_<?php echo $user['id']; ?>">
                                            <div class="d-flex align-items-center flex-grow-1">
                                                <div class="user-avatar me-3">
                                                    <?php if (!empty($user['profile_photo'])): ?>
                                                        <?php
                                                        $photo_path = $user['profile_photo'];
                                                        if (strpos($photo_path, 'uploads/') === 0) {
                                                            $photo_src = '/projectasset/' . $photo_path;
                                                        } elseif (strpos($photo_path, '/') === 0) {
                                                            $photo_src = $photo_path;
                                                        } else {
                                                            $photo_src = '/projectasset/uploads/profile_photos/' . $photo_path;
                                                        }
                                                        ?>
                                                        <img src="<?php echo htmlspecialchars($photo_src); ?>" 
                                                             alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                                             class="avatar avatar-sm rounded-circle">
                                                    <?php else: ?>
                                                        <div class="avatar avatar-sm rounded-circle bg-gradient-primary d-flex align-items-center justify-content-center text-white font-weight-bold">
                                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-info">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($user['name']); ?></h6>
                                                    <?php if (!empty($user['user_type'])): ?>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['user_type']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="form-text text-muted">Check the boxes for users you want to assign this task to</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn bg-gradient-primary">
                            <i class="fas fa-save me-2"></i>Update Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        /* Fix sidebar overlay visibility */
        .company-banner {
            position: relative;
        }
        
        .company-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(30,40,50,0.05);
            z-index: 1;
        }
        
        /* Ensure title readability */
        .card-header h5 {
            color: #1a202c !important;
            font-weight: 700 !important;
        }
        
        .card-header p {
            color: #4a5568 !important;
            font-weight: 500 !important;
        }
        
        /* Fix sidebar text visibility */
        .sidenav .company-banner * {
            position: relative;
            z-index: 2;
        }
        
        /* Fix task card text readability */
        .card-body h5 {
            color: #2d3748 !important;
            font-weight: 600 !important;
        }
        
        .form-check-label {
            color: #4a5568 !important;
            font-weight: 500 !important;
        }
        
        .text-sm {
            color: #4a5568 !important;
        }
        
        .text-muted {
            color: #718096 !important;
        }
        
        /* Fix sidebar navigation text */
        .sidenav .nav-link {
            color: #e2e8f0 !important;
            font-weight: 500 !important;
        }
        
        .sidenav .nav-link:hover {
            color: #ffffff !important;
        }
        
        .sidenav .nav-link.active {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.1) !important;
        }
        
        /* Fix company banner text */
        .company-banner .text-white {
            color: #ffffff !important;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8) !important;
        }
        
        /* Override any light text colors */
        .text-light, .text-white-50 {
            color: #ffffff !important;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8) !important;
        }
        
        /* Fix profile info visibility */
        #profile-name, #profile-email {
            color: #ffffff !important;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8) !important;
            font-weight: 600 !important;
        }
        
        /* Fix company banner text */
        .company-banner .fw-bold,
        .company-banner .text-center {
            color: #ffffff !important;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8) !important;
            font-weight: 600 !important;
        }
    </style>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function updateStatus(todoId, isCompleted) {
            if (isCompleted) {
                const taskElement = document.querySelector(`input[onchange*="${todoId}"]`).closest('.card');
                const taskName = taskElement ? taskElement.querySelector('h5')?.textContent || 'this task' : 'this task';
                
                Swal.fire({
                    title: 'Complete Task?',
                    text: `Are you sure you want to mark "${taskName}" as complete?`,
                    icon: 'question',
                    input: 'textarea',
                    inputLabel: 'Completion Notes (Optional)',
                    inputPlaceholder: 'Add any notes about the completion...',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Complete!',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    customClass: {
                        popup: 'animated fadeInDown'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.innerHTML = `
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="todo_id" value="${todoId}">
                            <input type="hidden" name="is_completed" value="1">
                            <input type="hidden" name="completion_notes" value="${result.value || ''}">
                        `;
                        document.body.appendChild(form);
                        form.submit();
                    } else {
                        const checkbox = document.querySelector(`input[onchange*="${todoId}"]`);
                        if (checkbox) checkbox.checked = false;
                    }
                });
            } else {
                Swal.fire({
                    title: 'Mark as Pending?',
                    text: 'Are you sure you want to mark this task as pending?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Mark Pending',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#ffc107',
                    cancelButtonColor: '#6c757d'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.innerHTML = `
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="todo_id" value="${todoId}">
                            <input type="hidden" name="is_completed" value="0">
                        `;
                        document.body.appendChild(form);
                        form.submit();
                    } else {
                        const checkbox = document.querySelector(`input[onchange*="${todoId}"]`);
                        if (checkbox) checkbox.checked = true;
                    }
                });
            }
        }

        function deleteTodo(todoId) {
            Swal.fire({
                title: 'Delete Task?',
                text: 'This action cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete_todo">
                        <input type="hidden" name="todo_id" value="${todoId}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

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
                    const checkbox = item.querySelector('input[type="checkbox"]');
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }
            });
            
            if (userCount) {
                userCount.textContent = `${visibleCount} users`;
                userCount.className = selectedUserType ? 'badge bg-info ms-2' : 'badge bg-primary ms-2';
            }
            
            if (noUsersMessage) {
                if (hasVisibleUsers) {
                    noUsersMessage.style.display = 'none';
                } else {
                    noUsersMessage.style.display = 'block';
                }
            }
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
                    const checkbox = item.querySelector('input[type="checkbox"]');
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }
            });
            
            if (userCount) {
                userCount.textContent = `${visibleCount} users`;
                userCount.className = selectedUserType ? 'badge bg-info ms-2' : 'badge bg-primary ms-2';
            }
            
            if (noUsersMessage) {
                if (hasVisibleUsers) {
                    noUsersMessage.style.display = 'none';
                } else {
                    noUsersMessage.style.display = 'block';
                }
            }
        }

        function editTodo(todoId, projectName, taskName, subtaskName, startDate, endDate, assignedUsers) {
            document.getElementById('edit_todo_id').value = todoId;
            document.getElementById('edit_project_name').value = projectName;
            document.getElementById('edit_task_name').value = taskName;
            document.getElementById('edit_subtask_name').value = subtaskName;
            document.getElementById('edit_start_date').value = startDate;
            document.getElementById('edit_end_date').value = endDate;
            
            const editUserCheckboxes = document.querySelectorAll('#editTodoModal input[name="edit_assigned_users[]"]');
            editUserCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            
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
            
            const editModal = new bootstrap.Modal(document.getElementById('editTodoModal'));
            editModal.show();
        }

        // Set default dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const nextWeek = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
            
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            
            if (startDateInput) startDateInput.value = today;
            if (endDateInput) endDateInput.value = nextWeek;
            
            // Fix profile visibility
            setTimeout(() => {
                const profileName = document.getElementById('profile-name');
                const profileEmail = document.getElementById('profile-email');
                
                if (profileName && profileName.textContent.trim() === '') {
                    profileName.innerHTML = '<span style="color: #ffffff; text-shadow: 1px 1px 2px rgba(0,0,0,0.8); font-weight: 600;">Keyan Andy Delgado</span>';
                }
                
                if (profileEmail && profileEmail.textContent.trim() === '') {
                    profileEmail.innerHTML = '<span style="color: #ffffff; text-shadow: 1px 1px 2px rgba(0,0,0,0.8); font-weight: 500;">keyanandydelgado@gmail.com</span>';
                }
            }, 100);
        });
    </script>

</body>
</html>
