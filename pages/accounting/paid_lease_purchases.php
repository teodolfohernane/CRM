<?php
include __DIR__ . '/../../config/db_connect.php';

// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_driver = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : '';
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : '';
// Build query with filters
$query = "SELECT lp.*, u.name as driver_name FROM tbllease_purchases lp LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE 1=1";
$params = [];
if ($selected_driver) {
    $query .= " AND lp.driver_id = ?";
    $params[] = $selected_driver;
}
if ($selected_month) {
    $query .= " AND MONTH(lp.contract_start_date) = ?";
    $params[] = $selected_month;
}
$query .= " ORDER BY lp.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Calculate paid contracts and summary totals
$paid_contracts = [];
$total_contract_amount = 0;
$total_paid = 0;
$unique_drivers = [];
foreach ($contracts as &$contract) {
    $stmt2 = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
    $stmt2->execute([$contract['id']]);
    $paid = $stmt2->fetchColumn();
    $contract['total_paid'] = $paid;
    $contract['remaining_balance'] = $contract['contract_amount'] - $paid;
    if ($contract['remaining_balance'] <= 0) {
        $paid_contracts[] = $contract;
        $total_contract_amount += $contract['contract_amount'];
        $total_paid += $paid;
        $unique_drivers[$contract['driver_name']] = true;
    }
}
unset($contract);
$total_paid_contracts = count($paid_contracts);
$num_unique_drivers = count($unique_drivers);
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="lease-purchase.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Lease & Purchase
        </a>
    </div>
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?= $total_paid_contracts ?></div>
            <div class="text-sm text-green-700 font-semibold">Paid Contracts</div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?= number_format($total_contract_amount, 2) ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Total Contract Amount</div>
        </div>
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?= number_format($total_paid, 2) ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Paid</div>
        </div>
        <div class="bg-red-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-red-800 mb-1"><?= $num_unique_drivers ?></div>
            <div class="text-sm text-red-700 font-semibold">Unique Drivers</div>
        </div>
    </div>
    <!-- Filter Form -->
    <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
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
        <div class="flex items-end md:col-span-2">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Apply Filters</span>
            </button>
        </div>
    </form>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-check text-green-500"></i> Paid Lease & Purchase Contracts
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Paid</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php foreach ($paid_contracts as $contract): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($contract['contract_number']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($contract['driver_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($contract['make'] . ' ' . $contract['model']) ?><br><span class="text-xs text-gray-400">VIN: <?= htmlspecialchars($contract['vin_number']) ?></span></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?= number_format($contract['contract_amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?= number_format($contract['total_paid'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Paid</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_lease_purchase.php?id=<?= $contract['id'] ?>" class="text-blue-600 hover:text-blue-900">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($paid_contracts) === 0): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-400">No paid contracts found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>