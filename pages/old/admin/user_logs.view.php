<?php

session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'includes/functions.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}
// --- USER ACCESS CHECK ---
if (!has_access('active_users')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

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

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>User Activity Logs</title>
    <?php include 'includes/header_includes.php'; ?>

</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row justify-content-center align-items-center mb-3" style="min-height: 220px;">
                <div class="col-lg-12 col-md-8 col-12 mb-4 mb-lg-0 d-flex flex-column justify-content-center">
                    <div class="card p-3">
                        <div class="mb-2" style="font-size:2.1rem; font-weight:800; color:#1a237e;">
                            <i class="fas fa-exclamation-triangle me-2" style="color:#ff9800;"></i>
                            Upcoming Feature Notice!
                        </div>
                        <div class="mb-2" style="font-size:1.15rem; color:#b26a00; font-weight:500;">
                            Sorry for the inconvenience!
                        </div>
                        <div class="mb-2" style="color:#333; font-size:1.05rem;">
                            <i class="fas fa-users-cog me-1"></i>
                            <b>This module will soon be available for other system users:</b>
                            <span class="ms-1">Dispatch, Safety, Accounting, and Driver.</span>
                        </div>
                        <div class="mb-2" style="color:#b26a00; font-size:1rem;">
                            <i class="fas fa-eye me-1"></i>
                            <span>This is just a <b>preview page</b> because it needs to be implemented in another
                                system.</span>
                        </div>
                        <div class="mb-2" style="color:#b26a00; font-size:1rem;">
                            <i class="fas fa-calendar-alt me-1"></i>
                            Planned for the next updates.
                        </div>
                        <div class="mb-2" style="color:#b26a00; font-size:0.97rem;">
                            <i class="fas fa-user-shield me-1"></i>
                            For concerns, contact <b>ANDY</b> (IT Team)
                        </div>
                    </div>
                </div>
            </div>
            <div class="row ">
                <div class="hero">
                    <h2>User Activity Logs</h2>
                    <p class="mb-0">View, search, filter, and export user activity logs.</p>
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
                        <div class="card-body px-0 pt-0 pb-2">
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
                                        <?php if (empty($user_logs)): ?>
                                            <tr id="noUsersRow">
                                                <td colspan="9" class="text-center">
                                                    <div class="no-users py-4">
                                                        <i class="fas fa-user-slash fa-2x mb-2"></i>
                                                        <h4>No User Logs Found</h4>
                                                        <p>No user logs match your search criteria.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($user_logs as $log): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo !empty($log['profile_photo']) ? '../../uploads/profile_photos/' . htmlspecialchars($log['profile_photo']) : '../../media/asset-corp.png'; ?>"
                                                                class="user-img-thumb me-2" alt="User">
                                                            <span
                                                                class="fw-bold"><?php echo htmlspecialchars($log['name']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-xs fw-bold">
                                                                <?php
                                                                if ($log['user_type'] === 'driver') {
                                                                    echo 'Driver';
                                                                } else {
                                                                    echo htmlspecialchars(ucfirst($log['user_type']));
                                                                }
                                                                ?>
                                                            </span>
                                                            <?php if ($log['user_type'] === 'driver' && !empty($log['role_type'])): ?>
                                                                <span class="text-muted text-xs">
                                                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $log['role_type']))); ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="text-xs font-weight-bold"><?php echo htmlspecialchars($log['log_action']); ?></span>
                                                    </td>
                                                    <td
                                                        style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                        <span class="text-xs"
                                                            title="<?php echo htmlspecialchars($log['log_description']); ?>">
                                                            <?php echo strlen($log['log_description']) > 60 ? htmlspecialchars(substr($log['log_description'], 0, 60)) . '...' : htmlspecialchars($log['log_description']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="text-xs"><?php echo htmlspecialchars($log['log_module']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="text-xs"><?php echo formatDateTime($log['log_time']); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-info" title="View"
                                                                onclick="viewLogDetails(<?php echo $log['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-warning" title="Archive"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#archiveLogModal<?php echo $log['id']; ?>">
                                                                <i class="fas fa-archive"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" title="Delete"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#deleteLogModal<?php echo $log['id']; ?>">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </div>
                                                        <!-- Archive Modal -->
                                                        <?php include 'includes/archive_log_modal.php'; ?>
                                                        <!-- Delete Modal -->
                                                        <?php include 'includes/delete_log_modal.php'; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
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
    <script>
        let allLogs = [];

        function renderLogsTable(logs) {
            const tbody = document.querySelector('#logsTable tbody');
            if (!logs.length) {
                tbody.innerHTML = `<tr id="noUsersRow">
            <td colspan="9" class="text-center">
                <div class="no-users py-4">
                    <i class="fas fa-user-slash fa-2x mb-2"></i>
                    <h4>No User Logs Found</h4>
                    <p>No user logs match your search criteria.</p>
                </div>
            </td>
        </tr>`;
                return;
            }
            tbody.innerHTML = logs.map(log => `
        <tr>
            <td>
                <div class="d-flex align-items-center">
                    <img src="${log.profile_photo ? '../../uploads/profile_photos/' + log.profile_photo : '../../media/asset-corp.png'}"
                        class="user-img-thumb me-2" alt="User">
                    <span class="fw-bold">${log.name}</span>
                </div>
            </td>
            <td>
                <div class="d-flex flex-column">
                    <span class="text-xs fw-bold">
                        ${log.user_type === 'driver' ? 'Driver' : (log.user_type.charAt(0).toUpperCase() + log.user_type.slice(1))}
                    </span>
                    ${log.user_type === 'driver' && log.role_type ? `<span class="text-muted text-xs">${log.role_type.replace(/_/g, ' ')}</span>` : ''}
                </div>
            </td>
            <td>
                <span class="text-xs font-weight-bold">${log.log_action}</span>
            </td>
            <td style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                <span class="text-xs" title="${log.log_description}">
                    ${log.log_description.length > 60 ? log.log_description.substring(0, 60) + '...' : log.log_description}
                </span>
            </td>
            <td>
                <span class="text-xs">${log.log_module}</span>
            </td>
            <td>
                <span class="text-xs">${new Date(log.log_time).toLocaleString('en-US', { month: 'short', day: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true })}</span>
            </td>
            <td class="align-middle text-center">
                <div class="btn-group">
                    <button class="btn btn-sm btn-info" title="View" onclick="viewLogDetails(${log.user_id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-warning" title="Archive" data-bs-toggle="modal" data-bs-target="#archiveLogModal${log.id}">
                        <i class="fas fa-archive"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" title="Delete" data-bs-toggle="modal" data-bs-target="#deleteLogModal${log.id}">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
                ${getArchiveModal(log.id)}
                ${getDeleteModal(log.id)}
            </td>
        </tr>
    `).join('');
        }

        function getDeleteModal(id) {
            return `
            <div class="modal fade" id="deleteLogModal${id}" tabindex="-1" aria-labelledby="deleteLogModalLabel${id}" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="process/process_user_log.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="log_id" value="${id}">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title" id="deleteLogModalLabel${id}">Delete Log</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                Are you sure you want to delete this log entry?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>`;
        }

        function getArchiveModal(id) {
            return `
            <div class="modal fade" id="archiveLogModal${id}" tabindex="-1" aria-labelledby="archiveLogModalLabel${id}" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="process/process_user_log.php">
                        <input type="hidden" name="action" value="archive">
                        <input type="hidden" name="log_id" value="${id}">
                        <div class="modal-content">
                            <div class="modal-header bg-warning text-white">
                                <h5 class="modal-title" id="archiveLogModalLabel${id}">Archive Log</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                Are you sure you want to archive this log entry?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning">Archive</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>`;
        }

        function viewLogDetails(user_id) {
            window.location.href = 'user_logs_record.view.php?id=' + user_id;
        }
        function updateLogsTable(logs) {
            allLogs = logs;
            renderLogsTable(logs);
        }

        const fuseOptions = {
            keys: ['name', 'company', 'user_type', 'role_type', 'log_action', 'log_description', 'log_module'],
            threshold: 0.4
        };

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

            // Realtime search with Fuse.js
            document.getElementById('userSearch').addEventListener('input', function () {
                const search = this.value.trim();
                if (!search) {
                    renderLogsTable(allLogs);
                    return;
                }
                const fuse = new Fuse(allLogs, fuseOptions);
                const result = fuse.search(search);
                renderLogsTable(result.map(r => r.item));
            });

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