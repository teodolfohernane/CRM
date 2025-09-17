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
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$driver_id = isset($_GET['driver_id']) ? $_GET['driver_id'] : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = 50;

// Calculate date range for the selected month
$start_date = date('Y-m-01', strtotime($month));
$end_date = date('Y-m-t', strtotime($month));

// Build query conditions
$conditions = [];
$params = [];

if ($month) {
    $conditions[] = "da.settlement_week BETWEEN '$start_date' AND '$end_date'";
}

if ($driver_id) {
    $conditions[] = "da.driver_id = ?";
    $params[] = $driver_id;
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get total records for pagination
$count_query = "SELECT COUNT(*) FROM tbldispatch_authority da $where_clause";
$stmt = $conn->prepare($count_query);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $records_per_page);

// Get dispatch and authority records with pagination
$offset = ($page - 1) * $records_per_page;
$query = "SELECT da.*, d.name as driver_name 
          FROM tbldispatch_authority da 
          JOIN tbldrivers d ON da.driver_id = d.id 
          $where_clause 
          ORDER BY da.settlement_week DESC, d.name 
          LIMIT $records_per_page OFFSET $offset";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Calculate monthly totals
$totals_query = "SELECT 
    SUM(dispatch_count) as total_dispatch,
    SUM(authority_count) as total_authority
    FROM tbldispatch_authority da 
    $where_clause";

$stmt = $conn->prepare($totals_query);
$stmt->execute($params);
$totals = $stmt->fetch();

// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbldrivers WHERE status = 'Active' ORDER BY name")->fetchAll();

// Summary metrics for finalized payrolls
$total_payrolls = $conn->query("SELECT COUNT(*) FROM tblpayroll WHERE status = 'Finalized'")->fetchColumn();
$total_authority = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions d JOIN tblpayroll p ON d.payroll_id = p.id WHERE d.description LIKE 'Authority%' AND p.status = 'Finalized'")->fetchColumn();
$total_dispatch = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions d JOIN tblpayroll p ON d.payroll_id = p.id WHERE d.description LIKE 'Dispatch%' AND p.status = 'Finalized'")->fetchColumn();
$unique_drivers = $conn->query("SELECT COUNT(DISTINCT driver_id) FROM tblpayroll WHERE status = 'Finalized'")->fetchColumn();

// Format numbers for display
function formatNumber($number)
{
    return number_format($number);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Dispatch Authority Report</title>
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
                    <h6 class="font-weight-bolder mb-0">Dispatch and Authority Report</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Type here...">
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
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <!-- Monthly Summary Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Finalized Payrolls</p>
                                        <h5 class="font-weight-bolder"><?php echo number_format($total_payrolls); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-file-invoice-dollar text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Authority Deducted</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_authority, 2); ?></h5>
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
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Dispatch Deducted</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_dispatch, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                        <i class="fas fa-truck text-lg opacity-10"></i>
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
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Unique Drivers Paid</p>
                                        <h5 class="font-weight-bolder"><?php echo number_format($unique_drivers); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-user text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Records Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Finalized Payroll Dispatch and Deductions</h5>
                            <div>
                                <a href="export_dispatch_authority.php?<?php echo http_build_query($_GET); ?>" class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-file-export me-1"></i>Export
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php
                            // Fetch all finalized payrolls
                            $payroll_stmt = $conn->query("SELECT p.*, u.name as driver_name FROM tblpayroll p JOIN tbluser u ON p.driver_id = u.id WHERE p.status = 'Finalized' ORDER BY p.settlement_week DESC");
                            $payrolls = $payroll_stmt->fetchAll(PDO::FETCH_ASSOC);
                            if (empty($payrolls)) {
                                echo '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>No finalized payroll records found.</div>';
                            } else {
                                echo '<div class="table-responsive">';
                                echo '<table class="table align-items-center mb-0">';
                                echo '<thead><tr>';
                                echo '<th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Settlement Week</th>';
                                echo '<th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Driver Name</th>';
                                echo '<th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Contract Gross</th>';
                                echo '<th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Authority</th>';
                                echo '<th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Dispatch</th>';
                                echo '</tr></thead><tbody>';
                                foreach ($payrolls as $row) {
                                    // Get deductions for this payroll
                                    $ded_stmt = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
                                    $ded_stmt->execute([$row['id']]);
                                    $deductions = $ded_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    $authority = 0;
                                    $dispatch = 0;
                                    foreach ($deductions as $ded) {
                                        if (strpos($ded['description'], 'Authority') === 0) {
                                            $authority = $ded['amount'];
                                        }
                                        if (strpos($ded['description'], 'Dispatch') === 0) {
                                            $dispatch = $ded['amount'];
                                        }
                                    }
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars(date('M d, Y', strtotime($row['settlement_week']))) . '</td>';
                                    echo '<td>' . htmlspecialchars($row['driver_name']) . '</td>';
                                    echo '<td>$' . number_format($row['contract_gross'], 2) . '</td>';
                                    echo '<td>$' . number_format($authority, 2) . '</td>';
                                    echo '<td>$' . number_format($dispatch, 2) . '</td>';
                                    echo '</tr>';
                                }
                                echo '</tbody></table></div>';
                            }
                            ?>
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
                                Dispatch and Authority Report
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
    <script>
        var win = navigator.platform.indexOf('Win') > -1;
        if (win && document.querySelector('#sidenav-scrollbar')) {
            var options = {
                damping: '0.5'
            }
            Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
        }
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>