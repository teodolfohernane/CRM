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
// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_driver = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : '';
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : '';

// Build query with filters
$query = "
    SELECT s.*, u.name as driver_name, 
           (SELECT COALESCE(SUM(amount), 0) FROM lampugnano_payments WHERE share_id = s.id AND status = 'Confirmed') as total_paid
    FROM lampugnano_shares s 
    JOIN tbluser u ON s.driver_id = u.id 
    WHERE s.status = 'Active'
";
$params = [];
if ($selected_driver) {
    $query .= " AND s.driver_id = ?";
    $params[] = $selected_driver;
}
if ($selected_month) {
    $query .= " AND MONTH(s.created_at) = ?";
    $params[] = $selected_month;
}
$query .= " ORDER BY s.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$shares = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch paid shares
$paid_query = "
    SELECT s.*, u.name as driver_name,
           (SELECT COALESCE(SUM(amount), 0) FROM lampugnano_payments WHERE share_id = s.id AND status = 'Confirmed') as total_paid
    FROM lampugnano_shares s
    JOIN tbluser u ON s.driver_id = u.id
    WHERE s.status = 'Closed'
";
$paid_params = [];
if ($selected_driver) {
    $paid_query .= " AND s.driver_id = ?";
    $paid_params[] = $selected_driver;
}
if ($selected_month) {
    $paid_query .= " AND MONTH(s.created_at) = ?";
    $paid_params[] = $selected_month;
}
$paid_query .= " ORDER BY s.created_at DESC";
$paid_stmt = $conn->prepare($paid_query);
$paid_stmt->execute($paid_params);
$paid_shares = $paid_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$total_shares = count($shares);
$total_principal = 0;
$total_paid = 0;
$total_remaining = 0;
foreach ($shares as &$share) {
    $share['remaining_balance'] = $share['total_payable'] - $share['total_paid'];
    $total_principal += $share['principal'];
    $total_paid += $share['total_paid'];
    $total_remaining += $share['remaining_balance'];
}
unset($share);
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="lampugnano.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Lampugnano
        </a>
    </div>
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?php echo $total_shares; ?></div>
            <div class="text-sm text-green-700 font-semibold">Total Shares</div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?php echo number_format($total_principal, 2); ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Total Principal</div>
        </div>
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?php echo number_format($total_paid, 2); ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Paid</div>
        </div>
        <div class="bg-red-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-red-800 mb-1">$<?php echo number_format($total_remaining, 2); ?></div>
            <div class="text-sm text-red-700 font-semibold">Total Remaining</div>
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
        <div class="flex items-end md:col-span-2">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Apply Filters</span>
            </button>
        </div>
    </form>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-list text-blue-500"></i> All Active Lampugnano Shares
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Type</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Contract/Loan #</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Principal</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Interest %</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Joe's Share</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Terms</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Total Paid</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Remaining</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Weekly Payment</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (count($shares) === 0): ?>
                        <tr>
                            <td colspan="12" class="px-3 py-4 text-center text-gray-400">No active shares found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($shares as $share):
                            $profit = $share['principal'] * ($share['interest'] / 100);
                            $joes_share_value = $profit * ($share['joes_share'] / 100);
                        ?>
                            <tr>
                                <td class="px-3 py-4 text-sm"><?php echo ucfirst(str_replace('_', ' ', $share['share_type'])); ?></td>
                                <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($share['driver_name']); ?>"><?php echo htmlspecialchars($share['driver_name']); ?></td>
                                <td class="px-3 py-4 text-sm truncate max-w-28" title="<?php echo htmlspecialchars($share['contract_number']); ?>"><?php echo htmlspecialchars($share['contract_number']); ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['principal'], 2); ?></td>
                                <td class="px-3 py-4 text-sm"><?php echo number_format($share['interest'], 2); ?>%</td>
                                <td class="px-3 py-4 text-sm font-medium text-blue-700">$<?php echo number_format($joes_share_value, 2); ?></td>
                                <td class="px-3 py-4 text-sm"><?php echo $share['terms']; ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['total_paid'], 2); ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['remaining_balance'], 2); ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['weekly_payment'], 2); ?></td>
                                <td class="px-3 py-4 text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800"><?php echo $share['status']; ?></span>
                                </td>
                                <td class="px-3 py-4 text-sm text-right space-x-2">
                                    <a href="view_lampugnano_share.php?id=<?php echo $share['id']; ?>" class="text-blue-600 hover:text-blue-900 text-xs">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- All Paid Lampugnano Shares -->
    <div class="bg-white rounded-2xl shadow-xl p-8 mt-8">
        <h2 class="text-2xl font-bold text-green-800 mb-6 flex items-center gap-2">
            <i class="fas fa-check-circle text-green-500"></i> All Paid Lampugnano Shares
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Type</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Contract/Loan #</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Principal</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Interest %</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Joe's Share</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Terms</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Total Paid</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Weekly Payment</th>
                        <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                        <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (count($paid_shares) === 0): ?>
                        <tr>
                            <td colspan="11" class="px-3 py-4 text-center text-gray-400">No paid shares found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($paid_shares as $share):
                            $profit = $share['principal'] * ($share['interest'] / 100);
                            $joes_share_value = $profit * ($share['joes_share'] / 100);
                        ?>
                            <tr>
                                <td class="px-3 py-4 text-sm"><?php echo ucfirst(str_replace('_', ' ', $share['share_type'])); ?></td>
                                <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($share['driver_name']); ?>"><?php echo htmlspecialchars($share['driver_name']); ?></td>
                                <td class="px-3 py-4 text-sm truncate max-w-28" title="<?php echo htmlspecialchars($share['contract_number']); ?>"><?php echo htmlspecialchars($share['contract_number']); ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['principal'], 2); ?></td>
                                <td class="px-3 py-4 text-sm"><?php echo number_format($share['interest'], 2); ?>%</td>
                                <td class="px-3 py-4 text-sm font-medium text-blue-700">$<?php echo number_format($joes_share_value, 2); ?></td>
                                <td class="px-3 py-4 text-sm"><?php echo $share['terms']; ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['total_paid'], 2); ?></td>
                                <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['weekly_payment'], 2); ?></td>
                                <td class="px-3 py-4 text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Paid</span>
                                </td>
                                <td class="px-3 py-4 text-sm text-right space-x-2">
                                    <a href="view_lampugnano_share.php?id=<?php echo $share['id']; ?>" class="text-blue-600 hover:text-blue-900 text-xs">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>