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

// Get active loans
$active_loans = $conn->query("SELECT l.*, u.name as driver_name 
                             FROM tblloans l 
                             JOIN tbluser u ON l.driver_id = u.id 
                             WHERE l.status = 'Active' 
                             ORDER BY l.created_at DESC")->fetchAll();

// Get loan statistics
$total_active = count($active_loans);
$total_amount = array_sum(array_column($active_loans, 'loan_amount'));
$total_remaining = array_sum(array_column($active_loans, 'remaining_balance'));
$avg_weekly_payment = array_sum(array_column($active_loans, 'weekly_payment')) / max($total_active, 1);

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

// Handle loan actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $loan_id = $_POST['loan_id'];

    switch ($_POST['action']) {
        case 'confirm':
            $stmt = $conn->prepare("UPDATE tblloans SET status = 'Approved' WHERE id = ?");
            $stmt->execute([$loan_id]);
            $_SESSION['success_message'] = "Loan has been confirmed and approved.";
            break;

        case 'delete':
            $stmt = $conn->prepare("DELETE FROM tblloans WHERE id = ? AND status = 'Processing'");
            $stmt->execute([$loan_id]);
            $_SESSION['success_message'] = "Loan has been deleted.";
            break;
    }

    header("Location: unconfirmed_loans.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>
        Unconfirmed Loans
    </title>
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
                    <h6 class="font-weight-bolder mb-0">Active Loans</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="loans.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Loans
                        </a>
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
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- User Greeting Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-file-invoice-dollar fa-2x me-3"></i>
                                    <h4 class="mb-0">Active Loans Overview</h4>
                                </div>
                                <a href="create_loan.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus me-2"></i>Create New Loan
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Active Loans</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($total_active); ?></h5>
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
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Avg Weekly Payment</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($avg_weekly_payment, 2); ?></h5>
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
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-primary-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_remaining, 2); ?></h5>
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

            <!-- Active Loans Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Active Loans List</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($active_loans)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No active loans found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Loan #</th>
                                                <th>Driver Name</th>
                                                <th>Amount</th>
                                                <th>Weekly Payment</th>
                                                <th>Remaining Balance</th>
                                                <th>Last Payment</th>
                                                <th>Due Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($active_loans as $loan): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($loan['loan_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($loan['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                                    <td>$<?php echo number_format($loan['weekly_payment'], 2); ?></td>
                                                    <td>$<?php echo number_format($loan['remaining_balance'], 2); ?></td>
                                                    <td>
                                                        <?php if ($loan['last_payment_date']): ?>
                                                            $<?php echo number_format($loan['last_payment_amount'], 2); ?>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?php echo date('M d, Y', strtotime($loan['last_payment_date'])); ?>
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="text-muted">No payments yet</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($loan['repayment_due_date'])); ?></td>
                                                    <td>
                                                        <a href="view_loan.php?id=<?php echo $loan['id']; ?>"
                                                            class="btn btn-sm btn-info">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                        <button type="button"
                                                            class="btn btn-sm btn-danger"
                                                            onclick="deleteLoan(<?php echo $loan['id']; ?>)">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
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

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <!-- Custom JavaScript -->
    <script>
        function confirmLoan(loanId) {
            if (confirm('Are you sure you want to confirm this loan? This will approve it for processing.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="confirm">
                    <input type="hidden" name="loan_id" value="${loanId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteLoan(loanId) {
            if (confirm('Are you sure you want to delete this loan? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="loan_id" value="${loanId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>

</html>