<?php

session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('sales-admin')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

// --- Sales stats ---
$total_leads = $conn->query("SELECT COUNT(*) FROM leads")->fetchColumn();
$total_new = $conn->query("SELECT COUNT(*) FROM leads WHERE status = 'new'")->fetchColumn();
$total_contacted = $conn->query("SELECT COUNT(*) FROM leads WHERE status = 'contacted'")->fetchColumn();
$total_interested = $conn->query("SELECT COUNT(*) FROM leads WHERE status = 'interested'")->fetchColumn();
$total_not_interested = $conn->query("SELECT COUNT(*) FROM leads WHERE status = 'not_interested'")->fetchColumn();

// --- Recent leads ---
$leads = $conn->query("
    SELECT *
    FROM leads
    ORDER BY updated_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// --- Recent lead follow-ups ---
$followups = $conn->query("
    SELECT f.*, l.name as lead_name
    FROM lead_followups f
    LEFT JOIN leads l ON f.lead_id = l.id
    ORDER BY f.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// --- Leads per month ---
$leads_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM leads WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $leads_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Status breakdown
$status_counts = [
    'New' => $total_new,
    'Contacted' => $total_contacted,
    'Interested' => $total_interested,
    'Not Interested' => $total_not_interested
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Sales Overview</title>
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
                        <h2 class="mb-2">Sales Overview</h2>
                        <p class="mb-0 opacity-8">
                            Monitor and manage all sales leads and follow-ups in your organization.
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Leads</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_leads ?></h5>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">New</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_new ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-plus text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Interested</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_interested ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-star text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Not Interested</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_not_interested ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-times text-lg opacity-10"></i>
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
                            <h6>Leads Added Per Month</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="leadsPerMonthChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Lead Status Breakdown</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="leadStatusPie" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs" id="salesTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="leads-tab" data-bs-toggle="tab" data-bs-target="#leads"
                        type="button" role="tab">Leads</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="followups-tab" data-bs-toggle="tab" data-bs-target="#followups" type="button"
                        role="tab">Lead Follow-ups</button>
                </li>
            </ul>
            <div class="tab-content" id="salesTabsContent">
                <!-- Leads Tab -->
                <div class="tab-pane fade show active" id="leads" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>Email</th>
                                    <th>CDL Exp</th>
                                    <th>MVR Clean</th>
                                    <th>Needs Trailer</th>
                                    <th>Needs Tags</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Updated At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($leads)): ?>
                                    <?php foreach ($leads as $l): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($l['name']) ?></td>
                                            <td><?= htmlspecialchars($l['contact']) ?></td>
                                            <td><?= htmlspecialchars($l['email']) ?></td>
                                            <td><?= htmlspecialchars($l['cdl_experience']) ?></td>
                                            <td><?= $l['mvr_clean'] ? 'Yes' : 'No' ?></td>
                                            <td><?= $l['need_trailer'] ? 'Yes' : 'No' ?></td>
                                            <td><?= $l['need_tags'] ? 'Yes' : 'No' ?></td>
                                            <td><?= htmlspecialchars($l['location']) ?></td>
                                            <td><?= htmlspecialchars(ucfirst($l['status'])) ?></td>
                                            <td><?= date('M j, Y H:i', strtotime($l['created_at'])) ?></td>
                                            <td><?= date('M j, Y H:i', strtotime($l['updated_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted">No leads found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Lead Follow-ups Tab -->
                <div class="tab-pane fade" id="followups" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Lead Name</th>
                                    <th>Contact</th>
                                    <th>Follow-up Date</th>
                                    <th>Viewed</th>
                                    <th>Viewed At</th>
                                    <th>Created At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($followups)): ?>
                                    <?php foreach ($followups as $f): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($f['lead_name']) ?></td>
                                            <td><?= htmlspecialchars($f['contact']) ?></td>
                                            <td><?= $f['followup_date'] ? date('M j, Y H:i', strtotime($f['followup_date'])) : '-' ?></td>
                                            <td>
                                                <?php if ($f['viewed']): ?>
                                                    <span class="badge bg-success">Yes</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $f['viewed_at'] ? date('M j, Y H:i', strtotime($f['viewed_at'])) : '-' ?></td>
                                            <td><?= date('M j, Y H:i', strtotime($f['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No follow-ups found</td>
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
                                Sales Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Leads per month data
            const leadsPerMonthLabels = <?= json_encode(array_column($leads_per_month, 'month')) ?>;
            const leadsPerMonthData = <?= json_encode(array_column($leads_per_month, 'count')) ?>;

            // Status breakdown data
            const statusLabels = <?= json_encode(array_keys($status_counts)) ?>;
            const statusData = <?= json_encode(array_values($status_counts)) ?>;

            // Leads Per Month Chart
            new Chart(document.getElementById('leadsPerMonthChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: leadsPerMonthLabels,
                    datasets: [{
                        label: 'Leads Added',
                        data: leadsPerMonthData,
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

            // Lead Status Pie Chart
            new Chart(document.getElementById('leadStatusPie').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: [
                            'rgba(76, 175, 80, 0.7)',    // New
                            'rgba(33, 150, 243, 0.7)',   // Contacted
                            'rgba(255, 193, 7, 0.7)',    // Interested
                            'rgba(244, 67, 54, 0.7)'     // Not Interested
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