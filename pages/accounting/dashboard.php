<?php include 'includes/header.php'; ?>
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

include 'includes/header.php';
include 'includes/quote_of_the_day.php';
$name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : '';
require_once '../../config/db_connect.php';

// 1. Total Revenue (from processed loads), excluding Benjamin Dehne and Johnnie Jones
$revenue_stmt = $conn->query("SELECT l.rate_amount, u.name as driver_name FROM tblloads l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.status = 'Processed'");
$revenue_rows = $revenue_stmt->fetchAll(PDO::FETCH_ASSOC);
$excluded_names = ['benjamin dehne', 'johnnie jones'];
$total_revenue = 0.00;
foreach ($revenue_rows as $row) {
    $driver_name = strtolower(trim($row['driver_name']));
    if (!in_array($driver_name, $excluded_names)) {
        $total_revenue += floatval($row['rate_amount']);
    }
}

// 2. Active Loads
$active_loads_stmt = $conn->query("SELECT COUNT(*) FROM tblloads WHERE status = 'Pending' OR status = 'Confirmed'");
$active_loads = $active_loads_stmt->fetchColumn();
$pending_loads_stmt = $conn->query("SELECT COUNT(*) FROM tblloads WHERE status = 'Pending'");
$pending_loads = $pending_loads_stmt->fetchColumn();

// 3. Active Drivers
$drivers_stmt = $conn->query("SELECT COUNT(*) FROM tbluser WHERE user_type = 'driver' AND status = 'active'");
$active_drivers = $drivers_stmt->fetchColumn();

// 4. Monthly Expenses (breakdown)
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
// Personal
$exp_personal_stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE expense_type = 'personal' AND expense_date >= ? AND expense_date <= ?");
$exp_personal_stmt->execute([$month_start, $month_end]);
$exp_personal = $exp_personal_stmt->fetchColumn();
$exp_personal = $exp_personal ? floatval($exp_personal) : 0.00;
// Business
$exp_business_stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE expense_type = 'business' AND expense_date >= ? AND expense_date <= ?");
$exp_business_stmt->execute([$month_start, $month_end]);
$exp_business = $exp_business_stmt->fetchColumn();
$exp_business = $exp_business ? floatval($exp_business) : 0.00;
// Asset Transport
$exp_asset_stmt = $conn->prepare("SELECT SUM(amount) FROM tblasset_transport_expenses WHERE expense_date >= ? AND expense_date <= ?");
$exp_asset_stmt->execute([$month_start, $month_end]);
$exp_asset = $exp_asset_stmt->fetchColumn();
$exp_asset = $exp_asset ? floatval($exp_asset) : 0.00;
// Total
$monthly_expenses = $exp_personal + $exp_business + $exp_asset;

// 5. Recent Activity (last 5 processed loads, last 5 expenses from both tables)
$recent_loads = $conn->query("SELECT load_number, driver_id, load_date FROM tblloads WHERE status = 'Processed' ORDER BY load_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_expenses1 = $conn->query("SELECT expense_name as name, amount, expense_date as date, 'General' as type FROM tblexpenses ORDER BY expense_date DESC, id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_expenses2 = $conn->query("SELECT expense_name as name, amount, expense_date as date, 'Asset Transport' as type FROM tblasset_transport_expenses ORDER BY expense_date DESC, id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_payroll = $conn->query("SELECT 'Payroll' as name, net_pay as amount, settlement_week as date, 'Payroll' as type FROM tblpayroll WHERE status = 'Finalized' ORDER BY settlement_week DESC, id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_activities = array_merge($recent_expenses1, $recent_expenses2, $recent_payroll);
usort($recent_activities, function ($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});
$recent_activities = array_slice($recent_activities, 0, 5);

// Fetch active reminders for the current user, limited to 3
$user_id = $_SESSION['user_id'];
$reminders_stmt = $conn->prepare(
    "SELECT * FROM tblreminders WHERE recipient_id = ? AND status = 'pending' ORDER BY reminder_datetime ASC LIMIT 3"
);
$reminders_stmt->execute([$user_id]);
$reminders = $reminders_stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Dashboard Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Dashboard</h1>
    <p class="text-gray-600">Welcome<?php if ($name) echo ', ' . htmlspecialchars($name); ?>, to your accounting dashboard</p>
</div>

<!-- Quick Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Revenue Card -->
    <div class="theme-card rounded-xl shadow-lg p-6 transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Total Revenue</p>
                <h3 class="text-2xl font-bold theme-text"><?php echo '$' . number_format($total_revenue, 2); ?></h3>
                <p class="text-green-500 text-sm"><i class="fas fa-arrow-up"></i> Live</p>
            </div>
            <div class="w-12 h-12 theme-primary-bg bg-opacity-10 rounded-full flex items-center justify-center">
                <i class="fas fa-dollar-sign text-white text-xl"></i>
            </div>
        </div>
    </div>

    <!-- Active Loads Card -->
    <div class="theme-card rounded-xl shadow-lg p-6 transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Active Loads</p>
                <h3 class="text-2xl font-bold theme-text"><?php echo $active_loads; ?></h3>
                <p class="theme-primary text-sm"><?php echo $pending_loads; ?> pending approval</p>
            </div>
            <div class="w-12 h-12 theme-secondary-bg bg-opacity-10 rounded-full flex items-center justify-center">
                <i class="fas fa-truck text-white text-xl"></i>
            </div>
        </div>
    </div>

    <!-- Drivers Card -->
    <div class="theme-card rounded-xl shadow-lg p-6 transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Active Drivers</p>
                <h3 class="text-2xl font-bold theme-text"><?php echo $active_drivers; ?></h3>
                <p class="theme-accent text-sm">Live</p>
            </div>
            <div class="w-12 h-12 theme-accent-bg bg-opacity-10 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-white text-xl"></i>
            </div>
        </div>
    </div>

    <!-- Expenses Card -->
    <div class="theme-card rounded-xl shadow-lg p-6 transform hover:scale-105 transition-all duration-300">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">Monthly Expenses</p>
                <h3 class="text-2xl font-bold theme-text"><?php echo '$' . number_format($monthly_expenses, 2); ?></h3>
                <ul class="text-xs text-gray-600 mt-2 space-y-1">
                    <li>Personal: <span class="font-semibold theme-text"><?php echo '$' . number_format($exp_personal, 2); ?></span></li>
                    <li>Business: <span class="font-semibold theme-text"><?php echo '$' . number_format($exp_business, 2); ?></span></li>
                    <li>Asset Transport: <span class="font-semibold theme-text"><?php echo '$' . number_format($exp_asset, 2); ?></span></li>
                </ul>
                <p class="text-red-500 text-sm mt-2"><i class="fas fa-arrow-up"></i> Live</p>
            </div>
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                <i class="fas fa-file-invoice-dollar text-red-500 text-xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Revenue Chart -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <h3 class="text-lg font-semibold theme-text mb-4">Revenue Overview</h3>
        <div class="h-64 bg-gray-50 rounded-lg flex items-center justify-center">
            <p class="text-gray-500">Chart will be implemented here</p>
        </div>
    </div>

    <!-- Reminders Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold theme-text">Your Reminders</h3>
            <a href="all_reminders.php" class="text-sm theme-primary hover:underline">View All</a>
        </div>
        <div class="space-y-4 h-64" style="overflow-y: auto;">
            <?php if (empty($reminders)): ?>
                <div class="flex items-center justify-center h-full">
                    <div class="text-center text-gray-500">
                        <i class="fas fa-bell-slash fa-3x mb-3"></i>
                        <p>No pending reminders.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($reminders as $reminder): ?>
                    <div class="flex items-start p-3 rounded-lg bg-gray-50 border border-gray-200">
                        <div class="mr-3 pt-1">
                            <?php
                            $priority_icon = 'fa-info-circle';
                            $priority_color = 'text-blue-500';
                            if ($reminder['priority_level'] === 'critical') {
                                $priority_icon = 'fa-exclamation-triangle';
                                $priority_color = 'text-red-500';
                            } elseif ($reminder['priority_level'] === 'medium') {
                                $priority_icon = 'fa-exclamation-circle';
                                $priority_color = 'text-yellow-500';
                            }
                            ?>
                            <i class="fas <?php echo $priority_icon; ?> <?php echo $priority_color; ?> fa-lg"></i>
                        </div>
                        <div class="flex-grow">
                            <p class="text-sm theme-text"><?php echo htmlspecialchars($reminder['content']); ?></p>
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="far fa-clock"></i> Due: <?php echo date('M d, Y h:i A', strtotime($reminder['reminder_datetime'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Activity and Quick Actions -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Recent Activity -->
    <div class="lg:col-span-2 theme-card rounded-xl shadow-lg p-6">
        <h3 class="text-lg font-semibold theme-text mb-4">Recent Activity</h3>
        <div class="space-y-4">
            <?php foreach ($recent_loads as $activity): ?>
                <div class="flex items-center space-x-4 p-3 hover:bg-gray-50 rounded-lg transition-colors duration-200">
                    <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-truck theme-primary"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm theme-text">Processed Load #<?php echo htmlspecialchars($activity['load_number']); ?> (Driver ID: <?php echo htmlspecialchars($activity['driver_id']); ?>)</p>
                        <p class="text-xs text-gray-500">on <?php echo htmlspecialchars($activity['load_date']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php foreach ($recent_activities as $activity): ?>
                <div class="flex items-center space-x-4 p-3 hover:bg-gray-50 rounded-lg transition-colors duration-200">
                    <div class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-file-invoice-dollar text-red-500"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm theme-text">Expense (<?php echo htmlspecialchars($activity['type']); ?>): <?php echo htmlspecialchars($activity['name']); ?> - $<?php echo number_format($activity['amount'], 2); ?></p>
                        <p class="text-xs text-gray-500">on <?php echo htmlspecialchars($activity['date']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <h3 class="text-lg font-semibold theme-text mb-4">Quick Actions</h3>
        <div class="space-y-3">
            <a href="loads.php" class="w-full theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center justify-center space-x-2">
                <i class="fas fa-plus"></i>
                <span>New Load</span>
            </a>
            <a href="expenses.php" class="w-full theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center justify-center space-x-2">
                <i class="fas fa-file-invoice"></i>
                <span>Record Expense</span>
            </a>
            <a href="drivers.php" class="w-full theme-accent-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center justify-center space-x-2">
                <i class="fas fa-user-plus"></i>
                <span>Add Driver</span>
            </a>
            <a href="processed_loads.php" class="w-full bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors duration-200 flex items-center justify-center space-x-2">
                <i class="fas fa-file-export"></i>
                <span>Generate Report</span>
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>