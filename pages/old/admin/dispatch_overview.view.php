<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('dispatch')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

// Helper for accounting user name
function get_accounting_name($conn, $user_id)
{
    if (!$user_id)
        return '';
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

// Helper for driver name
function get_driver_name($conn, $user_id)
{
    if (!$user_id)
        return '';
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'driver'");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}


function get_dispatch_name($conn, $user_id)
{
    if (!$user_id)
        return '';
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'dispatch'");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}


$total_dispatchers = $conn->query("SELECT COUNT(*) FROM tbluser WHERE user_type = 'dispatch'")->fetchColumn();
$total_dispatch_loads = $conn->query("SELECT COUNT(*) FROM tbldispatch")->fetchColumn();
$total_dispatch_equipments = $conn->query("SELECT COUNT(*) FROM driver_equipment")->fetchColumn();
$total_dispatch_payroll = $conn->query("SELECT COUNT(*) FROM dept_payroll WHERE status = 'finalized' AND user_id IN (SELECT id FROM tbluser WHERE user_type = 'dispatch')")->fetchColumn();
// Dispatch Loads
$dispatch_loads = $conn->query("
    SELECT * FROM tbldispatch WHERE 1 ORDER BY created_at DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Equipments
$equipments = $conn->query("
    SELECT * FROM driver_equipment WHERE 1 ORDER BY created_at DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Only Finalized Payroll
$payrolls = $conn->query("
    SELECT * FROM dept_payroll 
    WHERE status = 'finalized' 
      AND user_id IN (SELECT id FROM tbluser WHERE user_type = 'dispatch')
    ORDER BY settlement_week DESC 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Dispatch Overview</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .btn-outline {
            border: 1px solid #ccc;
            background: #fff;
            color: #333;
        }

        .btn-outline:hover {
            background: #f8f9fa;
        }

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
            background: linear-gradient(135deg, rgba(255, 183, 77, 100) 0%, rgba(255, 94, 98, 0.85) 100%);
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
                        <h2 class="mb-2">Dispatch Overview</h2>
                        <p class="mb-0 opacity-8">
                            Monitor and manage all dispatch activities in real-time across your organization.
                            Track dispatch records, user activity, and availability metrics.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row mb-5">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Dispatchers</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_dispatchers ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-user-tie text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Dispatch Loads</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_dispatch_loads ?></h5>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Equipments</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_dispatch_equipments ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-trailer text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Finalized Payroll</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_dispatch_payroll ?></h5>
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
            </div>

            <div class="row">
                <div class="d-flex justify-content-end mb-3">
                    <a href="dispatch_user_overview.view.php" class="btn btn-primary">
                        <i class="fa fa-users me-1"></i> View User Records
                    </a>
                </div>
            </div>

            <ul class="nav nav-tabs" id="dispatchTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="loads-tab" data-bs-toggle="tab" data-bs-target="#loads"
                        type="button" role="tab">Dispatch Loads</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="equipments-tab" data-bs-toggle="tab" data-bs-target="#equipments"
                        type="button" role="tab">Equipments</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="payroll-tab" data-bs-toggle="tab" data-bs-target="#payroll"
                        type="button" role="tab">Finalized Payroll</button>
                </li>
            </ul>
            <div class="tab-content" id="dispatchTabsContent">
                <!-- Dispatch Loads Tab -->
                <div class="tab-pane fade show active" id="loads" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Load #</th>
                                    <th>Work Order #</th>
                                    <th>Bill To</th>
                                    <th>Dispatcher</th>
                                    <th>Sales Rep</th>
                                    <th>Status</th>
                                    <th>Driver</th>
                                    <th>Created By</th>
                                    <th>Created At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dispatch_loads)): ?>
                                    <tr>
                                        <td colspan="10" class="no-record">
                                            <i class="fas fa-truck"></i>
                                            <h4>No Dispatch Loads Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dispatch_loads as $row): ?>
                                        <?php
                                        $dispatcher_name = '';
                                        if (!empty($row['dispatcher'])) {
                                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'dispatch'");
                                            $user->execute([$row['dispatcher']]);
                                            $dispatcher_name = $user->fetchColumn();
                                        }
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['load_number']) ?></td>
                                            <td><?= htmlspecialchars($row['work_order_number']) ?></td>
                                            <td><?= htmlspecialchars($row['bill_to']) ?></td>
                                            <td><?= htmlspecialchars($dispatcher_name) ?></td>
                                            <td><?= htmlspecialchars($row['sales_rep']) ?></td>
                                            <td><?= htmlspecialchars($row['load_status']) ?></td>
                                            <td><?= htmlspecialchars(get_driver_name($conn, $row['driver_id'])) ?></td>
                                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td>
                                                <a href="dispatch_load_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Equipments Tab -->
                <div class="tab-pane fade" id="equipments" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Equipment Name</th>
                                    <th>Type</th>
                                    <th>Plate #</th>
                                    <th>Driver</th>
                                    <th>Created By</th>
                                    <th>Created At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($equipments)): ?>
                                    <tr>
                                        <td colspan="7" class="no-record">
                                            <i class="fas fa-trailer"></i>
                                            <h4>No Equipments Found</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($equipments as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['equipment_name']) ?></td>
                                            <td><?= htmlspecialchars($row['equipment_type']) ?></td>
                                            <td><?= htmlspecialchars($row['plate_number']) ?></td>
                                            <td><?= htmlspecialchars(get_driver_name($conn, $row['driver_id'])) ?></td>
                                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                                            <td>
                                                <a href="equipment_view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Finalized Payroll Tab -->
                <div class="tab-pane fade" id="payroll" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Settlement Week</th>
                                    <th>Pay</th>
                                    <th>Reimbursement</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($payrolls)): ?>
                                    <tr>
                                        <td colspan="10" class="no-record">
                                            <i class="fas fa-money-check-dollar"></i>
                                            <h4>No finalized payroll records found.</h4>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payrolls as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(get_dispatch_name($conn, user_id: $row['user_id'])) ?></td>
                                            <td><?= htmlspecialchars($row['settlement_week']) ?></td>
                                            <td>$<?= htmlspecialchars($row['pay']) ?></td>
                                            <td>$<?= htmlspecialchars($row['reimbursement']) ?></td>
                                            <td><?= htmlspecialchars($row['status']) ?></td>
                                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>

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
                                Dispatch Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    </body>

</html>