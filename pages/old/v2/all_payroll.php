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

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$week = isset($_GET['week']) ? $_GET['week'] : date('Y-m-d', strtotime('next friday'));
$driver_id = isset($_GET['driver_id']) ? $_GET['driver_id'] : '';

// Build query conditions
$conditions = [];
$params = [];

if ($status) {
    $conditions[] = "p.status = ?";
    $params[] = $status;
}

if ($week) {
    $conditions[] = "p.settlement_week = ?";
    $params[] = $week;
}

if ($driver_id) {
    $conditions[] = "p.driver_id = ?";
    $params[] = $driver_id;
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get all payroll entries with filters
$query = "SELECT p.*, u.name as driver_name 
          FROM tblpayroll p 
          JOIN tbluser u ON p.driver_id = u.id 
          $where_clause 
          ORDER BY p.settlement_week DESC, p.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$payroll_entries = $stmt->fetchAll();

// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll();

// Get all settlement weeks for filter
$weeks = $conn->query("SELECT DISTINCT settlement_week FROM tblpayroll ORDER BY settlement_week DESC")->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$total_entries = count($payroll_entries);
$total_gross = array_sum(array_column($payroll_entries, 'contract_gross'));
$total_deductions = array_sum(array_column($payroll_entries, 'total_deductions'));
$total_net = array_sum(array_column($payroll_entries, 'net_pay'));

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
    <title>All Payroll Entries</title>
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
                    <h6 class="font-weight-bolder mb-0">All Payroll Entries</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search entries...">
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

            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="">All Status</option>
                                        <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Finalized" <?php echo $status === 'Finalized' ? 'selected' : ''; ?>>Finalized</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Settlement Week</label>
                                    <select class="form-select" name="week">
                                        <option value="">All Weeks</option>
                                        <?php foreach ($weeks as $w): ?>
                                            <option value="<?php echo $w; ?>" <?php echo $week === $w ? 'selected' : ''; ?>>
                                                <?php echo date('M d, Y', strtotime($w)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Driver</label>
                                    <select class="form-select" name="driver_id">
                                        <option value="">All Drivers</option>
                                        <?php foreach ($drivers as $d): ?>
                                            <option value="<?php echo $d['id']; ?>" <?php echo $driver_id == $d['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($d['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-filter me-1"></i>Apply Filters
                                    </button>
                                    <a href="all_payroll.php" class="btn btn-light">
                                        <i class="fas fa-times me-1"></i>Clear
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card bg-info-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Entries</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($total_entries); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-list text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Gross</p>
                                        <h5 class="font-weight-bolder">$<?php echo formatNumber($total_gross); ?></h5>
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
                    <div class="card bg-danger-subtle">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Deductions</p>
                                        <h5 class="font-weight-bolder">$<?php echo formatNumber($total_deductions); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-danger shadow text-center rounded-circle">
                                        <i class="fas fa-minus-circle text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Net Pay</p>
                                        <h5 class="font-weight-bolder">$<?php echo formatNumber($total_net); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                                        <i class="fas fa-hand-holding-usd text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payroll Entries Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Payroll Entries</h5>
                            <div>
                                <a href="export_payroll.php?<?php echo http_build_query($_GET); ?>" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-file-export me-1"></i>Export
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($payroll_entries)): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No payroll entries found matching the selected filters.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-items-center mb-0">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Settlement Week</th>
                                                <th>Contract Gross</th>
                                                <th>Additions</th>
                                                <th>Deductions</th>
                                                <th>Net Pay</th>
                                                <th>Status</th>
                                                <th>Created Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($payroll_entries as $entry): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($entry['driver_name']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($entry['settlement_week'])); ?></td>
                                                    <td>$<?php echo number_format($entry['contract_gross'], 2); ?></td>
                                                    <td>$<?php echo number_format($entry['total_additions'], 2); ?></td>
                                                    <td>$<?php echo number_format($entry['total_deductions'], 2); ?></td>
                                                    <td>$<?php echo number_format($entry['net_pay'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $entry['status'] === 'Pending' ? 'warning' : 'success'; ?>">
                                                            <?php echo $entry['status']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <button type="button"
                                                                class="btn btn-sm btn-info"
                                                                onclick="viewPayroll(<?php echo $entry['id']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <?php if ($entry['status'] === 'Pending'): ?>
                                                                <button type="button"
                                                                    class="btn btn-sm btn-warning"
                                                                    onclick="editPayroll(<?php echo $entry['id']; ?>)">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-sm btn-success"
                                                                    onclick="finalizePayroll(<?php echo $entry['id']; ?>)">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                                <button type="button"
                                                                    class="btn btn-sm btn-danger"
                                                                    onclick="deletePayroll(<?php echo $entry['id']; ?>)">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            <?php else: ?>
                                                                <a href="print_payroll.php?id=<?php echo $entry['id']; ?>"
                                                                    class="btn btn-sm btn-secondary"
                                                                    target="_blank">
                                                                    <i class="fas fa-print"></i>
                                                                </a>
                                                            <?php endif; ?>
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
        // View payroll details
        function viewPayroll(id) {
            window.location.href = `view_payroll.php?id=${id}`;
        }

        // Edit payroll entry
        function editPayroll(id) {
            window.location.href = `edit_payroll.php?id=${id}`;
        }

        // Finalize payroll entry
        function finalizePayroll(id) {
            if (confirm('Are you sure you want to finalize this payroll entry? This action cannot be undone.')) {
                fetch('process_payroll.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=finalize&id=${id}`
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

        // Delete payroll entry
        function deletePayroll(id) {
            if (confirm('Are you sure you want to delete this payroll entry? This action cannot be undone.')) {
                fetch('process_payroll.php', {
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
    </script>
</body>

</html>