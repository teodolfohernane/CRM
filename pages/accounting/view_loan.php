<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get loan ID from URL
$loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get loan details
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name FROM tblloans l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.id = ?");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    echo '<div class="p-6 text-center text-red-600">Loan not found. <a href="loans.php" class="text-blue-600 underline">Back to Loans</a></div>';
    include 'includes/footer.php';
    exit();
}

// Get payment history
$payments = $conn->prepare("SELECT lp.*, 
    COALESCE(a.name, u.name) as recorded_by, 
    CASE WHEN a.id IS NOT NULL THEN 'Admin' ELSE 'Accounting' END as recorded_by_type
FROM tblloan_payments lp
LEFT JOIN tbladmin a ON lp.created_by = a.id
LEFT JOIN tbluser u ON lp.created_by_user = u.id
WHERE lp.loan_id = ?
ORDER BY lp.payment_date DESC, lp.id DESC");
$payments->execute([$loan_id]);
$payment_history = $payments->fetchAll();
?>
<div class="max-w-4xl mx-auto mt-10">
    <a href="loans.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Loans
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-3xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-hand-holding-usd text-blue-500"></i> Loan Details
        </h2>
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-blue-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Loan Amount</div>
                <div class="text-2xl font-bold text-blue-700">$<?php echo number_format($loan['loan_amount'], 2); ?></div>
            </div>
            <div class="bg-green-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Total Interest</div>
                <div class="text-2xl font-bold text-green-700">$<?php echo number_format($loan['interest_amount'], 2); ?></div>
            </div>
            <div class="bg-yellow-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Weekly Payment</div>
                <div class="text-2xl font-bold text-yellow-700">$<?php echo number_format($loan['weekly_payment'], 2); ?></div>
            </div>
            <div class="bg-purple-50 rounded-xl p-4 shadow flex flex-col items-center">
                <div class="text-xs text-gray-500 mb-1">Remaining Balance</div>
                <div class="text-2xl font-bold text-purple-700">$<?php echo number_format($loan['remaining_balance'], 2); ?></div>
            </div>
        </div>
        <!-- Loan Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <div>
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2"><i class="fas fa-user text-blue-400"></i> Borrower Info</h3>
                <div class="mb-2"><span class="font-medium text-gray-600">Loan Number:</span> <?php echo htmlspecialchars($loan['loan_number']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Driver Name:</span> <?php echo htmlspecialchars($loan['driver_name']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Purpose:</span> <?php echo htmlspecialchars($loan['purpose']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Collateral:</span> <?php echo htmlspecialchars($loan['collateral']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Status:</span> <span class="px-2 py-1 rounded bg-green-100 text-green-800 text-xs font-semibold"><?php echo htmlspecialchars($loan['status']); ?></span></div>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2"><i class="fas fa-calendar-alt text-blue-400"></i> Loan Terms</h3>
                <div class="mb-2"><span class="font-medium text-gray-600">Interest Rate:</span> <?php echo htmlspecialchars($loan['interest_rate']); ?>%</div>
                <div class="mb-2"><span class="font-medium text-gray-600">Terms (Weeks):</span> <?php echo htmlspecialchars($loan['terms']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">First Payment Date:</span> <?php echo htmlspecialchars($loan['first_payment_date']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Repayment Due Date:</span> <?php echo htmlspecialchars($loan['repayment_due_date']); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Created At:</span> <?php echo htmlspecialchars($loan['created_at'] ?? ''); ?></div>
                <div class="mb-2"><span class="font-medium text-gray-600">Updated At:</span> <?php echo htmlspecialchars($loan['updated_at'] ?? ''); ?></div>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2"><i class="fas fa-coins text-blue-400"></i> Financial Summary</h3>
                <div class="mb-2"><span class="font-medium text-gray-600">Total Payback:</span> $<?php echo number_format($loan['payback_amount'], 2); ?></div>
            </div>
        </div>
    </div>
    <!-- Payment History Section -->
    <div class="mt-10 bg-white rounded-xl shadow-lg p-8">
        <h3 class="text-xl font-semibold theme-text mb-4 flex items-center gap-2"><i class="fas fa-history text-blue-400"></i> Payment History</h3>
        <?php if (empty($payment_history)): ?>
            <div class="text-gray-500">No payments recorded for this loan.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php foreach ($payment_history as $payment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $payment['status'] === 'Confirmed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                        <?php echo htmlspecialchars($payment['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['recorded_by']); ?> <span class="text-xs text-gray-400">(<?php echo $payment['recorded_by_type']; ?>)</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>