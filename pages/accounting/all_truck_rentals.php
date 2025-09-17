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
?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="truck-rentals.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Rentals
        </a>
        <a href="paid_truck_rentals.php" class="inline-flex items-center px-4 py-2 bg-green-100 text-green-700 rounded-lg shadow hover:bg-green-200 transition">
            <i class="fas fa-check-circle mr-2"></i> View Paid Rentals
        </a>
    </div>
    <?php
    require_once __DIR__ . '/../../config/db_connect.php';
    // Get all drivers for filter
    $drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $selected_driver = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : '';
    $selected_month = isset($_GET['month']) ? intval($_GET['month']) : '';

    // Build query with filters
    $query = "SELECT r.id, u.name as driver_name, r.truck_number, r.vin_number, r.agreement_date, r.rental_amount FROM truck_rentals r LEFT JOIN tbluser u ON r.driver_id = u.id WHERE 1=1";
    $params = [];
    if ($selected_driver) {
        $query .= " AND r.driver_id = ?";
        $params[] = $selected_driver;
    }
    if ($selected_month) {
        $query .= " AND MONTH(r.agreement_date) = ?";
        $params[] = $selected_month;
    }
    $query .= " ORDER BY r.agreement_date DESC, r.id DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total_active = 0;
    $total_rental_amount = 0.00;
    $total_paid = 0.00;
    $total_remaining = 0.00;
    $rental_rows = [];
    foreach ($rentals as $rental) {
        $payStmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM truck_rental_payments WHERE rental_id = ? AND status = 'Confirmed'");
        $payStmt->execute([$rental['id']]);
        $paid = $payStmt->fetchColumn();
        $paid = $paid ? floatval($paid) : 0.00;
        $remaining = floatval($rental['rental_amount']) - $paid;
        if ($remaining <= 0) continue;
        $total_active++;
        $total_rental_amount += floatval($rental['rental_amount']);
        $total_paid += $paid;
        $total_remaining += $remaining;
        $rental_rows[] = [
            'id' => $rental['id'],
            'driver_name' => $rental['driver_name'],
            'truck_number' => $rental['truck_number'],
            'vin_number' => $rental['vin_number'],
            'agreement_date' => $rental['agreement_date'],
            'total_paid' => $paid,
            'rental_amount' => $rental['rental_amount'],
            'remaining' => $remaining
        ];
    }
    ?>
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
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?php echo $total_active; ?></div>
            <div class="text-sm text-green-700 font-semibold">Active Rentals</div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?php echo number_format($total_rental_amount, 2); ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Total Rental Amount</div>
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
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-list text-blue-500"></i> All Truck Rentals
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract ID</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck #</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">VIN #</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Paid</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php
                    foreach ($rental_rows as $rental): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">TR-<?php echo str_pad($rental['id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['driver_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['truck_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['vin_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['agreement_date']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($rental['total_paid'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($rental['remaining'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_truck_rental.php?id=<?php echo $rental['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (count($rental_rows) === 0): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-4 text-center text-gray-400">No active rentals found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>