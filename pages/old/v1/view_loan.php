<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get loan ID from URL
$loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get loan details
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name
                       FROM tblloans l 
                       JOIN tbluser u ON l.driver_id = u.id 
                       WHERE l.id = ?");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    header("Location: unconfirmed_loans.php");
    exit();
}

// Get payment history
$stmt = $conn->prepare("SELECT lp.*, a.name as admin_name, u.name as user_name
    FROM tblloan_payments lp
    LEFT JOIN tbladmin a ON lp.created_by = a.id
    LEFT JOIN tbluser u ON lp.created_by_user = u.id
    WHERE lp.loan_id = ?
    ORDER BY lp.payment_date DESC");
$stmt->execute([$loan_id]);
$payments = $stmt->fetchAll();

// Calculate payment statistics
$total_paid = array_sum(array_column($payments, 'payment_amount'));
$remaining_balance = $loan['loan_amount'] - $total_paid;

// Set remaining balance to 0 if loan is completed or has zero balance
if ($remaining_balance <= 0 || $loan['status'] === 'Completed') {
    $remaining_balance = 0.00;
}

$next_payment_date = date('Y-m-d', strtotime($loan['repayment_due_date']));

// Check if loan is completed
if ($remaining_balance <= 0 && $loan['status'] !== 'Completed') {
    $stmt = $conn->prepare("UPDATE tblloans SET status = 'Completed' WHERE id = ?");
    $stmt->execute([$loan_id]);
    $loan['status'] = 'Completed';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Loan Details</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Loan Details</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="../pages/loans.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Loans
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- Loan Overview Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Loan Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($loan['loan_amount'], 2); ?></h5>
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
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-info-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_paid, 2); ?></h5>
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
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($remaining_balance, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-wallet text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Weekly Payment</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($loan['weekly_payment'], 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-calendar-week text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loan Details and Payment History -->
            <div class="row mt-4">
                <!-- Loan Details -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Loan Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <tr>
                                        <th>Loan Number:</th>
                                        <td><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Driver Name:</th>
                                        <td><?php echo htmlspecialchars($loan['driver_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Status:</th>
                                        <td>
                                            <?php
                                            $statusClass = 'secondary';
                                            switch ($loan['status']) {
                                                case 'Approved':
                                                    $statusClass = 'success';
                                                    break;
                                                case 'Processing':
                                                    $statusClass = 'warning';
                                                    break;
                                                case 'Completed':
                                                    $statusClass = 'info';
                                                    break;
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $statusClass; ?>">
                                                <?php echo $loan['status']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Next Payment Due:</th>
                                        <td><?php echo date('M d, Y', strtotime($next_payment_date)); ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment History -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Payment History</h5>
                            <button type="button" class="btn btn-sm btn-primary" onclick="recordPayment(<?php echo $loan['id']; ?>, <?php echo $loan['weekly_payment']; ?>)">
                                <i class="fas fa-plus-circle me-2"></i>Record Payment
                            </button>
                        </div>
                        <div class="card-body">
                            <?php if (empty($payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No payment history found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Recorded By</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                                    <td>$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $payment['status'] === 'Confirmed' ? 'success' : 'warning'; ?>">
                                                            <?php echo htmlspecialchars($payment['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        if (!empty($payment['user_name'])) {
                                                            echo htmlspecialchars($payment['user_name']) . ' <span class="text-xs text-muted">(Accounting)</span>';
                                                        } elseif (!empty($payment['admin_name'])) {
                                                            echo htmlspecialchars($payment['admin_name']) . ' <span class="text-xs text-muted">(Admin)</span>';
                                                        } else {
                                                            echo '-';
                                                        }
                                                        ?>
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

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="active_loans.php">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="record_payment">
                        <input type="hidden" name="loan_id" id="payment_loan_id">

                        <div class="mb-3">
                            <label class="form-label">Payment Amount</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="payment_amount" id="payment_amount" step="0.01" required min="0">
                            </div>
                            <small class="text-muted">Remaining balance: $<?php echo number_format($remaining_balance, 2); ?></small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Payment Date</label>
                            <input type="date" class="form-control" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <!-- Custom JavaScript -->
    <script>
        function recordPayment(loanId, weeklyPayment) {
            document.getElementById('payment_loan_id').value = loanId;
            document.getElementById('payment_amount').value = weeklyPayment;
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        }
    </script>
</body>

</html>