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

// Get completed loans
$completed_loans = $conn->query("SELECT l.*, u.name as driver_name 
                                FROM tblloans l 
                                JOIN tbluser u ON l.driver_id = u.id 
                                WHERE l.status = 'Completed' 
                                ORDER BY l.created_at DESC 
                                LIMIT 5")->fetchAll();

// Get loan statistics
$total_loans = $conn->query("SELECT COUNT(*) FROM tblloans")->fetchColumn();
$active_loans = $conn->query("SELECT COUNT(*) FROM tblloans WHERE status = 'Approved'")->fetchColumn();
$completed_loans_count = $conn->query("SELECT COUNT(*) FROM tblloans WHERE status = 'Completed'")->fetchColumn();
$total_amount = $conn->query("SELECT SUM(loan_amount) FROM tblloans WHERE status = 'Approved'")->fetchColumn();

// Get recent loans
$recent_loans = $conn->query("SELECT l.*, u.name as driver_name 
                             FROM tblloans l 
                             JOIN tbluser u ON l.driver_id = u.id 
                             ORDER BY l.created_at DESC 
                             LIMIT 5")->fetchAll();

// Get payment statistics
$total_payments = $conn->query("SELECT COUNT(*) FROM tblloan_payments")->fetchColumn();
$total_paid_amount = $conn->query("SELECT SUM(payment_amount) FROM tblloan_payments")->fetchColumn();
$recent_payments = $conn->query("SELECT lp.*, l.loan_number, u.name as driver_name 
                                FROM tblloan_payments lp
                                JOIN tblloans l ON lp.loan_id = l.id
                                JOIN tbluser u ON l.driver_id = u.id
                                ORDER BY lp.payment_date DESC
                                LIMIT 5")->fetchAll();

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
    <title>Loans Management</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .sticky-note {
            transform: rotate(-2deg);
            transition: transform 0.3s ease;
        }

        .sticky-note:hover {
            transform: rotate(0deg);
        }

        .reminder-item {
            border-left: 4px solid transparent;
        }

        .reminder-item.warning {
            border-left-color: #ffc107;
        }

        .reminder-item.danger {
            border-left-color: #dc3545;
        }
    </style>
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
                    <h6 class="font-weight-bolder mb-0">Loans Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search loans...">
                        </div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- User Greeting Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-file-invoice-dollar fa-2x me-3"></i>
                                    <div>
                                        <h4 class="mb-0">Loans Management</h4>
                                        <p class="text-sm text-muted mb-0">Manage driver loans and payments</p>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Sticky Notes -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Loans</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($total_loans); ?></h5>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Active Loans</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($active_loans); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-check-circle text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Completed Loans</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($completed_loans_count); ?></h5>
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
                    <div class="card sticky-note bg-primary-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Active Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_amount, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workflow Steps -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Loan Management Workflow</h5>
                        </div>
                        <div class="card-body">
                            <div class="workflow-steps">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <div class="card bg-primary-subtle h-100">
                                            <div class="card-body text-center">
                                                <div class="icon icon-shape bg-primary shadow text-center rounded-circle mb-3">
                                                    <i class="fas fa-plus text-lg opacity-10"></i>
                                                </div>
                                                <h6 class="mb-1">Create New Loan</h6>
                                                <p class="text-sm mb-2">Add a new loan request</p>
                                                <a href="create_loan.php" class="btn btn-sm btn-primary w-100">
                                                    <i class="fas fa-plus-circle me-2"></i>Create Loan
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-success-subtle h-100">
                                            <div class="card-body text-center">
                                                <div class="icon icon-shape bg-success shadow text-center rounded-circle mb-3">
                                                    <i class="fas fa-check-circle text-lg opacity-10"></i>
                                                </div>
                                                <h6 class="mb-1">Active Loans</h6>
                                                <p class="text-sm mb-2">Review and process pending loans</p>
                                                <a href="unconfirmed_loans.php" class="btn btn-sm btn-success w-100">
                                                    <i class="fas fa-tasks me-2"></i>Process Loans
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-warning-subtle h-100">
                                            <div class="card-body text-center">
                                                <div class="icon icon-shape bg-warning shadow text-center rounded-circle mb-3">
                                                    <i class="fas fa-money-bill-wave text-lg opacity-10"></i>
                                                </div>
                                                <h6 class="mb-1">Update Loan Payment</h6>
                                                <p class="text-sm mb-2">Record and manage loan payments</p>
                                                <a href="active_loans.php" class="btn btn-sm btn-warning w-100">
                                                    <i class="fas fa-money-bill-wave me-2"></i>Update Payment
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-info-subtle h-100">
                                            <div class="card-body text-center">
                                                <div class="icon icon-shape bg-info shadow text-center rounded-circle mb-3">
                                                    <i class="fas fa-check-double text-lg opacity-10"></i>
                                                </div>
                                                <h6 class="mb-1">Completed Loans</h6>
                                                <p class="text-sm mb-2">View all completed loans</p>
                                                <a href="completed_loans.php" class="btn btn-sm btn-info w-100">
                                                    <i class="fas fa-check-circle me-2"></i>View Completed
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Loans and Unconfirmed Loans -->
            <div class="row mt-4">
                <!-- Recent Loans -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recently Completed Loans</h5>
                            <div>
                                <a href="completed_loans.php" class="btn btn-sm btn-outline-info me-2">
                                    <i class="fas fa-list me-1"></i>View All
                                </a>
                                <a href="loan_reports.php" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-chart-bar me-1"></i>Reports
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($completed_loans)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No completed loans found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Loan #</th>
                                                <th>Driver</th>
                                                <th>Amount</th>
                                                <th>Completed Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($completed_loans as $loan): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($loan['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($loan['last_payment_date'])); ?></td>
                                                    <td>
                                                        <a href="view_loan.php?id=<?php echo $loan['id']; ?>" class="btn btn-sm btn-info">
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

                <!-- Processing Loans -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Payment Overview</h5>
                            <a href="payment_reports.php" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-chart-line me-1"></i>Reports
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0">Total Payments</h6>
                                    <span class="badge bg-info"><?php echo number_format($total_payments); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">Total Amount Paid</h6>
                                    <span class="badge bg-success">$<?php echo number_format($total_paid_amount, 2); ?></span>
                                </div>
                            </div>

                            <h6 class="mb-3">Recent Payments</h6>
                            <?php if (empty($recent_payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No recent payments found.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_payments as $payment): ?>
                                        <div class="list-group-item px-0">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($payment['loan_number']); ?></h6>
                                                    <p class="mb-0 text-sm"><?php echo htmlspecialchars($payment['driver_name']); ?></p>
                                                </div>
                                                <div class="text-end">
                                                    <p class="mb-0 font-weight-bold">$<?php echo number_format($payment['payment_amount'], 2); ?></p>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></small>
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

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>