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

require_once '../../config/db_connect.php';
?>
<?php include 'includes/header.php'; 
include 'includes/quote_of_the_day.php';
?>
<?php
// Handle form submission for Add New Toll/Violation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['driver_id'])) {
    $driver_id = $_POST['driver_id'];
    $invoice_number = $_POST['invoice_number'];
    $due_date = $_POST['due_date'];
    $notice_date = $_POST['notice_date'];
    $deducted = $_POST['deducted'];
    $toll_amount = isset($_POST['toll_amount']) ? floatval($_POST['toll_amount']) : 0;
    $late_penalty = isset($_POST['late_penalty']) ? floatval($_POST['late_penalty']) : 0;
    $issued_by = $_POST['issued_by'];
    $plate_number = $_POST['plate_number'];
    $description = $_POST['description'];
    $additional_invoiced_amount = isset($_POST['additional_invoiced_amount']) ? floatval($_POST['additional_invoiced_amount']) : 0;
    $additional_amount_date = $_POST['additional_amount_date'] ?? null;
    $total_amount = $toll_amount + $late_penalty + $additional_invoiced_amount;
    $status = 'Unpaid';
    $source = 'manual';
    $created_by = null;
    $created_by_user = null;
    if (isset($_SESSION['user_type']) && isset($_SESSION['admin_id'])) {
        if ($_SESSION['user_type'] === 'admin') {
            $created_by = $_SESSION['admin_id'];
        } elseif ($_SESSION['user_type'] === 'accounting') {
            $created_by_user = $_SESSION['admin_id'];
        }
    }
    try {
        $stmt = $conn->prepare("INSERT INTO tbltolls_violations (
            driver_id, invoice_number, due_date, notice_date, is_deducted, total_amount, late_penalty, issued_by, plate_number, description, additional_amount, additional_amount_date, source, status, created_by, created_by_user
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $driver_id,
            $invoice_number,
            $due_date,
            $notice_date,
            ucfirst($deducted),
            $total_amount,
            $late_penalty,
            $issued_by,
            $plate_number,
            $description,
            $additional_invoiced_amount,
            $additional_amount_date,
            $source,
            $status,
            $created_by,
            $created_by_user
        ]);
        $success_message = "Toll/Violation added successfully!";
    } catch (PDOException $e) {
        $error_message = 'Error adding toll/violation: ' . $e->getMessage();
    }
}
// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_toll_id'])) {
    $delete_id = (int)$_POST['delete_toll_id'];
    try {
        $stmt = $conn->prepare("DELETE FROM tbltolls_violations WHERE id = ?");
        $stmt->execute([$delete_id]);
        $success_message = "Toll/Violation deleted successfully!";
    } catch (PDOException $e) {
        $error_message = 'Error deleting toll/violation: ' . $e->getMessage();
    }
}
// Handle confirm (mark as paid) action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_toll_id'])) {
    $confirm_id = (int)$_POST['confirm_toll_id'];
    $paid_by = null;
    $paid_by_type = null;
    if (isset($_SESSION['user_type']) && (isset($_SESSION['admin_id']) || isset($_SESSION['user_id']))) {
        if ($_SESSION['user_type'] === 'admin') {
            $paid_by = $_SESSION['admin_id'];
            $paid_by_type = 'admin';
        } elseif ($_SESSION['user_type'] === 'accounting') {
            $paid_by = $_SESSION['user_id'];
            $paid_by_type = 'accounting';
        }
    }
    try {
        $stmt = $conn->prepare("UPDATE tbltolls_violations SET status = 'Paid', paid_by = ?, paid_by_type = ?, paid_at = NOW() WHERE id = ?");
        $stmt->execute([$paid_by, $paid_by_type, $confirm_id]);
        $success_message = "Toll/Violation marked as paid!";
    } catch (PDOException $e) {
        $error_message = 'Error marking as paid: ' . $e->getMessage();
    }
}
// Fetch drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
// Fetch unpaid tolls/violations
$unconfirmed_tolls = $conn->query("SELECT t.*, u.name as driver_name FROM tbltolls_violations t LEFT JOIN tbluser u ON t.driver_id = u.id WHERE t.status = 'Unpaid' ORDER BY t.due_date DESC")->fetchAll(PDO::FETCH_ASSOC);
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
<!-- Tolls and Violations Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Tolls and Violations Management</h1>
    <p class="text-gray-600">Manage all tolls and violations efficiently.</p>
</div>

<!-- Add New Tolls Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add New Toll/Violation</h2>
    <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-4" id="tollForm" autocomplete="off">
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
            <label for="invoice_number" class="block text-sm font-medium text-gray-700">Invoice #</label>
            <input type="text" id="invoice_number" name="invoice_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700">Due Date</label>
            <input type="date" id="due_date" name="due_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="notice_date" class="block text-sm font-medium text-gray-700">Notice Date</label>
            <input type="date" id="notice_date" name="notice_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="deducted" class="block text-sm font-medium text-gray-700">Deducted</label>
            <select id="deducted" name="deducted" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="not yet">Not Yet</option>
                <option value="yes">Yes</option>
            </select>
        </div>
        <div>
            <label for="toll_amount" class="block text-sm font-medium text-gray-700">Toll Amount ($)</label>
            <input type="number" id="toll_amount" name="toll_amount" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required oninput="updateTollSummary()">
        </div>
        <div>
            <label for="late_penalty" class="block text-sm font-medium text-gray-700">Late Penalty Charges ($)</label>
            <input type="number" id="late_penalty" name="late_penalty" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" oninput="updateTollSummary()">
        </div>
        <div>
            <label for="issued_by" class="block text-sm font-medium text-gray-700">Issued By</label>
            <input type="text" id="issued_by" name="issued_by" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="plate_number" class="block text-sm font-medium text-gray-700">Plate #</label>
            <input type="text" id="plate_number" name="plate_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div>
            <label for="additional_invoiced_amount" class="block text-sm font-medium text-gray-700">Additional Invoiced Amount ($)</label>
            <input type="number" id="additional_invoiced_amount" name="additional_invoiced_amount" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" oninput="updateTollSummary()">
        </div>
        <div>
            <label for="additional_amount_date" class="block text-sm font-medium text-gray-700">Additional Amount Date</label>
            <input type="date" id="additional_amount_date" name="additional_amount_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save</span>
            </button>
        </div>
    </form>
    <!-- Toll Summary -->
    <div class="mt-6 p-4 bg-gray-50 rounded-xl shadow-inner">
        <h3 class="text-lg font-semibold theme-text mb-2">Toll Summary</h3>
        <div class="flex flex-col md:flex-row gap-6">
            <div class="text-gray-500">Toll Amount: <span class="font-bold theme-text" id="summaryTollAmount">$0.00</span></div>
            <div class="text-gray-500">Late Penalty: <span class="font-bold theme-text" id="summaryLatePenalty">$0.00</span></div>
            <div class="text-gray-500">Additional Invoiced: <span class="font-bold theme-text" id="summaryAdditional">$0.00</span></div>
            <div class="text-gray-700 font-bold">Total: <span class="theme-text" id="summaryTotal">$0.00</span></div>
        </div>
    </div>
</div>
<script>
    function updateTollSummary() {
        const toll = parseFloat(document.getElementById('toll_amount').value) || 0;
        const penalty = parseFloat(document.getElementById('late_penalty').value) || 0;
        const additional = parseFloat(document.getElementById('additional_invoiced_amount').value) || 0;
        document.getElementById('summaryTollAmount').textContent = '$' + toll.toFixed(2);
        document.getElementById('summaryLatePenalty').textContent = '$' + penalty.toFixed(2);
        document.getElementById('summaryAdditional').textContent = '$' + additional.toFixed(2);
        document.getElementById('summaryTotal').textContent = '$' + (toll + penalty + additional).toFixed(2);
    }
</script>
<!-- Unpaid Tolls Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Unpaid Tolls and Violations</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (count($unconfirmed_tolls) > 0): ?>
                    <?php foreach ($unconfirmed_tolls as $toll): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['driver_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['invoice_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['due_date']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($toll['plate_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($toll['total_amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Unpaid</span></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="edit_toll.php?id=<?php echo $toll['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Mark this toll/violation as paid?');">
                                    <input type="hidden" name="confirm_toll_id" value="<?php echo $toll['id']; ?>">
                                    <button type="submit" class="text-green-600 hover:text-green-900" style="background:none;border:none;padding:0;cursor:pointer;">Confirm</button>
                                </form>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this toll/violation?');">
                                    <input type="hidden" name="delete_toll_id" value="<?php echo $toll['id']; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900" style="background:none;border:none;padding:0;cursor:pointer;">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">No unconfirmed tolls or violations found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="flex justify-end mt-4">
        <a href="paid_tolls.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Paid Tolls</span>
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>