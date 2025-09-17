<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Get filter parameters
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$month = isset($_GET['month']) ? $_GET['month'] : date('m');

// Get monthly payment statistics
$monthly_stats = $conn->query("SELECT 
    DATE_FORMAT(payment_date, '%Y-%m') as month,
    COUNT(*) as payment_count,
    SUM(payment_amount) as total_amount
    FROM tblloan_payments
    WHERE YEAR(payment_date) = $year
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month DESC")->fetchAll();

// Get current month statistics
$current_month_stats = $conn->query("SELECT 
    COUNT(*) as payment_count,
    SUM(payment_amount) as total_amount
    FROM tblloan_payments
    WHERE YEAR(payment_date) = $year AND MONTH(payment_date) = $month")->fetch();

// Get top paying drivers
$top_drivers = $conn->query("SELECT 
    u.name as driver_name,
    COUNT(*) as payment_count,
    SUM(lp.payment_amount) as total_paid
    FROM tblloan_payments lp
    JOIN tblloans l ON lp.loan_id = l.id
    JOIN tbluser u ON l.driver_id = u.id
    WHERE YEAR(lp.payment_date) = $year
    GROUP BY u.id
    ORDER BY total_paid DESC
    LIMIT 5")->fetchAll();

// Get payment trends
$payment_trends = $conn->query("SELECT 
    DATE_FORMAT(payment_date, '%Y-%m-%d') as date,
    SUM(payment_amount) as daily_total
    FROM tblloan_payments
    WHERE YEAR(payment_date) = $year AND MONTH(payment_date) = $month
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m-%d')
    ORDER BY date")->fetchAll();

// Format numbers for display
function formatNumber($number)
{
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return number_format($number);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Payment Reports</title>
    <?php include '../includes/header_includes.php'; ?>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Payment Reports</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="loans.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Loans
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- Filter Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" class="row g-3 align-items-center">
                                <div class="col-md-3">
                                    <label class="form-label">Year</label>
                                    <select class="form-select" name="year">
                                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Month</label>
                                    <select class="form-select" name="month">
                                        <?php for ($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $m == $month ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter me-2"></i>Filter
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-info-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Payments</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($current_month_stats['payment_count']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-money-bill-wave text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($current_month_stats['total_amount'], 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts and Tables -->
            <div class="row mt-4">
                <!-- Payment Trends Chart -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Payment Trends</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="paymentTrendsChart" height="300"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Paying Drivers -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Top Paying Drivers</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($top_drivers)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No payment data available.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($top_drivers as $driver): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($driver['driver_name']); ?></h6>
                                                    <p class="mb-0 text-sm"><?php echo $driver['payment_count']; ?> payments</p>
                                                </div>
                                                <div class="text-end">
                                                    <p class="mb-0 font-weight-bold">$<?php echo number_format($driver['total_paid'], 2); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Monthly Statistics -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Monthly Payment Statistics</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($monthly_stats)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No monthly statistics available.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>Number of Payments</th>
                                                <th>Total Amount</th>
                                                <th>Average Payment</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($monthly_stats as $stat): ?>
                                                <tr>
                                                    <td><?php echo date('F Y', strtotime($stat['month'] . '-01')); ?></td>
                                                    <td><?php echo number_format($stat['payment_count']); ?></td>
                                                    <td>$<?php echo number_format($stat['total_amount'], 2); ?></td>
                                                    <td>$<?php echo number_format($stat['total_amount'] / $stat['payment_count'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <!-- Chart Initialization -->
    <script>
        // Payment Trends Chart
        const paymentTrendsCtx = document.getElementById('paymentTrendsChart').getContext('2d');
        new Chart(paymentTrendsCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($payment_trends, 'date')); ?>,
                datasets: [{
                    label: 'Daily Payment Amount',
                    data: <?php echo json_encode(array_column($payment_trends, 'daily_total')); ?>,
                    borderColor: '#5e72e4',
                    tension: 0.4,
                    fill: true,
                    backgroundColor: 'rgba(94, 114, 228, 0.1)'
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
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>