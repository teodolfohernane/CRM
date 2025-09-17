<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}
require_once '../includes/page-template.php';
require_once '../../../config/db_connect.php';

// Get driver ID from session
$driver_id = $_SESSION['driver_id'];

// Get current week (ending Friday)
$current_week = date('Y-m-d', strtotime('next friday'));

// Get the most recent finalized payroll entry for this driver
$stmt = $conn->prepare("
    SELECT p.*, 
           DATE_FORMAT(p.settlement_week, '%M %d, %Y') as period
    FROM tblpayroll p 
    WHERE p.driver_id = ? AND p.status = 'Finalized' 
    ORDER BY p.finalized_at DESC 
    LIMIT 1
");
$stmt->execute([$driver_id]);
$payroll = $stmt->fetch();

if ($payroll) {
    // Get additions for this payroll
    $additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
    $additions->execute([$payroll['id']]);
    $additions_list = $additions->fetchAll();

    // Get deductions for this payroll
    $deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ? ORDER BY type, id");
    $deductions->execute([$payroll['id']]);
    $deductions_list = $deductions->fetchAll();

    // Calculate total additions
    $total_additions = array_sum(array_column($additions_list, 'amount'));

    // Fetch summary deductions for this payroll
    $loan_deductions = $conn->query("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = {$payroll['id']}")->fetchAll(PDO::FETCH_ASSOC);
    $toll_deductions = $conn->query("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = {$payroll['id']}")->fetchAll(PDO::FETCH_ASSOC);
    $rental_deductions = $conn->query("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = {$payroll['id']}")->fetchAll(PDO::FETCH_ASSOC);
    $lease_deductions = $conn->query("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = {$payroll['id']}")->fetchAll(PDO::FETCH_ASSOC);
    // Calculate total deductions (summary + non-duplicate auto/manual)
    $total_deductions = 0;
    $summary_descriptions = [];
    foreach ($loan_deductions as $loan) {
        $total_deductions += $loan['payment_amount'];
        $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
    }
    foreach ($toll_deductions as $toll) {
        $total = $toll['total_amount'] + $toll['late_penalty'];
        $total_deductions += $total;
        $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
    }
    foreach ($rental_deductions as $rental) {
        $total_deductions += $rental['amount'];
        $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
    }
    foreach ($lease_deductions as $lease) {
        $total_deductions += $lease['amount'];
        $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
    }
    foreach ($deductions_list as $deduction) {
        if (!in_array($deduction['description'], $summary_descriptions)) {
            $total_deductions += $deduction['amount'];
        }
    }
}

$headers = ['Description', 'Amount', 'Type'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weekly Statement - Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="page-container">
        <?php if (!$payroll): ?>
            <div class="card">
                <div class="card-content">
                    <div class="empty-state">
                        <i class="fas fa-info-circle"></i>
                        <h3>No Weekly Statement Available</h3>
                        <p>You don't have any finalized payroll entries yet. Once your payroll is processed and finalized, your weekly statement will appear here.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php renderPageHeader('Weekly Statement', $payroll['period']); ?>

            <!-- Earnings Summary -->
            <div class="statement-grid">
                <!-- Earnings Card -->
                <div class="statement-card earnings-card">
                    <h3><i class="fas fa-money-bill-wave"></i> Earnings</h3>
                    <div class="statement-content">
                        <div class="statement-row">
                            <span>Contract Gross</span>
                            <span>$<?php echo number_format($payroll['contract_gross'], 2); ?></span>
                        </div>
                        <div class="statement-row">
                            <span>Additions</span>
                            <span>$<?php echo number_format($total_additions, 2); ?></span>
                        </div>
                        <div class="statement-row total">
                            <span>Total Earnings</span>
                            <span>$<?php echo number_format($payroll['contract_gross'] + $total_additions, 2); ?></span>
                        </div>
                    </div>
                </div>
                <!-- Deductions Card -->
                <div class="statement-card deductions-card">
                    <h3><i class="fas fa-file-invoice-dollar"></i> Deductions</h3>
                    <div class="statement-content">
                        <div class="statement-row">
                            <span>Total Deductions</span>
                            <span>$<?php echo number_format($total_deductions, 2); ?></span>
                        </div>
                    </div>
                </div>
                <!-- Net Pay Card -->
                <div class="statement-card net-pay-card">
                    <h3><i class="fas fa-wallet"></i> Net Pay</h3>
                    <div class="net-pay-amount">
                        $<?php echo number_format($payroll['contract_gross'] + $total_additions - $total_deductions, 2); ?>
                    </div>
                </div>
            </div>

            <!-- Additions and Deductions Details -->
            <div class="details-section">
                <?php if (!empty($additions_list)): ?>
                    <div class="details-card">
                        <h3><i class="fas fa-plus-circle"></i> Additions Details</h3>
                        <div class="table-container">
                            <table class="details-table">
                                <thead>
                                    <tr>
                                        <th>Description</th>
                                        <th class="amount">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($additions_list as $addition): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($addition['description']); ?></td>
                                            <td class="amount">$<?php echo number_format($addition['amount'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($deductions_list)): ?>
                    <div class="details-card">
                        <h3><i class="fas fa-minus-circle"></i> Deductions Details</h3>
                        <div class="table-container">
                            <table class="details-table">
                                <thead>
                                    <tr>
                                        <th>Description</th>
                                        <th class="amount">Amount</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Output summary rows (first set)
                                    foreach ($loan_deductions as $loan) {
                                        echo '<tr>';
                                        echo '<td>Loan Payment</td>';
                                        echo '<td class="amount">$' . number_format($loan['payment_amount'], 2) . '</td>';
                                        echo '<td><span class="type-badge auto">Auto</span></td>';
                                        echo '</tr>';
                                    }
                                    foreach ($toll_deductions as $toll) {
                                        $total = $toll['total_amount'] + $toll['late_penalty'];
                                        echo '<tr>';
                                        echo '<td>Toll Payment</td>';
                                        echo '<td class="amount">$' . number_format($total, 2) . '</td>';
                                        echo '<td><span class="type-badge auto">Auto</span></td>';
                                        echo '</tr>';
                                    }
                                    foreach ($rental_deductions as $rental) {
                                        echo '<tr>';
                                        echo '<td>Rental Payment</td>';
                                        echo '<td class="amount">$' . number_format($rental['amount'], 2) . '</td>';
                                        echo '<td><span class="type-badge auto">Auto</span></td>';
                                        echo '</tr>';
                                    }
                                    foreach ($lease_deductions as $lease) {
                                        echo '<tr>';
                                        echo '<td>Lease Payment</td>';
                                        echo '<td class="amount">$' . number_format($lease['amount'], 2) . '</td>';
                                        echo '<td><span class="type-badge auto">Auto</span></td>';
                                        echo '</tr>';
                                    }
                                    // Output only non-summary auto/manual deductions
                                    foreach ($deductions_list as $deduction) {
                                        if (in_array($deduction['description'], $summary_descriptions)) continue;
                                        $desc = str_replace(['(10%)', '(5%)', '(2.25%)'], '', $deduction['description']);
                                        echo '<tr>';
                                        echo '<td>' . htmlspecialchars(trim($desc)) . '</td>';
                                        echo '<td class="amount">$' . number_format($deduction['amount'], 2) . '</td>';
                                        echo '<td><span class="type-badge ' . $deduction['type'] . '">' . ucfirst($deduction['type']) . '</span></td>';
                                        echo '</tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <?php
                renderActionButton('Download PDF', 'fa-file-pdf', 'primary', 'download-statement.php?period=' . urlencode($payroll['period']));
                renderActionButton('Print Statement', 'fa-print', 'secondary', 'javascript:window.print()');
                ?>
            </div>
        <?php endif; ?>
    </div>

    <style>
        .statement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .statement-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1.5rem;
        }

        .statement-card h3 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .statement-card h3 i {
            color: var(--neon-primary);
        }

        .statement-content {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .statement-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--glass-border);
        }

        .statement-row:last-child {
            border-bottom: none;
        }

        .statement-row span:first-child {
            color: var(--text-secondary);
        }

        .statement-row span:last-child {
            font-weight: 500;
            color: var(--text-primary);
        }

        .statement-row.total {
            margin-top: 0.5rem;
            padding-top: 0.75rem;
            border-top: 2px solid var(--glass-border);
        }

        .statement-row.total span {
            font-weight: 600;
            color: var(--neon-primary);
        }

        .statement-card.net-pay {
            background: linear-gradient(135deg, var(--neon-primary), var(--neon-secondary));
            color: white;
        }

        .statement-card.net-pay h3 {
            color: white;
            opacity: 0.9;
        }

        .statement-card.net-pay h3 i {
            color: white;
        }

        .net-pay-amount {
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-top: 1rem;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
        }

        .details-section {
            margin-top: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .details-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1.5rem;
        }

        .details-card h3 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .details-card h3 i {
            color: var(--neon-primary);
        }

        .table-container {
            overflow-x: auto;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }

        .details-table th,
        .details-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--glass-border);
        }

        .details-table th {
            background: rgba(255, 255, 255, 0.1);
            font-weight: 600;
            color: var(--text-primary);
        }

        .details-table td {
            color: var(--text-primary);
        }

        .details-table .amount {
            text-align: right;
            font-family: monospace;
            font-weight: 600;
        }

        .type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .type-badge.auto {
            background: rgba(13, 110, 253, 0.2);
            color: #0d6efd;
        }

        .type-badge.manual {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        .type-badge.conditional {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .earnings-card {
            border-left: 6px solid #22c55e;
        }

        .deductions-card {
            border-left: 6px solid #ef4444;
        }

        .net-pay-card {
            border-left: 6px solid #3b82f6;
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
            color: white;
        }

        .net-pay-card .net-pay-amount {
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-top: 1rem;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.3);
        }

        @media print {
            .action-buttons {
                display: none;
            }

            .page-container {
                padding: 0;
            }

            .statement-card {
                break-inside: avoid;
            }
        }
    </style>
</body>

</html>

