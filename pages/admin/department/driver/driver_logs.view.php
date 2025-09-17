<?php
require_once __DIR__ . '/../../config/session_config.php';
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../helper/user_module_access.php';
require_once __DIR__ . '/../../helper/theme.php';
require_once __DIR__ . '/../../includes/functions.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}


if (!has_access('driverlogs-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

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
        $conn->prepare("INSERT INTO tbl_driver_logs (driver_id, action, timestamp) VALUES (?, 'login', NOW())")
            ->execute([$mock_driver_id]);
    }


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
    die("Database error: " . $e->getMessage());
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
    <?php include '../../includes/header_includes.php'; ?>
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

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    </body>
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/floating_action_button.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="../driver/driver_overview.view.php">Driver</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Driver Logs</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Driver Logs</h2>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12 mx-auto">
                    <div class="mb-1 text-end">
                        <a href="../../user_logs.view.php" class="btn btn-primary">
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