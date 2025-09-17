<?php
ini_set('display_errors', 1);
session_start();
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'helper/user_module_access.php';
require_once 'includes/functions.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('safety-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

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
// $inspections = $conn->query("SELECT i.*, d.first_name, d.last_name FROM inspections i LEFT JOIN drivers d ON i.driver_id = d.id ORDER BY i.inspection_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$maintenance = $conn->query("SELECT m.*, d.first_name, d.last_name FROM maintenance m LEFT JOIN drivers d ON m.driver_id = d.id ORDER BY m.maintenance_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$maintenance_schedules = $conn->query("SELECT ms.*, d.first_name, d.last_name FROM maintenance_schedules ms LEFT JOIN drivers d ON ms.driver_id = d.id ORDER BY ms.next_service_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$probation_evaluations = $conn->query("SELECT pe.*, d.first_name, d.last_name FROM probation_evaluations pe LEFT JOIN drivers d ON pe.driver_id = d.id ORDER BY pe.evaluation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$post_incident_checklists = $conn->query("SELECT pic.*, c.id as claim_id FROM post_incident_checklists pic LEFT JOIN claims c ON pic.claim_id = c.id ORDER BY pic.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$road_test_evaluations = $conn->query("SELECT * FROM road_test_evaluations ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$road_test_scheduling = $conn->query("SELECT * FROM road_test_scheduling ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$orientation_tracking = $conn->query("SELECT ot.*, d.first_name, d.last_name FROM orientation_tracking ot LEFT JOIN drivers d ON ot.driver_id = d.id ORDER BY ot.orientation_date DESC")->fetchAll(PDO::FETCH_ASSOC);


// Safety Alerts per month (last 12 months)
$alerts_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM safety_alerts WHERE DATE_FORMAT(alert_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $alerts_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Claims per month (last 12 months)
$claims_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM claims WHERE DATE_FORMAT(incident_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $claims_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Safety Alerts by Severity
$severityCounts = [];
foreach ($safety_alerts as $row) {
    $severity = $row['severity'] ?? 'Unknown';
    $severityCounts[$severity] = ($severityCounts[$severity] ?? 0) + 1;
}

// Claims by Type
$claimTypeCounts = [];
foreach ($claims as $row) {
    $type = $row['claim_type'] ?? 'Unknown';
    $claimTypeCounts[$type] = ($claimTypeCounts[$type] ?? 0) + 1;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    </script>
    <title>Safety Admin Overview</title>
    <style>
        #sidenav-collapse-main .nav .nav-item .nav-link:before,
        #sidenav-collapse-main .nav .nav-link:before,
        .nav .nav-item .nav-link:before,
        .nav .nav-link:before {
            display: none !important;
            content: none !important;
            background: none !important;
            width: 0 !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            position: static !important;
        }

        .hero {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 1rem;
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .hero::before {
            content: "";
            position: absolute;
            top: -40px;
            right: -40px;
            width: 160px;
            height: 160px;
            background: #e0e7ef;
            border-radius: 50%;
            z-index: 0;
        }

        .chart-card canvas {
            min-height: 240px;
            max-height: 320px;
        }

        .hero h2 {
            text-transform: capitalize;
            font-weight: 700;
            z-index: 1;
            position: relative;
            color: white;
        }

        .hero p {
            color: #fff;
            z-index: 1;
            position: relative;
        }

        /* Header Controls */
        .header-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .datetime-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            color: white;
            backdrop-filter: blur(10px);
        }

        .export-btns .btn {
            border-radius: 8px;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .export-btns .btn:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            color: white;
            transform: translateY(-1px);
        }

        /* Metrics Cards */
        .metrics-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .card-metric {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 12px;
            color: white;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: none;
        }

        .card-metric:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-shadow-hover);
        }

        .card-metric h6 {
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-metric h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
        }

        /* Chart Section */
        .chart-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }

        .chart-card h5 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }

        .nav-tabs {
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 0;
            background: white;
            border-radius: 12px 12px 0 0;
            padding: 0.5rem 1rem 0 1rem;
            box-shadow: var(--card-shadow);
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--secondary-color);
            font-weight: 500;
            padding: 0.75rem 1rem;
            margin-right: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-tabs .nav-link:hover {
            background-color: #f1f5f9;
            color: var(--primary-color);
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
            color: white;
            border: none;
        }

        .nav-tabs .nav-link i {
            margin-right: 0.5rem;
        }

        /* Tab Content */
        .tab-content {
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: var(--card-shadow);
            min-height: 500px;
        }

        .tab-pane {
            padding: 0;
        }

        /* Table Styles */
        .table-responsive {
            border-radius: 0 0 12px 12px;
            max-height: 600px;
            overflow-y: auto;
            position: relative;
        }

        .table {
            margin: 0;
            font-size: 0.875rem;
        }

        .table thead th {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            color: var(--secondary-color);
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table tbody tr {
            transition: background-color 0.15s ease;
        }

        .table tbody tr:hover {
            background-color: #f1f5f9;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-active {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-completed {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .status-failed {
            background-color: #fee2e2;
            color: #991b1b;
        }

        /* Checkmark Styles */
        .check-mark {
            color: var(--success-color);
            font-weight: bold;
            font-size: 1.2rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .x-mark {
            color: var(--danger-color);
            font-weight: bold;
            font-size: 1.2rem;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        /* Badge Severity */
        .badge-severity-high {
            background-color: var(--danger-color);
            color: white;
        }

        .badge-severity-medium {
            background-color: var(--warning-color);
            color: white;
        }

        .badge-severity-low {
            background-color: var(--success-color);
            color: white;
        }

        /* Text Truncation */
        .text-truncate-custom {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Scrollbar Styling */
        .table-responsive::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero {
                padding: 1.5rem;
            }

            .hero h2 {
                font-size: 2rem;
            }

            .metrics-container {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .chart-section {
                grid-template-columns: 1fr;
            }

            .header-controls {
                flex-direction: column;
                align-items: stretch;
                gap: 0.5rem;
            }

            .nav-tabs {
                padding: 0.25rem;
                overflow-x: auto;
                flex-wrap: nowrap;
            }

            .nav-tabs .nav-link {
                white-space: nowrap;
                margin-right: 0.25rem;
                padding: 0.5rem 0.75rem;
                font-size: 0.8rem;
            }

            .table-responsive {
                font-size: 0.8rem;
                max-height: 400px;
            }

            .card-metric {
                padding: 1rem;
            }

            .card-metric h3 {
                font-size: 2rem;
            }
        }

        /* Print Styles */
        @media print {

            .export-btns,
            .chart-section,
            .nav-tabs {
                display: none;
            }

            .tab-content {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .table-responsive {
                max-height: none;
                overflow: visible;
            }

            .hero {
                background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%) !important;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Hero Section -->
            <div class="hero">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2>Safety Overview</h2>
                        <p>Comprehensive dashboard for all safety-related records and statistics across the
                            organization.</p>
                    </div>

                </div>
            </div>


            <!-- Summary Metrics -->
            <div class="row mb-5">
                <?php
                $metric_icons = [
                    'Safety Alerts' => ['fa-exclamation-triangle', 'bg-gradient-danger'],
                    'Safety Files' => ['fa-folder', 'bg-gradient-info'],
                    'Daily Monitoring' => ['fa-eye', 'bg-gradient-success'],
                    'Training Logs' => ['fa-graduation-cap', 'bg-gradient-warning'],
                    'Claims' => ['fa-file-invoice-dollar', 'bg-gradient-primary'],
                    'Inspections' => ['fa-search', 'bg-gradient-secondary'],
                    'Maintenance Records' => ['fa-wrench', 'bg-gradient-dark'],
                    'Maintenance Schedules' => ['fa-calendar-alt', 'bg-gradient-info'],
                    'Probation Evaluations' => ['fa-clipboard-check', 'bg-gradient-success'],
                    'Post-Incident Checklists' => ['fa-tasks', 'bg-gradient-warning'],
                    'Road Test Evaluations' => ['fa-road', 'bg-gradient-danger'],
                    'Road Test Scheduling' => ['fa-calendar', 'bg-gradient-primary'],
                    'Orientation Tracking' => ['fa-user-graduate', 'bg-gradient-secondary'],
                ];
                foreach ($metrics as $label => $count):
                    $icon = $metric_icons[$label][0] ?? 'fa-chart-bar';
                    $color = $metric_icons[$label][1] ?? 'bg-gradient-info';
                    ?>
                    <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                        <div class="card">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-8">
                                        <div class="numbers">
                                            <p class="text-sm mb-0 text-capitalize font-weight-bold">
                                                <?= htmlspecialchars($label) ?>
                                            </p>
                                            <h5 class="font-weight-bolder mb-0"><?= number_format($count) ?></h5>
                                        </div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="icon icon-shape <?= $color ?> shadow text-center border-radius-md">
                                            <i class="fa-solid <?= $icon ?> text-lg opacity-10"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>




            <!-- Tabbed Data Tables -->
            <div class="card">
                <!-- Tab Navigation -->
                <ul class="nav nav-tabs" id="safetyTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="alerts-tab" data-bs-toggle="tab" data-bs-target="#alerts"
                            type="button" role="tab">
                            <i class="fas fa-exclamation-triangle"></i>Safety Alerts
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="files-tab" data-bs-toggle="tab" data-bs-target="#files"
                            type="button" role="tab">
                            <i class="fas fa-folder"></i>Safety Files
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="monitoring-tab" data-bs-toggle="tab" data-bs-target="#monitoring"
                            type="button" role="tab">
                            <i class="fas fa-eye"></i>Daily Monitoring
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="training-tab" data-bs-toggle="tab" data-bs-target="#training"
                            type="button" role="tab">
                            <i class="fas fa-graduation-cap"></i>Training Logs
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="claims-tab" data-bs-toggle="tab" data-bs-target="#claims"
                            type="button" role="tab">
                            <i class="fas fa-file-invoice-dollar"></i>Claims
                        </button>
                    </li>
                    <!--<li class="nav-item" role="presentation">-->
                    <!--    <button class="nav-link" id="inspections-tab" data-bs-toggle="tab" data-bs-target="#inspections"-->
                    <!--        type="button" role="tab">-->
                    <!--        <i class="fas fa-search"></i>Inspections-->
                    <!--    </button>-->
                    <!--</li>-->
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance"
                            type="button" role="tab">
                            <i class="fas fa-wrench"></i>Maintenance
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="schedules-tab" data-bs-toggle="tab" data-bs-target="#schedules"
                            type="button" role="tab">
                            <i class="fas fa-calendar-alt"></i>Schedules
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="evaluations-tab" data-bs-toggle="tab" data-bs-target="#evaluations"
                            type="button" role="tab">
                            <i class="fas fa-clipboard-check"></i>Evaluations
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="checklists-tab" data-bs-toggle="tab" data-bs-target="#checklists"
                            type="button" role="tab">
                            <i class="fas fa-tasks"></i>Checklists
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="roadtests-tab" data-bs-toggle="tab" data-bs-target="#roadtests"
                            type="button" role="tab">
                            <i class="fas fa-road"></i>Road Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="orientation-tab" data-bs-toggle="tab" data-bs-target="#orientation"
                            type="button" role="tab">
                            <i class="fas fa-user-graduate"></i>Orientation
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="safetyTabsContent">
                    <!-- Safety Alerts Tab -->
                    <div class="tab-pane fade show active" id="alerts" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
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
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['alert_type']) ?></td>
                                            <td>
                                                <span
                                                    class="status-badge badge-severity-<?= strtolower($row['severity']) ?>">
                                                    <?= htmlspecialchars($row['severity']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status'])) ?>">
                                                    <?= htmlspecialchars($row['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($row['alert_date']) ?></td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['action_taken']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Safety Files Tab -->
                    <div class="tab-pane fade" id="files" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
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
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['violation_type']) ?></td>
                                            <td><?= htmlspecialchars($row['violation_date']) ?></td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['action_taken']) ?>
                                            </td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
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
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['shift']) ?></td>
                                            <td><?= htmlspecialchars($row['review_date']) ?></td>
                                            <td><?= htmlspecialchars($row['review_time']) ?></td>
                                            <td><span
                                                    class="<?= $row['eld_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['eld_reviewed'] ? '✓' : '✗' ?></span>
                                            </td>
                                            <td><span
                                                    class="<?= $row['dashcam_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['dashcam_reviewed'] ? '✓' : '✗' ?></span>
                                            </td>
                                            <td><span
                                                    class="<?= $row['alerts_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['alerts_reviewed'] ? '✓' : '✗' ?></span>
                                            </td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Training Logs Tab -->
                    <div class="tab-pane fade" id="training" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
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
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['material_file']) ?>
                                            </td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Claims Tab -->
                    <div class="tab-pane fade" id="claims" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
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
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['incident_date']) ?></td>
                                            <td><?= htmlspecialchars($row['claim_type']) ?></td>
                                            <td><?= htmlspecialchars($row['claim_amount']) ?></td>
                                            <td>
                                                <span
                                                    class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status'])) ?>">
                                                    <?= htmlspecialchars($row['status']) ?>
                                                </span>
                                            </td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Inspections Tab -->
                    <!--<div class="tab-pane fade" id="inspections" role="tabpanel">-->
                    <!--    <div class="table-responsive">-->
                    <!--        <table class="table table-hover">-->
                    <!--            <thead>-->
                    <!--                <tr>-->
                    <!--                    <th>ID</th>-->
                    <!--                    <th>Vehicle</th>-->
                    <!--                    <th>Driver</th>-->
                    <!--                    <th>Type</th>-->
                    <!--                    <th>Date</th>-->
                    <!--                    <th>Status</th>-->
                    <!--                    <th>Findings</th>-->
                    <!--                </tr>-->
                    <!--            </thead>-->
                    <!--            <tbody>-->
                    <!--                <?php foreach ($inspections as $row): ?>-->
                    <!--                    <tr>-->
                    <!--                        <td><?= $row['id'] ?></td>-->
                    <!--                        <td><?= htmlspecialchars($row['vehicle_id']) ?></td>-->
                    <!--                        <td class="text-truncate-custom">-->
                    <!--                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>-->
                    <!--                        </td>-->
                    <!--                        <td><?= htmlspecialchars($row['inspection_type']) ?></td>-->
                    <!--                        <td><?= htmlspecialchars($row['inspection_date']) ?></td>-->
                    <!--                        <td>-->
                    <!--                            <span-->
                    <!--                                class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status'])) ?>">-->
                    <!--                                <?= htmlspecialchars($row['status']) ?>-->
                    <!--                            </span>-->
                    <!--                        </td>-->
                    <!--                        <td class="text-truncate-custom"><?= htmlspecialchars($row['findings']) ?></td>-->
                    <!--                    </tr>-->
                    <!--                <?php endforeach; ?>-->
                    <!--            </tbody>-->
                    <!--        </table>-->
                    <!--    </div>-->
                    <!--</div>-->

                    <!-- Maintenance Tab -->
                    <div class="tab-pane fade" id="maintenance" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Vehicle</th>
                                        <th>Driver</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Cost</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($maintenance as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['vehicle_type']) ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['maintenance_date']) ?></td>
                                            <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['description']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['cost']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Maintenance Schedules Tab -->
                    <div class="tab-pane fade" id="schedules" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Vehicle</th>
                                        <th>Driver</th>
                                        <th>Type</th>
                                        <th>Next Service Date</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($maintenance_schedules as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['vehicle_id']) ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                                            <td><?= htmlspecialchars($row['next_service_date']) ?></td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Probation Evaluations Tab -->
                    <div class="tab-pane fade" id="evaluations" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Date</th>
                                        <th>Evaluator</th>
                                        <th>Score</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($probation_evaluations as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['evaluation_date']) ?></td>
                                            <td><?= htmlspecialchars($row['evaluator']) ?></td>
                                            <td><?= htmlspecialchars($row['overall_rating']) ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['evaluation_comments']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Post-Incident Checklists Tab -->
                    <div class="tab-pane fade" id="checklists" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Claim ID</th>
                                        <th>Created At</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($post_incident_checklists as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['claim_id']) ?></td>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td>
                                                <?php
                                                $status = strtolower($row['status']);
                                                $statusLabel = [
                                                    'pending' => 'Pending',
                                                    'in_progress' => 'In Progress',
                                                    'completed' => 'Completed'
                                                ][$status] ?? ucfirst($status);

                                                $statusClass = match ($status) {
                                                    'pending' => 'status-pending',
                                                    'in_progress' => 'status-active',
                                                    'completed' => 'status-completed',
                                                    default => 'status-badge'
                                                };
                                                ?>
                                                <span class="status-badge <?= $statusClass ?>">
                                                    <?= htmlspecialchars($statusLabel) ?>
                                                </span>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Road Test Evaluations Tab -->
                    <div class="tab-pane fade" id="roadtests" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Test Date</th>
                                        <th>Score</th>
                                        <th>Result</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($road_test_evaluations as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['test_date']) ?></td>
                                            <td><?= htmlspecialchars($row['total_score']) ?></td>
                                            <td><?= htmlspecialchars($row['test_result']) ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['evaluation_notes']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Orientation Tracking Tab -->
                    <div class="tab-pane fade" id="orientation" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Driver</th>
                                        <th>Orientation Date</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orientation_tracking as $row): ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td class="text-truncate-custom">
                                                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($row['orientation_date']) ?></td>
                                            <td>
                                                <?php
                                                $status = strtolower(str_replace(' ', '_', trim($row['status'])));
                                                $statusLabel = [
                                                    'pending' => 'Pending',
                                                    'in_progress' => 'In Progress',
                                                    'completed' => 'Completed'
                                                ][$status] ?? ucfirst($row['status']);

                                                $statusClass = match ($status) {
                                                    'pending' => 'status-pending',
                                                    'in_progress' => 'status-active',
                                                    'completed' => 'status-completed',
                                                    default => 'status-badge'
                                                };
                                                ?>
                                                <span class="status-badge <?= $statusClass ?>">
                                                    <?= htmlspecialchars($statusLabel) ?>
                                                </span>
                                            </td>
                                            <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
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

    <script>
        // Live clock update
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
                    backgroundColor: ['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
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
                    backgroundColor: '#2563eb',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }


        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Alerts Per Month
            const alertsMonths = <?= json_encode(array_column($alerts_per_month, 'month')) ?>;
            const alertsCounts = <?= json_encode(array_column($alerts_per_month, 'count')) ?>;
            new Chart(document.getElementById('alertsPerMonthChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: alertsMonths,
                    datasets: [{
                        label: 'Alerts',
                        data: alertsCounts,
                        backgroundColor: 'rgba(239,68,68,0.7)'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });

            // Claims Per Month
            const claimsMonths = <?= json_encode(array_column($claims_per_month, 'month')) ?>;
            const claimsCounts = <?= json_encode(array_column($claims_per_month, 'count')) ?>;
            new Chart(document.getElementById('claimsPerMonthChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: claimsMonths,
                    datasets: [{
                        label: 'Claims',
                        data: claimsCounts,
                        backgroundColor: 'rgba(37,99,235,0.7)'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });

            // Alerts by Severity
            const alertsSeverityData = <?= json_encode([
                'labels' => array_keys($severityCounts),
                'data' => array_values($severityCounts)
            ]) ?>;
            new Chart(document.getElementById('alertsSeverityChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: alertsSeverityData.labels,
                    datasets: [{
                        data: alertsSeverityData.data,
                        backgroundColor: ['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true } }
                    }
                }
            });

            // Claims by Type
            const claimsTypeData = <?= json_encode([
                'labels' => array_keys($claimTypeCounts),
                'data' => array_values($claimTypeCounts)
            ]) ?>;
            new Chart(document.getElementById('claimsTypeChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: claimsTypeData.labels,
                    datasets: [{
                        label: 'Claims',
                        data: claimsTypeData.data,
                        backgroundColor: '#2563eb',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#e2e8f0' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    </script>
    </body>

</html>