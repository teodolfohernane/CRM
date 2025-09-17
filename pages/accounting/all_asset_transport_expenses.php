<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

require_once '../../config/db_connect.php';
include 'includes/header.php';

// --- Summary Card Calculations (All Time) ---
$all_time_stmt = $conn->prepare("
    SELECT
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'unpaid' THEN amount ELSE 0 END) as total_unpaid,
        SUM(amount) as grand_total
    FROM tblasset_transport_expenses
");
$all_time_stmt->execute();
$all_time_summary = $all_time_stmt->fetch(PDO::FETCH_ASSOC);

// Fetch all asset transport expenses
$all_asset_expenses_stmt = $conn->prepare("SELECT * FROM tblasset_transport_expenses ORDER BY expense_date DESC");
$all_asset_expenses_stmt->execute();
$all_asset_expenses = $all_asset_expenses_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">All Asset Transport Expenses</h1>
            <p class="text-gray-600">A complete history of all recorded asset transport expenses.</p>
        </div>
        <a href="expenses.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Monthly View</span>
        </a>
    </div>
</div>

<!-- Quick Stats Cards (All Time) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Paid</h3>
            <div class="p-3 bg-green-100 rounded-full"><i class="fas fa-check-circle text-green-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($all_time_summary['total_paid'] ?? 0, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Unpaid</h3>
            <div class="p-3 bg-yellow-100 rounded-full"><i class="fas fa-clock text-yellow-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($all_time_summary['total_unpaid'] ?? 0, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Grand Total</h3>
            <div class="p-3 bg-indigo-100 rounded-full"><i class="fas fa-coins text-indigo-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($all_time_summary['grand_total'] ?? 0, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
</div>

<!-- All Asset Transport Expenses Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">All Asset Transport Expenses History</h2>
        <a href="export_all_asset_transport_expenses.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-download"></i>
            <span>Export All</span>
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vendor</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expense Name</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unique ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Account</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($all_asset_expenses)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">No asset transport expenses found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($all_asset_expenses as $expense): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo date('m/d/Y', strtotime($expense['expense_date'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($expense['vendor']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($expense['expense_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold">$<?php echo number_format($expense['amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php $status_class = $expense['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $status_class; ?>"><?php echo ucfirst($expense['status']); ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($expense['unique_id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($expense['payment_account_number']); ?></td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($expense['description'] ?: 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>