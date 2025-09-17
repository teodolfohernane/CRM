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

<!-- Insurance Profile Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Insurance Profile</h1>
            <p class="text-gray-600">Manage your insurance policies and track payments efficiently.</p>
        </div>
        <div class="flex items-center space-x-4">
            <button onclick="openNewPolicyModal()" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-plus"></i>
                <span>Add New Policy</span>
            </button>
            <button onclick="openPaymentBreakdownModal()" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-file-invoice-dollar"></i>
                <span>View Payment Breakdown</span>
            </button>
        </div>
    </div>
</div>

<?php
require_once '../../config/db_connect.php';
// Active Policies
$active_policies = $conn->query("SELECT COUNT(*) FROM insurance_policies WHERE end_date > CURDATE()")->fetchColumn();
// Total Coverage
$total_coverage = $conn->query("SELECT SUM(coverage_amount) FROM insurance_policies")->fetchColumn();
// Total Driver Insurance Remaining
$driver_insurance_stmt = $conn->query("SELECT id, driver_id, provider, amount FROM driver_insurance");
$total_driver_remaining = 0;
while ($di_row = $driver_insurance_stmt->fetch(PDO::FETCH_ASSOC)) {
    $stmt = $conn->prepare("
        SELECT SUM(d.amount) FROM tblpayroll_deductions d
        JOIN tblpayroll p ON d.payroll_id = p.id
        WHERE p.driver_id = ? AND d.description = 'Insurance' AND p.status = 'Finalized'
    ");
    $stmt->execute([$di_row['driver_id']]);
    $total_deducted = $stmt->fetchColumn() ?: 0;
    $remaining = $di_row['amount'] - $total_deducted;
    $total_driver_remaining += $remaining;
}
?>

<!-- Quick Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Active Policies Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Active Policies</h3>
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-shield-alt text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2"><?= $active_policies ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span><?= $active_policies > 0 ? 'Active policies as of today' : 'No active policies' ?></span>
        </div>
    </div>

    <!-- Total Coverage Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Coverage</h3>
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-dollar-sign text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?= number_format($total_coverage, 2) ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>Total coverage of all policies</span>
        </div>
    </div>

    <!-- Total Driver Insurance Remaining Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Driver Insurance Remaining</h3>
            <div class="p-3 bg-yellow-100 rounded-full">
                <i class="fas fa-wallet text-yellow-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?= number_format($total_driver_remaining, 2) ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>Sum of all drivers' remaining insurance</span>
        </div>
    </div>
</div>

<!-- Insurance Records Table -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Insurance Records</h2>
        <div class="flex space-x-4">
            <?php
            $current_status = isset($_GET['status']) ? $_GET['status'] : 'all';
            ?>
            <select id="policyStatusFilter" onchange="filterPolicies()" class="rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <option value="all" <?= $current_status === 'all' ? 'selected' : '' ?>>All Policies</option>
                <option value="active" <?= $current_status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= $current_status === 'expired' ? 'selected' : '' ?>>Expired</option>
            </select>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Policy Number</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Insurance Type</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Provider</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Coverage Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining Coverage</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Start Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">End Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php
                $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

                // Base query
                $query = "SELECT * FROM insurance_policies";

                // Append WHERE clause based on filter
                if ($status_filter === 'active') {
                    $query .= " WHERE end_date >= CURDATE()";
                } elseif ($status_filter === 'expired') {
                    $query .= " WHERE end_date < CURDATE()";
                }

                $query .= " ORDER BY start_date DESC";
                $stmt = $conn->prepare($query);
                $stmt->execute();

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    // Calculate remaining coverage for this provider
                    $provider = $row['provider'];
                    $stmt_coverage = $conn->prepare("SELECT SUM(coverage_amount) FROM insurance_policies WHERE provider = ?");
                    $stmt_coverage->execute([$provider]);
                    $total_coverage = $stmt_coverage->fetchColumn();
                    $stmt_assigned = $conn->prepare("SELECT SUM(amount) FROM driver_insurance WHERE provider = ?");
                    $stmt_assigned->execute([$provider]);
                    $total_assigned = $stmt_assigned->fetchColumn();
                    $remaining_coverage = $total_coverage - $total_assigned;
                    $status = (strtotime($row['end_date']) >= strtotime(date('Y-m-d'))) ? 'Active' : 'Expired';
                    $statusClass = $status === 'Active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                    echo '<tr>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['policy_number']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['insured_party']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['provider']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($row['coverage_amount'], 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($remaining_coverage, 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['start_date']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['end_date']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-xs rounded-full ' . $statusClass . '">' . $status . '</span></td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">';
                    echo '<div class="flex items-center space-x-2">';
                    echo '<button onclick="editPolicy(' . $row['id'] . ')" class="text-yellow-600 hover:text-yellow-900"><i class="fas fa-edit"></i></button>';
                    echo '<button onclick="deletePolicy(' . $row['id'] . ')" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>';
                    echo '</div>';
                    echo '</td>';
                    echo '</tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Driver Insurance Form -->
<div class="theme-card rounded-xl shadow-lg p-6 mt-8">
    <div id="driverInsuranceMessage"></div>
    <h2 class="text-xl font-semibold theme-text mb-6">Add Driver Insurance</h2>
    <form id="addDriverInsuranceForm">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
                <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    <option value="">Select Driver</option>
                    <?php
                    $drivers_stmt = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name");
                    $drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($drivers as $driver): ?>
                        <option value="<?= $driver['id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="provider" class="block text-sm font-medium text-gray-700">Insurance Provider</label>
                <select id="provider" name="provider" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    <option value="">Select Provider</option>
                    <?php
                    $providers_stmt = $conn->query("SELECT DISTINCT provider FROM insurance_policies ORDER BY provider");
                    $providers = $providers_stmt->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($providers as $provider_name): ?>
                        <option value="<?= htmlspecialchars($provider_name) ?>"><?= htmlspecialchars($provider_name) ?></option>
                    <?php endforeach; ?>
                </select>
                <span id="remainingCoverage" class="text-sm text-gray-600 mt-1"></span>
            </div>
            <div>
                <label for="amount" class="block text-sm font-medium text-gray-700">Amount</label>
                <input type="number" step="0.01" id="amount" name="amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
            </div>
        </div>
        <div class="flex justify-end mt-6">
            <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Insurance</button>
        </div>
    </form>
</div>

<!-- View Driver Insurance Table -->
<div class="theme-card rounded-xl shadow-lg p-6 mt-8">
    <h2 class="text-xl font-semibold theme-text mb-6">Driver Insurance Records</h2>
    <!-- Filter Form -->
    <form method="get" class="mb-6 flex flex-wrap gap-4 items-end">
        <div>
            <label for="filter_driver" class="block text-sm font-medium text-gray-700">Driver Name</label>
            <select id="filter_driver" name="filter_driver" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Drivers</option>
                <?php
                $all_drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($all_drivers as $driver): ?>
                    <option value="<?= $driver['id'] ?>" <?= isset($_GET['filter_driver']) && $_GET['filter_driver'] == $driver['id'] ? 'selected' : '' ?>><?= htmlspecialchars($driver['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="filter_date" class="block text-sm font-medium text-gray-700">Date (on or after)</label>
            <input type="date" id="filter_date" name="filter_date" value="<?= isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : '' ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Apply Filter</button>
            <a href="insurance.php" class="ml-2 text-sm text-gray-600 hover:underline">Reset</a>
        </div>
    </form>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver Name</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Provider</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remaining</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Added</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php
                $filter_driver = isset($_GET['filter_driver']) && $_GET['filter_driver'] !== '' ? $_GET['filter_driver'] : null;
                $filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] !== '' ? $_GET['filter_date'] : null;

                $query = "
                    SELECT di.*, u.name as driver_name 
                    FROM driver_insurance di
                    JOIN tbluser u ON di.driver_id = u.id
                ";
                $conditions = [];
                $params = [];
                if ($filter_driver) {
                    $conditions[] = "di.driver_id = ?";
                    $params[] = $filter_driver;
                }
                if ($filter_date) {
                    $conditions[] = "DATE(di.created_at) >= ?";
                    $params[] = $filter_date;
                }
                if ($conditions) {
                    $query .= " WHERE " . implode(' AND ', $conditions);
                }
                $query .= " ORDER BY di.created_at DESC";
                $driver_insurance_stmt = $conn->prepare($query);
                $driver_insurance_stmt->execute($params);
                while ($di_row = $driver_insurance_stmt->fetch(PDO::FETCH_ASSOC)) {
                    // Calculate total insurance deductions for this driver and provider from finalized payrolls
                    $stmt = $conn->prepare("
                        SELECT SUM(d.amount) FROM tblpayroll_deductions d
                        JOIN tblpayroll p ON d.payroll_id = p.id
                        WHERE p.driver_id = ? AND d.description = 'Insurance' AND p.status = 'Finalized'
                    ");
                    $stmt->execute([$di_row['driver_id']]);
                    $total_deducted = $stmt->fetchColumn() ?: 0;
                    $remaining = $di_row['amount'] - $total_deducted;
                    echo '<tr>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($di_row['driver_name']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($di_row['provider']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($di_row['amount'], 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($remaining, 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . date('Y-m-d', strtotime($di_row['created_at'])) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">';
                    echo '<div class="flex items-center space-x-2">';
                    echo '<button onclick="editDriverInsurance(' . $di_row['id'] . ')" class="text-yellow-600 hover:text-yellow-900"><i class="fas fa-edit"></i></button>';
                    echo '<button onclick="deleteDriverInsurance(' . $di_row['id'] . ')" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>';
                    echo '</div>';
                    echo '</td>';
                    echo '</tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Policy Modal -->
<div id="newPolicyModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-[600px] shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Add New Insurance Policy</h3>
            <form id="newPolicyForm">
                <div class="grid grid-cols-2 gap-4">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Policy Number</label>
                        <input type="text" id="policyNumberInput" name="policy_number" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Insurance Type</label>
                        <select id="insuranceTypeSelect" name="insurance_type" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required onchange="toggleOtherInsuranceType()">
                            <option value="">Select Type</option>
                            <option value="vehicle">Vehicle Insurance</option>
                            <option value="property">Property Insurance</option>
                            <option value="liability">Liability Insurance</option>
                            <option value="health">Health Insurance</option>
                            <option value="other">Other</option>
                        </select>
                        <input type="text" id="otherInsuranceTypeInput" name="other_insurance_type" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500 mt-2" placeholder="Enter insurance type" style="display:none;" />
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Insurance Provider</label>
                        <input type="text" id="providerInput" name="provider" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Coverage Amount</label>
                        <input type="number" id="coverageAmountInput" name="coverage_amount" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Start Date</label>
                        <input type="date" id="startDateInput" name="start_date" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">End Date</label>
                        <input type="date" id="endDateInput" name="end_date" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Policy Details</label>
                    <textarea id="policyDetailsInput" name="notes" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" rows="3" required></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeNewPolicyModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Policy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payment Breakdown Modal -->
<div id="paymentBreakdownModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-[800px] shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Payment Breakdown</h3>
            <div class="mb-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h4 class="font-medium theme-text">Policy: POL-2024-001</h4>
                        <p class="text-sm text-gray-600">Vehicle Insurance - ABC Insurance Co.</p>
                    </div>
                    <button onclick="addPayment()" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 flex items-center space-x-2">
                        <i class="fas fa-plus"></i>
                        <span>Add Payment</span>
                    </button>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="grid grid-cols-4 gap-4 text-sm">
                        <div>
                            <p class="text-gray-600">Total Premium</p>
                            <p class="font-medium theme-text">$12,000</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Paid Amount</p>
                            <p class="font-medium theme-text">$8,000</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Pending Amount</p>
                            <p class="font-medium theme-text">$4,000</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Next Due Date</p>
                            <p class="font-medium theme-text">2024-04-01</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Date</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Method</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <!-- Sample Payment Row -->
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">2024-03-01</td>
                            <td class="px-6 py-4 whitespace-nowrap">$2,000</td>
                            <td class="px-6 py-4 whitespace-nowrap">Credit Card</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Paid</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center space-x-2">
                                    <button class="text-blue-600 hover:text-blue-900"><i class="fas fa-download"></i></button>
                                    <button class="text-yellow-600 hover:text-yellow-900"><i class="fas fa-edit"></i></button>
                                    <button class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end mt-6">
                <button onclick="closePaymentBreakdownModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- JavaScript for interactive features -->
<script>
    // Modal handling functions
    function openNewPolicyModal() {
        document.getElementById('newPolicyModal').classList.remove('hidden');
    }

    function closeNewPolicyModal() {
        document.getElementById('newPolicyModal').classList.add('hidden');
    }

    function openPaymentBreakdownModal() {
        document.getElementById('paymentBreakdownModal').classList.remove('hidden');
    }

    function closePaymentBreakdownModal() {
        document.getElementById('paymentBreakdownModal').classList.add('hidden');
    }

    // Form submission handlers
    document.getElementById('newPolicyForm').addEventListener('submit', function(e) {
        e.preventDefault();
        var policy_number = document.getElementById('policyNumberInput').value;
        var insurance_type = document.getElementById('insuranceTypeSelect').value;
        var other_type = document.getElementById('otherInsuranceTypeInput').value;
        var provider = document.getElementById('providerInput').value;
        var coverage_amount = document.getElementById('coverageAmountInput').value;
        var start_date = document.getElementById('startDateInput').value;
        var end_date = document.getElementById('endDateInput').value;
        var notes = document.getElementById('policyDetailsInput').value;
        // If 'Other' is selected, use the custom value
        if (insurance_type === 'other') {
            insurance_type = other_type;
        }
        var formData = new FormData();
        formData.append('policy_number', policy_number);
        formData.append('insurance_type', insurance_type);
        formData.append('provider', provider);
        formData.append('coverage_amount', coverage_amount);
        formData.append('start_date', start_date);
        formData.append('end_date', end_date);
        formData.append('notes', notes);
        fetch('../../ajax/add_insurance_policy.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeNewPolicyModal();
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.error || 'Could not save policy.'));
                }
            })
            .catch(() => {
                alert('An error occurred while saving the policy.');
            });
    });

    // Policy management functions
    function editPolicy(id) {
        window.location.href = 'edit_insurance.php?id=' + id;
    }

    function viewPayments(id) {
        // Add your view payments logic here
        console.log('Viewing payments for policy:', id);
        openPaymentBreakdownModal();
    }

    function deletePolicy(id) {
        if (confirm('Are you sure you want to delete this policy? This action cannot be undone.')) {
            fetch('../../ajax/delete_insurance_policy.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error deleting policy: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while deleting the policy.');
                });
        }
    }

    function addPayment() {
        // Add your add payment logic here
        console.log('Adding new payment');
    }

    // Initialize any additional interactive components
    document.addEventListener('DOMContentLoaded', function() {
        // Add your initialization code here
    });

    function toggleOtherInsuranceType() {
        var select = document.getElementById('insuranceTypeSelect');
        var otherInput = document.getElementById('otherInsuranceTypeInput');
        if (select.value === 'other') {
            otherInput.style.display = '';
            otherInput.required = true;
        } else {
            otherInput.style.display = 'none';
            otherInput.required = false;
            otherInput.value = '';
        }
    }

    document.getElementById('addDriverInsuranceForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('../../ajax/add_driver_insurance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageEl = document.getElementById('driverInsuranceMessage');
                if (data.success) {
                    messageEl.innerHTML = '<div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">Driver insurance saved successfully!</div>';
                    document.getElementById('addDriverInsuranceForm').reset();
                    document.getElementById('remainingCoverage').textContent = '';
                } else {
                    messageEl.innerHTML = '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">Error: ' + (data.error || 'Could not save record.') + '</div>';
                }
            })
            .catch(() => {
                const messageEl = document.getElementById('driverInsuranceMessage');
                messageEl.innerHTML = '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">An error occurred while saving.</div>';
            });
    });

    document.getElementById('provider').addEventListener('change', function() {
        const provider = this.value;
        const remainingCoverageEl = document.getElementById('remainingCoverage');
        remainingCoverageEl.textContent = 'Loading...';

        if (!provider) {
            remainingCoverageEl.textContent = '';
            return;
        }

        fetch(`../../ajax/get_provider_coverage.php?provider=${provider}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const amount = new Intl.NumberFormat('en-US', {
                        style: 'currency',
                        currency: 'USD'
                    }).format(data.remaining_coverage);
                    remainingCoverageEl.textContent = `Remaining Coverage: ${amount}`;
                } else {
                    remainingCoverageEl.textContent = 'Could not fetch coverage.';
                }
            })
            .catch(() => {
                remainingCoverageEl.textContent = 'Error fetching coverage.';
            });
    });

    function editDriverInsurance(id) {
        alert('Edit for driver insurance is not yet implemented.');
        console.log('Editing driver insurance:', id);
    }

    function deleteDriverInsurance(id) {
        if (confirm('Are you sure you want to delete this record?')) {
            alert('Delete for driver insurance is not yet implemented.');
            console.log('Deleting driver insurance:', id);
        }
    }

    function filterPolicies() {
        const filterValue = document.getElementById('policyStatusFilter').value;
        window.location.href = 'insurance.php?status=' + filterValue;
    }
</script>