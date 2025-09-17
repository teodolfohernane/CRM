<?php
session_start();
require_once '../config/db_connect.php';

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

// Get current month and year (default to current if not specified)
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Get load statistics
$stats = $conn->query("SELECT 
    COUNT(*) as total_loads,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_loads,
    SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_loads,
    SUM(CASE WHEN status = 'Processed' THEN 1 ELSE 0 END) as processed_loads,
    SUM(rate_amount) as total_earnings
    FROM tblloads 
    WHERE MONTH(load_date) = $month 
    AND YEAR(load_date) = $year")->fetch();

// Get pending loads
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name 
                       FROM tblloads l 
                       JOIN tbluser u ON l.driver_id = u.id 
                       WHERE l.status = 'Pending' 
                       AND MONTH(l.load_date) = ? 
                       AND YEAR(l.load_date) = ?
                       ORDER BY l.load_date DESC, u.name ASC");
$stmt->execute([$month, $year]);
$pending_loads = $stmt->fetchAll();

// Get confirmed loads
$stmt = $conn->prepare("SELECT l.*, u.name as driver_name 
                       FROM tblloads l 
                       JOIN tbluser u ON l.driver_id = u.id 
                       WHERE l.status = 'Confirmed' 
                       AND MONTH(l.load_date) = ? 
                       AND YEAR(l.load_date) = ?
                       ORDER BY l.confirmed_date DESC, u.name ASC");
$stmt->execute([$month, $year]);
$confirmed_loads = $stmt->fetchAll();

// Format numbers for display
function formatNumber($number)
{
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return number_format($number, 2);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Loads Management</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        /* Removed forced no scrolling to allow page scrollbars */
        /*
        html,
        body {
            overflow: hidden !important;
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        #sidenav-main,
        #sidenav-collapse-main,
        .sidenav,
        .sidenav-scrollbar,
        .ps,
        #sidenav-main *,
        #sidenav-collapse-main *,
        .sidenav *,
        .sidenav-scrollbar *,
        .ps * {
            overflow: hidden !important;
            -ms-overflow-style: none;
            scrollbar-width: none;
            max-height: 100% !important;
        }
        #sidenav-main::-webkit-scrollbar,
        #sidenav-collapse-main::-webkit-scrollbar,
        .sidenav::-webkit-scrollbar,
        .sidenav-scrollbar::-webkit-scrollbar,
        .ps::-webkit-scrollbar,
        #sidenav-main *::-webkit-scrollbar,
        #sidenav-collapse-main *::-webkit-scrollbar,
        .sidenav *::-webkit-scrollbar,
        .sidenav-scrollbar *::-webkit-scrollbar,
        .ps *::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        .ps__rail-y,
        .ps__thumb-y,
        .ps__rail-x,
        .ps__thumb-x {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
            visibility: hidden !important;
        }
        */
        .workflow-step {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            cursor: pointer;
            position: relative;
        }

        .workflow-step:hover {
            transform: translateX(5px);
            border-left-color: #5e72e4;
        }

        .workflow-step.active {
            border-left-color: #5e72e4;
            background-color: #f8f9fe;
        }

        .workflow-step a {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .load-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .load-status.pending {
            background-color: #ffc107;
        }

        .load-status.confirmed {
            background-color: #198754;
        }

        .load-status.processed {
            background-color: #6c757d;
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
                    <h6 class="font-weight-bolder mb-0">Loads Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search loads...">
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
            <!-- Summary Statistics (Moved to Top) -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-warning-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Pending Loads</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($stats['pending_loads']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                        <i class="fas fa-clock text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-success-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Confirmed Loads</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($stats['confirmed_loads']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-check-circle text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-info-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Loads</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($stats['total_loads']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-truck text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-primary-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Earnings</p>
                                        <h5 class="font-weight-bolder">$<?php echo formatNumber($stats['total_earnings']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-secondary-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Processed Loads</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($stats['processed_loads']); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-secondary shadow text-center rounded-circle">
                                        <i class="fas fa-check-double text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Greeting Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-truck fa-2x me-3"></i>
                                    <div>
                                        <h4 class="mb-0">Loads Management</h4>
                                        <p class="text-sm text-muted mb-0"><?php echo date('F Y', strtotime("$year-$month-01")); ?></p>
                                    </div>
                                </div>
                                <div>
                                    <a href="add_load.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Add New Load
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workflow Steps -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-3 col-md-6 col-sm-6 mb-lg-0 mb-4">
                                    <div class="card workflow-step">
                                        <div class="card-body p-3">
                                            <div class="row">
                                                <div class="col-8">
                                                    <div class="numbers">
                                                        <h6 class="mb-1">1. Add New Load</h6>
                                                        <p class="text-sm text-muted mb-0">Create a new load entry</p>
                                                    </div>
                                                </div>
                                                <div class="col-4 text-end">
                                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                                        <i class="fas fa-plus text-lg opacity-10"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="add_load.php" class="stretched-link"></a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-6 mb-lg-0 mb-4">
                                    <div class="card workflow-step">
                                        <div class="card-body p-3">
                                            <div class="row">
                                                <div class="col-8">
                                                    <div class="numbers">
                                                        <h6 class="mb-1">2. Pending Loads</h6>
                                                        <p class="text-sm text-muted mb-0">View pending loads</p>
                                                    </div>
                                                </div>
                                                <div class="col-4 text-end">
                                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                                        <i class="fas fa-clock text-lg opacity-10"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="pending_loads.php" class="stretched-link"></a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-6 mb-lg-0 mb-4">
                                    <div class="card workflow-step">
                                        <div class="card-body p-3">
                                            <div class="row">
                                                <div class="col-8">
                                                    <div class="numbers">
                                                        <h6 class="mb-1">3. Confirmed Loads</h6>
                                                        <p class="text-sm text-muted mb-0">View confirmed loads</p>
                                                    </div>
                                                </div>
                                                <div class="col-4 text-end">
                                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                                        <i class="fas fa-check text-lg opacity-10"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="confirmed_loads.php" class="stretched-link"></a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-sm-6 mb-lg-0 mb-4">
                                    <div class="card workflow-step">
                                        <div class="card-body p-3">
                                            <div class="row">
                                                <div class="col-8">
                                                    <div class="numbers">
                                                        <h6 class="mb-1">4. Processed Loads</h6>
                                                        <p class="text-sm text-muted mb-0">View processed loads</p>
                                                    </div>
                                                </div>
                                                <div class="col-4 text-end">
                                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                                        <i class="fas fa-check-double text-lg opacity-10"></i>
                                                    </div>
                                                </div>
                                            </div>
                                            <a href="processed_loads.php" class="stretched-link"></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Month/Year Filter -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" class="row g-3 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label">Month</label>
                                    <select class="form-select" name="month" onchange="this.form.submit()">
                                        <?php for ($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Year</label>
                                    <select class="form-select" name="year" onchange="this.form.submit()">
                                        <?php for ($y = date('Y') - 1; $y <= date('Y') + 1; $y++): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Loads -->
            <div class="row mb-4" id="pending-loads">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Pending Loads</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($pending_loads)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No pending loads for this period.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Load #</th>
                                                <th>Driver</th>
                                                <th>Origin</th>
                                                <th>Destination</th>
                                                <th>Load Date</th>
                                                <th>Rate</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pending_loads as $load): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($load['load_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['driver_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['origin']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['destination']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($load['load_date'])); ?></td>
                                                    <td>$<?php echo number_format($load['rate_amount'], 2); ?></td>
                                                    <td>
                                                        <span class="load-status pending"></span>
                                                        Pending
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button type="button"
                                                                class="btn btn-sm btn-info"
                                                                onclick="viewLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-sm btn-warning"
                                                                onclick="editLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-sm btn-success"
                                                                onclick="confirmLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-sm btn-danger"
                                                                onclick="deleteLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirmed Loads -->
            <div class="row mb-4" id="confirmed-loads">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Confirmed Loads</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($confirmed_loads)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No confirmed loads for this period.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Load #</th>
                                                <th>Driver</th>
                                                <th>Origin</th>
                                                <th>Destination</th>
                                                <th>Load Date</th>
                                                <th>Rate</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($confirmed_loads as $load): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($load['load_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['driver_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['origin']); ?></td>
                                                    <td><?php echo htmlspecialchars($load['destination']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($load['load_date'])); ?></td>
                                                    <td>$<?php echo number_format($load['rate_amount'], 2); ?></td>
                                                    <td>
                                                        <span class="load-status confirmed"></span>
                                                        Confirmed
                                                    </td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button type="button"
                                                                class="btn btn-sm btn-info"
                                                                onclick="viewLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-sm btn-secondary"
                                                                onclick="markAsProcessed(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-check-double"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-sm btn-danger"
                                                                onclick="deleteLoad(<?php echo $load['id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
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
                                Loads Management System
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
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // View load details
        function viewLoad(id) {
            window.location.href = `view_load.php?id=${id}`;
        }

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
                            // Show success message
                            alert('Load confirmed successfully!');
                            // Reload the page to update both Pending and Confirmed sections
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while confirming the load.');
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
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    });
            }
        }

        // Mark as processed
        function markAsProcessed(id) {
            if (confirm('Are you sure you want to mark this load as processed? This action cannot be undone.')) {
                fetch('process_load.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=process&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Load marked as processed successfully!');
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while processing the load.');
                    });
            }
        }

        // Handle workflow step clicks
        document.addEventListener('DOMContentLoaded', function() {
            const workflowSteps = document.querySelectorAll('.workflow-step');

            workflowSteps.forEach(step => {
                step.addEventListener('click', function(e) {
                    const link = this.querySelector('a');
                    if (link) {
                        const href = link.getAttribute('href');
                        if (href.startsWith('#')) {
                            e.preventDefault();
                            const targetId = href.substring(1);
                            const targetElement = document.getElementById(targetId);
                            if (targetElement) {
                                targetElement.scrollIntoView({
                                    behavior: 'smooth'
                                });
                            }
                        }
                    }
                });
            });
        });
    </script>
</body>

</html>