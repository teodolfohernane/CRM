<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in and is accounting
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: payroll.php");
    exit();
}

$payroll_id = $_GET['id'];

// Get payroll details with driver information
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name, u.email as driver_email
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch();

if (!$payroll) {
    header("Location: payroll.php");
    exit();
}

// Get additions
$additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
$additions->execute([$payroll_id]);
$additions_list = $additions->fetchAll();

// Get deductions
$deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ?");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll();

// Fetch driver deduction summary items for this payroll
$loan_deductions = $conn->query("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
$toll_deductions = $conn->query("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
$rental_deductions = $conn->query("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
$lease_deductions = $conn->query("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>
<div class="mb-8">
    <a href="payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Payroll
    </a>
    <h1 class="text-3xl font-bold theme-text">Payroll Details</h1>
    <p class="text-gray-600">View the details of this payroll entry.</p>
</div>

<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-6">
        <div>
            <h2 class="text-xl font-semibold theme-text mb-2">Driver Information</h2>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Name:</span> <?php echo htmlspecialchars($payroll['driver_name']); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Email:</span> <?php echo htmlspecialchars($payroll['driver_email']); ?></div>
        </div>
        <div>
            <h2 class="text-xl font-semibold theme-text mb-2">Payroll Information</h2>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Settlement Week:</span> <?php echo date('M d, Y', strtotime($payroll['settlement_week'])); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Created Date:</span> <?php echo date('M d, Y', strtotime($payroll['created_at'])); ?></div>
            <div class="text-gray-700 mb-1"><span class="font-semibold">Status:</span> <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $payroll['status'] === 'Pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>"><?php echo ucfirst($payroll['status']); ?></span></div>
        </div>
    </div>
    <?php
    // Calculate total additions
    $total_additions = 0;
    foreach ($additions_list as $addition) {
        $total_additions += $addition['amount'];
    }
    // Calculate total deductions
    $total_deductions = 0;
    // Add summary deductions (first set)
    foreach ($loan_deductions as $loan) {
        $total_deductions += $loan['payment_amount'];
    }
    foreach ($toll_deductions as $toll) {
        $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
    }
    foreach ($rental_deductions as $rental) {
        $total_deductions += $rental['amount'];
    }
    foreach ($lease_deductions as $lease) {
        $total_deductions += $lease['amount'];
    }
    // Build list of summary descriptions
    $summary_descriptions = [];
    foreach ($loan_deductions as $loan) {
        $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
    }
    foreach ($toll_deductions as $toll) {
        $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
    }
    foreach ($rental_deductions as $rental) {
        $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
    }
    foreach ($lease_deductions as $lease) {
        $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
    }
    // Only add deductions from $deductions_list that are not summary items
    foreach ($deductions_list as $deduction) {
        if (!in_array($deduction['description'], $summary_descriptions)) {
            $total_deductions += $deduction['amount'];
        }
    }
    $contract_gross = $payroll['contract_gross'];
    $net_pay = $contract_gross + $total_additions - $total_deductions;
    ?>
    <div class="p-6 bg-gray-50 rounded-lg mb-6">
        <h3 class="text-xl font-semibold theme-text mb-4">Summary</h3>
        <div class="space-y-3">
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Contract Gross:</span>
                <span class="font-bold theme-text">$<?php echo number_format($contract_gross, 2); ?></span>
            </div>
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Total Additions:</span>
                <span class="font-bold text-green-600">$<?php echo number_format($total_additions, 2); ?></span>
            </div>
            <div class="flex justify-between items-center text-lg">
                <span class="font-medium text-gray-600">Total Deductions:</span>
                <span class="font-bold text-red-600">$<?php echo number_format($total_deductions, 2); ?></span>
            </div>
            <hr class="my-3 border-t-2 border-dashed">
            <div class="flex justify-between items-center text-2xl">
                <span class="font-bold theme-text">Total Net Pay:</span>
                <span class="font-extrabold theme-primary">$<?php echo number_format($net_pay, 2); ?></span>
            </div>
        </div>
    </div>
    <?php if (!empty($additions_list)): ?>
        <div class="mb-8">
            <h3 class="text-lg font-semibold theme-text mb-2">Additions</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php foreach ($additions_list as $addition): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($addition['description']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$<?php echo number_format($addition['amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($deductions_list) || !empty($loan_deductions) || !empty($toll_deductions) || !empty($rental_deductions) || !empty($lease_deductions)): ?>
        <div class="mb-8">
            <h3 class="text-lg font-semibold theme-text mb-2">Deductions</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php
                        // Only show the first set of summary rows (from $loan_deductions, $toll_deductions, $rental_deductions, $lease_deductions)
                        // and all other auto/manual deductions from $deductions_list.
                        // To do this, build a set of summary descriptions and skip any $deductions_list row that matches.
                        $summary_descriptions = [];
                        foreach ($loan_deductions as $loan) {
                            $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
                        }
                        foreach ($toll_deductions as $toll) {
                            $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
                        }
                        foreach ($rental_deductions as $rental) {
                            $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
                        }
                        foreach ($lease_deductions as $lease) {
                            $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
                        }
                        // Output summary rows (first set)
                        foreach ($loan_deductions as $loan) {
                            echo '<tr>
                                <td class="px-6 py-4 whitespace-nowrap">Loan Payment - ID: ' . $loan['id'] . '</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$' . number_format($loan['payment_amount'], 2) . '</td>
                                <td class="px-6 py-4 whitespace-nowrap">Loan</td>
                            </tr>';
                        }
                        foreach ($toll_deductions as $toll) {
                            $total = $toll['total_amount'] + $toll['late_penalty'];
                            echo '<tr>
                                <td class="px-6 py-4 whitespace-nowrap">Toll Payment - ID: ' . $toll['id'] . '</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$' . number_format($total, 2) . '</td>
                                <td class="px-6 py-4 whitespace-nowrap">Toll</td>
                            </tr>';
                        }
                        foreach ($rental_deductions as $rental) {
                            echo '<tr>
                                <td class="px-6 py-4 whitespace-nowrap">Rental Payment - ID: ' . $rental['id'] . '</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$' . number_format($rental['amount'], 2) . '</td>
                                <td class="px-6 py-4 whitespace-nowrap">Rental</td>
                            </tr>';
                        }
                        foreach ($lease_deductions as $lease) {
                            echo '<tr>
                                <td class="px-6 py-4 whitespace-nowrap">Lease Payment - ID: ' . $lease['id'] . '</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$' . number_format($lease['amount'], 2) . '</td>
                                <td class="px-6 py-4 whitespace-nowrap">Lease</td>
                            </tr>';
                        }
                        // Output only non-summary auto/manual deductions
                        foreach ($deductions_list as $deduction):
                            if (in_array($deduction['description'], $summary_descriptions)) continue;
                            // Hide Previous Week Deficit if net pay is negative
                            if ($deduction['description'] === 'Previous Week Deficit' && $net_pay < 0) continue;
                        ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($deduction['description']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">$<?php echo number_format($deduction['amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php
                                                                                                                echo $deduction['type'] === 'auto' ? 'bg-blue-100 text-blue-800' : ($deduction['type'] === 'manual' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800');
                                                                                                                ?>"><?php echo ucfirst($deduction['type']); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($payroll['description'])): ?>
        <div class="mb-8">
            <h3 class="text-lg font-semibold theme-text mb-2">Notes</h3>
            <div class="bg-gray-50 rounded-lg p-4 text-gray-700"><?php echo nl2br(htmlspecialchars($payroll['description'])); ?></div>
        </div>
    <?php endif; ?>
    <div class="flex justify-end">
        <button class="theme-primary-bg text-white px-8 py-3 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2 text-lg font-bold print:hidden" onclick="window.print()">
            <i class="fas fa-print"></i>
            <span>Print</span>
        </button>
    </div>
</div>
<?php include 'includes/footer.php'; ?>