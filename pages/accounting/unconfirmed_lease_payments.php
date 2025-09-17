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

include __DIR__ . '/../../config/db_connect.php';

// Get filter options
$drivers = $conn->query("SELECT DISTINCT u.id, u.name FROM tbllease_purchase_payments lpp JOIN tbllease_purchases lp ON lpp.lease_id = lp.id LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE lpp.status = 'Unconfirmed' AND u.id IS NOT NULL ORDER BY u.name")->fetchAll(PDO::FETCH_ASSOC);

$selected_driver = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : '';
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : '';

// Build query with filters
$query = "SELECT lpp.*, lp.contract_number, u.name as driver_name FROM tbllease_purchase_payments lpp JOIN tbllease_purchases lp ON lpp.lease_id = lp.id LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE lpp.status = 'Unconfirmed'";
$params = [];
if ($selected_driver) {
    $query .= " AND u.id = ?";
    $params[] = $selected_driver;
}
if ($selected_month) {
    $query .= " AND MONTH(lpp.payment_date) = ?";
    $params[] = $selected_month;
}
$query .= " ORDER BY lpp.payment_date DESC, lpp.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary cards data
$total_unconfirmed = count($payments);
$total_amount = 0;
$unique_contracts = [];
$unique_drivers = [];
foreach ($payments as $payment) {
    $total_amount += $payment['amount'];
    $unique_contracts[$payment['lease_id']] = true;
    $unique_drivers[$payment['driver_name']] = true;
}
$num_contracts = count($unique_contracts);
$num_drivers = count($unique_drivers);

$confirm_success = '';
$confirm_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment_id'])) {
    $confirm_id = intval($_POST['confirm_payment_id']);
    try {
        $stmt = $conn->prepare("UPDATE tbllease_purchase_payments SET status = 'Confirmed', confirmed_at = NOW() WHERE id = ?");
        $stmt->execute([$confirm_id]);
        $confirm_success = 'Payment confirmed successfully!';
        // Refresh payments after confirm
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $confirm_error = 'Error confirming payment: ' . $e->getMessage();
    }
}

$delete_success = '';
$delete_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_payment_id'])) {
    $delete_id = intval($_POST['delete_payment_id']);
    try {
        $stmt = $conn->prepare("DELETE FROM tbllease_purchase_payments WHERE id = ?");
        $stmt->execute([$delete_id]);
        $delete_success = 'Payment deleted successfully!';
        // Refresh payments after delete
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $delete_error = 'Error deleting payment: ' . $e->getMessage();
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-4xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="lease-purchase.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Lease & Purchase
        </a>
    </div>
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1"><?= $total_unconfirmed ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Unconfirmed Payments</div>
        </div>
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?= number_format($total_amount, 2) ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Amount</div>
        </div>
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?= $num_contracts ?></div>
            <div class="text-sm text-green-700 font-semibold">Unique Contracts</div>
        </div>
        <div class="bg-red-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-red-800 mb-1"><?= $num_drivers ?></div>
            <div class="text-sm text-red-700 font-semibold">Unique Drivers</div>
        </div>
    </div>
    <!-- Filter Form -->
    <form method="get" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Driver</label>
            <select name="driver_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Drivers</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?= $driver['id'] ?>" <?= $selected_driver == $driver['id'] ? 'selected' : '' ?>><?= htmlspecialchars($driver['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
            <select name="month" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $selected_month == $m ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Apply Filters</span>
            </button>
        </div>
    </form>
    <?php if (!empty($confirm_success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($confirm_success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($confirm_error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($confirm_error) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($delete_success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($delete_success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($delete_error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($delete_error) ?>
        </div>
    <?php endif; ?>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-yellow-500"></i> Unconfirmed Lease Payments
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($payment['contract_number']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($payment['driver_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($payment['payment_date']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?= number_format($payment['amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($payment['description']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="confirm_payment_id" value="<?= $payment['id'] ?>">
                                    <a href="#" class="text-green-600 hover:text-green-900 no-underline" style="text-decoration:none;" onclick="this.closest('form').submit();return false;">Confirm</a>
                                </form>
                                <form method="post" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this payment?');">
                                    <input type="hidden" name="delete_payment_id" value="<?= $payment['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900 bg-transparent border-0 p-0 m-0 cursor-pointer" style="background:none;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($payments) === 0): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-400">No unconfirmed payments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>