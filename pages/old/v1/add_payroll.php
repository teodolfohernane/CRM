<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Get current settlement week (ending Friday)
$current_week = date('Y-m-d', strtotime('next friday'));

// Get active drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add New Payroll Entry</title>
    <?php include '../includes/header_includes.php'; ?>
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

        .driver-data-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .data-table {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }

        .data-table th {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
        }

        .data-table td {
            color: white;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .checkbox-custom {
            transform: scale(1.2);
            margin-right: 8px;
        }

        .total-row {
            background: rgba(255, 255, 255, 0.2);
            font-weight: bold;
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
                    <h6 class="font-weight-bolder mb-0">Add New Payroll Entry</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search...">
                        </div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- Back Button -->
            <div class="row mb-4">
                <div class="col-12">
                    <a href="payroll.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Payroll
                    </a>
                </div>
            </div>

            <!-- Payroll Entry Form -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">New Payroll Entry</h5>
                        </div>
                        <div class="card-body">
                            <form id="payrollForm" method="POST" action="process_payroll.php">
                                <input type="hidden" name="action" value="add">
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
                                                    <select class="form-select" name="driver_id" required onchange="fetchDriverData(this.value)">
                                                        <option value="">Select Driver</option>
                                                        <?php foreach ($drivers as $driver): ?>
                                                            <option value="<?php echo $driver['id']; ?>">
                                                                <?php echo htmlspecialchars($driver['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Settlement Week</label>
                                                    <input type="date" class="form-control" name="settlement_week"
                                                        value="<?php echo $current_week; ?>" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Email (Optional)</label>
                                                    <input type="email" class="form-control" name="email">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Contract Gross</label>
                                                    <input type="number" class="form-control" name="contract_gross"
                                                        step="0.01" required id="contractGrossInput" readonly>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Description</label>
                                                    <textarea class="form-control" name="description" rows="2"></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Driver Data Summary -->
                                        <div class="card mt-4" id="driverDataSection" style="display: none;">
                                            <div class="card-header">
                                                <h6 class="mb-0">Driver Deduction Summary</h6>
                                            </div>
                                            <div class="card-body">
                                                <!-- Unconfirmed Loan Payments -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Unconfirmed Loan Payments</h6>
                                                    <div id="loanPaymentsContainer">
                                                        <!-- Data will be populated by JavaScript -->
                                                    </div>
                                                </div>

                                                <!-- Unpaid Tolls and Violations -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Unpaid Tolls and Violations</h6>
                                                    <div id="unpaidTollsContainer">
                                                        <!-- Data will be populated by JavaScript -->
                                                    </div>
                                                </div>

                                                <!-- Unconfirmed Rental Payments -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Unconfirmed Rental Payments</h6>
                                                    <div id="rentalPaymentsContainer">
                                                        <!-- Data will be populated by JavaScript -->
                                                    </div>
                                                </div>

                                                <!-- Unconfirmed Lease Payments -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Unconfirmed Lease Payments</h6>
                                                    <div id="leasePaymentsContainer">
                                                        <!-- Data will be populated by JavaScript -->
                                                    </div>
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
                                                        <div class="row mb-2">
                                                            <div class="col-md-6">
                                                                <input type="text" class="form-control"
                                                                    placeholder="Description" name="additions[0][description]">
                                                            </div>
                                                            <div class="col-md-4">
                                                                <input type="number" class="form-control"
                                                                    placeholder="Amount" name="additions[0][amount]"
                                                                    step="0.01" onchange="calculateTotals()">
                                                            </div>
                                                            <div class="col-md-2">
                                                                <button type="button" class="btn btn-danger btn-sm"
                                                                    onclick="removeAddition(this)">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                        onclick="addAddition()">
                                                        <i class="fas fa-plus me-1"></i>Add Addition
                                                    </button>
                                                </div>

                                                <!-- Deductions -->
                                                <div class="mb-4">
                                                    <h6 class="mb-3">Deductions</h6>

                                                    <!-- Auto Deductions -->
                                                    <div class="card mb-3">
                                                        <div class="card-header">
                                                            <h6 class="mb-0">Auto Deductions</h6>
                                                        </div>
                                                        <div class="card-body">
                                                            <!-- Authority (10%) -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[0][include]"
                                                                            id="deduction0"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction0">
                                                                            Authority (
                                                                            <input type="number" id="authorityPercent" value="10" min="0" max="100" step="0.01" style="width:60px;display:inline-block;">
                                                                            %)
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        value="500.00"
                                                                        name="deductions[0][amount]"
                                                                        readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[0][type]" value="auto">
                                                                    <input type="hidden" name="deductions[0][description]" value="Authority (10%)">
                                                                </div>
                                                            </div>

                                                            <!-- Dispatch (5%) -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[1][include]"
                                                                            id="deduction1"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction1">
                                                                            Dispatch (
                                                                            <input type="number" id="dispatchPercent" value="5" min="0" max="100" step="0.01" style="width:60px;display:inline-block;">
                                                                            %)
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        value="250.00"
                                                                        name="deductions[1][amount]"
                                                                        readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[1][type]" value="auto">
                                                                    <input type="hidden" name="deductions[1][description]" value="Dispatch (5%)">
                                                                </div>
                                                            </div>

                                                            <!-- Factoring Deduction (2.25%) -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[2][include]"
                                                                            id="deduction2"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction2">
                                                                            Factoring Deduction (
                                                                            <input type="number" id="factoringPercent" value="2.25" min="0" max="100" step="0.01" style="width:60px;display:inline-block;">
                                                                            %)
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        value="112.50"
                                                                        name="deductions[2][amount]"
                                                                        readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[2][type]" value="auto">
                                                                    <input type="hidden" name="deductions[2][description]" value="Factoring Deduction (2.25%)">
                                                                </div>
                                                            </div>

                                                            <!-- Factoring Fee ($7) -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[3][include]"
                                                                            id="deduction3"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction3">
                                                                            Factoring Fee ($7)
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        value="7.00"
                                                                        name="deductions[3][amount]"
                                                                        readonly>
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[3][type]" value="auto">
                                                                    <input type="hidden" name="deductions[3][description]" value="Factoring Fee ($7)">
                                                                </div>
                                                            </div>

                                                            <!-- Fuel -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[4][include]"
                                                                            id="deduction4"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction4">
                                                                            Fuel
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        placeholder="Enter fuel amount"
                                                                        name="deductions[4][amount]"
                                                                        step="0.01" onchange="calculateTotals()">
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[4][type]" value="auto">
                                                                    <input type="hidden" name="deductions[4][description]" value="Fuel">
                                                                </div>
                                                            </div>

                                                            <!-- Advances -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[5][include]"
                                                                            id="deduction5"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction5">
                                                                            Advances
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="number" class="form-control"
                                                                        placeholder="Enter advances amount"
                                                                        name="deductions[5][amount]"
                                                                        step="0.01" onchange="calculateTotals()">
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[5][type]" value="auto">
                                                                    <input type="hidden" name="deductions[5][description]" value="Advances">
                                                                </div>
                                                            </div>

                                                            <!-- Insurance -->
                                                            <div class="row mb-2 deduction-row auto">
                                                                <div class="col-md-6">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox"
                                                                            name="deductions[6][include]"
                                                                            id="deduction6"
                                                                            onchange="calculateTotals()" checked>
                                                                        <label class="form-check-label" for="deduction6">
                                                                            Insurance
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <select class="form-select" name="deductions[6][amount]" onchange="updateInsuranceAmount(this)" id="insuranceSelect">
                                                                        <option value="0">No</option>
                                                                        <option value="375">Yes ($375)</option>
                                                                        <option value="other">Others</option>
                                                                    </select>
                                                                    <input type="number" class="form-control mt-2" name="deductions[6][other_amount]" id="insuranceOtherInput" style="display:none;" placeholder="Enter other amount" step="0.01" onchange="calculateTotals()">
                                                                </div>
                                                                <div class="col-md-2">
                                                                    <input type="hidden" name="deductions[6][type]" value="auto">
                                                                    <input type="hidden" name="deductions[6][description]" value="Insurance">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Manual Deductions -->
                                                    <div class="card mb-3">
                                                        <div class="card-header">
                                                            <h6 class="mb-0">Manual Deductions</h6>
                                                        </div>
                                                        <div class="card-body">
                                                            <div id="deductionsContainer">
                                                                <!-- Additional manual deductions will be added here -->
                                                                <div class="text-muted text-center py-3" id="noManualDeductions">
                                                                    <i class="fas fa-info-circle me-2"></i>
                                                                    No manual deductions added yet. Click the button below to add one.
                                                                </div>
                                                            </div>
                                                            <div class="mt-3">
                                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                                    onclick="addManualDeduction()">
                                                                    <i class="fas fa-plus me-1"></i>Add Manual Deduction
                                                                </button>
                                                            </div>
                                                        </div>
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
                                                                <p class="mb-1" id="summaryGross">$0.00</p>
                                                                <p class="mb-1" id="summaryAdditions">$0.00</p>
                                                                <p class="mb-1" id="summaryDeductions">$0.00</p>
                                                                <p class="mb-0 font-weight-bold" id="summaryNet">$0.00</p>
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
                                        <a href="payroll.php" class="btn btn-light me-2">Cancel</a>
                                        <button type="button" class="btn btn-primary" onclick="submitPayroll()">
                                            <i class="fas fa-save me-2"></i>Save Payroll Entry
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                © <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Payroll Management System
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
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
        let driverData = null;

        // Fetch driver data when driver is selected
        function fetchDriverData(driverId) {
            if (!driverId) {
                document.getElementById('driverDataSection').style.display = 'none';
                return;
            }

            fetch(`../ajax/get_driver_payroll_data.php?driver_id=${driverId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        driverData = data.data;
                        displayDriverData();
                        fetchDriverGross(driverId);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error fetching driver data');
                });
        }

        // Display driver data in tables
        function displayDriverData() {
            if (!driverData) return;

            // Display unconfirmed loan payments
            const loanPaymentsContainer = document.getElementById('loanPaymentsContainer');
            loanPaymentsContainer.innerHTML = '';

            if (driverData.unconfirmed_loan_payments.length === 0) {
                loanPaymentsContainer.innerHTML = '<div class="text-muted text-center py-3">No unconfirmed loan payments</div>';
            } else {
                driverData.unconfirmed_loan_payments.forEach((payment, index) => {
                    const row = document.createElement('div');
                    row.className = 'row mb-2 deduction-row conditional';
                    row.innerHTML = `
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" 
                                       name="loan_payments[${index}][include]" 
                                       id="loanPayment${index}" 
                                       onchange="handleLoanCheckbox(this, ${payment.id}, ${payment.payment_amount})">
                                <label class="form-check-label" for="loanPayment${index}">
                                    Loan #${payment.loan_number} - $${parseFloat(payment.payment_amount).toFixed(2)}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" 
                                   value="${payment.payment_amount}" 
                                   name="loan_payments[${index}][amount]" 
                                   readonly>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="loan_payments[${index}][payment_id]" value="${payment.id}">
                            <input type="hidden" name="loan_payments[${index}][type]" value="loan">
                        </div>
                    `;
                    loanPaymentsContainer.appendChild(row);
                });
            }

            // Display unpaid tolls
            const unpaidTollsContainer = document.getElementById('unpaidTollsContainer');
            unpaidTollsContainer.innerHTML = '';

            if (driverData.unpaid_tolls.length === 0) {
                unpaidTollsContainer.innerHTML = '<div class="text-muted text-center py-3">No unpaid tolls</div>';
            } else {
                driverData.unpaid_tolls.forEach((toll, index) => {
                    const total = parseFloat(toll.total_amount) + parseFloat(toll.late_penalty);
                    const row = document.createElement('div');
                    row.className = 'row mb-2 deduction-row conditional';
                    row.innerHTML = `
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" 
                                       name="toll_payments[${index}][include]" 
                                       id="tollPayment${index}" 
                                       onchange="handleTollCheckbox(this, ${toll.id}, ${total})">
                                <label class="form-check-label" for="tollPayment${index}">
                                    Invoice #${toll.invoice_number} - $${total.toFixed(2)}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" 
                                   value="${total}" 
                                   name="toll_payments[${index}][amount]" 
                                   readonly>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="toll_payments[${index}][toll_id]" value="${toll.id}">
                            <input type="hidden" name="toll_payments[${index}][type]" value="toll">
                        </div>
                    `;
                    unpaidTollsContainer.appendChild(row);
                });
            }

            // Display unconfirmed rental payments
            const rentalPaymentsContainer = document.getElementById('rentalPaymentsContainer');
            rentalPaymentsContainer.innerHTML = '';

            if (driverData.unconfirmed_rental_payments.length === 0) {
                rentalPaymentsContainer.innerHTML = '<div class="text-muted text-center py-3">No unconfirmed rental payments</div>';
            } else {
                driverData.unconfirmed_rental_payments.forEach((payment, index) => {
                    const row = document.createElement('div');
                    row.className = 'row mb-2 deduction-row conditional';
                    row.innerHTML = `
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" 
                                       name="rental_payments[${index}][include]" 
                                       id="rentalPayment${index}" 
                                       onchange="handleRentalCheckbox(this, ${payment.id}, ${payment.amount})">
                                <label class="form-check-label" for="rentalPayment${index}">
                                    Truck #${payment.truck_number} - $${parseFloat(payment.amount).toFixed(2)}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" 
                                   value="${payment.amount}" 
                                   name="rental_payments[${index}][amount]" 
                                   readonly>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="rental_payments[${index}][payment_id]" value="${payment.id}">
                            <input type="hidden" name="rental_payments[${index}][type]" value="rental">
                        </div>
                    `;
                    rentalPaymentsContainer.appendChild(row);
                });
            }

            // Display unconfirmed lease payments
            const leasePaymentsContainer = document.getElementById('leasePaymentsContainer');
            leasePaymentsContainer.innerHTML = '';

            if (driverData.unconfirmed_lease_payments.length === 0) {
                leasePaymentsContainer.innerHTML = '<div class="text-muted text-center py-3">No unconfirmed lease payments</div>';
            } else {
                driverData.unconfirmed_lease_payments.forEach((payment, index) => {
                    const row = document.createElement('div');
                    row.className = 'row mb-2 deduction-row conditional';
                    row.innerHTML = `
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" 
                                       name="lease_payments[${index}][include]" 
                                       id="leasePayment${index}" 
                                       onchange="handleLeaseCheckbox(this, ${payment.id}, ${payment.amount})">
                                <label class="form-check-label" for="leasePayment${index}">
                                    Contract #${payment.contract_number} - $${parseFloat(payment.amount).toFixed(2)}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" 
                                   value="${payment.amount}" 
                                   name="lease_payments[${index}][amount]" 
                                   readonly>
                        </div>
                        <div class="col-md-2">
                            <input type="hidden" name="lease_payments[${index}][payment_id]" value="${payment.id}">
                            <input type="hidden" name="lease_payments[${index}][type]" value="lease">
                        </div>
                    `;
                    leasePaymentsContainer.appendChild(row);
                });
            }

            // Show the driver data section
            document.getElementById('driverDataSection').style.display = 'block';
        }

        // Handle loan checkbox
        function handleLoanCheckbox(checkbox, paymentId, amount) {
            if (checkbox.checked) {
                // Add to manual deductions
                addAutoDeduction(`Loan Payment - ${paymentId}`, amount);
            } else {
                // Remove from manual deductions
                removeAutoDeduction(`Loan Payment - ${paymentId}`);
            }
        }

        // Handle toll checkbox
        function handleTollCheckbox(checkbox, tollId, amount) {
            if (checkbox.checked) {
                // Add to manual deductions
                addAutoDeduction(`Toll Payment - ${tollId}`, amount);
            } else {
                // Remove from manual deductions
                removeAutoDeduction(`Toll Payment - ${tollId}`);
            }
        }

        // Handle rental payment checkbox
        function handleRentalCheckbox(checkbox, paymentId, amount) {
            if (checkbox.checked) {
                // Add to manual deductions
                addAutoDeduction(`Rental Payment - ${paymentId}`, amount);
            } else {
                // Remove from manual deductions
                removeAutoDeduction(`Rental Payment - ${paymentId}`);
            }
        }

        // Handle lease payment checkbox
        function handleLeaseCheckbox(checkbox, paymentId, amount) {
            if (checkbox.checked) {
                // Add to manual deductions
                addAutoDeduction(`Lease Payment - ${paymentId}`, amount);
            } else {
                // Remove from manual deductions
                removeAutoDeduction(`Lease Payment - ${paymentId}`);
            }
        }

        // Add auto deduction to manual deductions section
        function addAutoDeduction(description, amount) {
            const container = document.getElementById('deductionsContainer');
            const noDeductionsMsg = document.getElementById('noManualDeductions');
            const index = container.children.length + 7; // Start after auto deductions

            // Hide the "no deductions" message
            if (noDeductionsMsg) {
                noDeductionsMsg.style.display = 'none';
            }

            const row = document.createElement('div');
            row.className = 'row mb-2 deduction-row manual';
            row.id = `auto-deduction-${description.replace(/\s+/g, '-')}`;
            row.innerHTML = `
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" 
                               name="deductions[${index}][include]" 
                               id="deduction${index}" 
                               onchange="calculateTotals()" checked>
                        <label class="form-check-label" for="deduction${index}">
                            ${description}
                        </label>
                    </div>
                </div>
                <div class="col-md-4">
                    <input type="number" class="form-control" 
                           value="${amount}" 
                           name="deductions[${index}][amount]" 
                           readonly>
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="deductions[${index}][type]" value="auto">
                    <input type="hidden" name="deductions[${index}][description]" value="${description}">
                </div>
            `;

            container.appendChild(row);
            calculateTotals();
        }

        // Remove auto deduction from manual deductions section
        function removeAutoDeduction(description) {
            const elementId = `auto-deduction-${description.replace(/\s+/g, '-')}`;
            const element = document.getElementById(elementId);
            if (element) {
                element.remove();
                calculateTotals();
            }
        }

        // Update insurance amount when dropdown changes
        function updateInsuranceAmount(select) {
            const otherInput = document.getElementById('insuranceOtherInput');
            if (select.value === 'other') {
                otherInput.style.display = 'block';
                otherInput.required = true;
            } else {
                otherInput.style.display = 'none';
                otherInput.required = false;
            }
            calculateTotals();
        }

        // Fetch driver deductions when driver is selected
        function fetchDriverDeductions(driverId) {
            if (!driverId) return;

            fetch(`get_driver_deductions.php?driver_id=${driverId}`)
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('deductionsContainer');
                    container.innerHTML = ''; // Clear existing manual deductions

                    // Add conditional deductions from database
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
            const noDeductionsMsg = document.getElementById('noManualDeductions');
            const index = container.children.length + 7; // Start after auto deductions

            // Hide the "no deductions" message
            if (noDeductionsMsg) {
                noDeductionsMsg.style.display = 'none';
            }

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

        // Add a deduction row (for conditional deductions from database)
        function addDeductionRow(deduction, type) {
            const container = document.getElementById('deductionsContainer');
            const noDeductionsMsg = document.getElementById('noManualDeductions');
            const index = container.children.length + 7; // Start after auto deductions

            // Hide the "no deductions" message
            if (noDeductionsMsg) {
                noDeductionsMsg.style.display = 'none';
            }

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
            const container = document.getElementById('deductionsContainer');
            const noDeductionsMsg = document.getElementById('noManualDeductions');

            button.closest('.row').remove();

            // Show the "no deductions" message if no manual deductions remain
            if (container.children.length === 1 && noDeductionsMsg) { // 1 because of the message div
                noDeductionsMsg.style.display = 'block';
            }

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
            document.querySelectorAll('input[name^="deductions"][name$="[amount]"], select[name^="deductions"][name$="[amount]"]').forEach((input, index) => {
                const checkbox = document.querySelector(`#deduction${index}`);
                // Special handling for insurance (index 6)
                if (index === 6) {
                    const insuranceSelect = document.getElementById('insuranceSelect');
                    if (insuranceSelect && insuranceSelect.value === 'other') {
                        const otherInput = document.getElementById('insuranceOtherInput');
                        if (checkbox && checkbox.checked) {
                            totalDeductions += parseFloat(otherInput.value) || 0;
                        }
                        return; // skip default handling for insurance
                    }
                }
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

            // Ensure all deduction checkboxes are included in form data
            document.querySelectorAll('input[name^="deductions"][name$="[include]"]').forEach((checkbox, index) => {
                if (!checkbox.checked) {
                    // Add a hidden field for unchecked checkboxes
                    const hiddenField = document.createElement('input');
                    hiddenField.type = 'hidden';
                    hiddenField.name = `deductions[${index}][include]`;
                    hiddenField.value = 'off';
                    form.appendChild(hiddenField);
                }
            });

            // Check net pay before submitting
            const netPayText = document.getElementById('summaryNet').textContent.replace('$', '').replace(',', '');
            const netPay = parseFloat(netPayText);
            if (netPay < 0) {
                alert('Net Pay cannot be negative. Please adjust additions or deductions.');
                return;
            }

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

        function fetchDriverGross(driverId) {
            if (!driverId) {
                document.getElementById('contractGrossInput').value = '';
                updateAutoDeductions();
                calculateTotals();
                return;
            }
            fetch('accounting/ajax/get_driver_gross.php?driver_id=' + driverId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('contractGrossInput').value = data.total_gross.toFixed(2);
                    } else {
                        document.getElementById('contractGrossInput').value = '';
                    }
                    updateAutoDeductions();
                    calculateTotals();
                })
                .catch(() => {
                    document.getElementById('contractGrossInput').value = '';
                    updateAutoDeductions();
                    calculateTotals();
                });
        }

        function updateAutoDeductions() {
            const gross = parseFloat(document.getElementById('contractGrossInput').value) || 0;
            const authorityPercent = parseFloat(document.getElementById('authorityPercent').value) || 0;
            const dispatchPercent = parseFloat(document.getElementById('dispatchPercent').value) || 0;
            const factoringPercent = parseFloat(document.getElementById('factoringPercent').value) || 0;
            // Authority
            const authority = (gross * authorityPercent / 100).toFixed(2);
            document.querySelector('input[name="deductions[0][amount]"]').value = authority;
            // Dispatch
            const dispatch = (gross * dispatchPercent / 100).toFixed(2);
            document.querySelector('input[name="deductions[1][amount]"]').value = dispatch;
            // Factoring Deduction
            const factoring = (gross * factoringPercent / 100).toFixed(2);
            document.querySelector('input[name="deductions[2][amount]"]').value = factoring;
        }

        // Call updateAutoDeductions whenever contract gross changes
        const contractGrossInput = document.getElementById('contractGrossInput');
        if (contractGrossInput) {
            contractGrossInput.addEventListener('input', function() {
                updateAutoDeductions();
                calculateTotals();
            });
        }

        // Attach to driver select
        const driverSelect = document.querySelector('select[name="driver_id"]');
        if (driverSelect) {
            driverSelect.addEventListener('change', function() {
                fetchDriverGross(this.value);
            });
        }

        // Add event listeners to the percent inputs to recalculate on change
        document.getElementById('authorityPercent').addEventListener('input', function() {
            updateAutoDeductions();
            calculateTotals();
        });
        document.getElementById('dispatchPercent').addEventListener('input', function() {
            updateAutoDeductions();
            calculateTotals();
        });
        document.getElementById('factoringPercent').addEventListener('input', function() {
            updateAutoDeductions();
            calculateTotals();
        });
    </script>
</body>

</html>