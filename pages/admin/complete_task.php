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

$stmt = $conn->prepare("SELECT id, name FROM tbluser ORDER BY name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$search_query = $_GET['search'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search_query)) {
    $where_conditions[] = "(ct.task_name LIKE ? OR ct.project_name LIKE ? OR ct.subtask_name LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

try {
    // Check if completed_tasks table exists, if not create it
    $check_table = $conn->query("SHOW TABLES LIKE 'completed_tasks'");
    if ($check_table->rowCount() == 0) {
        // Create the table if it doesn't exist
        $create_table = "
            CREATE TABLE completed_tasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                original_task_id INT,
                project_name VARCHAR(255) NOT NULL,
                task_name VARCHAR(255) NOT NULL,
                subtask_name VARCHAR(255),
                assigned_users JSON,
                start_date DATE,
                end_date DATE,
                created_by INT,
                created_by_name VARCHAR(255),
                created_at DATETIME,
                completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                completion_notes TEXT,
                INDEX (original_task_id),
                INDEX (completed_at),
                INDEX (project_name)
            )
        ";
        $conn->exec($create_table);
    }
    
    // Get total count from completed_tasks table
    $count_stmt = $conn->query("SELECT COUNT(*) as total FROM completed_tasks");
    $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
    $total_completed = $count_result['total'] ?? 0;
    
    // Get sample records for debugging
    $sample_stmt = $conn->query("SELECT id, task_name, project_name, completed_at FROM completed_tasks LIMIT 5");
    $sample_records = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Main query to get completed tasks - following dispatch structure exactly
    $main_query = "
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
        $where_clause
        ORDER BY ct.completed_at DESC, ct.created_at DESC
    ";
    
    $stmt = $conn->prepare($main_query);
    $stmt->execute($params);
    $todo_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $completed_tasks = count($todo_items);
    $total_tasks = $total_completed;
    $pending_tasks = 0;
    
    // Debug information
    $_SESSION['debug_info'] = [
        'total_completed_tasks' => $total_completed,
        'query_result_count' => $completed_tasks,
        'where_clause' => $where_clause,
        'params' => $params,
        'sample_records' => $sample_records,
        'table_source' => 'completed_tasks'
    ];
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    $todo_items = [];
    $completed_tasks = 0;
    $total_tasks = 0;
    $pending_tasks = 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Complete Tasks - Asset Transport</title>
  <?php include 'includes/header_includes.php'; ?>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Error Messages - following dispatch structure -->
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <!-- Page Header - following dispatch structure -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="card-body text-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h1 class="h2 mb-1 text-white">Completed Tasks</h1>
                                    <p class="mb-0 opacity-75">View and manage your completed projects and tasks</p>
                                </div>
                                <a href="to.do.list.php" class="btn btn-light">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards - following dispatch structure -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Completed Tasks</p>
                                        <h5 class="font-weight-bolder mb-0 text-success"><?php echo $completed_tasks; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-check-circle text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Latest Completion</p>
                                        <h5 class="font-weight-bolder mb-0 text-info"><?php echo $completed_tasks > 0 ? date('M Y', strtotime($todo_items[0]['completed_at'] ?? 'now')) : 'N/A'; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fas fa-calendar-alt text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">This Month</p>
                                        <h5 class="font-weight-bolder mb-0 text-primary"><?php echo $completed_tasks > 0 ? date('j', strtotime($todo_items[0]['completed_at'] ?? 'now')) : '0'; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fas fa-calendar-day text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Avg Days</p>
                                        <h5 class="font-weight-bolder mb-0 text-warning"><?php echo $completed_tasks > 0 ? round(array_sum(array_map(function($item) { return strtotime($item['completed_at']) - strtotime($item['created_at']); }, $todo_items)) / (24 * 60 * 60 * $completed_tasks), 1) : '0'; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-clock text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Bar - following dispatch structure -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-10">
                                    <input type="text" class="form-control" name="search" placeholder="Search completed tasks..." value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn bg-gradient-primary w-100">
                                        <i class="fas fa-search me-2"></i>Search
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Completed Tasks Table - following dispatch structure -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <?php if (empty($todo_items)): ?>
                            <div class="card-body text-center py-5">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h5>No tasks found</h5>
                                <p class="text-muted">Complete some tasks to see them here</p>
                            </div>
                        <?php else: ?>
                            <div class="card-body px-0 pt-0 pb-2">
                                <div class="table-responsive p-0">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Task</th>
                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Project</th>
                                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Assigned To</th>
                                                <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Due Date</th>
                                                <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Completed Date</th>
                                                <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                                <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($todo_items as $item): ?>
                                                <tr class="table-success">
                                                    <td>
                                                        <div class="d-flex px-2 py-1">
                                                            <div class="d-flex flex-column justify-content-center">
                                                                <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($item['task_name']); ?></h6>
                                                                <?php if (!empty($item['subtask_name'])): ?>
                                                                    <p class="text-xs text-secondary mb-0"><?php echo htmlspecialchars($item['subtask_name']); ?></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-gradient-light text-dark"><?php echo htmlspecialchars($item['project_name']); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($item['assigned_users'])): ?>
                                                            <?php 
                                                            $assigned = json_decode($item['assigned_users'], true);
                                                            $assigned_names = [];
                                                            foreach ($assigned as $user_id) {
                                                                foreach ($users as $user) {
                                                                    if ($user['id'] == $user_id) {
                                                                        $assigned_names[] = $user['name'];
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            echo implode(', ', array_slice($assigned_names, 0, 2));
                                                            if (count($assigned_names) > 2) {
                                                                echo ' +' . (count($assigned_names) - 2);
                                                            }
                                                            ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Unassigned</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <div class="text-nowrap">
                                                            <i class="fas fa-calendar me-1 text-muted"></i>
                                                            <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                                        </div>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <div class="completion-date">
                                                            <i class="fas fa-check-circle me-1 text-success"></i>
                                                            <?php echo date('M j, Y', strtotime($item['completed_at'])); ?>
                                                        </div>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <span class="badge bg-gradient-success">
                                                            Completed
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <button type="button" class="btn btn-sm bg-gradient-info" onclick="viewTask(<?php echo $item['id']; ?>)">
                                                            <i class="fas fa-eye me-1"></i>View
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Task View Modal - following dispatch structure -->
    <div class="modal fade" id="taskViewModal" tabindex="-1" aria-labelledby="taskViewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex align-items-center">
                        <div class="header-icon me-3">
                            <i class="fas fa-check-circle fa-2x text-white"></i>
                        </div>
                        <div>
                            <h5 class="modal-title text-white mb-0" id="taskViewModalLabel" style="font-weight: 700;">
                                Task Details
                            </h5>
                            <p class="text-white-50 mb-0" style="font-size: 0.9rem;">View completed task information</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-4" id="taskViewModalBody">
                    <!-- Task details will be loaded here -->
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light px-4 py-2" data-bs-dismiss="modal" style="border-radius: 12px; font-weight: 600;">
                        <i class="fas fa-times me-2"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function viewTask(taskId) {
            // Show loading in modal
            document.getElementById('taskViewModalBody').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Loading task details...</p></div>';
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('taskViewModal'));
            modal.show();
            
            // Fetch task details via AJAX - following dispatch structure
            fetch(`get_completed_task_details.php?id=${taskId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const task = data.task;
                        
                        // Get assigned users names
                        const assignedUsers = JSON.parse(task.assigned_users || '[]');
                        let assignedUsersNames = [];
                        if (assignedUsers.length > 0) {
                            assignedUsers.forEach(userId => {
                                const user = <?= json_encode($users) ?>.find(u => u.id == userId);
                                if (user) assignedUsersNames.push(user.name);
                            });
                        }
                        const assignedUsersDisplay = assignedUsersNames.length > 0 ? assignedUsersNames.join(', ') : 'Unassigned';
                        
                        document.getElementById('taskViewModalBody').innerHTML = `
                            <div class="task-details-container">
                                <!-- Task Header -->
                                <div class="task-header mb-4">
                                    <div class="task-title-section">
                                        <h4 class="task-main-title mb-2">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            ${task.task_name}
                                        </h4>
                                        ${task.subtask_name ? `
                                        <p class="task-subtitle text-muted mb-0">
                                            <i class="fas fa-list-ul me-2"></i>${task.subtask_name}
                                        </p>
                                        ` : ''}
                                    </div>
                                    <div class="project-badge">
                                        <span class="badge bg-gradient-primary">${task.project_name}</span>
                                    </div>
                                </div>

                                <!-- Main Content Grid -->
                                <div class="row">
                                    <!-- Left Column -->
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-info-circle text-primary me-2"></i>Task Information
                                                </h6>
                                                <div class="mb-3">
                                                    <span class="text-muted small">Created By</span>
                                                    <div class="fw-bold">${task.creator_name || 'Unknown'}</div>
                                                </div>
                                                <div class="mb-3">
                                                    <span class="text-muted small">Completed By</span>
                                                    <div class="fw-bold">
                                                        <i class="fas fa-user-check text-success me-1"></i>${task.completed_by_name || 'Unknown'}
                                                    </div>
                                                </div>
                                                ${task.completion_notes ? `
                                                <div class="mb-3">
                                                    <span class="text-muted small">Completion Notes</span>
                                                    <div class="fw-bold">${task.completion_notes}</div>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Right Column -->
                                    <div class="col-md-6">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-calendar-alt text-success me-2"></i>Timeline
                                                </h6>
                                                <div class="timeline-grid">
                                                    <div class="d-flex align-items-center mb-3">
                                                        <div class="timeline-icon bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 32px; height: 32px;">
                                                            <i class="fas fa-play text-white small"></i>
                                                        </div>
                                                        <div>
                                                            <span class="text-muted small">Start Date</span>
                                                            <div class="fw-bold">${task.start_date ? new Date(task.start_date).toLocaleDateString() : 'Not set'}</div>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-3">
                                                        <div class="timeline-icon bg-warning rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 32px; height: 32px;">
                                                            <i class="fas fa-clock text-white small"></i>
                                                        </div>
                                                        <div>
                                                            <span class="text-muted small">Due Date</span>
                                                            <div class="fw-bold">${task.end_date ? new Date(task.end_date).toLocaleDateString() : 'Not set'}</div>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-3">
                                                        <div class="timeline-icon bg-info rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 32px; height: 32px;">
                                                            <i class="fas fa-plus text-white small"></i>
                                                        </div>
                                                        <div>
                                                            <span class="text-muted small">Created</span>
                                                            <div class="fw-bold">${new Date(task.created_at).toLocaleDateString()}</div>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center mb-3">
                                                        <div class="timeline-icon bg-success rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 32px; height: 32px;">
                                                            <i class="fas fa-check text-white small"></i>
                                                        </div>
                                                        <div>
                                                            <span class="text-muted small">Completed</span>
                                                            <div class="fw-bold text-success">${new Date(task.completed_at).toLocaleDateString()}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Assignment Section -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <i class="fas fa-users text-info me-2"></i>Team Assignment
                                                </h6>
                                                <div class="assigned-users-display">
                                                    ${assignedUsersNames.length > 0 ? 
                                                        assignedUsersNames.map(user => 
                                                            `<span class="badge bg-gradient-primary me-1">${user}</span>`
                                                        ).join('') : 
                                                        '<span class="badge bg-gradient-secondary">Unassigned</span>'
                                                    }
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        document.getElementById('taskViewModalBody').innerHTML = `
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Error loading task details: ${data.message}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('taskViewModalBody').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error loading task details. Please try again.
                        </div>
                    `;
                    console.error('Error:', error);
                });
        }
    </script>
</body>

</html>
