<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is either admin or accounting
$is_admin = isset($_SESSION['admin_id']) && $_SESSION['user_type'] === 'admin';
$is_accounting = isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'accounting';

if (!$is_admin && !$is_accounting) {
    header("Location: sign-in.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: finalized_payroll.php");
    exit();
}

$payroll_id = $_GET['id'];

// Get payroll details with driver information
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name, u.email as driver_email
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE p.id = ? AND p.status = 'Finalized'
");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch();

if (!$payroll) {
    header("Location: finalized_payroll.php");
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Payroll Report</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <style>
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            background: #fff;
        }

        .report-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #eee;
        }

        .company-logo {
            max-width: 150px;
            margin-bottom: 10px;
        }

        .report-title {
            font-size: 24px;
            font-weight: 600;
            color: #2d3748;
            margin: 10px 0;
        }

        .report-subtitle {
            font-size: 16px;
            color: #718096;
            margin-bottom: 20px;
        }

        .info-section {
            margin-bottom: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            margin-bottom: 10px;
        }

        .info-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 5px;
        }

        .info-value {
            color: #2d3748;
        }

        .amount-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .amount-table th,
        .amount-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .amount-table th {
            background-color: #f8fafc;
            font-weight: 600;
        }

        .amount {
            font-family: monospace;
            font-size: 1.1em;
            text-align: right;
        }

        .total-row {
            font-weight: 600;
            background-color: #f8fafc;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
            font-size: 12px;
            color: #718096;
        }

        .signature-section {
            margin-top: 50px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 10px;
            text-align: center;
        }

        @media print {
            body {
                padding: 0;
            }

            .report-container {
                box-shadow: none;
                border: none;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="report-container">
        <!-- Report Header -->
        <div class="report-header">
            <img src="../assets/img/corp.jpeg" alt="Company Logo" class="company-logo">
            <h1 class="report-title">Payroll Report</h1>
            <p class="report-subtitle">Settlement Week: <?php echo date('M d, Y', strtotime($payroll['settlement_week'])); ?></p>
        </div>

        <!-- Employee Information -->
        <div class="info-section">
            <div class="info-grid">
                <div>
                    <div class="info-item">
                        <div class="info-label">Employee Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($payroll['driver_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($payroll['driver_email'] ?? 'N/A'); ?></div>
                    </div>
                </div>
                <div>
                    <div class="info-item">
                        <div class="info-label">Payroll ID</div>
                        <div class="info-value"><?php echo $payroll_id; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Finalized Date</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($payroll['finalized_at'])); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Earnings Summary -->
        <table class="amount-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="amount">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Contract Gross</td>
                    <td class="amount">$<?php echo number_format($payroll['contract_gross'], 2); ?></td>
                </tr>
                <?php if (!empty($additions_list)): ?>
                    <tr>
                        <td colspan="2" style="font-weight: 600; padding-top: 20px;">Additions</td>
                    </tr>
                    <?php foreach ($additions_list as $addition): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($addition['description']); ?></td>
                            <td class="amount">$<?php echo number_format($addition['amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($deductions_list)): ?>
                    <tr>
                        <td colspan="2" style="font-weight: 600; padding-top: 20px;">Deductions</td>
                    </tr>
                    <?php foreach ($deductions_list as $deduction): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($deduction['description']); ?></td>
                            <td class="amount">$<?php echo number_format($deduction['amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr class="total-row">
                    <td>Total Additions</td>
                    <td class="amount">$<?php echo number_format($payroll['total_additions'], 2); ?></td>
                </tr>
                <tr class="total-row">
                    <td>Total Deductions</td>
                    <td class="amount">$<?php echo number_format($payroll['total_deductions'], 2); ?></td>
                </tr>
                <tr class="total-row">
                    <td>Net Pay</td>
                    <td class="amount">$<?php echo number_format($payroll['net_pay'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($payroll['description'])): ?>
            <div class="info-section">
                <div class="info-label">Notes</div>
                <div class="info-value"><?php echo nl2br(htmlspecialchars($payroll['description'])); ?></div>
            </div>
        <?php endif; ?>

        <!-- Signature Section -->
        <div class="signature-section">
            <div>
                <div class="signature-line">
                    Employee Signature
                </div>
            </div>
            <div>
                <div class="signature-line">
                    Authorized Signature
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>This is a computer-generated document. No signature is required.</p>
            <p>Generated on: <?php echo date('M d, Y H:i:s'); ?></p>
        </div>
    </div>

    <!-- Print Button -->
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;">
            Print Report
        </button>
    </div>
</body>

</html>