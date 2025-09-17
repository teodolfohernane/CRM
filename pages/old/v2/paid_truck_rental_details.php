<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

$rental_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$rental_id) {
    echo '<div class="p-6 text-red-600">Invalid rental ID.</div>';
    exit;
}

// Fetch rental details
$stmt = $conn->prepare("SELECT tr.*, u.name as driver_name, u.email as driver_email FROM truck_rentals tr LEFT JOIN tbluser u ON tr.driver_id = u.id WHERE tr.id = ?");
$stmt->execute([$rental_id]);
$rental = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rental) {
    echo '<div class="p-6 text-red-600">Rental not found.</div>';
    exit;
}
// Fetch payment history
$payStmt = $conn->prepare("SELECT * FROM truck_rental_payments WHERE rental_id = ? ORDER BY payment_date DESC, id DESC");
$payStmt->execute([$rental_id]);
$payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);
// Calculate total paid and remaining
$total_paid = 0.00;
foreach ($payments as $p) {
    $total_paid += floatval($p['amount']);
}
$remaining = floatval($rental['rental_amount']) - $total_paid;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Paid Truck Rental Details</title>
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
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
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <div class="container-fluid py-4">
            <div class="row mb-4 no-print">
                <div class="col-12">
                    <a href="paid_truck_rentals_admin.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i>Back to Paid Truck Rentals
                    </a>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="report-header">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h4 class="mb-1">Paid Truck Rental Report</h4>
                                    <p class="text-sm text-muted mb-0">
                                        <i class="fas fa-truck me-2"></i>
                                        Rental #TR-<?php echo str_pad($rental['id'], 3, '0', STR_PAD_LEFT); ?>
                                    </p>
                                </div>
                                <div class="col-md-6 text-end">
                                    <span class="status-badge bg-success text-white">
                                        <i class="fas fa-circle me-2"></i>
                                        Paid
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
                                    <td><?php echo htmlspecialchars($rental['driver_name']); ?></td>
                                </tr>
                                <tr>
                                    <td>Email</td>
                                    <td><?php echo htmlspecialchars($rental['driver_email']); ?></td>
                                </tr>
                            </table>
                            <!-- Rental Information -->
                            <h6 class="section-title">Rental Information</h6>
                            <table class="info-table">
                                <tr>
                                    <td>Agreement Date</td>
                                    <td><?php echo htmlspecialchars($rental['agreement_date']); ?></td>
                                </tr>
                                <tr>
                                    <td>Truck #</td>
                                    <td><?php echo htmlspecialchars($rental['truck_number']); ?></td>
                                </tr>
                                <tr>
                                    <td>VIN #</td>
                                    <td><?php echo htmlspecialchars($rental['vin_number']); ?></td>
                                </tr>
                                <tr>
                                    <td>Rental Rate</td>
                                    <td><span class="amount">$<?php echo number_format($rental['rental_amount'], 2); ?></span></td>
                                </tr>
                            </table>
                            <!-- Payment Summary -->
                            <h6 class="section-title">Payment Summary</h6>
                            <table class="info-table">
                                <tr>
                                    <td>Total Paid</td>
                                    <td><span class="amount">$<?php echo number_format($total_paid, 2); ?></span></td>
                                </tr>
                                <tr>
                                    <td>Remaining Balance</td>
                                    <td><span class="amount">$<?php echo number_format($remaining, 2); ?></span></td>
                                </tr>
                            </table>
                            <!-- Notes -->
                            <h6 class="section-title">Notes</h6>
                            <div class="description-box"><?php echo nl2br(htmlspecialchars($rental['notes'])); ?></div>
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
                                        Rental ID: <?php echo $rental_id; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Payment History Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Payment History</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Settlement Week</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($payments) > 0): ?>
                                            <?php foreach ($payments as $pay): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($pay['payment_date']); ?></td>
                                                    <td>$<?php echo number_format($pay['amount'], 2); ?></td>
                                                    <td><?php echo htmlspecialchars($pay['status']); ?></td>
                                                    <td><?php echo htmlspecialchars($pay['settlement_week']); ?></td>
                                                    <td><?php echo htmlspecialchars($pay['notes']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No payments found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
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
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>