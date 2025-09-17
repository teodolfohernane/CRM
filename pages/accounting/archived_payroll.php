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

require_once '../../config/db_connect.php';

// Fetch archived payrolls
$payrolls = $conn->query("SELECT p.*, u.name as driver_name FROM tblpayroll p JOIN tbluser u ON p.driver_id = u.id WHERE p.status = 'Archived' ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary
$total_archived = count($payrolls);
$total_gross = 0;
$total_additions = 0;
$total_deductions = 0;
$total_net = 0;
foreach ($payrolls as $p) {
    $total_gross += $p['contract_gross'];
    $total_additions += $p['total_additions'];
    $total_deductions += $p['total_deductions'];
    $total_net += $p['net_pay'];
}
?>
<?php include 'includes/header.php'; ?>
<div class="mb-6 flex items-center justify-between">
    <h1 class="text-3xl font-bold theme-text">Archived Payroll</h1>
    <a href="payroll.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">&larr; Back</a>
</div>
<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8">
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Archived</div>
        <div class="text-2xl font-bold"><?php echo (int)$total_archived; ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Gross</div>
        <div class="text-2xl font-bold">$<?php echo number_format((float)$total_gross, 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Additions</div>
        <div class="text-2xl font-bold text-green-700">$<?php echo number_format((float)$total_additions, 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Deductions</div>
        <div class="text-2xl font-bold text-red-700">$<?php echo number_format((float)$total_deductions, 2); ?></div>
    </div>
    <div class="theme-card p-4 rounded-xl shadow text-center">
        <div class="text-lg font-semibold theme-text">Total Net Pay</div>
        <div class="text-2xl font-bold text-blue-700">$<?php echo number_format((float)$total_net, 2); ?></div>
    </div>
</div>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th>Driver</th>
                    <th>Contract Gross</th>
                    <th>Additions</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Created Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($payrolls)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-400">No archived payroll entries found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrolls as $entry): ?>
                        <?php
                        // Fetch live additions
                        $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
                        $additions->execute([$entry['id']]);
                        $total_additions = 0;
                        foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
                            $total_additions += $add['amount'];
                        }
                        // Fetch summary deductions
                        $loan_deductions = $conn->prepare("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = ?");
                        $loan_deductions->execute([$entry['id']]);
                        $loan_rows = $loan_deductions->fetchAll(PDO::FETCH_ASSOC);
                        $toll_deductions = $conn->prepare("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = ?");
                        $toll_deductions->execute([$entry['id']]);
                        $toll_rows = $toll_deductions->fetchAll(PDO::FETCH_ASSOC);
                        $rental_deductions = $conn->prepare("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = ?");
                        $rental_deductions->execute([$entry['id']]);
                        $rental_rows = $rental_deductions->fetchAll(PDO::FETCH_ASSOC);
                        $lease_deductions = $conn->prepare("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = ?");
                        $lease_deductions->execute([$entry['id']]);
                        $lease_rows = $lease_deductions->fetchAll(PDO::FETCH_ASSOC);
                        $total_deductions = 0;
                        foreach ($loan_rows as $loan) {
                            $total_deductions += $loan['payment_amount'];
                        }
                        foreach ($toll_rows as $toll) {
                            $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
                        }
                        foreach ($rental_rows as $rental) {
                            $total_deductions += $rental['amount'];
                        }
                        foreach ($lease_rows as $lease) {
                            $total_deductions += $lease['amount'];
                        }
                        // Build list of summary descriptions
                        $summary_descriptions = [];
                        foreach ($loan_rows as $loan) {
                            $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
                        }
                        foreach ($toll_rows as $toll) {
                            $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
                        }
                        foreach ($rental_rows as $rental) {
                            $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
                        }
                        foreach ($lease_rows as $lease) {
                            $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
                        }
                        // Only add deductions from tblpayroll_deductions that are not summary items
                        $deductions = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
                        $deductions->execute([$entry['id']]);
                        foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $ded) {
                            if (!in_array($ded['description'], $summary_descriptions)) {
                                $total_deductions += $ded['amount'];
                            }
                        }
                        $contract_gross = $entry['contract_gross'];
                        $net_pay = $contract_gross + $total_additions - $total_deductions;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($entry['driver_name']); ?></td>
                            <td>$<?php echo number_format($contract_gross, 2); ?></td>
                            <td>$<?php echo number_format($total_additions, 2); ?></td>
                            <td>$<?php echo number_format($total_deductions, 2); ?></td>
                            <td>$<?php echo number_format($net_pay, 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_payroll.php?id=<?php echo $entry['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="#" class="text-green-600 hover:text-green-900" onclick="recoverPayroll(<?php echo $entry['id']; ?>); return false;">Recover</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    function recoverPayroll(id) {
        if (confirm('Are you sure you want to recover this payroll entry?')) {
            fetch('../process_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=recover&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not recover payroll.'));
                    }
                });
        }
    }
</script>
<?php include 'includes/footer.php'; ?>