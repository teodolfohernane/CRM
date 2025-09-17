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

// Get load history
$stmt = $conn->prepare("SELECT lh.*, a.name as admin_name 
                       FROM tblload_history lh 
                       JOIN tbladmin a ON lh.performed_by = a.id 
                       WHERE lh.load_id = ? 
                       ORDER BY lh.performed_at DESC");
$stmt->execute([$load_id]);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>View Load Details</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .load-status {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .load-status.pending {
            background-color: #ffc107;
        }

        .load-status.confirmed {
            background-color: #28a745;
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
                    <h6 class="font-weight-bolder mb-0">Load Details</h6>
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

            <!-- Load Details -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Load Details: <?php echo htmlspecialchars($load['load_number']); ?></h5>
                                <div>
                                    <?php if ($load['status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-warning btn-sm me-2" onclick="editLoad(<?php echo $load['id']; ?>)">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm me-2" onclick="confirmLoad(<?php echo $load['id']; ?>)">
                                            <i class="fas fa-check me-1"></i>Confirm
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="deleteLoad(<?php echo $load['id']; ?>)">
                                        <i class="fas fa-trash me-1"></i>Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Basic Information -->
                                <div class="col-md-6">
                                    <h6 class="mb-3">Basic Information</h6>
                                    <table class="table">
                                        <tr>
                                            <th>Load Number:</th>
                                            <td><?php echo htmlspecialchars($load['load_number']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Status:</th>
                                            <td>
                                                <span class="load-status <?php echo strtolower($load['status']); ?>"></span>
                                                <?php echo htmlspecialchars($load['status']); ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Carrier:</th>
                                            <td><?php echo htmlspecialchars($load['carrier']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Company:</th>
                                            <td><?php echo htmlspecialchars($load['company']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Load Date:</th>
                                            <td><?php echo date('M d, Y', strtotime($load['load_date'])); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Driver:</th>
                                            <td><?php echo htmlspecialchars($load['driver_name']); ?></td>
                                        </tr>
                                    </table>
                                </div>

                                <!-- Route Information -->
                                <div class="col-md-6">
                                    <h6 class="mb-3">Route Information</h6>
                                    <table class="table">
                                        <tr>
                                            <th>Origin:</th>
                                            <td><?php echo htmlspecialchars($load['origin']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Destination:</th>
                                            <td><?php echo htmlspecialchars($load['destination']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Loaded Miles:</th>
                                            <td><?php echo number_format($load['loaded_miles']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Deadhead Miles:</th>
                                            <td><?php echo number_format($load['deadhead_miles']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Pick-up Time:</th>
                                            <td><?php echo date('M d, Y H:i', strtotime($load['pickup_time'])); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Drop-off Time:</th>
                                            <td><?php echo date('M d, Y H:i', strtotime($load['dropoff_time'])); ?></td>
                                        </tr>
                                    </table>
                                </div>

                                <!-- Equipment Information -->
                                <div class="col-md-6">
                                    <h6 class="mb-3">Equipment Information</h6>
                                    <table class="table">
                                        <tr>
                                            <th>Truck Number:</th>
                                            <td><?php echo htmlspecialchars($load['truck_number']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Trailer Number:</th>
                                            <td><?php echo htmlspecialchars($load['trailer_number']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Weight:</th>
                                            <td><?php echo number_format($load['weight']); ?> lbs</td>
                                        </tr>
                                    </table>
                                </div>

                                <!-- Financial Information -->
                                <div class="col-md-6">
                                    <h6 class="mb-3">Financial Information</h6>
                                    <table class="table">
                                        <tr>
                                            <th>Rate Amount:</th>
                                            <td>$<?php echo number_format($load['rate_amount'], 2); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Rate per Mile:</th>
                                            <td>$<?php echo number_format($load['rate_per_mile'], 2); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Factoring Company:</th>
                                            <td><?php echo htmlspecialchars($load['factoring_company'] ?: 'N/A'); ?></td>
                                        </tr>
                                    </table>
                                </div>

                                <!-- Notes -->
                                <?php if (!empty($load['notes'])): ?>
                                    <div class="col-12 mt-4">
                                        <h6 class="mb-3">Notes</h6>
                                        <div class="card">
                                            <div class="card-body">
                                                <?php echo nl2br(htmlspecialchars($load['notes'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Load History -->
                                <div class="col-12 mt-4">
                                    <h6 class="mb-3">Load History</h6>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Action</th>
                                                    <th>Performed By</th>
                                                    <th>Changes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($history as $entry): ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y H:i', strtotime($entry['performed_at'])); ?></td>
                                                        <td><?php echo htmlspecialchars($entry['action']); ?></td>
                                                        <td><?php echo htmlspecialchars($entry['admin_name']); ?></td>
                                                        <td>
                                                            <?php
                                                            $changes = json_decode($entry['changes'], true);
                                                            if (is_array($changes)) {
                                                                foreach ($changes as $key => $value) {
                                                                    echo "<strong>" . htmlspecialchars($key) . ":</strong> " . htmlspecialchars($value) . "<br>";
                                                                }
                                                            }
                                                            ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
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
        // Edit load
        function editLoad(id) {
            window.location.href = `edit_load.php?id=${id}`;
        }

        // Confirm load
        function confirmLoad(id) {
            if (confirm('Are you sure you want to confirm this load? This action cannot be undone.')) {
                fetch('process_load.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=confirm&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    });
            }
        }

        // Delete load
        function deleteLoad(id) {
            if (confirm('Are you sure you want to delete this load? This action cannot be undone.')) {
                fetch('process_load.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete&id=${id}`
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
        }
    </script>
</body>

</html>