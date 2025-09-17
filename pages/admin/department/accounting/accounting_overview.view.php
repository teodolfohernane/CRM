<?php

session_start();
require_once '../../config/db_connect.php';
require_once '../../helper/user_module_access.php';
require_once '../../helper/theme.php';
require_once '../../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('accounting-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

// Helper for accounting user name
function get_accounting_name($conn, $user_identifier)
{
    if (!$user_identifier)
        return '';


    if (!is_numeric($user_identifier) || strpos($user_identifier, ' ') !== false) {
        return $user_identifier;
    }

    $stmt = $conn->prepare("SELECT name FROM tbladmin WHERE id = ?");
    $stmt->execute([$user_identifier]);
    $name = $stmt->fetchColumn();


    if (!$name) {
        $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
        $stmt->execute([$user_identifier]);
        $name = $stmt->fetchColumn();
    }

    return $name ?: $user_identifier;
}


$total_loads = $conn->query("SELECT COUNT(*) FROM tblloads")->fetchColumn();
$total_payroll = $conn->query("SELECT COUNT(*) FROM tblpayroll")->fetchColumn();
$total_loans = $conn->query("SELECT COUNT(*) FROM tblloans")->fetchColumn();
$total_paid_tolls = $conn->query("SELECT COUNT(*) FROM tbltolls_violations WHERE status = 'Paid'")->fetchColumn();
$total_expenses = $conn->query("SELECT COUNT(*) FROM tblexpenses")->fetchColumn();
$total_asset_expenses = $conn->query("SELECT COUNT(*) FROM tblasset_transport_expenses")->fetchColumn();
$total_truck_rentals = $conn->query("SELECT COUNT(*) FROM truck_rentals")->fetchColumn();
$total_lease_contracts = $conn->query("SELECT COUNT(*) FROM tbllease_purchases")->fetchColumn();
$total_lampugnano_shares = $conn->query("SELECT COUNT(*) FROM lampugnano_shares")->fetchColumn();
$total_fuel_logs = $conn->query("SELECT COUNT(*) FROM tblfuel_logs")->fetchColumn();
$total_dept_payroll = $conn->query("SELECT COUNT(*) FROM dept_payroll")->fetchColumn();
$total_insurance = $conn->query("SELECT COUNT(*) FROM tblpayroll_deductions WHERE type = 'insurance'")->fetchColumn();

$loads = $conn->query("
    SELECT l.*, 
        u.name as driver_name,
        CASE 
            WHEN l.confirmed_by IS NOT NULL THEN 
                COALESCE(
                    (SELECT name FROM tbladmin WHERE id = l.confirmed_by),
                    (SELECT name FROM tbluser WHERE id = l.confirmed_by),
                    l.confirmed_by
                )
            ELSE NULL
        END as confirmed_by_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id AND u.user_type = 'driver'
    ORDER BY l.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);


// Payroll
$payroll = $conn->query("
    SELECT p.*, 
        d.name as driver_name,
        p.created_by, p.finalized_by
    FROM tblpayroll p
    LEFT JOIN tbluser d ON p.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY p.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Department Payroll
$dept_payroll = $conn->query("
    SELECT dpt.*, 
        usr.name as user_name,
        dpt.created_by
    FROM dept_payroll dpt
    LEFT JOIN tbluser usr ON dpt.user_id = usr.id
    ORDER BY dpt.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Loans
$loans = $conn->query("
    SELECT l.*, 
        d.name as driver_name,
        l.created_by
    FROM tblloans l
    LEFT JOIN tbluser d ON l.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY l.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Paid Tolls
$tolls = $conn->query("
    SELECT t.*, 
        d.name as driver_name,
        t.paid_by, t.confirmed_by
    FROM tbltolls_violations t
    LEFT JOIN tbluser d ON t.driver_id = d.id AND d.user_type = 'driver'
    WHERE t.status = 'Paid'
    ORDER BY t.paid_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Truck Rentals
$truck_rentals = $conn->query("
    SELECT tr.*, 
        d.name as driver_name,
        tr.created_by
    FROM truck_rentals tr
    LEFT JOIN tbluser d ON tr.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY tr.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Lease & Purchase
$lease_contracts = $conn->query("
    SELECT c.*, 
        d.name as driver_name,
        c.created_by
    FROM tbllease_purchases c
    LEFT JOIN tbluser d ON c.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY c.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Lampugnano Shares
$lampugnano_shares = $conn->query("
    SELECT s.*, 
        d.name as driver_name,
        s.created_by
    FROM lampugnano_shares s
    LEFT JOIN tbluser d ON s.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY s.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Fuel Logs
$fuel_logs = $conn->query("
    SELECT f.*, 
        d.name as driver_name,
        f.created_by
    FROM tblfuel_logs f
    LEFT JOIN tbluser d ON f.driver_id = d.id AND d.user_type = 'driver'
    ORDER BY f.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Expenses
$expenses = $conn->query("
    SELECT *
    FROM tblexpenses
    ORDER BY expense_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Asset Transport Expenses
$asset_expenses = $conn->query("
    SELECT *
    FROM tblasset_transport_expenses
    ORDER BY expense_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Insurance: join tblpayroll and tblpayroll_deductions for insurance policies
$insurance = $conn->query("
    SELECT 
        pd.id AS deduction_id,
        p.id AS payroll_id,
        pd.reference_id AS policy_number,
        p.driver_id AS insured_party,
        pd.description AS provider,
        pd.amount AS coverage_amount,
        (pd.amount - IFNULL(p.total_deductions,0)) AS remaining_coverage,
        p.created_at AS start_date,
        p.finalized_at AS end_date,
        p.status,
        p.created_by
    FROM tblpayroll_deductions pd
    LEFT JOIN tblpayroll p ON pd.payroll_id = p.id
    WHERE pd.type = 'insurance'
    ORDER BY p.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Loan Requests
$loan_requests = [];
try {
    $stmt = $conn->prepare("SELECT lr.*, u.name as driver_name FROM tblloan_requests lr LEFT JOIN tbluser u ON lr.driver_id = u.id ORDER BY lr.created_at DESC LIMIT 10");
    $stmt->execute();
    $loan_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // table may not exist in some environments; fail quietly on overview
    $loan_requests = [];
}

// Loads per month (last 12 months)
$loads_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE DATE_FORMAT(load_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $loads_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Payroll per month (last 12 months)
$payroll_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tblpayroll WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $payroll_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'count' => $stmt->fetchColumn()
    ];
}

// Expenses per month (last 12 months)
$expenses_per_month = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?");
    $stmt->execute([$month]);
    $expenses_per_month[] = [
        'month' => date('M Y', strtotime($month . '-01')),
        'amount' => (float) $stmt->fetchColumn()
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Accounting Overview</title>
    <?php include '../../includes/header_includes.php'; ?>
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
            background: linear-gradient(135deg, #ffb74d 0%, #ff5e62 85%);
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

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include '../../includes/sidenav.php'; ?>

    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Department</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Accounting</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Accounting Overview</h2>
                </div>
            </div>


            <div class="row mb-5">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Loads</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_loads ?></h5>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Payroll</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_payroll ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-money-check-dollar text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Loans</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_loans ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-dark shadow text-center border-radius-md">
                                        <i class="fa-solid fa-money-bill-trend-up text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Paid Tolls</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_paid_tolls ?></h5>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Expenses</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_expenses ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-receipt text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Asset Expenses</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_asset_expenses ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-truck-moving text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Truck Rentals</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_truck_rentals ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-secondary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-truck text-lg opacity-10"></i>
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
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fa-solid fa-file-contract text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Lampugnano Shares</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_lampugnano_shares ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-hand-holding-usd text-lg opacity-10"></i>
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
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4 mt-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Dept Payroll</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_dept_payroll ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-users text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Insurance</p>
                                        <h5 class="font-weight-bolder mb-0"><?= $total_insurance ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-shield-alt text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-lg-8 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Loads & Payrolls Per Month</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="loadsPayrollChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6>Expenses Per Month</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="expensesChart" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Select Tabs to Display</h5>
                        <button class="btn btn-sm btn-outline" id="toggleSelectAll">Deselect All</button>
                    </div>
                    <div class="row row-cols-2 row-cols-md-4 g-2">
                        <!-- Checkbox Items -->
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="loads-tab"
                                id="check-loads" checked>
                            <label class="form-check-label" for="check-loads">Loads</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="payroll-tab"
                                id="check-payroll" checked>
                            <label class="form-check-label" for="check-payroll">Payroll</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="deptpayroll-tab"
                                id="check-dept" checked>
                            <label class="form-check-label" for="check-dept">Department Payroll</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="loans-tab"
                                id="check-loans" checked>
                            <label class="form-check-label" for="check-loans">Loans</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="loanrequests-tab"
                                id="check-loanrequests" checked>
                            <label class="form-check-label" for="check-loanrequests">Loan Requests</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="tolls-tab"
                                id="check-tolls" checked>
                            <label class="form-check-label" for="check-tolls">Paid Tolls</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="truckrentals-tab"
                                id="check-rentals" checked>
                            <label class="form-check-label" for="check-rentals">Truck Rentals</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="lease-tab"
                                id="check-lease" checked>
                            <label class="form-check-label" for="check-lease">Lease & Purchase</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="lampugnano-tab"
                                id="check-lampugnano" checked>
                            <label class="form-check-label" for="check-lampugnano">Lampugnano Shares</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="fuel-tab"
                                id="check-fuel" checked>
                            <label class="form-check-label" for="check-fuel">Fuel Logs</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="expenses-tab"
                                id="check-expenses" checked>
                            <label class="form-check-label" for="check-expenses">Expenses</label>
                        </div>
                        <div class="form-check col">
                            <input class="form-check-input tab-checkbox" type="checkbox" value="assetexpenses-tab"
                                id="check-assetexpenses" checked>
                            <label class="form-check-label" for="check-assetexpenses">Asset Transport Expenses</label>
                        </div>
                    </div>
                </div>
            </div>




            <ul class="nav nav-tabs" id="accountingTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="loads-tab" data-bs-toggle="tab" data-bs-target="#loads"
                        type="button" role="tab">Loads</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="payroll-tab" data-bs-toggle="tab" data-bs-target="#payroll"
                        type="button" role="tab">Payroll</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="deptpayroll-tab" data-bs-toggle="tab" data-bs-target="#deptpayroll"
                        type="button" role="tab">Department Payroll</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="loans-tab" data-bs-toggle="tab" data-bs-target="#loans" type="button"
                        role="tab">Loans</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="loanrequests-tab" data-bs-toggle="tab" data-bs-target="#loanrequests" type="button"
                        role="tab">Loan Requests</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tolls-tab" data-bs-toggle="tab" data-bs-target="#tolls" type="button"
                        role="tab">Paid Tolls</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="truckrentals-tab" data-bs-toggle="tab" data-bs-target="#truckrentals"
                        type="button" role="tab">Truck Rentals</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="lease-tab" data-bs-toggle="tab" data-bs-target="#lease" type="button"
                        role="tab">Lease & Purchase</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="lampugnano-tab" data-bs-toggle="tab" data-bs-target="#lampugnano"
                        type="button" role="tab">Lampugnano Shares</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="fuel-tab" data-bs-toggle="tab" data-bs-target="#fuel" type="button"
                        role="tab">Fuel Logs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="expenses-tab" data-bs-toggle="tab" data-bs-target="#expenses"
                        type="button" role="tab">Expenses</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="assetexpenses-tab" data-bs-toggle="tab" data-bs-target="#assetexpenses"
                        type="button" role="tab">Asset Transport Expenses</button>
                </li>
                <!-- <li class="nav-item" role="presentation">
                    <button class="nav-link" id="insurance-tab" data-bs-toggle="tab" data-bs-target="#insurance"
                        type="button" role="tab">Insurance</button>
                </li> -->
            </ul>
            <div class="tab-content" id="accountingTabsContent" e>
                <!-- Loads Tab -->
                <?php include_once '../../components/tabs/accounting/loads.php' ?>


                <!-- Payroll Tab -->
                <?php include_once '../../components/tabs/accounting/payroll.php'; ?>

                <!-- Department Payroll Tab -->
                <?php include_once '../../components/tabs/accounting/department_payroll.php'; ?>
                <!-- Loans Tab -->
                <?php include_once '../../components/tabs/accounting/loans.php'; ?>
                <!-- Loan Requests Tab -->
                <?php include_once '../../components/tabs/accounting/loan_requests.php'; ?>
                <!-- Paid Tolls Tab -->
                <?php include_once '../../components/tabs/accounting/paid_tolls.php'; ?>
                <!-- Truck Rentals Tab -->
                <?php include_once '../../components/tabs/accounting/truck_rentals.php'; ?>
                <!-- Lease & Purchase Tab -->
                <?php include_once '../../components/tabs/accounting/lease_purchase.php'; ?>
                <!-- Lampugnano Shares Tab -->
                <?php include_once '../../components/tabs/accounting/lampugnano_shares.php'; ?>
                <!-- Fuel Logs Tab -->
                <?php include_once '../../components/tabs/accounting/fuel_logs.php'; ?>
                <!-- Expenses Tab -->
                <?php include_once '../../components/tabs/accounting/expenses.php'; ?>
                <!-- Asset Transport Expenses Tab -->
                <?php include_once '../../components/tabs/accounting/asset_transport_expenses.php'; ?>
                <!-- Insurance Tab -->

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
                                Accounting Overview
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
</body>
<?php include_once '../../components/toast/toast.php'; ?>
<script src="../../assets/js/TOAST.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Loads & Payrolls Per Month
        const months = <?= json_encode(array_column($loads_per_month, 'month')) ?>;
        const loadsData = <?= json_encode(array_column($loads_per_month, 'count')) ?>;
        const payrollData = <?= json_encode(array_column($payroll_per_month, 'count')) ?>;
        const expensesData = <?= json_encode(array_column($expenses_per_month, 'amount')) ?>;

        new Chart(document.getElementById('loadsPayrollChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: months,
                datasets: [
                    {
                        label: 'Loads',
                        data: loadsData,
                        borderColor: 'rgba(33,150,243,0.9)',
                        backgroundColor: 'rgba(33,150,243,0.1)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Payrolls',
                        data: payrollData,
                        borderColor: 'rgba(76,175,80,0.9)',
                        backgroundColor: 'rgba(76,175,80,0.1)',
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // Expenses Per Month
        new Chart(document.getElementById('expensesChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: 'Expenses',
                    data: expensesData,
                    backgroundColor: 'rgba(255,193,7,0.7)'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });


        const checkboxes = document.querySelectorAll('.tab-checkbox');
        const selectAllBtn = document.getElementById('toggleSelectAll');

        function updateTabs() {
            const allTabs = document.querySelectorAll('#accountingTabs .nav-item');
            const allContents = document.querySelectorAll('#accountingTabsContent .tab-pane');

            allTabs.forEach(tab => {
                const link = tab.querySelector('.nav-link');
                const isChecked = Array.from(checkboxes).some(cb => cb.value === link.id && cb.checked);
                tab.style.display = isChecked ? '' : 'none';
            });

            allContents.forEach(content => {
                const matchingCheckbox = Array.from(checkboxes).find(cb => `${content.id}-tab` === cb.value);
                content.style.display = matchingCheckbox && matchingCheckbox.checked ? '' : 'none';
            });

            const firstVisible = document.querySelector('#accountingTabs .nav-link:not([style*="display: none"])');
            if (firstVisible) new bootstrap.Tab(firstVisible).show();
        }

        checkboxes.forEach(cb => cb.addEventListener('change', () => {
            updateTabs();
            updateSelectAllBtn();
        }));

        function updateSelectAllBtn() {
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            selectAllBtn.textContent = allChecked ? 'Deselect All' : 'Select All';
        }

        selectAllBtn.addEventListener('click', () => {
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
            updateTabs();
            updateSelectAllBtn();
        });

    
        updateTabs();
        updateSelectAllBtn();
    });
</script>

</html>