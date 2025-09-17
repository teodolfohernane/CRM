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
$name_filter = isset($_GET['driver_id']) ? trim($_GET['driver_id']) : '';
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';
$month_filter = isset($_GET['month']) ? trim($_GET['month']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Build WHERE clause
$where = "p.status = 'Pending'";
$params = [];
if ($name_filter !== '') {
    $where .= " AND u.id = ?";
    $params[] = $name_filter;
}
if ($date_filter !== '') {
    $where .= " AND DATE(p.created_at) = ?";
    $params[] = $date_filter;
}
if ($month_filter !== '') {
    $where .= " AND DATE_FORMAT(p.created_at, '%Y-%m') = ?";
    $params[] = $month_filter;
}

// Get total count for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM tblpayroll p JOIN tbluser u ON p.driver_id = u.id WHERE $where");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

// Fetch filtered pending payrolls with pagination
$sql = "
    SELECT p.*, u.name as driver_name
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE $where
    ORDER BY p.created_at DESC
    LIMIT $per_page OFFSET $offset
";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$payrolls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary cards (total payrolls, total gross, total additions, total deductions, total net)
$summary_sql = "
    SELECT COUNT(*) as total_payrolls,
           SUM(contract_gross) as total_gross,
           SUM(total_additions) as total_additions,
           SUM(total_deductions) as total_deductions,
           SUM(net_pay) as total_net
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE $where
";
$summary_stmt = $conn->prepare($summary_sql);
$summary_stmt->execute($params);
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

// Get all drivers for filter dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>

<div class="mb-6 flex items-center justify-between">
    <h1 class="text-3xl font-bold theme-text">All Pending Payroll</h1>
    <a href="payroll.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">&larr; Back</a>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Payrolls</div>
        <div class="text-2xl font-bold"><?php echo (int)$summary['total_payrolls']; ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Gross</div>
        <div class="text-2xl font-bold">$<?php echo number_format((float)$summary['total_gross'], 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Additions</div>
        <div class="text-2xl font-bold text-green-700">$<?php echo number_format((float)$summary['total_additions'], 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Deductions</div>
        <div class="text-2xl font-bold text-red-700">$<?php echo number_format((float)$summary['total_deductions'], 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Net Pay</div>
        <div class="text-2xl font-bold text-blue-700">$<?php echo number_format((float)$summary['total_net'], 2); ?></div>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
        <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver Name</label>
        <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
            <option value="">All Drivers</option>
            <?php foreach ($drivers as $driver): ?>
                <option value="<?php echo htmlspecialchars($driver['id']); ?>" <?php if ($name_filter === (string)$driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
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

<!-- Pending Payroll Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th>Driver</th>
                    <th>Contract Gross</th>
                    <th>Additions</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Created Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($payrolls)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-400">No pending payroll entries found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrolls as $entry): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($entry['driver_name']); ?></td>
                            <td>$<?php echo number_format($entry['contract_gross'], 2); ?></td>
                            <td>$<?php echo number_format($entry['total_additions'], 2); ?></td>
                            <td>$<?php echo number_format($entry['total_deductions'], 2); ?></td>
                            <td>$<?php echo number_format($entry['net_pay'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_payroll.php?id=<?php echo $entry['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="edit_payroll.php?id=<?php echo $entry['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <a href="#" class="text-green-600 hover:text-green-900" onclick="confirmPayroll(<?php echo $entry['id']; ?>); return false;">Confirm</a>
                                <a href="#" class="text-red-600 hover:text-red-900" onclick="deletePayroll(<?php echo $entry['id']; ?>); return false;">Delete</a>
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
    function confirmPayroll(id) {
        if (confirm('Are you sure you want to confirm this payroll entry? This action cannot be undone.')) {
            fetch('../process_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=finalize&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not confirm payroll.'));
                    }
                });
        }
    }

    function deletePayroll(id) {
        if (confirm('Are you sure you want to delete this payroll entry? This action cannot be undone.')) {
            fetch('../process_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=delete&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not delete payroll.'));
                    }
                });
        }
    }
</script>
<?php include 'includes/footer.php'; ?>