<?php

require_once __DIR__ . '/../../config/session_config.php';
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../helper/user_module_access.php';
require_once __DIR__ . '/../../helper/theme.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}


if (!has_access('accounting-admin')) {
    header("Location: ../../forbidden.view.php");
    exit();
}

$trucks = [];
try {
    $stmt = $conn->query("SELECT DISTINCT truck_id FROM tblfuel_logs WHERE truck_id IS NOT NULL AND truck_id != '' ORDER BY truck_id");
    $trucks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $trucks = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>IFTA Report Generator</title>
    <?php include '../../includes/header_includes.php'; ?>
    <style>
        .theme-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
        }

        .theme-text {
            color: #2d3748;
        }

        .theme-primary-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .theme-primary {
            color: #667eea;
        }

        .form-control,
        .form-select {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.75rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(102, 126, 234, 0.4);
        }

        .ifta-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .quarter-selector {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .quarter-option {
            border: 2px solid #e3e6f0;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .quarter-option:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }

        .quarter-option.selected {
            border-color: #667eea;
            background-color: #667eea;
            color: white;
        }

        .report-output {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table th {
            background: #4285f4;
            color: white;
            font-weight: 600;
            border: none;
        }

        .table td {
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .tax-rate-input {
            width: 100px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            text-align: right;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .alert-danger {
            background-color: #fed7d7;
            color: #c53030;
            border-left: 4px solid #e53e3e;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, .3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end mb-3">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="../../users.view.php">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">IFTA Report</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title d-flex align-items-center"><i class="fas fa-gas-pump me-3"></i>IFTA Report</h2>
                </div>
            </div>

            <!-- Form Card -->
            <div class="theme-card p-4 mb-4">
                <form id="ifta-form">
                    <div class="row g-3">
                        <!-- Truck # -->
                        <div class="col-md-3">
                            <label for="truck" class="form-label fw-bold theme-text">Truck #</label>
                            <select id="truck" name="truck" class="form-select">
                                <option value="all">All Trucks</option>
                                <?php foreach ($trucks as $truck): ?>
                                    <option value="<?= htmlspecialchars($truck['truck_id']) ?>">
                                        <?= htmlspecialchars($truck['truck_id']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Start Date -->
                        <div class="col-md-3">
                            <label for="start_date" class="form-label fw-bold theme-text">Start Date</label>
                            <input type="date" id="start_date" name="start_date" class="form-control">
                        </div>
                        <!-- End Date -->
                        <div class="col-md-3">
                            <label for="end_date" class="form-label fw-bold theme-text">End Date</label>
                            <input type="date" id="end_date" name="end_date" class="form-control">
                        </div>
                        <!-- Quarter Selection -->
                        <div class="col-md-3">
                            <label for="quarter" class="form-label fw-bold theme-text">Or Select Quarter</label>
                            <select id="quarter" name="quarter" class="form-select">
                                <option value="">-- None --</option>
                                <option value="Q1">Q1 (Jan-Mar)</option>
                                <option value="Q2">Q2 (Apr-Jun)</option>
                                <option value="Q3">Q3 (Jul-Sep)</option>
                                <option value="Q4">Q4 (Oct-Dec)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-4">
                        <div class="col-12 text-end">
                            <button type="button" id="generate-ifta" class="btn btn-primary">
                                <i class="fas fa-cogs me-2"></i>Generate IFTA Report
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Loading Indicator -->
            <div id="loading-indicator" class="theme-card p-4 mb-4" style="display: none;">
                <div class="d-flex align-items-center justify-content-center">
                    <div class="loading-spinner me-3"></div>
                    <span class="theme-text">Generating IFTA Report...</span>
                </div>
            </div>

            <!-- Output Table -->
            <div id="ifta-report-output" class="report-output mb-4" style="display: none;">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="theme-text mb-0">Per-Jurisdiction Summary</h2>
                        <div class="text-muted small">
                            <span id="report-filters"></span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Jurisdiction</th>
                                    <th class="text-end">Miles</th>
                                    <th class="text-end">Gallons</th>
                                    <th class="text-end">MPG</th>
                                    <th class="text-end">Tax Rate</th>
                                    <th class="text-end">Tax Due</th>
                                </tr>
                            </thead>
                            <tbody id="ifta-tbody">
                                <!-- Data will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            <span id="report-summary"></span>
                        </div>
                        <div class="fw-bold theme-text">
                            Total Tax Due: <span id="total-tax-due" class="theme-primary fs-5">$0.00</span>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <button id="download-pdf" class="btn btn-primary">
                            <i class="fas fa-download me-1"></i>Download PDF
                        </button>
                    </div>
                </div>
            </div>

            <!-- Error Message -->
            <div id="error-message" class="alert alert-danger" style="display: none;">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <span id="error-text"></span>
                </div>
            </div>
        </div>
    </main>

    <?php include_once 'components/toast/toast.php'; ?>

    <script>
        let currentReportData = null;

        document.getElementById('generate-ifta').addEventListener('click', function () {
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
            formData.append('action', 'generate');
            formData.append('truck', truck);
            formData.append('start_date', start_date);
            formData.append('end_date', end_date);
            formData.append('quarter', quarter);

            fetch('process/process_ifta.php', {
                method: 'POST',
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    hideLoading();

                    if (data.success) {
                        currentReportData = data.data;
                        displayReport(data.data);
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
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No fuel data found for the selected criteria.</td></tr>';
            } else {
                data.summary.forEach((row, idx) => {
                    const isTotal = row.is_total || row.jurisdiction === 'TOTAL';
                    const rowClass = isTotal ? 'fw-bold table-secondary' : '';

                    if (!isTotal) {
                        tbody.innerHTML += `
                        <tr class="${rowClass}">
                            <td>${row.jurisdiction}</td>
                            <td class="text-end">${row.miles}</td>
                            <td class="text-end">${row.gallons}</td>
                            <td class="text-end">${row.mpg}</td>
                            <td class="text-end">
                                <input type="number" step="0.0001" min="0" class="tax-rate-input" data-row="${idx}" placeholder="0.0000" value="${row.tax_rate || ''}">
                            </td>
                            <td class="text-end fw-bold tax-due-cell" id="tax-due-${idx}">$${row.tax_due || '0.00'}</td>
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
                            <td class="text-start">${row.jurisdiction}</td>
                            <td class="text-end">${row.miles}</td>
                            <td class="text-end">${row.gallons}</td>
                            <td class="text-end">${row.mpg}</td>
                            <td class="text-end">-</td>
                            <td class="text-end fw-bold" id="tax-due-total">$${row.tax_due || '0.00'}</td>
                        </tr>
                    `;
                    }
                });
            }

            // Add event listeners for tax rate inputs
            document.querySelectorAll('.tax-rate-input').forEach(input => {
                input.addEventListener('input', function () {
                    updateTaxDue(jurisdictionInputs);
                });
            });

            // Initial calculation
            updateTaxDue(jurisdictionInputs);

            // Update filters display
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
            jurisdictionInputs.forEach(({ idx, gallons }) => {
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
            document.getElementById('loading-indicator').style.display = 'block';
        }

        function hideLoading() {
            document.getElementById('loading-indicator').style.display = 'none';
        }

        function showReport() {
            document.getElementById('ifta-report-output').style.display = 'block';
        }

        function hideReport() {
            document.getElementById('ifta-report-output').style.display = 'none';
        }

        function showError(message) {
            document.getElementById('error-text').textContent = message;
            document.getElementById('error-message').style.display = 'block';
        }

        function hideError() {
            document.getElementById('error-message').style.display = 'none';
        }

        // Auto-clear quarter when dates are selected and vice versa
        document.getElementById('start_date').addEventListener('change', function () {
            if (this.value) document.getElementById('quarter').value = '';
        });

        document.getElementById('end_date').addEventListener('change', function () {
            if (this.value) document.getElementById('quarter').value = '';
        });

        document.getElementById('quarter').addEventListener('change', function () {
            if (this.value) {
                const year = new Date().getFullYear();
                const quarters = {
                    'Q1': { start: `${year}-01-01`, end: `${year}-03-31` },
                    'Q2': { start: `${year}-04-01`, end: `${year}-06-30` },
                    'Q3': { start: `${year}-07-01`, end: `${year}-09-30` },
                    'Q4': { start: `${year}-10-01`, end: `${year}-12-31` }
                };

                if (quarters[this.value]) {
                    document.getElementById('start_date').value = quarters[this.value].start;
                    document.getElementById('end_date').value = quarters[this.value].end;
                }
            }
        });

        // Save report functionality
        document.getElementById('save-report').addEventListener('click', function () {
            if (!currentReportData) {
                showError('No report data to save.');
                return;
            }

            // Collect current tax rates from inputs
            const taxRates = {};
            document.querySelectorAll('.tax-rate-input').forEach(input => {
                const idx = input.dataset.row;
                const rate = parseFloat(input.value) || 0;
                const jurisdiction = currentReportData.summary[idx].jurisdiction;
                taxRates[jurisdiction] = rate;
            });

            fetch('process/process_ifta.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save',
                    report_data: currentReportData,
                    tax_rates: taxRates
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('success', 'IFTA report saved successfully!');
                    } else {
                        showToast('error', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('error', 'An error occurred while saving the report.');
                });
        });

        // Download PDF functionality
        document.getElementById('download-pdf').addEventListener('click', function () {
            if (!currentReportData) {
                showError('No report data to download.');
                return;
            }

            // Create a form to submit the data for PDF generation
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'process/generate_ifta_pdf.php';
            form.target = '_blank';

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'report_data';
            input.value = JSON.stringify(currentReportData);

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
    </script>
</body>

</html>