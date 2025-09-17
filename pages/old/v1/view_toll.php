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

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: tolls.php");
    exit();
}

$toll_id = $_GET['id'];

// Get toll details with driver information
$stmt = $conn->prepare("
    SELECT t.*, u.name as driver_name, u.email as driver_email
    FROM tbltolls_violations t
    JOIN tbluser u ON t.driver_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$toll_id]);
$toll = $stmt->fetch();

if (!$toll) {
    header("Location: tolls.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>View Toll/Violation</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            .print-button {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card {
                box-shadow: none !important;
            }
        }

        .print-button {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1000;
        }

        .report-header {
            background: linear-gradient(45deg, #f8f9fa, #ffffff);
            border-radius: 0.5rem 0.5rem 0 0;
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
        }

        .report-body {
            padding: 1.5rem;
        }

        .report-footer {
            background: linear-gradient(45deg, #ffffff, #f8f9fa);
            border-radius: 0 0 0.5rem 0.5rem;
            padding: 1.5rem;
            border-top: 1px solid #eee;
        }

        .section-title {
            color: #344767;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #eee;
        }

        .info-table {
            width: 100%;
            margin-bottom: 1rem;
        }

        .info-table td {
            padding: 0.5rem;
            vertical-align: top;
        }

        .info-table td:first-child {
            width: 40%;
            color: #67748e;
        }

        .info-table td:last-child {
            font-weight: 600;
            color: #344767;
        }

        .amount {
            font-family: 'Inter', monospace;
            font-weight: 600;
            color: #344767;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .description-box {
            background: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 0.5rem;
        }

        .file-preview {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border-radius: 0.5rem;
            color: #344767;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .file-preview:hover {
            background: #e9ecef;
            color: #5e72e4;
        }

        .file-preview i {
            margin-right: 0.5rem;
            font-size: 1.25rem;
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
                    <h6 class="font-weight-bolder mb-0">Toll/Violation Details</h6>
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
            <!-- Back Button -->
            <div class="row mb-4 no-print">
                <div class="col-12">
                    <a href="tolls.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Tolls
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="report-header">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h4 class="mb-1">Toll/Violation Report</h4>
                                    <p class="text-sm text-muted mb-0">
                                        <i class="fas fa-file-invoice me-2"></i>
                                        Invoice #<?php echo htmlspecialchars($toll['invoice_number']); ?>
                                    </p>
                                </div>
                                <div class="col-md-6 text-end">
                                    <span class="status-badge bg-<?php echo $toll['status'] === 'Unconfirmed' ? 'warning' : 'success'; ?> text-white">
                                        <i class="fas fa-circle me-2"></i>
                                        <?php echo ucfirst($toll['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="report-body">
                            <!-- Driver Information -->
                            <h6 class="section-title">Driver Information</h6>
                            <table class="info-table">
                                <tr>
                                    <td>Name</td>
                                    <td><?php echo htmlspecialchars($toll['driver_name']); ?></td>
                                </tr>
                                <tr>
                                    <td>Email</td>
                                    <td><?php echo htmlspecialchars($toll['driver_email']); ?></td>
                                </tr>
                            </table>

                            <!-- Toll Information -->
                            <h6 class="section-title">Toll Information</h6>
                            <table class="info-table">
                                <tr>
                                    <td>Created Date</td>
                                    <td><?php echo date('M d, Y', strtotime($toll['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td>Due Date</td>
                                    <td><?php echo date('M d, Y', strtotime($toll['due_date'])); ?></td>
                                </tr>
                                <tr>
                                    <td>Notice Date</td>
                                    <td><?php echo date('M d, Y', strtotime($toll['notice_date'])); ?></td>
                                </tr>
                                <tr>
                                    <td>Plate Number</td>
                                    <td><?php echo htmlspecialchars($toll['plate_number']); ?></td>
                                </tr>
                                <tr>
                                    <td>Issued By</td>
                                    <td><?php echo htmlspecialchars($toll['issued_by']); ?></td>
                                </tr>
                            </table>

                            <!-- Amount Details -->
                            <h6 class="section-title">Amount Details</h6>
                            <table class="info-table">
                                <tr>
                                    <td>Total Amount</td>
                                    <td><span class="amount">$<?php echo number_format($toll['total_amount'], 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Late Penalty</td>
                                    <td><span class="amount">$<?php echo number_format($toll['late_penalty'], 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Additional Amount</td>
                                    <td><span class="amount">$<?php echo number_format($toll['additional_amount'], 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Deducted</td>
                                    <td>
                                        <span class="badge bg-<?php echo $toll['is_deducted'] === 'Yes' ? 'success' : 'warning'; ?>">
                                            <?php echo $toll['is_deducted']; ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- Description -->
                            <h6 class="section-title">Description</h6>
                            <div class="description-box">
                                <?php echo nl2br(htmlspecialchars($toll['description'])); ?>
                            </div>

                            <!-- File Attachment -->
                            <?php if ($toll['file_path']): ?>
                                <h6 class="section-title">Attached File</h6>
                                <a href="<?php echo '../' . $toll['file_path']; ?>" target="_blank" class="file-preview">
                                    <i class="fas fa-file-alt"></i>
                                    View File
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="report-footer">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-0 text-sm">
                                        <i class="fas fa-clock me-2"></i>
                                        Generated on: <?php echo date('M d, Y H:i:s'); ?>
                                    </p>
                                </div>
                                <div class="col-md-6 text-end">
                                    <p class="mb-0 text-sm">
                                        <i class="fas fa-hashtag me-2"></i>
                                        Toll ID: <?php echo $toll_id; ?>
                                    </p>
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