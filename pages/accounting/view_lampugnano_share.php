<?php
require_once '../../config/db_connect.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: all_lampugnano_shares.php');
    exit();
}

$share_id = intval($_GET['id']);

// Fetch share details
$stmt = $conn->prepare("
    SELECT s.*, u.name as driver_name 
    FROM lampugnano_shares s 
    JOIN tbluser u ON s.driver_id = u.id 
    WHERE s.id = ?
");
$stmt->execute([$share_id]);
$share = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$share) {
    echo "Share not found.";
    exit();
}

// Fetch payments
$payments_stmt = $conn->prepare("SELECT * FROM lampugnano_payments WHERE share_id = ? ORDER BY payment_date DESC");
$payments_stmt->execute([$share_id]);
$payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_paid = 0;
foreach ($payments as $payment) {
    if ($payment['status'] === 'Confirmed') {
        $total_paid += $payment['amount'];
    }
}
$remaining_balance = $share['total_payable'] - $total_paid;

$interest_amount = $share['principal'] * ($share['interest'] / 100);
$joes_share_value = $interest_amount * ($share['joes_share'] / 100);
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="all_lampugnano_shares.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to All Shares
        </a>
    </div>

    <!-- Title -->
    <h1 class="text-3xl font-bold theme-text mb-6">
        Share Details: <span class="text-blue-600"><?php echo htmlspecialchars($share['contract_number']); ?></span>
    </h1>

    <!-- Summary Cards for Share -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="theme-card bg-gray-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-gray-700 font-semibold mb-2">Principal</div>
            <div class="text-2xl font-bold text-gray-800">$<?php echo number_format($share['principal'], 2); ?></div>
        </div>
        <div class="theme-card bg-yellow-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-yellow-700 font-semibold mb-2">Interest Amount</div>
            <div class="text-2xl font-bold text-yellow-800">$<?php echo number_format($interest_amount, 2); ?></div>
        </div>
        <div class="theme-card bg-blue-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-blue-700 font-semibold mb-2">Joe's Share</div>
            <div class="text-2xl font-bold text-blue-800">$<?php echo number_format($joes_share_value, 2); ?></div>
        </div>
        <div class="theme-card bg-green-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-green-700 font-semibold mb-2">Total Payable</div>
            <div class="text-2xl font-bold text-green-800">$<?php echo number_format($share['total_payable'], 2); ?></div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="theme-card bg-blue-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-blue-700 font-semibold mb-2">Total Paid</div>
            <div class="text-3xl font-bold text-blue-800">$<?php echo number_format($total_paid, 2); ?></div>
        </div>
        <div class="theme-card bg-red-100 rounded-xl p-6 flex flex-col shadow">
            <div class="text-sm text-red-700 font-semibold mb-2">Remaining Balance</div>
            <div class="text-3xl font-bold text-red-800">$<?php echo number_format($remaining_balance, 2); ?></div>
        </div>
    </div>

    <!-- Details and Payment History -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column: Share Details -->
        <div class="lg:col-span-1">
            <div class="theme-card rounded-2xl shadow-xl p-6">
                <h2 class="text-xl font-bold theme-text mb-4">Contract Information</h2>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Driver:</span>
                        <span class="theme-text font-medium"><?php echo htmlspecialchars($share['driver_name']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Share Type:</span>
                        <span class="theme-text font-medium"><?php echo ucfirst(str_replace('_', ' ', $share['share_type'])); ?></span>
                    </div>
                    <hr>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Principal:</span>
                        <span class="theme-text font-medium">$<?php echo number_format($share['principal'], 2); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Interest:</span>
                        <span class="theme-text font-medium"><?php echo number_format($share['interest'], 2); ?>%</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Joe's Share:</span>
                        <span class="theme-text font-medium"><?php echo number_format($share['joes_share'], 2); ?>%</span>
                    </div>
                    <hr>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Terms:</span>
                        <span class="theme-text font-medium"><?php echo $share['terms']; ?> Weeks</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Weekly Payment:</span>
                        <span class="theme-text font-medium">$<?php echo number_format($share['weekly_payment'], 2); ?></span>
                    </div>
                    <hr>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Status:</span>
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800"><?php echo $share['status']; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold text-gray-500">Date Created:</span>
                        <span class="theme-text font-medium"><?php echo date('F j, Y', strtotime($share['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Payment History -->
        <div class="lg:col-span-2">
            <div class="theme-card rounded-2xl shadow-xl p-6">
                <h2 class="text-xl font-bold theme-text mb-4">Payment Records</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 theme-text">
                            <?php if (count($payments) === 0): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-400">No payments recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">LPAY-<?php echo str_pad($payment['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('F j, Y', strtotime($payment['payment_date'])); ?></td>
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
    </div>
</div>
<?php include 'includes/footer.php'; ?>