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

// Get active drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll();

// Function to generate a unique load number
function generateLoadNumber()
{
    $date = new DateTime();
    $year = $date->format('y');
    $month = $date->format('m');
    $day = $date->format('d');
    $random = str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
    return "LD{$year}{$month}{$day}{$random}";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add New Load</title>
    <?php include '../includes/header_includes.php'; ?>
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
                    <h6 class="font-weight-bolder mb-0">Add New Load</h6>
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
                            <h5 class="mb-0">New Load Entry</h5>
                        </div>
                        <div class="card-body">
                            <form id="loadForm" method="POST" action="process_load.php">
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
                                                    <label class="form-label">Carrier</label>
                                                    <input type="text" class="form-control" name="carrier" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Company</label>
                                                    <input type="text" class="form-control" name="company" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Load Date</label>
                                                    <input type="date" class="form-control" name="load_date" value="<?php echo date('Y-m-d'); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Load Number</label>
                                                    <input type="text" class="form-control" name="load_number" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Location Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Location Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Shipper/Origin</label>
                                                    <input type="text" class="form-control" name="origin" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Receiver/Destination</label>
                                                    <input type="text" class="form-control" name="destination" required>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Loaded Miles</label>
                                                            <input type="number" class="form-control" name="loaded_miles" step="0.01" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Deadhead Miles</label>
                                                            <input type="number" class="form-control" name="deadhead_miles" step="0.01" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Pick-Up Time</label>
                                                            <input type="time" class="form-control" name="pickup_time" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Drop-Off Time</label>
                                                            <input type="time" class="form-control" name="dropoff_time" required>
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
                                                <div class="mb-3">
                                                    <label class="form-label">Truck Number</label>
                                                    <input type="text" class="form-control" name="truck_number" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Trailer Number</label>
                                                    <input type="text" class="form-control" name="trailer_number">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Driver</label>
                                                    <select class="form-select" name="driver_id" required>
                                                        <option value="">Select Driver</option>
                                                        <?php foreach ($drivers as $driver): ?>
                                                            <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Weight</label>
                                                    <input type="number" class="form-control" name="weight" step="0.01" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rate Information -->
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Rate Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Rate Amount</label>
                                                    <input type="number" class="form-control" name="rate_amount" step="0.01" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Rate per Mile</label>
                                                    <input type="number" class="form-control" name="rate_per_mile" step="0.01" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Factoring Company</label>
                                                    <input type="text" class="form-control" name="factoring_company">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Notes</label>
                                                    <textarea class="form-control" name="notes" rows="3"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12 text-end">
                                        <button type="button" class="btn btn-secondary" onclick="window.location.href='loads.php'">Cancel</button>
                                        <button type="button" class="btn btn-primary" onclick="submitLoad()">Add Load</button>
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
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // Submit load form
        function submitLoad() {
            const form = document.getElementById('loadForm');
            const formData = new FormData(form);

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
                });
        }
    </script>
</body>

</html>