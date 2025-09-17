<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Fetch filters
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$query = "SELECT l.*, u.name, u.user_type, u.department, u.profile_photo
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
$query .= " ORDER BY l.log_time DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$user_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatDateTime($dt)
{
    return date('M d, Y H:i', strtotime($dt));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>User Activity Logs</title>
    <?php include '../includes/header_includes.php'; ?>
    <link rel="stylesheet" href="./assets/css/dashboard.css">
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>User Activity Logs</h2>
                    <p class="mb-0">View, search, filter, and export user activity logs.</p>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-12">
                    <form class="row g-2 align-items-end" method="get">
                        <div class="col-md-3">
                            <input type="text" name="search" class="form-control"
                                placeholder="Search user, action, description"
                                value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="date_from" class="form-control"
                                value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="date_to" class="form-control"
                                value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-5 d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                            <a href="user_logs.view.php" class="btn btn-secondary w-100">Reset</a>
                            <button type="button" class="btn btn-success w-100"
                                onclick="exportTableToCSV('user_logs.csv')">
                                <i class="fas fa-file-export me-1"></i>Export CSV
                            </button>
                        </div>
                    </form>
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
                                            <th>Photo</th>
                                            <th>Name</th>
                                            <th>Department</th>
                                            <th>Action</th>
                                            <th>Description</th>
                                            <th>Module</th>
                                            <th>Date/Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($user_logs)): ?>
                                            <!-- Mockup user row -->
                                            <tr>
                                                <td>
                                                    <img src="../media/asset-corp.png"
                                                        style="width:40px; height:40px; border-radius:50%;">
                                                </td>
                                                <td>Corp User</td>
                                                <td>
                                                    Corporate<br>
                                                    <span style="font-size: 0.85em; color: #888;">Admin</span>
                                                </td>
                                                <td>Login</td>
                                                <td style="max-width:220px; white-space:pre-line; word-break:break-word;">
                                                    Mockup log description for demonstration.
                                                </td>
                                                <td>Dashboard</td>
                                                <td><?php echo formatDateTime(date('Y-m-d H:i:s')); ?></td>
                                            </tr>
                                            <tr>
                                                <td colspan="8" class="text-center text-secondary">No logs found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($user_logs as $log): ?>
                                                <tr>
                                                    <td>
                                                        <?php if (!empty($log['profile_photo'])): ?>
                                                            <img src="../uploads/profile/<?php echo htmlspecialchars($log['profile_photo']); ?>"
                                                                style="width:40px; height:40px; border-radius:50%;">
                                                        <?php else: ?>
                                                            <img src="../media/default-user.png"
                                                                style="width:40px; height:40px; border-radius:50%;">
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($log['name']); ?></td>
                                                    <td>
                                                        <?php echo htmlspecialchars($log['department']); ?><br>
                                                        <span
                                                            style="font-size: 0.85em; color: #888;"><?php echo htmlspecialchars($log['user_type']); ?></span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($log['log_action']); ?></td>
                                                    <td style="max-width:220px; white-space:pre-line; word-break:break-word;">
                                                        <?php echo htmlspecialchars($log['log_description']); ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($log['log_module']); ?></td>
                                                    <td><?php echo formatDateTime($log['log_time']); ?></td>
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
        // Export table to CSV
        function exportTableToCSV(filename) {
            var csv = [];
            var rows = document.querySelectorAll("#logsTable tr");
            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll("td, th");
                for (var j = 0; j < cols.length; j++)
                    row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                csv.push(row.join(","));
            }
            var csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
            var downloadLink = document.createElement("a");
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = "none";
            document.body.appendChild(downloadLink);
            downloadLink.click();
        }
    </script>

</body>

</html>