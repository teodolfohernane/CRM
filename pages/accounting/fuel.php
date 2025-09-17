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
?>

<!-- Fuel Management Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Fuel Management</h1>
    <p class="text-gray-600">Efficiently track and manage fuel consumption.</p>
</div>

<!-- Fuel Report Upload Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Fuel Report Upload</h2>
    <p class="text-gray-600 mb-4">Upload your fuel reports here.</p>
    <form class="flex items-center space-x-4" id="fuelReportUploadForm" enctype="multipart/form-data">
        <input type="file" id="fuel_report_file" name="fuel_report_file" class="block w-full text-sm text-gray-500
            file:mr-4 file:py-2 file:px-4
            file:rounded-md file:border-0
            file:text-sm file:font-semibold
            file:bg-blue-50 file:text-blue-700
            hover:file:bg-blue-100
        " />
        <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-upload"></i>
            <span>Upload</span>
        </button>
    </form>
    <div id="fuel-report-upload-msg" class="mt-2 text-center" style="display:none;"></div>
</div>

<!-- Fuel Data Input Form Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Manual Fuel Entry</h2>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" id="manualFuelForm" enctype="multipart/form-data">
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver Name</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
            </select>
        </div>
        <div>
            <label for="truck_id_fuel" class="block text-sm font-medium text-gray-700">Truck ID</label>
            <input type="text" id="truck_id_fuel" name="truck_id_fuel" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="fuel_date" class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" id="fuel_date" name="fuel_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="gallons" class="block text-sm font-medium text-gray-700">Gallons</label>
            <input type="number" id="gallons" name="gallons" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="cost_per_gallon" class="block text-sm font-medium text-gray-700">Cost Per Gallon</label>
            <input type="number" id="cost_per_gallon" name="cost_per_gallon" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="odometer" class="block text-sm font-medium text-gray-700">Odometer Reading</label>
            <input type="number" id="odometer" name="odometer" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="jurisdiction" class="block text-sm font-medium text-gray-700">Jurisdiction</label>
            <input type="text" id="jurisdiction" name="jurisdiction" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="mpg" class="block text-sm font-medium text-gray-700">MPG</label>
            <input type="number" id="mpg" name="mpg" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="fuel_notes" class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea id="fuel_notes" name="fuel_notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div class="md:col-span-2">
            <label for="fuel_receipt" class="block text-sm font-medium text-gray-700">Fuel Receipt (Max 50MB)</label>
            <input type="file" id="fuel_receipt" name="fuel_receipt" accept="image/*,application/pdf" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" max-size="52428800">
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save Fuel Data</span>
            </button>
        </div>
    </form>
    <div id="fuel-success-message" style="display:none;" class="mt-2 text-center"></div>
    <script>
        // Populate driver dropdown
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

        // Handle Manual Fuel Entry form submission
        document.getElementById('manualFuelForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const msgDiv = document.getElementById('fuel-success-message');
            fetch('../../ajax/add_fuel_log.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    msgDiv.textContent = data.message;
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = data.status === 'success' ? '#d1fae5' : '#fee2e2';
                    msgDiv.style.color = data.status === 'success' ? '#065f46' : '#991b1b';
                    if (data.status === 'success') {
                        form.reset();
                        loadFuelLogs();
                    }
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                })
                .catch(() => {
                    msgDiv.textContent = 'Network error. Please try again.';
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = '#fee2e2';
                    msgDiv.style.color = '#991b1b';
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                });
        });

        // Load Driver Fuel Logs
        function loadFuelLogs() {
            fetch('../../ajax/get_fuel_logs.php')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('fuelLogsTbody');
                    tbody.innerHTML = '';
                    if (data.status === 'success' && data.logs.length > 0) {
                        data.logs.slice(0, 5).forEach(log => {
                            const totalCost = (parseFloat(log.gallons) * parseFloat(log.cost_per_gallon)).toFixed(2);
                            tbody.innerHTML += `
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">${log.driver_name}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${log.truck_id || ''}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${log.fuel_date}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${log.gallons}</td>
                                <td class="px-6 py-4 whitespace-nowrap">$${totalCost}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${log.jurisdiction || ''}</td>
                                <td class="px-6 py-4 whitespace-nowrap">${log.mpg || ''}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">${log.receipt_path ? `<a href="../../${log.receipt_path}" target="_blank" class="text-blue-600 hover:text-blue-900">File</a>` : ''}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button class="text-blue-600 hover:text-blue-900 mr-2" onclick="window.location.href='view_fuel_log.php?id=${log.id}'">View</button>
                                    <button class="text-yellow-600 hover:text-yellow-900 mr-2" onclick="editFuelLog(${log.id})">Edit</button>
                                    <button class="text-red-600 hover:text-red-900" onclick="deleteFuelLog(${log.id})">Delete</button>
                                </td>
                            </tr>
                        `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="7" class="px-6 py-4 text-center text-gray-400">No fuel logs found.</td></tr>`;
                    }
                });
        }
        // Initial load
        loadFuelLogs();

        // Fuel Report Upload AJAX
        const fuelReportForm = document.getElementById('fuelReportUploadForm');
        fuelReportForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(fuelReportForm);
            const msgDiv = document.getElementById('fuel-report-upload-msg');
            const fileInput = document.getElementById('fuel_report_file');
            if (fileInput.files[0] && fileInput.files[0].size > 50 * 1024 * 1024) {
                msgDiv.textContent = 'File size exceeds 50MB limit.';
                msgDiv.style.display = 'block';
                msgDiv.style.background = '#fee2e2';
                msgDiv.style.color = '#991b1b';
                return;
            }
            fetch('../../ajax/upload_fuel_report.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    msgDiv.textContent = data.message;
                    msgDiv.style.display = 'block';
                    msgDiv.style.background = data.status === 'success' ? '#d1fae5' : '#fee2e2';
                    msgDiv.style.color = data.status === 'success' ? '#065f46' : '#991b1b';
                    if (data.status === 'success') {
                        fuelReportForm.reset();
                        loadFuelReports();
                    }
                    setTimeout(() => {
                        msgDiv.style.display = 'none';
                    }, 3500);
                })
                .catch(() => {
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
</div>

<!-- Driver Fuel Logs Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Driver Fuel Logs</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gallons</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Cost</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jurisdiction</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">MPG</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">File</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text" id="fuelLogsTbody">
                <!-- JS will populate rows here -->
            </tbody>
        </table>
    </div>
    <div class="flex justify-end mt-4">
        <a href="all_fuel_logs.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Fuel Logs</span>
        </a>
    </div>
</div>

<!-- Monthly Fuel Summary Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Monthly Fuel Summary</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Month</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Gallons</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Cost</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avg. Cost/Gallon</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <!-- Dummy Data for Monthly Summary -->
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">March 2024</td>
                    <td class="px-6 py-4 whitespace-nowrap">1200.00</td>
                    <td class="px-6 py-4 whitespace-nowrap">$4,200.00</td>
                    <td class="px-6 py-4 whitespace-nowrap">$3.50</td>
                </tr>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">February 2024</td>
                    <td class="px-6 py-4 whitespace-nowrap">1100.00</td>
                    <td class="px-6 py-4 whitespace-nowrap">$3,740.00</td>
                    <td class="px-6 py-4 whitespace-nowrap">$3.40</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Uploaded Documents Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Uploaded Fuel Documents</h2>
    <p class="text-gray-600 mb-4">View all uploaded fuel receipts, invoices, and related documents.</p>
    <div id="fuelReportsList">
        <div class="text-gray-400">Loading...</div>
    </div>
    <div class="flex justify-end mt-4">
        <a href="all_fuel_reports.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list"></i>
            <span>View All Documents</span>
        </a>
    </div>
</div>
<script>
    function loadFuelReports() {
        fetch('../../ajax/get_fuel_reports.php')
            .then(response => response.json())
            .then(data => {
                const listDiv = document.getElementById('fuelReportsList');
                if (data.status === 'success' && data.reports.length > 0) {
                    let html = '<ul class="divide-y divide-gray-200">';
                    data.reports.slice(0, 5).forEach(report => {
                        html += `<li class="py-2 flex items-center justify-between">
                        <div class="truncate">
                            <i class="fas fa-file-alt text-blue-500 mr-2"></i>
                            <a href="../../${report.file_path}" target="_blank" class="text-blue-700 hover:underline">${report.file_name}</a>
                        </div>
                        <span class="text-xs text-gray-500 ml-2">${report.uploaded_at}</span>
                    </li>`;
                    });
                    html += '</ul>';
                    listDiv.innerHTML = html;
                } else {
                    listDiv.innerHTML = '<div class="text-gray-400">No fuel documents uploaded yet.</div>';
                }
            });
    }
    // Initial load
    loadFuelReports();
</script>

<?php include 'includes/footer.php'; ?>