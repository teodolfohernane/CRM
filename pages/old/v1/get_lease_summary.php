<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$lease_id = isset($_GET['lease_id']) ? intval($_GET['lease_id']) : 0;

if ($lease_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid lease ID']);
    exit();
}

try {
    // Get lease contract details with driver info
    $stmt = $conn->prepare("SELECT lp.*, 
                           CONCAT(d.first_name, ' ', d.last_name) as driver_name,
                           d.status as driver_status
                           FROM tbllease_purchases lp
                           JOIN tbldrivers d ON lp.driver_id = d.id
                           WHERE lp.id = ?");
    $stmt->bind_param("i", $lease_id);
    $stmt->execute();
    $lease = $stmt->get_result()->fetch_assoc();

    if (!$lease) {
        throw new Exception("Lease contract not found");
    }

    // Get all payments for this lease
    $stmt = $conn->prepare("SELECT payment_date, amount, status, description
                           FROM tbllease_purchase_payments
                           WHERE lease_id = ?
                           ORDER BY payment_date ASC");
    $stmt->bind_param("i", $lease_id);
    $stmt->execute();
    $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Calculate payment statistics
    $total_paid = 0;
    $total_confirmed = 0;
    $payment_count = count($payments);
    $confirmed_count = 0;
    $monthly_payments = [];
    $payment_history = [];

    foreach ($payments as $payment) {
        $month = date('Y-m', strtotime($payment['payment_date']));
        if (!isset($monthly_payments[$month])) {
            $monthly_payments[$month] = 0;
        }
        $monthly_payments[$month] += $payment['amount'];

        if ($payment['status'] === 'Confirmed') {
            $total_confirmed += $payment['amount'];
            $confirmed_count++;
        }
        $total_paid += $payment['amount'];

        $payment_history[] = [
            'date' => $payment['payment_date'],
            'amount' => $payment['amount'],
            'status' => $payment['status'],
            'description' => $payment['description']
        ];
    }

    // Calculate remaining balance and progress
    $remaining = $lease['contract_amount'] - $total_confirmed;
    $progress = ($total_confirmed / $lease['contract_amount']) * 100;
    $progress = min(100, max(0, $progress)); // Ensure between 0 and 100

    // Generate HTML for summary
    ob_start();
    ?>
    <div class="row">
        <!-- Contract Overview -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Contract Overview</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Contract Number:</strong><br>
                            <?php echo htmlspecialchars($lease['contract_number']); ?></p>
                            <p><strong>Driver:</strong><br>
                            <?php echo htmlspecialchars($lease['driver_name']); ?>
                            <span class="badge bg-<?php echo $lease['driver_status'] === 'Active' ? 'success' : 'danger'; ?>">
                                <?php echo $lease['driver_status']; ?>
                            </span>
                            </p>
                            <p><strong>Equipment:</strong><br>
                            <?php echo htmlspecialchars($lease['make'] . ' ' . $lease['model']); ?><br>
                            <small class="text-muted">VIN: <?php echo htmlspecialchars($lease['vin_number']); ?></small>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Contract Period:</strong><br>
                            <?php echo date('M d, Y', strtotime($lease['contract_start_date'])); ?> to
                            <?php echo date('M d, Y', strtotime($lease['contract_end_date'])); ?></p>
                            <p><strong>Contract Status:</strong><br>
                            <span class="badge bg-<?php 
                                echo $lease['status'] === 'Active' ? 'success' : 
                                    ($lease['status'] === 'Completed' ? 'info' : 'danger'); 
                            ?>">
                                <?php echo $lease['status']; ?>
                            </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Summary -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Payment Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Contract Amount:</strong><br>
                            $<?php echo number_format($lease['contract_amount'], 2); ?></p>
                            <p><strong>Total Paid:</strong><br>
                            $<?php echo number_format($total_paid, 2); ?></p>
                            <p><strong>Total Confirmed:</strong><br>
                            $<?php echo number_format($total_confirmed, 2); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Remaining Balance:</strong><br>
                            $<?php echo number_format($remaining, 2); ?></p>
                            <p><strong>Payment Progress:</strong><br>
                            <?php echo number_format($progress, 1); ?>%</p>
                            <p><strong>Payments Made:</strong><br>
                            <?php echo $confirmed_count; ?> of <?php echo $payment_count; ?> confirmed</p>
                        </div>
                    </div>
                    <div class="progress mt-3" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?php echo $progress; ?>%"
                             aria-valuenow="<?php echo $progress; ?>" 
                             aria-valuemin="0" aria-valuemax="100">
                            <?php echo number_format($progress, 1); ?>%
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Payment Breakdown -->
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Payment Breakdown</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Amount Paid</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($monthly_payments)): ?>
                                <tr>
                                    <td colspan="2" class="text-center">No payments recorded</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($monthly_payments as $month => $amount): ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($month . '-01')); ?></td>
                                    <td>$<?php echo number_format($amount, 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Timeline -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Payment Timeline</h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php if (empty($payment_history)): ?>
                        <p class="text-center text-muted">No payment history available</p>
                        <?php else: ?>
                        <?php foreach ($payment_history as $payment): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker bg-<?php echo $payment['status'] === 'Confirmed' ? 'success' : 'warning'; ?>"></div>
                            <div class="timeline-content">
                                <h6 class="mb-0">
                                    $<?php echo number_format($payment['amount'], 2); ?>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y', strtotime($payment['date'])); ?>
                                    </small>
                                </h6>
                                <?php if ($payment['description']): ?>
                                <p class="mb-0 text-muted"><?php echo htmlspecialchars($payment['description']); ?></p>
                                <?php endif; ?>
                                <span class="badge bg-<?php echo $payment['status'] === 'Confirmed' ? 'success' : 'warning'; ?>">
                                    <?php echo $payment['status']; ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
    .timeline {
        position: relative;
        padding: 20px 0;
    }
    .timeline-item {
        position: relative;
        padding-left: 40px;
        margin-bottom: 20px;
    }
    .timeline-marker {
        position: absolute;
        left: 0;
        top: 0;
        width: 15px;
        height: 15px;
        border-radius: 50%;
    }
    .timeline-content {
        padding: 10px;
        background: #f8f9fa;
        border-radius: 4px;
    }
    </style>
    <?php
    $html = ob_get_clean();

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'html' => $html]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 