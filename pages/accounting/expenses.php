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
include 'includes/quote_of_the_day.php';

// Fetch table data
$current_year = date('Y');
$current_month = date('m');

$stmt = $conn->prepare(
    "SELECT * FROM tblexpenses WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? ORDER BY created_at DESC"
);
$stmt->execute([$current_year, $current_month]);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$asset_stmt = $conn->prepare(
    "SELECT * FROM tblasset_transport_expenses WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? ORDER BY created_at DESC"
);
$asset_stmt->execute([$current_year, $current_month]);
$asset_expenses = $asset_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Summary Card Calculations ---
// Personal Expenses
$personal_exp_stmt = $conn->prepare("SELECT SUM(amount) as total FROM tblexpenses WHERE expense_type = 'personal' AND YEAR(created_at) = ? AND MONTH(created_at) = ?");
$personal_exp_stmt->execute([$current_year, $current_month]);
$total_personal_expenses = $personal_exp_stmt->fetchColumn() ?? 0;

// Business Expenses
$business_exp_stmt = $conn->prepare("SELECT SUM(amount) as total FROM tblexpenses WHERE expense_type = 'business' AND YEAR(created_at) = ? AND MONTH(created_at) = ?");
$business_exp_stmt->execute([$current_year, $current_month]);
$total_business_expenses = $business_exp_stmt->fetchColumn() ?? 0;

// Asset Transport Expenses
$asset_transport_exp_stmt = $conn->prepare("SELECT SUM(amount) as total FROM tblasset_transport_expenses WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?");
$asset_transport_exp_stmt->execute([$current_year, $current_month]);
$total_asset_transport_expenses = $asset_transport_exp_stmt->fetchColumn() ?? 0;
?>

<!-- Expenses Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Expenses Management</h1>
            <p class="text-gray-600">Track and manage all your expenses efficiently.</p>
        </div>
        <div class="flex items-center space-x-4">
            <button onclick="openNewExpenseModal()" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-plus"></i>
                <span>Add New Expense</span>
            </button>
            <button onclick="openAssetTransportModal()" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-truck"></i>
                <span>Add Asset Transport</span>
            </button>
        </div>
    </div>
</div>

<!-- Quick Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Personal Expenses Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Personal Expenses</h3>
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-user text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_personal_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500">
            <span>Current month total</span>
        </div>
    </div>

    <!-- Business Expenses Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Business Expenses</h3>
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-briefcase text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_business_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500">
            <span>Current month total</span>
        </div>
    </div>

    <!-- Asset Transport Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Asset Transport</h3>
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-truck text-purple-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?php echo number_format($total_asset_transport_expenses, 2); ?></p>
        <div class="flex items-center text-sm text-gray-500">
            <span>Current month total</span>
        </div>
    </div>
</div>

<!-- Detailed Expenses Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Detailed Expenses - This Month</h2>
        <div class="flex space-x-4">
            <a href="all_expenses.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-list-alt"></i>
                <span>View All</span>
            </a>
            <select id="expenseType" class="rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <option value="all">All Types</option>
                <option value="personal">Personal</option>
                <option value="business">Business</option>
            </select>
            <a href="export_expenses.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-download"></i>
                <span>Export</span>
            </a>
        </div>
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
                <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">
                            No expenses found for this month.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($expenses as $expense): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo date('m/d/Y', strtotime($expense['expense_date'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($expense['expense_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $category_class = $expense['expense_type'] === 'business' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $category_class; ?>">
                                    <?php echo ucfirst($expense['expense_type']); ?>
                                </span>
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

<!-- Asset Transport Expenses Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Asset Transport Expenses - This Month</h2>
        <div class="flex space-x-4">
            <a href="all_asset_transport_expenses.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-list-alt"></i>
                <span>View All</span>
            </a>
            <a href="export_asset_transport_expenses.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-download"></i>
                <span>Export</span>
            </a>
        </div>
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
                <?php if (empty($asset_expenses)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">
                            No asset transport expenses found for this month.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($asset_expenses as $asset_expense): ?>
                <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo date('m/d/Y', strtotime($asset_expense['expense_date'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($asset_expense['vendor']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium"><?php echo htmlspecialchars($asset_expense['expense_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold">$<?php echo number_format($asset_expense['amount'], 2); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap">
                                <?php
                                $status_class = $asset_expense['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $status_class; ?>">
                                    <?php echo ucfirst($asset_expense['status']); ?>
                                </span>
                    </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($asset_expense['unique_id']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm"><?php echo htmlspecialchars($asset_expense['payment_account_number']); ?></td>
                            <td class="px-6 py-4 text-sm"><?php echo htmlspecialchars($asset_expense['description'] ?: 'N/A'); ?></td>
                </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Expense Modal -->
<div id="newExpenseModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-1/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Add New Expense</h3>
            <form id="newExpenseForm">
                <div class="grid grid-cols-2 gap-4">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Expense Name</label>
                        <input type="text" name="expense_name" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Date</label>
                        <input type="date" name="date" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Amount</label>
                        <input type="number" step="0.01" name="amount" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Category</label>
                        <select name="category" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                            <option value="">Select Category</option>
                            <option value="Personal">Personal</option>
                            <option value="Expense">Expense</option>
                        </select>
                </div>
                <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Unique ID</label>
                        <input type="text" name="unique_id" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Payment Account Number</label>
                        <input type="text" name="payment_account_number" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Description (Optional)</label>
                    <textarea name="description" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" rows="3"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeNewExpenseModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Asset Transport Modal -->
<div id="assetTransportModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-10 mx-auto p-5 border w-2/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Add Asset Transport Expense</h3>
            <form id="assetTransportForm">
                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Vendor</label>
                        <input type="text" name="vendor" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Date</label>
                        <input type="date" name="date" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                        <select name="status" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                            <option value="paid">Paid</option>
                            <option value="unpaid">Unpaid</option>
                    </select>
                </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Unique ID</label>
                        <input type="text" name="unique_id" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Payment/Account Number</label>
                        <input type="text" name="payment_account_number" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                </div>

                <hr class="my-4">

                <h4 class="text-md font-semibold text-gray-800 mb-2">Expense Items</h4>
                <div id="expense-items-container">
                    <!-- Dynamic rows will be inserted here -->
                    <div class="grid grid-cols-12 gap-4 items-center mb-2 expense-item-row">
                        <div class="col-span-4">
                            <label class="block text-gray-700 text-sm font-bold">Expense Name</label>
                            <input type="text" name="expense_name[]" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                        </div>
                        <div class="col-span-3">
                            <label class="block text-gray-700 text-sm font-bold">Amount</label>
                            <input type="number" step="0.01" name="amount[]" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                        </div>
                        <div class="col-span-4">
                            <label class="block text-gray-700 text-sm font-bold">Description</label>
                            <textarea name="description[]" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" rows="1"></textarea>
                        </div>
                        <div class="col-span-1 flex items-end">
                            <button type="button" class="text-red-500 hover:text-red-700" onclick="removeExpenseItem(this)"><i class="fas fa-trash"></i></button>
                        </div>
                </div>
                </div>

                <button type="button" id="addExpenseItem" class="mt-2 text-sm text-blue-600 hover:text-blue-800 flex items-center space-x-2">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Another Item</span>
                </button>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeAssetTransportModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Transport Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- JavaScript for interactive features -->
<script>
// Modal handling functions
function openNewExpenseModal() {
    document.getElementById('newExpenseModal').classList.remove('hidden');
}

function closeNewExpenseModal() {
    document.getElementById('newExpenseModal').classList.add('hidden');
}

function openAssetTransportModal() {
    document.getElementById('assetTransportModal').classList.remove('hidden');
}

function closeAssetTransportModal() {
    document.getElementById('assetTransportModal').classList.add('hidden');
}

// Form submission handlers
document.getElementById('newExpenseForm').addEventListener('submit', function(e) {
    e.preventDefault();
        const formData = new FormData(this);

        fetch('../../ajax/add_expense.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    alert('Expense added successfully!');
    closeNewExpenseModal();
                    location.reload(); // Reload to see the new expense
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
});

document.getElementById('assetTransportForm').addEventListener('submit', function(e) {
    e.preventDefault();
        const formData = new FormData(this);

        fetch('../../ajax/add_asset_transport_expense.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(text)
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
    closeAssetTransportModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Submission error:', error);
                alert('An error occurred during submission. Please check the console for details.');
            });
});

// Expense type filter handler
document.getElementById('expenseType').addEventListener('change', function(e) {
    // Add your filtering logic here
    console.log('Selected expense type:', e.target.value);
});

// Edit and delete handlers
function editExpense(id) {
    // Add your edit logic here
    console.log('Editing expense:', id);
}

function deleteExpense(id) {
    if (confirm('Are you sure you want to delete this expense?')) {
        // Add your delete logic here
        console.log('Deleting expense:', id);
    }
}

    // --- Asset Transport Dynamic Rows ---
    document.getElementById('addExpenseItem').addEventListener('click', function() {
        const container = document.getElementById('expense-items-container');
        const newItem = container.firstElementChild.cloneNode(true);

        // Clear the values in the new row
        newItem.querySelector('input[name="expense_name[]"]').value = '';
        newItem.querySelector('input[name="amount[]"]').value = '';
        newItem.querySelector('textarea[name="description[]"]').value = '';

        container.appendChild(newItem);
    });

    function removeExpenseItem(button) {
        const row = button.closest('.expense-item-row');
        // Do not remove the last row
        if (document.querySelectorAll('.expense-item-row').length > 1) {
            row.remove();
        } else {
            alert('You must have at least one expense item.');
        }
    }

// Initialize any additional interactive components
document.addEventListener('DOMContentLoaded', function() {
    // Add your initialization code here
});
</script> 