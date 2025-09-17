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

if (!has_access('brokerage')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

// --- Brokerage stats ---
$total_brokers = $conn->query("SELECT COUNT(*) FROM tblbrokers")->fetchColumn();
$total_approved = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE approval_status = 'Approved'")->fetchColumn();
$total_blacklisted = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE is_blacklisted = 1")->fetchColumn();
$total_pending = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE approval_status = 'Not Approved'")->fetchColumn();

// --- Recent brokers ---
$brokers = $conn->query("
    SELECT *
    FROM tblbrokers
    ORDER BY updated_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// --- Recent broker audits ---
$audits = $conn->query("
    SELECT a.*, b.broker_name
    FROM tblbroker_audit a
    LEFT JOIN tblbrokers b ON a.broker_id = b.id
    ORDER BY a.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);


$brokers_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tblbrokers WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $brokers_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Status breakdown
$status_counts = [
    'Approved' => $total_approved,
    'Pending' => $total_pending,
    'Blacklisted' => $total_blacklisted,
    'Other' => $total_brokers - $total_approved - $total_pending - $total_blacklisted
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Brokerage Overview</title>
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
                        <h2 class="mb-2">Brokerage Overview</h2>
                        <p class="mb-0 opacity-8">
                            Monitor and manage all broker-related activities and statuses in your organization.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row mb-5">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Brokers</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_brokers ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fa-solid fa-users text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Approved</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_approved ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-check-circle text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Blacklisted</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_blacklisted ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-ban text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Pending Approval</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_pending ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-hourglass-half text-lg opacity-10"></i>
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
                            <h6>Brokers Added Per Month</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="brokersPerMonthChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Broker Status Breakdown</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="brokerStatusPie" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs" id="brokerageTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="brokers-tab" data-bs-toggle="tab" data-bs-target="#brokers"
                        type="button" role="tab">Brokers</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="audits-tab" data-bs-toggle="tab" data-bs-target="#audits" type="button"
                        role="tab">Broker Audits</button>
                </li>
            </ul>
            <div class="tab-content" id="brokerageTabsContent">
                <!-- Brokers Tab -->
                <div class="tab-pane fade show active" id="brokers" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Broker Name</th>
                                    <th>Contact Person</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>MC/DOT</th>
                                    <th>Status</th>
                                    <th>Tracking</th>
                                    <th>Point of Action</th>
                                    <th>Assigned Dispatcher</th>
                                    <th>Blacklisted</th>
                                    <th>Updated At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($brokers)): ?>
                                    <?php foreach ($brokers as $b): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($b['broker_name']) ?></td>
                                            <td><?= htmlspecialchars($b['contact_person']) ?></td>
                                            <td><?= htmlspecialchars($b['phone']) ?></td>
                                            <td><?= htmlspecialchars($b['email']) ?></td>
                                            <td><?= htmlspecialchars($b['mc_dot']) ?></td>
                                            <td><?= htmlspecialchars($b['approval_status']) ?></td>
                                            <td><?= htmlspecialchars($b['tracking_status']) ?></td>
                                            <td><?= htmlspecialchars($b['point_of_action']) ?></td>
                                            <td><?= htmlspecialchars($b['assigned_dispatcher']) ?></td>
                                            <td>
                                                <?php if ($b['is_blacklisted']): ?>
                                                    <span class="badge bg-danger">Yes</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M j, Y H:i', strtotime($b['updated_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted">No brokers found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Broker Audits Tab -->
                <div class="tab-pane fade" id="audits" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Broker Name</th>
                                    <th>Action</th>
                                    <th>Old Status</th>
                                    <th>New Status</th>
                                    <th>Old Tracking</th>
                                    <th>New Tracking</th>
                                    <th>Old Point</th>
                                    <th>New Point</th>
                                    <th>Old Notes</th>
                                    <th>New Notes</th>
                                    <th>By</th>
                                    <th>At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($audits)): ?>
                                    <?php foreach ($audits as $a): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($a['broker_name']) ?></td>
                                            <td><?= htmlspecialchars($a['action']) ?></td>
                                            <td><?= htmlspecialchars($a['old_status']) ?></td>
                                            <td><?= htmlspecialchars($a['new_status']) ?></td>
                                            <td><?= htmlspecialchars($a['old_tracking']) ?></td>
                                            <td><?= htmlspecialchars($a['new_tracking']) ?></td>
                                            <td><?= htmlspecialchars($a['old_point']) ?></td>
                                            <td><?= htmlspecialchars($a['new_point']) ?></td>
                                            <td><?= htmlspecialchars($a['old_notes']) ?></td>
                                            <td><?= htmlspecialchars($a['new_notes']) ?></td>
                                            <td><?= htmlspecialchars($a['created_by_type']) ?>
                                                #<?= htmlspecialchars($a['created_by']) ?></td>
                                            <td><?= date('M j, Y H:i', strtotime($a['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="12" class="text-center text-muted">No broker audits found</td>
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
                                Brokerage Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Brokers per month data
            const brokersPerMonthLabels = <?=
                json_encode(array_column($brokers_per_month, 'month'))
                ?>;
            const brokersPerMonthData = <?=
                json_encode(array_column($brokers_per_month, 'count'))
                ?>;

            // Status breakdown data
            const statusLabels = <?= json_encode(array_keys($status_counts)) ?>;
            const statusData = <?= json_encode(array_values($status_counts)) ?>;

            // Brokers Per Month Chart
            new Chart(document.getElementById('brokersPerMonthChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: brokersPerMonthLabels,
                    datasets: [{
                        label: 'Brokers Added',
                        data: brokersPerMonthData,
                        backgroundColor: 'rgba(33, 150, 243, 0.7)'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });

            // Broker Status Pie Chart
            new Chart(document.getElementById('brokerStatusPie').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: [
                            'rgba(76, 175, 80, 0.7)',    // Approved
                            'rgba(255, 193, 7, 0.7)',    // Pending
                            'rgba(244, 67, 54, 0.7)',    // Blacklisted
                            'rgba(158, 158, 158, 0.7)'   // Other
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        });
    </script>
</body>

</html>