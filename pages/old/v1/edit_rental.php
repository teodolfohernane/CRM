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
    header("Location: truck_rentals.php");
    exit();
}

$rental_id = $_GET['id'];

// Get rental details
$stmt = $conn->prepare("
    SELECT tr.*, u.name as driver_name 
    FROM truck_rentals tr
    JOIN tbluser u ON tr.driver_id = u.id
    WHERE tr.id = ?
");
$stmt->execute([$rental_id]);
$rental = $stmt->fetch();

if (!$rental) {
    header("Location: truck_rentals.php");
    exit();
}

// Get all drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Edit Truck Rental</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Edit Truck Rental</h6>
                </nav>
            </div>
        </nav>
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Edit Truck Rental Details</h5>
                        </div>
                        <div class="card-body">
                            <form action="process_rental.php" method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?php echo $rental_id; ?>">

                                <!-- Driver Selection -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Driver Name *</label>
                                        <select class="form-select" name="driver_id" required>
                                            <option value="">Select Driver</option>
                                            <?php foreach ($drivers as $driver): ?>
                                                <option value="<?php echo $driver['id']; ?>" <?php echo $driver['id'] == $rental['driver_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($driver['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Please select a driver
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Agreement Date *</label>
                                        <input type="date" class="form-control" name="agreement_date"
                                            value="<?php echo $rental['agreement_date']; ?>" required>
                                        <div class="invalid-feedback">
                                            Please select an agreement date
                                        </div>
                                    </div>
                                </div>

                                <!-- Truck Details -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Truck Number *</label>
                                        <input type="text" class="form-control" name="truck_number"
                                            placeholder="Enter truck number" required
                                            pattern="[A-Za-z0-9-]+" maxlength="20"
                                            value="<?php echo htmlspecialchars($rental['truck_number']); ?>">
                                        <div class="invalid-feedback">
                                            Please enter a valid truck number
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">VIN *</label>
                                        <input type="text" class="form-control" name="vin_number"
                                            placeholder="Enter VIN" required
                                            pattern="[A-Za-z0-9]{17}" maxlength="17"
                                            value="<?php echo htmlspecialchars($rental['vin_number']); ?>">
                                        <div class="invalid-feedback">
                                            Please enter a valid 17-character VIN
                                        </div>
                                    </div>
                                </div>

                                <!-- Rental Amount -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Rental Amount *</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" name="rental_amount"
                                                placeholder="0.00" step="0.01" min="0" required
                                                value="<?php echo $rental['rental_amount']; ?>">
                                        </div>
                                        <div class="invalid-feedback">
                                            Please enter a valid rental amount
                                        </div>
                                    </div>
                                </div>

                                <!-- Notes -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="3"
                                            placeholder="Enter any additional notes or remarks"><?php echo htmlspecialchars($rental['notes'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <!-- Submit Buttons -->
                                <div class="row">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Save Changes
                                        </button>
                                        <a href="truck_rentals.php" class="btn btn-secondary ms-2">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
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
                                Truck Rentals Management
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

    <script>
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

        // VIN number validation
        document.querySelector('input[name="vin_number"]').addEventListener('input', function(e) {
            this.value = this.value.toUpperCase();
        });
    </script>
</body>

</html>