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

// Get recent payments
$recent_payments = $conn->query("SELECT lp.*, l.loan_number, u.name as driver_name 
                                FROM tblloan_payments lp
                                JOIN tblloans l ON lp.loan_id = l.id
                                JOIN tbluser u ON l.driver_id = u.id
                                WHERE lp.status = 'Unconfirmed'
                                ORDER BY lp.payment_date DESC, lp.id DESC
                                LIMIT 10")->fetchAll();

// Get confirmed payments for display
$confirmed_payments = $conn->query("SELECT lp.*, l.loan_number, u.name as driver_name 
                                   FROM tblloan_payments lp
                                   JOIN tblloans l ON lp.loan_id = l.id
                                   JOIN tbluser u ON l.driver_id = u.id
                                   WHERE lp.status = 'Confirmed'
                                   ORDER BY lp.payment_date DESC, lp.id DESC
                                   LIMIT 5")->fetchAll();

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
        case 'record_payment':
            $payment_amount = $_POST['payment_amount'];
            $payment_date = $_POST['payment_date'];

            try {
                // Record payment as unconfirmed
                $stmt = $conn->prepare("INSERT INTO tblloan_payments (
                    loan_id, payment_amount, payment_date, status, created_by
                ) VALUES (?, ?, ?, 'Unconfirmed', ?)");
                $stmt->execute([$loan_id, $payment_amount, $payment_date, $admin_id]);

                $_SESSION['success_message'] = "Payment recorded successfully! Please confirm the payment to apply it to the loan.";
            } catch (Exception $e) {
                $_SESSION['error_message'] = "Error recording payment: " . $e->getMessage();
            }
            break;

        case 'confirm_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $conn->beginTransaction();

                // Get payment details
                $stmt = $conn->prepare("SELECT lp.*, l.remaining_balance FROM tblloan_payments lp 
                                       JOIN tblloans l ON lp.loan_id = l.id 
                                       WHERE lp.id = ? AND lp.status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);
                $payment = $stmt->fetch();

                if (!$payment) {
                    throw new Exception("Payment not found or already confirmed");
                }

                // Calculate new remaining balance
                $new_balance = $payment['remaining_balance'] - $payment['payment_amount'];

                // Update loan
                $stmt = $conn->prepare("UPDATE tblloans SET 
                    remaining_balance = ?,
                    last_payment_date = ?,
                    last_payment_amount = ?,
                    status = CASE 
                        WHEN ? <= 0 THEN 'Completed'
                        ELSE status 
                    END
                    WHERE id = ?");
                $stmt->execute([$new_balance, $payment['payment_date'], $payment['payment_amount'], $new_balance, $payment['loan_id']]);

                // Update payment status to confirmed
                $stmt = $conn->prepare("UPDATE tblloan_payments SET status = 'Confirmed' WHERE id = ?");
                $stmt->execute([$payment_id]);

                $conn->commit();
                $_SESSION['success_message'] = "Payment confirmed and applied to loan successfully!";
            } catch (Exception $e) {
                $conn->rollBack();
                $_SESSION['error_message'] = "Error confirming payment: " . $e->getMessage();
            }
            break;

        case 'delete_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $stmt = $conn->prepare("DELETE FROM tblloan_payments WHERE id = ? AND status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);

                $_SESSION['success_message'] = "Payment deleted successfully!";
            } catch (Exception $e) {
                $_SESSION['error_message'] = "Error deleting payment: " . $e->getMessage();
            }
            break;
    }

    header("Location: active_loans.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Active Loans</title>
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
                    <h6 class="font-weight-bolder mb-0">Active Loans</h6>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_remaining, 2); ?></h5>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Avg Weekly Payment</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($avg_weekly_payment, 2); ?></h5>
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
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Select Loan</label>
                                            <select class="form-select" name="loan_id" id="loanSelect" required onchange="updatePaymentInfo()">
                                                <option value="">Choose a loan...</option>
                                                <?php foreach ($active_loans as $loan): ?>
                                                    <option value="<?php echo $loan['id']; ?>"
                                                        data-remaining="<?php echo $loan['remaining_balance']; ?>"
                                                        data-weekly="<?php echo $loan['weekly_payment']; ?>">
                                                        <?php echo htmlspecialchars($loan['loan_number'] . ' - ' . $loan['driver_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Payment Date</label>
                                            <input type="date" class="form-control" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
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

                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="alert alert-info" id="loanInfo" style="display: none;">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>Weekly Payment Due:</strong> $<span id="weeklyPayment">0.00</span>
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

            <!-- Unconfirmed Loan Payments Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Unconfirmed Loan Payments</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_payments)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No unconfirmed payments found.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Loan #</th>
                                                <th>Driver Name</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['loan_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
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
                                                <th>Loan #</th>
                                                <th>Driver Name</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($confirmed_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['loan_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="view_loan.php?id=<?php echo $payment['loan_id']; ?>" class="btn btn-sm btn-info" title="View Loan Details">
                                                                <i class="fas fa-eye"></i> View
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
                <form method="POST" action="">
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
        function updatePaymentInfo() {
            const select = document.getElementById('loanSelect');
            const option = select.options[select.selectedIndex];
            const loanInfo = document.getElementById('loanInfo');
            const paymentInfo = document.getElementById('paymentInfo');
            const weeklyPayment = document.getElementById('weeklyPayment');
            const remainingBalance = document.getElementById('remainingBalance');
            const paymentAmount = document.getElementById('paymentAmount');

            if (select.value) {
                const remaining = parseFloat(option.dataset.remaining);
                const weekly = parseFloat(option.dataset.weekly);

                weeklyPayment.textContent = weekly.toFixed(2);
                remainingBalance.textContent = remaining.toFixed(2);
                paymentAmount.value = weekly.toFixed(2);
                paymentInfo.textContent = `Suggested payment: $${weekly.toFixed(2)}`;
                loanInfo.style.display = 'block';
            } else {
                loanInfo.style.display = 'none';
                paymentInfo.textContent = '';
                paymentAmount.value = '';
            }
        }

        function confirmPayment(paymentId) {
            if (confirm('Are you sure you want to confirm this payment? This will apply it to the loan balance.')) {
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
            const select = document.getElementById('loanSelect');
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