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

include 'includes/header.php';
include 'includes/quote_of_the_day.php';
?>

<!-- Truck Rentals Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Truck Rentals Management</h1>
    <p class="text-gray-600">Manage all rental contracts and truck availability.</p>
</div>

<!-- Success/Error Message -->
<div id="rental-success-message" style="display:none;background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;"></div>
<?php if (isset($_GET['success']) && $_GET['success'] == '1'): ?>
    <div class="mb-4 p-3 rounded bg-green-100 text-green-800" id="php-success-message">Rental added successfully!</div>
    <script>
        setTimeout(function() {
            var msg = document.getElementById('php-success-message');
            if (msg) msg.style.display = 'none';
        }, 3500);
    </script>
<?php endif; ?>

<!-- Add New Rental Contract Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add New Rental Contract</h2>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" id="rentalContractForm">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">Select Driver</option>
            </select>
        </div>
        <div>
            <label for="truck_number" class="block text-sm font-medium text-gray-700">Truck #</label>
            <input type="text" id="truck_number" name="truck_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="vin_number" class="block text-sm font-medium text-gray-700">VIN #</label>
            <input type="text" id="vin_number" name="vin_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="rental_rate" class="block text-sm font-medium text-gray-700">Rental Rate (USD)</label>
            <input type="number" id="rental_rate" name="rental_rate" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="agreement_date" class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" id="agreement_date" name="agreement_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-money-check-alt"></i>
                <span>Add Rental</span>
            </button>
        </div>
    </form>
</div>

<!-- Add Payment Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add Payment</h2>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" id="rentalPaymentForm">
        <div class="md:col-span-2">
            <label for="rental_id" class="block text-sm font-medium text-gray-700">Select Rental</label>
            <select id="rental_id" name="rental_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
                <option value="">Select Rental</option>
            </select>
        </div>
        <div>
            <label for="amount" class="block text-sm font-medium text-gray-700">Amount (USD)</label>
            <input type="number" id="amount" name="amount" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="payment_date" class="block text-sm font-medium text-gray-700">Payment Date</label>
            <input type="date" id="payment_date" name="payment_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="settlement_week" class="block text-sm font-medium text-gray-700">Settlement Week</label>
            <input type="date" id="settlement_week" name="settlement_week" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div class="md:col-span-2">
            <label for="payment_notes" class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea id="payment_notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div class="md:col-span-2 flex justify-end space-x-4">
            <a href="unconfirmed_rental_payments.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-eye"></i>
                <span>View Unconfirmed Payments</span>
            </a>
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-money-bill-wave"></i>
                <span>Add Payment</span>
            </button>
        </div>
    </form>
</div>

<script>
    // Fetch drivers for dropdown
    fetch('../../config/get_users.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const driverSelect = document.getElementById('driver_id');
                data.users.filter(u => u.display.includes('(driver')).forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = user.display.split(' (driver')[0];
                    driverSelect.appendChild(option);
                });
            }
        });

    // Handle Add Rental form submission
    document.getElementById('rentalContractForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        fetch('../../ajax/add_truck_rental.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = 'truck-rentals.php?success=1';
                } else {
                    const msgDiv = document.getElementById('rental-success-message');
                    msgDiv.textContent = 'Error: ' + (data.message || 'Could not add rental.');
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#fee2e2';
                    msgDiv.style.color = '#991b1b';
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                }
            })
            .catch(() => {
                const msgDiv = document.getElementById('rental-success-message');
                msgDiv.textContent = 'Network error. Please try again.';
                msgDiv.style.display = 'block';
                msgDiv.style.background = '#fee2e2';
                msgDiv.style.color = '#991b1b';
                setTimeout(() => {
                    msgDiv.style.display = 'none';
                }, 3500);
            });
    });

    // Fetch rentals for payment dropdown
    function loadRentals() {
        fetch('../../ajax/get_truck_rentals.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const rentalSelect = document.getElementById('rental_id');
                    rentalSelect.innerHTML = '<option value="">Select Rental</option>';
                    data.rentals.forEach(rental => {
                        const option = document.createElement('option');
                        option.value = rental.id;
                        const remaining = parseFloat(rental.rental_amount) - parseFloat(rental.total_paid || 0);
                        option.textContent = `${rental.driver_name} - Truck #${rental.truck_number} - VIN: ${rental.vin_number} - Remaining: $${remaining.toFixed(2)}`;
                        rentalSelect.appendChild(option);
                    });
                }
            });
    }

    // Load rentals on page load
    loadRentals();

    // Handle Payment form submission
    document.getElementById('rentalPaymentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);

        fetch('../../ajax/add_rental_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const msgDiv = document.getElementById('rental-success-message');
                if (data.status === 'success') {
                    msgDiv.textContent = 'Payment added successfully!';
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#d1fae5';
                    msgDiv.style.color = '#065f46';
                    form.reset();
                    loadRentals(); // Reload rentals to update remaining balances
                } else {
                    msgDiv.textContent = 'Error: ' + (data.message || 'Could not add payment.');
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#fee2e2';
                    msgDiv.style.color = '#991b1b';
                }
                setTimeout(() => {
                    msgDiv.style.display = 'none';
                }, 3500);
            })
            .catch(() => {
                const msgDiv = document.getElementById('rental-success-message');
                msgDiv.textContent = 'Network error. Please try again.';
                msgDiv.style.display = 'block';
                msgDiv.style.background = '#fee2e2';
                msgDiv.style.color = '#991b1b';
                setTimeout(() => {
                    msgDiv.style.display = 'none';
                }, 3500);
            });
    });
</script>

<!-- All Rentals Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">All Rentals</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck #</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">VIN #</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rental Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Paid</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php
                require_once __DIR__ . '/../../config/db_connect.php';
                $stmt = $conn->query("SELECT r.id, u.name as driver_name, r.truck_number, r.vin_number, r.agreement_date, r.rental_amount FROM truck_rentals r LEFT JOIN tbluser u ON r.driver_id = u.id ORDER BY r.agreement_date DESC, r.id DESC LIMIT 5");
                $rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($rentals) === 0): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-gray-400">No rentals found.</td>
                    </tr>
                    <?php else:
                    foreach ($rentals as $rental):
                        $payStmt = $conn->prepare("SELECT SUM(amount) as total_paid FROM truck_rental_payments WHERE rental_id = ? AND status = 'Confirmed'");
                        $payStmt->execute([$rental['id']]);
                        $total_paid = $payStmt->fetchColumn();
                        $total_paid = $total_paid ? floatval($total_paid) : 0.00;
                        $remaining = floatval($rental['rental_amount']) - $total_paid;
                    ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">TR-<?php echo str_pad($rental['id'], 3, '0', STR_PAD_LEFT); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['driver_name']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['truck_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['vin_number']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($rental['agreement_date']); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($rental['rental_amount'], 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($total_paid, 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">$<?php echo number_format($remaining, 2); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_truck_rental.php?id=<?php echo $rental['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="edit_truck_rental.php?id=<?php echo $rental['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                            </td>
                        </tr>
                <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
    <div class="flex justify-end mt-4">
        <a href="all_truck_rentals.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Rentals</span>
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>