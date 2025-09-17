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
    // Get lease contract details
    $stmt = $conn->prepare("SELECT lp.*, CONCAT(d.first_name, ' ', d.last_name) as driver_name
                           FROM tbllease_purchases lp
                           JOIN tbldrivers d ON lp.driver_id = d.id
                           WHERE lp.id = ?");
    $stmt->bind_param("i", $lease_id);
    $stmt->execute();
    $lease = $stmt->get_result()->fetch_assoc();

    if (!$lease) {
        throw new Exception("Lease contract not found");
    }

    // Get payments for this lease
    $stmt = $conn->prepare("SELECT p.*, 
                           CONCAT(a.first_name, ' ', a.last_name) as created_by_name,
                           CONCAT(c.first_name, ' ', c.last_name) as confirmed_by_name
                           FROM tbllease_purchase_payments p
                           LEFT JOIN tbladmin a ON p.created_by = a.id
                           LEFT JOIN tbladmin c ON p.confirmed_by = c.id
                           WHERE p.lease_id = ?
                           ORDER BY p.payment_date DESC, p.created_at DESC");
    $stmt->bind_param("i", $lease_id);
    $stmt->execute();
    $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Calculate totals
    $total_paid = 0;
    $total_confirmed = 0;
    foreach ($payments as $payment) {
        if ($payment['status'] === 'Confirmed') {
            $total_confirmed += $payment['amount'];
        }
        $total_paid += $payment['amount'];
    }
    $remaining = $lease['contract_amount'] - $total_confirmed;

    // Generate HTML for payments table
    ob_start();
    ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Contract Details</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Contract Number:</strong> <?php echo htmlspecialchars($lease['contract_number']); ?></p>
                    <p><strong>Driver:</strong> <?php echo htmlspecialchars($lease['driver_name']); ?></p>
                    <p><strong>Equipment:</strong> <?php echo htmlspecialchars($lease['make'] . ' ' . $lease['model']); ?></p>
                    <p><strong>VIN:</strong> <?php echo htmlspecialchars($lease['vin_number']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Contract Amount:</strong> $<?php echo number_format($lease['contract_amount'], 2); ?></p>
                    <p><strong>Total Paid:</strong> $<?php echo number_format($total_paid, 2); ?></p>
                    <p><strong>Total Confirmed:</strong> $<?php echo number_format($total_confirmed, 2); ?></p>
                    <p><strong>Remaining Balance:</strong> $<?php echo number_format($remaining, 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Payment History</h5>
            <?php if ($lease['status'] === 'Active'): ?>
            <button type="button" class="btn btn-primary btn-sm" onclick="addPayment(<?php echo $lease_id; ?>)">
                <i class="bi bi-plus-lg"></i> Add Payment
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Confirmed By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No payments found</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                            <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($payment['description'] ?? ''); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $payment['status'] === 'Confirmed' ? 'success' : 'warning'; ?>">
                                    <?php echo $payment['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($payment['created_by_name']); ?><br>
                                <small class="text-muted">
                                    <?php echo date('M d, Y H:i', strtotime($payment['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($payment['confirmed_by_name']): ?>
                                <?php echo htmlspecialchars($payment['confirmed_by_name']); ?><br>
                                <small class="text-muted">
                                    <?php echo date('M d, Y H:i', strtotime($payment['confirmed_at'])); ?>
                                </small>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($payment['status'] === 'Unconfirmed'): ?>
                                <button type="button" class="btn btn-success btn-sm" 
                                        onclick="confirmPayment(<?php echo $payment['id']; ?>)">
                                    <i class="bi bi-check-lg"></i> Confirm
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function confirmPayment(paymentId) {
            if (!confirm('Are you sure you want to confirm this payment?')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'confirm_payment');
            formData.append('lease_id', <?php echo $lease_id; ?>);
            formData.append('payment_id', paymentId);

            fetch('process_lease.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error confirming payment');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error confirming payment');
            });
        }
    </script>
    <?php
    $html = ob_get_clean();

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'html' => $html]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 