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

// Get load ID from URL
$load_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$load_id) {
    header("Location: loads.php");
    exit();
}

// Get load details
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name 
                       FROM tblloads l 
                       JOIN tbluser u ON l.driver_id = u.id 
                       WHERE l.id = ?");
$stmt->execute([$load_id]);
$load = $stmt->fetch();

if (!$load) {
    header("Location: loads.php");
    exit();
}

// Check if load is confirmed
if ($load['status'] === 'Confirmed') {
    header("Location: loads.php");
    exit();
}

// Get active drivers
$stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name");
$stmt->execute();
$drivers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Edit Load</title>
    <!-- Fonts and icons -->
    <link rel="icon" type="image/png" href="../assets/img/corp.jpeg">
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
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Edit Load</h6>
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
                    <a href="loads.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Loads
                    </a>
                </div>
            </div>

            <!-- Load Entry Form -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Edit Load: <?php echo htmlspecialchars($load['load_number']); ?></h5>
                        </div>
                        <div class="card-body">
                            <form id="loadForm" method="POST" action="process_load.php">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?php echo $load['id']; ?>">
                                <div class="row">
                                    <!-- Basic Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Basic Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="carrier">Carrier</label>
                                                            <input type="text" class="form-control" id="carrier" name="carrier" value="<?php echo htmlspecialchars($load['carrier']); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="company">Company</label>
                                                            <input type="text" class="form-control" id="company" name="company" value="<?php echo htmlspecialchars($load['company']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="load_date">Load Date</label>
                                                            <input type="date" class="form-control" id="load_date" name="load_date" value="<?php echo $load['load_date']; ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="load_number">Load Number</label>
                                                            <input type="text" class="form-control" id="load_number" name="load_number" value="<?php echo htmlspecialchars($load['load_number']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="driver_id">Driver</label>
                                                            <select class="form-control" id="driver_id" name="driver_id" required>
                                                                <?php foreach ($drivers as $driver): ?>
                                                                    <option value="<?php echo $driver['id']; ?>" <?php echo $driver['id'] == $load['driver_id'] ? 'selected' : ''; ?>>
                                                                        <?php echo htmlspecialchars($driver['name']); ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Route Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Route Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="origin">Origin</label>
                                                            <input type="text" class="form-control" id="origin" name="origin" value="<?php echo htmlspecialchars($load['origin']); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="destination">Destination</label>
                                                            <input type="text" class="form-control" id="destination" name="destination" value="<?php echo htmlspecialchars($load['destination']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="loaded_miles">Loaded Miles</label>
                                                            <input type="number" class="form-control" id="loaded_miles" name="loaded_miles" value="<?php echo $load['loaded_miles']; ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="deadhead_miles">Deadhead Miles</label>
                                                            <input type="number" class="form-control" id="deadhead_miles" name="deadhead_miles" value="<?php echo $load['deadhead_miles']; ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="pickup_time">Pick-up Time</label>
                                                            <input type="time" class="form-control" id="pickup_time" name="pickup_time" value="<?php echo $load['pickup_time']; ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="dropoff_time">Drop-off Time</label>
                                                            <input type="time" class="form-control" id="dropoff_time" name="dropoff_time" value="<?php echo $load['dropoff_time']; ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Equipment Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Equipment Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="truck_number">Truck Number</label>
                                                            <input type="text" class="form-control" id="truck_number" name="truck_number" value="<?php echo htmlspecialchars($load['truck_number']); ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="trailer_number">Trailer Number</label>
                                                            <input type="text" class="form-control" id="trailer_number" name="trailer_number" value="<?php echo htmlspecialchars($load['trailer_number']); ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="weight">Weight (lbs)</label>
                                                            <input type="number" class="form-control" id="weight" name="weight" value="<?php echo $load['weight']; ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Financial Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Financial Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="rate_amount">Rate Amount</label>
                                                            <input type="number" step="0.01" class="form-control" id="rate_amount" name="rate_amount" value="<?php echo $load['rate_amount']; ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="rate_per_mile">Rate per Mile</label>
                                                            <input type="number" step="0.01" class="form-control" id="rate_per_mile" name="rate_per_mile" value="<?php echo $load['rate_per_mile']; ?>" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-3">
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label for="factoring_company">Factoring Company</label>
                                                            <input type="text" class="form-control" id="factoring_company" name="factoring_company" value="<?php echo htmlspecialchars($load['factoring_company']); ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Notes -->
                                    <div class="col-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Notes</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-group">
                                                    <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($load['notes']); ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="row mt-4">
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary">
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
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // Form submission
        document.getElementById('loadForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('process_load.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'loads.php';
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while saving the load.');
                });
        });
    </script>
</body>

</html>