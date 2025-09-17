<?php
include __DIR__ . '/../../config/db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo '<div class="p-8 text-red-600">Invalid contract ID.</div>';
    exit;
}

$stmt = $conn->prepare("SELECT lp.*, u.name as driver_name FROM tbllease_purchases lp LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE lp.id = ?");
$stmt->execute([$id]);
$contract = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contract) {
    echo '<div class="p-8 text-red-600">Contract not found.</div>';
    exit;
}

// Get total paid (confirmed payments)
$payStmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
$payStmt->execute([$id]);
$total_paid = $payStmt->fetchColumn();
$remaining = $contract['contract_amount'] - $total_paid;

// Get payment breakdown with dates
$paymentBreakdownStmt = $conn->prepare("
    SELECT payment_date, amount, description, created_at 
    FROM tbllease_purchase_payments 
    WHERE lease_id = ? AND status = 'Confirmed' 
    ORDER BY payment_date ASC, created_at ASC
");
$paymentBreakdownStmt->execute([$id]);
$payment_breakdown = $paymentBreakdownStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-3xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="lease-purchase.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Contracts
        </a>
    </div>
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?= number_format($contract['contract_amount'], 2) ?></div>
            <div class="text-sm text-yellow-700 font-semibold">Contract Amount</div>
        </div>
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?= number_format($total_paid, 2) ?></div>
            <div class="text-sm text-blue-700 font-semibold">Total Paid</div>
        </div>
        <div class="bg-red-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-red-800 mb-1">$<?= number_format($remaining, 2) ?></div>
            <div class="text-sm text-red-700 font-semibold">Remaining Balance</div>
        </div>
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-2xl font-bold text-green-800 mb-1"><?= htmlspecialchars($contract['status']) ?></div>
            <div class="text-sm text-green-700 font-semibold">Status</div>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-file-contract text-blue-500"></i> Lease & Purchase Contract Details
        </h2>
        <!-- Key Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <div class="text-lg font-semibold text-gray-700 mb-1">Contract #</div>
                <div class="text-xl font-bold text-blue-900 mb-2"><?= htmlspecialchars($contract['contract_number']) ?></div>
                <div class="text-sm text-gray-500">Driver</div>
                <div class="font-semibold text-gray-800 mb-2"><?= htmlspecialchars($contract['driver_name']) ?></div>
                <div class="text-sm text-gray-500">Vehicle</div>
                <div class="font-semibold text-gray-800 mb-2"><?= htmlspecialchars($contract['make'] . ' ' . $contract['model']) ?></div>
                <div class="text-sm text-gray-500">Status</div>
                <div class="inline-block px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold text-xs mb-2"><?= htmlspecialchars($contract['status']) ?></div>
            </div>
            <div>
                <div class="text-sm text-gray-500">Contract Amount</div>
                <div class="text-2xl font-bold text-yellow-700 mb-2">$<?= number_format($contract['contract_amount'], 2) ?></div>
                <div class="text-sm text-gray-500">Total Paid</div>
                <div class="text-xl font-bold text-blue-700 mb-2">$<?= number_format($total_paid, 2) ?></div>
                <div class="text-sm text-gray-500">Remaining Balance</div>
                <div class="text-xl font-bold text-red-700 mb-2">$<?= number_format($remaining, 2) ?></div>
                <div class="text-sm text-gray-500">Dates</div>
                <div class="font-semibold text-gray-800">Start: <?= htmlspecialchars($contract['contract_start_date']) ?></div>
                <div class="font-semibold text-gray-800">End: <?= htmlspecialchars($contract['contract_end_date']) ?></div>
            </div>
        </div>
        <!-- Secondary Details -->
        <div class="border-t pt-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
            <div><span class="font-semibold">VIN #:</span> <?= htmlspecialchars($contract['vin_number']) ?></div>
            <div><span class="font-semibold">Insurance/Tags:</span> $<?= number_format($contract['insurance_tags'], 2) ?></div>
            <div><span class="font-semibold">Repairs:</span> $<?= number_format($contract['repairs'], 2) ?></div>
            <div><span class="font-semibold">Seller Fee:</span> $<?= number_format($contract['sellers_fee'], 2) ?></div>
            <div><span class="font-semibold">Notarization Fee:</span> $<?= number_format($contract['notarization_fee'], 2) ?></div>
            <div><span class="font-semibold">Equipment Value:</span> $<?= number_format($contract['equipment_value'], 2) ?></div>
        </div>
        
        <!-- Payment Breakdown Section -->
        <?php if (!empty($payment_breakdown)): ?>
        <div class="border-t pt-6 mt-6">
            <h3 class="text-xl font-bold text-blue-800 mb-4 flex items-center gap-2">
                <i class="fas fa-money-bill-wave text-blue-500"></i> Payment Breakdown
            </h3>
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-2 px-3 font-semibold text-gray-700">Payment Date</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700">Amount</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700">Description</th>
                                <th class="text-left py-2 px-3 font-semibold text-gray-700">Recorded On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $running_total = 0;
                            foreach ($payment_breakdown as $payment): 
                                $running_total += $payment['amount'];
                            ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-100">
                                <td class="py-2 px-3 text-gray-800 font-medium">
                                    <?= date('M d, Y', strtotime($payment['payment_date'])) ?>
                                </td>
                                <td class="py-2 px-3 text-green-700 font-bold">
                                    $<?= number_format($payment['amount'], 2) ?>
                                </td>
                                <td class="py-2 px-3 text-gray-600">
                                    <?= htmlspecialchars($payment['description'] ?: 'No description') ?>
                                </td>
                                <td class="py-2 px-3 text-gray-500 text-xs">
                                    <?= date('M d, Y g:i A', strtotime($payment['created_at'])) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-blue-50 border-t-2 border-blue-200">
                                <td class="py-3 px-3 font-bold text-blue-800">Total Paid</td>
                                <td class="py-3 px-3 font-bold text-blue-800 text-lg">$<?= number_format($total_paid, 2) ?></td>
                                <td class="py-3 px-3 text-blue-600"><?= count($payment_breakdown) ?> payment<?= count($payment_breakdown) != 1 ? 's' : '' ?></td>
                                <td class="py-3 px-3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="border-t pt-6 mt-6">
            <h3 class="text-xl font-bold text-blue-800 mb-4 flex items-center gap-2">
                <i class="fas fa-money-bill-wave text-blue-500"></i> Payment Breakdown
            </h3>
            <div class="bg-yellow-50 rounded-lg p-4 border border-yellow-200">
                <div class="flex items-center gap-2 text-yellow-800">
                    <i class="fas fa-info-circle"></i>
                    <span class="font-medium">No payments have been made on this contract yet.</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>