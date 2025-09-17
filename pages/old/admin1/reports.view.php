<?php
session_start();
require_once 'config/db_connect.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Reports & Analytics</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .analytics-card.bg-primary {
            background: linear-gradient(135deg, rgba(255, 183, 77, 1) 0%, rgba(255, 94, 98, 0.85) 100%) !important;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #fff !important;
        }

        .analytics-card .card-body {
            padding: 1.25rem 1.5rem;
        }

        .analytics-value {
            font-size: 1.5rem;
            font-weight: 600;
            transition: color 0.2s;
        }

        .analytics-label {
            font-size: 0.95rem;
            color: #e3e3e3;
            transition: color 0.2s;
        }

        .nav-tabs .nav-link.active {
            font-weight: 600;
        }

        .chart-card {
            border-radius: 1rem;
            border: none;
        }

        /* Active: white text, Inactive: gray text */
        .analytics-card.bg-primary .card-body,
        .analytics-card.bg-primary .analytics-label,
        .analytics-card.bg-primary .analytics-value,
        .analytics-card.bg-primary .text-muted,
        .analytics-card.bg-primary .text-success,
        .analytics-card.bg-primary .small {
            color: #fff !important;
        }

        .analytics-card.inactive {
            background: #f8f9fa !important;
        }

        .analytics-card.inactive .card-body,
        .analytics-card.inactive .analytics-label,
        .analytics-card.inactive .analytics-value,
        .analytics-card.inactive .text-muted,
        .analytics-card.inactive .text-success,
        .analytics-card.inactive .small {
            color: #b0b0b0 !important;
        }

        .btn-primary.blend-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
            box-shadow: 0 2px 8px rgba(13, 110, 253, 0.08);
        }

        .btn-primary.blend-primary:hover,
        .btn-primary.blend-primary:focus {
            background-color: #0b5ed7;
            border-color: #0a58ca;
            color: #fff;
        }
    </style>
</head>

<body class="">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>Manage Reports</h2>
                    <p class="mb-0">
                        Manage all reports in your organization.
                    </p>
                </div>
            </div>

            <!-- Analytics Cards -->
            <div class="row g-3 mb-4" id="analyticsCards">
                <div class="col-md-3">
                    <div class="card analytics-card bg-primary" id="analyticsCard1">
                        <div class="card-body">
                            <div class="analytics-label mb-1" id="label1">Total Gallons</div>
                            <div class="analytics-value" id="value1">-</div>
                            <div class="text-success small" id="change1"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card bg-primary" id="analyticsCard2">
                        <div class="card-body">
                            <div class="analytics-label mb-1" id="label2">Total Cost</div>
                            <div class="analytics-value" id="value2">-</div>
                            <div class="text-success small" id="change2"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card bg-primary" id="analyticsCard3">
                        <div class="card-body">
                            <div class="analytics-label mb-1" id="label3">Avg Cost/Gallon</div>
                            <div class="analytics-value" id="value3">-</div>
                            <div class="text-muted small" id="change3"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card analytics-card bg-primary" id="analyticsCard4">
                        <div class="card-body">
                            <div class="analytics-label mb-1" id="label4">Entries</div>
                            <div class="analytics-value" id="value4">-</div>
                            <div class="text-muted small" id="change4"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4 p-3">
                <form id="reportForm">
                    <div class="d-flex flex-wrap gap-3">
                        <div style="min-width:220px;">
                            <label for="reportType" class="form-label text-white">Select Report</label>
                            <ul class="nav nav-tabs" id="reportTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="fuel-tab" data-bs-toggle="tab"
                                        data-bs-target="#fuel" type="button" role="tab" aria-controls="fuel"
                                        aria-selected="true">Fuel Logs</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="rental-tab" data-bs-toggle="tab"
                                        data-bs-target="#rental" type="button" role="tab" aria-controls="rental"
                                        aria-selected="false">Truck Rental Payments</button>
                                </li>
                            </ul>
                            <input type="hidden" id="reportType" name="reportType" value="fuel">
                        </div>
                        <div>
                            <label for="dateFrom" class="form-label text-white">From</label>
                            <input type="date" class="form-control" id="dateFrom" name="dateFrom">
                        </div>
                        <div>
                            <label for="dateTo" class="form-label text-white">To</label>
                            <input type="date" class="form-control" id="dateTo" name="dateTo">
                        </div>
                    </div>

                    <!-- Action Buttons at Bottom Right -->
                    <div class="mt-5 d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary blend-primary btn-sm fw-bold px-4 me-2 rounded"
                            data-bs-toggle="tooltip" data-bs-placement="top" title="Generate Report">
                            <i class="fas fa-play me-1"></i> Generate
                        </button>

                        <button type="button" class="btn btn-success btn-sm rounded" id="exportBtn"
                            title="Export to Excel" data-bs-toggle="tooltip" data-bs-placement="top">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </button>

                        <button type="button" class="btn btn-secondary btn-sm rounded" id="printBtn"
                            title="Print Report" data-bs-toggle="tooltip" data-bs-placement="top">
                            <i class="fas fa-print me-1"></i> Print
                        </button>

                        <button type="button" class="btn btn-warning btn-sm rounded text-dark" id="csvBtn"
                            title="Download as CSV" data-bs-toggle="tooltip" data-bs-placement="top">
                            <i class="fas fa-file-csv me-1"></i> Download CSV
                        </button>
                    </div>
                </form>
            </div>

            <!-- Chart & Table -->
            <div class="card chart-card mb-4">
                <div class="card-body">
                    <div id="reportContent">
                        <div class="text-center text-muted py-5">Select a report and click Generate Report.</div>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Reports & Analytics
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
</body>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const reportForm = document.getElementById('reportForm');
        const reportContent = document.getElementById('reportContent');
        let chartInstance = null;
        let currentType = 'fuel';

        // Helper to set analytics card color and text
        function setAnalyticsCardActive(type) {
            for (let i = 1; i <= 4; i++) {
                const card = document.getElementById('analyticsCard' + i);
                if (type === 'fuel') {
                    card.classList.remove('inactive');
                    card.classList.add('bg-primary');
                } else if (type === 'rental') {
                    card.classList.remove('inactive');
                    card.classList.add('bg-primary');
                }
            }
            // Set inactive for the other type (gray)
            if (type === 'fuel') {
                // nothing to do, all active
            } else if (type === 'rental') {
                // nothing to do, all active
            }
        }

        // Tab click sets hidden input and triggers report load
        document.getElementById('fuel-tab').addEventListener('click', function () {
            document.getElementById('reportType').value = 'fuel';
            currentType = 'fuel';
            setAnalyticsLabels('fuel');
            clearAnalytics();
            clearReportContent();
            setAnalyticsCardActive('fuel');
            // Set card color/text for active/inactive
            for (let i = 1; i <= 4; i++) {
                document.getElementById('analyticsCard' + i).classList.remove('inactive');
                document.getElementById('analyticsCard' + i).classList.add('bg-primary');
            }
        });

        document.getElementById('rental-tab').addEventListener('click', function () {
            document.getElementById('reportType').value = 'rental';
            currentType = 'rental';
            setAnalyticsLabels('rental');
            clearAnalytics();
            clearReportContent();
            setAnalyticsCardActive('rental');
            // Set card color/text for active/inactive
            for (let i = 1; i <= 4; i++) {
                document.getElementById('analyticsCard' + i).classList.remove('inactive');
                document.getElementById('analyticsCard' + i).classList.add('bg-primary');
            }
        });

        // Set analytics labels for each report type
        function setAnalyticsLabels(type) {
            if (type === 'fuel') {
                document.getElementById('label1').textContent = 'Total Gallons';
                document.getElementById('label2').textContent = 'Total Cost';
                document.getElementById('label3').textContent = 'Avg Cost/Gallon';
                document.getElementById('label4').textContent = 'Entries';
            } else {
                document.getElementById('label1').textContent = 'Total Amount Paid';
                document.getElementById('label2').textContent = 'Unique Trucks Rented';
                document.getElementById('label3').textContent = 'Avg Payment per Rental';
                document.getElementById('label4').textContent = 'Payments Made';
            }
        }

        function clearAnalytics() {
            document.getElementById('value1').textContent = '-';
            document.getElementById('value2').textContent = '-';
            document.getElementById('value3').textContent = '-';
            document.getElementById('value4').textContent = '-';
            document.getElementById('change1').textContent = '';
            document.getElementById('change2').textContent = '';
            document.getElementById('change3').textContent = '';
            document.getElementById('change4').textContent = '';
        }

        function clearReportContent() {
            if (chartInstance) {
                chartInstance.destroy();
                chartInstance = null;
            }
            reportContent.innerHTML = '<div class="text-center text-muted py-5">Select a report and click Generate Report.</div>';
        }

        // Analytics cards update
        function updateAnalytics(type, data) {
            if (type === 'fuel') {
                let totalGallons = 0,
                    totalCost = 0,
                    avgCost = 0,
                    entryCount = data.length;
                if (entryCount > 0) {
                    totalGallons = data.reduce((sum, row) => sum + parseFloat(row.gallons), 0);
                    totalCost = data.reduce((sum, row) => sum + (parseFloat(row.gallons) * parseFloat(row.cost_per_gallon)), 0);
                    avgCost = totalGallons > 0 ? totalCost / totalGallons : 0;
                }
                document.getElementById('value1').textContent = totalGallons.toFixed(2);
                document.getElementById('value2').textContent = '$' + totalCost.toFixed(2);
                document.getElementById('value3').textContent = isNaN(avgCost) ? '-' : '$' + avgCost.toFixed(2);
                document.getElementById('value4').textContent = entryCount;
            } else {
                let totalAmount = 0,
                    entryCount = data.length,
                    uniqueTrucks = 0,
                    avgPaymentPerRental = 0;
                if (entryCount > 0) {
                    totalAmount = data.reduce((sum, row) => sum + parseFloat(row.amount), 0);
                    // Count unique truck IDs (assuming rental_id is truck id)
                    const truckIds = new Set();
                    data.forEach(row => truckIds.add(row.rental_id));
                    uniqueTrucks = truckIds.size;
                    avgPaymentPerRental = uniqueTrucks > 0 ? totalAmount / uniqueTrucks : 0;
                }
                document.getElementById('value1').textContent = '$' + totalAmount.toFixed(2);
                document.getElementById('value2').textContent = uniqueTrucks;
                document.getElementById('value3').textContent = isNaN(avgPaymentPerRental) ? '-' : '$' + avgPaymentPerRental.toFixed(2);
                document.getElementById('value4').textContent = entryCount;
            }
        }

        reportForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const type = document.getElementById('reportType').value;
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;

            if (type === 'fuel') {
                fetchFuelReport(dateFrom, dateTo);
            } else if (type === 'rental') {
                fetchRentalReport(dateFrom, dateTo);
            }
        });

        function fetchFuelReport(dateFrom, dateTo) {
            fetch('../admin/api/get_fuel_reports.php')
                .then(res => res.json())
                .then(res => {
                    if (!res.success) throw new Error('Failed to fetch');
                    let data = res.data;
                    // Filter by date if set
                    if (dateFrom) data = data.filter(row => row.fuel_date >= dateFrom);
                    if (dateTo) data = data.filter(row => row.fuel_date <= dateTo);

                    updateAnalytics('fuel', data);

                    if (data.length === 0) {
                        if (chartInstance) {
                            chartInstance.destroy();
                            chartInstance = null;
                        }
                        reportContent.innerHTML = '<div class="alert alert-warning">No records found for the selected range.</div>';
                        return;
                    }

                    // Table
                    let table = `<div class="table-responsive mt-4"><table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Driver</th>
                            <th>Truck</th>
                            <th>Gallons</th>
                            <th>Cost/Gallon</th>
                            <th>Total Cost</th>
                            <th>Odometer</th>
                            <th>Notes</th>
                        </tr>
                    </thead><tbody>`;
                    let chartLabels = [],
                        chartGallons = [],
                        chartCosts = [];
                    data.forEach(row => {
                        const total = row.gallons * row.cost_per_gallon;
                        chartLabels.push(row.fuel_date);
                        chartGallons.push(row.gallons);
                        chartCosts.push(total);
                        table += `<tr>
                        <td>${row.fuel_date}</td>
                        <td>${row.driver_id}</td>
                        <td>${row.truck_id}</td>
                        <td>${row.gallons}</td>
                        <td>$${parseFloat(row.cost_per_gallon).toFixed(2)}</td>
                        <td>$${total.toFixed(2)}</td>
                        <td>${row.odometer}</td>
                        <td>${row.notes || ''}</td>
                    </tr>`;
                    });
                    table += `</tbody></table></div>
                    <canvas id="fuelChart" height="80" class="my-4"></canvas>
                `;
                    reportContent.innerHTML = table;

                    // Chart.js
                    if (chartInstance) chartInstance.destroy();
                    const ctx = document.getElementById('fuelChart').getContext('2d');
                    chartInstance = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                label: 'Gallons',
                                data: chartGallons,
                                backgroundColor: 'rgba(13,110,253,0.08)',
                                borderColor: 'rgba(13,110,253,1)',
                                borderWidth: 2,
                                tension: 0.3,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Total Cost',
                                data: chartCosts,
                                backgroundColor: 'rgba(40,167,69,0.08)',
                                borderColor: 'rgba(40,167,69,1)',
                                borderWidth: 2,
                                tension: 0.3,
                                yAxisID: 'y1'
                            }
                            ]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Gallons'
                                    }
                                },
                                y1: {
                                    beginAtZero: true,
                                    position: 'right',
                                    title: {
                                        display: true,
                                        text: 'Total Cost ($)'
                                    },
                                    grid: {
                                        drawOnChartArea: false
                                    }
                                }
                            }
                        }
                    });
                })
                .catch(() => {
                    if (chartInstance) {
                        chartInstance.destroy();
                        chartInstance = null;
                    }
                    reportContent.innerHTML = '<div class="alert alert-danger">Failed to load report data.</div>';
                    updateAnalytics('fuel', []);
                });
        }

        // --- UPDATED: Truck Rental Payments Chart ---
        function fetchRentalReport(dateFrom, dateTo) {
            fetch('../admin/api/get_truck_rental_payments.php')
                .then(res => res.json())
                .then(res => {
                    if (!res.success) throw new Error('Failed to fetch');
                    let data = res.data;
                    // Filter by date if set
                    if (dateFrom) data = data.filter(row => row.payment_date >= dateFrom);
                    if (dateTo) data = data.filter(row => row.payment_date <= dateTo);

                    updateAnalytics('rental', data);

                    if (chartInstance) {
                        chartInstance.destroy();
                        chartInstance = null;
                    }

                    if (data.length === 0) {
                        reportContent.innerHTML = '<div class="alert alert-warning">No records found for the selected range.</div>';
                        return;
                    }

                    // Table
                    let table = `<div class="table-responsive mt-4"><table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Rental ID</th>
                    <th>Amount</th>
                    <th>Payment Date</th>
                    <th>Settlement Week</th>
                    <th>Week Number</th>
                    <th>Notes</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Created At</th>
                </tr>
            </thead><tbody>`;
                    // Prepare chart data: group by payment_date, sum amounts
                    const chartDataMap = {};
                    data.forEach(row => {
                        table += `<tr>
                    <td>${row.id}</td>
                    <td>${row.rental_id}</td>
                    <td>$${parseFloat(row.amount).toFixed(2)}</td>
                    <td>${row.payment_date}</td>
                    <td>${row.settlement_week}</td>
                    <td>${row.week_number}</td>
                    <td>${row.notes || ''}</td>
                    <td>${row.status}</td>
                    <td>${row.created_by}</td>
                    <td>${row.created_at}</td>
                </tr>`;
                        // Group for chart
                        if (!chartDataMap[row.payment_date]) {
                            chartDataMap[row.payment_date] = 0;
                        }
                        chartDataMap[row.payment_date] += parseFloat(row.amount);
                    });
                    table += `</tbody></table></div>
                        <canvas id="rentalChart" height="80" class="my-4"></canvas>
                    `;
                    reportContent.innerHTML = table;

                    // Prepare chart arrays
                    const chartLabels = Object.keys(chartDataMap).sort();
                    const chartAmounts = chartLabels.map(date => chartDataMap[date]);

                    // Chart.js Bar Chart
                    if (chartInstance) chartInstance.destroy();
                    const ctx = document.getElementById('rentalChart').getContext('2d');
                    chartInstance = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: chartLabels,
                            datasets: [{
                                label: 'Total Amount Paid',
                                data: chartAmounts,
                                backgroundColor: 'rgba(13,110,253,0.7)',
                                borderColor: 'rgba(13,110,253,1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Amount ($)'
                                    }
                                }
                            }
                        }
                    });
                })
                .catch(() => {
                    if (chartInstance) {
                        chartInstance.destroy();
                        chartInstance = null;
                    }
                    reportContent.innerHTML = '<div class="alert alert-danger">Failed to load report data.</div>';
                    updateAnalytics('rental', []);
                });
        }

        // Set initial labels and clear analytics
        setAnalyticsLabels('fuel');
        clearAnalytics();
        clearReportContent();
        setAnalyticsCardActive('fuel');
        // Set card color/text for active/inactive
        for (let i = 1; i <= 4; i++) {
            document.getElementById('analyticsCard' + i).classList.remove('inactive');
            document.getElementById('analyticsCard' + i).classList.add('bg-primary');
        }
    });
</script>

</html>