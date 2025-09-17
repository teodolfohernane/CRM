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

if (!has_access('accounting')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

$accountant_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$accountant_id) {
    echo "Invalid accountant.";
    exit();
}

// Fetch accountant info
$stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'accounting'");
$stmt->execute([$accountant_id]);
$accountant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$accountant) {
    echo "<div style='padding:2rem;color:red;font-weight:bold;'>Accountant not found.</div>";
    exit();
}

// Metrics (filtered by created_by = this accountant)
$total_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE created_by = ?");
$total_loads_stmt->execute([$accountant_id]);
$total_loads = $total_loads_stmt->fetchColumn();

$total_payroll_stmt = $conn->prepare("SELECT COUNT(*) FROM tblpayroll WHERE created_by = ?");
$total_payroll_stmt->execute([$accountant_id]);
$total_payroll = $total_payroll_stmt->fetchColumn();

$total_loans_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloans WHERE created_by = ?");
$total_loans_stmt->execute([$accountant_id]);
$total_loans = $total_loans_stmt->fetchColumn();

// Loads per month for chart (filtered)
$loadMonths = [];
$loadCounts = [];
$loadsStmt = $conn->prepare("
    SELECT DATE_FORMAT(load_date, '%b') as month, COUNT(*) as count
    FROM tblloads
    WHERE created_by = ?
    GROUP BY month
    ORDER BY MIN(load_date) DESC
    LIMIT 6
");
$loadsStmt->execute([$accountant_id]);
while ($row = $loadsStmt->fetch(PDO::FETCH_ASSOC)) {
    $loadMonths[] = $row['month'];
    $loadCounts[] = (int) $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Accountant Profile</title>
    <?php include '../../includes/header_includes.php'; ?>
    <style>
        .accountant-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            margin-bottom: 1rem;
        }

        .accountant-info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .accountant-info-list li {
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .accountant-info-label {
            font-weight: 600;
            color: #888;
            min-width: 120px;
            display: inline-block;
        }

        .accountant-metrics {
            display: flex;
            gap: 2rem;
        }

        .accountant-metric {
            background: #f1f8e9;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            text-align: center;
            min-width: 120px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        }

        .accountant-metric .metric-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #388e3c;
        }

        .accountant-metric .metric-label {
            font-size: 0.9rem;
            color: #888;
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <!-- Left: Back button -->
                <div>
                    <a href="accounting_user_overview.view.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
                <!-- Right: Session/Logs buttons -->
                <div>
                    <a href="user_session.view.php?id=<?= $accountant['id'] ?>" class="btn btn-outline btn-sm ms-2"
                        style="white-space:nowrap;">
                        <i class="fas fa-history me-1"></i> View User Session Activity
                    </a>
                    <a href="user_logs_record.view.php?id=<?= $accountant['id'] ?>"
                        class="btn btn-outline-info btn-sm ms-2" style="white-space:nowrap;">
                        <i class="fas fa-list-alt me-1"></i> View User Activity Logs
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start">
                            <div class="me-4 mb-3">
                                <img src="<?= !empty($accountant['profile_photo']) ? '../../uploads/profile_photo/' . htmlspecialchars($accountant['profile_photo']) : '../../media/accountant-default.png' ?>"
                                    class="user-img-thumb accountant-avatar"
                                    alt="<?= htmlspecialchars($accountant['name']) ?>">
                            </div>
                            <div style="flex:1;">
                                <h2 class="mb-2"><?= htmlspecialchars($accountant['name']) ?></h2>
                                <ul class="accountant-info-list">
                                    <li><span class="accountant-info-label">Date of Birth:</span>
                                        <?= date('d F, Y', strtotime($accountant['birthdate'])) ?></li>
                                    <li><span class="accountant-info-label">Email Address:</span>
                                        <?= htmlspecialchars($accountant['email']) ?></li>
                                    <li><span class="accountant-info-label">Company:</span>
                                        <?= htmlspecialchars($accountant['company']) ?></li>
                                    <li><span class="accountant-info-label">Role Type:</span>
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $accountant['role_type']))) ?>
                                    </li>
                                    <li><span class="accountant-info-label">Status:</span>
                                        <span
                                            class="badge <?= $accountant['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ucfirst($accountant['status']) ?>
                                        </span>
                                    </li>
                                    <li><span class="accountant-info-label">Join Date:</span>
                                        <?= date('d F, Y', strtotime($accountant['created_at'])) ?></li>
                                    <li><span class="accountant-info-label">Last Login:</span>
                                        <?= $accountant['last_login'] ? date('d F, Y h:i A', strtotime($accountant['last_login'])) : 'N/A' ?>
                                    </li>
                                </ul>
                            </div>
                            <div class="ms-4" style="min-width:320px;max-width:400px;">
                                <div class="accountant-metrics">
                                    <div class="accountant-metric">
                                        <div class="metric-value"><?= $total_loads ?></div>
                                        <div class="metric-label">Loads</div>
                                    </div>
                                    <div class="accountant-metric">
                                        <div class="metric-value"><?= $total_payroll ?></div>
                                        <div class="metric-label">Payrolls</div>
                                    </div>
                                    <div class="accountant-metric">
                                        <div class="metric-value"><?= $total_loans ?></div>
                                        <div class="metric-label">Loans</div>
                                    </div>
                                </div>
                                <!-- Add more accountant-specific metrics here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Loads Analytics Chart -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3 fw-bold">Recent Loads (per Month)</div>
                            <canvas id="loadsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <!-- You can add more accountant-relevant sections here -->
        </div>
    </main>

    <script>
        const loadMonths = <?= json_encode(array_reverse($loadMonths)) ?>;
        const loadCounts = <?= json_encode(array_reverse($loadCounts)) ?>;

        // Loads per Month Chart
        new Chart(document.getElementById('loadsChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: loadMonths,
                datasets: [{
                    label: 'Loads',
                    data: loadCounts,
                    backgroundColor: loadMonths.map((_, i) => [
                        '#1976d2', '#388e3c', '#fbc02d', '#d32f2f', '#7b1fa2', '#0288d1'
                    ][i % 6])
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>

</html>