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

if (!has_access('brokerage-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];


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
    <?php include '../../includes/header_includes.php'; ?>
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
    <?php include '../../includes/sidenav.php'; ?>

    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Department</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Brokerage</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Brokerage Overview</h2>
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
                <?php include __DIR__ . '/../../components/tabs/brokerage/brokers_tab.php'; ?>
                <?php include __DIR__ . '/../../components/tabs/brokerage/broker_audits_tab.php'; ?>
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