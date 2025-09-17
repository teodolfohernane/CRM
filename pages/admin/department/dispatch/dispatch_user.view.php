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

if (!has_access('dispatch-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];


if (!isset($pdo)) {
    $pdo = $conn;
}
// Get the dispatch user id from URL parameter (when clicking "View" in overview)
$view_user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Validate user exists and is dispatch
$user_stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'dispatch'");
$user_stmt->execute([$view_user_id]);
$dispatch_user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$dispatch_user) {
    die('Dispatch user not found.');
}

// Records created by this dispatch user
$dispatch_records = $conn->query("
    SELECT t.* 
    FROM tbldispatch t
    JOIN tbluser u ON t.created_by = u.id
    WHERE u.user_type = 'dispatch' AND u.id = $view_user_id
")->fetchAll(PDO::FETCH_ASSOC);

$equipment_records = $conn->query("
    SELECT e.* 
    FROM driver_equipment e
    JOIN tbluser u ON e.created_by = u.id
    WHERE u.user_type = 'dispatch' AND u.id = $view_user_id
")->fetchAll(PDO::FETCH_ASSOC);

// Finalized payrolls for this dispatch user (using dept_payroll.user_id = tbluser.id and user_type = 'dispatch')
$payroll_records = $conn->query("
    SELECT p.*, u.name, u.department 
    FROM dept_payroll p
    JOIN tbluser u ON p.user_id = u.id
    WHERE u.user_type = 'dispatch' AND p.status = 'finalized' AND u.id = $view_user_id
")->fetchAll(PDO::FETCH_ASSOC);

// Recent session logs for this dispatch user (sidebar)
$session_logs = $conn->query("
    SELECT session_id, status, last_activity, login_time, logout_time, session_duration
    FROM tbluser_sessions
    WHERE user_id = $view_user_id AND user_type = 'dispatch'
    ORDER BY last_activity DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Dispatch User Records</title>
    <?php include __DIR__ . '/../../includes/header_includes.php'; ?>
    <style>
        .nav-tabs {
            border-bottom: 2px solid #e2e8f0;
            background: white;
            border-radius: 12px 12px 0 0;
            padding: 0.5rem 1rem 0 1rem;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        }

        .nav-tabs .nav-link {
            border: none;
            color: #000;
            font-weight: 500;
            padding: 0.75rem 1rem;
            margin-right: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            margin-bottom: .5rem;
            color: white;
            border: none;
        }

        .tab-content {
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            min-height: 400px;
        }

        .table-responsive {
            border-radius: 0 0 12px 12px;
            max-height: 600px;
            overflow-y: auto;
        }

        .table {
            margin: 0;
            font-size: 0.95rem;
        }

        .table th {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        .no-record {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }

        .no-record i {
            font-size: 4rem;
            margin-bottom: 1rem;
            margin-top: 5rem;
            opacity: 0.5;
        }

        .sidebar-logs {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            padding: 1rem 1rem 0.5rem 1rem;
            max-height: 400px;
            min-height: 400px;
            overflow-y: auto;
        }

        .log-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1rem;
            color: #ff5e62;
        }

        .log-list {
            font-size: 0.92rem;
            margin-bottom: 0.5rem;
            padding-left: 0;
            list-style: none;
        }

        .log-list li {
            margin-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.5rem;
            display: flex;
            flex-direction: column;
        }

        .log-status {
            font-weight: 600;
            color: #ffa34d;
        }

        .log-session {
            font-size: 0.85rem;
            color: #64748b;
        }

        .log-time {
            font-size: 0.85rem;
            color: #64748b;
        }
    </style>
</head>

<body class="<?= !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include __DIR__ . '/../../includes/sidenav.php'; ?>
    <?php include __DIR__ . '/../../includes/floating_action_button.php'; ?>
    <?php include __DIR__ . '/../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include __DIR__ . '/../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-lg-12">
                    <div class="hero mb-4">
                        <h2 class="mb-2">Dispatch User Records</h2>
                        <p class="mb-0 opacity-8">
                            All records and activities created by <?= htmlspecialchars($dispatch_user['name']) ?>.
                        </p>
                    </div>

                    <div class="card mb-4" style="max-width: 900px;">
                        <div class="card-body d-flex align-items-center" style="gap: 1.5rem; padding: 1.5rem 2rem;">
                            <?php
                            $profilePath = '../../uploads/profile_photo/' . $dispatch_user['profile_photo'];
                            $defaultPath = '../../media/asset-corp.png';
                            $imgSrc = (!empty($dispatch_user['profile_photo']) && file_exists($profilePath)) ? $profilePath : $defaultPath;
                            ?>
                            <img src="<?= htmlspecialchars($imgSrc) ?>"
                                alt="<?= htmlspecialchars($dispatch_user['name']) ?>" class="user-avatar"
                                style="width:72px;height:72px;border-radius:50%;object-fit:cover;box-shadow:0 2px 8px rgba(60,72,100,0.10);">
                            <div style="flex:1;">
                                <div class="fw-bold fs-4 mb-1"><?= htmlspecialchars($dispatch_user['name']) ?></div>
                                <div class="text-muted mb-1"><?= htmlspecialchars($dispatch_user['email']) ?></div>
                                <div class="text-muted mb-1">Department:
                                    <?= htmlspecialchars($dispatch_user['department'] ?? 'N/A') ?>
                                </div>
                                <div>
                                    <span
                                        class="badge <?= $dispatch_user['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= ucfirst($dispatch_user['status']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ms-auto" style="align-self: flex-start;">
                                <a href="user_session.view.php?id=<?= $dispatch_user['id'] ?>"
                                    class="btn btn-outline btn-sm" style="white-space:nowrap;">
                                    <i class="fas fa-history me-1"></i> View User Session Activity
                                </a>
                            </div>
                            <div class="ms-auto" style="align-self: flex-start;">
                                <a href="user_logs_record.view.php?id=<?= $dispatch_user['id'] ?>"
                                    class="btn btn-outline-info btn-sm" style="white-space:nowrap;">
                                    <i class="fas fa-list-alt me-1"></i> View User Activity Logs
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs copied from dispatch_overview.view.php -->
                    <ul class="nav nav-tabs" id="userTabs" role="tablist">

                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="payroll-tab" data-bs-toggle="tab" data-bs-target="#payroll"
                                type="button" role="tab">Finalized Payrolls</button>
                        </li>
                    </ul>
                    <div class="tab-content" id="userTabsContent">
                        <div class="tab-pane fade show active" id="payroll" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Department</th>
                                            <th>Settlement Week</th>
                                            <th>Pay</th>
                                            <th>Reimbursement</th>
                                            <th>Total Deductions</th>
                                            <th>Total Net Pay</th>
                                            <th>Paystub</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($payroll_records)): ?>
                                            <tr>
                                                <td colspan="8" class="no-record">
                                                    <i class="fas fa-file-invoice-dollar"></i>
                                                    <h4>No Finalized Payrolls Found</h4>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($payroll_records as $row): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($row['name']) ?></td>
                                                    <td><?= htmlspecialchars($row['department']) ?></td>
                                                    <td><?= htmlspecialchars($row['settlement_week']) ?></td>
                                                    <td><?= htmlspecialchars($row['pay']) ?></td>
                                                    <td><?= htmlspecialchars($row['reimbursement']) ?></td>
                                                    <td><?= htmlspecialchars($row['total_deductions'] ?? '') ?></td>
                                                    <td><?= htmlspecialchars($row['total_net_pay'] ?? '') ?></td>
                                                    <td>
                                                        <?php if (!empty($row['paystub'])): ?>
                                                            <a href="<?= htmlspecialchars($row['paystub']) ?>" target="_blank"
                                                                class="btn btn-sm btn-primary">View</a>
                                                        <?php else: ?>
                                                            <span class="text-muted">N/A</span>
                                                        <?php endif; ?>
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
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Dispatch User Records
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
</body>

</html>