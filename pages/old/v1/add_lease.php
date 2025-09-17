<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin = getAdminInfo($conn, $admin_id);

// Get active drivers from tbluser where user_type is 'driver'
$stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name");
$stmt->execute();
$drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = intval($_POST['driver_id']);
    $insurance_tags = floatval($_POST['insurance_tags']);
    $repairs = floatval($_POST['repairs']);
    $sellers_fee = floatval($_POST['sellers_fee']);
    $notarization_fee = floatval($_POST['notarization_fee']);
    $equipment_value = floatval($_POST['equipment_value']);
    $contract_amount = floatval($_POST['contract_amount']);
    $contract_start_date = $_POST['contract_start_date'];
    $contract_end_date = $_POST['contract_end_date'];
    $make = trim($_POST['make']);
    $model = trim($_POST['model']);
    $vin_number = trim($_POST['vin_number']);

    // Validate required fields
    $errors = [];
    if ($driver_id <= 0) $errors[] = "Please select a driver";
    if ($insurance_tags < 0) $errors[] = "Insurance/Tags amount cannot be negative";
    if ($repairs < 0) $errors[] = "Repairs amount cannot be negative";
    if ($sellers_fee < 0) $errors[] = "Seller's fee cannot be negative";
    if ($notarization_fee < 0) $errors[] = "Notarization fee cannot be negative";
    if ($equipment_value <= 0) $errors[] = "Equipment value must be greater than 0";
    if ($contract_amount <= 0) $errors[] = "Contract amount must be greater than 0";
    if (empty($contract_start_date)) $errors[] = "Contract start date is required";
    if (empty($contract_end_date)) $errors[] = "Contract end date is required";
    if (strtotime($contract_end_date) <= strtotime($contract_start_date)) {
        $errors[] = "Contract end date must be after start date";
    }
    if (empty($make)) $errors[] = "Make is required";
    if (empty($model)) $errors[] = "Model is required";
    if (empty($vin_number)) $errors[] = "VIN number is required";
    if (strlen($vin_number) !== 17) $errors[] = "VIN number must be 17 characters";

    if (empty($errors)) {
        // Generate unique contract number
        $contract_number = 'LP' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);

        // Start transaction
        $conn->beginTransaction();

        try {
            // Insert lease/purchase contract
            $stmt = $conn->prepare("INSERT INTO tbllease_purchases (
                contract_number, driver_id, insurance_tags, repairs, sellers_fee, notarization_fee,
                equipment_value, contract_amount, contract_start_date, contract_end_date,
                make, model, vin_number, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $contract_number,
                $driver_id,
                $insurance_tags,
                $repairs,
                $sellers_fee,
                $notarization_fee,
                $equipment_value,
                $contract_amount,
                $contract_start_date,
                $contract_end_date,
                $make,
                $model,
                $vin_number,
                $admin_id
            ]);

            $lease_id = $conn->lastInsertId();

            // Log the action
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_history (
                lease_id, action, changed_by, new_values
            ) VALUES (?, 'created', ?, ?)");

            $new_values = json_encode([
                'contract_number' => $contract_number,
                'driver_id' => $driver_id,
                'insurance_tags' => $insurance_tags,
                'repairs' => $repairs,
                'sellers_fee' => $sellers_fee,
                'notarization_fee' => $notarization_fee,
                'equipment_value' => $equipment_value,
                'contract_amount' => $contract_amount,
                'contract_start_date' => $contract_start_date,
                'contract_end_date' => $contract_end_date,
                'make' => $make,
                'model' => $model,
                'vin_number' => $vin_number
            ]);

            $stmt->execute([$lease_id, $admin_id, $new_values]);

            $conn->commit();
            $_SESSION['success_message'] = "Lease/Purchase contract added successfully!";
            header("Location: lease_purchase.php");
            exit();
        } catch (Exception $e) {
            $conn->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add Lease Purchase</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Add New Lease/Purchase Contract</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Type here...">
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
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="needs-validation" novalidate>
                                <div class="row">
                                    <!-- Driver Selection -->
                                    <div class="col-md-6 mb-3">
                                        <label for="driver_id" class="form-label">Driver</label>
                                        <select class="form-select" id="driver_id" name="driver_id" required>
                                            <option value="">Select Driver</option>
                                            <?php foreach ($drivers as $driver): ?>
                                                <option value="<?php echo $driver['id']; ?>"
                                                    <?php echo isset($_POST['driver_id']) && $_POST['driver_id'] == $driver['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($driver['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select a driver</div>
                                    </div>

                                    <!-- Contract Dates -->
                                    <div class="col-md-3 mb-3">
                                        <label for="contract_start_date" class="form-label">Start Date</label>
                                        <input type="date" class="form-control" id="contract_start_date"
                                            name="contract_start_date" required
                                            value="<?php echo isset($_POST['contract_start_date']) ? $_POST['contract_start_date'] : ''; ?>">
                                        <div class="invalid-feedback">Please enter start date</div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="contract_end_date" class="form-label">End Date</label>
                                        <input type="date" class="form-control" id="contract_end_date"
                                            name="contract_end_date" required
                                            value="<?php echo isset($_POST['contract_end_date']) ? $_POST['contract_end_date'] : ''; ?>">
                                        <div class="invalid-feedback">Please enter end date</div>
                                    </div>

                                    <!-- Equipment Details -->
                                    <div class="col-md-4 mb-3">
                                        <label for="make" class="form-label">Make</label>
                                        <input type="text" class="form-control" id="make" name="make" required
                                            value="<?php echo isset($_POST['make']) ? htmlspecialchars($_POST['make']) : ''; ?>">
                                        <div class="invalid-feedback">Please enter make</div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="model" class="form-label">Model</label>
                                        <input type="text" class="form-control" id="model" name="model" required
                                            value="<?php echo isset($_POST['model']) ? htmlspecialchars($_POST['model']) : ''; ?>">
                                        <div class="invalid-feedback">Please enter model</div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="vin_number" class="form-label">VIN Number</label>
                                        <input type="text" class="form-control" id="vin_number" name="vin_number"
                                            required maxlength="17" minlength="17"
                                            value="<?php echo isset($_POST['vin_number']) ? htmlspecialchars($_POST['vin_number']) : ''; ?>">
                                        <div class="invalid-feedback">Please enter a valid 17-character VIN number</div>
                                    </div>

                                    <!-- Financial Details -->
                                    <div class="col-md-3 mb-3">
                                        <label for="insurance_tags" class="form-label">Insurance/Tags</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="insurance_tags"
                                                name="insurance_tags" step="0.01" min="0" required
                                                value="<?php echo isset($_POST['insurance_tags']) ? $_POST['insurance_tags'] : '0.00'; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="repairs" class="form-label">Repairs</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="repairs"
                                                name="repairs" step="0.01" min="0" required
                                                value="<?php echo isset($_POST['repairs']) ? $_POST['repairs'] : '0.00'; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="sellers_fee" class="form-label">Seller's Fee</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="sellers_fee"
                                                name="sellers_fee" step="0.01" min="0" required
                                                value="<?php echo isset($_POST['sellers_fee']) ? $_POST['sellers_fee'] : '0.00'; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="notarization_fee" class="form-label">Notarization Fee</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="notarization_fee"
                                                name="notarization_fee" step="0.01" min="0" required
                                                value="<?php echo isset($_POST['notarization_fee']) ? $_POST['notarization_fee'] : '0.00'; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="equipment_value" class="form-label">Equipment Value</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="equipment_value"
                                                name="equipment_value" step="0.01" min="0.01" required
                                                value="<?php echo isset($_POST['equipment_value']) ? $_POST['equipment_value'] : ''; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>

                                    <!-- Contract Amount -->
                                    <div class="col-md-6 mb-3">
                                        <label for="contract_amount" class="form-label">Contract Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" id="contract_amount"
                                                name="contract_amount" step="0.01" min="0.01" required
                                                value="<?php echo isset($_POST['contract_amount']) ? $_POST['contract_amount'] : ''; ?>">
                                        </div>
                                        <div class="invalid-feedback">Please enter a valid amount</div>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary">Add Contract</button>
                                    <a href="lease_purchase.php" class="btn btn-secondary">Cancel</a>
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
    <script>
        // Scrollbar initialization
        var win = navigator.platform.indexOf('Win') > -1;
        if (win && document.querySelector('#sidenav-scrollbar')) {
            var options = {
                damping: '0.5'
            }
            Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
        }

        // Form validation
        (function() {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Date validation
        document.getElementById('contract_start_date').addEventListener('change', validateDates);
        document.getElementById('contract_end_date').addEventListener('change', validateDates);

        function validateDates() {
            const startDate = document.getElementById('contract_start_date').value;
            const endDate = document.getElementById('contract_end_date').value;

            if (startDate && endDate) {
                if (new Date(endDate) <= new Date(startDate)) {
                    document.getElementById('contract_end_date').setCustomValidity('End date must be after start date');
                } else {
                    document.getElementById('contract_end_date').setCustomValidity('');
                }
            }
        }

        // VIN validation
        document.getElementById('vin_number').addEventListener('input', function(e) {
            const vin = e.target.value.toUpperCase();
            e.target.value = vin;

            if (vin.length !== 17) {
                e.target.setCustomValidity('VIN must be 17 characters');
            } else {
                e.target.setCustomValidity('');
            }
        });
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>