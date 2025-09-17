<?php
session_start();
require_once 'config/db_connect.php';
require_once 'includes/functions.php';
require_once 'helper/user_access.php';

// --- USER ACCESS CHECK ---
if (!has_access('reports')) {
    header("Location: forbidden.view.php");
    exit();
}

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}


if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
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

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row ">
                <div class="hero">
                    <h2>Manage Reports</h2>
                    <p class="mb-0">
                        Manage all reports in your organization.
                    </p>
                </div>
            </div>
            <div class="card mb-4 p-3">
                <h5>Choose a Report</h5>
                <p class="text-muted mb-4">
                    Select a usertype, then user, then report type to generate the desired report.
                </p>
                <form id="reportForm">
                    <div class="d-flex flex-wrap gap-3 align-items-end">
                        <div style="min-width:180px;">
                            <label for="usertypeSelect" class="form-label">Usertype</label>
                            <select class="form-select" id="usertypeSelect" name="usertype">
                                <option value="">Choose Usertype</option>
                                <option value="driver">Driver</option>
                                <option value="accounting">Accounting</option>
                                <option value="safety">Safety</option>
                                <option value="dispatch">Dispatch</option>
                            </select>
                        </div>
                        <div style="min-width:180px;">
                            <label for="departmentSelect" class="form-label">Department</label>
                            <select class="form-select" id="departmentSelect" name="department">
                                <option value="">Choose Department</option>
                                <option value="accounting">Accounting</option>
                                <option value="dispatch">Dispatch</option>
                                <option value="safety">Safety</option>
                            </select>
                        </div>
                        <div style="min-width:180px;">
                            <label for="userSelect" class="form-label">Select User</label>
                            <select class="form-select" id="userSelect" name="user_id" disabled>
                                <option value="">Choose User</option>
                            </select>
                        </div>
                        <div style="min-width:220px;">
                            <label for="reportType" class="form-label">Select Report</label>
                            <select class="form-select" id="reportType" name="reportType" disabled>
                                <option value="">Choose Report</option>
                            </select>
                        </div>
                        <div>
                            <label for="dateFrom" class="form-label">From</label>
                            <input type="date" class="form-control" id="dateFrom" name="dateFrom">
                        </div>
                        <div>
                            <label for="dateTo" class="form-label">To</label>
                            <input type="date" class="form-control" id="dateTo" name="dateTo">
                        </div>
                        <div class="col-lg-12">
                            <button type="submit" class="btn btn-outline-success" id="btnGenerate">
                                <i class="fas fa-chart-bar"></i> Generate
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div id="reportAnalytics" class="mt-4" style="display:none;">
                <div class="row" id="analyticsGrid">
                    <div class="col-12 mb-4">
                        <div class="card chart-card">
                            <div class="card-header d-flex justify-content-between align-items-center pb-2">
                                <h6 class="mb-0" id="overallChartTitle"></h6>
                                <select class="form-select form-select-sm w-auto" id="overallChartStyle">
                                    <option value="bar">Bar</option>
                                    <option value="line">Line</option>
                                    <option value="pie">Pie</option>
                                    <option value="doughnut">Doughnut</option>
                                    <option value="polarArea">Polar Area</option>
                                    <option value="radar">Radar</option>
                                    <option value="bubble">Bubble</option>
                                    <option value="scatter">Scatter</option>
                                </select>
                            </div>
                            <div class="card-body pt-2">
                                <canvas id="overallChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card chart-card">
                            <div class="card-header d-flex justify-content-between align-items-center pb-2">
                                <h6 class="mb-0" id="chart1Title"></h6>
                                <select class="form-select form-select-sm w-auto" id="chart1Style">
                                    <option value="bar">Bar</option>
                                    <option value="line">Line</option>
                                    <option value="pie">Pie</option>
                                    <option value="doughnut">Doughnut</option>
                                    <option value="polarArea">Polar Area</option>
                                    <option value="radar">Radar</option>
                                </select>
                            </div>
                            <div class="card-body pt-2">
                                <canvas id="chart1"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card chart-card">
                            <div class="card-header d-flex justify-content-between align-items-center pb-2">
                                <h6 class="mb-0" id="chart2Title"></h6>
                                <select class="form-select form-select-sm w-auto" id="chart2Style">
                                    <option value="bar">Bar</option>
                                    <option value="line">Line</option>
                                    <option value="pie">Pie</option>
                                    <option value="doughnut">Doughnut</option>
                                    <option value="polarArea">Polar Area</option>
                                    <option value="radar">Radar</option>
                                </select>
                            </div>
                            <div class="card-body pt-2">
                                <canvas id="chart2"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card chart-card">
                            <div class="card-header d-flex justify-content-between align-items-center pb-2">
                                <h6 class="mb-0" id="chart3Title"></h6>
                                <select class="form-select form-select-sm w-auto" id="chart3Style">
                                    <option value="bar">Bar</option>
                                    <option value="line">Line</option>
                                    <option value="pie">Pie</option>
                                    <option value="doughnut">Doughnut</option>
                                    <option value="polarArea">Polar Area</option>
                                    <option value="radar">Radar</option>
                                </select>
                            </div>
                            <div class="card-body pt-2">
                                <canvas id="chart3"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="card pb-0">
                            <div class="card-body px-0 pt-0 pb-2">
                                <div class="card-header pb-0">
                                    <h6>Fuel Logs</h6>
                                </div>
                                <div class="table-responsive p-0">
                                    <table class="table align-items-center mb-0" id="fuelLogsTable">
                                        <thead>
                                            <tr>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Date</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Driver</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Truck</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Gallons</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Cost/Gallon</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Odometer</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Notes</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                    Receipt</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Data will be inserted here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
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
    <script src="assets/js/report_charts.js"></script>
</body>

</html>