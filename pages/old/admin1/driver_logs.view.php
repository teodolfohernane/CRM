<?php
session_start();
require_once '../config/db_connect.php';

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

function formatNumber($number)
{
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return number_format($number);
}

$month = date('m');
$year = date('Y');

try {
    $total_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE MONTH(load_date) = ? AND YEAR(load_date) = ?");
    $total_loads_stmt->execute([$month, $year]);
    $total_monthly_loads = $total_loads_stmt->fetchColumn();

    $confirmed_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE status = 'Confirmed' AND MONTH(load_date) = ? AND YEAR(load_date) = ?");
    $confirmed_loads_stmt->execute([$month, $year]);
    $monthly_confirmed_loads = $confirmed_loads_stmt->fetchColumn();

    $dispatch_stmt = $conn->prepare("SELECT COUNT(*) FROM tbldispatch WHERE is_deleted = 0 AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $dispatch_stmt->execute([$month, $year]);
    $monthly_dispatch_count = $dispatch_stmt->fetchColumn();

    $expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $expenses_stmt->execute([$month, $year]);
    $expenses_total = $expenses_stmt->fetchColumn() ?: 0;

    $asset_expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblasset_transport_expenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
    $asset_expenses_stmt->execute([$month, $year]);
    $asset_expenses_total = $asset_expenses_stmt->fetchColumn() ?: 0;

    $monthly_expenses = $expenses_total + $asset_expenses_total;

    $recent_announcements_stmt = $conn->prepare("SELECT id, title, details, image, DATE_FORMAT(created_at, '%M %d, %Y') as date, DATE_FORMAT(created_at, '%h:%i %p') as time FROM announcements WHERE archived=0 ORDER BY created_at DESC LIMIT 10");
    $recent_announcements_stmt->execute();
    $recent_announcements = $recent_announcements_stmt->fetchAll(PDO::FETCH_ASSOC);

    $today = date('Y-m-d');
    $threshold = date('Y-m-d', strtotime('+30 days'));
    $license_count_stmt = $conn->prepare("SELECT COUNT(*) FROM driver_profile WHERE license_expiration BETWEEN ? AND ?");
    $license_count_stmt->execute([$today, $threshold]);
    $licenseRenewalCount = $license_count_stmt->fetchColumn();

    $renewals_stmt = $conn->prepare("SELECT full_name, license_expiration FROM driver_profile WHERE license_expiration BETWEEN ? AND ? ORDER BY license_expiration ASC");
    $renewals_stmt->execute([$today, $threshold]);
    $renewals = $renewals_stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- MOCKUP DRIVER IF NONE EXISTS ---
    $driver_check_stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' LIMIT 1");
    $driver_check_stmt->execute();
    $mock_driver = $driver_check_stmt->fetch(PDO::FETCH_ASSOC);

    $show_mockup = false;
    if (!$mock_driver) {
        $show_mockup = true;
        $mock_name = 'Mock Driver';
        $mock_email = 'mockdriver@example.com';
        $mock_password = password_hash('password', PASSWORD_DEFAULT);
        $conn->prepare("INSERT INTO tbluser (name, user_type, email, password, status, created_at) VALUES (?, 'driver', ?, ?, 'active', NOW())")
            ->execute([$mock_name, $mock_email, $mock_password]);
        $mock_driver_id = $conn->lastInsertId();

        // Insert a mock log for the mock driver
        $conn->prepare("INSERT INTO tbl_driver_logs (driver_id, action, timestamp) VALUES (?, 'login', NOW())")
            ->execute([$mock_driver_id]);
    }

    // Fetch recent driver logs (including mock if needed)
    $driver_logs_stmt = $conn->prepare("
        SELECT l.*, u.name 
        FROM tbl_driver_logs l
        JOIN tbluser u ON l.driver_id = u.id
        WHERE u.user_type = 'driver'
        ORDER BY l.timestamp DESC
        LIMIT 20
    ");
    $driver_logs_stmt->execute();
    $driver_logs = $driver_logs_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error.");
}

function e($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Driver Logs</title>
    <?php include '../includes/header_includes.php'; ?>
    <link rel="stylesheet" href="./assets/css/dashboard.css">
    <style>
        .session-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 20px;
            padding: 16px 24px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }

        .session-header {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .session-meta {
            font-size: 0.95rem;
            color: #666;
        }

        .session-actions {
            margin-top: 8px;
        }

        .session-actions button {
            margin-right: 8px;
        }

        .session-status {
            display: inline-block;
            background: #4caf50;
            color: #fff;
            border-radius: 12px;
            font-size: 0.85rem;
            padding: 2px 10px;
            margin-right: 8px;
        }
    </style>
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
                    <h2>Manage Driver Logs</h2>
                    <p class="mb-0">
                        View, track, and manage all driver activity logs in your organization.
                    </p>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12 mx-auto">
                    <div class="mb-1 text-end">
                        <a href="user_logs.view.php" class="btn btn-primary">
                            <i class="fa fa-users"></i>
                            View All User Logs
                        </a>
                    </div>
                    <?php if (!empty($driver_logs)): ?>
                        <?php foreach ($driver_logs as $log): ?>
                            <div class="session-card d-flex align-items-center justify-content-between mb-3"
                                style="border:1px solid #e0e0e0; border-radius:8px; background:#fff; box-shadow:0 2px 8px rgba(0,0,0,0.03); padding:18px 24px;">
                                <div class="d-flex align-items-center">
                                    <img src="../media/asset-corp.png" alt="User"
                                        style="width:38px;height:38px;border-radius:50%;object-fit:cover;margin-right:14px;">
                                    <div>
                                        <div style="font-weight:600;font-size:1.08rem;"><?= e($log['name']) ?></div>
                                        <div style="font-size:0.97rem;color:#666;">
                                            <?php if (isset($log['status']) && $log['status'] === 'active'): ?>
                                                <span
                                                    style="display:inline-flex;align-items:center;background:#e8f5e9;color:#222;border-radius:6px;font-size:0.93rem;padding:2px 10px;margin-right:8px;">
                                                    <span
                                                        style="height:12px;width:12px;background:#4caf50;border-radius:50%;display:inline-block;margin-right:7px;"></span>
                                                    ACTIVE
                                                </span>
                                            <?php endif; ?>
                                            <span style="margin:0 8px;">|</span>
                                            <span><?= e($log['timestamp']) ?></span>
                                        </div>
                                        <div style="font-size:0.93rem;color:#888;">
                                            <?= ucfirst(e($log['action'])) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <!-- Info Button -->
                                    <button class="btn btn-sm btn-outline-info me-1" data-bs-toggle="modal"
                                        data-bs-target="#infoModal<?= $log['id'] ?>">Info</button>
                                    <!-- Quit Button -->
                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                        data-bs-target="#quitModal<?= $log['id'] ?>">Quit</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="session-card d-flex align-items-center justify-content-between mb-3"
                            style="border:1px solid #e0e0e0; border-radius:8px; background:#fff; box-shadow:0 2px 8px rgba(0,0,0,0.03); padding:18px 24px;">
                            <div class="d-flex align-items-center">
                                <img src="assets/img/asset-corp.png" alt="User"
                                    style="width:38px;height:38px;border-radius:50%;object-fit:cover;margin-right:14px;">
                                <div>
                                    <div style="font-weight:600;font-size:1.08rem;">Mock Driver Session</div>
                                    <div style="font-size:0.97rem;color:#666;">
                                        <span
                                            style="display:inline-flex;align-items:center;background:#e3f2fd;color:#222;border-radius:6px;font-size:0.93rem;padding:2px 10px;margin-right:8px;">
                                            <span
                                                style="height:12px;width:12px;background:#1976d2;border-radius:50%;display:inline-block;margin-right:7px;"></span>
                                            ACTIVE
                                        </span>
                                        <span style="font-weight:500;">Login</span>
                                        <span style="margin:0 8px;">|</span>
                                        <span><?= date('Y-m-d H:i:s') ?></span>
                                    </div>
                                    <div style="font-size:0.93rem;color:#888;">
                                        /home/
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <button class="btn btn-sm btn-outline-info me-1" disabled>Info</button>
                                <button class="btn btn-sm btn-outline-danger" disabled>Quit</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="modal fade" id="infoModal<?= $log['id'] ?>" tabindex="-1"
            aria-labelledby="infoModalLabel<?= $log['id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="infoModalLabel<?= $log['id'] ?>">Driver Log Info</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <strong>Name:</strong> <?= e($log['name']) ?><br>
                        <strong>Action:</strong> <?= ucfirst(e($log['action'])) ?><br>
                        <strong>Status:</strong> <?= ucfirst(e($log['status'])) ?><br>
                        <strong>Timestamp:</strong> <?= e($log['timestamp']) ?><br>
                        <strong>Log ID:</strong> <?= e($log['id']) ?><br>
                        <strong>Driver ID:</strong> <?= e($log['driver_id']) ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quit Modal -->
        <div class="modal fade" id="quitModal<?= $log['id'] ?>" tabindex="-1"
            aria-labelledby="quitModalLabel<?= $log['id'] ?>" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="quitModalLabel<?= $log['id'] ?>">Quit Session</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to quit this session?<br>
                        <strong>Name:</strong> <?= e($log['name']) ?><br>
                        <strong>Action:</strong> <?= ucfirst(e($log['action'])) ?><br>
                        <strong>Status:</strong> <?= ucfirst(e($log['status'])) ?><br>
                        <strong>Timestamp:</strong> <?= e($log['timestamp']) ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Quit</button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>