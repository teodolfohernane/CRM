<?php
session_start();
require_once 'config/db_connect.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header('Location: safety_users.view.php');
    exit();
}   

$user_id = $_GET['user_id'];

// Get user details
$user = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'safety'");
$user->execute([$user_id]);
$user_data = $user->fetch(PDO::FETCH_ASSOC);

if (!$user_data) {
    header('Location: safety_users.view.php');
    exit();
}

// Get inspections performed by this safety user
$inspections = $conn->prepare("SELECT * FROM inspections WHERE inspector_id = ? ORDER BY inspection_date DESC LIMIT 10");
$inspections->execute([$user_id]);
$inspection_records = $inspections->fetchAll(PDO::FETCH_ASSOC);

// Safety alerts and daily monitoring cannot be fetched per safety user with current schema
$alerts = [];
$monitoring = [];

$photo_dir = '../../uploads/profile_photo/';
$default_photo = '../../media/asset-corp.png';
$profile_photo = $default_photo;

if (!empty($user_data['profile_photo']) && file_exists($photo_dir . $user_data['profile_photo'])) {
    $profile_photo = $photo_dir . $user_data['profile_photo'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Safety User Details - <?= htmlspecialchars($user_data['name']) ?></title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .hero {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 1rem;
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        }

        .user-profile {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .user-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #64748b;
            font-weight: 500;
            padding: 0.75rem 1rem;
            margin-right: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            color: white;
        }

        .table-responsive {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Back Button -->
            <div class="row mb-3">
                <div class="col-12">
                    <a href="safety_users.view.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to User Selection
                    </a>
                </div>
            </div>

            <!-- User Profile -->
            <div class="user-profile">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <div class="user-avatar-large mx-auto" style="background: none; padding: 0;">
                            <img src="<?= htmlspecialchars($profile_photo) ?>" alt="Profile Photo"
                                style="width:100px;height:100px;border-radius:50%;object-fit:cover;">
                        </div>
                        <h3><?= htmlspecialchars($user_data['name']) ?></h3>
                        <p class="text-muted">Safety Officer</p>
                        <span class="badge bg-<?= $user_data['status'] === 'active' ? 'success' : 'danger' ?>">
                            <?= ucfirst($user_data['status']) ?>
                        </span>
                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Contact Information</h5>
                                <p><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($user_data['email']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <h5>Account Details</h5>
                                <p><i class="fas fa-calendar me-2"></i>Joined:
                                    <?= date('M j, Y', strtotime($user_data['created_at'])) ?>
                                </p>
                                <p><i class="fas fa-clock me-2"></i>Last Login:
                                    <?= $user_data['last_login'] ? date('M j, Y g:i A', strtotime($user_data['last_login'])) : 'Never' ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabbed Records -->
            <div class="card">
                <ul class="nav nav-tabs" id="recordTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="alerts-tab" data-bs-toggle="tab" data-bs-target="#alerts"
                            type="button" role="tab">
                            <i class="fas fa-exclamation-triangle me-2"></i>Safety Alerts (<?= count($alerts) ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="monitoring-tab" data-bs-toggle="tab" data-bs-target="#monitoring"
                            type="button" role="tab">
                            <i class="fas fa-eye me-2"></i>Daily Monitoring (<?= count($monitoring) ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="inspections-tab" data-bs-toggle="tab" data-bs-target="#inspections"
                            type="button" role="tab">
                            <i class="fas fa-search me-2"></i>Inspections (<?= count($inspection_records) ?>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="recordTabsContent">
                    <!-- Safety Alerts Tab -->
                    <div class="tab-pane fade show active" id="alerts" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Action Taken</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($alerts)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                No safety alerts found for this user.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($alerts as $alert): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($alert['alert_date']) ?></td>
                                                <td><?= htmlspecialchars($alert['alert_type']) ?></td>
                                                <td>
                                                    <span
                                                        class="badge bg-<?= $alert['severity'] === 'high' ? 'danger' : ($alert['severity'] === 'medium' ? 'warning' : 'success') ?>">
                                                        <?= ucfirst($alert['severity']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($alert['status']) ?></td>
                                                <td><?= htmlspecialchars($alert['action_taken']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Daily Monitoring Tab -->
                    <div class="tab-pane fade" id="monitoring" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Shift</th>
                                        <th>ELD Reviewed</th>
                                        <th>Dashcam Reviewed</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($monitoring)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No monitoring records found for this user.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($monitoring as $record): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($record['review_date']) ?></td>
                                                <td><?= htmlspecialchars($record['review_time']) ?></td>
                                                <td><?= htmlspecialchars($record['shift']) ?></td>
                                                <td>
                                                    <span class="text-<?= $record['eld_reviewed'] ? 'success' : 'danger' ?>">
                                                        <?= $record['eld_reviewed'] ? '✓' : '✗' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span
                                                        class="text-<?= $record['dashcam_reviewed'] ? 'success' : 'danger' ?>">
                                                        <?= $record['dashcam_reviewed'] ? '✓' : '✗' ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($record['notes']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Inspections Tab -->
                    <div class="tab-pane fade" id="inspections" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Vehicle</th>
                                        <th>Status</th>
                                        <th>Findings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($inspection_records)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                No inspection records found for this user.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($inspection_records as $inspection): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($inspection['inspection_date']) ?></td>
                                                <td><?= htmlspecialchars($inspection['inspection_type']) ?></td>
                                                <td><?= htmlspecialchars($inspection['vehicle_id']) ?></td>
                                                <td>
                                                    <span
                                                        class="badge bg-<?= $inspection['status'] === 'passed' ? 'success' : 'danger' ?>">
                                                        <?= ucfirst($inspection['status']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($inspection['findings']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
                                Safety User Details - Availability
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
</body>

</html>