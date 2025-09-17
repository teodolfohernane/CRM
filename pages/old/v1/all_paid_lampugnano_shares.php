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

// Fetch all closed (paid) shares
$stmt = $conn->prepare("
    SELECT ls.*, u.name as driver_name
    FROM lampugnano_shares ls
    JOIN tbluser u ON ls.driver_id = u.id
    WHERE ls.status = 'Closed'
    ORDER BY ls.created_at DESC
");
$stmt->execute();
$paid_shares = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summaries
$total_paid_shares = count($paid_shares);
$total_principal = array_sum(array_column($paid_shares, 'principal'));
$total_paid_amount = array_sum(array_column($paid_shares, 'total_payable'));

// Calculate total Joe's share
$total_joe_share = 0;
foreach ($paid_shares as $share) {
    $interestAmount = $share['principal'] * ($share['interest'] / 100);
    $joeShareAmount = $interestAmount * ($share['joes_share'] / 100);
    $total_joe_share += $joeShareAmount;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>All Paid Lampugnano Shares</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Paid Lampugnano Shares</h6>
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
            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid Shares</p>
                                        <h5 class="font-weight-bolder"><?php echo $total_paid_shares; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow-success text-center rounded-circle"><i class="fa-solid fa-check text-lg opacity-10"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Principal</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_principal, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow-info text-center rounded-circle"><i class="fa-solid fa-coins text-lg opacity-10"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_paid_amount, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow-primary text-center rounded-circle"><i class="fa-solid fa-credit-card text-lg opacity-10"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Joe's Share</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_joe_share, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow-warning text-center rounded-circle"><i class="fa-solid fa-user text-lg opacity-10"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Paid Shares Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                            <h6>Paid Shares</h6>
                            <a href="lampugnano.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Contract #</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Driver</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Payable</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Date Closed</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Joe's Share ($)</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($paid_shares)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">No paid shares found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($paid_shares as $share): ?>
                                                <tr>
                                                    <td>
                                                        <p class="text-xs font-weight-bold mb-0 px-3"><?php echo htmlspecialchars($share['contract_number']); ?></p>
                                                    </td>
                                                    <td>
                                                        <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($share['driver_name']); ?></p>
                                                    </td>
                                                    <td class="align-middle text-center text-sm"><span class="badge badge-sm bg-gradient-success">$<?php echo number_format($share['total_payable'], 2); ?></span></td>
                                                    <td class="align-middle text-center text-sm"><span class="text-secondary text-xs font-weight-bold"><?php echo date('m/d/Y', strtotime($share['created_at'])); ?></span></td>
                                                    <td class="align-middle text-center text-sm"><span class="badge badge-sm bg-gradient-secondary"><?php echo htmlspecialchars($share['status']); ?></span></td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold">
                                                            $<?php
                                                                $interestAmount = $share['principal'] * ($share['interest'] / 100);
                                                                $joeShareAmount = $interestAmount * ($share['joes_share'] / 100);
                                                                echo number_format($joeShareAmount, 2);
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <a href="view_paid_share.php?id=<?php echo $share['id']; ?>" class="btn btn-sm btn-info">View</a>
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