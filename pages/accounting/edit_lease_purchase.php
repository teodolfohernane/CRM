<?php
include __DIR__ . '/../../config/db_connect.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo '<div class="p-6 text-red-600">Invalid contract ID. <a href="lease-purchase.php" class="text-blue-600 underline">Back</a></div>';
    exit;
}

// Get drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch contract
$stmt = $conn->prepare("SELECT * FROM tbllease_purchases WHERE id = ?");
$stmt->execute([$id]);
$contract = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$contract) {
    echo '<div class="p-6 text-red-600">Contract not found. <a href="lease-purchase.php" class="text-blue-600 underline">Back</a></div>';
    exit;
}

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_contract'])) {
    $driver_id = isset($_POST['driver_id']) ? intval($_POST['driver_id']) : 0;
    $insurance_tags = isset($_POST['insurance_tags']) ? floatval($_POST['insurance_tags']) : 0;
    $repairs = isset($_POST['repairs']) ? floatval($_POST['repairs']) : 0;
    $sellers_fee = isset($_POST['sellers_fee']) ? floatval($_POST['sellers_fee']) : 0;
    $notarization_fee = isset($_POST['notarization_fee']) ? floatval($_POST['notarization_fee']) : 0;
    $equipment_value = isset($_POST['equipment_value']) ? floatval($_POST['equipment_value']) : 0;
    $contract_amount = isset($_POST['contract_amount']) ? floatval($_POST['contract_amount']) : 0;
    $contract_start_date = isset($_POST['contract_start_date']) ? $_POST['contract_start_date'] : '';
    $contract_end_date = isset($_POST['contract_end_date']) ? $_POST['contract_end_date'] : '';
    $make = isset($_POST['make']) ? trim($_POST['make']) : '';
    $model = isset($_POST['model']) ? trim($_POST['model']) : '';
    $vin_number = isset($_POST['vin_number']) ? trim($_POST['vin_number']) : '';
    $status = isset($_POST['status']) ? $_POST['status'] : $contract['status'];

    // Validate
    if ($driver_id <= 0) $error = "Please select a driver.";
    elseif ($insurance_tags < 0) $error = "Insurance/Tags amount cannot be negative.";
    elseif ($repairs < 0) $error = "Repairs amount cannot be negative.";
    elseif ($sellers_fee < 0) $error = "Seller's fee cannot be negative.";
    elseif ($notarization_fee < 0) $error = "Notarization fee cannot be negative.";
    elseif ($equipment_value <= 0) $error = "Equipment value must be greater than 0.";
    elseif ($contract_amount <= 0) $error = "Contract amount must be greater than 0.";
    elseif (empty($contract_start_date)) $error = "Contract start date is required.";
    elseif (empty($contract_end_date)) $error = "Contract end date is required.";
    elseif (strtotime($contract_end_date) <= strtotime($contract_start_date)) $error = "Contract end date must be after start date.";
    elseif (empty($make)) $error = "Make is required.";
    elseif (empty($model)) $error = "Model is required.";
    elseif (empty($vin_number)) $error = "VIN number is required.";
    elseif (strlen($vin_number) !== 17) $error = "VIN number must be 17 characters.";
    else {
        try {
            $stmt = $conn->prepare("UPDATE tbllease_purchases SET driver_id=?, insurance_tags=?, repairs=?, sellers_fee=?, notarization_fee=?, equipment_value=?, contract_amount=?, contract_start_date=?, contract_end_date=?, make=?, model=?, vin_number=?, status=? WHERE id=?");
            $stmt->execute([$driver_id, $insurance_tags, $repairs, $sellers_fee, $notarization_fee, $equipment_value, $contract_amount, $contract_start_date, $contract_end_date, $make, $model, $vin_number, $status, $id]);
            $success = "Contract updated successfully!";
            // Refresh contract data
            $stmt = $conn->prepare("SELECT * FROM tbllease_purchases WHERE id = ?");
            $stmt->execute([$id]);
            $contract = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $error = 'Error updating contract: ' . $e->getMessage();
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8 mt-8">
    <a href="lease-purchase.php" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Lease & Purchase
    </a>
    <h2 class="text-2xl font-bold mb-4 theme-text">Edit Lease & Purchase Contract</h2>
    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?= htmlspecialchars($driver['id']) ?>" <?= $contract['driver_id'] == $driver['id'] ? 'selected' : '' ?>><?= htmlspecialchars($driver['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="insurance_tags" class="block text-sm font-medium text-gray-700">Insurance/Tags</label>
            <input type="number" step="0.01" id="insurance_tags" name="insurance_tags" value="<?= htmlspecialchars($contract['insurance_tags']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="repairs" class="block text-sm font-medium text-gray-700">Repairs</label>
            <input type="number" step="0.01" id="repairs" name="repairs" value="<?= htmlspecialchars($contract['repairs']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="sellers_fee" class="block text-sm font-medium text-gray-700">Seller Fee</label>
            <input type="number" step="0.01" id="sellers_fee" name="sellers_fee" value="<?= htmlspecialchars($contract['sellers_fee']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="notarization_fee" class="block text-sm font-medium text-gray-700">Notarization Fee</label>
            <input type="number" step="0.01" id="notarization_fee" name="notarization_fee" value="<?= htmlspecialchars($contract['notarization_fee']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="equipment_value" class="block text-sm font-medium text-gray-700">Equipment Value</label>
            <input type="number" step="0.01" id="equipment_value" name="equipment_value" value="<?= htmlspecialchars($contract['equipment_value']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_amount" class="block text-sm font-medium text-gray-700">Contract Amount</label>
            <input type="number" step="0.01" id="contract_amount" name="contract_amount" value="<?= htmlspecialchars($contract['contract_amount']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_start_date" class="block text-sm font-medium text-gray-700">Contract Start Date</label>
            <input type="date" id="contract_start_date" name="contract_start_date" value="<?= htmlspecialchars($contract['contract_start_date']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_end_date" class="block text-sm font-medium text-gray-700">Contract End Date</label>
            <input type="date" id="contract_end_date" name="contract_end_date" value="<?= htmlspecialchars($contract['contract_end_date']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="make" class="block text-sm font-medium text-gray-700">Make</label>
            <input type="text" id="make" name="make" value="<?= htmlspecialchars($contract['make']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="model" class="block text-sm font-medium text-gray-700">Model</label>
            <input type="text" id="model" name="model" value="<?= htmlspecialchars($contract['model']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="vin_number" class="block text-sm font-medium text-gray-700">VIN#</label>
            <input type="text" id="vin_number" name="vin_number" maxlength="17" value="<?= htmlspecialchars($contract['vin_number']) ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="Active" <?= $contract['status'] == 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Completed" <?= $contract['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                <option value="Cancelled" <?= $contract['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="md:col-span-2 flex justify-end space-x-2 mt-4">
            <button type="submit" name="edit_contract" value="1" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>