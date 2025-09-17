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

// Get active lease contracts for dropdown
$stmt = $conn->prepare("SELECT lp.*, u.name as driver_name,
                       (SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = lp.id AND status = 'Confirmed') as total_paid
                       FROM tbllease_purchases lp
                       LEFT JOIN tbluser u ON lp.driver_id = u.id
                       WHERE lp.status = 'Active'
                       ORDER BY lp.contract_start_date DESC");
$stmt->execute();
$active_contracts = $stmt->fetchAll();

// Get contract details for summary (if contract_id is provided)
$selected_contract = null;
if (isset($_GET['contract_id']) && !empty($_GET['contract_id'])) {
    $contract_id = intval($_GET['contract_id']);
    $stmt = $conn->prepare("SELECT lp.*, u.name as driver_name,
                           (SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = lp.id AND status = 'Confirmed') as total_paid
                           FROM tbllease_purchases lp
                           LEFT JOIN tbluser u ON lp.driver_id = u.id
                           WHERE lp.id = ? AND lp.status = 'Active'");
    $stmt->execute([$contract_id]);
    $selected_contract = $stmt->fetch();
}

// Get unconfirmed payments
$unconfirmed_payments = $conn->query("SELECT lpp.*, lp.contract_number, u.name as driver_name 
                                     FROM tbllease_purchase_payments lpp
                                     JOIN tbllease_purchases lp ON lpp.lease_id = lp.id
                                     JOIN tbluser u ON lp.driver_id = u.id
                                     WHERE lpp.status = 'Unconfirmed'
                                     ORDER BY lpp.payment_date DESC, lpp.id DESC
                                     LIMIT 10")->fetchAll();

// Get confirmed payments for display
$confirmed_payments = $conn->query("SELECT lpp.*, lp.contract_number, u.name as driver_name 
                                   FROM tbllease_purchase_payments lpp
                                   JOIN tbllease_purchases lp ON lpp.lease_id = lp.id
                                   JOIN tbluser u ON lp.driver_id = u.id
                                   WHERE lpp.status = 'Confirmed'
                                   ORDER BY lpp.payment_date DESC, lpp.id DESC
                                   LIMIT 5")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contract_id = intval($_POST['contract_id']);
    $payment_date = $_POST['payment_date'];
    $payment_amount = floatval($_POST['payment_amount']);
    $notes = trim($_POST['notes'] ?? '');

    // Validate required fields
    $errors = [];
    if ($contract_id <= 0) $errors[] = "Please select a contract";
    if (empty($payment_date)) $errors[] = "Payment date is required";
    if ($payment_amount <= 0) $errors[] = "Payment amount must be greater than 0";

    if (empty($errors)) {
        try {
            // Record payment as unconfirmed
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_payments (
                lease_id, payment_date, amount, description, status, created_by
            ) VALUES (?, ?, ?, ?, 'Unconfirmed', ?)");
            $stmt->execute([$contract_id, $payment_date, $payment_amount, $notes, $admin_id]);

            $_SESSION['success_message'] = "Payment recorded successfully! Please confirm the payment to apply it to the contract.";
            header("Location: add_lease_payment.php");
            exit();
        } catch (Exception $e) {
            $errors[] = "Error recording payment: " . $e->getMessage();
        }
    }
}

// Handle payment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'confirm_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $conn->beginTransaction();

                // Get payment details
                $stmt = $conn->prepare("SELECT lpp.*, lp.contract_amount, 
                                       (SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = lp.id AND status = 'Confirmed') as total_paid
                                       FROM tbllease_purchase_payments lpp 
                                       JOIN tbllease_purchases lp ON lpp.lease_id = lp.id 
                                       WHERE lpp.id = ? AND lpp.status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);
                $payment = $stmt->fetch();

                if (!$payment) {
                    throw new Exception("Payment not found or already confirmed");
                }

                // Update payment status to confirmed
                $stmt = $conn->prepare("UPDATE tbllease_purchase_payments SET status = 'Confirmed' WHERE id = ?");
                $stmt->execute([$payment_id]);

                $conn->commit();
                $_SESSION['success_message'] = "Payment confirmed and applied to contract successfully!";
            } catch (Exception $e) {
                $conn->rollBack();
                $_SESSION['error_message'] = "Error confirming payment: " . $e->getMessage();
            }
            break;

        case 'delete_payment':
            $payment_id = $_POST['payment_id'];

            try {
                $stmt = $conn->prepare("DELETE FROM tbllease_purchase_payments WHERE id = ? AND status = 'Unconfirmed'");
                $stmt->execute([$payment_id]);

                $_SESSION['success_message'] = "Payment deleted successfully!";
            } catch (Exception $e) {
                $_SESSION['error_message'] = "Error deleting payment: " . $e->getMessage();
            }
            break;
    }

    header("Location: add_lease_payment.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add Lease Payment</title>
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
                    <h6 class="font-weight-bolder mb-0">Add Lease Payment</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="lease_purchase.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Lease Management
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

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Contract Summary Cards (if contract is selected) -->
            <?php if ($selected_contract): ?>
                <div class="row mb-4">
                    <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                        <div class="card sticky-note bg-primary-subtle shadow-sm">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-8">
                                        <div class="numbers">
                                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Contract Amount</p>
                                            <h5 class="font-weight-bolder">$<?php echo number_format($selected_contract['contract_amount'], 2); ?></h5>
                                        </div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                            <i class="fas fa-file-contract text-lg opacity-10"></i>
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
                                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid</p>
                                            <h5 class="font-weight-bolder">$<?php echo number_format($selected_contract['total_paid'] ?? 0, 2); ?></h5>
                                        </div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="icon icon-shape bg-success shadow text-center rounded-circle">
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
                                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Remaining Balance</p>
                                            <h5 class="font-weight-bolder">$<?php
                                                                            $remaining = $selected_contract['contract_amount'] - ($selected_contract['total_paid'] ?? 0);
                                                                            echo number_format($remaining, 2);
                                                                            ?></h5>
                                        </div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                            <i class="fas fa-balance-scale text-lg opacity-10"></i>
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
                                            <p class="text-sm mb-0 text-uppercase font-weight-bold">Payment Progress</p>
                                            <h5 class="font-weight-bolder"><?php
                                                                            $percentage = ($selected_contract['total_paid'] ?? 0) / $selected_contract['contract_amount'] * 100;
                                                                            echo number_format($percentage, 1) . '%';
                                                                            ?></h5>
                                        </div>
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                            <i class="fas fa-chart-line text-lg opacity-10"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contract Details Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Contract Details</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Contract Number:</strong> <?php echo htmlspecialchars($selected_contract['contract_number']); ?></p>
                                        <p><strong>Driver:</strong> <?php echo htmlspecialchars($selected_contract['driver_name']); ?></p>
                                        <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($selected_contract['make'] . ' ' . $selected_contract['model']); ?></p>
                                        <p><strong>VIN:</strong> <?php echo htmlspecialchars($selected_contract['vin_number']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($selected_contract['contract_start_date'])); ?></p>
                                        <p><strong>End Date:</strong> <?php echo date('M d, Y', strtotime($selected_contract['contract_end_date'])); ?></p>
                                        <p><strong>Equipment Value:</strong> $<?php echo number_format($selected_contract['equipment_value'], 2); ?></p>
                                        <p><strong>Status:</strong> <span class="badge bg-success"><?php echo $selected_contract['status']; ?></span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Payment Form -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Record Payment</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="paymentForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="contract_id" class="form-label">Select Contract</label>
                                        <select class="form-select" id="contract_id" name="contract_id" required onchange="updateContractSummary()">
                                            <option value="">Choose a contract...</option>
                                            <?php foreach ($active_contracts as $contract): ?>
                                                <option value="<?php echo $contract['id']; ?>"
                                                    <?php echo (isset($_POST['contract_id']) && $_POST['contract_id'] == $contract['id']) ||
                                                        (isset($_GET['contract_id']) && $_GET['contract_id'] == $contract['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($contract['contract_number'] . ' - ' . $contract['driver_name'] . ' (' . $contract['make'] . ' ' . $contract['model'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select a contract</div>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label for="payment_date" class="form-label">Payment Date</label>
                                        <input type="date" class="form-control" id="payment_date" name="payment_date" required
                                            value="<?php echo isset($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d'); ?>">
                                        <div class="invalid-feedback">Please enter payment date</div>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label for="payment_amount" class="form-label">Payment Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="payment_amount" name="payment_amount"
                                                step="0.01" min="0.01" required
                                                value="<?php echo isset($_POST['payment_amount']) ? $_POST['payment_amount'] : ''; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <label for="notes" class="form-label">Notes (Optional)</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3"
                                            placeholder="Enter any additional notes about this payment..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Record Payment
                                    </button>
                                    <a href="lease_purchase.php" class="btn btn-secondary ms-2">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unconfirmed Lease Payments Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Unconfirmed Lease Payments</h5>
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
                                                <th>Contract #</th>
                                                <th>Driver</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($unconfirmed_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['contract_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['description'] ?? '-'); ?></td>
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
                                                <th>Contract #</th>
                                                <th>Driver</th>
                                                <th>Amount Paid</th>
                                                <th>Payment Date</th>
                                                <th>Notes</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($confirmed_payments as $payment): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($payment['contract_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['description'] ?? '-'); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="view_lease.php?id=<?php echo $payment['lease_id']; ?>" class="btn btn-sm btn-info" title="View Contract Details">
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
        </div>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // Update contract summary when contract is selected
        function updateContractSummary() {
            const contractId = document.getElementById('contract_id').value;
            if (contractId) {
                window.location.href = `add_lease_payment.php?contract_id=${contractId}`;
            }
        }

        // Form validation
        (function() {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Confirm payment function
        function confirmPayment(paymentId) {
            if (confirm('Are you sure you want to confirm this payment? This will apply it to the contract balance.')) {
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

        // Delete payment function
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
    </script>
</body>

</html>