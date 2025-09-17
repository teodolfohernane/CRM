<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin = getAdminInfo($conn, $admin_id);

$share_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($share_id === 0) {
    header('Location: all_paid_lampugnano_shares.php');
    exit();
}

// Fetch share details
$stmt = $conn->prepare("
    SELECT s.*, u.name as driver_name
    FROM lampugnano_shares s
    JOIN tbluser u ON s.driver_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$share_id]);
$share = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$share) {
    header('Location: all_paid_lampugnano_shares.php');
    exit();
}

// Fetch payment records for this share
$payments_stmt = $conn->prepare("
    SELECT * FROM lampugnano_payments WHERE share_id = ? ORDER BY payment_date DESC
");
$payments_stmt->execute([$share_id]);
$payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);
$total_paid = array_sum(array_column($payments, 'amount'));

$interestAmount = $share['principal'] * ($share['interest'] / 100);
$joeShareAmount = $interestAmount * ($share['joes_share'] / 100);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>View Paid Share - <?php echo htmlspecialchars($share['contract_number']); ?></title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">View Paid Share</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center"></div>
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
            <div class="row mb-4">
                <div class="col-12">
                    <a href="all_paid_lampugnano_shares.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to All Paid Shares
                    </a>
                </div>
            </div>
            <div class="row">
                <!-- Share Details Card -->
                <div class="col-lg-5 mb-lg-0 mb-4">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6 class="mb-0">Share Details</h6>
                        </div>
                        <div class="card-body pt-3">
                            <ul class="list-group">
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Contract #:</strong> &nbsp; <?php echo htmlspecialchars($share['contract_number']); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Driver:</strong> &nbsp; <?php echo htmlspecialchars($share['driver_name']); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Type:</strong> &nbsp; <?php echo ucfirst(str_replace('_', ' ', $share['share_type'])); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Principal:</strong> &nbsp; $<?php echo number_format($share['principal'], 2); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Interest:</strong> &nbsp; <?php echo htmlspecialchars($share['interest']); ?>%</li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Joe's Share:</strong> &nbsp; <?php echo htmlspecialchars($share['joes_share']); ?>%</li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Joe's Share ($):</strong> &nbsp; $<?php echo number_format($joeShareAmount, 2); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Terms:</strong> &nbsp; <?php echo htmlspecialchars($share['terms']); ?> weeks</li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg bg-light"><strong class="text-dark">Total Payable:</strong> &nbsp; <strong>$<?php echo number_format($share['total_payable'], 2); ?></strong></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Weekly Payment:</strong> &nbsp; $<?php echo number_format($share['weekly_payment'], 2); ?></li>
                                <li class="list-group-item border-0 d-flex justify-content-between ps-0 mb-2 border-radius-lg"><strong class="text-dark">Status:</strong> &nbsp; <span class="badge bg-gradient-secondary"><?php echo htmlspecialchars($share['status']); ?></span></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Payment History Card -->
                <div class="col-lg-7">
                    <div class="card h-100">
                        <div class="card-header pb-0">
                            <h6 class="mb-0">Payment History</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="table-responsive">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Date</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Amount</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($payments)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-3">No payment records found for this share.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($payments as $payment): ?>
                                                <tr>
                                                    <td><span class="text-sm font-weight-bold"><?php echo date('m/d/Y', strtotime($payment['payment_date'])); ?></span></td>
                                                    <td><span class="text-sm font-weight-bold text-success">$<?php echo number_format($payment['amount'], 2); ?></span></td>
                                                    <td>
                                                        <p class="text-sm mb-0"><?php echo htmlspecialchars($payment['notes'] ?: 'N/A'); ?></p>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>