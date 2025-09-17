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
$view_all = isset($_GET['view_all']) && $_GET['view_all'] === '1';

// Get paid truck rentals (remaining = 0, only confirmed payments)
$query = "
    SELECT tr.*, u.name as driver_name,
        (SELECT COALESCE(SUM(amount), 0) FROM truck_rental_payments WHERE rental_id = tr.id AND status = 'Confirmed') as total_payments
    FROM truck_rentals tr
    LEFT JOIN tbluser u ON tr.driver_id = u.id
    WHERE tr.is_confirmed = 1 " .
    (!$view_all ? "AND MONTH(tr.agreement_date) = ? AND YEAR(tr.agreement_date) = ? " : "") .
    "ORDER BY tr.agreement_date DESC";

$stmt = $conn->prepare($query);
if (!$view_all) {
    $stmt->execute([$month, $year]);
} else {
    $stmt->execute();
}
$rentals = $stmt->fetchAll();

$paid_rentals = array_filter($rentals, function ($r) {
    return floatval($r['rental_amount']) - floatval($r['total_payments']) <= 0.01; // allow for float rounding
});

$total_paid = array_sum(array_column($paid_rentals, 'total_payments'));
$total_amount = array_sum(array_column($paid_rentals, 'rental_amount'));
$total_count = count($paid_rentals);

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
    <title>Paid Truck Rentals</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Paid Truck Rentals</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="truck_rentals.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Truck Rentals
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
                            <form method="GET" class="row g-3 align-items-center" id="filterForm">
                                <div class="col-md-3">
                                    <label class="form-label">Year</label>
                                    <select class="form-select" name="year" <?php echo $view_all ? 'disabled' : ''; ?>>
                                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Month</label>
                                    <select class="form-select" name="month" <?php echo $view_all ? 'disabled' : ''; ?>>
                                        <?php for ($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $m == $month ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">View All</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="viewAllSwitch" name="view_all" value="1" <?php echo $view_all ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="viewAllSwitch">Show all paid rentals</label>
                                    </div>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">Apply Filter</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Paid Rentals</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($total_count); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-check-double text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-info-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_amount, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Paid Rentals Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <?php if ($view_all): ?>
                                    All Paid Truck Rentals
                                <?php else: ?>
                                    Paid Truck Rentals for <?php echo date('F Y', mktime(0, 0, 0, $month, 1, $year)); ?>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($paid_rentals)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No paid truck rentals found for the selected period.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Contract #</th>
                                                <th>Driver</th>
                                                <th>Truck #</th>
                                                <th>VIN #</th>
                                                <th>Agreement Date</th>
                                                <th>Total Amount</th>
                                                <th>Payments Made</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($paid_rentals as $rental): ?>
                                                <tr>
                                                    <td>TR-<?php echo str_pad($rental['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                                    <td><?php echo htmlspecialchars($rental['driver_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($rental['truck_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($rental['vin_number']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($rental['agreement_date'])); ?></td>
                                                    <td>$<?php echo number_format($rental['rental_amount'], 2); ?></td>
                                                    <td>$<?php echo number_format($rental['total_payments'], 2); ?></td>
                                                    <td>
                                                        <a href="paid_truck_rental_details.php?id=<?php echo $rental['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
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
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // Handle View All toggle
        document.getElementById('viewAllSwitch').addEventListener('change', function() {
            const yearSelect = document.querySelector('select[name="year"]');
            const monthSelect = document.querySelector('select[name="month"]');

            if (this.checked) {
                yearSelect.disabled = true;
                monthSelect.disabled = true;
            } else {
                yearSelect.disabled = false;
                monthSelect.disabled = false;
            }
        });
    </script>

</body>

</html>