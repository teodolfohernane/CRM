<?php
require_once __DIR__ . '/../../config/db_connect.php';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: dept-payroll.php');
    exit;
}
$payroll_id = (int)$_GET['id'];
// Fetch payroll
$stmt = $conn->prepare("SELECT p.*, u.name as user_name, u.user_type FROM dept_payroll p JOIN tbluser u ON p.user_id = u.id WHERE p.id = ?");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$payroll) {
    echo '<div class="p-8 text-center text-red-600 font-bold">Payroll not found.</div>';
    exit;
}
// Fetch deductions
$deductions = $conn->prepare("SELECT * FROM dept_payroll_deductions WHERE payroll_id = ?");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll(PDO::FETCH_ASSOC);
$total_deductions = 0;
foreach ($deductions_list as $ded) {
    $total_deductions += $ded['amount'];
}
$net_pay = $payroll['pay'] + $payroll['reimbursement'] - $total_deductions;
?>
<div class="main-content p-6">
    <a href="dept-payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Department Payroll
    </a>
    <div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-2xl mx-auto">
        <h2 class="text-2xl font-bold theme-text mb-4">Department Payroll Details</h2>
        <div class="mb-4">
            <div class="text-gray-700 mb-1"><span class="font-semibold">User:</span> <?php echo htmlspecialchars($payroll['user_name']) . ' - ' . ucfirst($payroll['user_type']); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Department:</span> <?php echo htmlspecialchars($payroll['department']); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Settlement Week:</span> <?php echo date('M d, Y', strtotime($payroll['settlement_week'])); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Status:</span> <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php
                                                                                                                                                                    echo $payroll['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($payroll['status'] === 'archived' ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-800');
                                                                                                                                                                    ?>"><?php echo ucfirst($payroll['status']); ?></span></div>
        </div>
        <div class="mb-4">
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Pay:</span>
                <span class="font-bold theme-text">$<?php echo number_format($payroll['pay'], 2); ?></span>
            </div>
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Reimbursement:</span>
                <span class="font-bold text-green-600">$<?php echo number_format($payroll['reimbursement'], 2); ?></span>
            </div>
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Total Deductions:</span>
                <span class="font-bold text-red-600">$<?php echo number_format($total_deductions, 2); ?></span>
            </div>
            <hr class="my-3 border-t-2 border-dashed">
            <div class="flex justify-between items-center text-2xl">
                <span class="font-bold theme-text">Total Net Pay:</span>
                <span class="font-extrabold <?php echo $net_pay < 0 ? 'text-red-600' : 'theme-primary'; ?>">$<?php echo number_format($net_pay, 2); ?></span>
            </div>
        </div>
        <?php if (!empty($deductions_list)): ?>
            <div class="mb-6">
                <h3 class="text-lg font-semibold theme-text mb-2">Deductions</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php foreach ($deductions_list as $ded): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($ded['description']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$<?php echo number_format($ded['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($payroll['paystub']): ?>
            <div class="mb-4">
                <h3 class="text-lg font-semibold theme-text mb-2">Paystub</h3>
                <a href="../../<?php echo htmlspecialchars($payroll['paystub']); ?>" target="_blank" class="text-blue-600 underline">Download Paystub</a>
            </div>
        <?php endif; ?>
    </div>
</div>