<?php
session_start();
@file_put_contents(__DIR__ . '/session_debug.txt', date('Y-m-d H:i:s') . "\n" . print_r(
    [
        'session_id' => session_id(),
        'session_vars' => $_SESSION,
        'request_uri' => $_SERVER['REQUEST_URI'],
        'cookies' => $_COOKIE
    ],
    true
) . "\n\n", FILE_APPEND);
ob_start(); // Start output buffering

// For debugging: uncomment the next two lines to see PHP errors
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

require_once '../../../config/db_connect.php';

// Security check for admin or accounting user
if (
    (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) ||
    (!isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'accounting' && $_SESSION['user_type'] !== 'admin'))
) {
    ob_end_clean(); // Clean buffer before sending error
    header('Content-Type: application/json');
    http_response_code(403); // Forbidden
    echo json_encode(['error' => 'You do not have permission to perform this action.']);
    exit;
}

$driver_id = isset($_GET['driver_id']) ? (int)$_GET['driver_id'] : 0;
$final_response = [];

if ($driver_id === 0) {
    http_response_code(400); // Bad Request
    $final_response = ['error' => 'Invalid driver ID.'];
} else {
    try {
        $response = [];

        // 1. Unconfirmed Loan Payments (detailed)
        $stmt = $conn->prepare("
            SELECT lp.id, lp.loan_id, l.loan_number, lp.payment_amount, lp.payment_date
            FROM tblloan_payments lp
            JOIN tblloans l ON lp.loan_id = l.id
            WHERE l.driver_id = ? AND lp.status = 'Unconfirmed'
            ORDER BY lp.payment_date ASC, lp.id ASC
        ");
        $stmt->execute([$driver_id]);
        $response['unconfirmed_loan_payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Unpaid Tolls and Violations (detailed)
        $stmt = $conn->prepare("
            SELECT t.id, t.invoice_number, t.total_amount, t.late_penalty, t.due_date, t.plate_number
            FROM tbltolls_violations t
            WHERE t.driver_id = ? AND t.status = 'Unpaid'
            ORDER BY t.due_date ASC, t.id ASC
        ");
        $stmt->execute([$driver_id]);
        $response['unpaid_tolls'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Unconfirmed Rental Payments (detailed)
        $stmt = $conn->prepare("
            SELECT p.id, r.truck_number, r.vin_number, p.amount, p.payment_date
            FROM truck_rental_payments p
            JOIN truck_rentals r ON p.rental_id = r.id
            WHERE r.driver_id = ? AND p.status = 'Unconfirmed'
            ORDER BY p.payment_date ASC, p.id ASC
        ");
        $stmt->execute([$driver_id]);
        $response['unconfirmed_rental_payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 4. Unconfirmed Lease Payments (detailed)
        $stmt = $conn->prepare("
            SELECT lpp.id, lp.contract_number, lpp.amount, lpp.payment_date
            FROM tbllease_purchase_payments lpp
            JOIN tbllease_purchases lp ON lpp.lease_id = lp.id
            WHERE lp.driver_id = ? AND lpp.status = 'Unconfirmed'
            ORDER BY lpp.payment_date ASC, lpp.id ASC
        ");
        $stmt->execute([$driver_id]);
        $response['unconfirmed_lease_payments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $final_response = ['success' => true, 'data' => $response];
    } catch (PDOException $e) {
        http_response_code(500); // Internal Server Error
        $final_response = [
            'error' => 'Database error.',
            'message' => $e->getMessage() // Provide detailed error for debugging
        ];
    } catch (Exception $e) {
        http_response_code(500); // Internal Server Error
        $final_response = [
            'error' => 'A general error occurred.',
            'message' => $e->getMessage()
        ];
    }
}

ob_end_clean(); // Discard all previous output
header('Content-Type: application/json');
echo json_encode($final_response);
exit;
