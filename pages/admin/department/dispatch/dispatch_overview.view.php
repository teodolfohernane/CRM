<?php
require_once __DIR__ . '/../../config/session_config.php';
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../helper/user_module_access.php';
require_once __DIR__ . '/../../helper/theme.php';
require_once __DIR__ . '/../../includes/functions.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('dispatch-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Dispatch Overview</title>
    <?php include __DIR__ . '/../../includes/header_includes.php'; ?>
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
    <?php include __DIR__ . '/../../includes/sidenav.php'; ?>


    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include __DIR__ . '/../../includes/header.php'; ?>
        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Department</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Dispatch</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Dispatch Overview</h2>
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
                    <a href="dispatch_record.view.php" class="btn btn-primary">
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
                <?php include __DIR__ . '/../../components/tabs/dispatch/dispatch_loads_tab.php'; ?>
                <?php include __DIR__ . '/../../components/tabs/dispatch/equipments_tab.php'; ?>
                <?php include __DIR__ . '/../../components/tabs/dispatch/payroll_tab.php'; ?>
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