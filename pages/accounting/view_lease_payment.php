<?php
include __DIR__ . '/../../config/db_connect.php';

$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($payment_id <= 0) {
    echo '<div class="p-6 text-red-600">Invalid payment ID. <a href="confirmed_lease_payments.php" class="text-blue-600 underline">Back</a></div>';
    exit;
}

// Fetch payment details
$stmt = $conn->prepare("SELECT lpp.*, lp.contract_number, lp.contract_amount, lp.contract_start_date, lp.contract_end_date, lp.make, lp.model, lp.vin_number, u.name as driver_name, lp.id as contract_id FROM tbllease_purchase_payments lpp JOIN tbllease_purchases lp ON lpp.lease_id = lp.id LEFT JOIN tbluser u ON lp.driver_id = u.id WHERE lpp.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$payment) {
    echo '<div class="p-6 text-red-600">Payment not found. <a href="confirmed_lease_payments.php" class="text-blue-600 underline">Back</a></div>';
    exit;
}
// Get total paid and remaining for contract
$stmt2 = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
$stmt2->execute([$payment['lease_id']]);
$total_paid = $stmt2->fetchColumn();
$remaining = $payment['contract_amount'] - $total_paid;
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-3xl mx-auto mt-10">
    <a href="confirmed_lease_payments.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Confirmed Payments
    </a>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-blue-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-xs text-blue-700 font-semibold mb-1">Payment Amount</div>
            <div class="text-2xl font-bold text-blue-800 mb-1">$<?= number_format($payment['amount'], 2) ?></div>
        </div>
        <div class="bg-green-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-xs text-green-700 font-semibold mb-1">Total Paid (Contract)</div>
            <div class="text-2xl font-bold text-green-800 mb-1">$<?= number_format($total_paid, 2) ?></div>
        </div>
        <div class="bg-yellow-100 rounded-xl p-6 flex flex-col items-center shadow">
            <div class="text-xs text-yellow-700 font-semibold mb-1">Remaining Balance</div>
            <div class="text-2xl font-bold text-yellow-800 mb-1">$<?= number_format($remaining, 2) ?></div>
        </div>
    </div>
    <div class="bg-white rounded-2xl shadow-xl p-8 mb-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-4 flex items-center gap-2">
            <i class="fas fa-file-invoice-dollar text-blue-500"></i> Payment Details
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
            <div>
                <div class="mb-2"><span class="font-medium text-gray-600">Contract #:</span> <?= htmlspecialchars($payment['contract_number']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Driver:</span> <?= htmlspecialchars($payment['driver_name']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Vehicle:</span> <?= htmlspecialchars($payment['make'] . ' ' . $payment['model']) ?> <span class="text-xs text-gray-400">(VIN: <?= htmlspecialchars($payment['vin_number']) ?>)</span></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Payment Date:</span> <?= htmlspecialchars($payment['payment_date']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Amount:</span> $<?= number_format($payment['amount'], 2) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Status:</span> <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800"><?= htmlspecialchars($payment['status']) ?></span></div>
            </div>
            <div>
                <div class="mb-2"><span class="font-medium text-gray-600">Contract Amount:</span> $<?= number_format($payment['contract_amount'], 2) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Contract Dates:</span> <?= htmlspecialchars($payment['contract_start_date']) ?> to <?= htmlspecialchars($payment['contract_end_date']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Notes:</span> <?= htmlspecialchars($payment['description']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Confirmed At:</span> <?= htmlspecialchars($payment['confirmed_at']) ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Payment ID:</span> <?= htmlspecialchars($payment['id']) ?></div>
            </div>
        </div>
        <div class="mt-4">
            <a href="view_lease_purchase.php?id=<?= $payment['contract_id'] ?>" class="text-blue-600 hover:text-blue-900 underline">View Contract Details</a>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>