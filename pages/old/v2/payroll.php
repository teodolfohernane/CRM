<?php
require_once __DIR__ . '/../../config/db_connect.php';

// Fetch drivers from tbluser
$drivers_stmt = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name ASC");
$drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Payroll Page Header -->
<div class="mb-8">
    <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
    </a>
    <h1 class="text-3xl font-bold theme-text">Payroll Management</h1>
    <p class="text-gray-600">Create a new, detailed payroll for a driver.</p>
</div>

<!-- Add New Payroll Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add New Payroll</h2>
    <form id="payroll-form" class="space-y-6">
        <!-- Main Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 border-b border-gray-200 pb-6">
            <div>
                <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
                <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
                    <option value="">Select a Driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="settlement_week" class="block text-sm font-medium text-gray-700">Settlement Week</label>
                <input type="date" id="settlement_week" name="settlement_week" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email (Optional)</label>
                <input type="email" id="email" name="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
            </div>
            <div>
                <label for="contract_gross" class="block text-sm font-medium text-gray-700">Contract Gross</label>
                <input type="number" id="contract_gross" name="contract_gross" step="any" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
            </div>
            <div class="md:col-span-2 lg:col-span-4">
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2"></textarea>
            </div>
        </div>

        <!-- Driver Data Summary Section -->
        <div id="driverDataSummaryContainer" class="pt-6" style="display: none;">
            <h3 class="text-lg font-semibold theme-text mb-2">Driver Deduction Summary</h3>
            <div id="financialSummaryDetails" class="p-4 bg-gray-50 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Data will be populated by JavaScript -->
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Left Column: Additions & Deductions -->
            <div class="space-y-6">
                <!-- Additions -->
                <div>
                    <h3 class="text-lg font-semibold theme-text mb-2">Additions</h3>
                    <div id="additions-container" class="space-y-2">
                        <!-- Dynamic additions will be added here -->
                    </div>
                    <button type="button" id="add-addition-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Addition</button>
                </div>

                <!-- Deductions -->
                <div>
                    <h3 class="text-lg font-semibold theme-text mb-2">Deductions</h3>
                    <!-- Auto Deductions -->
                    <div class="space-y-3 p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-medium text-gray-600 mb-2">Auto Deductions</h4>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-3">
                            <div>
                                <label class="block text-sm text-gray-600">Authority (<input type="number" step="any" min="0" max="100" id="authority_percent" value="10" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>
                                <input type="number" name="deduction_authority" id="deduction_authority" step="any" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="0.00">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">Dispatch (<input type="number" step="any" min="0" max="100" id="dispatch_percent" value="5" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>
                                <input type="number" name="deduction_dispatch" id="deduction_dispatch" step="any" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="0.00">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">Factoring Deduction (<input type="number" step="any" min="0" max="100" id="factoring_percent" value="2.25" class="w-16 inline-block text-center border rounded p-1 mx-1">%)</label>
                                <input type="number" name="deduction_factoring" id="deduction_factoring" step="any" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="0.00">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">Factoring Fee ($7)</label>
                                <input type="number" name="deduction_factoring_fee" id="deduction_factoring_fee" step="any" min="0" value="7.00" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">Fuel</label>
                                <input type="number" step="any" min="0" name="deduction_fuel" id="deduction_fuel" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">Advances</label>
                                <input type="number" step="any" min="0" name="deduction_advances" id="deduction_advances" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm text-gray-600">Insurance</label>
                                <div class="flex items-center space-x-2 mt-1">
                                    <select id="deduction_insurance_type" class="block w-full rounded-md border-gray-300 shadow-sm p-2">
                                        <option value="no" data-amount="0">No</option>
                                        <option value="yes" data-amount="375">Yes ($375)</option>
                                        <option value="other">Others</option>
                                    </select>
                                    <input type="number" step="any" min="0" id="deduction_insurance_other" class="block w-full rounded-md border-gray-300 shadow-sm p-2" style="display: none;" placeholder="Amount">
                                    <!-- Hidden fields for submission -->
                                    <input type="hidden" name="deductions[6][description]" value="Insurance">
                                    <input type="hidden" name="deductions[6][type]" value="auto">
                                    <input type="hidden" name="deductions[6][amount]" id="insurance_final_amount" value="0">
                                    <input type="hidden" name="deductions[6][include]" id="insurance_include_flag" value="off">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Manual Deductions -->
                    <div class="mt-4">
                        <h4 class="font-medium text-gray-600 mb-2">Manual Deductions</h4>
                        <div id="manual-deductions-container" class="space-y-2">
                            <!-- Dynamic manual deductions will be added here -->
                        </div>
                        <button type="button" id="add-manual-deduction-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Deduction</button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Summary -->
            <div class="p-6 bg-gray-50 rounded-lg h-fit sticky top-8">
                <h3 class="text-xl font-semibold theme-text mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Contract Gross:</span>
                        <span id="summary-gross" class="font-bold theme-text">$0.00</span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Additions:</span>
                        <span id="summary-additions" class="font-bold text-green-600">$0.00</span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Deductions:</span>
                        <span id="summary-deductions" class="font-bold text-red-600">$0.00</span>
                    </div>
                    <hr class="my-3 border-t-2 border-dashed">
                    <div class="flex justify-between items-center text-2xl">
                        <span class="font-bold theme-text">Total Net Pay:</span>
                        <span id="summary-net" class="font-extrabold theme-primary">$0.00</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-6 border-t border-gray-200">
            <button type="submit" class="theme-primary-bg text-white px-8 py-3 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2 text-lg font-bold">
                <i class="fas fa-calculator"></i>
                <span>Generate Payroll</span>
            </button>
        </div>
    </form>
</div>

<!-- Pending Payroll Section -->
<?php
$payroll_entries = $conn->query("SELECT p.*, u.name as driver_name 
                                FROM tblpayroll p 
                                JOIN tbluser u ON p.driver_id = u.id 
                                WHERE p.status = 'Pending' 
                                ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
?>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text mb-4">Pending Payroll</h2>
        <div>
            <a href="all_pending_payroll.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">View All Payroll</a>
            <a href="archived_payroll.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 ml-2">View Archived Payroll</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th>Driver</th>
                    <th>Contract Gross</th>
                    <th>Additions</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Created Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($payroll_entries)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-400">No pending payroll entries found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payroll_entries as $entry): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($entry['driver_name']); ?></td>
                            <td>$<?php echo number_format($entry['contract_gross'], 2); ?></td>
                            <?php
                            // Fetch live additions
                            $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
                            $additions->execute([$entry['id']]);
                            $total_additions = 0;
                            foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
                                $total_additions += $add['amount'];
                            }
                            // Fetch summary deductions
                            $loan_deductions = $conn->prepare("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = ?");
                            $loan_deductions->execute([$entry['id']]);
                            $loan_rows = $loan_deductions->fetchAll(PDO::FETCH_ASSOC);
                            $toll_deductions = $conn->prepare("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = ?");
                            $toll_deductions->execute([$entry['id']]);
                            $toll_rows = $toll_deductions->fetchAll(PDO::FETCH_ASSOC);
                            $rental_deductions = $conn->prepare("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = ?");
                            $rental_deductions->execute([$entry['id']]);
                            $rental_rows = $rental_deductions->fetchAll(PDO::FETCH_ASSOC);
                            $lease_deductions = $conn->prepare("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = ?");
                            $lease_deductions->execute([$entry['id']]);
                            $lease_rows = $lease_deductions->fetchAll(PDO::FETCH_ASSOC);
                            $total_deductions = 0;
                            foreach ($loan_rows as $loan) {
                                $total_deductions += $loan['payment_amount'];
                            }
                            foreach ($toll_rows as $toll) {
                                $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
                            }
                            foreach ($rental_rows as $rental) {
                                $total_deductions += $rental['amount'];
                            }
                            foreach ($lease_rows as $lease) {
                                $total_deductions += $lease['amount'];
                            }
                            // Build list of summary descriptions
                            $summary_descriptions = [];
                            foreach ($loan_rows as $loan) {
                                $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
                            }
                            foreach ($toll_rows as $toll) {
                                $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
                            }
                            foreach ($rental_rows as $rental) {
                                $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
                            }
                            foreach ($lease_rows as $lease) {
                                $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
                            }
                            // Only add deductions from tblpayroll_deductions that are not summary items
                            $deductions = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
                            $deductions->execute([$entry['id']]);
                            foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $ded) {
                                if (!in_array($ded['description'], $summary_descriptions)) {
                                    $total_deductions += $ded['amount'];
                                }
                            }
                            $contract_gross = $entry['contract_gross'];
                            $net_pay = $contract_gross + $total_additions - $total_deductions;
                            ?>
                            <td>$<?php echo number_format($total_additions, 2); ?></td>
                            <td>$<?php echo number_format($total_deductions, 2); ?></td>
                            <td>$<?php echo number_format($net_pay, 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($entry['created_at'])); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="view_payroll.php?id=<?php echo $entry['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="edit_payroll.php?id=<?php echo $entry['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <a href="#" class="text-green-600 hover:text-green-900" onclick="confirmPayroll(<?php echo $entry['id']; ?>); return false;">Confirm</a>
                                <a href="#" class="text-orange-600 hover:text-orange-900" onclick="archivePayroll(<?php echo $entry['id']; ?>); return false;">Archive</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Finalized Payroll Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text">Finalized Payroll</h2>
        <a href="finalized_payroll.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-eye"></i>
            <span>View All Finalized</span>
        </a>
    </div>
    <p class="text-gray-600 mb-4">View all finalized payroll entries with detailed information and export capabilities.</p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-green-50 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm font-medium text-green-600">Finalized Entries</p>
                    <p class="text-lg font-bold text-green-700">Ready to View</p>
                </div>
            </div>
        </div>
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-file-export text-blue-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm font-medium text-blue-600">Export Options</p>
                    <p class="text-lg font-bold text-blue-700">Available</p>
                </div>
            </div>
        </div>
        <div class="bg-purple-50 p-4 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-print text-purple-600 text-2xl mr-3"></i>
                <div>
                    <p class="text-sm font-medium text-purple-600">Print Reports</p>
                    <p class="text-lg font-bold text-purple-700">Ready</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View All Payroll Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">View All Payroll</h2>
    <p class="text-gray-600 mb-4">Access a comprehensive archive of all payroll records, both pending and finalized.</p>
    <button class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
        <i class="fas fa-list-alt"></i>
        <span>View All Records</span>
    </button>
</div>

<script>
    // Move these functions outside DOMContentLoaded so they are globally accessible
    function confirmPayroll(id) {
        if (confirm('Are you sure you want to confirm this payroll entry? This action cannot be undone.')) {
            fetch('../process_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=finalize&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not confirm payroll.'));
                    }
                });
        }
    }

    function archivePayroll(id) {
        if (confirm('Are you sure you want to archive this payroll entry?')) {
            fetch('../process_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `action=archive&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not archive payroll.'));
                    }
                });
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('payroll-form');

        // Dynamic Row Addition
        function addDynamicRow(containerId, type) {
            const container = document.getElementById(containerId);
            const index = container.querySelectorAll('.dynamic-row').length;
            let row;
            if (type === 'addition') {
                row = document.createElement('div');
                row.className = 'flex items-center space-x-2 dynamic-row';
                row.innerHTML = `
                    <input type="text" name="additions[${index}][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Description">
                    <input type="number" step="any" min="0" name="additions[${index}][amount]" class="dynamic-calc-field block w-1/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Amount">
                    <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
                `;
            } else if (type === 'manual_deduction') {
                row = document.createElement('div');
                row.className = 'flex items-center space-x-2 dynamic-row';
                row.innerHTML = `
                    <input type="text" name="deductions[${index}][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Description">
                    <input type="number" step="any" min="0" name="deductions[${index}][amount]" class="dynamic-calc-field block w-1/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Amount">
                    <input type="hidden" name="deductions[${index}][type]" value="manual">
            <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
        `;
            }
            container.appendChild(row);
            row.querySelector('.remove-row-btn').addEventListener('click', () => {
                row.remove();
                calculateSummary();
            });
        }

        document.getElementById('add-addition-btn').addEventListener('click', () => addDynamicRow('additions-container', 'addition'));
        document.getElementById('add-manual-deduction-btn').addEventListener('click', () => addDynamicRow('manual-deductions-container', 'manual_deduction'));

        // Insurance Field Logic
        const insuranceTypeSelect = document.getElementById('deduction_insurance_type');
        const insuranceOtherInput = document.getElementById('deduction_insurance_other');
        const insuranceFinalAmountInput = document.getElementById('insurance_final_amount');
        const insuranceIncludeFlag = document.getElementById('insurance_include_flag');

        function updateInsuranceDeduction() {
            const selectedOption = insuranceTypeSelect.options[insuranceTypeSelect.selectedIndex];
            const insuranceType = insuranceTypeSelect.value;
            const otherAmount = parseFloat(insuranceOtherInput.value) || 0;
            let finalAmount = 0;

            if (insuranceType === 'yes') {
                finalAmount = parseFloat(selectedOption.dataset.amount) || 0;
            } else if (insuranceType === 'other') {
                finalAmount = otherAmount;
            }

            insuranceFinalAmountInput.value = finalAmount.toFixed(2);
            insuranceIncludeFlag.value = finalAmount > 0 ? 'on' : 'off';

            insuranceOtherInput.style.display = insuranceType === 'other' ? 'block' : 'none';
            if (insuranceType !== 'other') {
                insuranceOtherInput.value = '';
            }

            calculateSummary();
        }

        insuranceTypeSelect.addEventListener('change', updateInsuranceDeduction);
        insuranceOtherInput.addEventListener('input', updateInsuranceDeduction);

        // Fetch Gross Pay on Driver Change
        const driverSelect = document.getElementById('driver_id');
        driverSelect.addEventListener('change', function() {
            const driverId = this.value;
            fetchDriverFinancialData(driverId); // Fetch summary data
            if (driverId) {
                fetch(`ajax/get_driver_gross.php?driver_id=${driverId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('contract_gross').value = data.total_gross.toFixed(2);
                            authorityAuto = dispatchAuto = factoringAuto = true;
                            updateAutoDeductionsFromGrossAndPercent();
                            calculateSummary();
                        }
                    })
                    .catch(error => console.error('Error fetching driver gross pay:', error));
            } else {
                // Clear the gross pay if no driver is selected
                document.getElementById('contract_gross').value = '';
                authorityAuto = dispatchAuto = factoringAuto = true;
                updateAutoDeductionsFromGrossAndPercent();
                calculateSummary();
            }
        });

        function fetchDriverFinancialData(driverId) {
            const container = document.getElementById('financialSummaryDetails');
            const summaryContainer = document.getElementById('driverDataSummaryContainer');

            if (!driverId) {
                summaryContainer.style.display = 'none';
                container.innerHTML = '';
                return;
            }

            summaryContainer.style.display = 'block';
            container.innerHTML = '<p class="text-gray-500">Loading driver financial data...</p>';

            fetch(`ajax/get_driver_financial_summary.php?driver_id=${driverId}`)
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => {
                            throw new Error(`Server responded with status ${response.status}: ${text}`);
                        });
                    }
                    return response.text();
                })
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        if (!data.success) {
                            const errorMsg = data.message || 'An unknown error occurred.';
                            console.error('Application Error:', errorMsg);
                            container.innerHTML = `<p class="text-red-500">Error: ${errorMsg}</p>`;
                            return;
                        }
                        const financialData = data.data;
                        let content = '';
                        let hasData = false;

                        // Helper to render a list of checkboxes for a category
                        function renderCheckboxList(items, namePrefix, labelFn) {
                            if (!items || items.length === 0) return '<div class="text-gray-500">None</div>';
                            hasData = true;
                            return items.map((item, idx) => {
                                const label = labelFn(item);
                                // Use toll_id for tolls, payment_id for others
                                let idField = 'payment_id';
                                if (namePrefix === 'toll_payments') idField = 'toll_id';
                                if (namePrefix === 'lease_payments') idField = 'payment_id'; // explicit for lease
                                return `<div class="form-check flex items-center mb-1">
                                    <input class="form-check-input deduction-checkbox h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" type="checkbox" name="${namePrefix}[${idx}][include]" id="${namePrefix}_${item.id}" value="on">
                                    <input type="hidden" name="${namePrefix}[${idx}][${idField}]" value="${item.id}">
                                    <input type="hidden" name="${namePrefix}[${idx}][amount]" value="${item.amount || item.payment_amount || item.total_amount}">
                                    <label class="form-check-label ml-2 block text-sm text-gray-900" for="${namePrefix}_${item.id}">${label}</label>
                                </div>`;
                            }).join('');
                        }

                        // Unconfirmed Loan Payments
                        content += `<div class="mb-4"><h4 class="font-semibold mb-2">Unconfirmed Loan Payments</h4>` +
                            renderCheckboxList(
                                financialData.unconfirmed_loan_payments,
                                'loan_payments',
                                item => `Loan #${item.loan_number} | Date: ${item.payment_date} | Amount: $${parseFloat(item.payment_amount).toFixed(2)}`
                            ) + '</div>';

                        // Unpaid Tolls and Violations
                        content += `<div class="mb-4"><h4 class="font-semibold mb-2">Unpaid Tolls and Violations</h4>` +
                            renderCheckboxList(
                                financialData.unpaid_tolls,
                                'toll_payments',
                                item => `Invoice #${item.invoice_number} | Plate: ${item.plate_number} | Due: ${item.due_date} | Amount: $${parseFloat(item.total_amount).toFixed(2)}${item.late_penalty && parseFloat(item.late_penalty) > 0 ? ' + Late: $' + parseFloat(item.late_penalty).toFixed(2) : ''}`
                            ) + '</div>';

                        // Unconfirmed Rental Payments
                        content += `<div class="mb-4"><h4 class="font-semibold mb-2">Unconfirmed Rental Payments</h4>` +
                            renderCheckboxList(
                                financialData.unconfirmed_rental_payments,
                                'rental_payments',
                                item => `Truck #${item.truck_number} | VIN: ${item.vin_number} | Date: ${item.payment_date} | Amount: $${parseFloat(item.amount).toFixed(2)}`
                            ) + '</div>';

                        // Unconfirmed Lease Payments
                        content += `<div class="mb-4"><h4 class="font-semibold mb-2">Unconfirmed Lease Payments</h4>` +
                            renderCheckboxList(
                                financialData.unconfirmed_lease_payments,
                                'lease_payments',
                                item => `Contract #${item.contract_number} | Date: ${item.payment_date} | Amount: $${parseFloat(item.amount).toFixed(2)}`
                            ) + '</div>';

                        if (hasData) {
                            container.innerHTML = content;
                            container.querySelectorAll('.deduction-checkbox').forEach(checkbox => {
                                checkbox.addEventListener('change', calculateSummary);
                            });
                        } else {
                            container.innerHTML = '<p class="text-gray-500">No outstanding payments, tolls, or other debits found for this driver.</p>';
                        }
                        calculateSummary();
                    } catch (e) {
                        console.error("JSON Parsing Error:", e);
                        console.error("Raw response text:", text);
                        container.innerHTML = `<p class="text-red-500 font-semibold">Error processing server response:</p>
                                       <p class="text-xs text-red-600 mt-1"><strong>Details:</strong> ${e.message}</p>
                                       <p class="text-xs text-gray-500 mt-2"><strong>Raw Server Response:</strong></p>
                                       <pre class="bg-gray-100 p-2 rounded text-xs" style="white-space: pre-wrap;">${text}</pre>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching financial data:', error);
                    container.innerHTML = `<p class="text-red-500 font-semibold">A network or server error occurred:</p>
                                           <p class="text-xs text-red-600 mt-1">${error.message}</p>`;
                });
        }

        // Summary Calculation
        function calculateSummary() {
            const contactGross = parseFloat(document.getElementById('contract_gross').value) || 0;

            // Total Additions
            let totalAdditions = 0;
            document.querySelectorAll('#additions-container input[name*="[amount]"]').forEach(input => {
                totalAdditions += parseFloat(input.value) || 0;
            });

            // Total Deductions
            let totalDeductions = 0;
            const autoDeductionFields = [
                'deduction_authority', 'deduction_dispatch', 'deduction_factoring',
                'deduction_factoring_fee', 'deduction_fuel', 'deduction_advances'
            ];
            autoDeductionFields.forEach(id => {
                totalDeductions += parseFloat(document.getElementById(id).value) || 0;
            });

            // Insurance deduction
            if (insuranceTypeSelect.value === 'other') {
                totalDeductions += parseFloat(insuranceOtherInput.value) || 0;
            } else if (insuranceTypeSelect.value === 'yes') {
                totalDeductions += 375;
            }

            // Manual deductions
            document.querySelectorAll('#manual-deductions-container input[name*="[amount]"]').forEach(input => {
                totalDeductions += parseFloat(input.value) || 0;
            });

            // Include all checked Driver Data Summary checkboxes
            document.querySelectorAll('#financialSummaryDetails .deduction-checkbox:checked').forEach(function(checkbox) {
                // Find the corresponding hidden amount input in the same parent
                const amountInput = checkbox.parentElement.querySelector('input[type="hidden"][name$="[amount]"]');
                if (amountInput) {
                    totalDeductions += parseFloat(amountInput.value) || 0;
                }
            });

            // Net Pay
            const netPay = contactGross + totalAdditions - totalDeductions;

            // Update Summary Display
            document.getElementById('summary-gross').textContent = '$' + contactGross.toFixed(2);
            document.getElementById('summary-additions').textContent = '$' + totalAdditions.toFixed(2);
            document.getElementById('summary-deductions').textContent = '$' + totalDeductions.toFixed(2);
            document.getElementById('summary-net').textContent = '$' + netPay.toFixed(2);
        }

        // Attach event listeners to all fields that affect the summary
        form.addEventListener('keyup', e => {
            if (e.target.matches('input[type="number"], #additions-container input[name*="[amount]"], #manual-deductions-container input[name*="[amount]"]')) {
                calculateSummary();
            }
        });
        form.addEventListener('change', e => {
            if (e.target.matches('select')) {
                calculateSummary();
            }
        });

        // Initial calculation in case of pre-filled form
        calculateSummary();

        // Payroll form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            // Convert auto deductions to proper format before submission
            const autoDeductions = [{
                    name: 'deduction_authority',
                    description: 'Authority (10%)',
                    type: 'auto'
                },
                {
                    name: 'deduction_dispatch',
                    description: 'Dispatch (5%)',
                    type: 'auto'
                },
                {
                    name: 'deduction_factoring',
                    description: 'Factoring Deduction (2.25%)',
                    type: 'auto'
                },
                {
                    name: 'deduction_factoring_fee',
                    description: 'Factoring Fee ($7)',
                    type: 'auto'
                },
                {
                    name: 'deduction_fuel',
                    description: 'Fuel',
                    type: 'auto'
                },
                {
                    name: 'deduction_advances',
                    description: 'Advances',
                    type: 'auto'
                }
            ];

            // Handle insurance deduction separately
            const insuranceType = document.getElementById('deduction_insurance_type').value;
            const insuranceAmountField = document.querySelector('#deduction_insurance_type option:checked');
            const insuranceOther = parseFloat(document.getElementById('deduction_insurance_other').value) || 0;
            let insuranceAmount = 0;

            if (insuranceType === 'yes') {
                insuranceAmount = parseFloat(insuranceAmountField.dataset.amount) || 0;
            } else if (insuranceType === 'other') {
                insuranceAmount = insuranceOther;
            }

            if (insuranceAmount > 0) {
                const newIndex = autoDeductions.length;
                autoDeductions.push({
                    name: 'deduction_insurance',
                    description: 'Insurance',
                    type: 'auto',
                    amount: insuranceAmount
                });
            }

            // Create FormData and add auto deductions
            const formData = new FormData(form);
            formData.append('action', 'add');

            // Add auto deductions to formData
            autoDeductions.forEach((deduction, index) => {
                const field = document.getElementById(deduction.name);
                if (field && field.value && parseFloat(field.value) > 0) {
                    const amount = deduction.amount || parseFloat(field.value);
                    formData.append(`deductions[${index}][description]`, deduction.description);
                    formData.append(`deductions[${index}][amount]`, amount);
                    formData.append(`deductions[${index}][type]`, deduction.type);
                    formData.append(`deductions[${index}][include]`, 'on');
                }
            });

            // Add existing manual deductions with proper indexing
            const existingManualDeductions = document.querySelectorAll('#manual-deductions-container .dynamic-row');
            let deductionIndex = formData.getAll('deductions[0][description]').length + autoDeductions.length;
            existingManualDeductions.forEach((row, index) => {
                const description = row.querySelector('input[name*="[description]"]').value;
                const amount = row.querySelector('input[name*="[amount]"]').value;
                if (description && amount && parseFloat(amount) > 0) {
                    formData.append(`deductions[${deductionIndex}][description]`, description);
                    formData.append(`deductions[${deductionIndex}][amount]`, amount);
                    formData.append(`deductions[${deductionIndex}][type]`, 'manual');
                }
                deductionIndex++;
            });

            fetch('../process_payroll.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    let msgDiv = document.getElementById('payroll-error-msg');
                    if (msgDiv) msgDiv.remove();
                    if (data.success) {
                        // Show a success message
                        let successDiv = document.getElementById('payroll-success-msg');
                        if (!successDiv) {
                            successDiv = document.createElement('div');
                            successDiv.id = 'payroll-success-msg';
                            successDiv.className = 'bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                            form.parentElement.insertBefore(successDiv, form);
                        }
                        successDiv.textContent = 'Payroll saved successfully!';
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        // Show error message
                        msgDiv = document.createElement('div');
                        msgDiv.id = 'payroll-error-msg';
                        msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                        msgDiv.textContent = 'Error: ' + (data.message || 'Could not save payroll.');
                        form.parentElement.insertBefore(msgDiv, form);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    let msgDiv = document.getElementById('payroll-error-msg');
                    if (msgDiv) msgDiv.remove();
                    msgDiv = document.createElement('div');
                    msgDiv.id = 'payroll-error-msg';
                    msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                    msgDiv.textContent = 'Error: Could not save payroll. Please try again.';
                    form.parentElement.insertBefore(msgDiv, form);
                });
        });

        // --- Editable Percentages and Amounts for Auto Deductions ---
        let authorityAuto = true,
            dispatchAuto = true,
            factoringAuto = true;

        function updateAutoDeductionsFromGrossAndPercent() {
            const gross = parseFloat(document.getElementById('contract_gross').value) || 0;
            const authorityPercent = parseFloat(document.getElementById('authority_percent').value) || 0;
            const dispatchPercent = parseFloat(document.getElementById('dispatch_percent').value) || 0;
            const factoringPercent = parseFloat(document.getElementById('factoring_percent').value) || 0;
            if (authorityAuto) document.getElementById('deduction_authority').value = (gross * authorityPercent / 100).toFixed(2);
            if (dispatchAuto) document.getElementById('deduction_dispatch').value = (gross * dispatchPercent / 100).toFixed(2);
            if (factoringAuto) document.getElementById('deduction_factoring').value = (gross * factoringPercent / 100).toFixed(2);
        }
        // When gross or percent changes, recalc and re-enable auto
        document.getElementById('contract_gross').addEventListener('input', function() {
            authorityAuto = dispatchAuto = factoringAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('authority_percent').addEventListener('input', function() {
            authorityAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('dispatch_percent').addEventListener('input', function() {
            dispatchAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        document.getElementById('factoring_percent').addEventListener('input', function() {
            factoringAuto = true;
            updateAutoDeductionsFromGrossAndPercent();
            calculateSummary();
        });
        // If user edits amount, stop auto for that field until percent/gross changes
        document.getElementById('deduction_authority').addEventListener('input', function() {
            authorityAuto = false;
            calculateSummary();
        });
        document.getElementById('deduction_dispatch').addEventListener('input', function() {
            dispatchAuto = false;
            calculateSummary();
        });
        document.getElementById('deduction_factoring').addEventListener('input', function() {
            factoringAuto = false;
            calculateSummary();
        });
        // Initial set
        updateAutoDeductionsFromGrossAndPercent();
    });
</script>

<?php include 'includes/footer.php'; ?>