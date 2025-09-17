<?php


session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin or accounting
if (
    (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) ||
    (!isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'accounting'))
) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Get the action
$action = $_POST['action'] ?? '';
$id = $_POST['id'] ?? 0;

try {
    switch ($action) {
        case 'edit':
            try {
                // Validate required fields
                if (empty($_POST['payroll_id']) || empty($_POST['driver_id']) || empty($_POST['contract_gross'])) {
                    throw new Exception("Payroll ID, Driver, and Contract Gross are required fields.");
                }

                // Start transaction
                $conn->beginTransaction();

                // Update main payroll record
                $stmt = $conn->prepare("UPDATE tblpayroll SET 
                    driver_id = ?, 
                    contract_gross = ?, 
                    email = ?, 
                    description = ?, 
                    settlement_week = ? 
                    WHERE id = ? AND status = 'Pending'");

                $stmt->execute([
                    $_POST['driver_id'],
                    floatval($_POST['contract_gross']),
                    $_POST['email'] ?? null,
                    $_POST['description'] ?? null,
                    $_POST['settlement_week'],
                    $_POST['payroll_id']
                ]);

                // Delete existing additions and deductions
                $conn->prepare("DELETE FROM tblpayroll_additions WHERE payroll_id = ?")->execute([$_POST['payroll_id']]);
                $conn->prepare("DELETE FROM tblpayroll_deductions WHERE payroll_id = ?")->execute([$_POST['payroll_id']]);

                // Insert new additions
                if (!empty($_POST['additions'])) {
                    $stmt = $conn->prepare("INSERT INTO tblpayroll_additions (payroll_id, description, amount) VALUES (?, ?, ?)");
                    foreach ($_POST['additions'] as $addition) {
                        if (!empty($addition['description']) && !empty($addition['amount'])) {
                            $stmt->execute([
                                $_POST['payroll_id'],
                                $addition['description'],
                                floatval($addition['amount'])
                            ]);
                        }
                    }
                }

                // Insert new deductions
                if (!empty($_POST['deductions'])) {
                    $stmt = $conn->prepare("INSERT INTO tblpayroll_deductions (payroll_id, description, amount, type) VALUES (?, ?, ?, ?)");
                    foreach ($_POST['deductions'] as $index => $deduction) {
                        // Check if this deduction should be included
                        $include = false;
                        $description = $deduction['description'] ?? '';
                        $amount = $deduction['amount'] ?? 0;
                        $type = $deduction['type'] ?? 'manual';

                        // For auto deductions, check checkbox
                        if ($type === 'auto' || $type === 'conditional') {
                            $include = isset($_POST['deductions'][$index]['include']) && $_POST['deductions'][$index]['include'] == 'on';
                        } else {
                            // For manual deductions, include if they have both description and amount
                            $include = !empty($description) && $amount > 0;
                        }

                        // Only insert if included and has valid data
                        if ($include && !empty($description) && $amount > 0) {
                            $stmt->execute([
                                $_POST['payroll_id'],
                                $description,
                                floatval($amount),
                                $type
                            ]);
                        }
                    }
                }

                // Calculate totals
                $total_additions = $conn->query("SELECT SUM(amount) FROM tblpayroll_additions WHERE payroll_id = {$_POST['payroll_id']}")->fetchColumn() ?? 0;
                $total_deductions = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions WHERE payroll_id = {$_POST['payroll_id']}")->fetchColumn() ?? 0;
                $net_pay = $_POST['contract_gross'] + $total_additions - $total_deductions;

                // Update totals
                $stmt = $conn->prepare("UPDATE tblpayroll SET 
                    total_additions = ?, 
                    total_deductions = ?, 
                    net_pay = ? 
                    WHERE id = ?");

                $stmt->execute([
                    $total_additions,
                    $total_deductions,
                    $net_pay,
                    $_POST['payroll_id']
                ]);

                // Commit transaction
                $conn->commit();

                // Process status updates for checked items
                processStatusUpdates($_POST['payroll_id']);

                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;

        case 'add':
            try {
                // Validate required fields
                if (empty($_POST['driver_id']) || empty($_POST['contract_gross'])) {
                    throw new Exception("Driver and Contract Gross are required fields.");
                }

                // Calculate total additions and deductions from POST
                $additions = isset($_POST['additions']) ? $_POST['additions'] : [];
                $deductions = isset($_POST['deductions']) ? $_POST['deductions'] : [];
                $total_additions = 0;
                foreach ($additions as $addition) {
                    if (!empty($addition['amount'])) {
                        $total_additions += floatval($addition['amount']);
                    }
                }
                $total_deductions = 0;
                foreach ($deductions as $index => $deduction) {
                    $include = true;
                    $type = $deduction['type'] ?? 'manual';
                    if ($type === 'auto' || $type === 'conditional') {
                        $include = isset($deduction['include']) && $deduction['include'] == 'on';
                    } else {
                        $include = !empty($deduction['description']) && floatval($deduction['amount']) > 0;
                    }
                    if ($include && !empty($deduction['amount'])) {
                        $total_deductions += floatval($deduction['amount']);
                    }
                }

                // Start transaction
                $conn->beginTransaction();

                // Determine created_by: must be a valid tbladmin.id
                if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && isset($_SESSION['admin_id'])) {
                    $created_by = intval($_SESSION['admin_id']);
                } else {
                    // If not an admin, find the first admin as a fallback
                    $stmt = $conn->query("SELECT id FROM tbladmin ORDER BY id ASC LIMIT 1");
                    $first_admin = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($first_admin) {
                        $created_by = $first_admin['id'];
                    } else {
                        $created_by = null;
                    }
                }

                // Insert payroll record with totals
                $stmt = $conn->prepare("INSERT INTO tblpayroll (
                    driver_id, contract_gross, email, description, 
                    settlement_week, status, created_by, created_at, total_additions, total_deductions
                ) VALUES (?, ?, ?, ?, ?, 'Pending', ?, NOW(), ?, ?)");

                $stmt->execute([
                    $_POST['driver_id'],
                    floatval($_POST['contract_gross']),
                    $_POST['email'] ?? null,
                    $_POST['description'] ?? null,
                    $_POST['settlement_week'],
                    $created_by,
                    $total_additions,
                    $total_deductions
                ]);

                $payroll_id = $conn->lastInsertId();

                // Handle additions
                if (!empty($_POST['additions'])) {
                    $stmt = $conn->prepare("INSERT INTO tblpayroll_additions (
                        payroll_id, description, amount
                    ) VALUES (?, ?, ?)");

                    foreach ($_POST['additions'] as $addition) {
                        if (!empty($addition['description']) && !empty($addition['amount'])) {
                            $stmt->execute([
                                $payroll_id,
                                $addition['description'],
                                floatval($addition['amount'])
                            ]);
                        }
                    }
                }

                // Insert Driver Data Summary deductions
                $driverSummaryTypes = [
                    'loan_payments' => 'loan',
                    'toll_payments' => 'toll',
                    'rental_payments' => 'rental',
                    'lease_payments' => 'lease'
                ];
                foreach ($driverSummaryTypes as $postKey => $deductionType) {
                    if (!empty($_POST[$postKey])) {
                        $stmt = $conn->prepare("INSERT INTO tblpayroll_deductions (payroll_id, description, amount, type, reference_id) VALUES (?, ?, ?, ?, ?)");
                        foreach ($_POST[$postKey] as $item) {
                            if (isset($item['include']) && $item['include'] == 'on') {
                                $id = $item[$deductionType === 'toll' ? 'toll_id' : 'payment_id'];
                                $amount = $item['amount'];
                                $desc = ucfirst($deductionType) . " Payment - ID: $id";
                                $stmt->execute([$payroll_id, $desc, $amount, $deductionType, $id]);
                                // Update the deduction's payroll_id
                                if ($deductionType === 'loan') {
                                    $conn->prepare("UPDATE tblloan_payments SET payroll_id = ? WHERE id = ?")->execute([$payroll_id, $id]);
                                } elseif ($deductionType === 'toll') {
                                    $conn->prepare("UPDATE tbltolls_violations SET payroll_id = ? WHERE id = ?")->execute([$payroll_id, $id]);
                                } elseif ($deductionType === 'rental') {
                                    $conn->prepare("UPDATE truck_rental_payments SET payroll_id = ? WHERE id = ?")->execute([$payroll_id, $id]);
                                } elseif ($deductionType === 'lease') {
                                    $conn->prepare("UPDATE tbllease_purchase_payments SET payroll_id = ? WHERE id = ?")->execute([$payroll_id, $id]);
                                }
                            }
                        }
                    }
                }

                // Handle deductions
                if (!empty($_POST['deductions'])) {
                    $stmt = $conn->prepare("INSERT INTO tblpayroll_deductions (
                        payroll_id, description, amount, type
                    ) VALUES (?, ?, ?, ?)");

                    foreach ($_POST['deductions'] as $index => $deduction) {
                        $include = true;
                        $description = $deduction['description'] ?? '';
                        $amount = $deduction['amount'] ?? 0;
                        $type = $deduction['type'] ?? 'manual';
                        if ($type === 'auto' || $type === 'conditional') {
                            $include = isset($deduction['include']) && $deduction['include'] == 'on';
                        } else {
                            $include = !empty($description) && $amount > 0;
                        }
                        if ($include && !empty($description) && $amount > 0) {
                            $stmt->execute([
                                $payroll_id,
                                $description,
                                floatval($amount),
                                $type
                            ]);
                        }
                    }
                }

                // After payroll is created, set all this driver's 'Confirmed' loads to 'Processed'
                $updateLoads = $conn->prepare("UPDATE tblloads SET status = 'Processed' WHERE driver_id = ? AND status = 'Confirmed'");
                $updateLoads->execute([$_POST['driver_id']]);

                // Calculate totals
                $total_additions = $conn->query("SELECT SUM(amount) FROM tblpayroll_additions WHERE payroll_id = $payroll_id")->fetchColumn() ?? 0;
                $total_deductions = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions WHERE payroll_id = $payroll_id")->fetchColumn() ?? 0;
                $net_pay = $_POST['contract_gross'] + $total_additions - $total_deductions;

                // Update payroll record with totals
                $stmt = $conn->prepare("UPDATE tblpayroll SET 
                    total_additions = ?, 
                    total_deductions = ?, 
                    net_pay = ? 
                    WHERE id = ?");

                $stmt->execute([
                    $total_additions,
                    $total_deductions,
                    $net_pay,
                    $payroll_id
                ]);

                // Commit transaction
                $conn->commit();

                // Process status updates for checked items
                processStatusUpdates($payroll_id);

                ob_end_clean(); // Discard all previous output
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                ob_end_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
        case 'finalize':
            handleFinalizePayroll();
            break;
        case 'finalize_all':
            handleFinalizeAllPayroll();
            break;
        case 'delete':
            handleDeletePayroll();
            break;
        case 'archive':
            if ($id) {
                $stmt = $conn->prepare("UPDATE tblpayroll SET status = 'Archived' WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
                exit;
            }
            break;
        case 'recover':
            if ($id) {
                $stmt = $conn->prepare("UPDATE tblpayroll SET status = 'Pending' WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
                exit;
            }
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleFinalizePayroll()
{
    global $conn;

    try {
        if (empty($_POST['id'])) {
            throw new Exception("Missing payroll ID");
        }

        // Start transaction
        $conn->beginTransaction();

        // Get payroll entry
        $stmt = $conn->prepare("SELECT * FROM tblpayroll WHERE id = ? AND status = 'Pending'");
        $stmt->execute([$_POST['id']]);
        $payroll = $stmt->fetch();

        if (!$payroll) {
            throw new Exception("Payroll entry not found or already finalized");
        }

        // Determine who is finalizing
        $finalized_by = null;
        $finalized_by_type = null;
        if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && isset($_SESSION['admin_id'])) {
            $finalized_by = $_SESSION['admin_id'];
            $finalized_by_type = 'admin';
        } elseif (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'accounting' && isset($_SESSION['user_id'])) {
            $finalized_by = $_SESSION['user_id'];
            $finalized_by_type = 'accounting';
        } else {
            throw new Exception("Unauthorized: Only admin or accounting can finalize payroll.");
        }

        // Update payroll status
        $stmt = $conn->prepare("UPDATE tblpayroll SET 
            status = 'Finalized',
            finalized_by = ?,
            finalized_by_type = ?,
            finalized_at = NOW()
            WHERE id = ?");
        $stmt->execute([$finalized_by, $finalized_by_type, $_POST['id']]);

        // Set process='done' for all deduction summary items linked to this payroll
        $payroll_id = $_POST['id'];
        $conn->prepare("UPDATE tblloan_payments SET process = 'done' WHERE payroll_id = ?")->execute([$payroll_id]);
        $conn->prepare("UPDATE tbltolls_violations SET process = 'done' WHERE payroll_id = ?")->execute([$payroll_id]);
        $conn->prepare("UPDATE truck_rental_payments SET process = 'done' WHERE payroll_id = ?")->execute([$payroll_id]);
        $conn->prepare("UPDATE tbllease_purchase_payments SET process = 'done' WHERE payroll_id = ?")->execute([$payroll_id]);

        // Update related modules
        updateRelatedModules($payroll);

        // Commit transaction
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Payroll entry finalized successfully']);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleFinalizeAllPayroll()
{
    global $conn;

    try {
        // Start transaction
        $conn->beginTransaction();

        // Get all pending payroll entries for current week
        $stmt = $conn->prepare("SELECT * FROM tblpayroll 
            WHERE settlement_week = ? AND status = 'Pending'");
        $stmt->execute([$_POST['settlement_week']]);
        $payrolls = $stmt->fetchAll();

        if (empty($payrolls)) {
            throw new Exception("No pending payroll entries found");
        }

        // Finalize each payroll entry
        foreach ($payrolls as $payroll) {
            // Update payroll status
            $stmt = $conn->prepare("UPDATE tblpayroll SET 
                status = 'Finalized',
                finalized_by = ?,
                finalized_by_type = 'admin',
                finalized_at = NOW()
                WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id'], $payroll['id']]);

            // Update related modules
            updateRelatedModules($payroll);
        }

        // Commit transaction
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'All payroll entries finalized successfully']);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeletePayroll()
{
    global $conn;

    try {
        if (empty($_POST['id'])) {
            throw new Exception("Missing payroll ID");
        }

        // Start transaction
        $conn->beginTransaction();

        // Check if payroll entry exists and is pending
        $stmt = $conn->prepare("SELECT id FROM tblpayroll 
            WHERE id = ? AND status = 'Pending'");
        $stmt->execute([$_POST['id']]);

        if (!$stmt->fetch()) {
            throw new Exception("Payroll entry not found or cannot be deleted");
        }

        // Delete related records
        $stmt = $conn->prepare("DELETE FROM tblpayroll_additions WHERE payroll_id = ?");
        $stmt->execute([$_POST['id']]);

        $stmt = $conn->prepare("DELETE FROM tblpayroll_deductions WHERE payroll_id = ?");
        $stmt->execute([$_POST['id']]);

        // Delete payroll entry
        $stmt = $conn->prepare("DELETE FROM tblpayroll WHERE id = ?");
        $stmt->execute([$_POST['id']]);

        // Commit transaction
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Payroll entry deleted successfully']);
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateRelatedModules($payroll)
{
    global $conn;

    // Get deductions for this payroll
    $stmt = $conn->prepare("SELECT * FROM tblpayroll_deductions 
        WHERE payroll_id = ? AND type IN ('loan', 'lease', 'toll', 'truck_rental')");
    $stmt->execute([$payroll['id']]);
    $deductions = $stmt->fetchAll();

    foreach ($deductions as $deduction) {
        // Skip if reference_id is NULL
        if (empty($deduction['reference_id'])) {
            continue;
        }

        switch ($deduction['type']) {
            case 'loan':
                // Update loan payment
                $stmt = $conn->prepare("UPDATE tblloans SET 
                    last_payment_date = ?,
                    last_payment_amount = ?,
                    remaining_balance = remaining_balance - ?
                    WHERE id = ?");
                $stmt->execute([
                    $payroll['settlement_week'],
                    $deduction['amount'],
                    $deduction['amount'],
                    $deduction['reference_id']
                ]);
                break;

            case 'lease':
                // For lease payments, reference_id is the payment_id, not lease_id
                // First get the lease_id from the payment record
                $stmt = $conn->prepare("SELECT lease_id FROM tbllease_purchase_payments WHERE id = ?");
                $stmt->execute([$deduction['reference_id']]);
                $payment = $stmt->fetch();

                if ($payment) {
                    // Update the payment status to confirmed
                    $stmt = $conn->prepare("UPDATE tbllease_purchase_payments SET 
                        status = 'Confirmed',
                        confirmed_at = NOW(),
                        confirmed_by = ?
                        WHERE id = ?");
                    $stmt->execute([
                        $_SESSION['admin_id'] ?? $_SESSION['user_id'],
                        $deduction['reference_id']
                    ]);
                }
                break;

            case 'toll':
                // Update toll payment
                $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                    status = 'Paid',
                    paid_by = ?,
                    paid_at = NOW()
                    WHERE id = ?");
                $stmt->execute([
                    $_SESSION['admin_id'] ?? $_SESSION['user_id'],
                    $deduction['reference_id']
                ]);
                break;

            case 'truck_rental':
                // For truck rentals, reference_id is the rental_id
                // Add a new payment record
                $stmt = $conn->prepare("INSERT INTO truck_rental_payments (
                    rental_id, amount, payment_date, notes, created_at
                ) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([
                    $deduction['reference_id'],
                    $deduction['amount'],
                    $payroll['settlement_week'],
                    'Payroll deduction - ' . $payroll['settlement_week']
                ]);
                break;
        }
    }

    // Check for deficit
}

function processStatusUpdates($payroll_id)
{
    global $conn;

    // Debug: log POST data
    file_put_contents(__DIR__ . '/payroll_post_debug.txt', print_r($_POST, true), FILE_APPEND);

    try {
        // Process loan payments
        if (!empty($_POST['loan_payments'])) {
            foreach ($_POST['loan_payments'] as $payment) {
                if (isset($payment['include']) && $payment['include'] == 'on') {
                    $payment_id = $payment['payment_id'];
                    // Get payment and loan info
                    $stmt = $conn->prepare("SELECT lp.*, l.remaining_balance, l.id as loan_id FROM tblloan_payments lp JOIN tblloans l ON lp.loan_id = l.id WHERE lp.id = ?");
                    $stmt->execute([$payment_id]);
                    $row = $stmt->fetch();
                    if ($row) {
                        $new_balance = $row['remaining_balance'] - $row['payment_amount'];
                        // Update loan
                        $stmt = $conn->prepare("UPDATE tblloans SET remaining_balance = ?, last_payment_date = ?, last_payment_amount = ?, status = CASE WHEN ? <= 0 THEN 'Completed' ELSE status END WHERE id = ?");
                        $stmt->execute([$new_balance, $row['payment_date'], $row['payment_amount'], $new_balance, $row['loan_id']]);
                    }
                    // Update loan payment status to confirmed
                    $stmt = $conn->prepare("UPDATE tblloan_payments SET status = 'Confirmed' WHERE id = ?");
                    $stmt->execute([$payment_id]);
                }
            }
        }

        // Process toll payments
        if (!empty($_POST['toll_payments'])) {
            foreach ($_POST['toll_payments'] as $toll) {
                if (isset($toll['include']) && $toll['include'] == 'on') {
                    $toll_id = $toll['toll_id'];
                    // Update toll status to paid
                    $stmt = $conn->prepare("UPDATE tbltolls_violations SET 
                        status = 'Paid',
                        paid_by = ?,
                        paid_at = NOW()
                        WHERE id = ?");
                    $stmt->execute([$_SESSION['admin_id'], $toll_id]);
                }
            }
        }

        // Process rental payments
        if (!empty($_POST['rental_payments'])) {
            foreach ($_POST['rental_payments'] as $payment) {
                if (isset($payment['include']) && $payment['include'] == 'on') {
                    $payment_id = $payment['payment_id'];
                    // Update rental payment status to confirmed
                    $stmt = $conn->prepare("UPDATE truck_rental_payments SET 
                        status = 'Confirmed'
                        WHERE id = ?");
                    $stmt->execute([$payment_id]);
                }
            }
        }

        // Process lease payments
        if (!empty($_POST['lease_payments'])) {
            foreach ($_POST['lease_payments'] as $payment) {
                if (isset($payment['include']) && $payment['include'] == 'on') {
                    $payment_id = $payment['payment_id'];
                    try {
                        $stmt = $conn->prepare("UPDATE tbllease_purchase_payments SET 
                            status = 'Confirmed',
                            confirmed_at = NOW()
                            WHERE id = ?");
                        $stmt->execute([$payment_id]);
                        $rows = $stmt->rowCount();
                        file_put_contents(__DIR__ . '/lease_update_debug.txt', "FORCED: payment_id: $payment_id, rows: $rows\n", FILE_APPEND);
                    } catch (PDOException $e) {
                        file_put_contents(__DIR__ . '/lease_update_debug.txt', "SQL Error: " . $e->getMessage() . "\n", FILE_APPEND);
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Log error but don't fail the payroll save
        error_log("Error processing status updates: " . $e->getMessage());
    }
}
