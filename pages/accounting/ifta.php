<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

include 'includes/header.php';
include 'includes/quote_of_the_day.php';

$trucks = [];
try {
    $stmt = $conn->query("SELECT DISTINCT truck_id FROM tblfuel_logs WHERE truck_id IS NOT NULL AND truck_id != '' ORDER BY truck_id");
    $trucks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $trucks = [];
}
?>

<!-- Main Content Area -->
<h1 class="text-3xl font-bold theme-text mb-6 flex items-center gap-2">
    <i class="fas fa-gas-pump"></i>
    <span>IFTA Report</span>
</h1>

<div class="theme-card p-6 rounded-xl shadow-lg mb-8">
    <form id="ifta-form" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <!-- Truck # -->
        <div>
            <label for="truck" class="block text-sm font-medium theme-text mb-1">Truck #</label>
            <select id="truck" name="truck" class="w-full rounded-md border-gray-300 p-2">
                <option value="all">All Trucks</option>
                <?php foreach ($trucks as $truck): ?>
                    <option value="<?= htmlspecialchars($truck['truck_id']) ?>"><?= htmlspecialchars($truck['truck_id']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Start Date -->
        <div>
            <label for="start_date" class="block text-sm font-medium theme-text mb-1">Start Date</label>
            <input type="date" id="start_date" name="start_date" class="w-full rounded-md border-gray-300 p-2">
        </div>
        <!-- End Date -->
        <div>
            <label for="end_date" class="block text-sm font-medium theme-text mb-1">End Date</label>
            <input type="date" id="end_date" name="end_date" class="w-full rounded-md border-gray-300 p-2">
        </div>
        <!-- Quarter Selection -->
        <div>
            <label for="quarter" class="block text-sm font-medium theme-text mb-1">Or Select Quarter</label>
            <select id="quarter" name="quarter" class="w-full rounded-md border-gray-300 p-2">
                <option value="">-- None --</option>
                <option value="Q1">Q1 (Jan-Mar)</option>
                <option value="Q2">Q2 (Apr-Jun)</option>
                <option value="Q3">Q3 (Jul-Sep)</option>
                <option value="Q4">Q4 (Oct-Dec)</option>
            </select>
        </div>
        <div class="md:col-span-4 flex justify-end mt-4">
            <button type="button" id="generate-ifta" class="theme-primary-bg text-white px-6 py-2 rounded-lg font-semibold hover:opacity-90 transition-all duration-200 flex items-center gap-2">
                <i class="fas fa-cogs"></i> Generate IFTA Report
            </button>
        </div>
    </form>
</div>

<!-- Loading Indicator -->
<div id="loading-indicator" class="hidden theme-card p-6 rounded-xl shadow-lg mb-8">
    <div class="flex items-center justify-center">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        <span class="ml-3 theme-text">Generating IFTA Report...</span>
    </div>
</div>

<!-- Output Table Placeholder -->
<div id="ifta-report-output" class="theme-card p-6 rounded-xl shadow-lg mb-8 hidden">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold theme-text">Per-Jurisdiction Summary</h2>
        <div class="text-sm text-gray-600">
            <span id="report-filters"></span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full border rounded-lg overflow-hidden">
            <thead class="theme-primary-bg text-white">
                <tr>
                    <th class="px-4 py-2 text-left">Jurisdiction</th>
                    <th class="px-4 py-2 text-right">Miles</th>
                    <th class="px-4 py-2 text-right">Gallons</th>
                    <th class="px-4 py-2 text-right">MPG</th>
                    <th class="px-4 py-2 text-right">Tax Rate</th>
                    <th class="px-4 py-2 text-right">Tax Due</th>
                </tr>
            </thead>
            <tbody id="ifta-tbody">
                <!-- Data will be populated by JavaScript -->
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-between items-center">
        <div class="text-sm text-gray-600">
            <span id="report-summary"></span>
        </div>
        <div class="font-bold theme-text">
            Total Tax Due: <span id="total-tax-due" class="theme-primary">$0.00</span>
        </div>
    </div>
</div>

<!-- Error Message -->
<div id="error-message" class="hidden theme-card p-4 rounded-xl shadow-lg mb-8 bg-red-50 border border-red-200">
    <div class="flex items-center">
        <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
        <span id="error-text" class="text-red-700"></span>
    </div>
</div>

<!-- Info Card
<div class="theme-card p-4 rounded-xl shadow mb-8">
    <h3 class="text-lg font-semibold theme-text mb-2 flex items-center gap-2">
        <i class="fas fa-info-circle"></i>
        IFTA Report Information
    </h3>
    <ul class="list-disc pl-6 text-gray-600 space-y-1">
        <li>Auto-fetches fuel and mileage data from fuel logs by truck and date range</li>
        <li>Calculates miles per gallon (MPG) for each jurisdiction</li>
        <li>Applies jurisdiction-specific fuel tax rates</li>
        <li>Generates quarterly reports for IFTA compliance</li>
        <li>Use the "Generate IFTA Report" button to process data</li>
    </ul>
</div>
                -->
<?php include 'includes/footer.php'; ?>

<script>
    document.getElementById('generate-ifta').addEventListener('click', function() {
        const truck = document.getElementById('truck').value;
        const start_date = document.getElementById('start_date').value;
        const end_date = document.getElementById('end_date').value;
        const quarter = document.getElementById('quarter').value;

        // Validate inputs
        if (!start_date && !end_date && !quarter) {
            showError('Please select either a date range or a quarter.');
            return;
        }

        // Show loading
        showLoading();
        hideError();
        hideReport();

        const formData = new FormData();
        formData.append('truck', truck);
        formData.append('start_date', start_date);
        formData.append('end_date', end_date);
        formData.append('quarter', quarter);

        fetch('../../ajax/get_ifta_report.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                hideLoading();

                if (data.status === 'success') {
                    displayReport(data);
                } else {
                    showError(data.message || 'Failed to generate report.');
                }
            })
            .catch(error => {
                hideLoading();
                showError('Network error: ' + error.message);
            });
    });

    function displayReport(data) {
        const tbody = document.getElementById('ifta-tbody');
        tbody.innerHTML = '';
        let totalTaxDue = 0;
        let jurisdictionInputs = [];

        if (data.summary.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">No fuel data found for the selected criteria.</td></tr>';
        } else {
            data.summary.forEach((row, idx) => {
                const isTotal = row.is_total || row.jurisdiction === 'TOTAL';
                const rowClass = isTotal ? 'font-bold bg-gray-50' : '';
                if (!isTotal) {
                    tbody.innerHTML += `
                    <tr class="${rowClass}">
                        <td class="px-4 py-2">${row.jurisdiction}</td>
                        <td class="px-4 py-2 text-right">${row.miles}</td>
                        <td class="px-4 py-2 text-right">${row.gallons}</td>
                        <td class="px-4 py-2 text-right">${row.mpg}</td>
                        <td class="px-4 py-2 text-right">
                            <input type="number" step="0.0001" min="0" class="tax-rate-input w-24 border rounded px-2 py-1 text-right" data-row="${idx}" placeholder="0.00">
                        </td>
                        <td class="px-4 py-2 text-right font-semibold tax-due-cell" id="tax-due-${idx}">$0.00</td>
                    </tr>
                `;
                    jurisdictionInputs.push({
                        idx,
                        gallons: parseFloat(row.gallons.replace(/,/g, '')),
                        row
                    });
                } else {
                    tbody.innerHTML += `
                    <tr class="${rowClass}">
                        <td class="px-4 py-2 text-left">${row.jurisdiction}</td>
                        <td class="px-4 py-2 text-right">${row.miles}</td>
                        <td class="px-4 py-2 text-right">${row.gallons}</td>
                        <td class="px-4 py-2 text-right">${row.mpg}</td>
                        <td class="px-4 py-2 text-right">-</td>
                        <td class="px-4 py-2 text-right font-semibold" id="tax-due-total">$0.00</td>
                    </tr>
                `;
                }
            });
        }

        // Add event listeners for tax rate inputs
        document.querySelectorAll('.tax-rate-input').forEach(input => {
            input.addEventListener('input', function() {
                updateTaxDue(jurisdictionInputs);
            });
        });
        // Initial calculation
        updateTaxDue(jurisdictionInputs);

        // Update totals and filters
        document.getElementById('total-tax-due').textContent = `$0.00`;
        const filters = [];
        if (data.filters.truck !== 'all') filters.push(`Truck: ${data.filters.truck}`);
        if (data.filters.start_date) filters.push(`From: ${data.filters.start_date}`);
        if (data.filters.end_date) filters.push(`To: ${data.filters.end_date}`);
        if (data.filters.quarter) filters.push(`Quarter: ${data.filters.quarter}`);
        document.getElementById('report-filters').textContent = filters.join(' | ');
        document.getElementById('report-summary').textContent = `${data.summary.length} jurisdiction(s) processed`;
        showReport();
    }

    function updateTaxDue(jurisdictionInputs) {
        let totalTaxDue = 0;
        jurisdictionInputs.forEach(({
            idx,
            gallons
        }) => {
            const input = document.querySelector(`.tax-rate-input[data-row="${idx}"]`);
            let rate = parseFloat(input.value);
            if (isNaN(rate) || rate < 0) rate = 0;
            const taxDue = gallons * rate;
            document.getElementById(`tax-due-${idx}`).textContent = `$${taxDue.toFixed(2)}`;
            totalTaxDue += taxDue;
        });
        const totalCell = document.getElementById('tax-due-total');
        if (totalCell) totalCell.textContent = `$${totalTaxDue.toFixed(2)}`;
        document.getElementById('total-tax-due').textContent = `$${totalTaxDue.toFixed(2)}`;
    }

    function showLoading() {
        document.getElementById('loading-indicator').classList.remove('hidden');
    }

    function hideLoading() {
        document.getElementById('loading-indicator').classList.add('hidden');
    }

    function showReport() {
        document.getElementById('ifta-report-output').classList.remove('hidden');
    }

    function hideReport() {
        document.getElementById('ifta-report-output').classList.add('hidden');
    }

    function showError(message) {
        document.getElementById('error-text').textContent = message;
        document.getElementById('error-message').classList.remove('hidden');
    }

    function hideError() {
        document.getElementById('error-message').classList.add('hidden');
    }

    // Auto-clear quarter when dates are selected and vice versa
    document.getElementById('start_date').addEventListener('change', function() {
        if (this.value) document.getElementById('quarter').value = '';
    });

    document.getElementById('end_date').addEventListener('change', function() {
        if (this.value) document.getElementById('quarter').value = '';
    });

    document.getElementById('quarter').addEventListener('change', function() {
        if (this.value) {
            document.getElementById('start_date').value = '';
            document.getElementById('end_date').value = '';
        }
    });
</script>