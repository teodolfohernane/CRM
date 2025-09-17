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

// Get current month and year (default to current if not specified)
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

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

// Get confirmed loads statistics
$stats = $conn->query("SELECT 
    COUNT(*) as total_confirmed,
    SUM(rate_amount) as total_earnings
    FROM tblloads 
    WHERE status = 'Confirmed'
    AND MONTH(load_date) = $month 
    AND YEAR(load_date) = $year")->fetch();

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
    <title>Confirmed Loads</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .load-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .load-status.confirmed {
            background-color: #198754;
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
                    <h6 class="font-weight-bolder mb-0">Confirmed Loads</h6>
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
            <!-- Back Button -->
            <div class="row mb-4">
                <div class="col-12">
                    <a href="loads.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Loads
                    </a>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="row mb-4">
                <div class="col-xl-6 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-success-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Confirmed Loads</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($stats['total_confirmed']); ?></h5>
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
                <div class="col-xl-6 col-sm-6 mb-xl-0 mb-4">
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

            <!-- Confirmed Loads Table -->
            <div class="row mb-4">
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
                                                <th>Confirmed Date</th>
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
                                                    <td><?php echo date('M d, Y H:i', strtotime($load['confirmed_date'])); ?></td>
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
        </div>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        // View load details
        function viewLoad(id) {
            window.location.href = `view_load.php?id=${id}`;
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
    </script>
</body>

</html>