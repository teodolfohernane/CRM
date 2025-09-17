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

if (!has_access('active_users')) {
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
    <title>Active Users - Availability Dashboard</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .user-img-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid #eee;
        }

        .status-badge {
            font-size: 0.85em;
            padding: 0.3em 0.7em;
        }

        /* router runner */
        /* lampugano tracking */
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <!-- Hero Section -->
            <div class="row">
                <div class="col-12">
                    <div class="hero">
                        <div class="row align-items-center">
                            <div class="col-lg-8">
                                <h2 class="mb-2">Active Users</h2>
                                <p class="mb-0 opacity-8">
                                    Monitor and manage all currently active users in real-time across your organization.
                                    Track user activity, session status, and availability metrics.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Online
                                        </p>
                                        <h5 class="font-weight-bolder mb-0" id="totalOnline">
                                            0
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-globe text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-end mb-3">
                        <a href="session_logs.view.php" class="btn btn-outline">
                            <i class="fa fa-history me-1"></i> View Session Logs
                        </a>
                    </div>
                    <!-- Filters and Search -->
                    <div class="row">
                        <div class="col-md-3">
                            <select id="filterUserType" class="form-select">
                                <option value="">All User Types</option>
                                <option value="accounting">Accounting</option>
                                <option value="dispatch">Dispatch</option>
                                <option value="safety">Safety</option>
                                <option value="driver">Driver</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="filterDepartment" class="form-select">
                                <option value="">All Departments</option>
                                <option value="accounting">Accounting</option>
                                <option value="dispatch">Dispatch</option>
                                <option value="safety">Safety</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <input type="text" id="activeUserSearch" class="form-control"
                                placeholder="Search active users...">
                        </div>
                    </div>
                </div>
            </div>
            <!-- Active Users Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <div class="row align-items-center">
                                <div class="col-lg-6">
                                    <h6>Active Users</h6>
                                    <p class="text-sm mb-0">
                                        Real-time view of all active users
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0" id="activeUsersTable">
                                    <thead>
                                        <tr>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                User</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Status</th>
                                            <th
                                                class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                Department | Role</th>
                                            <th
                                                class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                Last Activity</th>
                                            <th
                                                class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="activeUsersTableBody">
                                        <!-- Users will be loaded here via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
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
                            ©
                            <script>
                                document.write(new Date().getFullYear())
                            </script>
                            Availability Dashboard
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </main>
    <script>
        let activeUsers = [];
        let fuse = null;

        function fetchActiveUsers() {
            const userType = document.getElementById('filterUserType').value;
            const department = document.getElementById('filterDepartment').value;
            const search = document.getElementById('activeUserSearch').value.trim();

            let url = `api/get_user_session.php?user_type=${encodeURIComponent(userType)}&department=${encodeURIComponent(department)}&search=${encodeURIComponent(search)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    activeUsers = data.users || [];
                    document.getElementById('totalOnline').textContent = data.total || 0;
                    fuse = new Fuse(activeUsers, {
                        keys: ['name', 'email', 'user_type', 'department', 'company', 'role_type'],
                        threshold: 0.4
                    });
                    renderActiveUsersTable(activeUsers);
                });
        }

        function renderActiveUsersTable(users) {
            const tbody = document.getElementById('activeUsersTableBody');
            if (!users.length) {
                tbody.innerHTML = `<tr id="noUsersRow">
            <td colspan="5" class="text-center">
                <div class="no-users py-4">
                    <i class="fas fa-user-slash fa-2x mb-2"></i>
                    <h4>No Users Found</h4>
                    <p>There are currently no active users.</p>
                </div>
            </td>
        </tr>`;
                return;
            }
            tbody.innerHTML = users.map(user => `        <tr>
            <td>
                <div class="d-flex align-items-center">
                    <img src="${user.profile_photo || '../../media/asset-corp.png'}" class="user-img-thumb me-2" alt="User">
                    <span class="fw-bold">${user.name}</span>
                </div>
            </td>
            <td>
                <span class="status-badge badge bg-success">Online</span>
            </td>
            <td class="text-center">
                <span class="text-xs font-weight-bold">
                    ${user.department ? user.department.charAt(0).toUpperCase() + user.department.slice(1) : 'N/A'}
                </span>
                <br>
                <span class="text-muted text-xxs" style="font-size: 0.8em;">
                    ${user.user_type ? user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1) : ''}
                </span>
            </td>
            <td class="text-center">${user.last_activity ? new Date(user.last_activity).toLocaleString() : 'N/A'}</td>
            <td class="align-middle text-center">
                <div class="btn-group">
                    <button class="btn btn-sm btn-info" title="View"
                        onclick="viewUser(${parseInt(user.id)})">
                        <i class="fas fa-eye"></i>
                    </button>
                  
                </div>
            </td>
        </tr>
    `).join('');
        }

        function formatDuration(seconds) {
            if (!seconds) return 'N/A';
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            const s = seconds % 60;
            return `${h}h ${m}m ${s}s`;
        }

        document.getElementById('filterUserType').addEventListener('change', fetchActiveUsers);
        document.getElementById('filterDepartment').addEventListener('change', fetchActiveUsers);
        document.getElementById('activeUserSearch').addEventListener('input', function () {
            if (!fuse) return;
            const search = this.value.trim();
            if (!search) {
                renderActiveUsersTable(activeUsers);
            } else {
                const result = fuse.search(search);
                renderActiveUsersTable(result.map(r => r.item));
            }
        });

        setInterval(fetchActiveUsers, 10000);
        document.addEventListener('DOMContentLoaded', fetchActiveUsers);

        function viewUser(id) {
            window.location.href = `user_session.view.php?id=${id}`;
        }
        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user?')) {
                alert('Delete user: ' + id);
                // Implement AJAX call to delete user
            }
        }
        function archiveUser(id) {
            if (confirm('Archive this user?')) {
                alert('Archive user: ' + id);
                // Implement AJAX call to archive user
            }
        }
    </script>
    </body>

</html>