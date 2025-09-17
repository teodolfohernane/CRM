<?php
require_once '../../config/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<p>Invalid load ID.</p>';
    echo '<a href="loads.php" class="btn btn-primary">Back</a>';
    exit();
}

$id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
$stmt->execute([$id]);
$load = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$load) {
    echo '<p>Load not found.</p>';
    echo '<a href="loads.php" class="btn btn-primary">Back</a>';
    exit();
}

$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>
<div class="max-w-2xl mx-auto bg-white rounded-xl shadow-lg p-8 mt-8">
    <h2 class="text-2xl font-bold mb-4 theme-text">Edit Load</h2>
    <form method="POST" action="update_load.php">
        <input type="hidden" name="id" value="<?php echo $load['id']; ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Carrier</label>
                <input type="text" name="carrier" value="<?php echo htmlspecialchars($load['carrier']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Company</label>
                <input type="text" name="company" value="<?php echo htmlspecialchars($load['company']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Date</label>
                <input type="date" name="load_date" value="<?php echo htmlspecialchars($load['load_date']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Load #</label>
                <input type="text" name="load_number" value="<?php echo htmlspecialchars($load['load_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Shipper (Origin)</label>
                <input type="text" name="origin" value="<?php echo htmlspecialchars($load['origin']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Receiver (Destination)</label>
                <input type="text" name="destination" value="<?php echo htmlspecialchars($load['destination']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Loaded Miles</label>
                <input type="text" name="loaded_miles" value="<?php echo htmlspecialchars($load['loaded_miles']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Deadhead Miles</label>
                <input type="text" name="deadhead_miles" value="<?php echo htmlspecialchars($load['deadhead_miles']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Pickup Time</label>
                <input type="text" name="pickup_time" value="<?php echo htmlspecialchars($load['pickup_time']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Drop Off Time</label>
                <input type="text" name="dropoff_time" value="<?php echo htmlspecialchars($load['dropoff_time']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Truck #</label>
                <input type="text" name="truck_number" value="<?php echo htmlspecialchars($load['truck_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Trailer #</label>
                <input type="text" name="trailer_number" value="<?php echo htmlspecialchars($load['trailer_number']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Select a Driver</label>
                <select name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text" required>
                    <option value="">Select Driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?php echo $driver['id']; ?>" <?php if ($load['driver_id'] == $driver['id']) echo 'selected'; ?>><?php echo htmlspecialchars($driver['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Weight</label>
                <input type="text" name="weight" value="<?php echo htmlspecialchars($load['weight']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Rate Amount</label>
                <input type="number" step="0.01" name="rate_amount" value="<?php echo htmlspecialchars($load['rate_amount']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Rate Per Mile</label>
                <input type="number" step="0.01" name="rate_per_mile" value="<?php echo htmlspecialchars($load['rate_per_mile']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Factoring Company</label>
                <input type="text" name="factoring_company" value="<?php echo htmlspecialchars($load['factoring_company']); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Notes</label>
                <textarea name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2 bg-gray-50 theme-text"><?php echo htmlspecialchars($load['notes']); ?></textarea>
            </div>
        </div>
        <div class="flex justify-between mt-6">
            <a href="loads.php" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2"><i class="fas fa-arrow-left"></i><span>Back</span></a>
            <button type="submit" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2"><i class="fas fa-save"></i><span>Save Changes</span></button>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>