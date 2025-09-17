<?php
session_start();
include '../includes/header_includes.php';
include '../includes/sidenav.php';
require_once '../config/db_connect.php';

// Get filter type and date range from GET
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Build query for expenses with filters
$where = [];
$params = [];
if ($type_filter === 'personal' || $type_filter === 'business') {
    $where[] = 'expense_type = ?';
    $params[] = $type_filter;
}
if ($start_date) {
    $where[] = 'expense_date >= ?';
    $params[] = $start_date;
}
if ($end_date) {
    $where[] = 'expense_date <= ?';
    $params[] = $end_date;
}
$where_clause = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$sql = "SELECT * FROM tblexpenses $where_clause ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary values
$total = array_sum(array_column($expenses, 'amount'));
$personal = array_sum(array_map(function ($e) {
    return $e['expense_type'] === 'personal' ? $e['amount'] : 0;
}, $expenses));
$business = array_sum(array_map(function ($e) {
    return $e['expense_type'] === 'business' ? $e['amount'] : 0;
}, $expenses));
?>
<main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <div class="container-fluid py-4">
        <a href="expenses.php" class="btn btn-outline-primary mb-4"><i class="fas fa-arrow-left me-2"></i>Back to Add Expense</a>
        <!-- Filter by Type and Date -->
        <form method="GET" class="mb-4">
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label for="type" class="form-label mb-0">Type:</label>
                    <select name="type" id="type" class="form-select">
                        <option value="" <?php if ($type_filter === '') echo 'selected'; ?>>All</option>
                        <option value="personal" <?php if ($type_filter === 'personal') echo 'selected'; ?>>Personal</option>
                        <option value="business" <?php if ($type_filter === 'business') echo 'selected'; ?>>Business</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label for="start_date" class="form-label mb-0">Start Date:</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="col-auto">
                    <label for="end_date" class="form-label mb-0">End Date:</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="expenses_list.php" class="btn btn-secondary ms-2">Reset</a>
                </div>
            </div>
        </form>
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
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
            <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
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
            <div class="col-xl-4 col-sm-6">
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
        </div>
        <div class="card mt-2">
            <div class="card-header pb-0">
                <h6>All Personal & Business Expenses</h6>
            </div>
            <div class="card-body px-0 pt-0 pb-2">
                <div class="table-responsive p-0">
                    <table class="table align-items-center mb-0">
                        <thead>
                            <tr>
                                <th>Expense Name</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Type</th>
                                <th>Unique ID</th>
                                <th>Payment</th>
                                <th>Description</th>
                                <th>Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expenses as $expense): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($expense['expense_name']); ?></td>
                                    <td><?php echo htmlspecialchars($expense['expense_date']); ?></td>
                                    <td>$<?php echo number_format($expense['amount'], 2); ?></td>
                                    <td><?php echo ucfirst($expense['expense_type']); ?></td>
                                    <td><?php echo htmlspecialchars($expense['unique_id']); ?></td>
                                    <td><?php echo htmlspecialchars($expense['payment']); ?></td>
                                    <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                    <td><?php echo htmlspecialchars($expense['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include '../includes/floating_action_button.php'; ?>
<?php include '../includes/note_notification.php'; ?>