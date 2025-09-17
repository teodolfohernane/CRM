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

// Get loan ID from URL
$loan_id = $_GET['id'] ?? 0;

if (!$loan_id) {
    $_SESSION['error_message'] = "Invalid loan ID";
    header("Location: active_loans.php");
    exit();
}

// Get loan information
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name 
                       FROM tblloans l 
                       JOIN tbluser u ON l.driver_id = u.id 
                       WHERE l.id = ? AND l.status = 'Approved'");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    $_SESSION['error_message'] = "Loan not found";
    header("Location: active_loans.php");
    exit();
}

// Get payment history
$stmt = $conn->prepare("SELECT p.*, a.name as recorded_by_name 
                       FROM tblloan_payments p 
                       JOIN tbladmin a ON p.created_by = a.id 
                       WHERE p.loan_id = ? 
                       ORDER BY p.payment_date DESC");
$stmt->execute([$loan_id]);
$payments = $stmt->fetchAll();

// Calculate payment statistics
$total_paid = array_sum(array_column($payments, 'payment_amount'));
$remaining_balance = $loan['payback_amount'] - $total_paid;
$payment_progress = ($total_paid / $loan['payback_amount']) * 100;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Loan Details</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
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
                    <h6 class="font-weight-bolder mb-0">Loan Details</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="active_loans.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Active Loans
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Loan Information Card -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Loan Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Loan Number:</strong> <?php echo htmlspecialchars($loan['loan_number']); ?></p>
                                    <p><strong>Driver Name:</strong> <?php echo htmlspecialchars($loan['driver_name']); ?></p>
                                    <p><strong>Purpose:</strong> <?php echo htmlspecialchars($loan['purpose']); ?></p>
                                    <p><strong>Loan Amount:</strong> $<?php echo number_format($loan['loan_amount'], 2); ?></p>
                                    <p><strong>Interest Rate:</strong> <?php echo $loan['interest_rate']; ?>%</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Terms:</strong> <?php echo $loan['terms']; ?> weeks</p>
                                    <p><strong>Weekly Payment:</strong> $<?php echo number_format($loan['weekly_payment'], 2); ?></p>
                                    <p><strong>First Payment Date:</strong> <?php echo date('M d, Y', strtotime($loan['first_payment_date'])); ?></p>
                                    <p><strong>Due Date:</strong> <?php echo date('M d, Y', strtotime($loan['repayment_due_date'])); ?></p>
                                    <p><strong>Status:</strong> <span class="badge bg-success"><?php echo $loan['status']; ?></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Progress -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Payment Progress</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="card bg-primary-subtle">
                                        <div class="card-body">
                                            <h6 class="mb-1">Total Amount</h6>
                                            <h4>$<?php echo number_format($loan['payback_amount'], 2); ?></h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-success-subtle">
                                        <div class="card-body">
                                            <h6 class="mb-1">Total Paid</h6>
                                            <h4>$<?php echo number_format($total_paid, 2); ?></h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-warning-subtle">
                                        <div class="card-body">
                                            <h6 class="mb-1">Remaining Balance</h6>
                                            <h4>$<?php echo number_format($remaining_balance, 2); ?></h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-info-subtle">
                                        <div class="card-body">
                                            <h6 class="mb-1">Progress</h6>
                                            <h4><?php echo number_format($payment_progress, 1); ?>%</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="progress mt-3">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $payment_progress; ?>%"
                                    aria-valuenow="<?php echo $payment_progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Payment History</h5>
                            <button type="button" class="btn btn-primary btn-sm" onclick="recordPayment(<?php echo $loan['id']; ?>, <?php echo $loan['weekly_payment']; ?>)">
                                <i class="fas fa-plus me-2"></i>Record Payment
                            </button>
                        </div>
                        <div class="card-body">
                            <?php if (empty($payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No payments recorded yet.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Recorded By</th>
                                                <th>Exact Payment</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td>$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['recorded_by_name']); ?></td>
                                                    <td>
                                                        <?php if ($payment['is_exact_payment']): ?>
                                                            <span class="badge bg-success">Yes</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">No</span>
                                                        <?php endif; ?>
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
                                Loans Management System
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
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