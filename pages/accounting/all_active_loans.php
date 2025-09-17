<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Fetch all active loans
$active_loans = $conn->query("SELECT l.*, u.name as borrower_name FROM tblloans l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.status = 'Active' ORDER BY l.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="max-w-6xl mx-auto mt-10">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
        <a href="loans.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Loans
        </a>
        <a href="paid_loans.php" class="inline-flex items-center px-4 py-2 bg-green-100 text-green-700 rounded-lg shadow hover:bg-green-200 transition">
            <i class="fas fa-check-circle mr-2"></i> View Paid Loans
        </a>
    </div>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-list text-blue-500"></i> All Active Loans
        </h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Borrower</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weekly Payment</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining Balance</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 theme-text">
                    <?php if (count($active_loans) > 0): ?>
                        <?php foreach ($active_loans as $loan): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($loan['borrower_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['weekly_payment'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['remaining_balance'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800"><?php echo htmlspecialchars($loan['status']); ?></span></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="view_loan.php?id=<?php echo $loan['id']; ?>" class="text-blue-600 hover:text-blue-900">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No active loans found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>