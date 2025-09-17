<?php
require_once '../../config/db_connect.php';
session_start(); // Ensure session is started before using $_SESSION
// Handle confirm and delete actions (must be before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
    $payment_id = (int)$_POST['payment_id'];
    if (isset($_POST['confirm'])) {
        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare("SELECT lp.*, l.remaining_balance FROM tblloan_payments lp JOIN tblloans l ON lp.loan_id = l.id WHERE lp.id = ?");
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch();
            if (!$payment) throw new Exception('Payment not found.');
            $new_balance = $payment['remaining_balance'] - $payment['payment_amount'];
            $stmt = $conn->prepare("UPDATE tblloans SET remaining_balance = ?, last_payment_date = ?, last_payment_amount = ?, status = CASE WHEN ? <= 0 THEN 'Completed' ELSE status END WHERE id = ?");
            $stmt->execute([$new_balance, $payment['payment_date'], $payment['payment_amount'], $new_balance, $payment['loan_id']]);
            $stmt = $conn->prepare("UPDATE tblloan_payments SET status = 'Confirmed' WHERE id = ?");
            $stmt->execute([$payment_id]);
            $conn->commit();
            $_SESSION['success_message'] = 'Payment confirmed and loan updated successfully!';
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error_message'] = 'Failed to confirm payment: ' . $e->getMessage();
        }
        header('Location: unconfirmed_payments.php');
        exit();
    } elseif (isset($_POST['delete'])) {
        $stmt = $conn->prepare("DELETE FROM tblloan_payments WHERE id = ?");
        if ($stmt->execute([$payment_id])) {
            $_SESSION['success_message'] = 'Payment deleted successfully!';
        } else {
            $_SESSION['error_message'] = 'Failed to delete payment.';
        }
        header('Location: unconfirmed_payments.php');
        exit();
    }
}
include 'includes/header.php';

// Fetch all unconfirmed payments
$stmt = $conn->query("SELECT lp.*, l.loan_number, u.name as driver_name
    FROM tblloan_payments lp
    JOIN tblloans l ON lp.loan_id = l.id
    JOIN tbluser u ON l.driver_id = u.id
    WHERE lp.status = 'Unconfirmed'
    ORDER BY lp.payment_date DESC, lp.id DESC");
$payments = $stmt->fetchAll();
?>
<div class="max-w-6xl mx-auto mt-10">
    <a href="loans.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Loans
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-list text-blue-500"></i> Unconfirmed Loan Payments
        </h2>
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger mb-4"><?php echo $_SESSION['error_message'];
                                                    unset($_SESSION['error_message']); ?></div>
        <?php endif; ?>
        <?php if (empty($payments)): ?>
            <div class="alert alert-info">No unconfirmed payments found.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Loan #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount Paid</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created By</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['loan_number']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['driver_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    if (!empty($payment['created_by'])) {
                                        $adminStmt = $conn->prepare("SELECT name FROM tbladmin WHERE id = ?");
                                        $adminStmt->execute([$payment['created_by']]);
                                        $admin = $adminStmt->fetch();
                                        echo $admin ? htmlspecialchars($admin['name']) . ' (Admin)' : 'Admin';
                                    } elseif (!empty($payment['created_by_user'])) {
                                        $userStmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
                                        $userStmt->execute([$payment['created_by_user']]);
                                        $user = $userStmt->fetch();
                                        echo $user ? htmlspecialchars($user['name']) . ' (Accounting)' : 'Accounting';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <form method="POST" action="" class="inline-block" style="display:inline;">
                                        <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                        <button type="submit" name="confirm" class="text-blue-600 hover:text-blue-900 font-medium mr-4" style="background:none;border:none;padding:0;cursor:pointer;" title="Confirm Payment">
                                            Confirm
                                        </button>
                                    </form>
                                    <form method="POST" action="" class="inline-block" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this payment?');">
                                        <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                        <button type="submit" name="delete" class="text-red-600 hover:text-red-900 font-medium" style="background:none;border:none;padding:0;cursor:pointer;" title="Delete Payment">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>