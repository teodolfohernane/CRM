<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

$name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : '';
require_once '../../config/db_connect.php';

$current_user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];

// Fetch users for assignment dropdown - exclude drivers
$dept_stmt = $conn->prepare("SELECT DISTINCT user_type FROM tbluser WHERE user_type IS NOT NULL AND user_type != '' AND user_type != 'driver' ORDER BY user_type");
$dept_stmt->execute();
$user_types = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT id, name, user_type, profile_photo FROM tbluser WHERE user_type != 'driver' ORDER BY user_type, name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form actions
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
            $stmt = $conn->prepare("UPDATE todo_list SET project_name = ?, task_name = ?, subtask_name = ?, assigned_users = ?, start_date = ?, end_date = ? WHERE id = ?");
            $edit_assigned_users_json = json_encode($edit_assigned_users);
            $stmt->execute([$edit_project_name, $edit_task_name, $edit_subtask_name, $edit_assigned_users_json, $edit_start_date, $edit_end_date, $edit_todo_id]);
            $_SESSION['status_message'] = 'Task updated successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        break;
        
    case 'delete_todo':
        $delete_todo_id = $_POST['todo_id'] ?? null;
        if ($delete_todo_id) {
            $stmt = $conn->prepare("DELETE FROM todo_list WHERE id = ?");
            $stmt->execute([$delete_todo_id]);
            $_SESSION['status_message'] = 'Task deleted successfully!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        break;
        
    case 'update_status':
        $todo_id = $_POST['todo_id'] ?? null;
        $is_completed = isset($_POST['is_completed']) ? ($_POST['is_completed'] ? 1 : 0) : 0;
        
        if ($todo_id) {
            try {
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
                            
                            // Get completion notes from form
                            $completion_notes = $_POST['completion_notes'] ?? '';
                            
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

// Fetch todo items
$stmt = $conn->prepare("
    SELECT tl.*, 
           CASE WHEN tl.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = tl.created_by)
                ELSE (SELECT name FROM tbluser WHERE id = tl.created_by) END as created_by_name
    FROM todo_list tl 
    WHERE (tl.is_completed = 0 OR tl.is_completed IS NULL)
    ORDER BY tl.created_at DESC
");
$stmt->execute();
$todo_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Now include the header after all potential redirects
include 'includes/header.php';
?>

<div class="flex h-screen bg-gray-100">
    <!-- Sidebar is included via header.php -->
    
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Navigation Bar -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="flex items-center justify-between px-6 py-4">
                <div class="flex items-center">
                    <button id="mobile-menu-button" class="lg:hidden mr-4 text-gray-600 hover:text-gray-900" onclick="toggleSidebar()">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <h1 class="text-2xl font-bold text-gray-900">To-Do List</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="complete_task.php" class="bg-green-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-green-700 transition-colors">
                        <i class="fas fa-check-circle"></i>
                        <span>View Completed</span>
                    </a>
                    <button class="bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-blue-700 transition-colors" onclick="openAddModal()">
                        <i class="fas fa-plus"></i>
                        <span>Add Task</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
            <div class="container mx-auto px-6 py-8">
                                <!-- Status Messages -->
                <?php if (isset($_SESSION['status_message'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                        <i class="fas fa-check-circle mr-2"></i><?php echo $_SESSION['status_message']; ?>
                                        </div>
                    <?php 
                    $status_message = $_SESSION['status_message'];
                    unset($_SESSION['status_message']); 
                    ?>
                    <script>
                        // Show beautiful success notification
                        Swal.fire({
                            title: 'Success!',
                            text: '<?php echo addslashes($status_message); ?>',
                            icon: 'success',
                            timer: 3000,
                            timerProgressBar: true,
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            background: '#f0fdf4',
                            color: '#166534',
                            customClass: {
                                popup: 'rounded-lg shadow-lg border border-green-200'
                            }
                        });
                    </script>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i><?php echo $_SESSION['error_message']; ?>
                                                </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Todo Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($todo_items as $item): ?>
                        <div class="bg-white rounded-lg shadow-md p-6 border border-gray-200 hover:shadow-lg transition-shadow duration-300 h-96 flex flex-col <?php echo $item['is_completed'] ? 'opacity-60' : ''; ?>">
                            <div class="flex justify-between items-start mb-4">
                                                    <div class="flex items-center space-x-3">
                                    <div class="flex items-center">
                                        <input type="checkbox" class="w-5 h-5 text-green-600 rounded border-gray-300 focus:ring-green-500" 
                                               onchange="updateStatus(<?php echo $item['id']; ?>, this.checked)" <?php echo $item['is_completed'] ? 'checked' : ''; ?>
                                               id="status_<?php echo $item['id']; ?>">
                                        <label for="status_<?php echo $item['id']; ?>" class="ml-2 text-sm font-medium text-gray-700">
                                            Mark as completed
                                                            </label>
                                                        </div>
                                                    </div>
                                <div class="relative">
                                    <button class="text-gray-400 hover:text-gray-600 focus:outline-none" onclick="toggleDropdown(<?php echo $item['id']; ?>)">
                                        <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                    <div id="dropdown-<?php echo $item['id']; ?>" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-50 border">
                                        <div class="py-1">
                                            <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" onclick="editTodo(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['project_name']); ?>', '<?php echo htmlspecialchars($item['task_name']); ?>', '<?php echo htmlspecialchars($item['subtask_name'] ?? ''); ?>', '<?php echo htmlspecialchars($item['start_date']); ?>', '<?php echo htmlspecialchars($item['end_date']); ?>', '<?php echo htmlspecialchars($item['assigned_users']); ?>')">
                                                <i class="fas fa-edit mr-2"></i>Edit
                                            </a>
                                            <a href="#" class="block px-4 py-2 text-sm text-red-700 hover:bg-red-50" onclick="deleteTodo(<?php echo $item['id']; ?>)">
                                                <i class="fas fa-trash mr-2"></i>Delete
                                            </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                            <h3 class="text-lg font-semibold text-gray-900 mb-2 <?php echo $item['is_completed'] ? 'line-through' : ''; ?>">
                                <?php echo htmlspecialchars($item['task_name']); ?>
                            </h3>
                            
                            <div class="bg-blue-50 text-blue-800 px-3 py-1 rounded-md text-sm font-medium mb-2">
                                <strong>Project:</strong> <?php echo htmlspecialchars($item['project_name']); ?>
                                        </div>
                                        
                            <?php if (!empty($item['subtask_name'])): ?>
                                <div class="bg-green-50 text-green-800 px-3 py-1 rounded-md text-sm font-medium mb-2">
                                    <strong>Subtask:</strong> <?php echo htmlspecialchars($item['subtask_name']); ?>
                                                        </div>
                            <?php endif; ?>
                            
                            <div class="flex items-center text-gray-600 text-sm mb-3">
                                <i class="fas fa-calendar mr-2"></i>
                                <?php echo date('M j', strtotime($item['start_date'])); ?> - 
                                <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                </div>
                                
                            <?php if (!empty($item['assigned_users'])): ?>
                                <div class="mb-3">
                                    <div class="text-xs font-semibold text-gray-600 mb-2">Assigned Team Members:</div>
                                    <div class="flex flex-wrap gap-1">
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
                                            <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full"><?php echo htmlspecialchars($user_name); ?></span>
                                        <?php 
                                            endforeach;
                                        }
                                        ?>
                                                </div>
                                            </div>
                            <?php endif; ?>
                            
                            <div class="flex justify-between items-center mt-auto pt-3 border-t border-gray-200">
                                <?php if ($item['is_completed']): ?>
                                    <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full font-semibold">
                                        ✅ Completed
                                    </span>
                                <?php else: ?>
                                    <span class="bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full font-semibold">
                                        ⏳ Pending
                                    </span>
                                <?php endif; ?>
                                <small class="text-gray-500 text-xs">
                                    <i class="fas fa-user mr-1"></i>Created by <?php echo htmlspecialchars($item['created_by_name']); ?>
                                                            </small>
                                                        </div>
                                                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Mobile Sidebar Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<!-- Add Todo Modal -->
<div id="addTodoModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Create New Task</h3>
                <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_todo">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Project Name *</label>
                        <input type="text" name="project_name" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Task Name *</label>
                        <input type="text" name="task_name" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
            </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subtask Name</label>
                    <input type="text" name="subtask_name" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="start_date" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="date" name="end_date" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-2"></i>User Type
                    </label>
                    <select class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" id="userTypeSelect" onchange="filterUsersByUserType()">
                        <option value="">👥 All User Types</option>
                        <?php foreach ($user_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['user_type']); ?>">
                                👤 <?php echo htmlspecialchars($type['user_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-gray-500 text-sm">Select a user type to see users from that category</small>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-2"></i>Assign To
                        <span id="userCount" class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full ml-2"><?php echo count($users); ?> users</span>
                    </label>
                    <div class="user-selection-container max-h-48 overflow-y-auto border-2 border-gray-200 rounded-lg p-4 bg-gray-50">
                        <div id="noUsersMessage" class="text-center text-gray-500 py-3 hidden">
                            <i class="fas fa-users-slash text-2xl mb-2"></i>
                            <p class="text-sm">No users found in this department</p>
            </div>
                        <?php foreach ($users as $user): ?>
                            <div class="form-check mb-3 user-item" data-user-type="<?php echo htmlspecialchars($user['user_type'] ?? ''); ?>">
                                <div class="flex items-center">
                                    <input class="mr-3 w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" type="checkbox" name="assigned_users[]" value="<?php echo $user['id']; ?>" id="user_<?php echo $user['id']; ?>">
                                    <div class="flex items-center flex-grow">
                                        <div class="user-avatar mr-3">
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
                                                     class="rounded-full w-10 h-10 object-cover border-2 border-gray-200">
                                            <?php else: ?>
                                                <div class="rounded-full w-10 h-10 flex items-center justify-center bg-gradient-to-r from-blue-500 to-purple-600 text-white font-semibold text-sm border-2 border-gray-200">
                                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                                            <?php endif; ?>
            </div>
                                        <div class="user-info">
                                            <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <?php if (!empty($user['user_type'])): ?>
                                                <small class="text-gray-500"><?php echo htmlspecialchars($user['user_type']); ?></small>
                                            <?php endif; ?>
            </div>
        </div>
    </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <small class="text-gray-500 text-sm">Check the boxes for users you want to assign this task to</small>
</div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Create Task</button>
                    </div>
                </form>
            </div>
            </div>
        </div>

<!-- Edit Todo Modal -->
<div id="editTodoModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">Edit Task</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit_todo">
                <input type="hidden" name="edit_todo_id" id="edit_todo_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Project Name *</label>
                        <input type="text" name="edit_project_name" id="edit_project_name" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Task Name *</label>
                        <input type="text" name="edit_task_name" id="edit_task_name" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>
</div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subtask Name</label>
                    <input type="text" name="edit_subtask_name" id="edit_subtask_name" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                        <input type="date" name="edit_start_date" id="edit_start_date" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                        <input type="date" name="edit_end_date" id="edit_end_date" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-building mr-2"></i>Department
                    </label>
                    <select class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" id="edit_departmentSelect" onchange="filterEditUsersByDepartment()">
                        <option value="">📋 All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept['Department']); ?>">
                                🏢 <?php echo htmlspecialchars($dept['Department']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-gray-500 text-sm">Select a department to see users from that team</small>
                            </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-users mr-2"></i>Assign To
                        <span id="edit_userCount" class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full ml-2"><?php echo count($users); ?> users</span>
                    </label>
                    <div class="user-selection-container max-h-48 overflow-y-auto border-2 border-gray-200 rounded-lg p-4 bg-gray-50">
                        <div id="edit_noUsersMessage" class="text-center text-gray-500 py-3 hidden">
                            <i class="fas fa-users-slash text-2xl mb-2"></i>
                            <p class="text-sm">No users found in this department</p>
                        </div>
                        <?php foreach ($users as $user): ?>
                            <div class="form-check mb-3 user-item" data-department="<?php echo htmlspecialchars($user['Department'] ?? ''); ?>">
                                <div class="flex items-center">
                                    <input class="mr-3 w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" type="checkbox" name="edit_assigned_users[]" value="<?php echo $user['id']; ?>" id="edit_user_<?php echo $user['id']; ?>" class="edit-user-checkbox">
                                    <div class="flex items-center flex-grow">
                                        <div class="user-avatar mr-3">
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
                                                     class="rounded-full w-10 h-10 object-cover border-2 border-gray-200">
                                            <?php else: ?>
                                                <div class="rounded-full w-10 h-10 flex items-center justify-center bg-gradient-to-br from-blue-500 to-purple-600 text-white font-semibold text-sm border-2 border-gray-200">
                                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                                            <?php endif; ?>
            </div>
                                        <div class="user-info">
                                            <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <?php if (!empty($user['Department'])): ?>
                                                <small class="text-gray-500"><?php echo htmlspecialchars($user['Department']); ?></small>
                                            <?php endif; ?>
            </div>
        </div>
    </div>
</div>
                        <?php endforeach; ?>
                    </div>
                    <small class="text-gray-500 text-sm">Check the boxes for users you want to assign this task to</small>
                </div>
                
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Update Task</button>
                    </div>
                </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- SweetAlert2 for beautiful confirmations -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function openAddModal() {
    document.getElementById('addTodoModal').classList.remove('hidden');
    // Set default dates
    const today = new Date().toISOString().split('T')[0];
    const nextWeek = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
    document.querySelector('input[name="start_date"]').value = today;
    document.querySelector('input[name="end_date"]').value = nextWeek;
}

function closeAddModal() {
    document.getElementById('addTodoModal').classList.add('hidden');
}

function openEditModal() {
    document.getElementById('editTodoModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editTodoModal').classList.add('hidden');
}

function toggleDropdown(id) {
    const dropdown = document.getElementById(`dropdown-${id}`);
    // Close all other dropdowns
    document.querySelectorAll('[id^="dropdown-"]').forEach(d => {
        if (d.id !== `dropdown-${id}`) d.classList.add('hidden');
    });
    dropdown.classList.toggle('hidden');
}

function updateStatus(todoId, isCompleted) {
    if (isCompleted) {
        // Get task name for better context
        const taskElement = document.querySelector(`input[onchange*="${todoId}"]`).closest('.bg-white');
        const taskName = taskElement ? taskElement.querySelector('h3')?.textContent || 'this task' : 'this task';
        
        // Show beautiful confirmation dialog for completing task with notes input
        Swal.fire({
            title: 'Complete Task?',
            text: `Are you sure you want to mark "${taskName}" as complete?`,
            icon: 'question',
            input: 'textarea',
            inputLabel: 'Completion Notes (Optional)',
            inputPlaceholder: 'Add any notes about the completion...',
            inputAttributes: {
                'aria-label': 'Completion notes'
            },
            showCancelButton: true,
            confirmButtonText: 'Yes, Complete!',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            background: '#ffffff',
            backdrop: 'rgba(0,0,0,0.4)',
            customClass: {
                popup: 'rounded-lg shadow-xl',
                title: 'text-gray-800 font-semibold',
                htmlContainer: 'text-gray-600',
                input: 'rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 focus:border-green-500',
                confirmButton: 'rounded-lg px-6 py-2 font-medium',
                cancelButton: 'rounded-lg px-6 py-2 font-medium'
            },
            inputValidator: (value) => {
                // Optional validation - allow empty notes
                return null;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // User confirmed completion - submit form with notes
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
                // Reset checkbox if cancelled
                const checkbox = document.querySelector(`input[onchange*="${todoId}"]`);
                if (checkbox) checkbox.checked = false;
            }
        });
    } else {
        // Show confirmation for marking as pending
        Swal.fire({
            title: 'Mark as Pending?',
            text: 'Do you want to mark this task as pending again?',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Yes, Mark Pending',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6b7280',
            background: '#ffffff',
            backdrop: 'rgba(0,0,0,0.4)',
            customClass: {
                popup: 'rounded-lg shadow-xl',
                title: 'text-gray-800 font-semibold',
                htmlContainer: 'text-gray-600',
                confirmButton: 'rounded-lg px-6 py-2 font-medium',
                cancelButton: 'rounded-lg px-6 py-2 font-medium'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // User confirmed - submit form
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
                // Reset checkbox if cancelled
                const checkbox = document.querySelector(`input[onchange*="${todoId}"]`);
                if (checkbox) checkbox.checked = true;
            }
        });
    }
}

function deleteTodo(todoId) {
    Swal.fire({
        title: 'Delete Task?',
        text: 'Are you sure you want to delete this task? This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Delete!',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        background: '#ffffff',
        backdrop: 'rgba(0,0,0,0.4)',
        customClass: {
            popup: 'rounded-lg shadow-xl',
            title: 'text-gray-800 font-semibold',
            htmlContainer: 'text-gray-600',
            confirmButton: 'rounded-lg px-6 py-2 font-medium',
            cancelButton: 'rounded-lg px-6 py-2 font-medium'
        }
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
    const userTypeSelect = document.getElementById('userTypeSelect');
    const selectedUserType = userTypeSelect.value;
    const userItems = document.querySelectorAll('.user-item');
    const noUsersMessage = document.getElementById('noUsersMessage');
    const userCount = document.getElementById('userCount');
    
    let visibleUsers = 0;
    
    userItems.forEach(item => {
        const userType = item.getAttribute('data-user-type');
        if (selectedUserType === '' || userType === selectedUserType) {
            item.style.display = 'block';
            visibleUsers++;
        } else {
            item.style.display = 'none';
        }
    });
    
    // Update user count
    userCount.textContent = `${visibleUsers} users`;
    
    // Show/hide no users message
    if (visibleUsers === 0) {
        noUsersMessage.classList.remove('hidden');
    } else {
        noUsersMessage.classList.add('hidden');
    }
}

function filterEditUsersByUserType() {
    const userTypeSelect = document.getElementById('edit_userTypeSelect');
    const selectedUserType = userTypeSelect.value;
    const userItems = document.querySelectorAll('#editTodoModal .user-item');
    const noUsersMessage = document.getElementById('edit_noUsersMessage');
    const userCount = document.getElementById('edit_userCount');
    
    let visibleUsers = 0;
    
    userItems.forEach(item => {
        const userType = item.getAttribute('data-user-type');
        if (selectedUserType === '' || userType === selectedUserType) {
            item.style.display = 'block';
            visibleUsers++;
        } else {
            item.style.display = 'none';
        }
    });
    
    // Update user count
    userCount.textContent = `${visibleUsers} users`;
    
    // Show/hide no users message
    if (visibleUsers === 0) {
        noUsersMessage.classList.remove('hidden');
    } else {
        noUsersMessage.classList.add('hidden');
    }
}

function editTodo(todoId, projectName, taskName, subtaskName, startDate, endDate, assignedUsers) {
    document.getElementById('edit_todo_id').value = todoId;
    document.getElementById('edit_project_name').value = projectName;
    document.getElementById('edit_task_name').value = taskName;
    document.getElementById('edit_subtask_name').value = subtaskName;
    document.getElementById('edit_start_date').value = startDate;
    document.getElementById('edit_end_date').value = endDate;
    
    // Reset all checkboxes
    document.querySelectorAll('.edit-user-checkbox').forEach(cb => cb.checked = false);
    
    // Check assigned users
    if (assignedUsers && assignedUsers !== 'null') {
        try {
            const assigned = JSON.parse(assignedUsers);
            assigned.forEach(userId => {
                const checkbox = document.getElementById(`edit_user_${userId}`);
                if (checkbox) checkbox.checked = true;
            });
        } catch (e) {
            console.error('Error parsing assigned users:', e);
        }
    }
    
    openEditModal();
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('[onclick^="toggleDropdown"]') && !event.target.closest('[id^="dropdown-"]')) {
        document.querySelectorAll('[id^="dropdown-"]').forEach(d => d.classList.add('hidden'));
    }
});

// Close modals when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.id === 'addTodoModal') closeAddModal();
    if (event.target.id === 'editTodoModal') closeEditModal();
});
</script>