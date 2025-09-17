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

// Handle filters
$name_filter = isset($_GET['driver_name']) ? trim($_GET['driver_name']) : '';
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';
$month_filter = isset($_GET['month']) ? trim($_GET['month']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build WHERE clause
$where = "l.status = 'Confirmed'";
$params = [];
if ($name_filter !== '') {
    $where .= " AND u.name LIKE ?";
    $params[] = "%$name_filter%";
}
if ($date_filter !== '') {
    $where .= " AND DATE(l.load_date) = ?";
    $params[] = $date_filter;
}
if ($month_filter !== '') {
    $where .= " AND DATE_FORMAT(l.load_date, '%Y-%m') = ?";
    $params[] = $month_filter;
}

// Get total count for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE $where");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

// Fetch filtered confirmed loads with pagination
$sql = "
    SELECT l.*, u.name as driver_name, COALESCE(a.name, acc.name) as confirmed_by_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    LEFT JOIN tbladmin a ON l.confirmed_by = a.id
    LEFT JOIN tbluser acc ON l.confirmed_by = acc.id
    WHERE $where
    ORDER BY l.load_date DESC
    LIMIT $per_page OFFSET $offset
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$confirmed_loads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Exclude Benjamin Dehne and Johnnie Jones from table and summary
$excluded_names = ['benjamin dehne', 'johnnie jones'];
$filtered_loads = array_filter($confirmed_loads, function ($load) use ($excluded_names) {
    $driver_name = strtolower(trim($load['driver_name']));
    return !in_array($driver_name, $excluded_names);
});

// Recalculate summary based on filtered loads
$summary_filtered = [
    'total_loads' => count($filtered_loads),
    'total_loaded_miles' => array_sum(array_column($filtered_loads, 'loaded_miles')),
    'total_rate_amount' => array_sum(array_column($filtered_loads, 'rate_amount')),
];

// Get all drivers for filter dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="mb-6 flex items-center justify-between">
    <h1 class="text-3xl font-bold theme-text">All Confirmed Loads</h1>
    <a href="loads.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">&larr; Back</a>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Loads</div>
        <div class="text-2xl font-bold"><?php echo (int)$summary_filtered['total_loads']; ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Loaded Miles</div>
        <div class="text-2xl font-bold"><?php echo number_format((float)$summary_filtered['total_loaded_miles'], 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Rate Amount</div>
        <div class="text-2xl font-bold">$<?php echo number_format((float)$summary_filtered['total_rate_amount'], 2); ?></div>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
        <label for="driver_name" class="block text-sm font-medium text-gray-700">Driver Name</label>
        <select id="driver_name" name="driver_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
            <option value="">All Drivers</option>
            <?php foreach ($drivers as $driver): ?>
                <option value="<?php echo htmlspecialchars($driver['name']); ?>" <?php if ($name_filter === $driver['name']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="date" class="block text-sm font-medium text-gray-700">Date</label>
        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
    </div>
    <div>
        <label for="month" class="block text-sm font-medium text-gray-700">Month</label>
        <input type="month" id="month" name="month" value="<?php echo htmlspecialchars($month_filter); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
    </div>
    <div class="flex items-end">
        <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 w-full">Filter</button>
    </div>
</form>

<!-- Confirmed Loads Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Load #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Origin</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Destination</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Confirmed By</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($filtered_loads)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-gray-400">No confirmed loads found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filtered_loads as $load): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($load['load_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($load['origin']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($load['destination']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($load['driver_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Confirmed</span></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($load['confirmed_by_name'] ?: 'N/A'); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_load.php?id=<?php echo $load['id']; ?>" class="text-blue-600 hover:text-blue-900">View</a>
                                <button class="text-purple-600 hover:text-purple-900 process-load-btn" data-id="<?php echo $load['id']; ?>">Process</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <!-- Pagination -->
    <div class="mt-6 flex justify-center space-x-2">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?<?php
                        $q = $_GET;
                        $q['page'] = $i;
                        echo http_build_query($q);
                        ?>" class="px-3 py-1 rounded <?php echo $i == $page ? 'theme-primary-bg text-white' : 'bg-gray-200 text-gray-700'; ?> hover:opacity-80">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

<script>
    // Add AJAX handler for Process button (same as in loads.php)
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.process-load-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (confirm('Are you sure you want to process this load?')) {
                    var id = this.getAttribute('data-id');
                    fetch('process_load.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: 'action=process&id=' + encodeURIComponent(id)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(() => alert('An error occurred while processing the load.'));
                }
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>