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

// Fetch active rentals with remaining balance
$query = "SELECT tr.*, u.name as driver_name,
          (SELECT COALESCE(SUM(amount), 0) FROM truck_rental_payments WHERE rental_id = tr.id AND status = 'Confirmed') as total_payments
          FROM truck_rentals tr
          LEFT JOIN tbluser u ON tr.driver_id = u.id
          ORDER BY tr.agreement_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$active_rentals = $stmt->fetchAll();

// Get unconfirmed payments
$unconfirmed_payments = $conn->query("SELECT trp.*, tr.truck_number, u.name as driver_name 
                                     FROM truck_rental_payments trp
                                     JOIN truck_rentals tr ON trp.rental_id = tr.id
                                     JOIN tbluser u ON tr.driver_id = u.id
                                     WHERE trp.status = 'Unconfirmed'
                                     ORDER BY trp.payment_date DESC, trp.id DESC
                                     LIMIT 10")->fetchAll();

// Get confirmed payments for display
$confirmed_payments = $conn->query("SELECT trp.*, tr.truck_number, u.name as driver_name 
                                   FROM truck_rental_payments trp
                                   JOIN truck_rentals tr ON trp.rental_id = tr.id
                                   JOIN tbluser u ON tr.driver_id = u.id
                                   ORDER BY trp.payment_date DESC, trp.id DESC
                                   LIMIT 5")->fetchAll();

// Calculate statistics
$total_active = count($active_rentals);
$total_amount = array_sum(array_column($active_rentals, 'rental_amount'));
$total_paid = array_sum(array_column($active_rentals, 'total_payments'));
$total_remaining = $total_amount - $total_paid;

// Handle payment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $rental_id = $_POST['rental_id'];

    switch ($_POST['action']) {
        case 'record_payment':
            $payment_amount = $_POST['payment_amount'];
            $payment_date = $_POST['payment_date'];
            $settlement_week = $_POST['settlement_week'];
            $notes = $_POST['notes'] ?? '';

            try {
                // Record payment as unconfirmed
                $stmt = $conn->prepare("INSERT INTO truck_rental_payments (
                    rental_id, amount, payment_date, settlement_week, notes, status, created_by
                ) VALUES (?, ?, ?, ?, ?, 'Unconfirmed', ?)");
                $stmt->execute([$rental_id, $payment_amount, $payment_date, $settlement_week, $notes, $admin_id]);

                $_SESSION['success_message'] = "Payment recorded successfully! Please confirm the payment to apply it to the rental.";
            } catch (Exception $e) {
                $_SESSION['error_message'] = "Error recording payment: " . $e->getMessage();
            }
            break;

        case 'confirm_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $conn->beginTransaction();

                // Get payment details
                $stmt = $conn->prepare("SELECT trp.*, tr.rental_amount, 
                                       (SELECT COALESCE(SUM(amount), 0) FROM truck_rental_payments WHERE rental_id = tr.id AND status = 'Confirmed') as total_payments
                                       FROM truck_rental_payments trp 
                                       JOIN truck_rentals tr ON trp.rental_id = tr.id 
                                       WHERE trp.id = ? AND trp.status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);
                $payment = $stmt->fetch();

                if (!$payment) {
                    throw new Exception("Payment not found or already confirmed");
                }

                // Calculate new total payments
                $new_total_payments = $payment['total_payments'] + $payment['amount'];

                // Update payment status to confirmed
                $stmt = $conn->prepare("UPDATE truck_rental_payments SET status = 'Confirmed' WHERE id = ?");
                $stmt->execute([$payment_id]);

                // Update the rental's total payments (this will be reflected in the summary calculations)
                // Note: We don't need to update a specific field since we calculate total_payments dynamically
                // The confirmation itself is what makes the payment count toward the total

                $conn->commit();
                $_SESSION['success_message'] = "Payment confirmed and applied to rental successfully!";
            } catch (Exception $e) {
                $conn->rollBack();
                $_SESSION['error_message'] = "Error confirming payment: " . $e->getMessage();
            }
            break;

        case 'delete_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $stmt = $conn->prepare("DELETE FROM truck_rental_payments WHERE id = ? AND status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);

                $_SESSION['success_message'] = "Payment deleted successfully!";
            } catch (Exception $e) {
                $_SESSION['error_message'] = "Error deleting payment: " . $e->getMessage();
            }
            break;
    }

    header("Location: add_rental_payment.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Truck Rental Payments</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Truck Rental Payments</h6>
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
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Active Rentals</p>
                                        <h5 class="font-weight-bolder"><?php echo $total_active; ?></h5>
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
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_paid, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                        <i class="fas fa-hand-holding-usd text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_remaining, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-wallet text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Recording Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Record Payment</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="paymentForm">
                                <input type="hidden" name="action" value="record_payment">

                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Select Rental</label>
                                            <select class="form-select" name="rental_id" id="rentalSelect" required onchange="updatePaymentInfo()">
                                                <option value="">Choose a rental...</option>
                                                <?php foreach ($active_rentals as $rental):
                                                    $remaining = $rental['rental_amount'] - ($rental['total_payments'] ?? 0);
                                                    if ($remaining > 0):
                                                ?>
                                                        <option value="<?php echo $rental['id']; ?>"
                                                            data-remaining="<?php echo $remaining; ?>"
                                                            data-total="<?php echo $rental['rental_amount']; ?>"
                                                            data-paid="<?php echo $rental['total_payments'] ?? 0; ?>">
                                                            <?php echo htmlspecialchars($rental['driver_name'] . ' - Truck #' . $rental['truck_number']); ?>
                                                        </option>
                                                <?php
                                                    endif;
                                                endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Payment Date</label>
                                            <input type="date" class="form-control" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Settlement Week</label>
                                            <input type="date" class="form-control" name="settlement_week" required value="<?php echo date('Y-m-d'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Payment Amount</label>
                                            <div class="input-group">
                                                <span class="input-group-text">$</span>
                                                <input type="number" class="form-control" name="payment_amount" id="paymentAmount" step="0.01" required min="0">
                                            </div>
                                            <small class="text-muted" id="paymentInfo"></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Notes</label>
                                            <textarea class="form-control" name="notes" rows="2" placeholder="Enter any additional notes or remarks"></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="alert alert-info" id="rentalInfo" style="display: none;">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>Total Rental Amount:</strong> $<span id="totalAmount">0.00</span>
                                                </div>
                                                <div>
                                                    <strong>Payments Made:</strong> $<span id="paymentsMade">0.00</span>
                                                </div>
                                                <div>
                                                    <strong>Remaining Balance:</strong> $<span id="remainingBalance">0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Record Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unconfirmed Rental Payments Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Unconfirmed Rental Payments</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($unconfirmed_payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No unconfirmed payments found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Truck #</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Settlement Week</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($unconfirmed_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['truck_number']); ?></td>
                                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['settlement_week'])); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['notes'] ?? '-'); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-success" onclick="confirmPayment(<?php echo $payment['id']; ?>)" title="Confirm Payment">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-danger" onclick="deletePayment(<?php echo $payment['id']; ?>)" title="Delete Payment">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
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

            <!-- Recently Confirmed Payments Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Recently Confirmed Payments</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($confirmed_payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No confirmed payments found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Truck #</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Settlement Week</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($confirmed_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['truck_number']); ?></td>
                                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['settlement_week'])); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['notes'] ?? '-'); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="truck_rentals.php" class="btn btn-sm btn-info" title="View Rentals">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </div>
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

    <!-- Custom JavaScript -->
    <script>
        function updatePaymentInfo() {
            const select = document.getElementById('rentalSelect');
            const option = select.options[select.selectedIndex];
            const rentalInfo = document.getElementById('rentalInfo');
            const paymentInfo = document.getElementById('paymentInfo');
            const totalAmount = document.getElementById('totalAmount');
            const paymentsMade = document.getElementById('paymentsMade');
            const remainingBalance = document.getElementById('remainingBalance');
            const paymentAmount = document.getElementById('paymentAmount');

            if (select.value) {
                const remaining = parseFloat(option.dataset.remaining);
                const total = parseFloat(option.dataset.total);
                const paid = parseFloat(option.dataset.paid);

                totalAmount.textContent = total.toFixed(2);
                paymentsMade.textContent = paid.toFixed(2);
                remainingBalance.textContent = remaining.toFixed(2);
                paymentAmount.value = remaining.toFixed(2);
                paymentInfo.textContent = `Suggested payment: $${remaining.toFixed(2)}`;
                rentalInfo.style.display = 'block';
            } else {
                rentalInfo.style.display = 'none';
                paymentInfo.textContent = '';
                paymentAmount.value = '';
            }
        }

        function confirmPayment(paymentId) {
            if (confirm('Are you sure you want to confirm this payment? This will apply it to the rental balance.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="confirm_payment">
                    <input type="hidden" name="payment_id" value="${paymentId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deletePayment(paymentId) {
            if (confirm('Are you sure you want to delete this payment? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_payment">
                    <input type="hidden" name="payment_id" value="${paymentId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const select = document.getElementById('rentalSelect');
            const option = select.options[select.selectedIndex];
            const paymentAmount = parseFloat(document.getElementById('paymentAmount').value);
            const remainingBalance = parseFloat(option.dataset.remaining);

            if (paymentAmount > remainingBalance) {
                e.preventDefault();
                alert('Payment amount cannot exceed the remaining balance of $' + remainingBalance.toFixed(2));
            }
        });
    </script>
</body>

</html>