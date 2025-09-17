<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

// Get rental ID
$rental_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$rental_id) {
    echo '<div class="p-6 text-red-600">Invalid rental ID.</div>';
    include 'includes/footer.php';
    exit;
}
// Fetch rental details
$stmt = $conn->prepare("SELECT * FROM truck_rentals WHERE id = ?");
$stmt->execute([$rental_id]);
$rental = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rental) {
    echo '<div class="p-6 text-red-600">Rental not found.</div>';
    include 'includes/footer.php';
    exit;
}
// Fetch drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$success_message = $error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = $_POST['driver_id'];
    $truck_number = trim($_POST['truck_number']);
    $vin_number = trim($_POST['vin_number']);
    $agreement_date = $_POST['agreement_date'];
    $rental_rate = $_POST['rental_rate'];
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    try {
        $update = $conn->prepare("UPDATE truck_rentals SET driver_id=?, truck_number=?, vin_number=?, agreement_date=?, rental_amount=?, notes=?, updated_at=NOW() WHERE id=?");
        $update->execute([$driver_id, $truck_number, $vin_number, $agreement_date, $rental_rate, $notes, $rental_id]);
        $success_message = 'Rental updated successfully!';
        // Refresh data
        $stmt->execute([$rental_id]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = 'Error updating rental: ' . $e->getMessage();
    }
}
?>
<div class="max-w-2xl mx-auto mt-10">
    <a href="view_truck_rental.php?id=<?php echo $rental_id; ?>" class="inline-flex items-center mb-6 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition">
        <i class="fas fa-arrow-left mr-2"></i> Back to Rental
    </a>
    <div class="bg-white rounded-2xl shadow-xl p-8">
        <h2 class="text-2xl font-bold text-blue-800 mb-6 flex items-center gap-2">
            <i class="fas fa-edit text-blue-500"></i> Edit Truck Rental
        </h2>
        <?php if ($success_message): ?>
            <div class="mb-4 p-3 rounded bg-green-100 text-green-800"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="mb-4 p-3 rounded bg-red-100 text-red-800"><?php echo $error_message; ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
                    <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                        <option value="">Select Driver</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?php echo $driver['id']; ?>" <?php if ($driver['id'] == $rental['driver_id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="truck_number" class="block text-sm font-medium text-gray-700">Truck #</label>
                    <input type="text" id="truck_number" name="truck_number" value="<?php echo htmlspecialchars($rental['truck_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
                <div>
                    <label for="vin_number" class="block text-sm font-medium text-gray-700">VIN #</label>
                    <input type="text" id="vin_number" name="vin_number" value="<?php echo htmlspecialchars($rental['vin_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
                <div>
                    <label for="agreement_date" class="block text-sm font-medium text-gray-700">Date</label>
                    <input type="date" id="agreement_date" name="agreement_date" value="<?php echo htmlspecialchars($rental['agreement_date']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
                <div>
                    <label for="rental_rate" class="block text-sm font-medium text-gray-700">Rental Rate (USD)</label>
                    <input type="number" id="rental_rate" name="rental_rate" step="0.01" value="<?php echo htmlspecialchars($rental['rental_amount']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
                <div class="md:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2"><?php echo htmlspecialchars($rental['notes']); ?></textarea>
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-save"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>