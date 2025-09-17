<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get toll ID from URL
$toll_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get current toll/violation data
$stmt = $conn->prepare("SELECT * FROM tbltolls_violations WHERE id = ?");
$stmt->execute([$toll_id]);
$toll = $stmt->fetch();

if (!$toll) {
    echo '<div class="p-6 text-center text-red-600">Toll/Violation not found. <a href="tolls.php" class="text-blue-600 underline">Back to Tolls</a></div>';
    include 'includes/footer.php';
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    try {
        $stmt = $conn->prepare("UPDATE tbltolls_violations SET
            driver_id = ?, invoice_number = ?, due_date = ?, notice_date = ?, is_deducted = ?, total_amount = ?, late_penalty = ?, issued_by = ?, plate_number = ?, description = ?, additional_amount = ?, additional_amount_date = ?
            WHERE id = ?");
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
            $toll_id
        ]);
        $success_message = "Toll/Violation updated successfully!";
        // Refresh data
        $stmt = $conn->prepare("SELECT * FROM tbltolls_violations WHERE id = ?");
        $stmt->execute([$toll_id]);
        $toll = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = 'Error updating toll/violation: ' . $e->getMessage();
    }
}
?>
<div class="max-w-3xl mx-auto bg-white rounded-xl shadow-lg p-8 mt-8">
    <a href="tolls.php" class="inline-block mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Tolls
    </a>
    <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
        <i class="fas fa-edit text-blue-500"></i> Edit Toll/Violation
    </h2>
    <?php if (isset($success_message)): ?>
        <div class="alert alert-success mb-4" style="background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger mb-4" style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-2 gap-4" autocomplete="off">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>" <?php if ($toll['driver_id'] == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="invoice_number" class="block text-sm font-medium text-gray-700">Invoice #</label>
            <input type="text" id="invoice_number" name="invoice_number" value="<?php echo htmlspecialchars($toll['invoice_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700">Due Date</label>
            <input type="date" id="due_date" name="due_date" value="<?php echo htmlspecialchars($toll['due_date']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="notice_date" class="block text-sm font-medium text-gray-700">Notice Date</label>
            <input type="date" id="notice_date" name="notice_date" value="<?php echo htmlspecialchars($toll['notice_date']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="deducted" class="block text-sm font-medium text-gray-700">Deducted</label>
            <select id="deducted" name="deducted" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="Not Yet" <?php if ($toll['is_deducted'] == 'Not Yet') echo 'selected'; ?>>Not Yet</option>
                <option value="Yes" <?php if ($toll['is_deducted'] == 'Yes') echo 'selected'; ?>>Yes</option>
            </select>
        </div>
        <div>
            <label for="toll_amount" class="block text-sm font-medium text-gray-700">Toll Amount ($)</label>
            <input type="number" id="toll_amount" name="toll_amount" value="<?php echo htmlspecialchars($toll['total_amount'] - $toll['late_penalty'] - $toll['additional_amount']); ?>" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required oninput="updateTollSummary()">
        </div>
        <div>
            <label for="late_penalty" class="block text-sm font-medium text-gray-700">Late Penalty Charges ($)</label>
            <input type="number" id="late_penalty" name="late_penalty" value="<?php echo htmlspecialchars($toll['late_penalty']); ?>" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" oninput="updateTollSummary()">
        </div>
        <div>
            <label for="issued_by" class="block text-sm font-medium text-gray-700">Issued By</label>
            <input type="text" id="issued_by" name="issued_by" value="<?php echo htmlspecialchars($toll['issued_by']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="plate_number" class="block text-sm font-medium text-gray-700">Plate #</label>
            <input type="text" id="plate_number" name="plate_number" value="<?php echo htmlspecialchars($toll['plate_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
            <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"><?php echo htmlspecialchars($toll['description']); ?></textarea>
        </div>
        <div>
            <label for="additional_invoiced_amount" class="block text-sm font-medium text-gray-700">Additional Invoiced Amount ($)</label>
            <input type="number" id="additional_invoiced_amount" name="additional_invoiced_amount" value="<?php echo htmlspecialchars($toll['additional_amount']); ?>" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" oninput="updateTollSummary()">
        </div>
        <div>
            <label for="additional_amount_date" class="block text-sm font-medium text-gray-700">Additional Amount Date</label>
            <input type="date" id="additional_amount_date" name="additional_amount_date" value="<?php echo htmlspecialchars($toll['additional_amount_date']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2 flex justify-end mt-4">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
    <!-- Toll Summary -->
    <div class="mt-6 p-4 bg-gray-50 rounded-xl shadow-inner">
        <h3 class="text-lg font-semibold theme-text mb-2">Toll Summary</h3>
        <div class="flex flex-col md:flex-row gap-6">
            <div class="text-gray-500">Toll Amount: <span class="font-bold theme-text" id="summaryTollAmount">$<?php echo number_format($toll['total_amount'] - $toll['late_penalty'] - $toll['additional_amount'], 2); ?></span></div>
            <div class="text-gray-500">Late Penalty: <span class="font-bold theme-text" id="summaryLatePenalty">$<?php echo number_format($toll['late_penalty'], 2); ?></span></div>
            <div class="text-gray-500">Additional Invoiced: <span class="font-bold theme-text" id="summaryAdditional">$<?php echo number_format($toll['additional_amount'], 2); ?></span></div>
            <div class="text-gray-700 font-bold">Total: <span class="theme-text" id="summaryTotal">$<?php echo number_format($toll['total_amount'], 2); ?></span></div>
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
<?php include 'includes/footer.php'; ?>