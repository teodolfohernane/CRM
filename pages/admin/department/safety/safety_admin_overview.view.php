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

if (!has_access('safety-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

$currentDateTime = date('Y-m-d H:i:s');
$currentDate = date('F j, Y');
$currentTime = date('h:i A');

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

$safety_alerts = $conn->query("SELECT sa.*, d.first_name, d.last_name FROM safety_alerts sa LEFT JOIN drivers d ON sa.driver_id = d.id ORDER BY sa.alert_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$claims = $conn->query("SELECT c.*, da.first_name, da.last_name FROM claims c LEFT JOIN driver_applications da ON c.driver_id = da.id ORDER BY c.incident_date DESC")->fetchAll(PDO::FETCH_ASSOC);

$severityCounts = [];
foreach ($safety_alerts as $row) {
    $severity = $row['severity'] ?? 'Unknown';
    $severityCounts[$severity] = ($severityCounts[$severity] ?? 0) + 1;
}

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

        .tab-content {
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: var(--card-shadow);
            min-height: 500px;
        }

        .tab-pane {
            padding: 0;
        }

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

        .text-truncate-custom {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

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
    <?php include '../../includes/header_includes.php'; ?>
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end mb-3">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Department</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Safety</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Safety Overview</h2>
                </div>
            </div>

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

            <div class="card">
                <ul class="nav nav-tabs" id="safetyTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="alerts-tab" data-bs-toggle="tab" data-bs-target="#alerts" type="button" role="tab">
                            <i class="fas fa-exclamation-triangle"></i>Safety Alerts
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="files-tab" data-bs-toggle="tab" data-bs-target="#files" type="button" role="tab">
                            <i class="fas fa-folder"></i>Safety Files
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="monitoring-tab" data-bs-toggle="tab" data-bs-target="#monitoring" type="button" role="tab">
                            <i class="fas fa-eye"></i>Daily Monitoring
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="training-tab" data-bs-toggle="tab" data-bs-target="#training" type="button" role="tab">
                            <i class="fas fa-graduation-cap"></i>Training Logs
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="claims-tab" data-bs-toggle="tab" data-bs-target="#claims" type="button" role="tab">
                            <i class="fas fa-file-invoice-dollar"></i>Claims
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab">
                            <i class="fas fa-wrench"></i>Maintenance
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="schedules-tab" data-bs-toggle="tab" data-bs-target="#schedules" type="button" role="tab">
                            <i class="fas fa-calendar-alt"></i>Schedules
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="evaluations-tab" data-bs-toggle="tab" data-bs-target="#evaluations" type="button" role="tab">
                            <i class="fas fa-clipboard-check"></i>Evaluations
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="checklists-tab" data-bs-toggle="tab" data-bs-target="#checklists" type="button" role="tab">
                            <i class="fas fa-tasks"></i>Checklists
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="roadtests-tab" data-bs-toggle="tab" data-bs-target="#roadtests" type="button" role="tab">
                            <i class="fas fa-road"></i>Road Tests
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="orientation-tab" data-bs-toggle="tab" data-bs-target="#orientation" type="button" role="tab">
                            <i class="fas fa-user-graduate"></i>Orientation
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="safetyTabsContent">
                    <?php include __DIR__ . '/../../components/tabs/safety/safety_alerts_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/safety_files_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/daily_monitoring_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/training_logs_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/claims_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/maintenance_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/maintenance_schedules_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/probation_evaluations_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/post_incident_checklists_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/road_test_tab.php'; ?>
                    <?php include __DIR__ . '/../../components/tabs/safety/orientation_tracking_tab.php'; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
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