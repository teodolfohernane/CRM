<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('user_logs')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>User Session History & Analytics</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .status-badge {
            font-size: 0.85em;
            padding: 0.3em 0.7em;
        }

        .user-img-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid #eee;
        }

        .table td,
        .table th {
            vertical-align: middle !important;
        }

        .chart-container {
            min-height: 300px;
        }
    </style>
</head>


<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class=" hero col-12">
                    <h2 class="mb-2">User Session Logs</h2>
                    <p class="mb-0 opacity-8">
                        View all user sessions, including active and inactive. Analyze usage patterns and session
                        statistics.
                    </p>
                </div>
            </div>
            <!-- Analytics Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card chart-container p-3">
                        <h6 class="mb-3">Active vs Inactive Sessions</h6>
                        <canvas id="sessionsPie"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card chart-container p-3">
                        <h6 class="mb-3">Sessions per Department</h6>
                        <canvas id="sessionsBar"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card chart-container p-3">
                        <h6 class="mb-3">Avg. Session Duration (Daily)</h6>
                        <canvas id="sessionsLine"></canvas>
                    </div>
                </div>
            </div>
            <!-- Search -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <input type="text" id="sessionHistorySearch" class="form-control"
                                placeholder="Search logs by user, department, action, status, timestamp, or session id...">
                        </div>
                    </div>
                </div>
            </div>
            <!-- Session Logs Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Session Logs</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0" id="sessionHistoryTable">
                                    <thead>
                                        <tr>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                User</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Department</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Action</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Status</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Timestamp</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="sessionHistoryTableBody">
                                        <!-- Data loaded via JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        let logs = [];

        document.addEventListener('DOMContentLoaded', function () {
            fetch('api/get_session_analytics.php')
                .then(res => res.json())
                .then(data => {
                    // Pie Chart: Active vs Inactive
                    new Chart(document.getElementById('sessionsPie'), {
                        type: 'pie',
                        data: {
                            labels: ['Active', 'Inactive'],
                            datasets: [{
                                data: [data.active_sessions, data.inactive_sessions],
                                backgroundColor: ['#4caf50', '#f44336']
                            }]
                        }
                    });
                    // Bar Chart: Sessions per Department
                    new Chart(document.getElementById('sessionsBar'), {
                        type: 'bar',
                        data: {
                            labels: data.departments,
                            datasets: [{
                                label: 'Sessions',
                                data: data.sessions_per_department,
                                backgroundColor: '#2196f3'
                            }]
                        }
                    });
                    // Line Chart: Avg. Session Duration per Day
                    new Chart(document.getElementById('sessionsLine'), {
                        type: 'line',
                        data: {
                            labels: data.days,
                            datasets: [{
                                label: 'Avg Duration (min)',
                                data: data.avg_duration_per_day,
                                borderColor: '#ff9800',
                                fill: false
                            }]
                        }
                    });
                });

            fetchSessionHistory();

            document.getElementById('sessionHistorySearch').addEventListener('input', function () {
                fetchSessionHistory();
            });
        });

        function fetchSessionHistory() {
            const search = document.getElementById('sessionHistorySearch').value.trim();
            let url = `api/get_session_logs.php?search=${encodeURIComponent(search)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    logs = data.logs || [];
                    renderSessionHistoryTable(logs);
                });
        }

        function renderSessionHistoryTable(logs) {
            const tbody = document.getElementById('sessionHistoryTableBody');
            if (!logs.length) {
                tbody.innerHTML = `<tr id="noLogsRow">
                    <td colspan="6" class="text-center">
                        <div class="no-users py-4">
                            <i class="fas fa-user-slash fa-2x mb-2"></i>
                            <h4>No Session Logs Found</h4>
                            <p>There are currently no session logs in the system.</p>
                        </div>
                    </td>
                </tr>`;
                return;
            }
            tbody.innerHTML = logs.map(log => `
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="../../media/asset-corp.png" class="user-img-thumb me-2" alt="User">
                            <span class="text-xs fw-bold">${log.user_name ? log.user_name : 'N/A'}</span>
                        </div>
                    </td>
                    <td>
                        <span class="text-xs font-weight-bold">${log.department ? log.department.charAt(0).toUpperCase() + log.department.slice(1) : 'N/A'}</span>
                    </td>
                    <td>
                        <span class="text-xs font-weight-bold">${log.action ? log.action.charAt(0).toUpperCase() + log.action.slice(1) : 'N/A'}</span>
                    </td>
                    <td>
                        <span class="status-badge badge ${log.status === 'active' ? 'bg-success' : 'bg-secondary'}">
                            ${log.status ? log.status.charAt(0).toUpperCase() + log.status.slice(1) : 'Inactive'}
                        </span>
                    </td>
                    <td>
                        <span class="text-xs font-weight-bold">${new Date(log.timestamp).toLocaleString()}</span>
                    </td>
                    <td class="align-middle text-center">
    <div class="btn-group">
        <button class="btn btn-sm btn-info" title="View"
            onclick="viewUser(${parseInt(log.user_id)})">
            <i class="fas fa-eye"></i>
        </button>
        <button class="btn btn-sm btn-danger" title="Delete"
            onclick="deleteSessionLog(${parseInt(log.id)})">
            <i class="fas fa-trash-alt"></i>
        </button>
        <button class="btn btn-sm btn-secondary" title="Archive"
            onclick="archiveSessionLog(${parseInt(log.id)})">
            <i class="fas fa-archive"></i>
        </button>
    </div>
</td>
                </tr>
            `).join('');
        }


        function viewUser(id) {
            window.location.href = `user_session.view.php?id=${id}`;
        }

        function deleteSessionLog(id) {
            if (confirm('Are you sure you want to delete this session log?')) {
                alert('Delete session log: ' + id);
                // Implement AJAX call to delete log
            }
        }

        function archiveSessionLog(id) {
            if (confirm('Archive this session log?')) {
                alert('Archive session log: ' + id);
                // Implement AJAX call to archive log
            }
        }
    </script>
</body>

</html>