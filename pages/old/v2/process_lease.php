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

$admin_id = $_SESSION['admin_id'];

// Get the action and validate required parameters
$action = $_POST['action'] ?? '';
$lease_id = isset($_POST['lease_id']) ? intval($_POST['lease_id']) : 0;

if ($lease_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid lease ID']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Get current lease data
    $stmt = $conn->prepare("SELECT * FROM tbllease_purchases WHERE id = ?");
    $stmt->bind_param("i", $lease_id);
    $stmt->execute();
    $lease = $stmt->get_result()->fetch_assoc();

    if (!$lease) {
        throw new Exception("Lease contract not found");
    }

    switch ($action) {
        case 'add_payment':
            // Validate payment data
            $payment_date = $_POST['payment_date'] ?? '';
            $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
            $description = trim($_POST['description'] ?? '');

            if (empty($payment_date)) {
                throw new Exception("Payment date is required");
            }
            if ($amount <= 0) {
                throw new Exception("Payment amount must be greater than 0");
            }

            // Validate payment date is within contract period
            if (strtotime($payment_date) < strtotime($lease['contract_start_date']) || 
                strtotime($payment_date) > strtotime($lease['contract_end_date'])) {
                throw new Exception("Payment date must be within contract period");
            }

            // Insert payment
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_payments (
                lease_id, payment_date, amount, description, created_by
            ) VALUES (?, ?, ?, ?, ?)");
            
            $stmt->bind_param("isdii", $lease_id, $payment_date, $amount, $description, $admin_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error adding payment: " . $stmt->error);
            }

            $payment_id = $conn->insert_id;

            // Log the action
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_history (
                lease_id, action, changed_by, new_values
            ) VALUES (?, 'payment_added', ?, ?)");
            
            $new_values = json_encode([
                'payment_id' => $payment_id,
                'payment_date' => $payment_date,
                'amount' => $amount,
                'description' => $description
            ]);
            
            $stmt->bind_param("iis", $lease_id, $admin_id, $new_values);
            $stmt->execute();

            $message = "Payment added successfully";
            break;

        case 'confirm_payment':
            $payment_id = isset($_POST['payment_id']) ? intval($_POST['payment_id']) : 0;
            
            if ($payment_id <= 0) {
                throw new Exception("Invalid payment ID");
            }

            // Get payment data
            $stmt = $conn->prepare("SELECT * FROM tbllease_purchase_payments WHERE id = ? AND lease_id = ?");
            $stmt->bind_param("ii", $payment_id, $lease_id);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();

            if (!$payment) {
                throw new Exception("Payment not found");
            }

            if ($payment['status'] === 'Confirmed') {
                throw new Exception("Payment is already confirmed");
            }

            // Update payment status
            $stmt = $conn->prepare("UPDATE tbllease_purchase_payments 
                                  SET status = 'Confirmed', confirmed_by = ?, confirmed_at = CURRENT_TIMESTAMP 
                                  WHERE id = ? AND lease_id = ?");
            
            $stmt->bind_param("iii", $admin_id, $payment_id, $lease_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error confirming payment: " . $stmt->error);
            }

            // Log the action
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_history (
                lease_id, action, changed_by, old_values, new_values
            ) VALUES (?, 'payment_confirmed', ?, ?, ?)");
            
            $old_values = json_encode([
                'payment_id' => $payment_id,
                'status' => 'Unconfirmed'
            ]);
            
            $new_values = json_encode([
                'payment_id' => $payment_id,
                'status' => 'Confirmed',
                'confirmed_by' => $admin_id,
                'confirmed_at' => date('Y-m-d H:i:s')
            ]);
            
            $stmt->bind_param("iiss", $lease_id, $admin_id, $old_values, $new_values);
            $stmt->execute();

            $message = "Payment confirmed successfully";
            break;

        case 'update_status':
            $new_status = $_POST['status'] ?? '';
            
            if (!in_array($new_status, ['Active', 'Completed', 'Cancelled'])) {
                throw new Exception("Invalid status");
            }

            if ($lease['status'] === $new_status) {
                throw new Exception("Contract is already in this status");
            }

            // Update contract status
            $stmt = $conn->prepare("UPDATE tbllease_purchases SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $new_status, $lease_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating status: " . $stmt->error);
            }

            // Log the action
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_history (
                lease_id, action, changed_by, old_values, new_values
            ) VALUES (?, ?, ?, ?, ?)");
            
            $action_type = $new_status === 'Completed' ? 'completed' : 
                          ($new_status === 'Cancelled' ? 'cancelled' : 'updated');
            
            $old_values = json_encode(['status' => $lease['status']]);
            $new_values = json_encode(['status' => $new_status]);
            
            $stmt->bind_param("issss", $lease_id, $action_type, $admin_id, $old_values, $new_values);
            $stmt->execute();

            $message = "Contract status updated successfully";
            break;

        default:
            throw new Exception("Invalid action");
    }

    // Commit transaction
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 