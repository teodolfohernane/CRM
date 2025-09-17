<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin = getAdminInfo($conn, $admin_id);

// Get filter parameters
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$driver_id = isset($_GET['driver_id']) ? intval($_GET['driver_id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Get active drivers for filter
$stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name");
$stmt->execute();
$drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build the query for lease/purchase contracts
$query = "SELECT lp.*, 
          u.name as driver_name,
          u.status as driver_status,
          (SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = lp.id AND status = 'Confirmed') as total_paid
          FROM tbllease_purchases lp
          JOIN tbluser u ON lp.driver_id = u.id
          WHERE 1=1";

$params = [];

if ($driver_id > 0) {
    $query .= " AND lp.driver_id = ?";
    $params[] = $driver_id;
}
if ($status !== '') {
    $query .= " AND lp.status = ?";
    $params[] = $status;
}
if ($month > 0 && $year > 0) {
    $query .= " AND (MONTH(lp.contract_start_date) = ? AND YEAR(lp.contract_start_date) = ? 
                OR MONTH(lp.contract_end_date) = ? AND YEAR(lp.contract_end_date) = ?)";
    $params[] = $month;
    $params[] = $year;
    $params[] = $month;
    $params[] = $year;
}

$query .= " ORDER BY lp.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$total_contracts = count($contracts);
$total_amount = 0;
$total_paid = 0;
foreach ($contracts as $contract) {
    $total_amount += $contract['contract_amount'];
    $total_paid += $contract['total_paid'] ?? 0;
}
$total_remaining = $total_amount - $total_paid;

// Fetch a unique quote of the day from the internet
function getQuoteOfTheDay()
{
    $today = date('Y-m-d');
    $dayOfYear = (int)date('z'); // 0-365
    $apiUrl = 'https://api.quotable.io/quotes?tags=business|success|inspirational|leadership&limit=1&skip=' . $dayOfYear;
    $response = @file_get_contents($apiUrl);
    if ($response !== false) {
        $data = json_decode($response, true);
        if (isset($data['results'][0]['content'], $data['results'][0]['author'])) {
            return [
                'quote' => $data['results'][0]['content'],
                'author' => $data['results'][0]['author']
            ];
        }
    }
    // Fallback quote
    return [
        'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
        'author' => 'Albert Schweitzer'
    ];
}
$quoteData = getQuoteOfTheDay();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Lease Purchase Management</title>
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
                    <h6 class="font-weight-bolder mb-0">Lease & Purchase Management</h6>
                    <div class="quote-of-the-day mt-2" style="font-size:1.1rem;font-style:italic;color:#444;max-width:600px;">
                        <span>“<?php echo htmlspecialchars($quoteData['quote']); ?>”</span>
                        <br><span style="font-size:0.95rem;font-weight:500;">- <?php echo htmlspecialchars($quoteData['author']); ?></span>
                    </div>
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
            <!-- User Greeting Card -->


            <!-- Summary Cards -->
            <div class="row">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-warning-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Contracts</p>
                                        <h5 class="font-weight-bolder"><?php echo formatNumber($total_contracts); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                                        <i class="fas fa-file-contract text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-info-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Amount</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_amount, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                                        <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card sticky-note bg-success-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Paid</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_paid, 2); ?></h5>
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
                    <div class="card sticky-note bg-primary-subtle shadow-sm">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-uppercase font-weight-bold">Remaining Balance</p>
                                        <h5 class="font-weight-bolder">$<?php echo number_format($total_remaining, 2); ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                                        <i class="fas fa-balance-scale text-lg opacity-10"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and Actions -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <div class="row">
                                <div class="col-6 d-flex align-items-center">
                                    <h6 class="mb-0">Filters</h6>
                                </div>
                                <div class="col-6 text-end">
                                    <a href="add_lease.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Add New Contract
                                    </a>
                                    <a href="add_lease_payment.php" class="btn btn-info ms-2">
                                        <i class="fas fa-money-bill me-2"></i>Add Payment
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Driver</label>
                                    <select name="driver_id" class="form-select">
                                        <option value="">All Drivers</option>
                                        <?php foreach ($drivers as $driver): ?>
                                            <option value="<?php echo $driver['id']; ?>" <?php echo $driver_id == $driver['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($driver['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Month</label>
                                    <select name="month" class="form-select">
                                        <option value="">All Months</option>
                                        <?php for ($m = 1; $m <= 12; $m++): ?>
                                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Year</label>
                                    <select name="year" class="form-select">
                                        <?php for ($y = date('Y'); $y >= date('Y') - 2; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="Completed" <?php echo $status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="Cancelled" <?php echo $status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contracts Table -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Lease & Purchase Contracts</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Contract Details</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Driver</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Amount</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Paid</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Remaining</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($contracts as $contract): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex px-2 py-1">
                                                        <div class="d-flex flex-column justify-content-center">
                                                            <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($contract['contract_number']); ?></h6>
                                                            <p class="text-xs text-secondary mb-0">
                                                                <?php echo htmlspecialchars($contract['make'] . ' ' . $contract['model']); ?><br>
                                                                VIN: <?php echo htmlspecialchars($contract['vin_number']); ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($contract['driver_name']); ?></p>
                                                    <p class="text-xs text-secondary mb-0">
                                                        <?php echo date('M d, Y', strtotime($contract['contract_start_date'])); ?> -
                                                        <?php echo date('M d, Y', strtotime($contract['contract_end_date'])); ?>
                                                    </p>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <span class="badge badge-sm bg-gradient-success">$<?php echo number_format($contract['contract_amount'], 2); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($contract['total_paid'] ?? 0, 2); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format(($contract['contract_amount'] - ($contract['total_paid'] ?? 0)), 2); ?></span>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <?php
                                                    $status_class = 'bg-gradient-secondary';
                                                    switch ($contract['status']) {
                                                        case 'Active':
                                                            $status_class = 'bg-gradient-success';
                                                            break;
                                                        case 'Completed':
                                                            $status_class = 'bg-gradient-info';
                                                            break;
                                                        case 'Cancelled':
                                                            $status_class = 'bg-gradient-danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge badge-sm <?php echo $status_class; ?>"><?php echo $contract['status']; ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="btn-group" role="group">
                                                        <a href="view_lease.php?id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <?php if ($contract['status'] === 'Active'): ?>
                                                            <a href="edit_lease.php?id=<?php echo $contract['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <button onclick="deleteLease(<?php echo $contract['id']; ?>)" class="btn btn-sm btn-danger" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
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
                                Lease & Purchase Management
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
    <script>
        function deleteLease(id) {
            if (confirm('Are you sure you want to delete this contract?')) {
                fetch('process_lease.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'action=delete&lease_id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) location.reload();
                        else alert('Error: ' + data.message);
                    });
            }
        }
    </script>
</body>

</html>