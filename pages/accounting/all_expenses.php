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
// Personal Expenses
$personal_exp_stmt = $conn->prepare("SELECT SUM(amount) as total FROM tblexpenses WHERE expense_type = 'personal'");
$personal_exp_stmt->execute();
$total_personal_expenses = $personal_exp_stmt->fetchColumn() ?? 0;

// Business Expenses
$business_exp_stmt = $conn->prepare("SELECT SUM(amount) as total FROM tblexpenses WHERE expense_type = 'business'");
$business_exp_stmt->execute();
$total_business_expenses = $business_exp_stmt->fetchColumn() ?? 0;

// Grand Total
$total_expenses = $total_personal_expenses + $total_business_expenses;

// Fetch all expenses
$all_expenses_stmt = $conn->prepare("SELECT * FROM tblexpenses ORDER BY expense_date DESC");
$all_expenses_stmt->execute();
$all_expenses = $all_expenses_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">All Expenses</h1>
            <p class="text-gray-600">A complete history of all recorded expenses.</p>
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
            <h3 class="text-lg font-semibold theme-text">Total Personal Expenses</h3>
            <div class="p-3 bg-blue-100 rounded-full"><i class="fas fa-user text-blue-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_personal_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Business Expenses</h3>
            <div class="p-3 bg-green-100 rounded-full"><i class="fas fa-briefcase text-green-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_business_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Grand Total</h3>
            <div class="p-3 bg-indigo-100 rounded-full"><i class="fas fa-coins text-indigo-600 text-xl"></i></div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500"><span>All-time total</span></div>
    </div>
</div>

<!-- All Expenses Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">All Expenses History</h2>
        <a href="export_all_expenses.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-download"></i>
            <span>Export All</span>
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expense Name</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unique ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Account</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($all_expenses)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">No expenses found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($all_expenses as $expense): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo date('m/d/Y', strtotime($expense['expense_date'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($expense['expense_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php $category_class = $expense['expense_type'] === 'business' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'; ?>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $category_class; ?>"><?php echo ucfirst($expense['expense_type']); ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold">$<?php echo number_format($expense['amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($expense['unique_id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($expense['payment']); ?></td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($expense['description'] ?: 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>