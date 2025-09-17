<?php
require_once '../../config/db_connect.php';

// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_driver = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : '';
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : '';
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Build query with filters
$query = "
    SELECT 
        p.*, 
        s.contract_number, 
        u.name as driver_name 
    FROM lampugnano_payments p
    JOIN lampugnano_shares s ON p.share_id = s.id
    JOIN tbluser u ON s.driver_id = u.id
    WHERE p.status = 'Confirmed'
";
$params = [];
if ($selected_driver) {
    $query .= " AND s.driver_id = ?";
    $params[] = $selected_driver;
}
if ($selected_month) {
    $query .= " AND MONTH(p.payment_date) = ?";
    $params[] = $selected_month;
}
$query .= " AND YEAR(p.payment_date) = ?";
$params[] = $selected_year;

$query .= " ORDER BY p.payment_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$total_payments = count($payments);
$total_paid = 0;
foreach ($payments as $payment) {
    $total_paid += $payment['amount'];
}
$average_payment = $total_payments > 0 ? $total_paid / $total_payments : 0;
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="lampugnano.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Lampugnano
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?php echo number_format($total_paid, 2); ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Paid</div>
        </div>
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?php echo $total_payments; ?></div>
            <div class="text-sm text-green-700 font-semibold">Total Payments</div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?php echo number_format($average_payment, 2); ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Average Payment</div>
        </div>
    </div>

    <!-- Filter Form -->
    <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Driver</label>
            <select name="driver_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Drivers</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>" <?php if ($selected_driver == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
            <select name="month" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php if ($selected_month == $m) echo 'selected'; ?>><?php echo date('F', mktime(0, 0, 0, $m, 1)); ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
            <input type="number" name="year" value="<?php echo $selected_year; ?>" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="flex items-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Apply Filters</span>
            </button>
        </div>
    </form>

    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-file-invoice-dollar text-blue-500"></i> Payment Records
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (count($payments) === 0): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-400">No payment records found for the selected criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">LPAY-<?php echo str_pad($payment['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo date('F j, Y', strtotime($payment['payment_date'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['contract_number']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($payment['amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $payment['status'] === 'Confirmed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                        <?php echo htmlspecialchars($payment['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['notes']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>