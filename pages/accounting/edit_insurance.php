<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get policy ID from URL
$policy_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch policy details
$stmt = $conn->prepare("SELECT * FROM insurance_policies WHERE id = ?");
$stmt->execute([$policy_id]);
$policy = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$policy) {
    echo '<div class="p-6 text-center text-red-600">Policy not found.</div>';
    include 'includes/footer.php';
    exit();
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_policy'])) {
    $policy_number = $_POST['policy_number'] ?? '';
    $insured_party = $_POST['insured_party'] ?? '';
    $provider = $_POST['provider'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $coverage_amount = $_POST['coverage_amount'] ?? '';
    $notes = $_POST['notes'] ?? '';

    $update_stmt = $conn->prepare("UPDATE insurance_policies SET policy_number = ?, insured_party = ?, provider = ?, start_date = ?, end_date = ?, coverage_amount = ?, notes = ? WHERE id = ?");
    $update_stmt->execute([$policy_number, $insured_party, $provider, $start_date, $end_date, $coverage_amount, $notes, $policy_id]);

    // Refresh data after update
    $stmt->execute([$policy_id]);
    $policy = $stmt->fetch(PDO::FETCH_ASSOC);

    echo '<div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">Policy updated successfully!</div>';
}
?>

<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Edit Insurance Policy</h2>
        <a href="insurance.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Back to Insurance</a>
    </div>

    <form method="POST">
        <div class="grid grid-cols-2 gap-4">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Policy Number</label>
                <input type="text" name="policy_number" value="<?= htmlspecialchars($policy['policy_number']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Insurance Type</label>
                <input type="text" name="insured_party" value="<?= htmlspecialchars($policy['insured_party']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Insurance Provider</label>
                <input type="text" name="provider" value="<?= htmlspecialchars($policy['provider']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Coverage Amount</label>
                <input type="number" name="coverage_amount" value="<?= htmlspecialchars($policy['coverage_amount']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($policy['start_date']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2">End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($policy['end_date']) ?>" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
            </div>
        </div>
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2">Policy Details</label>
            <textarea name="notes" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" rows="3" required><?= htmlspecialchars($policy['notes']) ?></textarea>
        </div>
        <div class="flex justify-end">
            <button type="submit" name="update_policy" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Update Policy</button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>