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

include __DIR__ . '/../../config/db_connect.php';


// Get drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
$success_message = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contract'])) {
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
    $repair_receipt_path = null;

    // Set creator_id from session
    $creator_id = null;
    if (isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'accounting') && isset($_SESSION['admin_id'])) {
        $creator_id = $_SESSION['admin_id'];
    }

    // Handle file upload for repair receipt
    if (isset($_FILES['repair_receipt']) && $_FILES['repair_receipt']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../uploads/repair_receipts/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES['repair_receipt']['name'], PATHINFO_EXTENSION);
        $unique_filename = 'receipt_' . uniqid() . '_' . time() . '.' . $file_extension;
        $target_file = $upload_dir . $unique_filename;

        // Basic validation
        $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['repair_receipt']['tmp_name'], $target_file)) {
                $repair_receipt_path = 'uploads/repair_receipts/' . $unique_filename; // Path to store in DB
            } else {
                $errors[] = "There was an error moving the uploaded file.";
            }
        } else {
            $errors[] = "Invalid file type. Only JPG, JPEG, PNG, and PDF are allowed.";
        }
    }

    // Validate required fields
    if ($driver_id <= 0) $errors[] = "Please select a driver.";
    if ($insurance_tags < 0) $errors[] = "Insurance/Tags amount cannot be negative.";
    if ($repairs < 0) $errors[] = "Repairs amount cannot be negative.";
    if ($sellers_fee < 0) $errors[] = "Seller's fee cannot be negative.";
    if ($notarization_fee < 0) $errors[] = "Notarization fee cannot be negative.";
    if ($equipment_value <= 0) $errors[] = "Equipment value must be greater than 0.";
    if ($contract_amount <= 0) $errors[] = "Contract amount must be greater than 0.";
    if (empty($contract_start_date)) $errors[] = "Contract start date is required.";
    if (empty($contract_end_date)) $errors[] = "Contract end date is required.";
    if (strtotime($contract_end_date) <= strtotime($contract_start_date)) {
        $errors[] = "Contract end date must be after start date.";
    }
    if (empty($make)) $errors[] = "Make is required.";
    if (empty($model)) $errors[] = "Model is required.";
    if (empty($vin_number)) $errors[] = "VIN number is required.";
    if (strlen($vin_number) !== 17) $errors[] = "VIN number must be 17 characters.";

    if (empty($errors)) {
        $contract_number = 'LP' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
        try {
            $stmt = $conn->prepare("INSERT INTO tbllease_purchases (
                contract_number, driver_id, insurance_tags, repairs, sellers_fee, notarization_fee,
                equipment_value, contract_amount, contract_start_date, contract_end_date,
                make, model, vin_number, created_by, repair_receipt_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $contract_number,
                $driver_id,
                $insurance_tags,
                $repairs,
                $sellers_fee,
                $notarization_fee,
                $equipment_value,
                $contract_amount,
                $contract_start_date,
                $contract_end_date,
                $make,
                $model,
                $vin_number,
                $creator_id,
                $repair_receipt_path
            ]);
            $success_message = "Lease/Purchase contract added successfully!";
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Fetch only the 5 most recent contracts
$contracts = $conn->query("SELECT lp.*, u.name as driver_name FROM tbllease_purchases lp LEFT JOIN tbluser u ON lp.driver_id = u.id ORDER BY lp.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// After fetching $contracts, calculate confirmed payments for each contract
foreach ($contracts as &$contract) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
    $stmt->execute([$contract['id']]);
    $total_paid = $stmt->fetchColumn();
    $contract['remaining_balance'] = $contract['contract_amount'] - $total_paid;
}
unset($contract);

// Filter out contracts with remaining_balance <= 0
$contracts = array_filter($contracts, function ($c) {
    return $c['remaining_balance'] > 0;
});

$add_payment_success = '';
$add_payment_errors = [];
if (isset($_POST['add_payment'])) {
    $lease_contract_id = intval($_POST['lease_contract_id']);
    $payment_date = $_POST['payment_date'];
    $payment_amount = floatval($_POST['payment_amount']);
    $payment_notes = trim($_POST['payment_notes']);
    $created_by = null;
    $created_by_user = null;
    if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' && isset($_SESSION['admin_id'])) {
        $created_by = intval($_SESSION['admin_id']);
    } elseif (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'accounting' && isset($_SESSION['admin_id'])) {
        $created_by_user = intval($_SESSION['admin_id']);
    }

    // Validate
    if ($lease_contract_id <= 0) $add_payment_errors[] = 'Please select a contract.';
    if (empty($payment_date)) $add_payment_errors[] = 'Payment date is required.';
    if ($payment_amount <= 0) $add_payment_errors[] = 'Payment amount must be greater than 0.';

    if (empty($add_payment_errors)) {
        try {
            $stmt = $conn->prepare("INSERT INTO tbllease_purchase_payments (lease_id, payment_date, amount, description, status, created_by, created_by_user) VALUES (?, ?, ?, ?, 'Unconfirmed', ?, ?)");
            $stmt->execute([$lease_contract_id, $payment_date, $payment_amount, $payment_notes, $created_by, $created_by_user]);
            $add_payment_success = 'Payment added successfully! Awaiting confirmation.';
        } catch (Exception $e) {
            $add_payment_errors[] = 'Error adding payment: ' . $e->getMessage();
        }
    }
}

$delete_success = '';
$delete_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_contract_id'])) {
    $delete_id = intval($_POST['delete_contract_id']);
    try {
        $stmt = $conn->prepare("DELETE FROM tbllease_purchases WHERE id = ?");
        $stmt->execute([$delete_id]);
        $delete_success = 'Contract deleted successfully!';
        // Refresh contracts after delete
        $contracts = $conn->query("SELECT lp.*, u.name as driver_name FROM tbllease_purchases lp LEFT JOIN tbluser u ON lp.driver_id = u.id ORDER BY lp.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($contracts as &$contract) {
            $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM tbllease_purchase_payments WHERE lease_id = ? AND status = 'Confirmed'");
            $stmt->execute([$contract['id']]);
            $total_paid = $stmt->fetchColumn();
            $contract['remaining_balance'] = $contract['contract_amount'] - $total_paid;
        }
        unset($contract);
        $contracts = array_filter($contracts, function ($c) {
            return $c['remaining_balance'] > 0;
        });
    } catch (Exception $e) {
        $delete_error = 'Error deleting contract: ' . $e->getMessage();
    }
}
?>
<?php include 'includes/header.php';
include 'includes/quote_of_the_day.php'; ?>

<!-- Lease and Purchase Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Lease and Purchase Management</h1>
    <p class="text-gray-600">Manage all vehicle lease and purchase agreements.</p>
</div>

<!-- Add New Lease Contract Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add New Lease Contract</h2>
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
            <ul class="list-disc pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?= htmlspecialchars($driver['id']) ?>" <?= isset($_POST['driver_id']) && $_POST['driver_id'] == $driver['id'] ? 'selected' : '' ?>><?= htmlspecialchars($driver['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="insurance_tags" class="block text-sm font-medium text-gray-700">Insurance/Tags</label>
            <input type="number" step="0.01" id="insurance_tags" name="insurance_tags" value="<?= isset($_POST['insurance_tags']) ? htmlspecialchars($_POST['insurance_tags']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="repairs" class="block text-sm font-medium text-gray-700">Repairs</label>
            <input type="number" step="0.01" id="repairs" name="repairs" value="<?= isset($_POST['repairs']) ? htmlspecialchars($_POST['repairs']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="repair_receipt" class="block text-sm font-medium text-gray-700">Upload Receipts - Repair</label>
            <input type="file" id="repair_receipt" name="repair_receipt" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
        </div>
        <div>
            <label for="sellers_fee" class="block text-sm font-medium text-gray-700">Seller Fee</label>
            <input type="number" step="0.01" id="sellers_fee" name="sellers_fee" value="<?= isset($_POST['sellers_fee']) ? htmlspecialchars($_POST['sellers_fee']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="notarization_fee" class="block text-sm font-medium text-gray-700">Notarization Fee</label>
            <input type="number" step="0.01" id="notarization_fee" name="notarization_fee" value="<?= isset($_POST['notarization_fee']) ? htmlspecialchars($_POST['notarization_fee']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="equipment_value" class="block text-sm font-medium text-gray-700">Equipment Value</label>
            <input type="number" step="0.01" id="equipment_value" name="equipment_value" value="<?= isset($_POST['equipment_value']) ? htmlspecialchars($_POST['equipment_value']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_amount" class="block text-sm font-medium text-gray-700">Contract Amount</label>
            <input type="number" step="0.01" id="contract_amount" name="contract_amount" value="<?= isset($_POST['contract_amount']) ? htmlspecialchars($_POST['contract_amount']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_start_date" class="block text-sm font-medium text-gray-700">Contract Start Date</label>
            <input type="date" id="contract_start_date" name="contract_start_date" value="<?= isset($_POST['contract_start_date']) ? htmlspecialchars($_POST['contract_start_date']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="contract_end_date" class="block text-sm font-medium text-gray-700">Contract End Date</label>
            <input type="date" id="contract_end_date" name="contract_end_date" value="<?= isset($_POST['contract_end_date']) ? htmlspecialchars($_POST['contract_end_date']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="make" class="block text-sm font-medium text-gray-700">Make</label>
            <input type="text" id="make" name="make" value="<?= isset($_POST['make']) ? htmlspecialchars($_POST['make']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="model" class="block text-sm font-medium text-gray-700">Model</label>
            <input type="text" id="model" name="model" value="<?= isset($_POST['model']) ? htmlspecialchars($_POST['model']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="vin_number" class="block text-sm font-medium text-gray-700">VIN#</label>
            <input type="text" id="vin_number" name="vin_number" maxlength="17" value="<?= isset($_POST['vin_number']) ? htmlspecialchars($_POST['vin_number']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2 flex justify-end space-x-2 mt-4">
            <button type="submit" name="add_contract" value="1" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save</span>
            </button>
        </div>
    </form>
</div>

<?php if (!empty($contracts)): ?>
    <!-- Add Payment Section -->
    <div class="theme-card rounded-xl shadow-lg p-6 mb-8">
        <h2 class="text-xl font-semibold theme-text mb-4">Add Payment</h2>
        <?php if (!empty($add_payment_success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
                <?= htmlspecialchars($add_payment_success) ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($add_payment_errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
                <ul class="list-disc pl-5">
                    <?php foreach ($add_payment_errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="lease_contract_id" class="block text-sm font-medium text-gray-700">Contract</label>
                <select id="lease_contract_id" name="lease_contract_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                    <option value="">Select a Contract</option>
                    <?php foreach ($contracts as $contract): ?>
                        <option value="<?= htmlspecialchars($contract['id']) ?>">
                            <?= htmlspecialchars($contract['contract_number']) ?> - <?= htmlspecialchars($contract['driver_name']) ?> (Remaining: $<?= number_format($contract['remaining_balance'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="payment_date" class="block text-sm font-medium text-gray-700">Payment Date</label>
                    <input type="date" id="payment_date" name="payment_date" value="<?= date('Y-m-d') ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                </div>
                <div>
                    <label for="payment_amount" class="block text-sm font-medium text-gray-700">Payment Amount</label>
                    <input type="number" step="0.01" id="payment_amount" name="payment_amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                </div>
            </div>
            <div class="md:col-span-2">
                <label for="payment_notes" class="block text-sm font-medium text-gray-700">Notes</label>
                <textarea id="payment_notes" name="payment_notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
            </div>
            <div class="md:col-span-2 flex justify-end">
                <a href="unconfirmed_lease_payments.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition-colors duration-200 flex items-center space-x-2 mr-2">
                    <i class="fas fa-eye"></i>
                    <span>View Unconfirmed Payments</span>
                </a>
                <button type="submit" name="add_payment" value="1" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Add Payment</span>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Lease & Purchase Contracts Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Lease & Purchase Contracts</h2>
    <?php if (!empty($delete_success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($delete_success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($delete_error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
            <?= htmlspecialchars($delete_error) ?>
        </div>
    <?php endif; ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Contract #</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Vehicle</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Amount</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Start Date</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Balance</th>
                    <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                    <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php foreach ($contracts as $contract): ?>
                    <tr>
                        <td class="px-3 py-4 text-sm"><?= htmlspecialchars($contract['contract_number']) ?></td>
                        <td class="px-3 py-4 text-sm truncate max-w-24" title="<?= htmlspecialchars($contract['driver_name']) ?>"><?= htmlspecialchars($contract['driver_name']) ?></td>
                        <td class="px-3 py-4 text-sm">
                            <div class="truncate max-w-32" title="<?= htmlspecialchars($contract['make'] . ' ' . $contract['model']) ?>">
                                <?= htmlspecialchars($contract['make'] . ' ' . $contract['model']) ?>
                            </div>
                            <div class="text-xs text-gray-400 truncate max-w-32" title="<?= htmlspecialchars($contract['vin_number']) ?>">
                                VIN: <?= htmlspecialchars($contract['vin_number']) ?>
                            </div>
                        </td>
                        <td class="px-3 py-4 text-sm font-medium">$<?= number_format($contract['contract_amount'], 2) ?></td>
                        <td class="px-3 py-4 text-sm"><?= date('m/d/Y', strtotime($contract['contract_start_date'])) ?></td>
                        <td class="px-3 py-4 text-sm font-medium">$<?= number_format($contract['remaining_balance'], 2) ?></td>
                        <td class="px-3 py-4 text-sm">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800"><?= htmlspecialchars($contract['status']) ?></span>
                        </td>
                        <td class="px-3 py-4 text-sm text-right space-x-2">
                            <a href="view_lease_purchase.php?id=<?= $contract['id'] ?>" class="text-blue-600 hover:text-blue-900 text-xs">View</a>
                            <a href="edit_lease_purchase.php?id=<?= $contract['id'] ?>" class="text-yellow-600 hover:text-yellow-900 text-xs">Edit</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this contract?');">
                                <input type="hidden" name="delete_contract_id" value="<?= $contract['id'] ?>">
                                <button type="submit" class="text-red-600 hover:text-red-900 text-xs bg-transparent border-0 cursor-pointer">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="flex justify-end mt-4">
            <a href="all_lease_purchases.php" class="inline-flex items-center px-6 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition mr-2">
                <i class="fas fa-list mr-2"></i> View All Lease & Purchase Contracts
            </a>
            <a href="paid_lease_purchases.php" class="inline-flex items-center px-6 py-2 bg-green-600 text-white rounded-lg shadow hover:bg-green-700 transition">
                <i class="fas fa-check mr-2"></i> View Paid Contracts
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<script>
    const contractBalances = <?php echo json_encode($balances); ?>;
    const select = document.getElementById('lease_contract_id');
    const balanceDiv = document.getElementById('remaining-balance');

    function updateBalance() {
        const val = select.value;
        if (val && contractBalances[val] !== undefined) {
            balanceDiv.textContent = 'Remaining Balance: $' + Number(contractBalances[val]).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        } else {
            balanceDiv.textContent = '';
        }
    }
    select.addEventListener('change', updateBalance);
    // Show on page load if a contract is pre-selected
    updateBalance();
</script>