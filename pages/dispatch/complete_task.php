<?php
session_start();
require_once '../../config/db_connect.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    header('Location: ../sign-in.php');
    exit();
}

$current_user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];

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
    
    // Main query to get completed tasks
    $main_query = "
        SELECT ct.*, 
               CASE 
                   WHEN ct.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = ct.created_by)
                   WHEN ct.created_by IN (SELECT id FROM tbluser) THEN (SELECT name FROM tbluser WHERE id = ct.created_by)
                   ELSE ct.created_by_name
               END as creator_name,
               'Unknown' as completed_by_name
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Completed Tasks - Asset Transport</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #f8fafc 0%, #e2e8f0 100%);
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

        .main-content {
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
            box-shadow: 0 8px 32px rgba(16, 185, 129, 0.3);
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
        }

        .stat-label {
            color: #64748b;
            font-weight: 500;
            margin-top: 0.5rem;
        }

        .filters-section {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .task-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .task-table .table {
            margin: 0;
        }

        .task-table .table th {
            background: #f8fafc;
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .task-table .table td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-completed {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border: none;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 0.2rem rgba(16, 185, 129, 0.25);
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }

        .completion-date {
            color: #10b981;
            font-weight: 600;
        }

        /* Task Details Modal Styles */
        .task-details-container {
            padding: 0.5rem;
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f1f5f9;
        }

        .task-title-section {
            flex: 1;
        }

        .task-main-title {
            color: #1e293b;
            font-weight: 700;
            font-size: 1.5rem;
            line-height: 1.3;
        }

        .task-subtitle {
            font-size: 0.95rem;
            color: #64748b;
        }

        .project-badge .badge {
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
            color: #4338ca;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }

        .task-content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin: 2rem 0;
        }

        .info-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            height: fit-content;
        }

        .info-section-title {
            color: #374151;
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #64748b;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .info-value {
            color: #1e293b;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: right;
        }

        .timeline-grid {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .timeline-item {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .timeline-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            color: white;
            flex-shrink: 0;
        }

        .timeline-icon.start {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        }

        .timeline-icon.due {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .timeline-icon.created {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .timeline-icon.completed {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .timeline-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .timeline-label {
            color: #64748b;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .timeline-value {
            color: #1e293b;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .assignment-section {
            margin-top: 2rem;
        }

        .assigned-users-display {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .user-tag {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #0369a1;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid #bae6fd;
        }

        .user-tag.unassigned {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #dc2626;
            border-color: #fecaca;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .task-content-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .task-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .project-badge {
                align-self: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto main-content">
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>



                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h2 mb-1">Completed Tasks</h1>
                            <p class="mb-0 opacity-75">View and manage your completed projects and tasks</p>
                        </div>
                        <a href="to.do.list.php" class="btn btn-light">
                            <i class="fas fa-arrow-left me-2"></i>Back to Tasks
                        </a>
                    </div>
                </div>

                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-number text-success"><?php echo $completed_tasks; ?></div>
                        <div class="stat-label">Completed Tasks</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-info"><?php echo $completed_tasks > 0 ? date('M Y', strtotime($todo_items[0]['completed_at'] ?? 'now')) : 'N/A'; ?></div>
                        <div class="stat-label">Latest Completion</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-primary"><?php echo $completed_tasks > 0 ? date('j', strtotime($todo_items[0]['completed_at'] ?? 'now')) : '0'; ?></div>
                        <div class="stat-label">This Month</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number text-warning"><?php echo $completed_tasks > 0 ? round(array_sum(array_map(function($item) { return strtotime($item['completed_at']) - strtotime($item['created_at']); }, $todo_items)) / (24 * 60 * 60 * $completed_tasks), 1) : '0'; ?></div>
                        <div class="stat-label">Avg Days</div>
                    </div>
                </div>

                <div class="filters-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" class="form-control" name="search" placeholder="Search completed tasks..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                    </form>
                </div>

                <div class="task-table">
                    <?php if (empty($todo_items)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h5>No tasks found</h5>
                            <p>Complete some tasks to see them here</p>
                        </div>
                    <?php else: ?>
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                                                         <th>Task</th>
                                     <th>Project</th>
                                     <th>Assigned To</th>
                                     <th>Due Date</th>
                                     <th>Completed Date</th>
                                     <th>Status</th>
                                     <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todo_items as $item): ?>
                                    <tr class="table-success">
                                        <td>
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($item['task_name']); ?></div>
                                                <?php if (!empty($item['subtask_name'])): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($item['subtask_name']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark"><?php echo htmlspecialchars($item['project_name']); ?></span>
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
                                        <td>
                                            <div class="text-nowrap">
                                                <i class="fas fa-calendar me-1 text-muted"></i>
                                                <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="completion-date">
                                                <i class="fas fa-check-circle me-1"></i>
                                                <?php echo date('M j, Y', strtotime($item['completed_at'])); ?>
                                            </div>
                                        </td>
                                                                                 <td>
                                             <span class="status-badge status-completed">
                                                 Completed
                                             </span>
                                         </td>
                                         <td>
                                             <button type="button" class="btn btn-sm btn-outline-primary" onclick="viewTask(<?php echo $item['id']; ?>)">
                                                 <i class="fas fa-eye me-1"></i>View
                                             </button>
                                         </td>
                                     </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                                 </div>
             </main>
         </div>
     </div>
 
     <!-- Task View Modal -->
     <div class="modal fade" id="taskViewModal" tabindex="-1" aria-labelledby="taskViewModalLabel" aria-hidden="true">
         <div class="modal-dialog modal-lg">
             <div class="modal-content border-0 shadow-lg">
                 <div class="modal-header border-0 pb-0" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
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
 
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
     <script>
         function viewTask(taskId) {
             // Show loading in modal
             document.getElementById('taskViewModalBody').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Loading task details...</p></div>';
             
             // Show modal
             const modal = new bootstrap.Modal(document.getElementById('taskViewModal'));
             modal.show();
             
             // Fetch task details via AJAX
             fetch(`get_completed_task_details.php?id=${taskId}`)
                 .then(response => response.json())
                 .then(data => {
                     if (data.success) {
                         const task = data.task;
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
                                         <span class="badge bg-primary-soft">${task.project_name}</span>
                                     </div>
                                 </div>

                                 <!-- Main Content Grid -->
                                 <div class="task-content-grid">
                                     <!-- Left Column -->
                                     <div class="task-info-section">
                                         <div class="info-card">
                                             <h6 class="info-section-title">
                                                 <i class="fas fa-info-circle text-primary me-2"></i>Task Information
                                             </h6>
                                             <div class="info-item">
                                                 <span class="info-label">Created By</span>
                                                 <span class="info-value">${task.creator_name || 'Unknown'}</span>
                                             </div>
                                             <div class="info-item">
                                                 <span class="info-label">Completed By</span>
                                                 <span class="info-value">
                                                     <i class="fas fa-user-check me-1"></i>${task.completed_by_name || 'Unknown'}
                                                 </span>
                                             </div>
                                             ${task.completion_notes ? `
                                             <div class="info-item">
                                                 <span class="info-label">Completion Notes</span>
                                                 <span class="info-value">${task.completion_notes}</span>
                                             </div>
                                             ` : ''}
                                         </div>
                                     </div>

                                     <!-- Right Column -->
                                     <div class="task-timeline-section">
                                         <div class="info-card">
                                             <h6 class="info-section-title">
                                                 <i class="fas fa-calendar-alt text-success me-2"></i>Timeline
                                             </h6>
                                             <div class="timeline-grid">
                                                 <div class="timeline-item">
                                                     <div class="timeline-icon start">
                                                         <i class="fas fa-play"></i>
                                                     </div>
                                                     <div class="timeline-content">
                                                         <span class="timeline-label">Start Date</span>
                                                         <span class="timeline-value">${task.start_date ? new Date(task.start_date).toLocaleDateString() : 'Not set'}</span>
                                                     </div>
                                                 </div>
                                                 <div class="timeline-item">
                                                     <div class="timeline-icon due">
                                                         <i class="fas fa-clock"></i>
                                                     </div>
                                                     <div class="timeline-content">
                                                         <span class="timeline-label">Due Date</span>
                                                         <span class="timeline-value">${task.end_date ? new Date(task.end_date).toLocaleDateString() : 'Not set'}</span>
                                                     </div>
                                                 </div>
                                                 <div class="timeline-item">
                                                     <div class="timeline-icon created">
                                                         <i class="fas fa-plus"></i>
                                                     </div>
                                                     <div class="timeline-content">
                                                         <span class="timeline-label">Created</span>
                                                         <span class="timeline-value">${new Date(task.created_at).toLocaleDateString()}</span>
                                                     </div>
                                                 </div>
                                                 <div class="timeline-item">
                                                     <div class="timeline-icon completed">
                                                         <i class="fas fa-check"></i>
                                                     </div>
                                                     <div class="timeline-content">
                                                         <span class="timeline-label">Completed</span>
                                                         <span class="timeline-value text-success fw-bold">${new Date(task.completed_at).toLocaleDateString()}</span>
                                                     </div>
                                                 </div>
                                             </div>
                                         </div>
                                     </div>
                                 </div>

                                 <!-- Assignment Section -->
                                 <div class="assignment-section">
                                     <div class="info-card">
                                         <h6 class="info-section-title">
                                             <i class="fas fa-users text-info me-2"></i>Team Assignment
                                         </h6>
                                         <div class="assigned-users-display">
                                             ${task.assigned_users_names && task.assigned_users_names !== 'Unassigned' ? 
                                                 task.assigned_users_names.split(', ').map(user => 
                                                     `<span class="user-tag">${user}</span>`
                                                 ).join('') : 
                                                 '<span class="user-tag unassigned">Unassigned</span>'
                                             }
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
