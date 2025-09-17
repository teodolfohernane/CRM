<?php
session_start();
require_once 'config/db_connect.php';

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['user_type']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: ./auth/sign-in.view.php?error=unauthorized");
    exit();
}

// Helper: Get current date/time
$currentDateTime = date('Y-m-d H:i:s');
$currentDate = date('F j, Y');
$currentTime = date('h:i A');

// --- Summary Metrics ---
$metrics = [
    'Safety Alerts' => $conn->query("SELECT COUNT(*) FROM safety_alerts")->fetchColumn(),
    'Safety Files' => $conn->query("SELECT COUNT(*) FROM safety_files")->fetchColumn(),
    'Daily Monitoring' => $conn->query("SELECT COUNT(*) FROM daily_monitoring")->fetchColumn(),
    'Training Logs' => $conn->query("SELECT COUNT(*) FROM training_logs")->fetchColumn(),
    'Claims' => $conn->query("SELECT COUNT(*) FROM claims")->fetchColumn(),
    'Inspections' => $conn->query("SELECT COUNT(*) FROM inspections")->fetchColumn(),
    'Maintenance Records' => $conn->query("SELECT COUNT(*) FROM maintenance")->fetchColumn(),
    'Maintenance Schedules' => $conn->query("SELECT COUNT(*) FROM maintenance_schedules")->fetchColumn(),
    'Probation Evaluations' => $conn->query("SELECT COUNT(*) FROM probation_evaluations")->fetchColumn(),
    'Post-Incident Checklists' => $conn->query("SELECT COUNT(*) FROM post_incident_checklists")->fetchColumn(),
    'Road Test Evaluations' => $conn->query("SELECT COUNT(*) FROM road_test_evaluations")->fetchColumn(),
    'Road Test Scheduling' => $conn->query("SELECT COUNT(*) FROM road_test_scheduling")->fetchColumn(),
    'Orientation Tracking' => $conn->query("SELECT COUNT(*) FROM orientation_tracking")->fetchColumn(),
];

// --- Data Tables ---
$safety_alerts = $conn->query("SELECT sa.*, d.first_name, d.last_name FROM safety_alerts sa LEFT JOIN drivers d ON sa.driver_id = d.id ORDER BY sa.alert_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$safety_files = $conn->query("SELECT sf.*, d.first_name, d.last_name FROM safety_files sf LEFT JOIN drivers d ON sf.driver_id = d.id ORDER BY sf.violation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$daily_monitoring = $conn->query("SELECT dm.*, d.first_name, d.last_name FROM daily_monitoring dm LEFT JOIN drivers d ON dm.driver_id = d.id ORDER BY dm.review_date DESC, dm.review_time DESC")->fetchAll(PDO::FETCH_ASSOC);
$training_logs = $conn->query("SELECT * FROM training_logs ORDER BY training_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$claims = $conn->query("SELECT c.*, da.first_name, da.last_name FROM claims c LEFT JOIN driver_applications da ON c.driver_id = da.id ORDER BY c.incident_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$inspections = $conn->query("SELECT i.*, d.first_name, d.last_name FROM inspections i LEFT JOIN drivers d ON i.driver_id = d.id ORDER BY i.inspection_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$maintenance = $conn->query("SELECT m.*, d.first_name, d.last_name FROM maintenance m LEFT JOIN drivers d ON m.driver_id = d.id ORDER BY m.maintenance_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$maintenance_schedules = $conn->query("SELECT ms.*, d.first_name, d.last_name FROM maintenance_schedules ms LEFT JOIN drivers d ON ms.driver_id = d.id ORDER BY ms.next_service_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$probation_evaluations = $conn->query("SELECT pe.*, d.first_name, d.last_name FROM probation_evaluations pe LEFT JOIN drivers d ON pe.driver_id = d.id ORDER BY pe.evaluation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$post_incident_checklists = $conn->query("SELECT pic.*, c.id as claim_id FROM post_incident_checklists pic LEFT JOIN claims c ON pic.claim_id = c.id ORDER BY pic.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$road_test_evaluations = $conn->query("SELECT * FROM road_test_evaluations ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$road_test_scheduling = $conn->query("SELECT * FROM road_test_scheduling ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$orientation_tracking = $conn->query("SELECT ot.*, d.first_name, d.last_name FROM orientation_tracking ot LEFT JOIN drivers d ON ot.driver_id = d.id ORDER BY ot.orientation_date DESC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <?php include 'includes/header_includes.php'; ?>
    <title>Safety Admin Overview</title>

    <style>
        .card-metric {
            min-width: 180px;
            margin-right: 1rem;
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 1rem;
            color: #fff;
            border: none;
        }

        .table-responsive {
            margin-top: 1rem;
        }

        .section-title {
            margin-top: 2rem;
            margin-bottom: 1rem;
        }

        .export-btns {
            float: right;
        }

        th,
        td {
            font-size: 0.95em;
        }

        .chart-section {
            margin-bottom: 2rem;
        }

        .data-section {
            margin-bottom: 2.5rem;
        }

        .data-section h4 {
            margin-bottom: 1rem;
        }

        .data-section .table-responsive {
            margin-bottom: 0;
        }

        .card-table {
            margin-bottom: 2rem;
        }

        @media (min-width: 768px) {
            .dashboard-grid {
                display: flex;
                flex-wrap: wrap;
                gap: 2rem;
            }

            .dashboard-grid>.card-table {
                flex: 1 1 48%;
                min-width: 0;
            }
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <!-- Header & Breadcrumb -->
            <div class="row mb-2 align-items-center">
                <div class="col-md-8">
                    <div class="hero mb-4">
                        <h2>Safety Admin Overview</h2>
                        <p class="mb-0">Read-only dashboard for all safety-related records and statistics across the
                            organization.</p>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <span class="me-3"><strong>Date:</strong> <?= $currentDate ?> <strong>Time:</strong>
                        <span id="liveClock"><?= $currentTime ?></span>
                    </span>
                    <div class="export-btns d-inline-block">
                        <button onclick="window.print()" class="btn btn-outline-dark btn-sm">Print</button>
                    </div>
                </div>
            </div>

            <!-- Summary Metrics -->
            <div class="row mb-4">
                <div class="d-flex flex-wrap">
                    <?php foreach ($metrics as $label => $count): ?>
                        <div class="card card-metric shadow-sm p-3 mb-2">
                            <h6><?= htmlspecialchars($label) ?></h6>
                            <h3><?= $count ?></h3>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row chart-section">
                <div class="col-md-6">
                    <h5 class="section-title">Safety Alerts by Severity</h5>
                    <canvas id="alertsSeverityChart"></canvas>
                </div>
                <div class="col-md-6">
                    <h5 class="section-title">Claims by Type</h5>
                    <canvas id="claimsTypeChart"></canvas>
                </div>
            </div>

            <!-- Responsive Grid for Tables -->
            <div class="dashboard-grid">
                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Safety Alerts</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Type</th>
                                        <th>Severity</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action Taken</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($safety_alerts as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['alert_type']) ?></td>
                                            <td><?= htmlspecialchars($row['severity']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars($row['alert_date']) ?></td>
                                            <td><?= htmlspecialchars($row['action_taken']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Safety Files</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Violation Type</th>
                                        <th>Date</th>
                                        <th>Action Taken</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($safety_files as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['violation_type']) ?></td>
                                            <td><?= htmlspecialchars($row['violation_date']) ?></td>
                                            <td><?= htmlspecialchars($row['action_taken']) ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Daily Monitoring</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Shift</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>ELD</th>
                                        <th>Dashcam</th>
                                        <th>Alerts</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daily_monitoring as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['shift']) ?></td>
                                            <td><?= htmlspecialchars($row['review_date']) ?></td>
                                            <td><?= htmlspecialchars($row['review_time']) ?></td>
                                            <td><?= $row['eld_reviewed'] ? '✔' : '✗' ?></td>
                                            <td><?= $row['dashcam_reviewed'] ? '✔' : '✗' ?></td>
                                            <td><?= $row['alerts_reviewed'] ? '✔' : '✗' ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Training Logs</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Material</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($training_logs as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['training_type']) ?></td>
                                            <td><?= htmlspecialchars($row['training_date']) ?></td>
                                            <td><?= htmlspecialchars($row['material_file']) ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Claims</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($claims as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['incident_date']) ?></td>
                                            <td><?= htmlspecialchars($row['claim_type']) ?></td>
                                            <td><?= htmlspecialchars($row['claim_amount']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Inspections</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Vehicle</th>
                                        <th>Driver</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Findings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($inspections as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['vehicle_id']) ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['inspection_type']) ?></td>
                                            <td><?= htmlspecialchars($row['inspection_date']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars($row['findings']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Maintenance Records</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Vehicle Type</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($maintenance as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['vehicle_type']) ?></td>
                                            <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td><?= htmlspecialchars($row['maintenance_date']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Maintenance Schedules</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Entity</th>
                                        <th>Vehicle</th>
                                        <th>Driver</th>
                                        <th>Type</th>
                                        <th>Frequency</th>
                                        <th>Last Service</th>
                                        <th>Next Service</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($maintenance_schedules as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['entity_type']) ?></td>
                                            <td><?= htmlspecialchars($row['vehicle_id']) ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                                            <td><?= htmlspecialchars($row['frequency_value'] . ' ' . $row['frequency_unit']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['last_service_date']) ?></td>
                                            <td><?= htmlspecialchars($row['next_service_date']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Probation Evaluations</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Score</th>
                                        <th>Recommendation</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($probation_evaluations as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['evaluation_type']) ?></td>
                                            <td><?= htmlspecialchars($row['evaluation_date']) ?></td>
                                            <td><?= htmlspecialchars($row['overall_rating']) ?></td>
                                            <td><?= htmlspecialchars($row['recommendation']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Post-Incident Checklists</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Claim</th>
                                        <th>Drug Test</th>
                                        <th>Vehicle Inspection</th>
                                        <th>Driver Interview</th>
                                        <th>Safety Training</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($post_incident_checklists as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['claim_id']) ?></td>
                                            <td><?= $row['drug_test_completed'] ? '✔' : '✗' ?></td>
                                            <td><?= $row['vehicle_inspection_completed'] ? '✔' : '✗' ?></td>
                                            <td><?= $row['driver_interview_completed'] ? '✔' : '✗' ?></td>
                                            <td><?= $row['safety_training_scheduled'] ? '✔' : '✗' ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Road Test Evaluations</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Application</th>
                                        <th>Date</th>
                                        <th>Evaluator</th>
                                        <th>Score</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($road_test_evaluations as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['application_id']) ?></td>
                                            <td><?= htmlspecialchars($row['test_date']) ?></td>
                                            <td><?= htmlspecialchars($row['evaluator_name']) ?></td>
                                            <td><?= htmlspecialchars($row['total_score']) ?></td>
                                            <td><?= htmlspecialchars($row['test_result']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Road Test Scheduling</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Application</th>
                                        <th>Date</th>
                                        <th>Evaluator</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($road_test_scheduling as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['application_id']) ?></td>
                                            <td><?= htmlspecialchars($row['test_date']) ?></td>
                                            <td><?= htmlspecialchars($row['evaluator']) ?></td>
                                            <td><?= htmlspecialchars($row['test_location']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card card-table shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Orientation Tracking</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Date</th>
                                        <th>Leader</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orientation_tracking as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['orientation_date']) ?></td>
                                            <td><?= htmlspecialchars($row['orientation_leader']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart: Safety Alerts by Severity
        const alertsSeverityData = <?php
        $severityCounts = [];
        foreach ($safety_alerts as $row) {
            $severity = $row['severity'] ?? 'Unknown';
            $severityCounts[$severity] = ($severityCounts[$severity] ?? 0) + 1;
        }
        echo json_encode([
            'labels' => array_keys($severityCounts),
            'data' => array_values($severityCounts)
        ]);
        ?>;
        new Chart(document.getElementById('alertsSeverityChart'), {
            type: 'doughnut',
            data: {
                labels: alertsSeverityData.labels,
                datasets: [{
                    data: alertsSeverityData.data,
                    backgroundColor: ['#42a5f5', '#7e57c2', '#66bb6a', '#ffa726', '#ef5350']
                }]
            }
        });

        // Chart: Claims by Type
        const claimsTypeData = <?php
        $claimTypeCounts = [];
        foreach ($claims as $row) {
            $type = $row['claim_type'] ?? 'Unknown';
            $claimTypeCounts[$type] = ($claimTypeCounts[$type] ?? 0) + 1;
        }
        echo json_encode([
            'labels' => array_keys($claimTypeCounts),
            'data' => array_values($claimTypeCounts)
        ]);
        ?>;
        new Chart(document.getElementById('claimsTypeChart'), {
            type: 'bar',
            data: {
                labels: claimsTypeData.labels,
                datasets: [{
                    label: 'Claims',
                    data: claimsTypeData.data,
                    backgroundColor: '#42a5f5'
                }]
            }
        });

        // Live clock
        function updateClock() {
            const now = new Date();
            const hours = now.getHours() % 12 || 12;
            const minutes = now.getMinutes().toString().padStart(2, '0');
            const seconds = now.getSeconds().toString().padStart(2, '0');
            const ampm = now.getHours() >= 12 ? 'PM' : 'AM';
            document.getElementById('liveClock').textContent = `${hours}:${minutes}:${seconds} ${ampm}`;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>