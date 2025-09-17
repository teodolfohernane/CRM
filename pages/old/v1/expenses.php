<?php
session_start();
include '../includes/header_includes.php';
include '../includes/sidenav.php';
require_once '../config/db_connect.php';

// Handle form submission for Add Personal or Business Expense
$success_message = $error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['expense_name'])) {
    $expense_name = $_POST['expense_name'];
    $expense_date = $_POST['expense_date'];
    $amount = $_POST['amount'];
    $expense_type = $_POST['expense_type'];
    $unique_id = $_POST['unique_id'];
    $payment = $_POST['payment'];
    $description = $_POST['description'] ?? null;
    try {
        $stmt = $conn->prepare("INSERT INTO tblexpenses (expense_name, expense_date, amount, expense_type, unique_id, payment, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$expense_name, $expense_date, $amount, $expense_type, $unique_id, $payment, $description]);
        $success_message = 'Expense saved successfully!';
    } catch (PDOException $e) {
        $error_message = 'Error saving expense: ' . $e->getMessage();
    }
}
// Handle form submission for Add Asset Transport Expenses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vendor']) && isset($_POST['asset_expense_name'])) {
    $vendor = $_POST['vendor'];
    $asset_date = $_POST['asset_date'];
    $status = $_POST['status'];
    $asset_unique_id = $_POST['asset_unique_id'];
    $payment_account = $_POST['payment_account'];
    $asset_expense_name = $_POST['asset_expense_name'];
    $asset_amount = $_POST['asset_amount'];
    $asset_description = $_POST['asset_description'] ?? null;
    try {
        $stmt = $conn->prepare("INSERT INTO tblasset_transport_expenses (vendor, expense_date, status, unique_id, payment_account_number, expense_name, amount, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$vendor, $asset_date, $status, $asset_unique_id, $payment_account, $asset_expense_name, $asset_amount, $asset_description]);
        $success_message = 'Asset transport expense saved successfully!';
    } catch (PDOException $e) {
        $error_message = 'Error saving asset transport expense: ' . $e->getMessage();
    }
}
// Get current month and year
$currentMonth = date('m');
$currentYear = date('Y');

// Fetch all expenses for summary cards (current month only)
$expenses = $conn->prepare("SELECT * FROM tblexpenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? ORDER BY created_at DESC");
$expenses->execute([$currentMonth, $currentYear]);
$expenses = $expenses->fetchAll(PDO::FETCH_ASSOC);
$total = array_sum(array_column($expenses, 'amount'));
$personal = array_sum(array_map(function ($e) {
    return $e['expense_type'] === 'personal' ? $e['amount'] : 0;
}, $expenses));
$business = array_sum(array_map(function ($e) {
    return $e['expense_type'] === 'business' ? $e['amount'] : 0;
}, $expenses));
// Fetch all asset transport expenses for summary card (current month only)
$asset_stmt = $conn->prepare("SELECT amount FROM tblasset_transport_expenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$asset_stmt->execute([$currentMonth, $currentYear]);
$asset_expenses = $asset_stmt->fetchAll(PDO::FETCH_ASSOC);
$asset_total = array_sum(array_column($asset_expenses, 'amount'));
?>
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <div class="container-fluid py-4">
        <div class="mb-3">
            <h5 class="text-primary">Summary for <?php echo date('F Y'); ?></h5>
        </div>
        <?php if ($success_message): ?>
            <div class="alert alert-success"> <?php echo $success_message; ?> </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger"> <?php echo $error_message; ?> </div>
        <?php endif; ?>
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                <div class="card">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-8">
                                <div class="numbers">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Expenses</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        $<?php echo number_format($total, 2); ?>
                                    </h5>
                                </div>
                            </div>
                            <div class="col-4 text-end">
                                <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                    <i class="fas fa-receipt text-lg opacity-10" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                <div class="card">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-8">
                                <div class="numbers">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Personal Expenses</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        $<?php echo number_format($personal, 2); ?>
                                    </h5>
                                </div>
                            </div>
                            <div class="col-4 text-end">
                                <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                    <i class="fas fa-user text-lg opacity-10" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                <div class="card">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-8">
                                <div class="numbers">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Business Expenses</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        $<?php echo number_format($business, 2); ?>
                                    </h5>
                                </div>
                            </div>
                            <div class="col-4 text-end">
                                <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                    <i class="fas fa-briefcase text-lg opacity-10" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-8">
                                <div class="numbers">
                                    <p class="text-sm mb-0 text-capitalize font-weight-bold">Asset Transport Expenses</p>
                                    <h5 class="font-weight-bolder mb-0">
                                        $<?php echo number_format($asset_total, 2); ?>
                                    </h5>
                                </div>
                            </div>
                            <div class="col-4 text-end">
                                <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                    <i class="fas fa-truck-moving text-lg opacity-10" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Add Personal or Business Expense Form -->
        <div class="card mb-4">
            <div class="card-header pb-0 bg-gradient-primary text-white">
                <h4 class="mb-0">Add Personal or Business Expense</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="" autocomplete="off">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="expense_name" class="form-label">Expense Name</label>
                            <input type="text" class="form-control" id="expense_name" name="expense_name" required>
                        </div>
                        <div class="col-md-3">
                            <label for="expense_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="expense_date" name="expense_date" required>
                        </div>
                        <div class="col-md-3">
                            <label for="amount" class="form-label">Amount</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="amount" name="amount" required>
                        </div>
                        <div class="col-md-4">
                            <label for="expense_type" class="form-label">Expense Type</label>
                            <select class="form-select" id="expense_type" name="expense_type" required>
                                <option value="">Select Type</option>
                                <option value="personal">Personal</option>
                                <option value="business">Business</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="unique_id" class="form-label">Unique ID</label>
                            <input type="text" class="form-control" id="unique_id" name="unique_id" required>
                        </div>
                        <div class="col-md-4">
                            <label for="payment" class="form-label">Payment</label>
                            <input type="text" class="form-control" id="payment" name="payment" required>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description (Optional)</label>
                            <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary">Save Expense</button>
                        <a href="expenses_list.php" class="btn btn-outline-secondary ms-2">View All Expenses</a>
                    </div>
                </form>
            </div>
        </div>
        <!-- Add Asset Transport Expenses Form -->
        <div class="card mb-4">
            <div class="card-header pb-0 bg-gradient-success text-white">
                <h4 class="mb-0">Add Asset Transport Expenses</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="" autocomplete="off">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="vendor" class="form-label">Vendor</label>
                            <input type="text" class="form-control" id="vendor" name="vendor" required>
                        </div>
                        <div class="col-md-3">
                            <label for="asset_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="asset_date" name="asset_date" required>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="paid">Paid</option>
                                <option value="unpaid">Unpaid</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="asset_unique_id" class="form-label">Unique ID</label>
                            <input type="text" class="form-control" id="asset_unique_id" name="asset_unique_id" required>
                        </div>
                        <div class="col-md-4">
                            <label for="payment_account" class="form-label">Payment Account Number</label>
                            <input type="text" class="form-control" id="payment_account" name="payment_account" required>
                        </div>
                        <div class="col-md-4">
                            <label for="asset_expense_name" class="form-label">Expense Name</label>
                            <input type="text" class="form-control" id="asset_expense_name" name="asset_expense_name" required>
                        </div>
                        <div class="col-md-4">
                            <label for="asset_amount" class="form-label">Amount</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="asset_amount" name="asset_amount" required>
                        </div>
                        <div class="col-12">
                            <label for="asset_description" class="form-label">Description</label>
                            <textarea class="form-control" id="asset_description" name="asset_description" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-success">Save Asset Expense</button>
                        <a href="asset_expenses_list.php" class="btn btn-outline-secondary ms-2">View All Asset Expenses</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
<?php include '../includes/floating_action_button.php'; ?>
<?php include '../includes/note_notification.php'; ?>