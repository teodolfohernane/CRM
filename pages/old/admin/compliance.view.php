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

if (!has_access('compliance')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

// --- Compliance stats ---
$total_alerts = $conn->query("SELECT COUNT(*) FROM safety_alerts")->fetchColumn();
$total_trainings = $conn->query("SELECT COUNT(*) FROM training_logs")->fetchColumn();
$total_violations = $conn->query("SELECT COUNT(*) FROM safety_files")->fetchColumn();

// --- Recent records ---
$alerts = $conn->query("
    SELECT sa.*, u.name as driver_name
    FROM safety_alerts sa
    LEFT JOIN tbluser u ON sa.driver_id = u.id
    ORDER BY sa.alert_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
$trainings = $conn->query("
    SELECT *
    FROM training_logs
    ORDER BY training_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$violations = $conn->query("
    SELECT sf.*, u.name as driver_name
    FROM safety_files sf
    LEFT JOIN tbluser u ON sf.driver_id = u.id
    ORDER BY sf.violation_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);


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

// Trainings per month (last 12 months)
$trainings_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM training_logs WHERE DATE_FORMAT(training_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $trainings_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Violations per month (last 12 months)
$violations_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM safety_files WHERE DATE_FORMAT(violation_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $violations_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Status breakdown for alerts
$alert_statuses = [
    'Pending' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE status = 'Pending'")->fetchColumn(),
    'In Progress' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE status = 'In Progress'")->fetchColumn(),
    'Resolved' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE status NOT IN ('Resolved')")->fetchColumn()
];

// Severity breakdown for alerts
$alert_severity = [
    'Minor' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE severity = 'Minor'")->fetchColumn(),
    'Repeat' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE severity = 'Repeat'")->fetchColumn(),
    'Critical' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE severity = 'Critical'")->fetchColumn(),
    'Other' => $conn->query("SELECT COUNT(*) FROM safety_alerts WHERE severity NOT IN ('Minor','Repeat','Critical')")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Compliance Overview</title>
    <?php include 'includes/header_includes.php'; ?>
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
            background: linear-gradient(135deg, #4dd0e1 0%, #1976d2 85%);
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
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="hero">
                        <h2 class="mb-2">Compliance Overview</h2>
                        <p class="mb-0 opacity-8">
                            Monitor and track all compliance-related activities in real-time across your organization.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row mb-5">
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Safety Alerts</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_alerts ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-exclamation-triangle text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Trainings</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_trainings ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-chalkboard-teacher text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Violations</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_violations ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fa-solid fa-file-alt text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-5">
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Alerts, Trainings, Violations Per Month</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="complianceTrendsChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Alert Status Breakdown</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="alertStatusPie" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Alert Severity Breakdown</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="alertSeverityPie" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs" id="complianceTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="alerts-tab" data-bs-toggle="tab" data-bs-target="#alerts"
                        type="button" role="tab">Safety Alerts</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="trainings-tab" data-bs-toggle="tab" data-bs-target="#trainings"
                        type="button" role="tab">Trainings</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="violations-tab" data-bs-toggle="tab" data-bs-target="#violations"
                        type="button" role="tab">Violations</button>
                </li>
            </ul>
            <div class="tab-content" id="complianceTabsContent">
                <!-- Safety Alerts Tab -->
                <div class="tab-pane fade show active" id="alerts" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Driver</th>
                                    <th>Alert Type</th>
                                    <th>Severity</th>
                                    <th>Description</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($alerts)): ?>
                                    <?php foreach ($alerts as $a): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($a['driver_name'] ?? 'Unknown') ?></td>
                                            <td><?= htmlspecialchars($a['alert_type']) ?></td>
                                            <td><?= htmlspecialchars($a['severity']) ?></td>
                                            <td><?= htmlspecialchars($a['description']) ?></td>
                                            <td><?= date('M j, Y', strtotime($a['alert_date'])) ?></td>
                                            <td><?= htmlspecialchars($a['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No safety alerts found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Trainings Tab -->
                <div class="tab-pane fade" id="trainings" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Training Type</th>
                                    <th>Date</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($trainings)): ?>
                                    <?php foreach ($trainings as $t): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($t['training_type']) ?></td>
                                            <td><?= date('M j, Y', strtotime($t['training_date'])) ?></td>
                                            <td><?= htmlspecialchars($t['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">No trainings found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Violations Tab -->
                <div class="tab-pane fade" id="violations" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Driver</th>
                                    <th>Violation Type</th>
                                    <th>Date</th>
                                    <th>Action Taken</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($violations)): ?>
                                    <?php foreach ($violations as $v): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($v['driver_name'] ?? 'Unknown') ?></td>
                                            <td><?= htmlspecialchars($v['violation_type']) ?></td>
                                            <td><?= date('M j, Y', strtotime($v['violation_date'])) ?></td>
                                            <td><?= htmlspecialchars($v['action_taken']) ?></td>
                                            <td><?= htmlspecialchars($v['notes']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No violations found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                                Compliance Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Trends Chart
            const months = <?= json_encode(array_column($alerts_per_month, 'month')) ?>;
            const alertsData = <?= json_encode(array_column($alerts_per_month, 'count')) ?>;
            const trainingsData = <?= json_encode(array_column($trainings_per_month, 'count')) ?>;
            const violationsData = <?= json_encode(array_column($violations_per_month, 'count')) ?>;

            new Chart(document.getElementById('complianceTrendsChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: months,
                    datasets: [
                        {
                            label: 'Alerts',
                            data: alertsData,
                            borderColor: 'rgba(244,67,54,0.9)',
                            backgroundColor: 'rgba(244,67,54,0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Trainings',
                            data: trainingsData,
                            borderColor: 'rgba(255,193,7,0.9)',
                            backgroundColor: 'rgba(255,193,7,0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Violations',
                            data: violationsData,
                            borderColor: 'rgba(33,150,243,0.9)',
                            backgroundColor: 'rgba(33,150,243,0.1)',
                            fill: true,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'top' } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });

            // Alert Status Pie
            new Chart(document.getElementById('alertStatusPie').getContext('2d'), {
                type: 'pie',
                data: {
                    labels: <?= json_encode(array_keys($alert_statuses)) ?>,
                    datasets: [{
                        data: <?= json_encode(array_values($alert_statuses)) ?>,
                        backgroundColor: [
                            'rgba(255,193,7,0.7)',    // Pending (yellow)
                            'rgba(33,150,243,0.7)',   // In Progress (blue)
                            'rgba(76,175,80,0.7)',    // Resolved (green)
                            'rgba(158,158,158,0.7)'   // Other (gray)
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });

            // Alert Severity Pie
            new Chart(document.getElementById('alertSeverityPie').getContext('2d'), {
                type: 'pie',
                data: {
                    labels: <?= json_encode(array_keys($alert_severity)) ?>,
                    datasets: [{
                        data: <?= json_encode(array_values($alert_severity)) ?>,
                        backgroundColor: [
                            'rgba(76,175,80,0.7)',      // Minor (green)
                            'rgba(255,193,7,0.7)',      // Repeat (yellow)
                            'rgba(244,67,54,0.7)',      // Critical (red)
                            'rgba(158,158,158,0.7)'     // Other (gray)
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        });
    </script>
</body>

</html>