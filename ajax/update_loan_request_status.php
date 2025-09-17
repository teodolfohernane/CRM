<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : (isset($_POST['loan_id']) ? intval($_POST['loan_id']) : 0);
$status = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : '';

if (!$id || !in_array($status, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

try {
    $stmt = $conn->prepare('UPDATE tblloan_requests SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
    if ($stmt->rowCount() > 0) {
        // If approved, insert into tblloans if not already present
        if ($status === 'approved') {
            // Fetch the loan request details
            $reqStmt = $conn->prepare('SELECT * FROM tblloan_requests WHERE id = ?');
            $reqStmt->execute([$id]);
            $request = $reqStmt->fetch(PDO::FETCH_ASSOC);
            if ($request) {
                // Generate a unique loan number (e.g., REQ-<id>)
                $loan_number = 'REQ-' . $request['id'];
                // Check if already exists in tblloans
                $check = $conn->prepare('SELECT COUNT(*) FROM tblloans WHERE loan_number = ?');
                $check->execute([$loan_number]);
                if ($check->fetchColumn() == 0) {
                    // Get loan terms from form data
                    $interest_rate = isset($_POST['interest_rate']) ? floatval($_POST['interest_rate']) : 0;
                    $terms = isset($_POST['terms']) ? intval($_POST['terms']) : 0;
                    $first_payment_date = isset($_POST['first_payment_date']) ? $_POST['first_payment_date'] : date('Y-m-d');
                    $collateral = isset($_POST['collateral']) ? $_POST['collateral'] : null;
                    
                    // Calculate derived values
                    $interest_amount = ($request['loan_amount'] * $interest_rate / 100);
                    $payback_amount = $request['loan_amount'] + $interest_amount;
                    $weekly_payment = $terms > 0 ? $payback_amount / $terms : 0;
                    $repayment_due_date = date('Y-m-d', strtotime($first_payment_date . " + " . ($terms * 7) . " days"));
                    
                    // Insert into tblloans with all the calculated fields
                    $insert = $conn->prepare('INSERT INTO tblloans (
                        loan_number, driver_id, purpose, loan_amount, interest_rate, terms, 
                        first_payment_date, repayment_due_date, collateral, interest_amount, 
                        payback_amount, weekly_payment, remaining_balance, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $insert->execute([
                        $loan_number,
                        $request['driver_id'],
                        $request['loan_purpose'],
                        $request['loan_amount'],
                        $interest_rate,
                        $terms,
                        $first_payment_date,
                        $repayment_due_date,
                        $collateral,
                        $interest_amount,
                        $payback_amount,
                        $weekly_payment,
                        $payback_amount, // Initial remaining balance equals payback amount
                        'Active'
                    ]);
                }
            }
        }
        echo json_encode(['success' => true, 'message' => 'Status updated.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No record updated.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 