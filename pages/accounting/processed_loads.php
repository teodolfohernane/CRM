<?php
require_once '../../config/db_connect.php';

// Fetch drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle driver filter
$driver_id = isset($_GET['driver_id']) ? $_GET['driver_id'] : '';
$truck_number = isset($_GET['truck_number']) ? trim($_GET['truck_number']) : '';
$company = isset($_GET['company']) ? trim($_GET['company']) : '';

$where = "WHERE l.status = 'Processed'";
$params = [];
if ($driver_id) {
    $where .= " AND l.driver_id = ?";
    $params[] = $driver_id;
}
if ($truck_number) {
    $where .= " AND l.truck_number LIKE ?";
    $params[] = "%" . $truck_number . "%";
}
if ($company) {
    $where .= " AND l.company LIKE ?";
    $params[] = "%" . $company . "%";
}

// Fetch processed loads
$processed_stmt = $conn->prepare("
    SELECT l.*, u.name as driver_name, 
           COALESCE(a.name, acc.name) as confirmed_by_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    LEFT JOIN tbladmin a ON l.confirmed_by = a.id
    LEFT JOIN tbluser acc ON l.confirmed_by = acc.id
    $where
    ORDER BY l.load_date DESC
");
$processed_stmt->execute($params);
$processed_loads = $processed_stmt->fetchAll(PDO::FETCH_ASSOC);

// Weekly totals per driver
$weekly_stmt = $conn->prepare("
    SELECT u.name as driver_name,
           YEAR(l.load_date) as year,
           WEEK(l.load_date, 1) as week,
           SUM(l.rate_amount) as total_amount
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    $where
    GROUP BY u.name, year, week
    ORDER BY year DESC, week DESC, u.name
");
$weekly_stmt->execute($params);
$weekly_totals = $weekly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary stats
$summary_stmt = $conn->prepare("
    SELECT COUNT(*) as total_loads, 
           SUM(l.rate_amount) as total_amount, 
           COUNT(DISTINCT l.driver_id) as unique_drivers
    FROM tblloads l
    $where
");
$summary_stmt->execute($params);
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="mb-4">
    <a href="loads.php" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
        <i class="fas fa-arrow-left"></i>
        <span>Back</span>
    </a>
</div>

<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Processed Loads</h1>
    <p class="text-gray-600">All loads that have been marked as processed.</p>
</div>

<!-- Driver Filter Form -->
<div class="mb-6">
    <form method="get" class="flex flex-wrap items-end gap-4">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
                <option value="">All Drivers</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>" <?php if ($driver_id == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="truck_number" class="block text-sm font-medium text-gray-700">Truck Number</label>
            <input type="text" id="truck_number" name="truck_number" value="<?php echo htmlspecialchars($truck_number); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" placeholder="e.g., 123">
        </div>
        <div>
            <label for="company" class="block text-sm font-medium text-gray-700">Company</label>
            <input type="text" id="company" name="company" value="<?php echo htmlspecialchars($company); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" placeholder="e.g., Company Inc.">
        </div>
        <div class="pt-2 flex items-center gap-2">
            <button type="submit" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Filter</span>
            </button>
            <?php if ($driver_id || $truck_number || $company): ?>
                <a href="processed_loads.php" class="inline-flex items-center px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-700" title="Reset filter">
                    <span style="font-size:1.2em;line-height:1;">&times;</span>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Summary Card -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold theme-text"><?php echo (int)$summary['total_loads']; ?></div>
        <div class="text-gray-500">Total Loads</div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold theme-text">$<?php echo number_format($summary['total_amount'], 2); ?></div>
        <div class="text-gray-500">Total Amount</div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold theme-text"><?php echo (int)$summary['unique_drivers']; ?></div>
        <div class="text-gray-500">Unique Drivers</div>
    </div>
</div>

<!-- Processed Loads Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">All Processed Loads</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Load #</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Origin</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Rate Amount</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Confirmed By</th>
                    <th class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($processed_loads)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-gray-400">No processed loads found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($processed_loads as $load): ?>
                        <tr>
                            <td class="px-3 py-4 text-sm"><?php echo htmlspecialchars($load['load_number']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-32" title="<?php echo htmlspecialchars($load['origin']); ?>"><?php echo htmlspecialchars($load['origin']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($load['driver_name']); ?>"><?php echo htmlspecialchars($load['driver_name']); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($load['rate_amount'] ?? 0, 2); ?></td>
                            <td class="px-3 py-4 text-sm"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">Processed</span></td>
                            <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($load['confirmed_by_name'] ?: 'N/A'); ?>"><?php echo htmlspecialchars($load['confirmed_by_name'] ?: 'N/A'); ?></td>
                            <td class="px-3 py-4 text-sm text-center">
                                <div class="flex justify-center">
                                    <a href="view_load.php?id=<?php echo $load['id']; ?>" class="text-blue-600 hover:text-blue-900 text-xs px-2 py-1 rounded hover:bg-blue-50">View</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Weekly Totals per Driver -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Weekly Totals per Driver</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Year</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Week #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($weekly_totals)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-gray-400">No data found for selected range.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($weekly_totals as $row): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['driver_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['year']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['week']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($row['total_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>