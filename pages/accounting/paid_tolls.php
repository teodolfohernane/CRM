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

// Fetch all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_driver = isset($_GET['driver_id']) ? (int)$_GET['driver_id'] : '';
$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : '';
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : '';

// Fetch all paid tolls/violations, filtered by driver and date if selected
$sql = "SELECT t.*, u.name as driver_name,
    CASE 
        WHEN t.paid_by_type = 'admin' THEN a.name 
        WHEN t.paid_by_type = 'accounting' THEN acc.name 
        WHEN t.paid_by_type = 'driver' THEN du.name 
        ELSE NULL 
    END as paid_by_name,
    t.paid_by_type
FROM tbltolls_violations t
LEFT JOIN tbluser u ON t.driver_id = u.id
LEFT JOIN tbladmin a ON t.paid_by = a.id AND t.paid_by_type = 'admin'
LEFT JOIN tbluser acc ON t.paid_by = acc.id AND acc.user_type = 'accounting'
LEFT JOIN tbluser du ON t.paid_by = du.id AND du.user_type = 'driver'
WHERE t.status = 'Paid'";
$params = [];
if ($selected_driver) {
    $sql .= " AND t.driver_id = ?";
    $params[] = $selected_driver;
}
if ($selected_month) {
    $sql .= " AND MONTH(t.paid_at) = ?";
    $params[] = $selected_month;
}
if ($selected_year) {
    $sql .= " AND YEAR(t.paid_at) = ?";
    $params[] = $selected_year;
}
$sql .= " ORDER BY t.paid_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$paid_tolls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$total_paid_tolls = count($paid_tolls);
$total_amount = 0.00;
$unique_drivers = [];
foreach ($paid_tolls as $toll) {
    $total_amount += floatval($toll['total_amount']);
    $unique_drivers[$toll['driver_id']] = true;
}
$total_unique_drivers = count($unique_drivers);
?>
<div class="max-w-6xl mx-auto mt-10">
    <a href="tolls.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Tolls
    </a>
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?php echo $total_paid_tolls; ?></div>
            <div class="text-sm text-green-700 font-semibold">Paid Tolls</div>
        </div>
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?php echo number_format($total_amount, 2); ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Amount</div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1"><?php echo $total_unique_drivers; ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Unique Drivers</div>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-list text-blue-500"></i> Paid Tolls and Violations
        </h2>
        <!-- Filter by Driver and Date -->
        <form method="GET" action="" class="mb-6 flex flex-wrap items-center gap-4">
            <label for="driver_id" class="text-sm font-medium text-gray-700">Filter by Driver:</label>
            <select id="driver_id" name="driver_id" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Drivers</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>" <?php if ($selected_driver == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="month" class="text-sm font-medium text-gray-700">Month:</label>
            <select id="month" name="month" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php if ($selected_month == $m) echo 'selected'; ?>><?php echo date('F', mktime(0, 0, 0, $m, 1)); ?></option>
                <?php endfor; ?>
            </select>
            <label for="year" class="text-sm font-medium text-gray-700">Year:</label>
            <select id="year" name="year" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">All Years</option>
                <?php $currentYear = date('Y');
                for ($y = $currentYear; $y >= $currentYear - 5; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php if ($selected_year == $y) echo 'selected'; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">Filter</button>
        </form>
        <?php if (empty($paid_tolls)): ?>
            <div class="alert alert-info">No paid tolls or violations found.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paid By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php foreach ($paid_tolls as $toll): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['driver_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['invoice_number']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['due_date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['plate_number']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($toll['total_amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['paid_at']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    if ($toll['paid_by_name']) {
                                        echo htmlspecialchars($toll['paid_by_name']) . ' <span class="text-xs text-gray-400">(' . htmlspecialchars(ucfirst($toll['paid_by_type'])) . ')</span>';
                                    } else {
                                        echo '<span class="text-gray-400">Unknown</span>';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>