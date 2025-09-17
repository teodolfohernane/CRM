<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is either admin or accounting
$is_admin = isset($_SESSION['admin_id']) && $_SESSION['user_type'] === 'admin';
$is_accounting = isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'accounting';

if (!$is_admin && !$is_accounting) {
    header("Location: sign-in.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: pending_payroll.php");
    exit();
}

$payroll_id = $_GET['id'];

// Get payroll details with driver information
$stmt = $conn->prepare("
    SELECT p.*, u.name as driver_name, u.email as driver_email
    FROM tblpayroll p
    JOIN tbluser u ON p.driver_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch();

if (!$payroll) {
    header("Location: pending_payroll.php");
    exit();
}

// Get additions
$additions = $conn->prepare("SELECT * FROM tblpayroll_additions WHERE payroll_id = ?");
$additions->execute([$payroll_id]);
$additions_list = $additions->fetchAll();

// Get deductions
$deductions = $conn->prepare("SELECT * FROM tblpayroll_deductions WHERE payroll_id = ?");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Payroll Details</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
    <style>
        .report-card {
            border: 1px solid #e9ecef;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .report-header {
            background-color: #f8f9fa;
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        .report-body {
            padding: 1.5rem;
        }

        .report-footer {
            background-color: #f8f9fa;
            padding: 1rem;
            border-top: 1px solid #e9ecef;
        }

        .amount {
            font-family: monospace;
            font-size: 1.1em;
        }

        .print-button {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1000;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            .print-button {
                display: none !important;
            }
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Payroll Details</h6>
                </nav>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <!-- Back Button -->
            <div class="row mb-4 no-print">
                <div class="col-12">
                    <?php
                    $back_url = '';
                    if ($is_admin) {
                        $back_url = $payroll['status'] === 'Finalized' ? 'finalized_payroll.php' : 'pending_payroll.php';
                    } else {
                        $back_url = $payroll['status'] === 'Finalized' ? 'accounting/finalized_payroll.php' : 'accounting/payroll.php';
                    }
                    ?>
                    <a href="<?php echo $back_url; ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to <?php echo $payroll['status'] === 'Finalized' ? 'Finalized' : 'Pending'; ?> Payroll
                    </a>
                </div>
            </div>

            <!-- Payroll Report -->
            <div class="row">
                <div class="col-12">
                    <div class="card report-card">
                        <div class="report-header">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h4 class="mb-0">Payroll Report</h4>
                                    <p class="text-sm text-muted mb-0">
                                        Settlement Week: <?php echo date('M d, Y', strtotime($payroll['settlement_week'])); ?>
                                    </p>
                                </div>
                                <div class="col-auto">
                                    <span class="badge bg-<?php echo $payroll['status'] === 'Pending' ? 'warning' : 'success'; ?>">
                                        <?php echo ucfirst($payroll['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="report-body">
                            <!-- Driver Information -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6 class="text-uppercase text-muted mb-2">Driver Information</h6>
                                    <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($payroll['driver_name']); ?></p>
                                    <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($payroll['driver_email']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-uppercase text-muted mb-2">Payroll Information</h6>
                                    <p class="mb-1"><strong>Created Date:</strong> <?php echo date('M d, Y', strtotime($payroll['created_at'])); ?></p>
                                    <p class="mb-1"><strong>Status:</strong> <?php echo ucfirst($payroll['status']); ?></p>
                                </div>
                            </div>

                            <!-- Earnings Summary -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h6 class="text-uppercase text-muted mb-3">Earnings Summary</h6>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <tbody>
                                                <tr>
                                                    <td>Contract Gross</td>
                                                    <td class="text-end amount">$<?php echo number_format($payroll['contract_gross'], 2); ?></td>
                                                </tr>
                                                <tr>
                                                    <td>Total Additions</td>
                                                    <td class="text-end amount">$<?php echo number_format($payroll['total_additions'], 2); ?></td>
                                                </tr>
                                                <tr>
                                                    <td>Total Deductions</td>
                                                    <td class="text-end amount">$<?php echo number_format($payroll['total_deductions'], 2); ?></td>
                                                </tr>
                                                <tr class="fw-bold">
                                                    <td>Net Pay</td>
                                                    <td class="text-end amount">$<?php echo number_format($payroll['net_pay'], 2); ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Additions Details -->
                            <?php if (!empty($additions_list)): ?>
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h6 class="text-uppercase text-muted mb-3">Additions</h6>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($additions_list as $addition): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($addition['description']); ?></td>
                                                            <td class="text-end amount">$<?php echo number_format($addition['amount'], 2); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Deductions Details -->
                            <?php if (!empty($deductions_list)): ?>
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h6 class="text-uppercase text-muted mb-3">Deductions</h6>
                                        <div class="table-responsive">
                                            <table class="table">
                                                <thead>
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Amount</th>
                                                        <th>Type</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($deductions_list as $deduction): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($deduction['description']); ?></td>
                                                            <td class="text-end amount">$<?php echo number_format($deduction['amount'], 2); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php
                                                                                        echo $deduction['type'] === 'auto' ? 'primary' : ($deduction['type'] === 'manual' ? 'danger' : 'warning');
                                                                                        ?>">
                                                                    <?php echo ucfirst($deduction['type']); ?>
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Notes -->
                            <?php if (!empty($payroll['description'])): ?>
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="text-uppercase text-muted mb-3">Notes</h6>
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <?php echo nl2br(htmlspecialchars($payroll['description'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="report-footer">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-0 text-sm">Generated on: <?php echo date('M d, Y H:i:s'); ?></p>
                                </div>
                                <div class="col-md-6 text-end">
                                    <p class="mb-0 text-sm">Payroll ID: <?php echo $payroll_id; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Print Button -->
        <button onclick="window.print()" class="btn btn-primary print-button">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>