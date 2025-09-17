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

// Get current month and year for filtering
$current_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$current_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Fetch active truck rentals with driver information
$query = "SELECT tr.*, u.name as driver_name, 
          (SELECT COALESCE(SUM(amount), 0) FROM truck_rental_payments WHERE rental_id = tr.id AND status = 'Confirmed') as total_payments
          FROM truck_rentals tr
          LEFT JOIN tbluser u ON tr.driver_id = u.id
          WHERE MONTH(tr.agreement_date) = ? AND YEAR(tr.agreement_date) = ?
          ORDER BY tr.agreement_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$current_month, $current_year]);
$active_rentals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Truck Rentals Management</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Truck Rentals Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search rentals...">
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <!-- Summary Sticky Notes -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Active Rentals</p>
                                        <h5 class="font-weight-bolder"><?php echo count($active_rentals); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-truck text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Payments Made</p>
                                        <h5 class="font-weight-bolder">$<?php
                                                                        $total_payments = array_sum(array_column($active_rentals, 'total_payments'));
                                                                        echo number_format($total_payments, 2);
                                                                        ?></h5>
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
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-primary-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php
                                                                        $total_remaining = 0;
                                                                        foreach ($active_rentals as $rental) {
                                                                            $remaining = $rental['rental_amount'] - ($rental['total_payments'] ?? 0);
                                                                            $total_remaining += $remaining;
                                                                        }
                                                                        echo number_format($total_remaining, 2);
                                                                        ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-hand-holding-usd text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Rental Amount</p>
                                        <h5 class="font-weight-bolder">$<?php
                                                                        $total_rental_amount = array_sum(array_column($active_rentals, 'rental_amount'));
                                                                        echo number_format($total_rental_amount, 2);
                                                                        ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                        <i class="fas fa-file-invoice-dollar text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="add_rental.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Add New Rental
                                    </a>
                                    <a href="add_rental_payment.php" class="btn btn-info ms-2">
                                        <i class="fas fa-money-bill me-2"></i>Add Payment
                                    </a>
                                    <a href="paid_truck_rentals_admin.php" class="btn btn-success ms-2">
                                        <i class="fas fa-check-circle me-2"></i>View Paid Truck Rentals
                                    </a>
                                </div>
                                <div class="d-flex align-items-center">
                                    <select class="form-select me-2" id="monthSelect">
                                        <?php
                                        for ($i = 1; $i <= 12; $i++) {
                                            $selected = $i == $current_month ? 'selected' : '';
                                            echo "<option value='$i' $selected>" . date('F', mktime(0, 0, 0, $i, 1)) . "</option>";
                                        }
                                        ?>
                                    </select>
                                    <select class="form-select" id="yearSelect">
                                        <?php
                                        $currentYear = date('Y');
                                        for ($i = $currentYear - 2; $i <= $currentYear + 2; $i++) {
                                            $selected = $i == $current_year ? 'selected' : '';
                                            echo "<option value='$i' $selected>$i</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Truck Rentals Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Active Truck Rentals</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Driver</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Truck #</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">VIN #</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Agreement Date</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Amount</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Payments Made</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Remaining Balance</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($active_rentals)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">
                                                    <p class="text-secondary text-xs font-weight-bold">No active truck rentals found for the selected period.</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($active_rentals as $rental):
                                            $remaining_balance = $rental['rental_amount'] - ($rental['total_payments'] ?? 0);
                                                if ($remaining_balance <= 0.01) continue; // Skip fully paid rentals
                                            $payment_percentage = ($rental['total_payments'] ?? 0) / $rental['rental_amount'] * 100;
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex px-2 py-1">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($rental['driver_name']); ?></h6>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($rental['truck_number']); ?></p>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($rental['vin_number']); ?></p>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span class="text-secondary text-xs font-weight-bold"><?php echo date('M d, Y', strtotime($rental['agreement_date'])); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($rental['rental_amount'], 2); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($rental['total_payments'] ?? 0, 2); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($remaining_balance, 2); ?></span>
                                                        <div class="progress w-100" style="height: 3px;">
                                                            <div class="progress-bar bg-gradient-success" role="progressbar"
                                                                style="width: <?php echo $payment_percentage; ?>%"
                                                                aria-valuenow="<?php echo $payment_percentage; ?>"
                                                                aria-valuemin="0"
                                                                aria-valuemax="100"></div>
                                                        </div>
                                                        <span class="text-secondary text-xs font-weight-bold mt-1"><?php echo number_format($payment_percentage, 1); ?>%</span>
                                                    </div>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="btn-group">
                                                        <a href="edit_rental.php?id=<?php echo $rental['id']; ?>" class="btn btn-sm btn-info" title="Edit">
                                                            <i class="fas fa-pencil-alt"></i>
                                                        </a>
                                                        <a href="add_rental_payment.php?rental_id=<?php echo $rental['id']; ?>" class="btn btn-sm btn-success" title="Add Payment">
                                                            <i class="fas fa-money-bill"></i>
                                                        </a>
                                                        <a href="javascript:;" onclick="deleteRental(<?php echo $rental['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                © <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Truck Rentals Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // Handle month/year filter changes
        document.getElementById('monthSelect').addEventListener('change', updateFilters);
        document.getElementById('yearSelect').addEventListener('change', updateFilters);

        function updateFilters() {
            const month = document.getElementById('monthSelect').value;
            const year = document.getElementById('yearSelect').value;
            window.location.href = `truck_rentals.php?month=${month}&year=${year}`;
        }

        // Confirm rental
        function confirmRental(id) {
            if (confirm('Are you sure you want to confirm this rental? This action cannot be undone.')) {
                window.location.href = `process_rental.php?action=confirm&id=${id}`;
            }
        }

        // Delete rental confirmation
        function deleteRental(id) {
            if (confirm('Are you sure you want to delete this rental? This action cannot be undone.')) {
                window.location.href = `process_rental.php?action=delete&id=${id}`;
            }
        }
    </script>
</body>

</html>