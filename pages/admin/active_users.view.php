<?php

require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}
if (!has_access('activeusers-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

$current_user_permissions = get_module_permissions('activeusers-admin');


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Active Users</title>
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
            <!-- Header: Breadcrumbs + Title -->
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="users.view.php">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Active Users</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Active Users</h2>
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
                            <h6>Active Users</h6>
                        </div>
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0" id="activeUsersTable">
                                <thead>
                                    <tr>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            User</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Status</th>
                                        <th
                                            class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Department | Role</th>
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
            <nav aria-label="Active users pagination">
                <ul class="pagination justify-content-start" id="activeUsersPagination">
                    <!-- Pagination buttons will be inserted here -->
                </ul>
            </nav>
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
    <!-- Include Fuse.js for search functionality -->
    <script src="https://cdn.jsdelivr.net/npm/fuse.js@6.6.2"></script>
    <!-- Include pagination script -->
    <script src="assets/js/active-users-pagination.js"></script>

    <script>
        const currentUserPermissions = <?php echo json_encode($current_user_permissions); ?>;

        function fetchActiveUsers() {
            const userType = document.getElementById('filterUserType').value;
            const department = document.getElementById('filterDepartment').value;
            const search = document.getElementById('activeUserSearch').value.trim();

            let url = `api/get_user_session.php?user_type=${encodeURIComponent(userType)}&department=${encodeURIComponent(department)}&search=${encodeURIComponent(search)}`;
            fetch(url)
                .then(res => res.json())
                .then(data => {
                    const users = data.users || [];
                    const total = data.total || 0;
                    updateActiveUsersTable(users, total);
                });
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

        setInterval(fetchActiveUsers, 10000);
        document.addEventListener('DOMContentLoaded', fetchActiveUsers);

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