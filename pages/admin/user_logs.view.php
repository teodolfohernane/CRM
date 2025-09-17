<?php

require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}
// --- USER ACCESS CHECK ---
if (!has_access('userlogs-admin')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

// Fetch filters
$usertype = $_GET['usertype'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "SELECT l.*, u.id as user_id, u.name, u.user_type, u.company, u.profile_photo, u.role_type
          FROM tbl_user_logs l
          JOIN tbluser u ON l.user_id = u.id
          WHERE 1";
$params = [];

if ($search) {
    $query .= " AND (u.name LIKE ? OR l.log_action LIKE ? OR l.log_description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($date_from) {
    $query .= " AND l.log_time >= ?";
    $params[] = $date_from . " 00:00:00";
}
if ($date_to) {
    $query .= " AND l.log_time <= ?";
    $params[] = $date_to . " 23:59:59";
}

if ($usertype) {
    $query .= " AND u.user_type = ?";
    $params[] = $usertype;
}
if ($user_id) {
    $query .= " AND u.id = ?";
    $params[] = $user_id;
}
$query .= " ORDER BY l.log_time DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$user_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    echo json_encode($user_logs);
    exit;
}

function formatDateTime($dt)
{
    return date('M d, Y h:i A', strtotime($dt));
}

$current_user_permissions = get_module_permissions('userlogs-admin');


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>User Activity Logs</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .custom-page-link {
            border: 1px solid #dee2e6;
            color: #6c757d;
            padding: 0.375rem 0.75rem;
            margin-left: -1px;
            background-color: #fff;
            border-radius: 0;
        }

        .custom-page-link:hover {
            z-index: 2;
            color: #0056b3;
            text-decoration: none;
            background-color: #e9ecef;
            border-color: #dee2e6;
        }

        .page-item.active .custom-page-link {
            z-index: 3;
            color: #fff;
            background-color: #007bff;
            border-color: #007bff;
        }

        .page-item.disabled .custom-page-link {
            color: #6c757d;
            pointer-events: none;
            cursor: auto;
            background-color: #fff;
            border-color: #dee2e6;
        }

        .custom-page-link.arrow {
            font-size: 0.875rem;
        }

        .user-img-thumb {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>

</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="users.view.php">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">User Logs</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">User Logs</h2>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card p-3">
                        <h5 class="mb-4">Filter User Logs</h5>
                        <form id="userLogsFilterForm" onsubmit="return false;">
                            <div class="d-flex flex-wrap gap-3 align-items-end">
                                <div style="min-width:400px;">
                                    <label for="userSearch" class="form-label">Search</label>
                                    <input type="text" id="userSearch" name="search" class="form-control"
                                        placeholder="Search action, description...">
                                </div>
                                <div style="min-width:180px;">
                                    <label for="usertypeSelect" class="form-label">Usertype</label>
                                    <select class="form-select" id="usertypeSelect" name="usertype">
                                        <option value="">All</option>
                                        <option value="driver">Driver</option>
                                        <option value="accounting">Accounting</option>
                                        <option value="safety">Safety</option>
                                        <option value="dispatch">Dispatch</option>
                                        <!-- Add more as needed -->
                                    </select>
                                </div>
                                <div style="min-width:180px;">
                                    <label for="userSelect" class="form-label">User</label>
                                    <select class="form-select" id="userSelect" name="user_id" disabled>
                                        <option value="">All</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="dateFrom" class="form-label">From</label>
                                    <input type="date" class="form-control" id="dateFrom" name="date_from">
                                </div>
                                <div>
                                    <label for="dateTo" class="form-label">To</label>
                                    <input type="date" class="form-control" id="dateTo" name="date_to">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>User Logs</h6>
                        </div>
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0" id="logsTable">
                                <thead>
                                    <tr>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            User</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Usertype</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Action</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Description</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Module</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Date/Time</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2 text-center">
                                            Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Pagination will populate this -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <nav aria-label="User logs pagination">
                <ul class="pagination justify-content-start" id="logsPagination">
                    <!-- Pagination buttons will be inserted here -->
                </ul>
            </nav>
        </div>
        <footer class="footer pt-3">
            <div class="container-fluid">
                <div class="row align-items-center justify-content-lg-between">
                    <div class="col-lg-6 mb-lg-0 mb-4">
                        <div class="copyright text-center text-sm text-muted text-lg-start">
                            &copy;
                            <script>document.write(new Date().getFullYear())</script> User Logs
                        </div>
                    </div>
                </div>
            </div>
        </footer>
        </div>
    </main>
    <!-- Include Fuse.js for search functionality -->
    <script src="https://cdn.jsdelivr.net/npm/fuse.js@6.6.2"></script>
    <!-- Include pagination script -->
    <script src="assets/js/user-logs-pagination.js"></script>

    <script>
        const currentUserPermissions = <?php echo json_encode($current_user_permissions); ?>;

        document.addEventListener('DOMContentLoaded', function () {
            // Fetch users by usertype
            document.getElementById('usertypeSelect').addEventListener('change', function () {
                const usertype = this.value;
                const userSelect = document.getElementById('userSelect');
                userSelect.innerHTML = '<option value="">All</option>';
                userSelect.disabled = true;
                if (!usertype) {
                    filterLogs();
                    return;
                }
                fetch('api/get_usertype.php?usertype=' + encodeURIComponent(usertype))
                    .then(res => res.json())
                    .then(users => {
                        users.forEach(user => {
                            userSelect.innerHTML += `<option value="${user.id}">${user.name}</option>`;
                        });
                        userSelect.disabled = false;
                        filterLogs();
                    });
            });

            // Filter when user is selected
            document.getElementById('userSelect').addEventListener('change', filterLogs);

            // Date filters
            document.getElementById('dateFrom').addEventListener('change', filterLogs);
            document.getElementById('dateTo').addEventListener('change', filterLogs);

            // Initial fetch of all logs (AJAX)
            filterLogs();

            function filterLogs() {
                const usertype = document.getElementById('usertypeSelect').value;
                const user_id = document.getElementById('userSelect').value;
                const search = document.getElementById('userSearch').value;
                const date_from = document.getElementById('dateFrom').value;
                const date_to = document.getElementById('dateTo').value;

                // AJAX fetch filtered logs
                const params = new URLSearchParams({
                    usertype, user_id, search, date_from, date_to
                });

                fetch('user_logs.view.php?' + params.toString() + '&ajax=1', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(res => res.json())
                    .then(data => {
                        updateLogsTable(data);
                    });
            }
        });
    </script>

    </body>

</html>