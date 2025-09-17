<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    echo '<div class="p-6 text-center text-red-600">No fuel log ID provided. <a href="fuel.php" class="text-blue-600 underline">Back to Fuel Logs</a></div>';
    include 'includes/footer.php';
    exit;
}
$stmt = $conn->prepare("SELECT f.*, u.name as driver_name FROM tblfuel_logs f LEFT JOIN tbluser u ON f.driver_id = u.id WHERE f.id = ?");
$stmt->execute([$id]);
$log = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$log) {
    echo '<div class="p-6 text-center text-red-600">Fuel log not found. <a href="fuel.php" class="text-blue-600 underline">Back to Fuel Logs</a></div>';
    include 'includes/footer.php';
    exit;
}
?>
<div class="max-w-4xl mx-auto mt-12">
    <a href="fuel.php" class="inline-flex items-center mb-8 px-5 py-2 bg-gray-50 text-gray-700 rounded-xl shadow hover:bg-blue-50 transition font-semibold">
        <i class="fas fa-arrow-left mr-2"></i> Back to Fuel Logs
    </a>
    <div class="bg-white rounded-3xl shadow-2xl p-10 border border-blue-100">
        <h2 class="text-4xl font-extrabold text-blue-900 mb-10 flex items-center gap-3 tracking-tight">
            <i class="fas fa-gas-pump text-blue-500"></i> Fuel Log Details
        </h2>
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
            <div class="bg-gradient-to-br from-blue-100 to-blue-50 rounded-2xl p-6 shadow flex flex-col items-center border border-blue-200">
                <div class="text-xs text-blue-700 mb-1 uppercase tracking-wider">Gallons</div>
                <div class="text-3xl font-extrabold text-blue-800"><?php echo htmlspecialchars($log['gallons']); ?></div>
            </div>
            <div class="bg-gradient-to-br from-green-100 to-green-50 rounded-2xl p-6 shadow flex flex-col items-center border border-green-200">
                <div class="text-xs text-green-700 mb-1 uppercase tracking-wider">Cost Per Gallon</div>
                <div class="text-3xl font-extrabold text-green-800">$<?php echo htmlspecialchars($log['cost_per_gallon']); ?></div>
            </div>
            <div class="bg-gradient-to-br from-yellow-100 to-yellow-50 rounded-2xl p-6 shadow flex flex-col items-center border border-yellow-200">
                <div class="text-xs text-yellow-700 mb-1 uppercase tracking-wider">Total Cost</div>
                <div class="text-3xl font-extrabold text-yellow-800">$<?php echo number_format($log['gallons'] * $log['cost_per_gallon'], 2); ?></div>
            </div>
        </div>
        <!-- Divider -->
        <div class="border-t border-gray-200 mb-10"></div>
        <!-- Fuel Log Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-10 mb-6">
            <div>
                <h3 class="text-xl font-bold text-blue-700 mb-6 flex items-center gap-2"><i class="fas fa-user text-blue-400"></i> Driver Info</h3>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Driver Name:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['driver_name']); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Truck ID:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['truck_id']); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Odometer:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['odometer']); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Date:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['fuel_date']); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Jurisdiction:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['jurisdiction']); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">MPG:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['mpg']); ?></span></div>
            </div>
            <div>
                <h3 class="text-xl font-bold text-blue-700 mb-6 flex items-center gap-2"><i class="fas fa-info-circle text-blue-400"></i> Additional Info</h3>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Notes:</span> <span class="text-gray-900"><?php echo nl2br(htmlspecialchars($log['notes'])); ?></span></div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Receipt File:</span>
                    <?php if ($log['receipt_path']): ?>
                        <a href="../../<?php echo htmlspecialchars($log['receipt_path']); ?>" target="_blank" class="text-blue-600 hover:underline font-semibold flex items-center gap-1"><i class="fas fa-file-invoice"></i>View File</a>
                    <?php else: ?>
                        <span class="text-gray-400">No file uploaded</span>
                    <?php endif; ?>
                </div>
                <div class="mb-4 flex items-center"><span class="w-40 font-medium text-gray-600">Created At:</span> <span class="text-gray-900"><?php echo htmlspecialchars($log['created_at']); ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>