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

// Get current settlement week (ending Friday)
$current_week = date('Y-m-d', strtotime('next friday'));

// Get payroll statistics
$stats = $conn->query("SELECT 
    COUNT(*) as total_entries,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_entries,
    SUM(CASE WHEN status = 'Finalized' THEN 1 ELSE 0 END) as finalized_entries,
    SUM(contract_gross) as total_gross,
    SUM(total_deductions) as total_deductions,
    SUM(net_pay) as total_net
    FROM tblpayroll 
    WHERE settlement_week = '$current_week'")->fetch();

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
    <title>Payroll Management</title>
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
                    <h6 class="font-weight-bolder mb-0">Payroll Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search payroll...">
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
            <!-- User Greeting Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-money-check-alt fa-2x me-3"></i>
                                    <div>
                                        <h4 class="mb-0">Payroll Management</h4>
                                        <p class="text-sm text-muted mb-0">Settlement Week: <?php echo date('M d, Y', strtotime($current_week)); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Sticky Notes -->
            <div class="row mb-4">
              
    
            </div>

            <!-- Workflow Steps -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Payroll Workflow</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Step 1: Add New Payroll -->
                                <div class="col-md-4 mb-4">
                                    <div class="card workflow-step h-100">
                                        <div class="card-body text-center">
                                            <div class="icon icon-shape bg-primary text-white rounded-circle mx-auto mb-3">
                                                <i class="fas fa-plus"></i>
                                            </div>
                                            <h5 class="mb-2">Add New Payroll</h5>
                                            <p class="text-sm text-muted mb-3">Create new payroll entries for drivers</p>
                                            <a href="add_payroll.php" class="btn btn-primary btn-sm">
                                                <i class="fas fa-plus me-2"></i>Add New Entry
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 2: Pending Payroll -->
                                <div class="col-md-4 mb-4">
                                    <div class="card workflow-step h-100">
                                        <div class="card-body text-center">
                                            <div class="icon icon-shape bg-warning text-white rounded-circle mx-auto mb-3">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                            <h5 class="mb-2">Pending Payroll</h5>
                                            <p class="text-sm text-muted mb-3">Review and process pending payroll entries</p>
                                            <a href="pending_payroll.php" class="btn btn-warning btn-sm">
                                                <i class="fas fa-list me-2"></i>View Pending
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 3: Finalized Payroll -->
                                <div class="col-md-4 mb-4">
                                    <div class="card workflow-step h-100">
                                        <div class="card-body text-center">
                                            <div class="icon icon-shape bg-success text-white rounded-circle mx-auto mb-3">
                                                <i class="fas fa-check-circle"></i>
                                            </div>
                                            <h5 class="mb-2">Finalized Payroll</h5>
                                            <p class="text-sm text-muted mb-3">View and manage finalized payroll entries</p>
                                            <a href="finalized_payroll.php" class="btn btn-success btn-sm">
                                                <i class="fas fa-check me-2"></i>View Finalized
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 4: View All Payroll -->
                                <div class="col-md-4 mb-4">
                                    <div class="card workflow-step h-100">
                                        <div class="card-body text-center">
                                            <div class="icon icon-shape bg-info text-white rounded-circle mx-auto mb-3">
                                                <i class="fas fa-history"></i>
                                            </div>
                                            <h5 class="mb-2">View All Payroll</h5>
                                            <p class="text-sm text-muted mb-3">Access complete payroll history and reports</p>
                                            <a href="all_payroll.php" class="btn btn-info btn-sm">
                                                <i class="fas fa-search me-2"></i>View All
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Export Payroll -->
                                <div class="col-md-4 mb-4">
                                    <div class="card workflow-step h-100">
                                        <div class="card-body text-center">
                                            <div class="icon icon-shape bg-secondary text-white rounded-circle mx-auto mb-3">
                                                <i class="fas fa-file-export"></i>
                                            </div>
                                            <h5 class="mb-2">Export Payroll</h5>
                                            <p class="text-sm text-muted mb-3">Export payroll data for reporting</p>
                                            <a href="export_payroll.php?week=<?php echo $current_week; ?>" class="btn btn-secondary btn-sm">
                                                <i class="fas fa-download me-2"></i>Export Data
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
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
</body>

</html>