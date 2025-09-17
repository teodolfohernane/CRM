<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: pending_payroll.php");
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
    header("Location: pending_payroll.php");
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

// --- FIX: Always render all auto deductions ---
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Edit Payroll Entry</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
    <style>
        .deduction-row {
            border-left: 4px solid transparent;
        }

        .deduction-row.auto {
            border-left-color: #0d6efd;
        }

        .deduction-row.manual {
            border-left-color: #dc3545;
        }

        .deduction-row.conditional {
            border-left-color: #ffc107;
        }

        /* Style for manual deduction description input */
        .deduction-row.manual .form-check-label {
            width: 100%;
            margin-bottom: 0;
        }

        .deduction-row.manual .form-check-label input {
            margin-top: 0.25rem;
        }

        /* Ensure proper spacing for manual deductions */
        .deduction-row.manual .form-check {
            margin-bottom: 0;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Edit Payroll Entry</h6>
                </nav>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- Back Button -->
            <div class="row mb-4">
                <div class="col-12">
                    <a href="pending_payroll.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Pending Payroll
                    </a>
                </div>
            </div>

            <!-- Edit Payroll Form -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Edit Payroll Entry</h5>
                        </div>
                        <div class="card-body">
                            <form id="payrollForm" method="POST" action="process_payroll.php">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="payroll_id" value="<?php echo $payroll_id; ?>">

                                <div class="row">
                                    <!-- Basic Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Basic Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Driver</label>
                                                    <select class="form-select" name="driver_id" required onchange="fetchDriverDeductions(this.value)">
                                                        <option value="">Select Driver</option>
                                                        <?php foreach ($drivers as $driver): ?>
                                                            <option value="<?php echo $driver['id']; ?>"
                                                                <?php echo $driver['id'] == $payroll['driver_id'] ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($driver['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Settlement Week</label>
                                                    <input type="date" class="form-control" name="settlement_week"
                                                        value="<?php echo $payroll['settlement_week']; ?>" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Email (Optional)</label>
                                                    <input type="email" class="form-control" name="email"
                                                        value="<?php echo htmlspecialchars($payroll['email'] ?? ''); ?>">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Contract Gross</label>
                                                    <input type="number" class="form-control" name="contract_gross"
                                                        step="0.01" required value="<?php echo $payroll['contract_gross']; ?>"
                                                        onchange="calculateTotals()">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Description</label>
                                                    <textarea class="form-control" name="description" rows="2"><?php
                                                                                                                echo htmlspecialchars($payroll['description'] ?? '');
                                                                                                                ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additions and Deductions -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Additions & Deductions</h6>
                                            </div>
                                            <div class="card-body">
                                                <!-- Additions -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Additions</h6>
                                                    <div id="additionsContainer">
                                                        <?php foreach ($additions_list as $index => $addition): ?>
                                                            <div class="row mb-2">
                                                                <div class="col-md-6">
                                                                    <input type="text" class="form-control"
                                                                        placeholder="Description"
                                                                        name="additions[<?php echo $index; ?>][description]"
                                                                        value="<?php echo htmlspecialchars($addition['description']); ?>">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        placeholder="Amount"
                                                                        name="additions[<?php echo $index; ?>][amount]"
                                                                        step="0.01" value="<?php echo $addition['amount']; ?>"
                                                                        onchange="calculateTotals()">
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <button type="button" class="btn btn-danger btn-sm"
                                                                        onclick="removeAddition(this)">
                                                                        <i class="fas fa-times"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                        onclick="addAddition()">
                                                        <i class="fas fa-plus me-1"></i>Add Addition
                                                    </button>
                                                </div>

                                                <!-- Deductions -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Deductions</h6>
                                                    <div id="deductionsContainer">
                                                        <?php
                                                        $index = 0;
                                                        // Render all auto deductions (from DB or default)
                                                        foreach ($auto_deductions_to_render as $deduction): ?>
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[<?php echo $index; ?>][include]"
                                                                            id="deduction<?php echo $index; ?>"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction<?php echo $index; ?>">
                                                                            <?php echo htmlspecialchars($deduction['description']); ?>
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <?php if ($deduction['description'] === 'Insurance'): ?>
                                                                        <select class="form-select" name="deductions[<?php echo $index; ?>][amount]" onchange="updateInsuranceAmount(this)">
                                                                            <option value="0" <?php echo ($deduction['amount'] == 0) ? 'selected' : ''; ?>>No</option>
                                                                            <option value="375" <?php echo ($deduction['amount'] == 375) ? 'selected' : ''; ?>>Yes ($375)</option>
                                                                        </select>
                                                                    <?php else: ?>
                                                                        <input type="number" class="form-control"
                                                                            value="<?php echo htmlspecialchars($deduction['amount']); ?>"
                                                                            name="deductions[<?php echo $index; ?>][amount]"
                                                                            <?php echo in_array($deduction['description'], ['Fuel', 'Advances']) ? '' : 'readonly'; ?>>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[<?php echo $index; ?>][type]" value="auto">
                                                                    <input type="hidden" name="deductions[<?php echo $index; ?>][description]" value="<?php echo htmlspecialchars($deduction['description']); ?>">
                                                                </div>
                                                            </div>
                                                        <?php $index++;
                                                        endforeach; ?>

                                                        <?php // Display conditional deductions
                                                        foreach ($grouped_deductions['conditional'] as $deduction): ?>
                                                            <div class="row mb-2 deduction-row conditional">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[<?php echo $index; ?>][include]"
                                                                            id="deduction<?php echo $index; ?>"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction<?php echo $index; ?>">
                                                                            <?php echo htmlspecialchars($deduction['description']); ?>
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        value="<?php echo $deduction['amount']; ?>"
                                                                        name="deductions[<?php echo $index; ?>][amount]"
                                                                        readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[<?php echo $index; ?>][type]" value="conditional">
                                                                </div>
                                                            </div>
                                                        <?php $index++;
                                                        endforeach; ?>

                                                        <?php // Display manual deductions
                                                        foreach ($grouped_deductions['manual'] as $deduction): ?>
                                                            <div class="row mb-2 deduction-row manual">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[<?php echo $index; ?>][include]"
                                                                            id="deduction<?php echo $index; ?>"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction<?php echo $index; ?>">
                                                                            <input type="text" class="form-control"
                                                                                placeholder="Description"
                                                                                name="deductions[<?php echo $index; ?>][description]"
                                                                                value="<?php echo htmlspecialchars($deduction['description']); ?>"
                                                                                onchange="calculateTotals()">
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        placeholder="Amount"
                                                                        name="deductions[<?php echo $index; ?>][amount]"
                                                                        step="0.01"
                                                                        value="<?php echo $deduction['amount']; ?>"
                                                                        onchange="calculateTotals()">
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[<?php echo $index; ?>][type]" value="manual">
                                                                    <button type="button" class="btn btn-danger btn-sm"
                                                                        onclick="removeDeduction(this)">
                                                                        <i class="fas fa-times"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        <?php $index++;
                                                        endforeach; ?>
                                                    </div>
                                                    <div class="mt-3">
                                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                            onclick="addManualDeduction()">
                                                            <i class="fas fa-plus me-1"></i>Add Manual Deduction
                                                        </button>
                                                    </div>
                                                </div>

                                                <!-- Summary -->
                                                <div class="card bg-light">
                                                    <div class="card-body">
                                                        <div class="row">
                                                            <div class="col-6">
                                                                <p class="mb-1">Contract Gross:</p>
                                                                <p class="mb-1">Total Additions:</p>
                                                                <p class="mb-1">Total Deductions:</p>
                                                                <p class="mb-0 font-weight-bold">Net Pay:</p>
                                                            </div>
                                                            <div class="col-6 text-end">
                                                                <p class="mb-1" id="summaryGross">$<?php echo number_format($payroll['contract_gross'], 2); ?></p>
                                                                <p class="mb-1" id="summaryAdditions">$<?php echo number_format($payroll['total_additions'], 2); ?></p>
                                                                <p class="mb-1" id="summaryDeductions">$<?php echo number_format($payroll['total_deductions'], 2); ?></p>
                                                                <p class="mb-0 font-weight-bold" id="summaryNet">$<?php echo number_format($payroll['net_pay'], 2); ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Form Actions -->
                                <div class="row mt-4">
                                    <div class="col-12 text-end">
                                        <a href="pending_payroll.php" class="btn btn-light me-2">Cancel</a>
                                        <button type="button" class="btn btn-primary" onclick="submitPayroll()">
                                            <i class="fas fa-save me-2"></i>Save Changes
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <!-- Custom JavaScript -->
    <script>
        // Fetch driver deductions when driver is selected
        function fetchDriverDeductions(driverId) {
            if (!driverId) return;

            fetch(`get_driver_deductions.php?driver_id=${driverId}`)
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('deductionsContainer');
                    container.innerHTML = ''; // Clear existing deductions

                    // Add auto-calculated deductions
                    data.autoDeductions.forEach(deduction => {
                        addDeductionRow(deduction, 'auto');
                    });

                    // Add conditional deductions
                    data.conditionalDeductions.forEach(deduction => {
                        addDeductionRow(deduction, 'conditional');
                    });

                    calculateTotals();
                });
        }

        // Add a new addition row
        function addAddition() {
            const container = document.getElementById('additionsContainer');
            const index = container.children.length;

            const row = document.createElement('div');
            row.className = 'row mb-2';
            row.innerHTML = `
                <div class="col-md-6">
                    <input type="text" class="form-control" 
                           placeholder="Description" name="additions[${index}][description]">
                </div>
                <div class="col-md-4">
                    <input type="number" class="form-control" 
                           placeholder="Amount" name="additions[${index}][amount]" 
                           step="0.01" onchange="calculateTotals()">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger btn-sm" 
                            onclick="removeAddition(this)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;

            container.appendChild(row);
        }

        // Remove an addition row
        function removeAddition(button) {
            button.closest('.row').remove();
            calculateTotals();
        }

        // Add a manual deduction
        function addManualDeduction() {
            const container = document.getElementById('deductionsContainer');
            const index = container.children.length;

            const row = document.createElement('div');
            row.className = 'row mb-2 deduction-row manual';
            row.innerHTML = `
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               name="deductions[${index}][include]" 
                               id="deduction${index}" 
                               onchange="calculateTotals()" checked>
                        <label class="form-check-label" for="deduction${index}">
                            <input type="text" class="form-control" 
                                   placeholder="Description" name="deductions[${index}][description]">
                        </label>
                    </div>
                </div>
                <div class="col-md-4">
                    <input type="number" class="form-control" 
                           placeholder="Amount" name="deductions[${index}][amount]" 
                           step="0.01" onchange="calculateTotals()">
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="deductions[${index}][type]" value="manual">
                    <button type="button" class="btn btn-danger btn-sm" 
                            onclick="removeDeduction(this)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;

            container.appendChild(row);
        }

        // Add a deduction row (for auto and conditional deductions)
        function addDeductionRow(deduction, type) {
            const container = document.getElementById('deductionsContainer');
            const index = container.children.length;

            const row = document.createElement('div');
            row.className = `row mb-2 deduction-row ${type}`;
            row.innerHTML = `
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               name="deductions[${index}][include]" 
                               id="deduction${index}" 
                               onchange="calculateTotals()" checked>
                        <label class="form-check-label" for="deduction${index}">
                            ${deduction.description}
                        </label>
                    </div>
                </div>
                <div class="col-md-4">
                    <input type="number" class="form-control" 
                           value="${deduction.amount}" 
                           name="deductions[${index}][amount]" 
                           readonly>
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="deductions[${index}][type]" value="${type}">
                </div>
            `;

            container.appendChild(row);
        }

        // Remove a deduction row
        function removeDeduction(button) {
            button.closest('.row').remove();
            calculateTotals();
        }

        // Calculate totals
        function calculateTotals() {
            const contractGross = parseFloat(document.querySelector('input[name="contract_gross"]').value) || 0;

            // Calculate additions
            let totalAdditions = 0;
            document.querySelectorAll('input[name^="additions"][name$="[amount]"]').forEach(input => {
                totalAdditions += parseFloat(input.value) || 0;
            });

            // Calculate deductions (including auto deductions and manual deductions)
            let totalDeductions = 0;

            // Handle auto deductions (with checkboxes)
            document.querySelectorAll('input[name^="deductions"][name$="[amount]"]').forEach((input, index) => {
                const checkbox = document.querySelector(`#deduction${index}`);
                if (checkbox && checkbox.checked) {
                    totalDeductions += parseFloat(input.value) || 0;
                }
            });

            // Handle manual deductions (always included if they have values)
            document.querySelectorAll('.deduction-row.manual input[name$="[amount]"]').forEach(input => {
                const amount = parseFloat(input.value) || 0;
                const description = input.closest('.row').querySelector('input[name$="[description]"]').value;
                if (amount > 0 && description.trim() !== '') {
                    totalDeductions += amount;
                }
            });

            // Calculate net pay
            const netPay = contractGross + totalAdditions - totalDeductions;

            // Update summary
            document.getElementById('summaryGross').textContent = `$${contractGross.toFixed(2)}`;
            document.getElementById('summaryAdditions').textContent = `$${totalAdditions.toFixed(2)}`;
            document.getElementById('summaryDeductions').textContent = `$${totalDeductions.toFixed(2)}`;
            document.getElementById('summaryNet').textContent = `$${netPay.toFixed(2)}`;
        }

        // Submit payroll entry
        function submitPayroll() {
            const form = document.getElementById('payrollForm');
            const formData = new FormData(form);

            fetch('process_payroll.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'pending_payroll.php';
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
        }

        // Initialize calculations
        calculateTotals();
    </script>
</body>

</html>