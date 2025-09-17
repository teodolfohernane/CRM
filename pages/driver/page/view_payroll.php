<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/page-template.php';
require_once '../../../config/db_connect.php';

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: payroll.php");
    exit();
}

$payroll_id = $_GET['id'];
$driver_id = $_SESSION['driver_id'];

// Get payroll details for this specific driver
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name, u.email as driver_email
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE p.id = ? AND p.driver_id = ? AND p.status = 'Finalized'
");
$stmt->execute([$payroll_id, $driver_id]);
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
$deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ? ORDER BY type, id");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll();

// Calculate total additions
$total_additions = 0;
foreach ($additions_list as $addition) {
    $total_additions += $addition['amount'];
}
// Calculate total deductions
$total_deductions = 0;
// Loans
$loan_deductions = $conn->query("SELECT payment_amount FROM tblloan_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($loan_deductions as $loan) {
    $total_deductions += $loan['payment_amount'];
}
// Tolls
$toll_deductions = $conn->query("SELECT total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($toll_deductions as $toll) {
    $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
}
// Rentals
$rental_deductions = $conn->query("SELECT amount FROM truck_rental_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rental_deductions as $rental) {
    $total_deductions += $rental['amount'];
}
// Leases
$lease_deductions = $conn->query("SELECT amount FROM tbllease_purchase_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($lease_deductions as $lease) {
    $total_deductions += $lease['amount'];
}
// Auto/manual deductions
foreach ($deductions_list as $deduction) {
    $total_deductions += $deduction['amount'];
}
$contract_gross = $payroll['contract_gross'];
$net_pay = $contract_gross + $total_additions - $total_deductions;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Details - Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="page-container">
        <?php renderPageHeader('Payroll Details', 'View your payroll information'); ?>

        <!-- Back Button -->
        <div class="back-button">
            <a href="payroll.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Payroll
            </a>
        </div>

        <!-- Payroll Report -->
        <div class="payroll-report">
            <div class="report-header">
                <div class="header-content">
                    <h2>Payroll Report</h2>
                    <p class="settlement-week">
                        Settlement Week: <?php echo date('M d, Y', strtotime($payroll['settlement_week'])); ?>
                    </p>
                    <span class="status-badge finalized">
                        <i class="fas fa-check-circle"></i> Finalized
                    </span>
                </div>
            </div>

            <div class="report-body">
                <!-- Driver Information -->
                <div class="info-section">
                    <h3><i class="fas fa-user"></i> Driver Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Name:</label>
                            <span><?php echo htmlspecialchars($payroll['driver_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($payroll['driver_email']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Finalized Date:</label>
                            <span><?php echo date('M d, Y', strtotime($payroll['finalized_at'])); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Earnings Summary -->
                <div class="summary-section">
                    <h3><i class="fas fa-chart-line"></i> Earnings Summary</h3>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div class="summary-value">$<?php echo number_format($total_additions, 2); ?></div>
                            <div class="summary-label">Total Additions</div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-value">$<?php echo number_format($total_deductions, 2); ?></div>
                            <div class="summary-label">Total Deductions</div>
                        </div>
                        <div class="summary-item net-pay">
                            <div class="summary-value">$<?php echo number_format($net_pay, 2); ?></div>
                            <div class="summary-label">Net Pay</div>
                        </div>
                    </div>
                </div>

                <!-- Additions Details -->
                <?php if (!empty($additions_list)): ?>
                    <div class="details-section">
                        <h3><i class="fas fa-plus-circle"></i> Additions</h3>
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

                <!-- Deductions Details -->
                <?php if (!empty($deductions_list)): ?>
                    <div class="details-section">
                        <h3><i class="fas fa-minus-circle"></i> Deductions</h3>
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
                                    <?php foreach ($deductions_list as $deduction): ?>
                                        <?php
                                        // Remove the percent sign for display
                                        $desc = str_replace(['(10%)', '(5%)', '(2.25%)'], '', $deduction['description']);
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(trim($desc)); ?></td>
                                            <td class="amount">$<?php echo number_format($deduction['amount'], 2); ?></td>
                                            <td>
                                                <span class="type-badge <?php echo $deduction['type']; ?>">
                                                    <?php echo ucfirst($deduction['type']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Driver Deduction Summary -->
                <div class="details-section">
                    <h3><i class="fas fa-user-minus"></i> Driver Deduction Summary</h3>
                    <div class="table-container">
                        <table class="details-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th class="amount">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Loans
                                foreach ($loan_deductions as $loan) {
                                    echo '<tr>';
                                    echo '<td>Loan</td>';
                                    $desc = isset($loan['id']) ? 'Loan Payment - ID: ' . $loan['id'] : 'Loan Payment';
                                    echo '<td>' . $desc . '</td>';
                                    echo '<td class="amount">$' . number_format($loan['payment_amount'], 2) . '</td>';
                                    echo '</tr>';
                                }
                                // Tolls
                                foreach ($toll_deductions as $toll) {
                                    $total = $toll['total_amount'] + $toll['late_penalty'];
                                    echo '<tr>';
                                    echo '<td>Toll</td>';
                                    $desc = isset($toll['id']) ? 'Toll Payment - ID: ' . $toll['id'] : 'Toll Payment';
                                    echo '<td>' . $desc . '</td>';
                                    echo '<td class="amount">$' . number_format($total, 2) . '</td>';
                                    echo '</tr>';
                                }
                                // Rentals
                                foreach ($rental_deductions as $rental) {
                                    echo '<tr>';
                                    echo '<td>Rental</td>';
                                    $desc = isset($rental['id']) ? 'Rental Payment - ID: ' . $rental['id'] : 'Rental Payment';
                                    echo '<td>' . $desc . '</td>';
                                    echo '<td class="amount">$' . number_format($rental['amount'], 2) . '</td>';
                                    echo '</tr>';
                                }
                                // Leases
                                foreach ($lease_deductions as $lease) {
                                    echo '<tr>';
                                    echo '<td>Lease</td>';
                                    $desc = isset($lease['id']) ? 'Lease Payment - ID: ' . $lease['id'] : 'Lease Payment';
                                    echo '<td>' . $desc . '</td>';
                                    echo '<td class="amount">$' . number_format($lease['amount'], 2) . '</td>';
                                    echo '</tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Notes -->
                <?php if (!empty($payroll['description'])): ?>
                    <div class="notes-section">
                        <h3><i class="fas fa-sticky-note"></i> Notes</h3>
                        <div class="notes-content">
                            <?php echo nl2br(htmlspecialchars($payroll['description'])); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="report-footer">
                <div class="footer-content">
                    <p>Generated on: <?php echo date('M d, Y H:i:s'); ?></p>
                    <p>Payroll ID: <?php echo $payroll_id; ?></p>
                </div>
            </div>
        </div>
    </div>

    <style>
        .back-button {
            margin-bottom: 1.5rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: var(--text-primary);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: var(--neon-primary);
            color: white;
            transform: translateY(-1px);
        }

        .payroll-report {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            overflow: hidden;
        }

        .report-header {
            background: linear-gradient(135deg, var(--neon-primary), var(--neon-secondary));
            padding: 2rem;
            color: white;
        }

        .header-content h2 {
            margin: 0 0 0.5rem 0;
            font-size: 1.8rem;
        }

        .settlement-week {
            margin: 0 0 1rem 0;
            opacity: 0.9;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .report-body {
            padding: 2rem;
        }

        .info-section,
        .summary-section,
        .details-section,
        .notes-section {
            margin-bottom: 2rem;
        }

        .info-section h3,
        .summary-section h3,
        .details-section h3,
        .notes-section h3 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-size: 1.2rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid var(--glass-border);
        }

        .info-item label {
            font-weight: 600;
            color: var(--text-secondary);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .summary-item {
            text-align: center;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid var(--glass-border);
        }

        .summary-item.net-pay {
            background: linear-gradient(135deg, var(--neon-primary), var(--neon-secondary));
            color: white;
        }

        .summary-value {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .summary-label {
            font-size: 0.9rem;
            opacity: 0.8;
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

        .notes-content {
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid var(--glass-border);
            color: var(--text-primary);
            line-height: 1.6;
        }

        .report-footer {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem 2rem;
            border-top: 1px solid var(--glass-border);
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .report-header {
                padding: 1.5rem;
            }

            .report-body {
                padding: 1.5rem;
            }

            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .footer-content {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</body>

</html>

