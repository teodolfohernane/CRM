<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'includes/functions.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('driver_overview')) {
    header("Location: forbidden.view.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

// Only show drivers from tbluser
$total_drivers = $conn->query("SELECT COUNT(*) FROM tbluser WHERE user_type = 'driver'")->fetchColumn();

// Loads
$loads = $conn->query("
    SELECT l.*, u.name as driver_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY l.load_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Fuel Logs (no tbltrucks join)
$fuel_logs = $conn->query("
    SELECT f.*, u.name as driver_name
    FROM tblfuel_logs f
    LEFT JOIN tbluser u ON f.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY f.fuel_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Loans
$loans = $conn->query("
    SELECT l.*, u.name as driver_name
    FROM tblloans l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY l.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Tolls/Violations
$tolls = $conn->query("
    SELECT t.*, u.name as driver_name
    FROM tbltolls_violations t
    LEFT JOIN tbluser u ON t.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY t.due_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Lease Purchases
$lease_contracts = $conn->query("
    SELECT c.*, u.name as driver_name
    FROM tbllease_purchases c
    LEFT JOIN tbluser u ON c.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY c.contract_start_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);


$total_active_loads = $conn->query("SELECT COUNT(*) FROM tblloads l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE u.user_type = 'driver' AND l.status IN ('Pending','Confirmed','Processed')")->fetchColumn();
$total_fuel_logs = $conn->query("SELECT COUNT(*) FROM tblfuel_logs f LEFT JOIN tbluser u ON f.driver_id = u.id WHERE u.user_type = 'driver'")->fetchColumn();
$total_active_loans = $conn->query("SELECT COUNT(*) FROM tblloans l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE u.user_type = 'driver' AND l.status = 'Active'")->fetchColumn();
$total_violations = $conn->query("SELECT COUNT(*) FROM tbltolls_violations t LEFT JOIN tbluser u ON t.driver_id = u.id WHERE u.user_type = 'driver'")->fetchColumn();
$total_lease_contracts = $conn->query("SELECT COUNT(*) FROM tbllease_purchases c LEFT JOIN tbluser u ON c.driver_id = u.id WHERE u.user_type = 'driver'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Driver Overview</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .nav-tabs {
            border-bottom: 2px solid #e2e8f0;
            background: white;
            border-radius: 12px 12px 0 0;
            padding: 0.5rem 1rem 0 1rem;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        }

        .nav-tabs .nav-link {
            border: none;
            color: #000;
            font-weight: 500;
            padding: 0.75rem 1rem;
            margin-right: 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #22c55e 0%, #4e944f 85%);
            margin-bottom: .5rem;
            color: white;
            border: none;
        }

        .tab-content {
            background: white;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            min-height: 400px;
        }

        .table-responsive {
            border-radius: 0 0 12px 12px;
            max-height: 600px;
            overflow-y: auto;
        }

        .table {
            margin: 0;
            font-size: 0.95rem;
        }

        .table th {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 0.75rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        .no-record {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }

        .no-record i {
            font-size: 4rem;
            margin-bottom: 1rem;
            margin-top: 5rem;
            opacity: 0.5;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Hero Section -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="hero">
                        <h2 class="mb-2">Driver Overview</h2>
                        <p class="mb-0 opacity-8">
                            Monitor and track all driver-related activities in real-time across your organization.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="d-flex justify-content-end mb-3">
                    <a href="driver_profile.view.php" class="btn btn-primary">
                        <i class="fa fa-users me-1"></i> View Driver Profiles
                    </a>
                </div>
            </div>

            <!-- Stat Card -->
            <div class="row mb-5">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Drivers</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_drivers ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-user text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Active Loads</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_active_loads ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fa-solid fa-truck-loading text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Fuel Logs</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_fuel_logs ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-gas-pump text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Active Loans</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_active_loans ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-dark shadow text-center border-radius-md">
                                        <i class="fa-solid fa-money-check-dollar text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4 mt-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Violations</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_violations ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-road-barrier text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4 mt-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Lease Contracts</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_lease_contracts ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-file-contract text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs" id="driverTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="loads-tab" data-bs-toggle="tab" data-bs-target="#loads"
                        type="button" role="tab">Loads</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="fuel-tab" data-bs-toggle="tab" data-bs-target="#fuel" type="button"
                        role="tab">Fuel Logs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="loans-tab" data-bs-toggle="tab" data-bs-target="#loans" type="button"
                        role="tab">Loans</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tolls-tab" data-bs-toggle="tab" data-bs-target="#tolls" type="button"
                        role="tab">Violations</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="lease-tab" data-bs-toggle="tab" data-bs-target="#lease" type="button"
                        role="tab">Lease Contracts</button>
                </li>
            </ul>
            <div class="tab-content" id="driverTabsContent">
                <!-- Loads Tab -->
                <div class="tab-pane fade show active" id="loads" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Load #</th>
                                    <th>Driver</th>
                                    <th>Carrier</th>
                                    <th>Origin</th>
                                    <th>Destination</th>
                                    <th>Load Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($loads)): ?>
                                    <tr>
                                        <td colspan="8" class="no-record">
                                            <i class="fas fa-truck"></i>
                                            <h4>No Loads Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($loads as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['load_number']) ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['carrier']) ?></td>
                                            <td><?= htmlspecialchars($row['origin']) ?></td>
                                            <td><?= htmlspecialchars($row['destination']) ?></td>
                                            <td><?= htmlspecialchars($row['load_date']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td>
                                                <a href="load_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Fuel Logs Tab -->
                <div class="tab-pane fade" id="fuel" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Driver</th>
                                    <th>Gallons</th>
                                    <th>Cost/Gallon</th>
                                    <th>Odometer</th>
                                    <th>Notes</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($fuel_logs)): ?>
                                    <tr>
                                        <td colspan="7" class="no-record">
                                            <i class="fas fa-gas-pump"></i>
                                            <h4>No Fuel Logs Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($fuel_logs as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['fuel_date']) ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['gallons']) ?></td>
                                            <td>$<?= htmlspecialchars($row['cost_per_gallon']) ?></td>
                                            <td><?= htmlspecialchars($row['odometer']) ?></td>
                                            <td><?= htmlspecialchars($row['notes']) ?></td>
                                            <td>
                                                <a href="fuel_log_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Loans Tab -->
                <div class="tab-pane fade" id="loans" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Loan #</th>
                                    <th>Driver</th>
                                    <th>Purpose</th>
                                    <th>Loan Amount</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($loans)): ?>
                                    <tr>
                                        <td colspan="7" class="no-record">
                                            <i class="fas fa-money-check-dollar"></i>
                                            <h4>No Loans Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($loans as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['loan_number']) ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['purpose']) ?></td>
                                            <td>$<?= htmlspecialchars($row['loan_amount']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td>
                                                <a href="loan_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Violations Tab -->
                <div class="tab-pane fade" id="tolls" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Driver</th>
                                    <th>Due Date</th>
                                    <th>Plate #</th>
                                    <th>Description</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tolls)): ?>
                                    <tr>
                                        <td colspan="8" class="no-record">
                                            <i class="fas fa-road-barrier"></i>
                                            <h4>No Violations Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($tolls as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['invoice_number']) ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['due_date']) ?></td>
                                            <td><?= htmlspecialchars($row['plate_number']) ?></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td>$<?= htmlspecialchars($row['total_amount']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td>
                                                <a href="violation_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Lease Contracts Tab -->
                <div class="tab-pane fade" id="lease" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Contract #</th>
                                    <th>Driver</th>
                                    <th>Make</th>
                                    <th>Model</th>
                                    <th>VIN #</th>
                                    <th>Start Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($lease_contracts)): ?>
                                    <tr>
                                        <td colspan="8" class="no-record">
                                            <i class="fas fa-file-contract"></i>
                                            <h4>No Lease Contracts Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($lease_contracts as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['contract_number']) ?></td>
                                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                            <td><?= htmlspecialchars($row['make']) ?></td>
                                            <td><?= htmlspecialchars($row['model']) ?></td>
                                            <td><?= htmlspecialchars($row['vin_number']) ?></td>
                                            <td><?= htmlspecialchars($row['contract_start_date']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td>
                                                <a href="lease_contract_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Driver Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    </body>

</html>