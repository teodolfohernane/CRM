<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    switch ($action) {
        case 'add':
            // Validate required fields
            if (
                !isset($_POST['rental_id']) || !isset($_POST['payment_date']) ||
                !isset($_POST['settlement_week']) || !isset($_POST['amount'])
            ) {
                $_SESSION['error'] = "All required fields must be filled out.";
                header("Location: add_rental_payment.php");
                exit();
            }

            $rental_id = $_POST['rental_id'];
            $payment_date = $_POST['payment_date'];
            $settlement_week = $_POST['settlement_week'];
            $amount = floatval($_POST['amount']);
            $notes = $_POST['notes'] ?? '';

            try {
                // Start transaction
                $conn->beginTransaction();

                // Get rental details and total payments
                $stmt = $conn->prepare("SELECT rental_amount, 
                                      (SELECT SUM(amount) FROM truck_rental_payments WHERE rental_id = ?) as total_payments 
                                      FROM truck_rentals WHERE id = ?");
                $stmt->execute([$rental_id, $rental_id]);
                $rental = $stmt->fetch();

                if (!$rental) {
                    throw new Exception("Rental not found.");
                }

                $total_payments = $rental['total_payments'] ?? 0;
                $remaining_balance = $rental['rental_amount'] - $total_payments;

                // Validate payment amount
                if ($amount <= 0) {
                    throw new Exception("Payment amount must be greater than 0.");
                }

                if ($amount > $remaining_balance) {
                    throw new Exception("Payment amount cannot exceed remaining balance.");
                }

                // Insert payment record
                $stmt = $conn->prepare("INSERT INTO truck_rental_payments 
                                      (rental_id, payment_date, settlement_week, amount, notes) 
                                      VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$rental_id, $payment_date, $settlement_week, $amount, $notes]);

                // Commit transaction
                $conn->commit();

                $_SESSION['success'] = "Payment added successfully.";
                header("Location: add_rental_payment.php?rental_id=" . $rental_id);
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                $_SESSION['error'] = "Error: " . $e->getMessage();
                header("Location: add_rental_payment.php?rental_id=" . $rental_id);
                exit();
            }
            break;

        default:
            $_SESSION['error'] = "Invalid action.";
            header("Location: truck_rentals.php");
            exit();
    }
} else {
    header("Location: truck_rentals.php");
    exit();
}
