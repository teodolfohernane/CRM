<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get rental ID
$rental_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$rental_id) {
    echo '<div class="p-6 text-red-600">Invalid rental ID.</div>';
    include 'includes/footer.php';
    exit;
}
// Fetch rental details
$stmt = $conn->prepare("SELECT r.*, u.name as driver_name FROM truck_rentals r LEFT JOIN tbluser u ON r.driver_id = u.id WHERE r.id = ?");
$stmt->execute([$rental_id]);
$rental = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rental) {
    echo '<div class="p-6 text-red-600">Rental not found.</div>';
    include 'includes/footer.php';
    exit;
}
// Fetch payment history
$payStmt = $conn->prepare("SELECT * FROM truck_rental_payments WHERE rental_id = ? ORDER BY payment_date DESC, id DESC");
$payStmt->execute([$rental_id]);
$payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);
// Calculate total paid and remaining
$total_paid = 0.00;
foreach ($payments as $p) {
    $total_paid += floatval($p['amount']);
}
$remaining = floatval($rental['rental_amount']) - $total_paid;
?>
<div class="max-w-3xl mx-auto mt-10">
    <a href="truck-rentals.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Rentals
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8 mb-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-4 flex items-center gap-2">
            <i class="fas fa-truck text-blue-500"></i> Rental Summary
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
            <div><span class="font-semibold text-gray-600">Driver:</span> <?php echo htmlspecialchars($rental['driver_name']); ?></div>
            <div><span class="font-semibold text-gray-600">Truck #:</span> <?php echo htmlspecialchars($rental['truck_number']); ?></div>
            <div><span class="font-semibold text-gray-600">VIN #:</span> <?php echo htmlspecialchars($rental['vin_number']); ?></div>
            <div><span class="font-semibold text-gray-600">Date:</span> <?php echo htmlspecialchars($rental['agreement_date']); ?></div>
            <div><span class="font-semibold text-gray-600">Rental Rate:</span> $<?php echo number_format($rental['rental_amount'], 2); ?></div>
            <div><span class="font-semibold text-gray-600">Total Paid:</span> $<?php echo number_format($total_paid, 2); ?></div>
            <div><span class="font-semibold text-gray-600">Remaining:</span> $<?php echo number_format($remaining, 2); ?></div>
        </div>
        <div class="mb-2"><span class="font-semibold text-gray-600">Notes:</span> <?php echo nl2br(htmlspecialchars($rental['notes'])); ?></div>
    </div>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h3 class="text-xl font-bold text-blue-700 mb-4 flex items-center gap-2">
            <i class="fas fa-money-check-alt text-blue-400"></i> Payment History
        </h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (count($payments) > 0): ?>
                        <?php foreach ($payments as $pay): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($pay['payment_date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($pay['amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($pay['notes']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-center text-gray-400">No payments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>