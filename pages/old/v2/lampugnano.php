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

$share_message = '';
$share_message_type = '';
$payment_message = '';
$payment_message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_share'])) {
        $type = $_POST['type'];
        $driver_id = $_POST['driver_id'];
        $contract_number = $_POST['contract_number'];
        $principal = $_POST['principal'];
        $interest = $_POST['interest'];
        $joe_share = $_POST['joe_share'];
        $terms = $_POST['terms'];

        $interest_amount = $principal * ($interest / 100);
        $total_payable = $principal + $interest_amount;
        $weekly_payment = ($terms > 0) ? ($total_payable / $terms) : 0;

        try {
            $stmt = $conn->prepare(
                "INSERT INTO lampugnano_shares (share_type, driver_id, contract_number, principal, interest, joes_share, terms, total_payable, weekly_payment)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$type, $driver_id, $contract_number, $principal, $interest, $joe_share, $terms, $total_payable, $weekly_payment]);

            $share_message = "Lampugnano share created successfully!";
            $share_message_type = "success";
        } catch (PDOException $e) {
            $share_message = "Error creating share: " . $e->getMessage();
            $share_message_type = "danger";
        }
    }

    if (isset($_POST['record_payment'])) {
        $share_id = $_POST['share_id'];
        $amount = $_POST['amount'];
        $payment_date = $_POST['payment_date'];
        $notes = $_POST['notes'];

        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare(
                "INSERT INTO lampugnano_payments (share_id, amount, payment_date, notes, status)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$share_id, $amount, $payment_date, $notes, 'Confirmed']);

            // Check if share is fully paid
            $share_check_stmt = $conn->prepare(
                "SELECT total_payable, (SELECT SUM(amount) FROM lampugnano_payments WHERE share_id = ? AND status = 'Confirmed') as total_paid 
                 FROM lampugnano_shares WHERE id = ?"
            );
            $share_check_stmt->execute([$share_id, $share_id]);
            $share_payment_info = $share_check_stmt->fetch(PDO::FETCH_ASSOC);

            if ($share_payment_info && $share_payment_info['total_paid'] >= $share_payment_info['total_payable']) {
                $update_stmt = $conn->prepare("UPDATE lampugnano_shares SET status = 'Closed' WHERE id = ?");
                $update_stmt->execute([$share_id]);
            }

            $conn->commit();
            $payment_message = "Payment recorded successfully!";
            $payment_message_type = "success";
        } catch (PDOException $e) {
            $conn->rollBack();
            $payment_message = "Error recording payment: " . $e->getMessage();
            $payment_message_type = "danger";
        }
    }
}

// Fetch summary data for cards
$summary_stmt = $conn->prepare("
    SELECT
        COUNT(id) as active_shares_count,
        COALESCE(SUM(principal), 0) as total_principal,
        COALESCE(SUM(total_payable), 0) as total_payable_amount
    FROM lampugnano_shares
    WHERE status = 'Active'
");
$summary_stmt->execute();
$summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);

$total_paid_stmt = $conn->prepare("
    SELECT COALESCE(SUM(p.amount), 0) as total_paid
    FROM lampugnano_payments p
    JOIN lampugnano_shares s ON p.share_id = s.id
    WHERE s.status = 'Active' AND p.status = 'Confirmed'
");
$total_paid_stmt->execute();
$total_paid = $total_paid_stmt->fetchColumn();

$remaining_balance = $summary['total_payable_amount'] - $total_paid;

// Fetch active Lampugnano shares for payment form
$payment_shares_stmt = $conn->prepare("
    SELECT s.id, s.contract_number, s.terms, s.total_payable, u.name as driver_name,
           (SELECT COALESCE(SUM(p.amount), 0) FROM lampugnano_payments p WHERE p.share_id = s.id AND p.status = 'Confirmed') as total_paid
    FROM lampugnano_shares s 
    JOIN tbluser u ON s.driver_id = u.id 
    WHERE s.status = 'Active' 
    ORDER BY s.created_at DESC
");
$payment_shares_stmt->execute();
$payment_shares = $payment_shares_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active Lampugnano shares for display table
$shares_stmt = $conn->prepare(
    "SELECT ls.*, u.name as driver_name 
     FROM lampugnano_shares ls
     JOIN tbluser u ON ls.driver_id = u.id
     WHERE ls.status = 'Active'
     ORDER BY ls.created_at DESC"
);
$shares_stmt->execute();
$shares = $shares_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active drivers for filter
$stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name");
$stmt->execute();
$drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-t" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Lampugnano Share</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Lampugnano Share</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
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

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Active Shares</p>
                                        <h5 class="font-weight-bolder mb-0">
                                            <?php echo $summary['active_shares_count']; ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-list text-lg opacity-10" aria-hidden="true"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Principal</p>
                                        <h5 class="font-weight-bolder mb-0">
                                            $<?php echo number_format($summary['total_principal'], 2); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-coins text-lg opacity-10" aria-hidden="true"></i>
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
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Paid</p>
                                        <h5 class="font-weight-bolder mb-0">
                                            $<?php echo number_format($total_paid, 2); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-coins text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Remaining Balance</p>
                                        <h5 class="font-weight-bolder mb-0">
                                            $<?php echo number_format($remaining_balance, 2); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fa-solid fa-clock text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-7 mb-lg-0 mb-4">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6 class="mb-0">Create Lampugnano Share</h6>
                            <?php if ($share_message): ?>
                                <div class="alert alert-<?php echo $share_message_type; ?> text-white mt-2" role="alert">
                                    <?php echo htmlspecialchars($share_message); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="lampugnano.php" class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Type</label>
                                    <select name="type" class="form-select" required>
                                        <option value="">Choose...</option>
                                        <option value="Loan">Loan</option>
                                        <option value="Truck Rental">Truck Rental</option>
                                        <option value="Lease and Purchase">Lease and Purchase</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Select Driver</label>
                                    <select name="driver_id" class="form-select" required>
                                        <option value="">Select a driver...</option>
                                        <?php foreach ($drivers as $driver): ?>
                                            <option value="<?php echo $driver['id']; ?>">
                                                <?php echo htmlspecialchars($driver['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Contract/Loan Number</label>
                                    <input type="text" name="contract_number" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Principal</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" name="principal" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Interest</label>
                                    <input type="number" step="0.01" name="interest" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Joe's Share</label>
                                    <input type="number" step="0.01" name="joe_share" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Terms (weeks)</label>
                                    <input type="number" name="terms" class="form-control" placeholder="e.g., 3" required>
                                </div>
                                <div class="col-12">
                                    <div class="alert alert-info" id="lampugnano-summary">
                                        <strong>Total with Interest:</strong> $<span id="totalWithInterest">0.00</span><br>
                                        <strong>Total Interest:</strong> $<span id="totalInterest">0.00</span><br>
                                        <strong>Weekly Payment:</strong> $<span id="weeklyPayment">0.00</span><br>
                                        <strong>Joe's Share (of Interest):</strong> $<span id="joeShareAmount">0.00</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="create_share" class="btn btn-primary">Create Share</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Record Payment</h6>
                                <a href="all_lampugnano_payments.php" class="btn btn-outline-primary btn-sm">View All Payments</a>
                            </div>
                            <?php if ($payment_message): ?>
                                <div class="alert alert-<?php echo $payment_message_type; ?> text-white mt-2" role="alert">
                                    <?php echo htmlspecialchars($payment_message); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="lampugnano.php" class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Select Lampugnano Share</label>
                                    <select name="share_id" id="share_select" class="form-select" required>
                                        <option value="">Choose a share...</option>
                                        <?php foreach ($payment_shares as $p_share):
                                            $remaining_balance = $p_share['total_payable'] - $p_share['total_paid'];
                                        ?>
                                            <option value="<?php echo $p_share['id']; ?>"
                                                data-contract-number="<?php echo htmlspecialchars($p_share['contract_number']); ?>"
                                                data-remaining-balance="<?php echo number_format($remaining_balance, 2); ?>"
                                                data-terms="<?php echo htmlspecialchars($p_share['terms']); ?>">
                                                <?php echo htmlspecialchars($p_share['contract_number']) . ' - ' . htmlspecialchars($p_share['driver_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contract #</label>
                                    <input type="text" id="payment_contract_number" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Remaining Balance</label>
                                    <input type="text" id="payment_remaining_balance" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Terms</label>
                                    <input type="text" id="payment_terms" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Amount</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Note</label>
                                    <textarea name="notes" class="form-control"></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="record_payment" class="btn btn-success">Record Payment</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">Active Lampugnano Shares</h6>
                            <a href="all_paid_lampugnano_shares.php" class="btn btn-outline-info btn-sm">View Paid Shares</a>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Share Type</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Driver</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Contract/Loan #</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Principal</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Interest %</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Joe's Share %</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Joe's Share ($)</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Terms (Weeks)</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Payable</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Weekly Payment</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Created At</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($shares)): ?>
                                            <tr>
                                                <td colspan="10" class="text-center py-4">No active shares found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($shares as $share): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex px-2 py-1">
                                                            <div class="d-flex flex-column justify-content-center">
                                                                <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($share['share_type']); ?></h6>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($share['driver_name']); ?></p>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($share['contract_number']); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($share['principal'], 2); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($share['interest']); ?>%</span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($share['joes_share']); ?>%</span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold">
                                                            $<?php
                                                                $interestAmount = $share['principal'] * ($share['interest'] / 100);
                                                                $joeShareAmount = $interestAmount * ($share['joes_share'] / 100);
                                                                echo number_format($joeShareAmount, 2);
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($share['terms']); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($share['total_payable'], 2); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center text-sm">
                                                        <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($share['weekly_payment'], 2); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo date('m/d/Y', strtotime($share['created_at'])); ?></span>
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
    <script>
        document.getElementById('share_select').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            document.getElementById('payment_contract_number').value = selectedOption.getAttribute('data-contract-number') || '';
            document.getElementById('payment_remaining_balance').value = selectedOption.getAttribute('data-remaining-balance') ? '$' + selectedOption.getAttribute('data-remaining-balance') : '';
            document.getElementById('payment_terms').value = selectedOption.getAttribute('data-terms') ? selectedOption.getAttribute('data-terms') + ' weeks' : '';
        });

        function updateLampugnanoSummary() {
            const principal = parseFloat(document.querySelector('input[name="principal"]').value) || 0;
            const interestPercent = parseFloat(document.querySelector('input[name="interest"]').value) || 0;
            const joeSharePercent = parseFloat(document.querySelector('input[name="joe_share"]').value) || 0;
            const terms = parseFloat(document.querySelector('input[name="terms"]').value) || 0;

            const interestAmount = principal * (interestPercent / 100);
            const totalWithInterest = principal + interestAmount;
            const weeklyPayment = terms > 0 ? totalWithInterest / terms : 0;
            const joeShareAmount = interestAmount * (joeSharePercent / 100);

            document.getElementById('totalWithInterest').textContent = totalWithInterest.toFixed(2);
            document.getElementById('totalInterest').textContent = interestAmount.toFixed(2);
            document.getElementById('weeklyPayment').textContent = weeklyPayment.toFixed(2);
            document.getElementById('joeShareAmount').textContent = joeShareAmount.toFixed(2);
        }

        ['principal', 'interest', 'joe_share', 'terms'].forEach(name => {
            document.querySelector(`input[name="${name}"]`).addEventListener('input', updateLampugnanoSummary);
        });

        // Call once on page load
        updateLampugnanoSummary();
    </script>
</body>

</html>