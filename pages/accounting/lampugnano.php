<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}
/*
-- SQL to create the lampugnano_shares table:
CREATE TABLE lampugnano_shares (
    id INT AUTO_INCREMENT PRIMARY KEY,
    share_type ENUM('loan','truck_rental','lease_purchase') NOT NULL,
    driver_id INT NOT NULL,
    contract_number VARCHAR(100) NOT NULL,
    principal DECIMAL(12,2) NOT NULL,
    interest DECIMAL(5,2) NOT NULL,
    joes_share DECIMAL(5,2) NOT NULL,
    terms INT NOT NULL,
    total_payable DECIMAL(12,2) NOT NULL,
    weekly_payment DECIMAL(12,2) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Active','Closed') DEFAULT 'Active',
    FOREIGN KEY (driver_id) REFERENCES tbluser(id)
);
-- SQL to create the lampugnano_payments table:
CREATE TABLE lampugnano_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    share_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_date DATE NOT NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Confirmed', 'Unconfirmed') DEFAULT 'Confirmed',
    FOREIGN KEY (share_id) REFERENCES lampugnano_shares(id) ON DELETE CASCADE
);
*/
require_once '../../config/db_connect.php';
// Fetch drivers for dropdown
$driver_stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name");
$driver_stmt->execute();
$drivers = $driver_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active shares for payment form
$payment_shares_stmt = $conn->prepare("
    SELECT s.id, s.contract_number, s.terms, s.total_payable, u.name as driver_name,
           (SELECT COALESCE(SUM(amount), 0) FROM lampugnano_payments WHERE share_id = s.id AND status = 'Confirmed') as total_paid
    FROM lampugnano_shares s 
    JOIN tbluser u ON s.driver_id = u.id 
    WHERE s.status = 'Active' 
    ORDER BY s.created_at DESC
");
$payment_shares_stmt->execute();
$payment_shares = $payment_shares_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
$form_error = '';
$payment_form_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_share'])) {
        $share_type = $_POST['share_type'] ?? '';
        $driver_id = $_POST['driver_id'] ?? '';
        $contract_number = trim($_POST['contract_number'] ?? '');
        $principal = floatval($_POST['principal'] ?? 0);
        $interest = floatval($_POST['interest'] ?? 0);
        $joes_share = floatval($_POST['joes_share'] ?? 0);
        $terms = intval($_POST['terms'] ?? 0);
        // Calculate totals
        $interest_amount = $principal * ($interest / 100);
        $total_payable = $principal + $interest_amount;
        $weekly_payment = ($terms > 0) ? ($total_payable / $terms) : 0;

        // Determine created_by
        $created_by = null;
        if (isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'accounting') && isset($_SESSION['admin_id'])) {
            $created_by = $_SESSION['admin_id'];
        }

        // Basic validation
        if (!$share_type || !$driver_id || !$contract_number || $principal <= 0 || $terms <= 0) {
            $form_error = 'Please fill in all required fields.';
        } else {
            $stmt = $conn->prepare("INSERT INTO lampugnano_shares (share_type, driver_id, contract_number, principal, interest, joes_share, terms, total_payable, weekly_payment, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$share_type, $driver_id, $contract_number, $principal, $interest, $joes_share, $terms, $total_payable, $weekly_payment, $created_by]);
            // Redirect to avoid resubmission
            header('Location: lampugnano.php?success=1');
            exit();
        }
    }

    if (isset($_POST['save_payment'])) {
        $share_id = $_POST['payment_share_id'] ?? '';
        $amount = $_POST['payment_amount'] ?? '';
        $payment_date = $_POST['payment_date'] ?? '';
        $notes = $_POST['payment_notes'] ?? '';

        if (!$share_id || !$amount || !$payment_date) {
            $payment_form_error = 'Please select a share, and enter an amount and date.';
        } else {
            try {
                $conn->beginTransaction();

                $stmt = $conn->prepare("INSERT INTO lampugnano_payments (share_id, amount, payment_date, notes) VALUES (?, ?, ?, ?)");
                $stmt->execute([$share_id, $amount, $payment_date, $notes]);

                // Check if the share is now fully paid
                $share_stmt = $conn->prepare("SELECT total_payable FROM lampugnano_shares WHERE id = ?");
                $share_stmt->execute([$share_id]);
                $share = $share_stmt->fetch(PDO::FETCH_ASSOC);

                if ($share) {
                    $total_payable = $share['total_payable'];

                    $payments_stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total_paid FROM lampugnano_payments WHERE share_id = ? AND status = 'Confirmed'");
                    $payments_stmt->execute([$share_id]);
                    $total_paid = $payments_stmt->fetchColumn();

                    if (floatval($total_paid) >= floatval($total_payable)) {
                        $update_stmt = $conn->prepare("UPDATE lampugnano_shares SET status = 'Closed' WHERE id = ?");
                        $update_stmt->execute([$share_id]);
                    }
                }

                $conn->commit();
                header('Location: lampugnano.php?payment_success=1');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                $payment_form_error = "Failed to save payment: " . $e->getMessage();
            }
        }
    }
}
// Fetch only 5 active shares for summary table
$shares_stmt = $conn->prepare("
    SELECT s.*, u.name as driver_name, 
           (SELECT COALESCE(SUM(amount), 0) FROM lampugnano_payments WHERE share_id = s.id AND status = 'Confirmed') as total_paid
    FROM lampugnano_shares s 
    JOIN tbluser u ON s.driver_id = u.id 
    WHERE s.status = 'Active' 
    ORDER BY s.created_at DESC 
    LIMIT 5
");
$shares_stmt->execute();
$active_shares = $shares_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Monthly Payments Overview Logic ---
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Fetch monthly payment summary for the selected year
$monthly_payments_stmt = $conn->prepare("
    SELECT 
        MONTH(payment_date) as month, 
        SUM(amount) as total_paid
    FROM lampugnano_payments 
    WHERE status = 'Confirmed' AND YEAR(payment_date) = ?
    GROUP BY MONTH(payment_date)
    ORDER BY month ASC
");
$monthly_payments_stmt->execute([$selected_year]);
$monthly_payments = $monthly_payments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Create an array with all months initialized to 0
$payments_by_month = array_fill(1, 12, 0);
foreach ($monthly_payments as $payment) {
    $payments_by_month[intval($payment['month'])] = $payment['total_paid'];
}

// Get years for the filter dropdown
$years_stmt = $conn->query("SELECT DISTINCT YEAR(payment_date) as year FROM lampugnano_payments ORDER BY year DESC");
$available_years = $years_stmt->fetchAll(PDO::FETCH_COLUMN);
if (!in_array(date('Y'), $available_years)) {
    $available_years[] = date('Y');
    rsort($available_years);
}
?>
<?php include 'includes/header.php';
include 'includes/quote_of_the_day.php'; ?>

<!-- Lampugnano Payment Tracker Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Lampugnano Payment Tracker</h1>
    <p class="text-gray-600">Track Lampugnano related payments and shares.</p>
</div>

<!-- Create Lampugnano Share Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Create Lampugnano Share</h2>
    <?php if ($form_error): ?>
        <div class="bg-red-100 text-red-700 rounded p-2 mb-2"><?php echo htmlspecialchars($form_error); ?></div>
    <?php elseif (isset($_GET['success'])): ?>
        <div class="bg-green-100 text-green-700 rounded p-2 mb-2">Share created successfully!</div>
    <?php endif; ?>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" method="post" autocomplete="off">
        <div>
            <label for="share_type" class="block text-sm font-medium text-gray-700">Type</label>
            <select id="share_type" name="share_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Type</option>
                <option value="loan">Loan</option>
                <option value="truck_rental">Truck Rental</option>
                <option value="lease_purchase">Lease & Purchase</option>
            </select>
        </div>
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="contract_number" class="block text-sm font-medium text-gray-700">Contract/Loan Number</label>
            <input type="text" id="contract_number" name="contract_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="principal" class="block text-sm font-medium text-gray-700">Principal</label>
            <input type="number" id="principal" name="principal" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="interest" class="block text-sm font-medium text-gray-700">Interest %</label>
            <input type="number" id="interest" name="interest" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="joes_share" class="block text-sm font-medium text-gray-700">Joe's Share %</label>
            <input type="number" id="joes_share" name="joes_share" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="terms" class="block text-sm font-medium text-gray-700">Terms (Weeks)</label>
            <input type="number" id="terms" name="terms" step="1" min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2">
            <div id="lampugnano-summary" class="bg-gray-100 rounded-lg p-4 mt-4 text-gray-800">
                <h3 class="font-semibold mb-2">Summary</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div>Principal: <span id="summary-principal">0.00</span></div>
                    <div>Interest Amount: <span id="summary-interest">0.00</span></div>
                    <div>Total Payable: <span id="summary-total">0.00</span></div>
                    <div>Weekly Payment: <span id="summary-weekly">0.00</span></div>
                    <div>Number of Weeks: <span id="summary-terms">0</span></div>
                    <div class="font-bold text-blue-700">Total Joe's Share: <span id="summary-joes-share">0.00</span></div>
                </div>
            </div>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" name="create_share" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-plus"></i>
                <span>Create Share</span>
            </button>
        </div>
    </form>
</div>

<!-- Active Lampugnano Shares Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Active Lampugnano Shares</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Type</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Contract/Loan #</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Principal</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Interest %</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Joe's Share</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Terms</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Total Paid</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Remaining</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Weekly Payment</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (count($active_shares) === 0): ?>
                    <tr>
                        <td colspan="11" class="px-3 py-4 text-center text-gray-400">No active shares found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($active_shares as $share):
                        $remaining = $share['total_payable'] - $share['total_paid'];
                        $profit = $share['principal'] * ($share['interest'] / 100);
                        $joes_share_value = $profit * ($share['joes_share'] / 100);
                    ?>
                        <tr>
                            <td class="px-3 py-4 text-sm"><?php echo ucfirst(str_replace('_', ' ', $share['share_type'])); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($share['driver_name']); ?>"><?php echo htmlspecialchars($share['driver_name']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-28" title="<?php echo htmlspecialchars($share['contract_number']); ?>"><?php echo htmlspecialchars($share['contract_number']); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['principal'], 2); ?></td>
                            <td class="px-3 py-4 text-sm"><?php echo number_format($share['interest'], 2); ?>%</td>
                            <td class="px-3 py-4 text-sm font-medium text-blue-700">$<?php echo number_format($joes_share_value, 2); ?></td>
                            <td class="px-3 py-4 text-sm"><?php echo $share['terms']; ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['total_paid'], 2); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($remaining, 2); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($share['weekly_payment'], 2); ?></td>
                            <td class="px-3 py-4 text-sm">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800"><?php echo $share['status']; ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="flex justify-end mt-4">
        <a href="all_lampugnano_shares.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Active Lampugnano Shares</span>
        </a>
    </div>
</div>

<!-- Record Payment Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Record Payment</h2>
    <?php if ($payment_form_error): ?>
        <div class="bg-red-100 text-red-700 rounded p-2 mb-2"><?php echo htmlspecialchars($payment_form_error); ?></div>
    <?php elseif (isset($_GET['payment_success'])): ?>
        <div class="bg-green-100 text-green-700 rounded p-2 mb-2">Payment recorded successfully!</div>
    <?php endif; ?>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" method="post" autocomplete="off">
        <div class="md:col-span-2">
            <label for="payment_share_id" class="block text-sm font-medium text-gray-700">Select Share</label>
            <select id="payment_share_id" name="payment_share_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select a Share</option>
                <?php foreach ($payment_shares as $share):
                    $remaining_balance = $share['total_payable'] - $share['total_paid'];
                ?>
                    <option value="<?php echo $share['id']; ?>"
                        data-contract="<?php echo htmlspecialchars($share['contract_number']); ?>"
                        data-terms="<?php echo $share['terms']; ?>"
                        data-remaining="<?php echo number_format($remaining_balance, 2); ?>">
                        <?php echo htmlspecialchars($share['contract_number'] . ' - ' . $share['driver_name'] . ' (Remaining: $' . number_format($remaining_balance, 2) . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="payment_contract_number" class="block text-sm font-medium text-gray-700">Contract #</label>
            <input type="text" id="payment_contract_number" name="payment_contract_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-100 theme-text" readonly>
        </div>
        <div>
            <label for="payment_remaining_balance" class="block text-sm font-medium text-gray-700">Remaining Balance</label>
            <input type="text" id="payment_remaining_balance" name="payment_remaining_balance" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-100 theme-text" readonly>
        </div>
        <div>
            <label for="payment_terms" class="block text-sm font-medium text-gray-700">Terms</label>
            <input type="text" id="payment_terms" name="payment_terms" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-100 theme-text" readonly>
        </div>
        <div>
            <label for="payment_amount" class="block text-sm font-medium text-gray-700">Amount</label>
            <input type="number" id="payment_amount" name="payment_amount" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="payment_date" class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" id="payment_date" name="payment_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2">
            <label for="payment_notes" class="block text-sm font-medium text-gray-700">Note</label>
            <textarea id="payment_notes" name="payment_notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div class="md:col-span-2 flex justify-end space-x-4">
            <a href="all_lampugnano_payments.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-list-alt"></i>
                <span>View Payment Record</span>
            </a>
            <button type="submit" name="save_payment" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-money-bill-transfer"></i>
                <span>Save Payment</span>
            </button>
        </div>
    </form>
</div>

<!-- Monthly Payments Overview Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text">Monthly Payments Overview</h2>
        <form method="get" id="year-filter-form" class="flex items-center space-x-2">
            <select name="year" onchange="document.getElementById('year-filter-form').submit()" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <?php foreach ($available_years as $year): ?>
                    <option value="<?php echo $year; ?>" <?php if ($year == $selected_year) echo 'selected'; ?>>
                        <?php echo $year; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Paid</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php foreach ($payments_by_month as $month_num => $total_paid): ?>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('F', mktime(0, 0, 0, $month_num, 10)); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($total_paid, 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View all Payments Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">View All Payments</h2>
    <p class="text-gray-600 mb-4">Access a comprehensive archive of all Lampugnano payment records.</p>
    <button class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
        <i class="fas fa-file-invoice-dollar"></i>
        <span>View All Records</span>
    </button>
</div>

<script>
    function updateLampugnanoSummary() {
        const principal = parseFloat(document.getElementById('principal').value) || 0;
        const interest = parseFloat(document.getElementById('interest').value) || 0;
        const joesSharePercent = parseFloat(document.getElementById('joes_share').value) || 0;
        const terms = parseInt(document.getElementById('terms').value) || 0;
        const interestAmount = principal * (interest / 100);
        const totalPayable = principal + interestAmount;
        const weeklyPayment = terms > 0 ? totalPayable / terms : 0;
        // Joe's share: user-defined percent of profit (profit = interestAmount)
        const joesShare = interestAmount * (joesSharePercent / 100);
        document.getElementById('summary-principal').textContent = principal.toFixed(2);
        document.getElementById('summary-interest').textContent = interestAmount.toFixed(2);
        document.getElementById('summary-total').textContent = totalPayable.toFixed(2);
        document.getElementById('summary-weekly').textContent = weeklyPayment.toFixed(2);
        document.getElementById('summary-terms').textContent = terms;
        document.getElementById('summary-joes-share').textContent = joesShare.toFixed(2);
    }
    document.getElementById('principal').addEventListener('input', updateLampugnanoSummary);
    document.getElementById('interest').addEventListener('input', updateLampugnanoSummary);
    document.getElementById('joes_share').addEventListener('input', updateLampugnanoSummary);
    document.getElementById('terms').addEventListener('input', updateLampugnanoSummary);
    updateLampugnanoSummary();

    document.getElementById('payment_share_id').addEventListener('change', function() {
        var selected = this.options[this.selectedIndex];
        document.getElementById('payment_contract_number').value = selected.getAttribute('data-contract') || '';
        document.getElementById('payment_terms').value = selected.getAttribute('data-terms') || '';
        document.getElementById('payment_remaining_balance').value = selected.getAttribute('data-remaining') ? '$' + selected.getAttribute('data-remaining') : '';
    });
</script>

<?php include 'includes/footer.php'; ?>