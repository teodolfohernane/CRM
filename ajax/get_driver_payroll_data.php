<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$driver_id = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : 0;

if ($driver_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid driver ID']);
    exit();
}

try {
    $response = [
        'success' => true,
        'data' => []
    ];

    // 1. Get pending loads and calculate contract gross
    $stmt = $conn->prepare("SELECT id, load_number, rate_amount, origin, destination, load_date 
                           FROM tblloads 
                           WHERE driver_id = ? AND status = 'Confirmed' 
                           ORDER BY load_date DESC");
    $stmt->execute([$driver_id]);
    $pending_loads = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $contract_gross = 0;
    foreach ($pending_loads as $load) {
        $contract_gross += $load['rate_amount'];
    }

    // 2. Get unconfirmed loan payments
    $stmt = $conn->prepare("SELECT lp.id, lp.payment_amount, lp.payment_date, l.loan_number, l.remaining_balance 
                           FROM tblloan_payments lp
                           JOIN tblloans l ON lp.loan_id = l.id
                           WHERE l.driver_id = ? AND lp.status = 'Unconfirmed' 
                           ORDER BY lp.payment_date DESC");
    $stmt->execute([$driver_id]);
    $unconfirmed_loan_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Get unpaid tolls and violations
    $stmt = $conn->prepare("SELECT id, invoice_number, total_amount, late_penalty, due_date, description 
                           FROM tbltolls_violations 
                           WHERE driver_id = ? AND status = 'Unpaid' 
                           ORDER BY due_date ASC");
    $stmt->execute([$driver_id]);
    $unpaid_tolls = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Get unconfirmed rental payments
    $stmt = $conn->prepare("SELECT trp.id, trp.amount, trp.payment_date, trp.notes, tr.truck_number 
                           FROM truck_rental_payments trp
                           JOIN truck_rentals tr ON trp.rental_id = tr.id
                           WHERE tr.driver_id = ? AND trp.status = 'Unconfirmed'
                           ORDER BY trp.payment_date DESC");
    $stmt->execute([$driver_id]);
    $unconfirmed_rental_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 5. Get unconfirmed lease payments
    $stmt = $conn->prepare("SELECT lpp.id, lpp.amount, lpp.payment_date, lpp.description, lp.contract_number 
                           FROM tbllease_purchase_payments lpp
                           JOIN tbllease_purchases lp ON lpp.lease_id = lp.id
                           WHERE lp.driver_id = ? AND lpp.status = 'Unconfirmed'
                           ORDER BY lpp.payment_date DESC");
    $stmt->execute([$driver_id]);
    $unconfirmed_lease_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response['data'] = [
        'contract_gross' => $contract_gross,
        'pending_loads' => $pending_loads,
        'unconfirmed_loan_payments' => $unconfirmed_loan_payments,
        'unpaid_tolls' => $unpaid_tolls,
        'unconfirmed_rental_payments' => $unconfirmed_rental_payments,
        'unconfirmed_lease_payments' => $unconfirmed_lease_payments
    ];

    header('Content-Type: application/json');
    echo json_encode($response);
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
