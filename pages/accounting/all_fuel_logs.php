<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

require_once '../../config/db_connect.php';
include 'includes/header.php';

// Fetch all drivers for filter dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Get filter values
$filter_driver = $_GET['driver_id'] ?? '';
$filter_month = $_GET['month'] ?? '';

// Build query
$where = [];
$params = [];
if ($filter_driver) {
    $where[] = 'f.driver_id = ?';
    $params[] = $filter_driver;
}
if ($filter_month) {
    $where[] = 'DATE_FORMAT(f.fuel_date, "%Y-%m") = ?';
    $params[] = $filter_month;
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $conn->prepare("SELECT f.*, u.name as driver_name FROM tblfuel_logs f LEFT JOIN tbluser u ON f.driver_id = u.id $where_sql ORDER BY f.fuel_date DESC, f.id DESC");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary cards
$total_gallons = 0;
$total_cost = 0;
foreach ($logs as $log) {
    $total_gallons += floatval($log['gallons']);
    $total_cost += floatval($log['gallons']) * floatval($log['cost_per_gallon']);
}
?>
<div class="max-w-5xl mx-auto mt-10">
    <a href="fuel.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Fuel
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8 mb-8">
        <h2 class="text-3xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-gas-pump text-blue-500"></i> All Fuel Logs
        </h2>
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-blue-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Total Gallons</div>
                <div class="text-2xl font-bold text-blue-700"><?php echo number_format($total_gallons, 2); ?></div>
            </div>
            <div class="bg-green-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Total Cost</div>
                <div class="text-2xl font-bold text-green-700">$<?php echo number_format($total_cost, 2); ?></div>
            </div>
            <div class="bg-yellow-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1"># of Logs</div>
                <div class="text-2xl font-bold text-yellow-700"><?php echo count($logs); ?></div>
            </div>
        </div>
        <!-- Filters -->
        <form method="get" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
                <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                    <option value="">All Drivers</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?php echo $driver['id']; ?>" <?php if ($filter_driver == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
                <input type="month" id="month" name="month" value="<?php echo htmlspecialchars($filter_month); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
            </div>
            <div class="flex items-end">
                <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-filter"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gallons</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Cost</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">File</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-gray-400">No fuel logs found.</td>
                        </tr>
                        <?php else: foreach ($logs as $log): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($log['driver_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($log['truck_id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($log['fuel_date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($log['gallons']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($log['gallons'] * $log['cost_per_gallon'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"><?php if ($log['receipt_path']): ?><a href="../../<?php echo htmlspecialchars($log['receipt_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-900">File</a><?php endif; ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button class="text-blue-600 hover:text-blue-900 mr-2" onclick="window.location.href='view_fuel_log.php?id=<?php echo $log['id']; ?>'">View</button>
                                    <button class="text-yellow-600 hover:text-yellow-900 mr-2" onclick="editFuelLog(<?php echo $log['id']; ?>)">Edit</button>
                                    <button class="text-red-600 hover:text-red-900" onclick="deleteFuelLog(<?php echo $log['id']; ?>)">Delete</button>
                                </td>
                            </tr>
                    <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>