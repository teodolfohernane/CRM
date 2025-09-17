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

// Get driver information
$stmt = $conn->prepare("SELECT name, email FROM tbluser WHERE id = ?");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch();

// Get pay stubs sent to this driver
$stmt = $conn->prepare("
    SELECT p.*, psn.sent_at, psn.is_read, psn.read_at,
           CASE 
               WHEN psn.sent_by_type = 'admin' THEN a.name
               WHEN psn.sent_by_type = 'accounting' THEN u2.name
               ELSE 'Unknown'
           END as sent_by_name
    FROM tblpaystub_notifications psn
    JOIN tblpayroll p ON psn.payroll_id = p.id
    LEFT JOIN tbladmin a ON psn.sent_by = a.id AND psn.sent_by_type = 'admin'
    LEFT JOIN tbluser u2 ON psn.sent_by = u2.id AND psn.sent_by_type = 'accounting'
    WHERE psn.driver_id = ? AND p.status = 'Finalized'
    ORDER BY psn.sent_at DESC
");
$stmt->execute([$driver_id]);
$pay_stubs = $stmt->fetchAll();

// Get specific pay stub if ID is provided
$selected_paystub = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $paystub_id = intval($_GET['id']);
    foreach ($pay_stubs as $stub) {
        if ($stub['id'] == $paystub_id) {
            $selected_paystub = $stub;
            break;
        }
    }
}

// Mark pay stub as read if viewing specific one
if ($selected_paystub && !$selected_paystub['is_read']) {
    $stmt = $conn->prepare("UPDATE tblpaystub_notifications SET is_read = 1, read_at = NOW() WHERE payroll_id = ? AND driver_id = ?");
    $stmt->execute([$selected_paystub['id'], $driver_id]);
    $selected_paystub['is_read'] = 1;
    $selected_paystub['read_at'] = date('Y-m-d H:i:s');
}

// Get additions and deductions for selected pay stub
$additions = [];
$deductions = [];
$total_additions = 0;
$total_deductions = 0;
if ($selected_paystub) {
    // Get additions
    $stmt = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
    $stmt->execute([$selected_paystub['id']]);
    $additions = $stmt->fetchAll();
    foreach ($additions as $add) {
        $total_additions += $add['amount'];
    }
    // Fetch summary deductions
    $loan_deductions = $conn->prepare("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = ?");
    $loan_deductions->execute([$selected_paystub['id']]);
    $loan_rows = $loan_deductions->fetchAll(PDO::FETCH_ASSOC);
    $toll_deductions = $conn->prepare("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = ?");
    $toll_deductions->execute([$selected_paystub['id']]);
    $toll_rows = $toll_deductions->fetchAll(PDO::FETCH_ASSOC);
    $rental_deductions = $conn->prepare("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = ?");
    $rental_deductions->execute([$selected_paystub['id']]);
    $rental_rows = $rental_deductions->fetchAll(PDO::FETCH_ASSOC);
    $lease_deductions = $conn->prepare("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = ?");
    $lease_deductions->execute([$selected_paystub['id']]);
    $lease_rows = $lease_deductions->fetchAll(PDO::FETCH_ASSOC);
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
    $stmt = $conn->prepare("SELECT description, amount, type FROM tblpayroll_deductions WHERE payroll_id = ?");
    $stmt->execute([$selected_paystub['id']]);
    $deductions = $stmt->fetchAll();
    foreach ($deductions as $ded) {
        if (!in_array($ded['description'], $summary_descriptions)) {
            $total_deductions += $ded['amount'];
        }
    }
    $contract_gross = $selected_paystub['contract_gross'];
    $net_pay = $contract_gross + $total_additions - $total_deductions;
}

// Format currency
function formatCurrency($amount)
{
    return '$' . number_format($amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Stubs - Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="page-container">
        <?php renderPageHeader('Pay Stubs', 'View your payroll information'); ?>

        <?php if (empty($pay_stubs)): ?>
            <!-- No Pay Stubs -->
            <div class="card">
                <div class="card-content">
                    <div class="empty-state">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <h3>No Pay Stubs Available</h3>
                        <p>You don't have any pay stubs sent to you yet. Pay stubs will appear here once they are sent by accounting or admin.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Pay Stubs List -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Your Pay Stubs</h3>
                </div>
                <div class="card-content">
                    <div class="paystub-list">
                        <?php foreach ($pay_stubs as $stub): ?>
                            <div class="paystub-item <?php echo ($selected_paystub && $selected_paystub['id'] == $stub['id']) ? 'active' : ''; ?>">
                                <div class="paystub-header">
                                    <div class="paystub-info">
                                        <h4>Settlement Week: <?php echo date('M d, Y', strtotime($stub['settlement_week'])); ?></h4>
                                        <p>Net Pay: <?php echo formatCurrency($stub['net_pay']); ?></p>
                                        <small>Sent by: <?php echo htmlspecialchars($stub['sent_by_name']); ?> on <?php echo date('M d, Y g:i A', strtotime($stub['sent_at'])); ?></small>
                                    </div>
                                    <div class="paystub-actions">
                                        <a href="?id=<?php echo $stub['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if (!$stub['is_read']): ?>
                                            <span class="badge badge-new">New</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if ($selected_paystub): ?>
                <!-- Selected Pay Stub Details -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-invoice-dollar"></i> Pay Stub Details</h3>
                    </div>
                    <div class="card-content">
                        <!-- Employee Information -->
                        <div class="info-section">
                            <h4><i class="fas fa-user"></i> Employee Information</h4>
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Name:</label>
                                    <span><?php echo htmlspecialchars($driver['name']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Email:</label>
                                    <span><?php echo htmlspecialchars($driver['email']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Settlement Week:</label>
                                    <span><?php echo date('M d, Y', strtotime($selected_paystub['settlement_week'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Finalized Date:</label>
                                    <span><?php echo date('M d, Y', strtotime($selected_paystub['finalized_at'])); ?></span>
                                </div>
                                <?php if (!empty($selected_paystub['payroll_attachment'])): ?>
                                    <div class="info-item">
                                        <label>Attachment:</label>
                                        <a href="../../../<?php echo htmlspecialchars($selected_paystub['payroll_attachment']); ?>" download class="btn btn-primary" target="_blank">
                                            <i class="fas fa-download"></i> Download Pay-stub
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Earnings Summary -->
                        <div class="info-section">
                            <h4><i class="fas fa-money-bill-wave"></i> Earnings Summary</h4>
                            <div class="summary-grid">
                                <div class="summary-item">
                                    <label>Contract Gross:</label>
                                    <span class="amount"><?php echo formatCurrency($contract_gross); ?></span>
                                </div>
                                <div class="summary-item">
                                    <label>Total Additions:</label>
                                    <span class="amount positive"><?php echo formatCurrency($total_additions); ?></span>
                                </div>
                                <div class="summary-item">
                                    <label>Total Deductions:</label>
                                    <span class="amount negative"><?php echo formatCurrency($total_deductions); ?></span>
                                </div>
                                <div class="summary-item total">
                                    <label>Net Pay:</label>
                                    <span class="amount <?php echo $net_pay >= 0 ? 'positive' : 'negative'; ?>">
                                        <?php echo formatCurrency($net_pay); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Driver Deduction Summary -->
                        <?php if ($selected_paystub): ?>
                            <div class="info-section">
                                <h4><i class="fas fa-receipt"></i> Driver Deduction Summary</h4>
                                <table class="deduction-table">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Loans
                                        foreach ($loan_rows as $loan) {
                                            echo '<tr>';
                                            echo '<td>Loan</td>';
                                            echo '<td>Loan Payment</td>';
                                            echo '<td>' . formatCurrency($loan['payment_amount']) . '</td>';
                                            echo '</tr>';
                                        }
                                        // Tolls
                                        foreach ($toll_rows as $toll) {
                                            $toll_total = $toll['total_amount'] + $toll['late_penalty'];
                                            echo '<tr>';
                                            echo '<td>Toll</td>';
                                            echo '<td>Toll Payment</td>';
                                            echo '<td>' . formatCurrency($toll_total) . '</td>';
                                            echo '</tr>';
                                        }
                                        // Rentals
                                        foreach ($rental_rows as $rental) {
                                            echo '<tr>';
                                            echo '<td>Rental</td>';
                                            echo '<td>Rental Payment</td>';
                                            echo '<td>' . formatCurrency($rental['amount']) . '</td>';
                                            echo '</tr>';
                                        }
                                        // Leases
                                        foreach ($lease_rows as $lease) {
                                            echo '<tr>';
                                            echo '<td>Lease</td>';
                                            echo '<td>Lease Payment</td>';
                                            echo '<td>' . formatCurrency($lease['amount']) . '</td>';
                                            echo '</tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Additions Details -->
                        <?php if (!empty($additions)): ?>
                            <div class="info-section">
                                <h4><i class="fas fa-plus-circle"></i> Additions Details</h4>
                                <table class="deduction-table">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($additions as $add): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(trim(preg_replace(['/\([^)]+\)/', '/[0-9]+/', '/%/', '/USD/i'], '', $add['description']))); ?></td>
                                                <td><?php echo formatCurrency($add['amount']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Deductions Details -->
                        <?php if (!empty($deductions)): ?>
                            <div class="info-section">
                                <h4><i class="fas fa-minus-circle"></i> Deductions Details</h4>
                                <table class="deduction-table">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deductions as $ded): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(trim(preg_replace(['/\([^)]+\)/', '/[0-9]+/', '/%/', '/USD/i'], '', $ded['description']))); ?></td>
                                                <td><?php echo formatCurrency($ded['amount']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Notes -->
                        <?php if (!empty($selected_paystub['description'])): ?>
                            <div class="info-section">
                                <h4><i class="fas fa-sticky-note"></i> Notes</h4>
                                <div class="notes-content">
                                    <?php echo nl2br(htmlspecialchars($selected_paystub['description'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <style>
        .paystub-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .paystub-item {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.3s ease;
        }

        .paystub-item:hover {
            border-color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .paystub-item.active {
            border-color: var(--primary-color);
            background-color: rgba(var(--primary-color-rgb), 0.05);
            pointer-events: auto;
        }

        .paystub-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .paystub-info h4 {
            margin: 0 0 0.5rem 0;
            color: var(--text-color);
        }

        .paystub-info p {
            margin: 0 0 0.25rem 0;
            font-weight: 600;
            color: var(--primary-color);
        }

        .paystub-info small {
            color: var(--text-muted);
        }

        .paystub-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            position: relative;
            z-index: 10;
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            z-index: 20;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .badge-new {
            background-color: #e74c3c;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .info-section {
            margin-bottom: 2rem;
        }

        .info-section h4 {
            margin-bottom: 1rem;
            color: var(--text-color);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background-color: var(--glass-bg);
            border-radius: 6px;
        }

        .info-item label {
            font-weight: 600;
            color: var(--text-muted);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .summary-item {
            padding: 1rem;
            background-color: var(--glass-bg);
            border-radius: 8px;
            text-align: center;
        }

        .summary-item.total {
            background-color: var(--primary-color);
            color: white;
        }

        .summary-item label {
            display: block;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            opacity: 0.8;
        }

        .summary-item .amount {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .amount.positive {
            color: #10b981;
        }

        .amount.negative {
            color: #ef4444;
        }

        .table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table th {
            background-color: var(--glass-bg);
            font-weight: 600;
        }

        .notes-content {
            padding: 1rem;
            background-color: var(--glass-bg);
            border-radius: 6px;
            white-space: pre-line;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            margin-bottom: 1rem;
            color: var(--text-color);
        }

        .empty-state p {
            color: var(--text-muted);
            max-width: 400px;
            margin: 0 auto;
        }

        .card-actions {
            display: flex;
            gap: 0.5rem;
        }

        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .badge-danger {
            background-color: #ef4444;
            color: white;
        }

        .badge-warning {
            background-color: #f59e0b;
            color: white;
        }

        .deduction-table {
            width: 100%;
            border-collapse: collapse;
        }

        .deduction-table th,
        .deduction-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .deduction-table th {
            background-color: var(--glass-bg);
            font-weight: 600;
        }
    </style>
</body>

</html>

