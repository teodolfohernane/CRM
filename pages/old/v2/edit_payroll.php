<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in and is accounting
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: payroll.php");
    exit();
}

$payroll_id = $_GET['id'];

// Get payroll details
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name 
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE p.id = ? AND p.status = 'Pending'
");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch();

if (!$payroll) {
    header("Location: payroll.php");
    exit();
}

// Get all drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll();

// Get additions
$additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
$additions->execute([$payroll_id]);
$additions_list = $additions->fetchAll();

// Get deductions
$deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ? ORDER BY type, id");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll();

// Group deductions by type
$grouped_deductions = [
    'auto' => [],
    'manual' => [],
    'conditional' => []
];
foreach ($deductions_list as $deduction) {
    $grouped_deductions[$deduction['type']][] = $deduction;
}
// Always render all auto deductions
$auto_deductions_master = [
    ['description' => 'Authority (10%)', 'amount' => 500.00],
    ['description' => 'Dispatch (5%)', 'amount' => 250.00],
    ['description' => 'Factoring Deduction (2.25%)', 'amount' => 112.50],
    ['description' => 'Factoring Fee ($7)', 'amount' => 7.00],
    ['description' => 'Fuel', 'amount' => ''],
    ['description' => 'Advances', 'amount' => ''],
    ['description' => 'Insurance', 'amount' => '0'],
];
$existing_auto = [];
foreach ($grouped_deductions['auto'] as $ded) {
    $existing_auto[$ded['description']] = $ded;
}
$auto_deductions_to_render = [];
foreach ($auto_deductions_master as $auto) {
    if (isset($existing_auto[$auto['description']])) {
        $auto_deductions_to_render[] = $existing_auto[$auto['description']];
    } else {
        $auto_deductions_to_render[] = [
            'description' => $auto['description'],
            'amount' => $auto['amount'],
            'type' => 'auto'
        ];
    }
}

// Fetch all driver deductions for this payroll and driver
$driver_id = $payroll['driver_id'];

// Fetch all loan payments for this driver (do not filter by payroll_id)
$loans = $conn->prepare("SELECT lp.id, lp.payment_amount, lp.payment_date, l.loan_number, lp.status, lp.payroll_id FROM tblloan_payments lp JOIN tblloans l ON lp.loan_id = l.id WHERE l.driver_id = ? AND (lp.process IS NULL OR lp.process != 'done') ORDER BY lp.payment_date DESC");
$loans->execute([$driver_id]);
$loan_payments = $loans->fetchAll(PDO::FETCH_ASSOC);

// Fetch all tolls/violations for this driver (do not filter by payroll_id)
$tolls = $conn->prepare("SELECT id, invoice_number, total_amount, late_penalty, due_date, description, status, payroll_id FROM tbltolls_violations WHERE driver_id = ? AND (process IS NULL OR process != 'done') ORDER BY due_date ASC");
$tolls->execute([$driver_id]);
$toll_violations = $tolls->fetchAll(PDO::FETCH_ASSOC);

// Fetch all rental payments for this driver (do not filter by payroll_id)
$rentals = $conn->prepare("SELECT trp.id, trp.amount, trp.payment_date, trp.notes, tr.truck_number, trp.status, trp.payroll_id FROM truck_rental_payments trp JOIN truck_rentals tr ON trp.rental_id = tr.id WHERE tr.driver_id = ? AND (trp.process IS NULL OR trp.process != 'done') ORDER BY trp.payment_date DESC");
$rentals->execute([$driver_id]);
$rental_payments = $rentals->fetchAll(PDO::FETCH_ASSOC);

// Fetch all lease payments for this driver (do not filter by payroll_id)
$leases = $conn->prepare("SELECT lpp.id, lpp.amount, lpp.payment_date, lpp.description, lp.contract_number, lpp.status, lpp.payroll_id FROM tbllease_purchase_payments lpp JOIN tbllease_purchases lp ON lpp.lease_id = lp.id WHERE lp.driver_id = ? AND (lpp.process IS NULL OR lpp.process != 'done') ORDER BY lpp.payment_date DESC");
$leases->execute([$driver_id]);
$lease_payments = $leases->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission for editing payroll
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    try {
        // Update payroll main fields
        $stmt = $conn->prepare("UPDATE tblpayroll SET driver_id=?, settlement_week=?, email=?, contract_gross=?, description=? WHERE id=?");
        $stmt->execute([
            $_POST['driver_id'],
            $_POST['settlement_week'],
            $_POST['email'],
            $_POST['contract_gross'],
            $_POST['description'],
            $payroll_id
        ]);

        // Remove old additions and insert new
        $conn->prepare("DELETE FROM tblpayroll_additions WHERE payroll_id = ?")->execute([$payroll_id]);
        if (!empty($_POST['additions'])) {
            $add_stmt = $conn->prepare("INSERT INTO tblpayroll_additions (payroll_id, description, amount) VALUES (?, ?, ?)");
            foreach ($_POST['additions'] as $addition) {
                if (trim($addition['description']) !== '' && is_numeric($addition['amount'])) {
                    $add_stmt->execute([$payroll_id, $addition['description'], $addition['amount']]);
                }
            }
        }

        // Remove old deductions and insert new
        $conn->prepare("DELETE FROM tblpayroll_deductions WHERE payroll_id = ?")->execute([$payroll_id]);
        // Auto deductions
        if (!empty($_POST['auto_deductions'])) {
            $ded_stmt = $conn->prepare("INSERT INTO tblpayroll_deductions (payroll_id, description, amount, type) VALUES (?, ?, ?, 'auto')");
            foreach ($_POST['auto_deductions'] as $deduction) {
                if (
                    isset($deduction['amount']) &&
                    trim($deduction['description']) !== '' &&
                    is_numeric($deduction['amount'])
                ) {
                    $ded_stmt->execute([$payroll_id, $deduction['description'], $deduction['amount']]);
                }
            }
        }
        // Manual deductions
        if (!empty($_POST['manual_deductions'])) {
            $ded_stmt = $conn->prepare("INSERT INTO tblpayroll_deductions (payroll_id, description, amount, type) VALUES (?, ?, ?, 'manual')");
            foreach ($_POST['manual_deductions'] as $deduction) {
                if (
                    isset($deduction['amount']) &&
                    trim($deduction['description']) !== '' &&
                    is_numeric($deduction['amount'])
                ) {
                    $ded_stmt->execute([$payroll_id, $deduction['description'], $deduction['amount']]);
                }
            }
        }

        // Update loan payments
        $checked_loan_ids = isset($_POST['loan_ids']) ? $_POST['loan_ids'] : [];
        foreach ($loan_payments as $loan) {
            if (in_array($loan['id'], $checked_loan_ids)) {
                if ($loan['payroll_id'] != $payroll_id) {
                    $conn->prepare("UPDATE tblloan_payments SET status='Confirmed', payroll_id=? WHERE id=?")
                        ->execute([$payroll_id, $loan['id']]);
                }
            } else {
                if ($loan['payroll_id'] == $payroll_id) {
                    $conn->prepare("UPDATE tblloan_payments SET status='Unconfirmed', payroll_id=NULL WHERE id=?")
                        ->execute([$loan['id']]);
                }
            }
        }
        // Update tolls/violations
        $checked_toll_ids = isset($_POST['toll_ids']) ? $_POST['toll_ids'] : [];
        foreach ($toll_violations as $toll) {
            if (in_array($toll['id'], $checked_toll_ids)) {
                if ($toll['payroll_id'] != $payroll_id) {
                    $conn->prepare("UPDATE tbltolls_violations SET status='Paid', payroll_id=? WHERE id=?")
                        ->execute([$payroll_id, $toll['id']]);
                }
            } else {
                if ($toll['payroll_id'] == $payroll_id) {
                    $conn->prepare("UPDATE tbltolls_violations SET status='Unpaid', payroll_id=NULL WHERE id=?")
                        ->execute([$toll['id']]);
                }
            }
        }
        // Update rental payments
        $checked_rental_ids = isset($_POST['rental_ids']) ? $_POST['rental_ids'] : [];
        foreach ($rental_payments as $rental) {
            if (in_array($rental['id'], $checked_rental_ids)) {
                if ($rental['payroll_id'] != $payroll_id) {
                    $conn->prepare("UPDATE truck_rental_payments SET status='Confirmed', payroll_id=? WHERE id=?")
                        ->execute([$payroll_id, $rental['id']]);
                }
            } else {
                if ($rental['payroll_id'] == $payroll_id) {
                    $conn->prepare("UPDATE truck_rental_payments SET status='Unconfirmed', payroll_id=NULL WHERE id=?")
                        ->execute([$rental['id']]);
                }
            }
        }
        // Update lease payments
        $checked_lease_ids = isset($_POST['lease_ids']) ? $_POST['lease_ids'] : [];
        foreach ($lease_payments as $lease) {
            if (in_array($lease['id'], $checked_lease_ids)) {
                if ($lease['payroll_id'] != $payroll_id) {
                    $conn->prepare("UPDATE tbllease_purchase_payments SET status='Confirmed', payroll_id=? WHERE id=?")
                        ->execute([$payroll_id, $lease['id']]);
                }
            } else {
                if ($lease['payroll_id'] == $payroll_id) {
                    $conn->prepare("UPDATE tbllease_purchase_payments SET status='Unconfirmed', payroll_id=NULL WHERE id=?")
                        ->execute([$lease['id']]);
                }
            }
        }

        $success_message = "Payroll updated successfully!";
        // Refresh data after save
        $stmt = $conn->prepare("
            SELECT p.*, u.name as driver_name 
            FROM tblpayroll p
            JOIN tbluser u ON p.driver_id = u.id
            WHERE p.id = ? AND p.status = 'Pending'
        ");
        $stmt->execute([$payroll_id]);
        $payroll = $stmt->fetch();
        $additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
        $additions->execute([$payroll_id]);
        $additions_list = $additions->fetchAll();
        $deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ? ORDER BY type, id");
        $deductions->execute([$payroll_id]);
        $deductions_list = $deductions->fetchAll();
        $grouped_deductions = ['auto' => [], 'manual' => [], 'conditional' => []];
        foreach ($deductions_list as $deduction) {
            $grouped_deductions[$deduction['type']][] = $deduction;
        }
        $existing_auto = [];
        foreach ($grouped_deductions['auto'] as $ded) {
            $existing_auto[$ded['description']] = $ded;
        }
        $auto_deductions_to_render = [];
        foreach ($auto_deductions_master as $auto) {
            if (isset($existing_auto[$auto['description']])) {
                $auto_deductions_to_render[] = $existing_auto[$auto['description']];
            } else {
                $auto_deductions_to_render[] = [
                    'description' => $auto['description'],
                    'amount' => $auto['amount'],
                    'type' => 'auto'
                ];
            }
        }
    } catch (Exception $e) {
        $error_message = 'Error updating payroll: ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>
<div class="mb-8">
    <a href="payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Payroll
    </a>
    <h1 class="text-3xl font-bold theme-text">Edit Payroll Entry</h1>
    <p class="text-gray-600">Edit the details, additions, and deductions for this payroll entry.</p>
</div>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    <form id="payrollForm" method="POST">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="payroll_id" value="<?php echo $payroll_id; ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Driver</label>
                <select class="block w-full rounded-md border-gray-300 shadow-sm p-2" name="driver_id" required>
                    <option value="">Select Driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?php echo $driver['id']; ?>" <?php echo $driver['id'] == $payroll['driver_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Settlement Week</label>
                <input type="date" class="block w-full rounded-md border-gray-300 shadow-sm p-2" name="settlement_week" value="<?php echo $payroll['settlement_week']; ?>" readonly>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email (Optional)</label>
                <input type="email" class="block w-full rounded-md border-gray-300 shadow-sm p-2" name="email" value="<?php echo htmlspecialchars($payroll['email'] ?? ''); ?>">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Contract Gross</label>
                <input type="number" class="block w-full rounded-md border-gray-300 shadow-sm p-2" name="contract_gross" step="any" min="0" required value="<?php echo $payroll['contract_gross']; ?>">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea class="block w-full rounded-md border-gray-300 shadow-sm p-2" name="description" rows="2"><?php echo htmlspecialchars($payroll['description'] ?? ''); ?></textarea>
            </div>
        </div>
        <div class="mb-8">
            <h3 class="text-lg font-semibold theme-text mb-2">Driver Deduction Summary</h3>
            <div class="p-4 bg-gray-50 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Loan Payments -->
                <div>
                    <h4 class="font-medium text-gray-600 mb-2">Loan Payments</h4>
                    <?php foreach ($loan_payments as $loan): ?>
                        <label class="block mb-1">
                            <input type="checkbox" name="loan_ids[]" value="<?php echo $loan['id']; ?>" <?php echo ($loan['payroll_id'] == $payroll_id) ? 'checked' : ''; ?> data-amount="<?php echo htmlspecialchars($loan['payment_amount']); ?>">
                            Loan #<?php echo htmlspecialchars($loan['loan_number']); ?> | Date: <?php echo htmlspecialchars($loan['payment_date']); ?> | Amount: $<?php echo htmlspecialchars($loan['payment_amount']); ?> | Status: <?php echo htmlspecialchars($loan['status']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <!-- Tolls/Violations -->
                <div>
                    <h4 class="font-medium text-gray-600 mb-2">Tolls and Violations</h4>
                    <?php foreach ($toll_violations as $toll): ?>
                        <label class="block mb-1">
                            <input type="checkbox" name="toll_ids[]" value="<?php echo $toll['id']; ?>" <?php echo ($toll['payroll_id'] == $payroll_id) ? 'checked' : ''; ?> data-amount="<?php echo htmlspecialchars($toll['total_amount'] + $toll['late_penalty']); ?>">
                            Invoice #<?php echo htmlspecialchars($toll['invoice_number']); ?> | Due: <?php echo htmlspecialchars($toll['due_date']); ?> | Amount: $<?php echo htmlspecialchars($toll['total_amount']); ?> + Late: $<?php echo htmlspecialchars($toll['late_penalty']); ?> | Status: <?php echo htmlspecialchars($toll['status']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <!-- Rental Payments -->
                <div>
                    <h4 class="font-medium text-gray-600 mb-2">Rental Payments</h4>
                    <?php foreach ($rental_payments as $rental): ?>
                        <label class="block mb-1">
                            <input type="checkbox" name="rental_ids[]" value="<?php echo $rental['id']; ?>" <?php echo ($rental['payroll_id'] == $payroll_id) ? 'checked' : ''; ?> data-amount="<?php echo htmlspecialchars($rental['amount']); ?>">
                            Truck #<?php echo htmlspecialchars($rental['truck_number']); ?> | Date: <?php echo htmlspecialchars($rental['payment_date']); ?> | Amount: $<?php echo htmlspecialchars($rental['amount']); ?> | Status: <?php echo htmlspecialchars($rental['status']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <!-- Lease Payments -->
                <div>
                    <h4 class="font-medium text-gray-600 mb-2">Lease Payments</h4>
                    <?php foreach ($lease_payments as $lease): ?>
                        <label class="block mb-1">
                            <input type="checkbox" name="lease_ids[]" value="<?php echo $lease['id']; ?>" <?php echo ($lease['payroll_id'] == $payroll_id) ? 'checked' : ''; ?> data-amount="<?php echo htmlspecialchars($lease['amount']); ?>">
                            Contract #<?php echo htmlspecialchars($lease['contract_number']); ?> | Date: <?php echo htmlspecialchars($lease['payment_date']); ?> | Amount: $<?php echo htmlspecialchars($lease['amount']); ?> | Status: <?php echo htmlspecialchars($lease['status']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-semibold theme-text mb-2">Additions</h3>
                    <div id="additions-container" class="space-y-2">
                        <?php foreach ($additions_list as $index => $addition): ?>
                            <div class="flex items-center space-x-2">
                                <input type="text" name="additions[<?php echo $index; ?>][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Description" value="<?php echo htmlspecialchars($addition['description']); ?>">
                                <input type="number" step="any" min="0" name="additions[<?php echo $index; ?>][amount]" class="block w-1/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Amount" value="<?php echo $addition['amount']; ?>">
                                <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="add-addition-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Addition</button>
                </div>
                <div>
                    <h3 class="text-lg font-semibold theme-text mb-2">Deductions</h3>
                    <div class="space-y-3 p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-medium text-gray-600 mb-2">Auto Deductions</h4>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-3">
                            <?php
                            $authority_percent = 10;
                            $dispatch_percent = 5;
                            $factoring_percent = 2.25;
                            foreach ($auto_deductions_to_render as $i => $ded) {
                                $desc = $ded['description'];
                                $amount = $ded['amount'];
                                if (stripos($desc, 'Authority') !== false) {
                                    echo '<div>';
                                    echo '<label class="block text-sm text-gray-600">Authority (<input type="number" step="0.01" min="0" max="100" id="authority_percent" value="' . $authority_percent . '" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>';
                                    echo '<input type="number" step="any" min="0" name="auto_deductions[' . $i . '][amount]" id="deduction_authority" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="' . htmlspecialchars($amount) . '">';
                                    echo '<input type="hidden" name="auto_deductions[' . $i . '][description]" value="Authority (10%)">';
                                    echo '</div>';
                                } elseif (stripos($desc, 'Dispatch') !== false) {
                                    echo '<div>';
                                    echo '<label class="block text-sm text-gray-600">Dispatch (<input type="number" step="0.01" min="0" max="100" id="dispatch_percent" value="' . $dispatch_percent . '" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>';
                                    echo '<input type="number" step="any" min="0" name="auto_deductions[' . $i . '][amount]" id="deduction_dispatch" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="' . htmlspecialchars($amount) . '">';
                                    echo '<input type="hidden" name="auto_deductions[' . $i . '][description]" value="Dispatch (5%)">';
                                    echo '</div>';
                                } elseif (stripos($desc, 'Factoring Deduction') !== false) {
                                    echo '<div>';
                                    echo '<label class="block text-sm text-gray-600">Factoring Deduction (<input type="number" step="0.01" min="0" max="100" id="factoring_percent" value="' . $factoring_percent . '" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>';
                                    echo '<input type="number" step="any" min="0" name="auto_deductions[' . $i . '][amount]" id="deduction_factoring" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="' . htmlspecialchars($amount) . '">';
                                    echo '<input type="hidden" name="auto_deductions[' . $i . '][description]" value="Factoring Deduction (2.25%)">';
                                    echo '</div>';
                                } elseif (stripos($desc, 'Insurance') !== false) {
                                    echo '<div>';
                                    echo '<label class="block text-sm text-gray-600">Insurance</label>';
                                    $insurance_value = (float)$amount;
                                    $insurance_select = '<select name="insurance_select" id="insurance_select" class="block w-full rounded-md border-gray-300 shadow-sm p-2">';
                                    $insurance_select .= '<option value="no" ' . ($insurance_value == 0 ? 'selected' : '') . '>No</option>';
                                    $insurance_select .= '<option value="yes" ' . ($insurance_value == 375 ? 'selected' : '') . '>Yes ($375)</option>';
                                    $insurance_select .= '<option value="other" ' . ($insurance_value != 0 && $insurance_value != 375 ? 'selected' : '') . '>Others</option>';
                                    $insurance_select .= '</select>';
                                    echo $insurance_select;
                                    $show_other = ($insurance_value != 0 && $insurance_value != 375) ? '' : 'disabled';
                                    echo '<input type="number" step="any" min="0" name="auto_deductions[' . $i . '][amount]" id="insurance_other_input" class="block w-full rounded-md border-gray-300 shadow-sm p-2 mt-2" placeholder="Amount" value="' . ($insurance_value != 0 && $insurance_value != 375 ? htmlspecialchars($insurance_value) : ($insurance_value == 375 ? 375 : 0)) . '" ' . $show_other . '>';
                                    echo '<input type="hidden" name="auto_deductions[' . $i . '][description]" value="Insurance">';
                                    echo '</div>';
                                } else {
                                    // Render other auto deductions as before
                                    echo '<div>';
                                    echo '<label class="block text-sm text-gray-600">' . htmlspecialchars($desc) . '</label>';
                                    echo '<input type="number" step="any" min="0" name="auto_deductions[' . $i . '][amount]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="' . htmlspecialchars($amount) . '">';
                                    echo '<input type="hidden" name="auto_deductions[' . $i . '][description]" value="' . htmlspecialchars($desc) . '">';
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                    <div class="mt-4">
                        <h4 class="font-medium text-gray-600 mb-2">Manual Deductions</h4>
                        <div id="manual-deductions-container" class="space-y-2">
                            <?php foreach ($grouped_deductions['manual'] as $index => $ded): ?>
                                <div class="flex items-center space-x-2">
                                    <input type="text" name="manual_deductions[<?php echo $index; ?>][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Description" value="<?php echo htmlspecialchars($ded['description']); ?>">
                                    <input type="number" step="any" min="0" name="manual_deductions[<?php echo $index; ?>][amount]" class="block w-1/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Amount" value="<?php echo $ded['amount']; ?>">
                                    <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" id="add-manual-deduction-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Deduction</button>
                    </div>
                </div>
            </div>
            <div class="p-6 bg-gray-50 rounded-lg h-fit sticky top-8">
                <h3 class="text-xl font-semibold theme-text mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Contract Gross:</span>
                        <span id="summary-gross" class="font-bold theme-text">$<?php echo number_format($payroll['contract_gross'], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Additions:</span>
                        <span id="summary-additions" class="font-bold text-green-600">$<?php echo number_format($total_additions, 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Deductions:</span>
                        <span id="summary-deductions" class="font-bold text-red-600">$<?php echo number_format($total_deductions, 2); ?></span>
                    </div>
                    <hr class="my-3 border-t-2 border-dashed">
                    <div class="flex justify-between items-center text-2xl">
                        <span class="font-bold theme-text">Total Net Pay:</span>
                        <span id="summary-net" class="font-extrabold theme-primary">$<?php echo number_format($net_pay, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="flex justify-end pt-6 border-t border-gray-200">
            <button type="submit" class="theme-primary-bg text-white px-8 py-3 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2 text-lg font-bold">
                <i class="fas fa-save"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        function addDynamicRow(containerId, namePrefix) {
            const container = document.getElementById(containerId);
            const index = container.children.length;
            const row = document.createElement('div');
            row.className = 'flex items-center space-x-2';
            row.innerHTML = `
                <input type="text" name="${namePrefix}[${index}][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Description">
                <input type="number" step="any" min="0" name="${namePrefix}[${index}][amount]" class="block w-1/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Amount">
                <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
            `;
            container.appendChild(row);
            row.querySelector('.remove-row-btn').addEventListener('click', () => {
                row.remove();
                calculateSummary();
            });
            // Attach event listener to new input
            row.querySelectorAll('input').forEach(input => {
                input.addEventListener('input', calculateSummary);
            });
            calculateSummary();
        }
        document.getElementById('add-addition-btn').addEventListener('click', () => addDynamicRow('additions-container', 'additions'));
        document.getElementById('add-manual-deduction-btn').addEventListener('click', () => addDynamicRow('manual-deductions-container', 'manual_deductions'));
        document.querySelectorAll('.remove-row-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.parentElement.remove();
                calculateSummary();
            });
        });

        // --- SUMMARY CALCULATION ---
        function calculateSummary() {
            // Contract Gross
            const gross = parseFloat(document.querySelector('input[name="contract_gross"]').value) || 0;
            // Additions
            let totalAdditions = 0;
            document.querySelectorAll('#additions-container input[type="number"]').forEach(input => {
                totalAdditions += parseFloat(input.value) || 0;
            });
            // Auto Deductions
            let totalDeductions = 0;
            document.querySelectorAll('input[name^="auto_deductions"][name$="[amount]"]').forEach(input => {
                totalDeductions += parseFloat(input.value) || 0;
            });
            // Manual Deductions
            document.querySelectorAll('#manual-deductions-container input[type="number"]').forEach(input => {
                totalDeductions += parseFloat(input.value) || 0;
            });
            // Driver Deduction Summary (checked only)
            document.querySelectorAll('.p-4 input[type="checkbox"]:checked[data-amount]').forEach(input => {
                totalDeductions += parseFloat(input.getAttribute('data-amount')) || 0;
            });
            // Net Pay
            const netPay = gross + totalAdditions - totalDeductions;
            // Update summary fields
            document.getElementById('summary-gross').textContent = '$' + gross.toFixed(2);
            document.getElementById('summary-additions').textContent = '$' + totalAdditions.toFixed(2);
            document.getElementById('summary-deductions').textContent = '$' + totalDeductions.toFixed(2);
            document.getElementById('summary-net').textContent = '$' + netPay.toFixed(2);
        }
        // Attach listeners to all relevant fields
        document.querySelectorAll('input[name="contract_gross"]')?.forEach(input => {
            input.addEventListener('input', calculateSummary);
        });
        document.querySelectorAll('#additions-container input[type="number"]').forEach(input => {
            input.addEventListener('input', calculateSummary);
        });
        document.querySelectorAll('input[name^="auto_deductions"][name$="[amount]"]').forEach(input => {
            input.addEventListener('input', calculateSummary);
        });
        document.querySelectorAll('#manual-deductions-container input[type="number"]').forEach(input => {
            input.addEventListener('input', calculateSummary);
        });
        // Attach listeners to Driver Deduction Summary checkboxes
        document.querySelectorAll('.p-4 input[type="checkbox"][data-amount]').forEach(input => {
            input.addEventListener('change', calculateSummary);
        });
        // Initial calculation
        calculateSummary();

        // --- Editable Percentages and Amounts for Auto Deductions ---
        let authorityAuto = true,
            dispatchAuto = true,
            factoringAuto = true;

        function updateAutoDeductionsFromGrossAndPercent() {
            const gross = parseFloat(document.querySelector('input[name="contract_gross"]').value) || 0;
            const authorityPercent = parseFloat(document.getElementById('authority_percent').value) || 0;
            const dispatchPercent = parseFloat(document.getElementById('dispatch_percent').value) || 0;
            const factoringPercent = parseFloat(document.getElementById('factoring_percent').value) || 0;
            if (authorityAuto) document.getElementById('deduction_authority').value = (gross * authorityPercent / 100).toFixed(2);
            if (dispatchAuto) document.getElementById('deduction_dispatch').value = (gross * dispatchPercent / 100).toFixed(2);
            if (factoringAuto) document.getElementById('deduction_factoring').value = (gross * factoringPercent / 100).toFixed(2);
        }
        document.querySelector('input[name="contract_gross"]').addEventListener('input', function() {
            authorityAuto = dispatchAuto = factoringAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('authority_percent').addEventListener('input', function() {
            authorityAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('dispatch_percent').addEventListener('input', function() {
            dispatchAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('factoring_percent').addEventListener('input', function() {
            factoringAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('deduction_authority').addEventListener('input', function() {
            authorityAuto = false;
            calculateSummary();
        });
        document.getElementById('deduction_dispatch').addEventListener('input', function() {
            dispatchAuto = false;
            calculateSummary();
        });
        document.getElementById('deduction_factoring').addEventListener('input', function() {
            factoringAuto = false;
            calculateSummary();
        });
        // Initial set
        updateAutoDeductionsFromGrossAndPercent();
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var insuranceSelect = document.getElementById('insurance_select');
        var insuranceOtherInput = document.getElementById('insurance_other_input');
        if (insuranceSelect) {
            function updateInsuranceInput() {
                if (insuranceSelect.value === 'no') {
                    insuranceOtherInput.disabled = true;
                    insuranceOtherInput.value = 0;
                } else if (insuranceSelect.value === 'yes') {
                    insuranceOtherInput.disabled = true;
                    insuranceOtherInput.value = 375;
                } else {
                    insuranceOtherInput.disabled = false;
                    if (!insuranceOtherInput.value || insuranceOtherInput.value == 0 || insuranceOtherInput.value == 375) {
                        insuranceOtherInput.value = '';
                    }
                }
                // Always trigger input event for summary
                var event = new Event('input', {
                    bubbles: true
                });
                insuranceOtherInput.dispatchEvent(event);
            }
            insuranceSelect.addEventListener('change', updateInsuranceInput);
            insuranceOtherInput.addEventListener('input', function() {
                calculateSummary();
            });
            updateInsuranceInput();
        }
    });
</script>
<?php include 'includes/footer.php'; ?>