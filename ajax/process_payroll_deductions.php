<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$admin_id = $_SESSION['admin_id'];
$action = $_POST['action'] ?? '';

try {
    $conn->beginTransaction();

    switch ($action) {
        case 'mark_toll_paid':
            $toll_id = intval($_POST['toll_id']);

            // Update toll status to Paid
            $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                status = 'Paid', 
                paid_by = ?, 
                paid_at = NOW() 
                WHERE id = ?");
            $stmt->execute([$admin_id, $toll_id]);

            // Log the action
            $stmt = $conn->prepare("INSERT INTO tbltolls_violations_history (
                toll_id, action, changed_by, new_values
            ) VALUES (?, 'paid', ?, ?)");
            $stmt->execute([$toll_id, $admin_id, json_encode(['status' => 'Paid', 'paid_by' => $admin_id])]);

            break;

        case 'confirm_rental_payment':
            $payment_id = intval($_POST['payment_id']);

            // Update rental payment status to Confirmed
            $stmt = $conn->prepare("UPDATE truck_rental_payments SET 
                status = 'Confirmed' 
                WHERE id = ? AND status = 'Unconfirmed'");
            $stmt->execute([$payment_id]);

            break;

        case 'confirm_lease_payment':
            $payment_id = intval($_POST['payment_id']);

            // Update lease payment status to Confirmed
            $stmt = $conn->prepare("UPDATE tbllease_purchase_payments SET 
                status = 'Confirmed', 
                confirmed_by = ?, 
                confirmed_at = NOW() 
                WHERE id = ? AND status = 'Unconfirmed'");
            $stmt->execute([$admin_id, $payment_id]);

            break;

        case 'confirm_loan_payment':
            $payment_id = intval($_POST['payment_id']);

            // Get payment details
            $stmt = $conn->prepare("SELECT lp.*, l.remaining_balance FROM tblloan_payments lp 
                                   JOIN tblloans l ON lp.loan_id = l.id 
                                   WHERE lp.id = ? AND lp.status = 'Unconfirmed'");
            $stmt->execute([$payment_id]);
            $payment = $stmt->fetch();

            if (!$payment) {
                throw new Exception("Payment not found or already confirmed");
            }

            // Calculate new remaining balance
            $new_balance = $payment['remaining_balance'] - $payment['payment_amount'];

            // Update loan
            $stmt = $conn->prepare("UPDATE tblloans SET 
                remaining_balance = ?,
                last_payment_date = ?,
                last_payment_amount = ?,
                status = CASE 
                    WHEN ? <= 0 THEN 'Completed'
                    ELSE status 
                END
                WHERE id = ?");
            $stmt->execute([$new_balance, $payment['payment_date'], $payment['payment_amount'], $new_balance, $payment['loan_id']]);

            // Update payment status to confirmed
            $stmt = $conn->prepare("UPDATE tblloan_payments SET status = 'Confirmed' WHERE id = ?");
            $stmt->execute([$payment_id]);

            break;

        default:
            throw new Exception('Invalid action');
    }

    $conn->commit();

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
} catch (Exception $e) {
    $conn->rollBack();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
 