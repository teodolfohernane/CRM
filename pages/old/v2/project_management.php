<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Get active projects
$stmt = $conn->query("SELECT p.*, 
    (SELECT COUNT(*) FROM tblproject_tasks WHERE project_id = p.id) as total_tasks,
    (SELECT COUNT(*) FROM tblproject_tasks WHERE project_id = p.id AND status = 'completed') as completed_tasks,
    (SELECT COUNT(*) FROM tblproject_members WHERE project_id = p.id) as total_members
    FROM tblprojects p 
    WHERE p.status = 'active' 
    ORDER BY p.created_at DESC");
$projects = $stmt->fetchAll();

// Get user's tasks
$stmt = $conn->prepare("SELECT t.*, p.name as project_name 
    FROM tblproject_tasks t 
    JOIN tblprojects p ON t.project_id = p.id 
    WHERE t.assigned_to = ? AND t.status != 'completed' 
    ORDER BY t.due_date ASC");
$stmt->execute([$admin_id]);
$my_tasks = $stmt->fetchAll();

// Get upcoming events
$stmt = $conn->query("SELECT e.*, p.name as project_name 
    FROM tblproject_events e 
    JOIN tblprojects p ON e.project_id = p.id 
    WHERE e.start_datetime >= CURDATE() 
    ORDER BY e.start_datetime ASC 
    LIMIT 5");
$upcoming_events = $stmt->fetchAll();

// Get recent messages
$stmt = $conn->query("SELECT m.*, p.name as project_name, u.name as user_name 
    FROM tblproject_messages m 
    JOIN tblprojects p ON m.project_id = p.id 
    JOIN tbluser u ON m.user_id = u.id 
    ORDER BY m.created_at DESC 
    LIMIT 5");
$recent_messages = $stmt->fetchAll();

// Get check-in questions
$stmt = $conn->query("SELECT * FROM tblcheckin_questions WHERE is_active = 1 ORDER BY frequency");
$checkin_questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Project Management</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .project-card {
            transition: transform 0.2s;
        }

        .project-card:hover {
            transform: translateY(-5px);
        }

        .task-item {
            border-left: 4px solid transparent;
        }

        .task-item.priority-high {
            border-left-color: #dc3545;
        }

        .task-item.priority-medium {
            border-left-color: #ffc107;
        }

        .task-item.priority-low {
            border-left-color: #28a745;
        }

        .checkin-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }

        .calendar-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Project Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search projects...">
                        </div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Quick Actions</h5>
                                <div>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal">
                                        <i class="fas fa-plus me-2"></i>New Project
                                    </button>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#newTaskModal">
                                        <i class="fas fa-tasks me-2"></i>New Task
                                    </button>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#newEventModal">
                                        <i class="fas fa-calendar-plus me-2"></i>New Event
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="row">
                <!-- Projects Overview -->
                <div class="col-xl-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Active Projects</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($projects as $project): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card project-card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($project['name']); ?></h6>
                                                <p class="card-text text-sm text-muted">
                                                    <?php echo htmlspecialchars(substr($project['description'], 0, 100)) . '...'; ?>
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div class="progress w-75">
                                                        <?php
                                                        $progress = $project['total_tasks'] > 0
                                                            ? ($project['completed_tasks'] / $project['total_tasks']) * 100
                                                            : 0;
                                                        ?>
                                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%"></div>
                                                    </div>
                                                    <span class="badge bg-primary"><?php echo $project['total_members']; ?> members</span>
                                                </div>
                                            </div>
                                            <div class="card-footer bg-transparent">
                                                <a href="project_details.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- My Tasks & Calendar -->
                <div class="col-xl-4 mb-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">My Tasks</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($my_tasks as $task): ?>
                                    <div class="list-group-item task-item priority-<?php echo $task['priority']; ?>">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($task['title']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($task['project_name']); ?></small>
                                            </div>
                                            <span class="badge bg-<?php echo $task['due_date'] < date('Y-m-d') ? 'danger' : 'warning'; ?>">
                                                <?php echo date('M d', strtotime($task['due_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Calendar</h5>
                        </div>
                        <div class="card-body">
                            <div id="calendar" class="calendar-container"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages & Check-ins -->
            <div class="row">
                <!-- Recent Messages -->
                <div class="col-xl-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Recent Messages</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($recent_messages as $message): ?>
                                <div class="d-flex mb-4">
                                    <div class="flex-shrink-0">
                                        <div class="avatar avatar-sm rounded-circle bg-gradient-primary">
                                            <i class="fas fa-user text-white"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($message['title']); ?></h6>
                                        <p class="text-sm mb-1"><?php echo htmlspecialchars($message['message']); ?></p>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($message['user_name']); ?> in
                                            <?php echo htmlspecialchars($message['project_name']); ?> •
                                            <?php echo date('M d, Y', strtotime($message['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Check-ins -->
                <div class="col-xl-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Daily Check-in</h5>
                        </div>
                        <div class="card-body">
                            <form class="checkin-form">
                                <?php foreach ($checkin_questions as $question): ?>
                                    <div class="mb-3">
                                        <label class="form-label"><?php echo htmlspecialchars($question['question']); ?></label>
                                        <textarea class="form-control" rows="2" required></textarea>
                                    </div>
                                <?php endforeach; ?>
                                <button type="submit" class="btn btn-primary w-100">Submit Check-in</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- New Project Modal -->
    <div class="modal fade" id="newProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newProjectForm">
                        <div class="mb-3">
                            <label class="form-label">Project Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="newProjectForm" class="btn btn-primary">Create Project</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <!-- FullCalendar JS -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>

    <script>
        // Initialize scrollbar for Windows platform
        var win = navigator.platform.indexOf('Win') > -1;
        if (win && document.querySelector('#sidenav-scrollbar')) {
            var options = {
                damping: '0.5'
            }
            Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
        }

        // Initialize FullCalendar
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: 'get_calendar_events.php',
                eventClick: function(info) {
                    // Handle event click
                }
            });
            calendar.render();
        });

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Handle form submissions
        document.getElementById('newProjectForm').addEventListener('submit', function(e) {
            e.preventDefault();
            // Add AJAX submission here
        });
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>