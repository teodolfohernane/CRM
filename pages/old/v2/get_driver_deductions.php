<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

// Check if driver_id is provided
if (empty($_GET['driver_id'])) {
    die(json_encode(['success' => false, 'message' => 'Driver ID is required']));
}

$driver_id = $_GET['driver_id'];

try {
    $deductions = [
        'autoDeductions' => [],
        'conditionalDeductions' => []
    ];

    // Get active loans
    $stmt = $conn->prepare("SELECT id, loan_number, weekly_payment as amount 
        FROM tblloans 
        WHERE driver_id = ? AND status = 'Active'");
    $stmt->execute([$driver_id]);
    while ($loan = $stmt->fetch()) {
        $deductions['autoDeductions'][] = [
            'type' => 'loan',
            'reference_id' => $loan['id'],
            'description' => "Loan Payment - {$loan['loan_number']}",
            'amount' => $loan['amount']
        ];
    }

    // Get active lease/purchase payments
    $stmt = $conn->prepare("SELECT id, contract_number, weekly_payment as amount 
        FROM tbllease_purchases 
        WHERE driver_id = ? AND status = 'Active'");
    $stmt->execute([$driver_id]);
    while ($lease = $stmt->fetch()) {
        $deductions['autoDeductions'][] = [
            'type' => 'lease',
            'reference_id' => $lease['id'],
            'description' => "Lease Payment - {$lease['contract_number']}",
            'amount' => $lease['amount']
        ];
    }

    // Get unpaid tolls and violations
    $stmt = $conn->prepare("SELECT id, invoice_number, total_amount as amount 
        FROM tbltolls_violations 
        WHERE driver_id = ? AND status = 'Unpaid'");
    $stmt->execute([$driver_id]);
    while ($toll = $stmt->fetch()) {
        $deductions['autoDeductions'][] = [
            'type' => 'toll',
            'reference_id' => $toll['id'],
            'description' => "Toll/Violation - {$toll['invoice_number']}",
            'amount' => $toll['amount']
        ];
    }

    // Get active truck rentals
    $stmt = $conn->prepare("SELECT id, rental_number, weekly_payment as amount 
        FROM tbltruck_rentals 
        WHERE driver_id = ? AND status = 'Active'");
    $stmt->execute([$driver_id]);
    while ($rental = $stmt->fetch()) {
        $deductions['autoDeductions'][] = [
            'type' => 'truck_rental',
            'reference_id' => $rental['id'],
            'description' => "Truck Rental - {$rental['rental_number']}",
            'amount' => $rental['amount']
        ];
    }

    // Add conditional deductions
    $deductions['conditionalDeductions'][] = [
        'type' => 'insurance',
        'description' => 'Insurance Deduction',
        'amount' => 375.00
    ];

    // Add auto-calculated deductions based on contract gross
    // These will be calculated in JavaScript when contract gross is entered
    $deductions['autoDeductions'][] = [
        'type' => 'dispatch',
        'description' => 'Dispatch Fee (5% + $25)',
        'calculation' => 'gross * 0.05 + 25'
    ];

    $deductions['autoDeductions'][] = [
        'type' => 'factoring',
        'description' => 'Factoring Fee (2.25%)',
        'calculation' => 'gross * 0.0225'
    ];

    $deductions['autoDeductions'][] = [
        'type' => 'factoring_fee',
        'description' => 'Factoring Service Fee',
        'amount' => 7.00
    ];

    echo json_encode(['success' => true, 'deductions' => $deductions]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
