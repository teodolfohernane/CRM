<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../../config/db_connect.php'; ?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/quote_of_the_day.php'; ?>
<?php include 'includes/theme-config.php'; // for session

// Handle form submission for Create New Loan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['driver_id'])) {
    $driver_id = $_POST['driver_id'];
    $loan_number = !empty($_POST['loan_number']) ? $_POST['loan_number'] : ('LOAN-' . date('Ymd') . '-' . rand(1000, 9999));
    $purpose = $_POST['purpose'];
    $loan_amount = $_POST['loan_amount'];
    $interest_rate = $_POST['interest_rate'];
    $terms = $_POST['terms'];
    $first_payment_date = $_POST['first_payment_date'];
    $collateral = $_POST['collateral'] ?? null;
    $status = $_POST['status'];

    // Calculate derived values
    $interest_amount = ($loan_amount * $interest_rate / 100);
    $payback_amount = $loan_amount + $interest_amount;
    $weekly_payment = $terms > 0 ? $payback_amount / $terms : 0;
    $repayment_due_date = date('Y-m-d', strtotime($first_payment_date . " + " . ($terms * 7) . " days"));

    // Allow both admin and accounting users to add loans
    $created_by = null;
    $created_by_user = null;
    if (isset($_SESSION['user_type']) && isset($_SESSION['admin_id'])) {
        if ($_SESSION['user_type'] === 'admin') {
            $created_by = $_SESSION['admin_id']; // from tbladmin
        } elseif ($_SESSION['user_type'] === 'accounting') {
            $created_by_user = $_SESSION['admin_id']; // from tbluser
        }
    }

    try {
        $stmt = $conn->prepare("INSERT INTO tblloans (
            loan_number, driver_id, purpose, loan_amount, interest_rate, 
            terms, first_payment_date, repayment_due_date, collateral,
            interest_amount, payback_amount, weekly_payment, remaining_balance, status, created_by, created_by_user
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $loan_number,
            $driver_id,
            $purpose,
            $loan_amount,
            $interest_rate,
            $terms,
            $first_payment_date,
            $repayment_due_date,
            $collateral,
            $interest_amount,
            $payback_amount,
            $weekly_payment,
            $payback_amount,
            $status,
            $created_by,
            $created_by_user
        ]);
        $success_message = "Loan created successfully! Loan number: " . $loan_number;
    } catch (PDOException $e) {
        die('Error creating loan: ' . $e->getMessage());
    }
}
// Handle form submission for Update Loan Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_loan_payment'])) {
    $loan_id = $_POST['loan_id'];
    $payment_date = $_POST['payment_date'];
    $payment_amount = $_POST['payment_amount'];
    $status = 'Unconfirmed';
    $created_by = null;
    $created_by_user = null;
    if (isset($_SESSION['user_type']) && isset($_SESSION['admin_id'])) {
        if ($_SESSION['user_type'] === 'admin') {
            $created_by = $_SESSION['admin_id']; // from tbladmin
        } elseif ($_SESSION['user_type'] === 'accounting') {
            $created_by_user = $_SESSION['admin_id']; // from tbluser
        }
    }
    // Fetch current remaining balance
    $balStmt = $conn->prepare("SELECT remaining_balance FROM tblloans WHERE id = ?");
    $balStmt->execute([$loan_id]);
    $current_balance = $balStmt->fetchColumn();
    if ($payment_amount > $current_balance) {
        $error_message = 'Payment amount cannot be greater than the remaining balance ($' . number_format($current_balance, 2) . ').';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO tblloan_payments (
            loan_id, payment_amount, payment_date, status, created_by, created_by_user
        ) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $loan_id,
                $payment_amount,
                $payment_date,
                $status,
                $created_by,
                $created_by_user
            ]);
            $success_message = "Loan payment recorded successfully!";
        } catch (PDOException $e) {
            $error_message = 'Error recording payment: ' . $e->getMessage();
        }
    }
}
// Fetch drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
// Fetch only the 5 latest active loans for the main table
$active_loans = $conn->query("SELECT l.*, u.name as borrower_name FROM tblloans l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.status = 'Active' ORDER BY l.id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Calculate missing weekly_payment and remaining_balance values
foreach ($active_loans as &$loan) {
    // Calculate payback_amount if not set
    if (empty($loan['payback_amount'])) {
        $loan_amount = $loan['loan_amount'] ?? 0;
        $interest_rate = $loan['interest_rate'] ?? 0;
        $interest_amount = $loan_amount * ($interest_rate / 100);
        $loan['payback_amount'] = $loan_amount + $interest_amount;
    }
    
    // Calculate weekly payment if not set
    if (empty($loan['weekly_payment']) || $loan['weekly_payment'] == 0) {
        if (!empty($loan['payback_amount']) && !empty($loan['terms']) && $loan['terms'] > 0) {
            $loan['weekly_payment'] = $loan['payback_amount'] / $loan['terms'];
        } else {
            $loan['weekly_payment'] = 0;
        }
    }
    
    // Calculate remaining balance if not set
    if (empty($loan['remaining_balance']) && !empty($loan['payback_amount'])) {
        $loan['remaining_balance'] = $loan['payback_amount'];
    } elseif (empty($loan['remaining_balance'])) {
        $loan['remaining_balance'] = $loan['loan_amount'] ?? 0;
    }
}
?>
<?php if (isset($success_message)): ?>
    <div class="alert alert-success" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;">
        <?php echo $success_message; ?>
    </div>
<?php endif; ?>
<?php if (isset($error_message)): ?>
    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:20px;">
        <?php echo $error_message; ?>
    </div>
<?php endif; ?>
<!-- Loans Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Loans Management</h1>
    <p class="text-gray-600">Efficiently manage all outstanding and processed loans.</p>
</div>

<!-- Create New Loan Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Create New Loan</h2>
    <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-4" id="loanForm" autocomplete="off">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name'] ?? ''); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="loan_number" class="block text-sm font-medium text-gray-700">Loan Number</label>
            <input type="text" id="loan_number" name="loan_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2">
            <label for="purpose" class="block text-sm font-medium text-gray-700">Purpose</label>
            <textarea id="purpose" name="purpose" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required></textarea>
        </div>
        <div>
            <label for="loan_amount" class="block text-sm font-medium text-gray-700">Loan Amount</label>
            <input type="number" id="loan_amount" name="loan_amount" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="interest_rate" class="block text-sm font-medium text-gray-700">Interest Rate (%)</label>
            <input type="number" id="interest_rate" name="interest_rate" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="terms" class="block text-sm font-medium text-gray-700">Terms (Weeks)</label>
            <input type="number" id="terms" name="terms" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="first_payment_date" class="block text-sm font-medium text-gray-700">First Payment Date</label>
            <input type="date" id="first_payment_date" name="first_payment_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2">
            <label for="collateral" class="block text-sm font-medium text-gray-700">Collateral (Optional)</label>
            <input type="text" id="collateral" name="collateral" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="Active">Active</option>
                <option value="Completed">Completed</option>
            </select>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-plus-circle"></i>
                <span>Add</span>
            </button>
        </div>
    </form>
    <!-- Loan Summary -->
    <div class="mt-8 p-6 bg-gray-50 rounded-xl shadow-inner">
        <h3 class="text-lg font-semibold theme-text mb-4">Loan Summary</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <div class="text-gray-500">Total Interest</div>
                <div class="text-2xl font-bold theme-text" id="totalInterest">$0.00</div>
            </div>
            <div>
                <div class="text-gray-500">Total Payable</div>
                <div class="text-2xl font-bold theme-text" id="totalPayable">$0.00</div>
            </div>
            <div>
                <div class="text-gray-500">Weekly Payment</div>
                <div class="text-2xl font-bold theme-text" id="weeklyPayment">$0.00</div>
            </div>
        </div>
    </div>
</div>
<script>
    function calculateLoanSummary() {
        const amount = parseFloat(document.getElementById('loan_amount').value) || 0;
        const rate = parseFloat(document.getElementById('interest_rate').value) || 0;
        const terms = parseInt(document.getElementById('terms').value) || 0;
        // Simple interest calculation
        const totalInterest = amount * (rate / 100);
        const totalPayable = amount + totalInterest;
        const weeklyPayment = terms > 0 ? totalPayable / terms : 0;
        document.getElementById('totalInterest').textContent = '$' + totalInterest.toFixed(2);
        document.getElementById('totalPayable').textContent = '$' + totalPayable.toFixed(2);
        document.getElementById('weeklyPayment').textContent = '$' + weeklyPayment.toFixed(2);
    }
    ['loan_amount', 'interest_rate', 'terms'].forEach(id => {
        document.getElementById(id).addEventListener('input', calculateLoanSummary);
    });
</script>
<!-- Active Loans Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Active Loans</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Loan Number</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Borrower</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weekly Payment</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining Balance</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (count($active_loans) > 0): ?>
                    <?php foreach ($active_loans as $loan): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($loan['loan_number'] ?? ''); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($loan['borrower_name'] ?? ''); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['loan_amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['weekly_payment'] ?? 0, 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($loan['remaining_balance'] ?? 0, 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800"><?php echo htmlspecialchars($loan['status'] ?? ''); ?></span></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <a href="view_loan.php?id=<?php echo $loan['id']; ?>" class="text-blue-600 hover:text-blue-900">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">No active loans found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="flex justify-end mt-4">
        <a href="all_active_loans.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Active Loans</span>
        </a>
    </div>
</div>
<!-- Update Loan Payment Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Update Loan Payment</h2>
    <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-3 gap-4" id="updateLoanPaymentForm" autocomplete="off">
        <input type="hidden" name="update_loan_payment" value="1">
        <div>
            <label for="loan_id" class="block text-sm font-medium text-gray-700">Select Loan</label>
            <select id="loan_id" name="loan_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Choose a loan...</option>
                <?php foreach ($active_loans as $loan): ?>
                    <option value="<?php echo $loan['id']; ?>">
                        <?php echo htmlspecialchars(($loan['loan_number'] ?? '') . ' - ' . ($loan['borrower_name'] ?? '')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="payment_date" class="block text-sm font-medium text-gray-700">Payment Date</label>
            <input type="date" id="payment_date" name="payment_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div>
            <label for="payment_amount" class="block text-sm font-medium text-gray-700">Payment Amount</label>
            <input type="number" id="payment_amount" name="payment_amount" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-3 flex justify-end mt-4">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Record Payment</span>
            </button>
        </div>
    </form>
    <div class="flex justify-end mt-4">
        <a href="unconfirmed_payments.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Unconfirmed Payments</span>
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>