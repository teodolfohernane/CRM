<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
// require_once '../../includes/functions.php';

// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Driver Hiring - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        .btn-group .btn {
            margin-right: 2px;
        }

        .btn-group .btn:last-child {
            margin-right: 0;
        }

        .btn-group .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .alert-sm {
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .alert-sm .bi {
            margin-right: 0.5rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Driver Hiring Management - Admin Panel</h2>
                        <p class="text-muted mb-0">Complete driver recruitment and qualification system for
                            administrators</p>
                    </div>
                </div>



                <!-- Tabs -->
                <ul class="nav nav-tabs" id="hiringTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="applications-tab" data-bs-toggle="tab"
                            data-bs-target="#applications" type="button" role="tab">
                            Applications
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="screening-tab" data-bs-toggle="tab" data-bs-target="#screening"
                            type="button" role="tab">
                            Screening Dashboard
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="road-test-tab" data-bs-toggle="tab" data-bs-target="#road-test"
                            type="button" role="tab">
                            Road Test Evaluation
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="orientation-tab" data-bs-toggle="tab" data-bs-target="#orientation"
                            type="button" role="tab">
                            Orientation Tracker
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="dqf-tab" data-bs-toggle="tab" data-bs-target="#dqf" type="button"
                            role="tab">
                            DQF Management
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="probation-tab" data-bs-toggle="tab" data-bs-target="#probation"
                            type="button" role="tab">
                            90-Day Probation
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="hiringTabContent">
                    <!-- Applications Tab -->
                    <div class="tab-pane fade show active" id="applications" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h5 class="card-title mb-0">Application Management Portal</h5>
                                            <button class="btn btn-success" data-bs-toggle="modal"
                                                data-bs-target="#newApplicationModal">
                                                <i class="bi bi-plus-circle me-2"></i> New Application
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped" id="applicationsTable">
                                                <thead>
                                                    <tr>
                                                        <th>Applicant</th>
                                                        <th>CDL Number</th>
                                                        <th>Contact</th>
                                                        <th>Application Date</th>
                                                        <th>Documents</th>
                                                        <th>Status</th>
                                                        <th>Created By</th>
                                                        <th>User Type</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- Data will be loaded dynamically from API -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Screening Dashboard Tab -->
                    <div class="tab-pane fade" id="screening" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Applicant Screening Dashboard - Admin View</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6>Applicants by Status</h6>
                                                <input type="text" id="screeningSearch" class="form-control mb-2" placeholder="Search applicants...">
                                                <div id="screeningList" class="list-group">
                                                    <!-- Data will be loaded dynamically -->
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6>Status Tracker</h6>
                                                <div class="status-tracker">
                                                    <div class="status-step completed">
                                                        <div class="status-circle">✓</div>
                                                        <div class="status-label">Application Submitted</div>
                                                    </div>
                                                    <div class="status-step active">
                                                        <div class="status-circle">2</div>
                                                        <div class="status-label">Interviewed</div>
                                                    </div>
                                                    <div class="status-step">
                                                        <div class="status-circle">3</div>
                                                        <div class="status-label">Road Test</div>
                                                    </div>
                                                    <div class="status-step">
                                                        <div class="status-circle">4</div>
                                                        <div class="status-label">Hired</div>
                                                    </div>
                                                    <div class="status-step">
                                                        <div class="status-circle">5</div>
                                                        <div class="status-label">Rejected</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Road Test Evaluation Tab -->
                    <div class="tab-pane fade" id="road-test" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Road Test Evaluation Form</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6>Scheduled Road Tests</h6>
                                                <input type="text" id="roadTestSearch" class="form-control mb-2" placeholder="Search road tests...">
                                                <div id="roadTestList" class="list-group">
                                                    <!-- Data will be loaded dynamically -->
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6>Evaluation Checklist</h6>
                                                <div class="evaluation-checklist">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="braking">
                                                        <label class="form-check-label" for="braking">
                                                            Braking Techniques (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="maneuvering">
                                                        <label class="form-check-label" for="maneuvering">
                                                            Maneuvering Skills (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="backing">
                                                        <label class="form-check-label" for="backing">
                                                            Backing Skills (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="traffic">
                                                        <label class="form-check-label" for="traffic">
                                                            Traffic Rules (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="safety">
                                                        <label class="form-check-label" for="safety">
                                                            Safety Awareness (0-10)
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Orientation Tracker Tab -->
                    <div class="tab-pane fade" id="orientation" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Orientation Tracker (Driver must be approved first)</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6>Orientation Progress</h6>
                                                <input type="text" id="orientationCardSearch" class="form-control mb-2"
                                                    placeholder="Search orientation cards...">
                                                <div id="orientationList" class="list-group">
                                                    <!-- Data will be loaded dynamically -->
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6>Create New Orientation</h6>
                                                <form id="orientationForm">
                                                    <div class="mb-3">
                                                        <label class="form-label">Driver</label>
                                                        <select class="form-select" name="application_id"
                                                            id="orientationDriverSelect" required>
                                                            <option value="">Select Driver</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Orientation Date</label>
                                                        <input type="date" class="form-control" name="orientation_date"
                                                            required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Orientation Leader</label>
                                                        <input type="text" class="form-control"
                                                            name="orientation_leader" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">CDL Expiry</label>
                                                        <input type="date" name="cdl_expiry" class="form-control"
                                                            required>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary">Create
                                                        Orientation</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DQF Management Tab -->
                    <div class="tab-pane fade" id="dqf" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Driver Qualification File (DQF) Management</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6>DQF Status</h6>
                                                <div class="d-flex mb-2 align-items-center flex-wrap"
                                                    style="gap: 10px;">
                                                    <input type="text" id="dqfTableSearch" class="form-control me-2"
                                                        placeholder="Search DQF records..." style="max-width: 250px;">
                                                    <select id="dqfStatusFilter" class="form-select"
                                                        style="max-width: 200px;">
                                                        <option value="">All Statuses</option>
                                                        <option value="Approved">Approved</option>
                                                        <option value="Hired">Hired</option>
                                                    </select>
                                                    <button class="btn btn-outline-secondary ms-2"
                                                        id="dqfExportCsvBtn"><i class="bi bi-download"></i> Export
                                                        CSV</button>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-striped" id="dqfTable">
                                                        <thead>
                                                            <tr>
                                                                <th>Driver</th>
                                                                <th>CDL</th>
                                                                <th>CDL Expiry</th>
                                                                <th>Medical Cert</th>
                                                                <th>Medical Expiry</th>
                                                                <th>Drug Test</th>
                                                                <th>Background Check</th>
                                                                <th>Annual Review</th>
                                                                <th>Status</th>
                                                                <th>Actions</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <!-- Data will be loaded dynamically -->
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6>DQF Reminders</h6>
                                                <div id="dqfReminders" class="list-group">
                                                    <!-- Data will be loaded dynamically -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 90-Day Probation Tab -->
                    <div class="tab-pane fade" id="probation" role="tabpanel">
                        <div class="row mt-3">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">90-Day Probation Tracker</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6>Probation Evaluations</h6>
                                                <div class="mb-3">
                                                    <input type="text" id="probationSearch" class="form-control" placeholder="Search probation records...">
                                                </div>
                                                <div id="probationList" class="list-group">
                                                    <!-- Data will be loaded dynamically -->
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6>Evaluation Criteria</h6>
                                                <div class="evaluation-criteria">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="safety_performance">
                                                        <label class="form-check-label" for="safety_performance">
                                                            Safety Performance (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="job_knowledge">
                                                        <label class="form-check-label" for="job_knowledge">
                                                            Job Knowledge (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="attendance">
                                                        <label class="form-check-label" for="attendance">
                                                            Attendance (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="teamwork">
                                                        <label class="form-check-label" for="teamwork">
                                                            Teamwork (0-10)
                                                        </label>
                                                    </div>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            id="overall_rating">
                                                        <label class="form-check-label" for="overall_rating">
                                                            Overall Rating (0-10)
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Driver Modal -->

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteDriverModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete driver <strong id="delete_driver_name"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="driver_id" id="delete_driver_id">
                        <button type="submit" name="delete_driver" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Probation Evaluation Modal -->
    <div class="modal fade" id="probationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Probation Evaluation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="probationEvaluationForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">Driver Name</label>
                                    <input type="text" name="probation_driver_name" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Hire Date</label>
                                    <input type="date" name="hire_date" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluation Type</label>
                                    <select name="evaluation_type" class="form-select" required>
                                        <option value="">Select Evaluation Type</option>
                                        <option value="30">30-Day Evaluation</option>
                                        <option value="60">60-Day Evaluation</option>
                                        <option value="90">90-Day Evaluation</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluation Date</label>
                                    <input type="date" name="evaluation_date" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <input type="hidden" name="driver_id" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Evaluation Scores (0-10)</h6>
                                <div class="mb-3">
                                    <label class="form-label">Safety Performance</label>
                                    <input type="number" name="safety_performance_score" class="form-control" min="0" max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Job Knowledge</label>
                                    <input type="number" name="job_knowledge_score" class="form-control" min="0" max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Attendance</label>
                                    <input type="number" name="attendance_score" class="form-control" min="0" max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Teamwork</label>
                                    <input type="number" name="teamwork_score" class="form-control" min="0" max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Overall Rating</label>
                                    <input type="number" name="overall_rating" class="form-control" min="0" max="10" readonly>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Evaluation Comments</label>
                                    <textarea name="evaluation_comments" class="form-control" rows="3" placeholder="Enter detailed evaluation comments..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Recommendation</label>
                                    <select name="recommendation" class="form-select" required>
                                        <option value="">Select Recommendation</option>
                                        <option value="continue">Continue Employment</option>
                                        <option value="extend">Extend Probation</option>
                                        <option value="terminate">Terminate Employment</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- New Application Modal -->
    <div class="modal fade" id="newApplicationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Driver Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="applicationForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Personal Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" name="dob" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-3">Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">CDL Number</label>
                                    <input type="text" name="cdl_number" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL State</label>
                                    <select name="cdl_state" class="form-select" required>
                                        <option value="">Select State</option>
                                        <option value="AL">Alabama</option>
                                        <option value="AK">Alaska</option>
                                        <option value="AZ">Arizona</option>
                                        <option value="AR">Arkansas</option>
                                        <option value="CA">California</option>
                                        <option value="CO">Colorado</option>
                                        <option value="CT">Connecticut</option>
                                        <option value="DE">Delaware</option>
                                        <option value="FL">Florida</option>
                                        <option value="GA">Georgia</option>
                                        <option value="HI">Hawaii</option>
                                        <option value="ID">Idaho</option>
                                        <option value="IL">Illinois</option>
                                        <option value="IN">Indiana</option>
                                        <option value="IA">Iowa</option>
                                        <option value="KS">Kansas</option>
                                        <option value="KY">Kentucky</option>
                                        <option value="LA">Louisiana</option>
                                        <option value="ME">Maine</option>
                                        <option value="MD">Maryland</option>
                                        <option value="MA">Massachusetts</option>
                                        <option value="MI">Michigan</option>
                                        <option value="MN">Minnesota</option>
                                        <option value="MS">Mississippi</option>
                                        <option value="MO">Missouri</option>
                                        <option value="MT">Montana</option>
                                        <option value="NE">Nebraska</option>
                                        <option value="NV">Nevada</option>
                                        <option value="NH">New Hampshire</option>
                                        <option value="NJ">New Jersey</option>
                                        <option value="NM">New Mexico</option>
                                        <option value="NY">New York</option>
                                        <option value="NC">North Carolina</option>
                                        <option value="ND">North Dakota</option>
                                        <option value="OH">Ohio</option>
                                        <option value="OK">Oklahoma</option>
                                        <option value="OR">Oregon</option>
                                        <option value="PA">Pennsylvania</option>
                                        <option value="RI">Rhode Island</option>
                                        <option value="SC">South Carolina</option>
                                        <option value="SD">South Dakota</option>
                                        <option value="TN">Tennessee</option>
                                        <option value="TX">Texas</option>
                                        <option value="UT">Utah</option>
                                        <option value="VT">Vermont</option>
                                        <option value="VA">Virginia</option>
                                        <option value="WA">Washington</option>
                                        <option value="WV">West Virginia</option>
                                        <option value="WI">Wisconsin</option>
                                        <option value="WY">Wyoming</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Class</label>
                                    <select name="cdl_class" class="form-select" required>
                                        <option value="">Select Class</option>
                                        <option value="A">Class A</option>
                                        <option value="B">Class B</option>
                                        <option value="C">Class C</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Medical Certificate Expiry</label>
                                    <input type="date" name="medical_expiry" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Expiry</label>
                                    <input type="date" name="cdl_expiry" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Required Documents</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">CDL Copy</label>
                                            <input type="file" name="cdl_copy" class="form-control"
                                                accept=".pdf,.jpg,.jpeg,.png" required>
                                            <small class="text-muted">PDF, JPG, or PNG</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Medical Certificate</label>
                                            <input type="file" name="medical_cert" class="form-control"
                                                accept=".pdf,.jpg,.jpeg,.png" required>
                                            <small class="text-muted">PDF, JPG, or PNG</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Resume</label>
                                            <input type="file" name="resume" class="form-control"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">PDF, DOC, or DOCX</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Clearinghouse Consent/Query Results</label>
                                            <input type="file" name="clearinghouse_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Pre-Employment Drug & Alcohol Test Results</label>
                                            <input type="file" name="drug_alcohol_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx" required>
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Previous Employer Responses (3 Years)</label>
                                            <input type="file" name="employer_responses_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx" required>
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Consent & Agreements</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_background"
                                        id="consent_background" required>
                                    <label class="form-check-label" for="consent_background">
                                        I consent to a background check and motor vehicle record review
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_drug_test"
                                        id="consent_drug_test" required>
                                    <label class="form-check-label" for="consent_drug_test">
                                        I consent to pre-employment and random drug testing
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_terms"
                                        id="consent_terms" required>
                                    <label class="form-check-label" for="consent_terms">
                                        I agree to the terms and conditions of employment
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="consent_accurate"
                                        id="consent_accurate" required>
                                    <label class="form-check-label" for="consent_accurate">
                                        I certify that all information provided is accurate and complete
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Road Test Evaluation Modal -->
    <div class="modal fade" id="roadTestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Road Test Evaluation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="roadTestForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">Driver Name</label>
                                    <input type="text" name="driver_name" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Number</label>
                                    <input type="text" name="driver_cdl" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Test Date</label>
                                    <input type="date" name="test_date" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluator</label>
                                    <input type="text" name="evaluator" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-3">Evaluation Scores</h6>
                                <div class="mb-3">
                                    <label class="form-label">Braking Techniques (0-10)</label>
                                    <input type="number" name="braking_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Maneuvering Skills (0-10)</label>
                                    <input type="number" name="maneuvering_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Backing Skills (0-10)</label>
                                    <input type="number" name="backing_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Traffic Rules (0-10)</label>
                                    <input type="number" name="traffic_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Safety Awareness (0-10)</label>
                                    <input type="number" name="safety_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Evaluation Notes</h6>
                                <textarea name="evaluation_notes" class="form-control" rows="4"
                                    placeholder="Enter detailed evaluation notes..."></textarea>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Test Result</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="test_result" id="test_pass"
                                        value="pass" required>
                                    <label class="form-check-label" for="test_pass">
                                        Pass
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="test_result" id="test_fail"
                                        value="fail" required>
                                    <label class="form-check-label" for="test_fail">
                                        Fail
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="test_result"
                                        id="test_conditional" value="conditional" required>
                                    <label class="form-check-label" for="test_conditional">
                                        Conditional Pass (requires additional training)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Probation Evaluation Modal -->
    <div class="modal fade" id="probationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Probation Evaluation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="probationForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">Driver Name</label>
                                    <input type="text" name="probation_driver_name" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Hire Date</label>
                                    <input type="date" name="hire_date" class="form-control" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluation Type</label>
                                    <select name="evaluation_type" class="form-select" required>
                                        <option value="">Select Type</option>
                                        <option value="30">30-Day Evaluation</option>
                                        <option value="60">60-Day Evaluation</option>
                                        <option value="90">90-Day Evaluation</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluator</label>
                                    <input type="text" name="probation_evaluator" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-3">Performance Scores</h6>
                                <div class="mb-3">
                                    <label class="form-label">Safety Performance (0-10)</label>
                                    <input type="number" name="safety_performance_score" class="form-control" min="0"
                                        max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Job Knowledge (0-10)</label>
                                    <input type="number" name="job_knowledge_score" class="form-control" min="0"
                                        max="10" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Attendance (0-10)</label>
                                    <input type="number" name="attendance_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Teamwork (0-10)</label>
                                    <input type="number" name="teamwork_score" class="form-control" min="0" max="10"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Overall Rating (0-10)</label>
                                    <input type="number" name="overall_rating" class="form-control" min="0" max="10"
                                        required>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Evaluation Comments</h6>
                                <textarea name="probation_comments" class="form-control" rows="4"
                                    placeholder="Enter detailed evaluation comments..."></textarea>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Recommendation</h6>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="probation_recommendation"
                                        id="recommend_continue" value="continue" required>
                                    <label class="form-check-label" for="recommend_continue">
                                        Continue Employment
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="probation_recommendation"
                                        id="recommend_extend" value="extend" required>
                                    <label class="form-check-label" for="recommend_extend">
                                        Extend Probation Period
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="probation_recommendation"
                                        id="recommend_terminate" value="terminate" required>
                                    <label class="form-check-label" for="recommend_terminate">
                                        Terminate Employment
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Application Modal -->
    <div class="modal fade" id="viewApplicationModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="application-form-section">
                                <h6>Personal Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">First Name:</label>
                                        <div id="view_first_name" class="form-control-plaintext"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Last Name:</label>
                                        <div id="view_last_name" class="form-control-plaintext"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Email:</label>
                                    <div id="view_email" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Phone:</label>
                                    <div id="view_phone" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Date of Birth:</label>
                                    <div id="view_dob" class="form-control-plaintext"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="application-form-section">
                                <h6>Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">CDL Number:</label>
                                    <div id="view_cdl_number" class="form-control-plaintext"></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">CDL State:</label>
                                        <div id="view_cdl_state" class="form-control-plaintext"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">CDL Class:</label>
                                        <div id="view_cdl_class" class="form-control-plaintext"></div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-bold">Medical Expiry:</label>
                                        <div id="view_medical_expiry" class="form-control-plaintext"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">CDL Expiry:</label>
                                    <div id="view_cdl_expiry" class="form-control-plaintext"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="application-form-section">
                                <h6>Application Details</h6>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Application Number:</label>
                                    <div id="view_application_number" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Status:</label>
                                    <div id="view_status" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Application Date:</label>
                                    <div id="view_application_date" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Created By:</label>
                                    <div id="view_created_by_name" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">User Type:</label>
                                    <div id="view_created_by_type" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Notes:</label>
                                    <div id="view_notes" class="form-control-plaintext"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="application-form-section">
                                <h6>Documents</h6>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">CDL Copy:</label>
                                    <div id="view_cdl_copy" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Medical Certificate:</label>
                                    <div id="view_medical_cert" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Resume:</label>
                                    <div id="view_resume" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Clearinghouse Consent/Query Results:</label>
                                    <div id="view_clearinghouse_file" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Pre-Employment Drug & Alcohol Test
                                        Results:</label>
                                    <div id="view_drug_alcohol_file" class="form-control-plaintext"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Previous Employer Responses (3 Years):</label>
                                    <div id="view_employer_responses_file" class="form-control-plaintext"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="application-form-section">
                                <h6>Consent & Agreements</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <i id="view_consent_background" class="bi"></i>
                                            Background Check Consent
                                        </div>
                                        <div class="mb-2">
                                            <i id="view_consent_drug_test" class="bi"></i>
                                            Drug Test Consent
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <i id="view_consent_terms" class="bi"></i>
                                            Terms & Conditions Agreement
                                        </div>
                                        <div class="mb-2">
                                            <i id="view_consent_accurate" class="bi"></i>
                                            Information Accuracy Certification
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-warning" id="editFromView" title="Edit Application">
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                    <button type="button" class="btn btn-success" id="approveFromView">Approve</button>
                    <button type="button" class="btn btn-primary" id="hireFromView" title="Mark as Hired">
                        <i class="bi bi-person-check"></i> Mark as Hired
                    </button>
                    <button type="button" class="btn btn-danger" id="rejectFromView">Reject</button>
                    <button type="button" class="btn btn-danger" id="deleteFromView" title="Delete Application">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Application Modal -->
    <div class="modal fade" id="editApplicationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Driver Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editApplicationForm">
                    <div class="modal-body">
                        <input type="hidden" name="application_id" id="edit_application_id">

                        <!-- Summary Section -->
                        <div class="row mb-3">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Applicant:</strong> <span id="edit_summary_name"></span><br>
                                            <strong>Email:</strong> <span id="edit_summary_email"></span><br>
                                            <strong>Phone:</strong> <span id="edit_summary_phone"></span>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>CDL:</strong> <span id="edit_summary_cdl"></span><br>
                                            <strong>Status:</strong> <span id="edit_summary_status"></span><br>
                                            <strong>Application #:</strong> <span id="edit_summary_app_number"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Personal Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" id="edit_first_name" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" id="edit_last_name" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" id="edit_email" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" id="edit_phone" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" name="dob" id="edit_dob" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-3">Driver Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">CDL Number</label>
                                    <input type="text" name="cdl_number" id="edit_cdl_number" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL State</label>
                                    <select name="cdl_state" id="edit_cdl_state" class="form-select" required>
                                        <option value="">Select State</option>
                                        <option value="AL">Alabama</option>
                                        <option value="AK">Alaska</option>
                                        <option value="AZ">Arizona</option>
                                        <option value="AR">Arkansas</option>
                                        <option value="CA">California</option>
                                        <option value="CO">Colorado</option>
                                        <option value="CT">Connecticut</option>
                                        <option value="DE">Delaware</option>
                                        <option value="FL">Florida</option>
                                        <option value="GA">Georgia</option>
                                        <option value="HI">Hawaii</option>
                                        <option value="ID">Idaho</option>
                                        <option value="IL">Illinois</option>
                                        <option value="IN">Indiana</option>
                                        <option value="IA">Iowa</option>
                                        <option value="KS">Kansas</option>
                                        <option value="KY">Kentucky</option>
                                        <option value="LA">Louisiana</option>
                                        <option value="ME">Maine</option>
                                        <option value="MD">Maryland</option>
                                        <option value="MA">Massachusetts</option>
                                        <option value="MI">Michigan</option>
                                        <option value="MN">Minnesota</option>
                                        <option value="MS">Mississippi</option>
                                        <option value="MO">Missouri</option>
                                        <option value="MT">Montana</option>
                                        <option value="NE">Nebraska</option>
                                        <option value="NV">Nevada</option>
                                        <option value="NH">New Hampshire</option>
                                        <option value="NJ">New Jersey</option>
                                        <option value="NM">New Mexico</option>
                                        <option value="NY">New York</option>
                                        <option value="NC">North Carolina</option>
                                        <option value="ND">North Dakota</option>
                                        <option value="OH">Ohio</option>
                                        <option value="OK">Oklahoma</option>
                                        <option value="OR">Oregon</option>
                                        <option value="PA">Pennsylvania</option>
                                        <option value="RI">Rhode Island</option>
                                        <option value="SC">South Carolina</option>
                                        <option value="SD">South Dakota</option>
                                        <option value="TN">Tennessee</option>
                                        <option value="TX">Texas</option>
                                        <option value="UT">Utah</option>
                                        <option value="VT">Vermont</option>
                                        <option value="VA">Virginia</option>
                                        <option value="WA">Washington</option>
                                        <option value="WV">West Virginia</option>
                                        <option value="WI">Wisconsin</option>
                                        <option value="WY">Wyoming</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Class</label>
                                    <select name="cdl_class" id="edit_cdl_class" class="form-select" required>
                                        <option value="">Select Class</option>
                                        <option value="A">Class A</option>
                                        <option value="B">Class B</option>
                                        <option value="C">Class C</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Medical Certificate Expiry</label>
                                    <input type="date" name="medical_expiry" id="edit_medical_expiry"
                                        class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Expiry</label>
                                    <input type="date" name="cdl_expiry" id="edit_cdl_expiry" class="form-control"
                                        required>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Application Status</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Application Number</label>
                                            <input type="text" name="application_number" id="edit_application_number"
                                                class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" id="edit_status" class="form-select" required>
                                                <option value="Pending">Pending</option>
                                                <option value="Under Review">Under Review</option>
                                                <option value="Interviewed">Interviewed</option>
                                                <option value="Road Test Scheduled">Road Test Scheduled</option>
                                                <option value="Road Test Completed">Road Test Completed</option>
                                                <option value="Approved">Approved</option>
                                                <option value="Rejected">Rejected</option>
                                                <option value="Hired">Hired</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Created Date</label>
                                            <input type="text" name="created_at" id="edit_created_at"
                                                class="form-control" readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" id="edit_notes" class="form-control" rows="3"
                                        placeholder="Enter any additional notes..."></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Consent & Agreements</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_background"
                                        id="edit_consent_background">
                                    <label class="form-check-label" for="edit_consent_background">
                                        I consent to a background check and motor vehicle record review
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_drug_test"
                                        id="edit_consent_drug_test">
                                    <label class="form-check-label" for="edit_consent_drug_test">
                                        I consent to pre-employment and random drug testing
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_terms"
                                        id="edit_consent_terms">
                                    <label class="form-check-label" for="edit_consent_terms">
                                        I agree to the terms and conditions of employment
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="consent_accurate"
                                        id="edit_consent_accurate">
                                    <label class="form-check-label" for="edit_consent_accurate">
                                        I certify that all information provided is accurate and complete
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Uploaded Documents</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">CDL Copy</label>
                                            <div id="edit_cdl_copy_display" class="form-control-plaintext"></div>
                                            <input type="file" name="cdl_copy" class="form-control mt-1"
                                                accept=".pdf,.jpg,.jpeg,.png">
                                            <small class="text-muted">Upload to replace existing file (PDF, JPG, or
                                                PNG)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Medical Certificate</label>
                                            <div id="edit_medical_cert_display" class="form-control-plaintext"></div>
                                            <input type="file" name="medical_cert" class="form-control mt-1"
                                                accept=".pdf,.jpg,.jpeg,.png">
                                            <small class="text-muted">Upload to replace existing file (PDF, JPG, or
                                                PNG)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Resume</label>
                                            <div id="edit_resume_display" class="form-control-plaintext"></div>
                                            <input type="file" name="resume" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">Upload to replace existing file (PDF, DOC, or
                                                DOCX)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Clearinghouse Consent/Query Results</label>
                                            <div id="edit_clearinghouse_file_display" class="form-control-plaintext">
                                            </div>
                                            <input type="file" name="clearinghouse_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Pre-Employment Drug & Alcohol Test Results</label>
                                            <div id="edit_drug_alcohol_file_display" class="form-control-plaintext">
                                            </div>
                                            <input type="file" name="drug_alcohol_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Previous Employer Responses (3 Years)</label>
                                            <div id="edit_employer_responses_file_display"
                                                class="form-control-plaintext"></div>
                                            <input type="file" name="employer_responses_file" class="form-control mt-1"
                                                accept=".pdf,.doc,.docx">
                                            <small class="text-muted">PDF, DOC, or DOCX only</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Interview Scheduling Modal -->
    <div class="modal fade" id="interviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Schedule Interview (Admin)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="interviewForm">
                    <div class="modal-body">
                        <input type="hidden" name="application_id" id="interview_application_id">

                        <!-- Applicant Summary -->
                        <div class="row mb-3">
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Applicant:</strong> <span id="interview_applicant_name"></span><br>
                                            <strong>Email:</strong> <span id="interview_applicant_email"></span><br>
                                            <strong>Phone:</strong> <span id="interview_applicant_phone"></span>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>CDL:</strong> <span id="interview_applicant_cdl"></span><br>
                                            <strong>Application #:</strong> <span
                                                id="interview_applicant_number"></span><br>
                                            <strong>Current Status:</strong> <span
                                                id="interview_applicant_status"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Interview Details</h6>
                                <div class="mb-3">
                                    <label class="form-label">Interview Date</label>
                                    <input type="date" name="interview_date" id="interview_date" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Interview Time</label>
                                    <input type="time" name="interview_time" id="interview_time" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Interview Type</label>
                                    <select name="interview_type" id="interview_type" class="form-select" required>
                                        <option value="" disabled selected>Select Type</option>
                                        <option value="Phone Interview">Phone Interview</option>
                                        <option value="Video Interview">Video Interview</option>
                                        <option value="In-Person Interview">In-Person Interview</option>
                                        <option value="Panel Interview">Panel Interview</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Interviewer (Admin)</label>
                                    <input type="text" name="interviewer" id="interviewer" class="form-control" required
                                        placeholder="Enter interviewer name">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="mb-3">Additional Information</h6>
                                <div class="mb-3">
                                    <label class="form-label">Internal Admin Notes</label>
                                    <textarea name="internal_admin_notes" id="internal_admin_notes" class="form-control" rows="3"
                                        placeholder="Internal notes about the interview (not visible to applicant)..."></textarea>
                                </div>
                                <!-- Interview Completion Fields (hidden by default) -->
                                <div id="interviewCompletionFields" style="display:none;">
                                    <div class="mb-3">
                                        <label class="form-label">Interview Result</label>
                                        <select id="interview_result" class="form-select">
                                            <option value="Completed">Completed</option>
                                            <option value="Pass">Pass</option>
                                            <option value="Fail">Fail</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Completion Notes</label>
                                        <textarea id="interview_completion_notes" class="form-control" rows="2"
                                            placeholder="Enter completion notes..."></textarea>
                                    </div>
                                    <button type="button" class="btn btn-success" id="saveInterviewCompletion">Save
                                        Completion</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Schedule Interview</button>
                        <button type="button" class="btn btn-primary" id="confirmInterviewBtn" style="display:none;">
                            <i class="bi bi-check-circle"></i> Confirm Interview
                        </button>
                        <button type="button" class="btn btn-success" id="markAsCompletedBtn" style="display:none;">
                            <i class="bi bi-check2-circle"></i> Mark as Completed
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Schedule Road Test Modal -->
    <div class="modal fade" id="scheduleRoadTestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Schedule Road Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="scheduleRoadTestForm">
                    <div class="modal-body">
                        <input type="hidden" name="application_id" id="schedule_roadtest_application_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Driver Name</label>
                                    <input type="text" class="form-control" id="schedule_roadtest_driver_name" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Number</label>
                                    <input type="text" class="form-control" id="schedule_roadtest_cdl_number" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Road Test Date</label>
                                    <input type="date" class="form-control" name="test_date" id="schedule_roadtest_date"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Road Test Time</label>
                                    <input type="time" class="form-control" name="test_time" id="schedule_roadtest_time"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluator</label>
                                    <input type="text" class="form-control" name="evaluator_name"
                                        id="schedule_roadtest_evaluator" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="schedule_roadtest_notes"
                                rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Test Location</label>
                            <input type="text" class="form-control" name="test_location" id="schedule_roadtest_location"
                                required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vehicle Type</label>
                            <input type="text" class="form-control" name="vehicle_type"
                                id="schedule_roadtest_vehicle_type" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Schedule Road Test</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reschedule Road Test Modal -->
    <div class="modal fade" id="rescheduleRoadTestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reschedule Road Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="rescheduleRoadTestForm">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="reschedule_roadtest_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Driver Name</label>
                                    <input type="text" class="form-control" id="reschedule_roadtest_driver_name"
                                        readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">CDL Number</label>
                                    <input type="text" class="form-control" id="reschedule_roadtest_cdl_number"
                                        readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Road Test Date</label>
                                    <input type="date" class="form-control" name="test_date"
                                        id="reschedule_roadtest_date" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Road Test Time</label>
                                    <input type="time" class="form-control" name="test_time"
                                        id="reschedule_roadtest_time" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Evaluator</label>
                                    <input type="text" class="form-control" name="evaluator"
                                        id="reschedule_roadtest_evaluator" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Test Location</label>
                            <input type="text" class="form-control" name="test_location"
                                id="reschedule_roadtest_location" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vehicle Type</label>
                            <input type="text" class="form-control" name="vehicle_type"
                                id="reschedule_roadtest_vehicle_type" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="reschedule_roadtest_notes"
                                rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DQF View Modal -->
    <div class="modal fade" id="dqfViewModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Driver Qualification File Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="dqfViewBody">
                    <!-- DQF details will be loaded here -->
                    <div id="dqfDocumentsSection">
                        <h6>Documents</h6>
                        <div class="mb-2">
                            <label>CDL:</label> <button class="btn btn-sm btn-primary ms-1"
                                id="dqfViewCdlBtn">View</button> <input type="file" id="dqfUploadCdl"
                                class="form-control form-control-sm d-inline-block"
                                style="width:auto;display:inline-block;max-width:200px;">
                        </div>
                        <div class="mb-2">
                            <label>Medical Cert:</label> <button class="btn btn-sm btn-primary ms-1"
                                id="dqfViewMedicalBtn">View</button> <input type="file" id="dqfUploadMedical"
                                class="form-control form-control-sm d-inline-block"
                                style="width:auto;display:inline-block;max-width:200px;">
                        </div>
                        <div class="mb-2">
                            <label>Drug Test:</label> <button class="btn btn-sm btn-primary ms-1"
                                id="dqfViewDrugBtn">View</button> <input type="file" id="dqfUploadDrug"
                                class="form-control form-control-sm d-inline-block"
                                style="width:auto;display:inline-block;max-width:200px;">
                        </div>
                        <div class="mb-2">
                            <label>Background Check:</label> <button class="btn btn-sm btn-primary ms-1"
                                id="dqfViewBgBtn">View</button> <input type="file" id="dqfUploadBg"
                                class="form-control form-control-sm d-inline-block"
                                style="width:auto;display:inline-block;max-width:200px;">
                        </div>
                        <div class="mb-2">
                            <label>Annual Review:</label> <button class="btn btn-sm btn-primary ms-1"
                                id="dqfViewAnnualBtn">View</button> <input type="file" id="dqfUploadAnnual"
                                class="form-control form-control-sm d-inline-block"
                                style="width:auto;display:inline-block;max-width:200px;">
                        </div>
                    </div>
                    <hr>
                    <div id="dqfAuditLogSection">
                        <h6>Audit Log</h6>
                        <div id="dqfAuditLogList">(Audit log will be loaded here)</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <!-- DQF Update Modal -->
    <div class="modal fade" id="dqfUpdateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Driver Qualification File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="dqfUpdateForm">
                    <div class="modal-body">
                        <input type="hidden" name="application_id" id="dqf_update_application_id">
                        <div class="mb-2">
                            <label class="form-label">CDL Status</label>
                            <select class="form-select" name="cdl_status" id="dqf_update_cdl_status" required>
                                <option value="Valid">Valid</option>
                                <option value="Expired">Expired</option>
                                <option value="Suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">CDL Expiry</label>
                            <input type="date" class="form-control" name="cdl_expiry" id="dqf_update_cdl_expiry">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Medical Cert Status</label>
                            <select class="form-select" name="medical_cert_status" id="dqf_update_medical_cert_status"
                                required>
                                <option value="Valid">Valid</option>
                                <option value="Expired">Expired</option>
                                <option value="Missing">Missing</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Medical Cert Expiry</label>
                            <input type="date" class="form-control" name="medical_expiry"
                                id="dqf_update_medical_expiry">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Drug Test Status</label>
                            <select class="form-select" name="drug_test_status" id="dqf_update_drug_test_status"
                                required>
                                <option value="Current">Current</option>
                                <option value="Expired">Expired</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Background Check Status</label>
                            <select class="form-select" name="background_check_status"
                                id="dqf_update_background_check_status" required>
                                <option value="Complete">Complete</option>
                                <option value="Pending">Pending</option>
                                <option value="Failed">Failed</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Annual Review Status</label>
                            <select class="form-select" name="annual_review_status" id="dqf_update_annual_review_status"
                                required>
                                <option value="Current">Current</option>
                                <option value="Due">Due</option>
                                <option value="Overdue">Overdue</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="dqf_update_notes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            loadHiringStats();
            // Initialize DataTables
            $('#applicationsTable').DataTable({
                "pageLength": 25,
                "order": [
                    [3, "desc"]
                ], // Sort by application date descending
                "responsive": true,
                "ajax": {
                    "url": "api/driver_applications.php?action=list",
                    "dataSrc": function(json) {
                        return json.success ? json.applications : [];
                    }
                },
                "columns": [{
                        "data": null,
                        "render": function(data, type, row) {
                            const initials = (row.first_name.charAt(0) + row.last_name.charAt(0)).toUpperCase();
                            const bgClass = row.status === 'approved' ? 'bg-success' :
                                row.status === 'rejected' ? 'bg-danger' :
                                row.status === 'under_review' ? 'bg-info' : 'bg-primary';

                            return `
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-2">
                                        <div class="avatar-initial rounded-circle ${bgClass}">${initials}</div>
                                    </div>
                                    <div>
                                        <div class="fw-bold">${row.first_name} ${row.last_name}</div>
                                        <small class="text-muted">${row.email}</small>
                                    </div>
                                </div>
                            `;
                        }
                    },
                    {
                        "data": "cdl_number"
                    },
                    {
                        "data": "phone"
                    },
                    {
                        "data": "application_date",
                        "render": function(data) {
                            return new Date(data).toLocaleDateString();
                        }
                    },
                    {
                        "data": null,
                        "render": function(data, type, row) {
                            const badges = [];
                            if (row.cdl_copy_file) badges.push('<span class="badge bg-success">CDL ✓</span>');
                            if (row.medical_cert_file) badges.push('<span class="badge bg-success">Med Cert ✓</span>');
                            if (row.resume_file) badges.push('<span class="badge bg-warning">Resume ✓</span>');
                            return badges.join(' ');
                        }
                    },
                    {
                        "data": "status",
                        "render": function(data) {
                            const statusClasses = {
                                'Pending': 'bg-warning',
                                'Under Review': 'bg-info',
                                'Interviewed': 'bg-primary',
                                'Road Test Scheduled': 'bg-info',
                                'Road Test Completed': 'bg-primary',
                                'Approved': 'bg-success',
                                'Rejected': 'bg-danger',
                                'Hired': 'bg-primary'
                            };
                            return `<span class="badge ${statusClasses[data] || 'bg-secondary'}">${data}</span>`;
                        }
                    },
                    { "data": "created_by_name", "defaultContent": "<span class='text-muted'>N/A</span>" },
                    { "data": "created_by_type", "defaultContent": "<span class='text-muted'>N/A</span>", "render": function(data) { return data ? data.charAt(0).toUpperCase() + data.slice(1) : '<span class=\'text-muted\'>N/A</span>'; } },
                    {
                        "data": null,
                        "render": function(data, type, row) {
                            return `
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-primary" onclick="viewApplication('${row.id}')" title="View Application">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="editApplication('${row.id}')" title="Edit Application">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    ${row.status === 'Road Test Completed' ? `<button class="btn btn-sm btn-success" onclick="approveApplication('${row.id}')" title="Approve Application">
                                        <i class="bi bi-check"></i>
                                    </button>` : `<button class="btn btn-sm btn-success" disabled title="Complete Road Test to Approve">
                                        <i class="bi bi-check"></i>
                                    </button>`}
                                    <button class="btn btn-sm btn-danger" onclick="rejectApplication('${row.id}')" title="Reject Application">
                                        <i class="bi bi-x"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteApplication('${row.id}', '${row.first_name} ${row.last_name}')" title="Delete Application">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            `;
                        }
                    }
                ]
            });

            $('.delete-driver').click(function() {
                const driverName = $(this).data('name');
                const driverId = $(this).data('id');

                $('#delete_driver_name').text(driverName);
                $('#delete_driver_id').val(driverId);
                $('#deleteDriverModal').modal('show');
            });

            $('#applicationForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);

                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.text();
                submitBtn.prop('disabled', true).text('Submitting...');

                console.log('Consent values being sent:', {
                    consent_background: formData.get('consent_background'),
                    consent_drug_test: formData.get('consent_drug_test'),
                    consent_terms: formData.get('consent_terms'),
                    consent_accurate: formData.get('consent_accurate')
                });

                $.ajax({
                    url: 'api/driver_applications.php?action=submit',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Application submitted successfully! Application #: ' + response.application_number, 'success');
                            $('#newApplicationModal').modal('hide');
                            $('#applicationForm')[0].reset();

                            if ($.fn.DataTable.isDataTable('#applicationsTable')) {
                                $('#applicationsTable').DataTable().ajax.reload();
                            }
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error submitting application: ' + error, 'danger');
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).text(originalText);
                    }
                });
            });

            $('#roadTestForm').on('submit', function(e) {
                e.preventDefault();

                const formData = {
                    application_id: $('#roadTestModal').data('application-id'),
                    evaluator_name: $(this).find('input[name="evaluator"]').val(),
                    test_date: $(this).find('input[name="test_date"]').val(),
                    test_time: '10:00:00',
                    braking_score: parseInt($(this).find('input[name="braking_score"]').val()),
                    maneuvering_score: parseInt($(this).find('input[name="maneuvering_score"]').val()),
                    backing_score: parseInt($(this).find('input[name="backing_score"]').val()),
                    traffic_score: parseInt($(this).find('input[name="traffic_score"]').val()),
                    safety_score: parseInt($(this).find('input[name="safety_score"]').val()),
                    result: $(this).find('input[name="test_result"]:checked').val(),
                    evaluation_notes: $(this).find('textarea[name="evaluation_notes"]').val()
                };

                $.ajax({
                    url: 'api/hiring_management.php?action=submit_road_test',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Road test evaluation submitted successfully!', 'success');
                            $('#roadTestModal').modal('hide');
                            $('#roadTestForm')[0].reset();
                            loadRoadTestData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error submitting road test: ' + error, 'danger');
                    }
                });
            });

            // Probation form submission
            $('#probationForm').on('submit', function(e) {
                e.preventDefault();

                const formData = {
                    application_id: $('#probationModal').data('application-id'),
                    evaluation_type: $(this).find('select[name="evaluation_type"]').val(),
                    evaluator_name: $(this).find('input[name="probation_evaluator"]').val(),
                    evaluation_date: new Date().toISOString().split('T')[0],
                    safety_performance_score: parseInt($(this).find('input[name="safety_performance_score"]').val()),
                    job_knowledge_score: parseInt($(this).find('input[name="job_knowledge_score"]').val()),
                    attendance_score: parseInt($(this).find('input[name="attendance_score"]').val()),
                    teamwork_score: parseInt($(this).find('input[name="teamwork_score"]').val()),
                    evaluation_comments: $(this).find('textarea[name="probation_comments"]').val(),
                    recommendation: $(this).find('input[name="probation_recommendation"]:checked').val()
                };

                $.ajax({
                    url: 'api/hiring_management.php?action=submit_probation',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Probation evaluation submitted successfully!', 'success');
                            $('#probationModal').modal('hide');
                            $('#probationForm')[0].reset();
                            loadProbationData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error submitting probation evaluation: ' + error, 'danger');
                    }
                });
            });

            // Orientation form submission
            $('#orientationForm').on('submit', function(e) {
                e.preventDefault();

                const formData = {
                    application_id: $(this).find('select[name="application_id"]').val(),
                    orientation_date: $(this).find('input[name="orientation_date"]').val(),
                    orientation_leader: $(this).find('input[name="orientation_leader"]').val(),
                    logbook_training: false,
                    cargo_securement: false,
                    hours_of_service: false,
                    safety_procedures: false,
                    company_policies: false,
                    equipment_training: false,
                    orientation_notes: ''
                };

                $.ajax({
                    url: 'api/hiring_management.php?action=create_orientation',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Orientation created successfully!', 'success');
                            $('#orientationForm')[0].reset();
                            loadOrientationData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error creating orientation: ' + error, 'danger');
                    }
                });
            });

            // Edit application form submission
            $('#editApplicationForm').on('submit', function(e) {
                e.preventDefault();

                // Create FormData object
                const formData = new FormData(this);

                // Convert consent checkbox values to boolean
                formData.set('consent_background', $('#edit_consent_background').is(':checked') ? '1' : '0');
                formData.set('consent_drug_test', $('#edit_consent_drug_test').is(':checked') ? '1' : '0');
                formData.set('consent_terms', $('#edit_consent_terms').is(':checked') ? '1' : '0');
                formData.set('consent_accurate', $('#edit_consent_accurate').is(':checked') ? '1' : '0');

                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.text();
                submitBtn.prop('disabled', true).text('Updating...');

                // Submit to API
                $.ajax({
                    url: 'api/driver_applications.php?action=update_application',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Application updated successfully!', 'success');
                            $('#editApplicationModal').modal('hide');
                            $('#editApplicationForm')[0].reset();

                            // Refresh the applications table
                            if ($.fn.DataTable.isDataTable('#applicationsTable')) {
                                $('#applicationsTable').DataTable().ajax.reload();
                            }
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error updating application: ' + error, 'danger');
                    },
                    complete: function() {
                        // Reset button state
                        submitBtn.prop('disabled', false).text(originalText);
                    }
                });
            });

            // View application modal button handlers
            $('#approveFromView').on('click', function() {
                const appId = $('#viewApplicationModal').data('application-id');
                if (appId) {
                    approveApplication(appId);
                }
            });

            $('#rejectFromView').on('click', function() {
                const appId = $('#viewApplicationModal').data('application-id');
                if (appId) {
                    rejectApplication(appId);
                }
            });

            $('#deleteFromView').on('click', function() {
                const appId = $('#viewApplicationModal').data('application-id');
                const applicantName = $('#view_first_name').text() + ' ' + $('#view_last_name').text();
                if (appId) {
                    deleteApplication(appId, applicantName);
                }
            });

            $('#editFromView').on('click', function() {
                const appId = $('#viewApplicationModal').data('application-id');
                if (appId) {
                    $('#viewApplicationModal').modal('hide');
                    editApplication(appId);
                }
            });

            $('#hireFromView').on('click', function() {
                const appId = $('#viewApplicationModal').data('application-id');
                if (appId) {
                    hireApplication(appId);
                }
            });

            // Tab change handlers
            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
                const target = $(e.target).attr('data-bs-target');
                switch (target) {
                    case '#applications':
                        if ($.fn.DataTable.isDataTable('#applicationsTable')) {
                            $('#applicationsTable').DataTable().ajax.reload();
                        }
                        break;
                    case '#screening':
                        loadScreeningData();
                        break;
                    case '#road-test':
                        loadRoadTestData();
                        break;
                    case '#orientation':
                        loadOrientationData();
                        loadApprovedDrivers();
                        break;
                    case '#dqf':
                        loadDQFData();
                        break;
                    case '#probation':
                        loadProbationData();
                        break;
                }
            });

            // Probation evaluation form submission
            $('#probationEvaluationForm').on('submit', function(e) {
                e.preventDefault();
                
                const driverId = $('#probationModal').data('driver-id') || $(this).find('input[name="driver_id"]').val();
                const formData = {
                    driver_id: driverId,
                    evaluation_type: $(this).find('select[name="evaluation_type"]').val(),
                    evaluation_date: $(this).find('input[name="evaluation_date"]').val(),
                    safety_performance_score: parseInt($(this).find('input[name="safety_performance_score"]').val()),
                    job_knowledge_score: parseInt($(this).find('input[name="job_knowledge_score"]').val()),
                    attendance_score: parseInt($(this).find('input[name="attendance_score"]').val()),
                    teamwork_score: parseInt($(this).find('input[name="teamwork_score"]').val()),
                    evaluation_comments: $(this).find('textarea[name="evaluation_comments"]').val(),
                    recommendation: $(this).find('select[name="recommendation"]').val()
                };

                $.ajax({
                    url: 'api/hiring_management.php?action=submit_probation',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            showNotification('Probation evaluation submitted successfully!', 'success');
                            $('#probationModal').modal('hide');
                            $('#probationEvaluationForm')[0].reset();
                            loadProbationData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error submitting evaluation: ' + error, 'danger');
                    }
                });
            });

            // Auto-calculate overall rating for probation evaluation
            $('#probationEvaluationForm input[type="number"]').on('input', function() {
                const safety = parseInt($('#probationEvaluationForm input[name="safety_performance_score"]').val()) || 0;
                const jobKnowledge = parseInt($('#probationEvaluationForm input[name="job_knowledge_score"]').val()) || 0;
                const attendance = parseInt($('#probationEvaluationForm input[name="attendance_score"]').val()) || 0;
                const teamwork = parseInt($('#probationEvaluationForm input[name="teamwork_score"]').val()) || 0;
                
                const overall = Math.round((safety + jobKnowledge + attendance + teamwork) / 4);
                $('#probationEvaluationForm input[name="overall_rating"]').val(overall);
            });

            // Load initial data for active tab
            loadScreeningData();
        });

        // Tab-specific data loading functions
        function loadScreeningData() {
            console.log('loadScreeningData called');
            $.ajax({
                url: 'api/hiring_management.php?action=get_screening',
                type: 'GET',
                success: function(response) {
                    console.log('Screening data response:', response);
                    if (response.success) {
                        const screeningList = $('#screeningList');
                        screeningList.empty();

                        console.log('Processing ' + response.applications.length + ' applications');

                        response.applications.forEach(function(app) {
                            console.log('Processing application:', app);
                            // Format interview date if available
                            let interviewInfo = '';
                            if (app.interview_scheduled) {
                                const interviewDate = new Date(app.interview_scheduled);
                                interviewInfo = `<br><small class='text-info'>Interview: ${interviewDate.toLocaleDateString()} at ${interviewDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>`;
                            }

                            let roadTestButton = '';
                            if (app.status === 'Road Test Scheduled') {
                                roadTestButton = `<button class='btn btn-sm btn-secondary me-1' disabled title='Road test already scheduled'>
                                    <i class='bi bi-car-front'></i> Road Test Scheduled
                                </button>`;
                            } else {
                                roadTestButton = `<button class='btn btn-sm btn-success me-1' onclick='event.stopPropagation();scheduleRoadTest("${app.application_id}")' title='Schedule Road Test'>
                                    <i class='bi bi-car-front'></i> Schedule Road Test
                                </button>`;
                            }

                            let interviewButton = '';
                            if (app.status === 'Interviewed') {
                                interviewButton = `<button class='btn btn-sm btn-secondary me-1' disabled title='Already interviewed'>
                                    <i class='bi bi-calendar-check'></i> Already Interviewed
                                </button>`;
                            } else if (app.status === 'Pending' || app.status === 'Under Review') {
                                interviewButton = `<button class='btn btn-sm btn-info me-1' onclick='event.stopPropagation();scheduleInterview("${app.application_id}")' title='Schedule Interview'>
                                    <i class='bi bi-calendar'></i> Schedule Interview
                                </button>`;
                            }

                            const screeningItem = `
                                <div class='list-group-item applicant-item' style='cursor:pointer;' data-app-id='${app.application_id}' onclick='showApplicantStatus("${app.application_id}")'>
                                    <div class='d-flex w-100 justify-content-between'>
                                        <h6 class='mb-1'>${app.first_name} ${app.last_name} - ${app.cdl_number}</h6>
                                        <span class='badge bg-${getStatusBadgeClass(app.status)}'>${app.status}</span>
                                    </div>
                                    <p class='mb-1'>Application submitted: ${new Date(app.application_date).toLocaleDateString()}${interviewInfo}</p>
                                    <div class='mt-2'>
                                        ${interviewButton}
                                        ${roadTestButton}
                                        <button class='btn btn-sm btn-outline-danger remove-applicant-btn' onclick='event.stopPropagation();removeApplicantFromView(this)' title='Remove from view'>
                                            <i class='bi bi-x-circle'></i> Remove
                                        </button>
                                    </div>
                                </div>
                            `;
                            screeningList.append(screeningItem);
                        });

                        // Store the applications list globally for status tracker use
                        window._screeningApplications = response.applications;
                        // Select the first applicant by default
                        if (response.applications.length > 0) {
                            showApplicantStatus(response.applications[0].application_id);
                        }
                    } else {
                        console.error('Screening data error:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Screening data AJAX error:', {
                        xhr,
                        status,
                        error
                    });
                }
            });
        }

        // Show applicant status in the status tracker
        function showApplicantStatus(appId) {
            const apps = window._screeningApplications || [];
            const app = apps.find(a => a.application_id == appId);
            if (!app) return;
            // Build status steps
            const steps = [{
                    label: 'Application Submitted',
                    active: true
                },
                {
                    label: 'Interviewed',
                    active: ['Interviewed', 'Road Test Scheduled', 'Road Test Completed', 'Approved', 'Hired'].includes(app.status)
                },
                {
                    label: 'Road Test',
                    active: ['Road Test Scheduled', 'Road Test Completed', 'Approved', 'Hired'].includes(app.status)
                },
                {
                    label: 'Hired',
                    active: app.status === 'Hired'
                },
                {
                    label: 'Rejected',
                    active: app.status === 'Rejected'
                }
            ];
            let trackerHtml = '';
            steps.forEach((step, idx) => {
                let stepClass = 'status-step';
                if (step.active) stepClass += ' completed';
                if (app.status === step.label) stepClass += ' active';
                trackerHtml += `<div class='${stepClass}'>`;
                trackerHtml += `<div class='status-circle'>${step.active ? '✓' : idx + 1}</div>`;
                trackerHtml += `<div class='status-label'>${step.label}</div>`;
                trackerHtml += `</div>`;
            });
            $('.status-tracker').html(trackerHtml);
        }

        function loadRoadTestData() {
            $.ajax({
                url: 'api/hiring_management.php?action=get_road_tests',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const roadTestList = $('#roadTestList');
                        roadTestList.empty();

                        // 1. Collect completed application IDs
                        const completedIds = new Set();
                        if (response.roadTests && response.roadTests.length > 0) {
                            response.roadTests.forEach(function(roadTest) {
                                if (roadTest.test_date) {
                                    completedIds.add(roadTest.application_id);
                                }
                            });
                        }

                        // 2. When rendering scheduled, skip if in completedIds
                        if (response.scheduled && response.scheduled.length > 0) {
                            response.scheduled.forEach(function(rt) {
                                if (completedIds.has(rt.application_id)) return; // skip if already completed
                                const roadTestItem = `
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">${rt.first_name} ${rt.last_name} - ${rt.cdl_number}</h6>
                                            <span class="badge bg-info">Scheduled</span>
                                        </div>
                                        <p class="mb-1">Date: ${rt.test_date} | Time: ${rt.test_time} | Evaluator: ${rt.evaluator} | Location: ${rt.test_location} | Vehicle: ${rt.vehicle_type}</p>
                                        <div class="mt-2">
                                            <button class="btn btn-sm btn-primary" onclick="conductRoadTest('${rt.application_id}')">Conduct Evaluation</button>
                                            <button class="btn btn-sm btn-secondary" onclick="rescheduleRoadTest('${rt.application_id}')">Reschedule</button>
                                        </div>
                                    </div>
                                `;
                                roadTestList.append(roadTestItem);
                            });
                        }

                        // 3. Render completed cards as usual
                        if (response.roadTests && response.roadTests.length > 0) {
                            response.roadTests.forEach(function(roadTest) {
                                if (!roadTest.test_date) return; // skip if no evaluation
                                const roadTestItem = `
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">${roadTest.first_name} ${roadTest.last_name} - ${roadTest.cdl_number}</h6>
                                            <span class="badge bg-success">Completed</span>
                                        </div>
                                        <p class="mb-1">Date: ${roadTest.test_date} | Time: ${roadTest.test_time} | Evaluator: ${roadTest.evaluator_name || ''}</p>
                                        <div class="mt-2">
                                            <span class="badge bg-secondary">Result: ${roadTest.result || 'N/A'}</span>
                                        </div>
                                    </div>
                                `;
                                roadTestList.append(roadTestItem);
                            });
                        }
                    }
                }
            });
        }

        function loadOrientationData() {
            $.ajax({
                url: 'api/hiring_management.php?action=get_orientation',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const orientationList = $('#orientationList');
                        orientationList.empty();
                        response.orientations.forEach(function(orientation) {
                            const totalSteps = 6;
                            const completedSteps =
                                (orientation.logbook_training ? 1 : 0) +
                                (orientation.cargo_securement ? 1 : 0) +
                                (orientation.hours_of_service ? 1 : 0) +
                                (orientation.safety_procedures ? 1 : 0) +
                                (orientation.company_policies ? 1 : 0) +
                                (orientation.equipment_training ? 1 : 0);
                            const percent = Math.round((completedSteps / totalSteps) * 100);
                            const progressBar = `
                                <div class="progress my-2" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" style="width: ${percent}%" aria-valuenow="${percent}" aria-valuemin="0" aria-valuemax="100">
                                        ${percent}%
                                    </div>
                                </div>
                            `;
                            const orientationItem = `
                                <div class="list-group-item orientation-card" data-orientation-id="${orientation.id}" data-search="${(orientation.first_name + ' ' + orientation.last_name + ' ' + (orientation.orientation_leader || '') + ' ' + (orientation.orientation_notes || '')).toLowerCase()}">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">${orientation.first_name} ${orientation.last_name} - New Hire</h6>
                                        <span class="badge bg-${orientation.completed ? 'success' : 'warning'}">${orientation.completed ? 'Completed' : 'In Progress'}</span>
                                    </div>
                                    <div class="mt-2 orientation-checkboxes">
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="logbook_training" ${orientation.logbook_training ? 'checked' : ''}>
                                            <label class="form-check-label">Logbook Training</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="cargo_securement" ${orientation.cargo_securement ? 'checked' : ''}>
                                            <label class="form-check-label">Cargo Securement</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="hours_of_service" ${orientation.hours_of_service ? 'checked' : ''}>
                                            <label class="form-check-label">Hours of Service</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="safety_procedures" ${orientation.safety_procedures ? 'checked' : ''}>
                                            <label class="form-check-label">Safety Procedures</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="company_policies" ${orientation.company_policies ? 'checked' : ''}>
                                            <label class="form-check-label">Company Policies</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input orientation-checkbox" type="checkbox" data-field="equipment_training" ${orientation.equipment_training ? 'checked' : ''}>
                                            <label class="form-check-label">Equipment Training</label>
                                        </div>
                                        ${progressBar}
                                        <button class="btn btn-primary btn-sm mt-2 save-orientation-btn">Save</button>
                                    </div>
                                    <div class="mt-2">
                                        <label class="form-label">Notes:</label>
                                        <textarea class="form-control orientation-notes" rows="2" placeholder="Enter notes...">${orientation.orientation_notes || ''}</textarea>
                                    </div>
                                </div>
                            `;
                            orientationList.append(orientationItem);
                        });
                        // Real-time progress bar update handler
                        $('.orientation-checkbox').off('change').on('change', function() {
                            const card = $(this).closest('.list-group-item');
                            updateProgressBar(card);
                        });

                        // Save button handler (unchanged)
                        $('.save-orientation-btn').off('click').on('click', function() {
                            const card = $(this).closest('.list-group-item');
                            const orientationId = card.data('orientation-id');
                            const checkboxes = card.find('.orientation-checkbox');
                            const notes = card.find('.orientation-notes').val();
                            const updateData = {
                                id: orientationId,
                                orientation_notes: notes
                            };
                            checkboxes.each(function() {
                                const field = $(this).data('field');
                                updateData[field] = $(this).is(':checked') ? 1 : 0;
                            });
                            $.ajax({
                                url: 'api/hiring_management.php?action=update_orientation',
                                type: 'POST',
                                data: updateData,
                                success: function(response) {
                                    if (response.success) {
                                        showNotification('Orientation progress updated!', 'success');
                                        // Update the progress bar to reflect saved state
                                        updateProgressBar(card);
                                    } else {
                                        showNotification('Error: ' + response.message, 'danger');
                                    }
                                },
                                error: function(xhr, status, error) {
                                    showNotification('Error updating orientation: ' + error, 'danger');
                                }
                            });
                        });
                        // --- Orientation Card Search Bar Logic ---
                        $('#orientationCardSearch').off('input').on('input', function() {
                            const search = $(this).val().toLowerCase();
                            $('.orientation-card').each(function() {
                                const text = $(this).attr('data-search');
                                $(this).toggle(text.indexOf(search) !== -1);
                            });
                        });
                        // --- End Orientation Card Search Bar Logic ---
                    }
                }
            });
        }

        function loadApprovedDrivers() {
            $.ajax({
                url: 'api/driver_applications.php?action=list',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const driverSelect = $('#orientationDriverSelect');
                        driverSelect.empty();
                        driverSelect.append('<option value="">Select Driver</option>');

                        // Get existing orientations to check for duplicates
                        $.ajax({
                            url: 'api/hiring_management.php?action=get_orientation',
                            type: 'GET',
                            success: function(orientationResponse) {
                                if (orientationResponse.success) {
                                    const existingOrientations = orientationResponse.orientations.map(o => o.application_id);
                                    
                                    response.applications.filter(app => app.status === 'Approved').forEach(function(app) {
                                        const hasOrientation = existingOrientations.includes(app.id);
                                        const disabled = hasOrientation ? 'disabled' : '';
                                        const orientationText = hasOrientation ? ' (Has Orientation)' : '';
                                        driverSelect.append(`<option value="${app.id}" data-cdl-expiry="${app.cdl_expiry || ''}" ${disabled}>${app.first_name} ${app.last_name} - ${app.cdl_number}${orientationText}</option>`);
                                    });
                                } else {
                                    // Fallback if orientation data fails to load
                                    response.applications.filter(app => app.status === 'Approved').forEach(function(app) {
                                        driverSelect.append(`<option value="${app.id}" data-cdl-expiry="${app.cdl_expiry || ''}">${app.first_name} ${app.last_name} - ${app.cdl_number}</option>`);
                                    });
                                }
                                
                                // Add change event to populate CDL Expiry when driver is selected
                                driverSelect.off('change').on('change', function() {
                                    const selectedOption = $(this).find('option:selected');
                                    const cdlExpiry = selectedOption.data('cdl-expiry');
                                    $('input[name="cdl_expiry"]').val(cdlExpiry);
                                });
                            },
                            error: function() {
                                // Fallback if orientation data fails to load
                                response.applications.filter(app => app.status === 'Approved').forEach(function(app) {
                                    driverSelect.append(`<option value="${app.id}" data-cdl-expiry="${app.cdl_expiry || ''}">${app.first_name} ${app.last_name} - ${app.cdl_number}</option>`);
                                });
                                
                                // Add change event to populate CDL Expiry when driver is selected
                                driverSelect.off('change').on('change', function() {
                                    const selectedOption = $(this).find('option:selected');
                                    const cdlExpiry = selectedOption.data('cdl-expiry');
                                    $('input[name="cdl_expiry"]').val(cdlExpiry);
                                });
                            }
                        });
                    }
                }
            });
        }

        // Store DQF records globally for viewDQF
        let responseDqfRecords = [];

        function loadDQFData() {
            $.ajax({
                url: 'api/hiring_management.php?action=get_dqf',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        responseDqfRecords = response.dqfRecords;
                        const dqfTable = $('#dqfTable tbody');
                        const dqfReminders = $('#dqfReminders');
                        dqfTable.empty();
                        dqfReminders.empty();

                        response.dqfRecords.forEach(function(dqf) {
                            const cdlOk = dqf.cdl_status === 'Valid';
                            const medOk = dqf.medical_cert_status === 'Valid';
                            const drugOk = dqf.drug_test_status === 'Current';
                            const bgOk = dqf.background_check_status === 'Complete';
                            const annualOk = dqf.annual_review_status === 'Current';
                            const dqfRow = `
                                <tr data-status="${dqf.status}">
                                    <td>${dqf.first_name} ${dqf.last_name}</td>
                                    <td><span class="${cdlOk ? 'text-success' : 'text-danger'}">${cdlOk ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'}</span></td>
                                    <td>${dqf.cdl_expiry || dqf.cdl_expiry_date || ''}</td>
                                    <td><span class="${medOk ? 'text-success' : 'text-danger'}">${medOk ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'}</span></td>
                                    <td>${dqf.medical_expiry || dqf.medical_cert_expiry || ''}</td>
                                    <td><span class="${drugOk ? 'text-success' : 'text-danger'}">${drugOk ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'}</span></td>
                                    <td><span class="${bgOk ? 'text-success' : 'text-danger'}">${bgOk ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'}</span></td>
                                    <td><span class="${annualOk ? 'text-success' : 'text-danger'}">${annualOk ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-x-circle-fill"></i>'}</span></td>
                                    <td>${dqf.status || ''}</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewDQF('${dqf.application_id}')">View</button>
                                        <button class="btn btn-sm btn-warning" onclick="updateDQF('${dqf.application_id}')">Update</button>
                                    </td>
                                </tr>
                            `;
                            dqfTable.append(dqfRow);

                            // Check for upcoming expirations and add reminders
                            const today = new Date();
                            const reminders = [];

                            // Helper function to check expiration and create reminder
                            function checkExpiration(date, type, driverName) {
                                if (!date) return null;
                                const expiryDate = new Date(date);
                                const daysUntilExpiry = Math.ceil((expiryDate - today) / (1000 * 60 * 60 * 24));

                                if (daysUntilExpiry <= 90) {
                                    let alertClass = 'list-group-item-info';
                                    if (daysUntilExpiry <= 30) alertClass = 'list-group-item-warning';
                                    if (daysUntilExpiry <= 7) alertClass = 'list-group-item-danger';

                                    return {
                                        text: `${driverName}'s ${type} expires in ${daysUntilExpiry} days (${date})`,
                                        class: alertClass,
                                        days: daysUntilExpiry
                                    };
                                }
                                return null;
                            }

                            const driverName = `${dqf.first_name} ${dqf.last_name}`;

                            // Check each document type
                            const cdlReminder = checkExpiration(dqf.cdl_expiry || dqf.cdl_expiry_date, 'CDL', driverName);
                            if (cdlReminder) reminders.push(cdlReminder);

                            const medicalReminder = checkExpiration(dqf.medical_expiry || dqf.medical_cert_expiry, 'Medical Certificate', driverName);
                            if (medicalReminder) reminders.push(medicalReminder);

                            // Add reminders to the list
                            reminders.forEach(reminder => {
                                const reminderHtml = `
                                    <div class="list-group-item ${reminder.class} d-flex justify-content-between align-items-center">
                                        <span>${reminder.text}</span>
                                        <button class="btn btn-sm btn-primary" onclick="updateDQF('${dqf.application_id}')">Update</button>
                                    </div>
                                `;
                                dqfReminders.append(reminderHtml);
                            });
                        });

                        // Sort reminders by urgency if there are any
                        const reminderItems = $('#dqfReminders .list-group-item').get();
                        if (reminderItems.length > 0) {
                            reminderItems.sort((a, b) => {
                                const aClass = $(a).hasClass('list-group-item-danger') ? 0 :
                                    $(a).hasClass('list-group-item-warning') ? 1 :
                                    2;
                                const bClass = $(b).hasClass('list-group-item-danger') ? 0 :
                                    $(b).hasClass('list-group-item-warning') ? 1 :
                                    2;
                                return aClass - bClass;
                            });
                            $('#dqfReminders').append(reminderItems);
                        } else {
                            dqfReminders.append('<div class="list-group-item">No upcoming document expirations</div>');
                        }

                        // Search bar filter logic
                        $('#dqfTableSearch').off('input').on('input', function() {
                            const search = $(this).val().toLowerCase();
                            $('#dqfTable tbody tr').each(function() {
                                const rowText = $(this).text().toLowerCase();
                                $(this).toggle(rowText.indexOf(search) !== -1);
                            });
                        });
                        // Status filter logic
                        $('#dqfStatusFilter').off('change').on('change', function() {
                            const status = $(this).val();
                            $('#dqfTable tbody tr').each(function() {
                                const rowStatus = $(this).attr('data-status');
                                if (!status || rowStatus === status) {
                                    $(this).show();
                                } else {
                                    $(this).hide();
                                }
                            });
                        });
                    }
                }
            });
        }

        function loadProbationData() {
            $.ajax({
                url: 'api/hiring_management.php?action=get_probation',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const probationList = $('#probationList');
                        probationList.empty();

                        if (response.probationRecords.length === 0) {
                            probationList.append('<div class="list-group-item text-center text-muted">No hired drivers found for probation tracking</div>');
                            return;
                        }

                        response.probationRecords.forEach(function(probation) {
                            // Use hired_at for the probation start date
                            const hiredAt = probation.hired_at ? new Date(probation.hired_at) : (probation.application_date ? new Date(probation.application_date) : null);
                            let hiredText = 'Unknown';
                            let daysSinceHire = 0;
                            let evaluationStatus = '';
                            let canEvaluate = false;
                            let alertClass = '';
                            let alertMessage = '';

                            if (hiredAt) {
                                hiredText = hiredAt.toLocaleDateString();
                                // Calculate days since hire
                                const today = new Date();
                                const diffTime = today - hiredAt;
                                daysSinceHire = Math.floor(diffTime / (1000 * 60 * 60 * 24));
                                
                                // Determine evaluation status and alerts
                                const lastEvaluation = probation.evaluation_type || '0';
                                const nextEvaluation = getNextEvaluation(lastEvaluation);
                                
                                if (daysSinceHire < 30 && nextEvaluation === '30') {
                                    evaluationStatus = 'Too Early';
                                    alertClass = 'alert-warning';
                                    alertMessage = `Evaluation not due yet. ${30 - daysSinceHire} days until 30-day evaluation.`;
                                } else if (daysSinceHire < 60 && nextEvaluation === '60') {
                                    evaluationStatus = 'Too Early';
                                    alertClass = 'alert-warning';
                                    alertMessage = `Evaluation not due yet. ${60 - daysSinceHire} days until 60-day evaluation.`;
                                } else if (daysSinceHire < 90 && nextEvaluation === '90') {
                                    evaluationStatus = 'Too Early';
                                    alertClass = 'alert-warning';
                                    alertMessage = `Evaluation not due yet. ${90 - daysSinceHire} days until 90-day evaluation.`;
                                } else if (daysSinceHire >= 30 && nextEvaluation === '30') {
                                    evaluationStatus = 'Due';
                                    alertClass = 'alert-danger';
                                    alertMessage = '30-day evaluation is OVERDUE!';
                                    canEvaluate = true;
                                } else if (daysSinceHire >= 60 && nextEvaluation === '60') {
                                    evaluationStatus = 'Due';
                                    alertClass = 'alert-danger';
                                    alertMessage = '60-day evaluation is OVERDUE!';
                                    canEvaluate = true;
                                } else if (daysSinceHire >= 90 && nextEvaluation === '90') {
                                    evaluationStatus = 'Due';
                                    alertClass = 'alert-danger';
                                    alertMessage = '90-day evaluation is OVERDUE!';
                                    canEvaluate = true;
                                } else {
                                    evaluationStatus = 'Ready';
                                    alertClass = 'alert-success';
                                    alertMessage = `${nextEvaluation}-day evaluation is ready to conduct.`;
                                    canEvaluate = true;
                                }
                            }

                            const probationItem = `
                                <div class="list-group-item probation-card" data-search="${(probation.first_name + ' ' + probation.last_name + ' ' + (probation.created_by_name || '') + ' ' + (probation.evaluation_type || '')).toLowerCase()}" data-driver-id="${probation.driver_id}">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">${probation.first_name} ${probation.last_name} - Hired: ${hiredText} (${daysSinceHire} days since hired)</h6>
                                        <span class="badge bg-${evaluationStatus === 'Due' ? 'danger' : evaluationStatus === 'Ready' ? 'success' : 'warning'}">${evaluationStatus}</span>
                                    </div>
                                    <div class="alert ${alertClass} alert-sm mt-2 mb-2">
                                        <i class="bi bi-${evaluationStatus === 'Due' ? 'exclamation-triangle' : evaluationStatus === 'Ready' ? 'check-circle' : 'clock'}"></i>
                                        ${alertMessage}
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <strong>Created by:</strong> ${probation.created_by_name || 'Unknown'} 
                                                <span class="badge bg-secondary ms-1">${probation.created_by_type || 'Unknown'}</span>
                                            </small>
                                        </div>
                                        <div class="col-md-6 text-end">
                                            ${canEvaluate ? 
                                                `<button class="btn btn-sm btn-primary" onclick="conductEvaluation('${probation.driver_id}', '${getNextEvaluation(probation.evaluation_type || '0')}')">Conduct ${getNextEvaluation(probation.evaluation_type || '0')}-Day Evaluation</button>` :
                                                `<button class="btn btn-sm btn-secondary" disabled>Evaluation Not Due Yet</button>`
                                            }
                                            <button class="btn btn-sm btn-info" onclick="viewEvaluationHistory('${probation.driver_id}')">View History</button>
                                        </div>
                                    </div>
                                </div>
                            `;
                            probationList.append(probationItem);
                        });

                        // Add search functionality for probation records
                        $('#probationSearch').off('input').on('input', function() {
                            const search = $(this).val().toLowerCase();
                            $('.probation-card').each(function() {
                                const text = $(this).attr('data-search');
                                $(this).toggle(text.indexOf(search) !== -1);
                            });
                        });
                    } else {
                        $('#probationList').html('<div class="list-group-item text-center text-muted">Error loading probation data</div>');
                    }
                },
                error: function(xhr, status, error) {
                    $('#probationList').html('<div class="list-group-item text-center text-muted">Error loading probation data</div>');
                }
            });
        }

        function getScreeningBadgeClass(status) {
            const statusClasses = {
                'Pending': 'secondary',
                'In Progress': 'warning',
                'Completed': 'success',
                'Failed': 'danger'
            };
            return statusClasses[status] || 'secondary';
        }

        function getNextEvaluation(currentType) {
            const evaluations = ['0', '30', '60', '90'];
            const currentIndex = evaluations.indexOf(currentType.toString());
            return evaluations[currentIndex + 1] || '30';
        }

        function getStatusBadgeClass(status) {
            const statusClasses = {
                'Pending': 'warning',
                'Under Review': 'info',
                'Interviewed': 'primary',
                'Road Test Scheduled': 'info',
                'Road Test Completed': 'primary',
                'Approved': 'success',
                'Rejected': 'danger',
                'Hired': 'primary'
            };
            return statusClasses[status] || 'secondary';
        }

        // Application management functions
        function viewApplication(appId) {
            // Fetch application details from API
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;

                        // Debug: Log consent values
                        console.log('Consent values from API:', {
                            consent_background: app.consent_background,
                            consent_drug_test: app.consent_drug_test,
                            consent_terms: app.consent_terms,
                            consent_accurate: app.consent_accurate
                        });

                        // Populate personal information
                        $('#view_first_name').text(app.first_name);
                        $('#view_last_name').text(app.last_name);
                        $('#view_email').text(app.email);
                        $('#view_phone').text(app.phone);
                        $('#view_dob').text(new Date(app.date_of_birth).toLocaleDateString());

                        // Populate driver information
                        $('#view_cdl_number').text(app.cdl_number);
                        $('#view_cdl_state').text(app.cdl_state);
                        $('#view_cdl_class').text(app.cdl_class);
                        $('#view_medical_expiry').text(new Date(app.medical_expiry).toLocaleDateString());
                        $('#view_cdl_expiry').text(app.cdl_expiry ? new Date(app.cdl_expiry).toLocaleDateString() : '');

                        // Populate application details
                        $('#view_application_number').text(app.application_number);
                        $('#view_status').html(`<span class="badge bg-${getStatusBadgeClass(app.status)}">${app.status}</span>`);
                        $('#view_application_date').text(new Date(app.application_date).toLocaleDateString());
                        $('#view_created_by_name').text(app.created_by_name || 'N/A');
                        $('#view_created_by_type').text(app.created_by_type ? app.created_by_type.charAt(0).toUpperCase() + app.created_by_type.slice(1) : 'N/A');
                        $('#view_notes').text(app.notes || 'No notes available');

                        // Populate documents
                        $('#view_cdl_copy').html(app.cdl_copy_file ?
                            `<a href="${app.cdl_copy_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View CDL</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#view_medical_cert').html(app.medical_cert_file ?
                            `<a href="${app.medical_cert_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Medical Cert</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#view_resume').html(app.resume_file ?
                            `<a href="${app.resume_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Resume</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#view_clearinghouse_file').html(app.clearinghouse_file ?
                            `<a href="${app.clearinghouse_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Clearinghouse</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#view_drug_alcohol_file').html(app.drug_alcohol_file ?
                            `<a href="${app.drug_alcohol_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Drug/Alcohol Test</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#view_employer_responses_file').html(app.employer_responses_file ?
                            `<a href="${app.employer_responses_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Employer Responses</a>` :
                            '<span class="text-muted">Not uploaded</span>');

                        // Populate consent information with more robust checking
                        const consentBackground = parseInt(app.consent_background) === 1 || app.consent_background === true || app.consent_background === '1';
                        const consentDrugTest = parseInt(app.consent_drug_test) === 1 || app.consent_drug_test === true || app.consent_drug_test === '1';
                        const consentTerms = parseInt(app.consent_terms) === 1 || app.consent_terms === true || app.consent_terms === '1';
                        const consentAccurate = parseInt(app.consent_accurate) === 1 || app.consent_accurate === true || app.consent_accurate === '1';

                        $('#view_consent_background').removeClass('bi-check-circle-fill bi-x-circle-fill text-success text-danger')
                            .addClass(consentBackground ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger');
                        $('#view_consent_drug_test').removeClass('bi-check-circle-fill bi-x-circle-fill text-success text-danger')
                            .addClass(consentDrugTest ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger');
                        $('#view_consent_terms').removeClass('bi-check-circle-fill bi-x-circle-fill text-success text-danger')
                            .addClass(consentTerms ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger');
                        $('#view_consent_accurate').removeClass('bi-check-circle-fill bi-x-circle-fill text-success text-danger')
                            .addClass(consentAccurate ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger');

                        // Store application ID for approve/reject buttons
                        $('#viewApplicationModal').data('application-id', appId);

                        // Show/hide buttons based on current status
                        const currentStatus = app.status;
                        
                        // Show "Mark as Hired" button only for Approved drivers
                        if (currentStatus === 'Approved') {
                            $('#hireFromView').show();
                        } else {
                            $('#hireFromView').hide();
                        }
                        
                        // Show "Approve" button only for drivers who haven't been approved yet
                        if (['Pending', 'Under Review', 'Interviewed', 'Road Test Completed'].includes(currentStatus)) {
                            $('#approveFromView').show();
                        } else {
                            $('#approveFromView').hide();
                        }
                        
                        // Show "Reject" button for all non-rejected, non-hired drivers
                        if (!['Rejected', 'Hired'].includes(currentStatus)) {
                            $('#rejectFromView').show();
                        } else {
                            $('#rejectFromView').hide();
                        }

                        // Show the modal
                        $('#viewApplicationModal').modal('show');
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        function approveApplication(appId) {
            if (confirm('Are you sure you want to approve this application?')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Approved',
                        notes: 'Application approved by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Application approved successfully!', 'success');
                            $('#applicationsTable').DataTable().ajax.reload();
                            $('#viewApplicationModal').modal('hide');
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error updating application: ' + error, 'danger');
                    }
                });
            }
        }

        function rejectApplication(appId) {
            const reason = prompt('Please provide a reason for rejection:');
            if (reason !== null) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Rejected',
                        notes: 'Rejected: ' + reason
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Application rejected successfully!', 'success');
                            $('#applicationsTable').DataTable().ajax.reload();
                            $('#viewApplicationModal').modal('hide');
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error updating application: ' + error, 'danger');
                    }
                });
            }
        }

        function hireApplication(appId) {
            if (confirm('Are you sure you want to mark this driver as HIRED?\n\nThis will:\n• Update status to "Hired"\n• Set the hired_at date to current date/time\n• Move the driver to active status')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Hired',
                        notes: 'Driver marked as hired by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Driver marked as HIRED successfully!', 'success');
                            $('#applicationsTable').DataTable().ajax.reload();
                            $('#viewApplicationModal').modal('hide');
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error updating application: ' + error, 'danger');
                    }
                });
            }
        }

        function deleteApplication(appId, applicantName) {
            if (confirm(`Are you sure you want to delete the application for ${applicantName}?\n\nThis action will:\n• Delete the application record\n• Remove all associated files (CDL, Medical Cert, Resume)\n• Delete all related records (screening, road tests, etc.)\n\nThis action cannot be undone.`)) {
                $.ajax({
                    url: 'api/driver_applications.php?action=delete_application',
                    type: 'POST',
                    data: {
                        application_id: appId
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Application deleted successfully!', 'success');
                            $('#applicationsTable').DataTable().ajax.reload();
                            $('#viewApplicationModal').modal('hide');
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error deleting application: ' + error, 'danger');
                    }
                });
            }
        }

        // Screening functions
        function scheduleInterview(appId) {
            console.log('scheduleInterview called with appId:', appId);

            // Fetch application details from API
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
                type: 'GET',
                success: function(response) {
                    console.log('API response for application:', response);
                    if (response.success) {
                        const app = response.application;
                        console.log('Application data:', app);

                        // Populate applicant summary
                        $('#interview_applicant_name').text((app.first_name || '') + ' ' + (app.last_name || ''));
                        $('#interview_applicant_email').text(app.email || 'N/A');
                        $('#interview_applicant_phone').text(app.phone || 'N/A');
                        $('#interview_applicant_cdl').text(app.cdl_number || 'N/A');
                        $('#interview_applicant_number').text(app.application_number || 'N/A');
                        $('#interview_applicant_status').text(app.status || 'Pending');

                        // Set application ID
                        $('#interview_application_id').val(app.id);
                        console.log('Set interview_application_id to:', app.id);

                        // Set default interview date (tomorrow)
                        const tomorrow = new Date();
                        tomorrow.setDate(tomorrow.getDate() + 1);
                        $('#interview_date').val(tomorrow.toISOString().split('T')[0]);

                        // Set default time (10:00 AM)
                        $('#interview_time').val('10:00');

                        // Show the interview modal
                        $('#interviewModal').modal('show');
                        if (app.status === 'Interviewed') {
                            $('#confirmInterviewBtn').show();
                            $('#markAsCompletedBtn').hide();
                        } else if (app.status === 'Under Review') {
                            $('#confirmInterviewBtn').hide();
                            $('#markAsCompletedBtn').show();
                        } else {
                            $('#confirmInterviewBtn').hide();
                            $('#markAsCompletedBtn').hide();
                        }
                    } else {
                        console.error('API Error:', response.message);
                        showNotification('Error loading application: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', {
                        xhr,
                        status,
                        error
                    });
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        function requestDocuments(appId) {
            // In a real application, this would send document request
            alert('Document request sent for: ' + appId);
        }

        function scheduleRoadTest(appId) {
            // Fetch application details from API
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;
                        // Only allow scheduling if interview is completed (status is Interviewed or beyond)
                        const allowedStatuses = ['Interviewed', 'Road Test Scheduled', 'Road Test Completed', 'Approved', 'Hired'];
                        if (!allowedStatuses.includes(app.status)) {
                            showNotification('You cannot schedule a road test until the interview is completed.', 'warning');
                            return;
                        }
                        // Populate modal fields
                        $('#schedule_roadtest_application_id').val(app.id);
                        $('#schedule_roadtest_driver_name').val(app.first_name + ' ' + app.last_name);
                        $('#schedule_roadtest_cdl_number').val(app.cdl_number);
                        // Set default date/time (tomorrow, 10:00)
                        const tomorrow = new Date();
                        tomorrow.setDate(tomorrow.getDate() + 1);
                        $('#schedule_roadtest_date').val(tomorrow.toISOString().split('T')[0]);
                        $('#schedule_roadtest_time').val('10:00');
                        $('#schedule_roadtest_evaluator').val('');
                        $('#schedule_roadtest_notes').val('');
                        // Show modal
                        $('#scheduleRoadTestModal').modal('show');
                    } else {
                        showNotification('Error loading application: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        function requestDrugTest(appId) {
            // In a real application, this would initiate drug test request
            alert('Drug test requested for: ' + appId);
        }

        // Road test functions
        function conductRoadTest(testId) {
            // Fetch application details for the road test
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + testId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;

                        // Populate road test modal with driver information
                        $('#roadTestModal input[name="driver_name"]').val(app.first_name + ' ' + app.last_name);
                        $('#roadTestModal input[name="driver_cdl"]').val(app.cdl_number);
                        $('#roadTestModal input[name="test_date"]').val(new Date().toISOString().split('T')[0]);

                        // Store application ID for form submission
                        $('#roadTestModal').data('application-id', testId);

                        $('#roadTestModal').modal('show');
                    } else {
                        showNotification('Error loading application: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        function rescheduleRoadTest(appId) {
            // Fetch scheduled road test details
            $.ajax({
                url: 'api/hiring_management.php?action=get_road_tests',
                type: 'GET',
                success: function(response) {
                    if (response.success && response.scheduled) {
                        const sched = response.scheduled.find(rt => rt.application_id == appId);
                        if (!sched) {
                            showNotification('Scheduled road test not found.', 'danger');
                            return;
                        }
                        $('#reschedule_roadtest_id').val(sched.id);
                        $('#reschedule_roadtest_driver_name').val(sched.first_name + ' ' + sched.last_name);
                        $('#reschedule_roadtest_cdl_number').val(sched.cdl_number);
                        $('#reschedule_roadtest_date').val(sched.test_date);
                        $('#reschedule_roadtest_time').val(sched.test_time);
                        $('#reschedule_roadtest_evaluator').val(sched.evaluator);
                        $('#reschedule_roadtest_location').val(sched.test_location);
                        $('#reschedule_roadtest_vehicle_type').val(sched.vehicle_type);
                        $('#reschedule_roadtest_notes').val(sched.notes);
                        $('#rescheduleRoadTestModal').modal('show');
                    } else {
                        showNotification('Error loading scheduled road test.', 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading scheduled road test: ' + error, 'danger');
                }
            });
        }

        // DQF functions
        function viewDQF(applicationId) {
            // Find the DQF record in the loaded data
            const dqf = responseDqfRecords && responseDqfRecords.find ? responseDqfRecords.find(r => r.application_id == applicationId) : null;
            if (!dqf) {
                showNotification('DQF record not found for this application.', 'danger');
                return;
            }
            const icon = (ok) => ok ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle-fill text-danger"></i>';
            const html = `
                <div><strong>Driver:</strong> ${dqf.first_name} ${dqf.last_name}</div>
                <div><strong>CDL Number:</strong> ${dqf.cdl_number}</div>
                <div><strong>Medical Cert Expiry:</strong> ${dqf.medical_expiry || ''}</div>
                <hr>
                <div><strong>CDL:</strong> ${icon(dqf.cdl_status === 'Valid')}</div>
                <div><strong>Medical Cert:</strong> ${icon(dqf.medical_cert_status === 'Valid')}</div>
                <div><strong>Drug Test:</strong> ${icon(dqf.drug_test_status === 'Current')}</div>
                <div><strong>Background Check:</strong> ${icon(dqf.background_check_status === 'Complete')}</div>
                <div><strong>Annual Review:</strong> ${icon(dqf.annual_review_status === 'Current')}</div>
                <div><strong>Notes:</strong> ${dqf.notes || ''}</div>
            `;
            $('#dqfViewBody').html(html);
            $('#dqfViewModal').modal('show');
        }

        function updateDQF(applicationId) {
            // Find the DQF record in the loaded data
            const dqf = responseDqfRecords && responseDqfRecords.find ? responseDqfRecords.find(r => r.application_id == applicationId) : null;
            if (!dqf) {
                showNotification('DQF record not found for this application.', 'danger');
                return;
            }
            // Fill modal fields
            $('#dqf_update_application_id').val(applicationId);
            $('#dqf_update_cdl_status').val(dqf.cdl_status || 'Valid');
            $('#dqf_update_cdl_expiry').val(dqf.cdl_expiry || dqf.cdl_expiry_date || '');
            $('#dqf_update_medical_cert_status').val(dqf.medical_cert_status || 'Valid');
            $('#dqf_update_medical_expiry').val(dqf.medical_expiry || dqf.medical_cert_expiry || '');
            $('#dqf_update_drug_test_status').val(dqf.drug_test_status || 'Current');
            $('#dqf_update_background_check_status').val(dqf.background_check_status || 'Complete');
            $('#dqf_update_annual_review_status').val(dqf.annual_review_status || 'Current');
            $('#dqf_update_notes').val(dqf.notes || '');
            // Show modal
            $('#dqfUpdateModal').modal('show');
        }

        // Probation functions
        function conductEvaluation(probationId, dayType) {
            // Fetch application details for the probation evaluation
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + probationId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;

                        // Populate probation modal with driver information
                        $('#probationModal input[name="probation_driver_name"]').val(app.first_name + ' ' + app.last_name);
                        $('#probationModal input[name="hire_date"]').val(new Date(app.application_date).toISOString().split('T')[0]);
                        $('#probationModal select[name="evaluation_type"]').val(dayType);

                        // Store application ID for form submission
                        $('#probationModal').data('application-id', probationId);

                        $('#probationModal').modal('show');
                    } else {
                        showNotification('Error loading application: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        function conductEvaluation(driverId, evaluationType) {
            // Check if evaluation already exists for this driver and type
            $.ajax({
                url: 'api/hiring_management.php?action=get_evaluation_history&driver_id=' + driverId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const existingEvaluation = response.evaluations.find(e => e.evaluation_type == evaluationType);
                        if (existingEvaluation) {
                            showNotification('A ' + evaluationType + '-day evaluation already exists for this driver. You can view it in the history.', 'warning');
                            return;
                        }
                        
                        // Get driver information from probation data instead of separate API call
                        $.ajax({
                            url: 'api/hiring_management.php?action=get_probation',
                            type: 'GET',
                            success: function(response) {
                                if (response.success) {
                                    const driver = response.probationRecords.find(d => d.driver_id == driverId);
                                    if (driver) {
                                        // Check if evaluation is due
                                        const hiredAt = driver.hired_at ? new Date(driver.hired_at) : null;
                                        if (hiredAt) {
                                            const today = new Date();
                                            const daysSinceHire = Math.floor((today - hiredAt) / (1000 * 60 * 60 * 24));
                                            const requiredDays = parseInt(evaluationType);
                                            
                                            if (daysSinceHire < requiredDays) {
                                                const remainingDays = requiredDays - daysSinceHire;
                                                showNotification(`Warning: ${evaluationType}-day evaluation is not due yet. ${remainingDays} days remaining.`, 'warning');
                                                return;
                                            }
                                        }

                                        // Populate probation modal with driver information
                                        $('#probationModal input[name="probation_driver_name"]').val(driver.first_name + ' ' + driver.last_name);
                                        $('#probationModal input[name="hire_date"]').val(driver.hired_at ? new Date(driver.hired_at).toISOString().split('T')[0] : '');
                                        $('#probationModal select[name="evaluation_type"]').val(evaluationType);
                                        $('#probationModal input[name="evaluation_date"]').val(new Date().toISOString().split('T')[0]);
                                        $('#probationModal input[name="driver_id"]').val(driverId);

                                        // Store driver ID for form submission
                                        $('#probationModal').data('driver-id', driverId);

                                        $('#probationModal').modal('show');
                                    } else {
                                        showNotification('Driver not found in probation data', 'danger');
                                    }
                                } else {
                                    showNotification('Error loading probation data: ' + response.message, 'danger');
                                }
                            },
                            error: function(xhr, status, error) {
                                showNotification('Error loading probation data: ' + error, 'danger');
                            }
                        });
                    } else {
                        showNotification('Error checking evaluation history: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error checking evaluation history: ' + error, 'danger');
                }
            });
        }

        function viewEvaluationHistory(driverId) {
            // Fetch evaluation history from API
            $.ajax({
                url: 'api/hiring_management.php?action=get_evaluation_history&driver_id=' + driverId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const historyBody = $('#evaluationHistoryBody');
                        historyBody.empty();
                        
                        if (response.evaluations.length === 0) {
                            historyBody.html('<div class="text-center text-muted">No evaluation history found for this driver.</div>');
                        } else {
                            response.evaluations.forEach(function(evaluation) {
                                const evaluationDate = new Date(evaluation.evaluation_date).toLocaleDateString();
                                const overallRating = evaluation.overall_rating || 'N/A';
                                const recommendation = evaluation.recommendation || 'N/A';
                                
                                const historyItem = `
                                    <div class="card mb-3">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">${evaluation.evaluation_type}-Day Evaluation</h6>
                                            <span class="badge bg-${getRecommendationBadgeClass(recommendation)}">${recommendation}</span>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <p><strong>Date:</strong> ${evaluationDate}</p>
                                                    <p><strong>Evaluator:</strong> ${evaluation.evaluator || 'Unknown'}</p>
                                                    <p><strong>Overall Rating:</strong> ${overallRating}/10</p>
                                                </div>
                                                <div class="col-md-6">
                                                    <p><strong>Safety Performance:</strong> ${evaluation.safety_performance_score}/10</p>
                                                    <p><strong>Job Knowledge:</strong> ${evaluation.job_knowledge_score}/10</p>
                                                    <p><strong>Attendance:</strong> ${evaluation.attendance_score}/10</p>
                                                    <p><strong>Teamwork:</strong> ${evaluation.teamwork_score}/10</p>
                                                </div>
                                            </div>
                                            ${evaluation.evaluation_comments ? `<p><strong>Comments:</strong> ${evaluation.evaluation_comments}</p>` : ''}
                                        </div>
                                    </div>
                                `;
                                historyBody.append(historyItem);
                            });
                        }
                        
                        $('#evaluationHistoryModal').modal('show');
                    } else {
                        showNotification('Error loading evaluation history: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading evaluation history: ' + error, 'danger');
                }
            });
        }

        function getRecommendationBadgeClass(recommendation) {
            const classes = {
                'continue': 'success',
                'extend': 'warning',
                'terminate': 'danger'
            };
            return classes[recommendation] || 'secondary';
        }

        // Utility functions
        function showNotification(message, type = 'success') {
            // Remove any existing notification
            $('#stickyNotification').remove();
            const alertType = type === 'danger' ? 'alert-danger' : (type === 'warning' ? 'alert-warning' : (type === 'info' ? 'alert-info' : 'alert-success'));
            const notification = `
                <div id="stickyNotification" class="alert ${alertType} alert-dismissible fade show position-fixed bottom-0 end-0 mb-4 me-4" style="z-index: 2000; min-width: 350px; max-width: 90vw; box-shadow: 0 4px 16px rgba(0,0,0,0.15);">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            $('body').append(notification);
        }

        function updateProgressBar(card) {
            const checkboxes = card.find('.orientation-checkbox');
            const totalSteps = 6;
            let completedSteps = 0;
            
            checkboxes.each(function() {
                if ($(this).is(':checked')) {
                    completedSteps++;
                }
            });
            
            const percent = Math.round((completedSteps / totalSteps) * 100);
            
            // Update the progress bar
            const progressBar = card.find('.progress-bar');
            progressBar.css('width', percent + '%');
            progressBar.attr('aria-valuenow', percent);
            progressBar.text(percent + '%');
            
            // Update progress bar color based on completion
            progressBar.removeClass('bg-success bg-warning bg-info');
            if (percent === 100) {
                progressBar.addClass('bg-success');
            } else if (percent >= 50) {
                progressBar.addClass('bg-info');
            } else {
                progressBar.addClass('bg-warning');
            }
        }

        // Auto-calculate overall rating for probation evaluation
        function calculateOverallRating() {
            const scores = [
                parseInt($('input[name="safety_performance_score"]').val()) || 0,
                parseInt($('input[name="job_knowledge_score"]').val()) || 0,
                parseInt($('input[name="attendance_score"]').val()) || 0,
                parseInt($('input[name="teamwork_score"]').val()) || 0
            ];

            const average = scores.reduce((a, b) => a + b, 0) / scores.length;
            $('input[name="overall_rating"]').val(Math.round(average));
        }

        // Auto-calculate road test score
        function calculateRoadTestScore() {
            const scores = [
                parseInt($('input[name="braking_score"]').val()) || 0,
                parseInt($('input[name="maneuvering_score"]').val()) || 0,
                parseInt($('input[name="backing_score"]').val()) || 0,
                parseInt($('input[name="traffic_score"]').val()) || 0,
                parseInt($('input[name="safety_score"]').val()) || 0
            ];

            const total = scores.reduce((a, b) => a + b, 0);
            const average = total / scores.length;

            // Update result based on average score
            if (average >= 8) {
                $('#test_pass').prop('checked', true);
            } else if (average >= 6) {
                $('#test_conditional').prop('checked', true);
            } else {
                $('#test_fail').prop('checked', true);
            }
        }

        // Add event listeners for score calculations
        $(document).on('input', 'input[name="safety_performance_score"], input[name="job_knowledge_score"], input[name="attendance_score"], input[name="teamwork_score"]', function() {
            calculateOverallRating();
        });

        $(document).on('input', 'input[name="braking_score"], input[name="maneuvering_score"], input[name="backing_score"], input[name="traffic_score"], input[name="safety_score"]', function() {
            calculateRoadTestScore();
        });

        // Tab switching with smooth transitions
        $('.nav-tabs .nav-link').on('click', function() {
            $('.tab-pane').removeClass('show active');
            $($(this).attr('data-bs-target')).addClass('show active');
        });

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        function editApplication(appId) {
            // Fetch application details from API
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;

                        // Debug: Log all application data
                        console.log('Application data for editing:', app);

                        // Populate summary section
                        $('#edit_summary_name').text((app.first_name || '') + ' ' + (app.last_name || ''));
                        $('#edit_summary_email').text(app.email || 'N/A');
                        $('#edit_summary_phone').text(app.phone || 'N/A');
                        $('#edit_summary_cdl').text(app.cdl_number || 'N/A');
                        $('#edit_summary_status').text(app.status || 'Pending');
                        $('#edit_summary_app_number').text(app.application_number || 'N/A');

                        // Populate edit form with application data
                        $('#edit_application_id').val(app.id);
                        $('#edit_first_name').val(app.first_name || '');
                        $('#edit_last_name').val(app.last_name || '');
                        $('#edit_email').val(app.email || '');
                        $('#edit_phone').val(app.phone || '');
                        $('#edit_dob').val(app.date_of_birth || '');
                        $('#edit_cdl_number').val(app.cdl_number || '');
                        $('#edit_cdl_expiry').val(app.cdl_expiry || '');
                        $('#edit_cdl_state').val(app.cdl_state || '');
                        $('#edit_cdl_class').val(app.cdl_class || '');
                        $('#edit_medical_expiry').val(app.medical_expiry || '');
                        $('#edit_application_number').val(app.application_number || '');
                        $('#edit_status').val(app.status || 'Pending');
                        $('#edit_notes').val(app.notes || '');
                        $('#edit_created_at').val(app.created_at ? new Date(app.created_at).toLocaleString() : '');

                        // Populate document display fields
                        $('#edit_cdl_copy_display').html(app.cdl_copy_file ?
                            `<a href="${app.cdl_copy_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View CDL</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#edit_medical_cert_display').html(app.medical_cert_file ?
                            `<a href="${app.medical_cert_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Medical Cert</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#edit_resume_display').html(app.resume_file ?
                            `<a href="${app.resume_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Resume</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#edit_clearinghouse_file_display').html(app.clearinghouse_file ?
                            `<a href="${app.clearinghouse_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Clearinghouse</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#edit_drug_alcohol_file_display').html(app.drug_alcohol_file ?
                            `<a href="${app.drug_alcohol_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Drug/Alcohol Test</a>` :
                            '<span class="text-muted">Not uploaded</span>');
                        $('#edit_employer_responses_file_display').html(app.employer_responses_file ?
                            `<a href="${app.employer_responses_file}" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-file-earmark-text"></i> View Employer Responses</a>` :
                            '<span class="text-muted">Not uploaded</span>');

                        // Set consent checkboxes with fallback values
                        $('#edit_consent_background').prop('checked',
                            parseInt(app.consent_background) === 1 ||
                            app.consent_background === true ||
                            app.consent_background === '1' ||
                            false
                        );
                        $('#edit_consent_drug_test').prop('checked',
                            parseInt(app.consent_drug_test) === 1 ||
                            app.consent_drug_test === true ||
                            app.consent_drug_test === '1' ||
                            false
                        );
                        $('#edit_consent_terms').prop('checked',
                            parseInt(app.consent_terms) === 1 ||
                            app.consent_terms === true ||
                            app.consent_terms === '1' ||
                            false
                        );
                        $('#edit_consent_accurate').prop('checked',
                            parseInt(app.consent_accurate) === 1 ||
                            app.consent_accurate === true ||
                            app.consent_accurate === '1' ||
                            false
                        );

                        // Show additional information in console for debugging
                        console.log('Populated form fields:', {
                            id: app.id,
                            name: app.first_name + ' ' + app.last_name,
                            email: app.email,
                            phone: app.phone,
                            cdl: app.cdl_number,
                            status: app.status,
                            application_number: app.application_number,
                            created_at: app.created_at,
                            updated_at: app.updated_at
                        });

                        // Show the edit modal
                        $('#editApplicationModal').modal('show');
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                    console.error('AJAX Error:', {
                        xhr,
                        status,
                        error
                    });
                }
            });
        }

        // Test function to debug data fetching
        // function testFetchApplication(appId) {
        //     console.log('Testing fetch for application ID:', appId);
        //     $.ajax({
        //         url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
        //         type: 'GET',
        //         success: function (response) {
        //             console.log('API Response:', response);
        //             if (response.success) {
        //                 console.log('Application Data:', response.application);
        //                 console.log('Available fields:', Object.keys(response.application));
        //             } else {
        //                 console.error('API Error:', response.message);
        //             }
        //         },
        //         error: function (xhr, status, error) {
        //             console.error('AJAX Error:', { xhr, status, error });
        //         }
        //     });
        // }

        // Interview form submission
        $('#interviewForm').on('submit', function(e) {
            e.preventDefault();
            const formData = $(this).serialize();
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.text();
            submitBtn.prop('disabled', true).text('Scheduling...');
            $.ajax({
                url: 'api/hiring_management.php?action=schedule_interview',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showNotification('Interview scheduled successfully!', 'success');
                        $('#interviewModal').modal('hide');
                        $('#interviewForm')[0].reset();
                        loadScreeningData();
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error scheduling interview: ' + error, 'danger');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });

        function viewInterviewDetails(appId) {
            // Fetch application and screening details from API
            $.ajax({
                url: 'api/driver_applications.php?action=get_application&application_id=' + appId,
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        const app = response.application;
                        // Fetch screening details
                        $.ajax({
                            url: 'api/hiring_management.php?action=get_screening',
                            type: 'GET',
                            success: function(screeningResponse) {
                                if (screeningResponse.success) {
                                    const screeningRecord = screeningResponse.applications.find(s => s.application_id == appId);
                                    if (screeningRecord && screeningRecord.interview_scheduled) {
                                        const interviewDate = new Date(screeningRecord.interview_scheduled);
                                        const isCompleted = screeningRecord.interview_completed;
                                        // Populate modal fields
                                        $('#interview_applicant_name').text((app.first_name || '') + ' ' + (app.last_name || ''));
                                        $('#interview_applicant_email').text(app.email || 'N/A');
                                        $('#interview_applicant_phone').text(app.phone || 'N/A');
                                        $('#interview_applicant_cdl').text(app.cdl_number || 'N/A');
                                        $('#interview_applicant_number').text(app.application_number || 'N/A');
                                        $('#interview_applicant_status').text(app.status || 'Pending');
                                        $('#interview_application_id').val(app.id);
                                        // Set interview details
                                        $('#interview_date').val(interviewDate.toISOString().split('T')[0]);
                                        $('#interview_time').val(interviewDate.toTimeString().slice(0, 5));
                                        $('#interview_type').val(screeningRecord.interview_type || '');
                                        $('#interviewer').val(screeningRecord.interviewer || '');
                                        $('#internal_admin_notes').val(screeningRecord.internal_admin_notes || '');
                                        // Disable fields if completed
                                        $('#interviewForm input, #interviewForm select, #interviewForm textarea').prop('disabled', isCompleted);
                                        // Show/hide Mark as Completed button
                                        if (!isCompleted && $('#markInterviewCompleted').length === 0) {
                                            $('<button type="button" class="btn btn-success" id="markInterviewCompleted">Mark as Completed</button>')
                                                .insertBefore($('#interviewModal .modal-footer .btn-secondary'));
                                            $('#markInterviewCompleted').off('click').on('click', function() {
                                                // Show completion fields, disable rest of form
                                                $('#interviewCompletionFields').show();
                                                $('#interviewForm input, #interviewForm select, #interviewForm textarea').not('#interview_result, #interview_completion_notes').prop('disabled', true);
                                                $('#markInterviewCompleted').hide();
                                            });
                                            // Save completion handler
                                            $('#saveInterviewCompletion').off('click').on('click', function() {
                                                const result = $('#interview_result').val();
                                                const notes = $('#interview_completion_notes').val();
                                                $.ajax({
                                                    url: 'api/hiring_management.php?action=complete_interview',
                                                    type: 'POST',
                                                    data: {
                                                        application_id: appId,
                                                        interview_result: result,
                                                        interview_notes: notes
                                                    },
                                                    success: function(response) {
                                                        if (response.success) {
                                                            showNotification('Interview marked as completed successfully!', 'success');
                                                            $('#interviewModal').modal('hide');
                                                            loadScreeningData();
                                                        } else {
                                                            showNotification('Error: ' + response.message, 'danger');
                                                        }
                                                    },
                                                    error: function(xhr, status, error) {
                                                        showNotification('Error completing interview: ' + error, 'danger');
                                                    }
                                                });
                                            });
                                        } else if (isCompleted) {
                                            $('#markInterviewCompleted').remove();
                                        }
                                        // Show the modal
                                        $('#interviewModal').modal('show');
                                    } else {
                                        showNotification('No interview scheduled for this applicant', 'warning');
                                    }
                                } else {
                                    showNotification('Error loading screening data: ' + screeningResponse.message, 'danger');
                                }
                            },
                            error: function(xhr, status, error) {
                                showNotification('Error loading screening data: ' + error, 'danger');
                            }
                        });
                    } else {
                        showNotification('Error loading application: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error loading application: ' + error, 'danger');
                }
            });
        }

        // Handle schedule road test form submission
        $('#scheduleRoadTestForm').on('submit', function(e) {
            e.preventDefault();
            const formData = {
                application_id: $('#schedule_roadtest_application_id').val(),
                test_date: $('#schedule_roadtest_date').val(),
                test_time: $('#schedule_roadtest_time').val(),
                evaluator: $('#schedule_roadtest_evaluator').val(),
                test_location: $('#schedule_roadtest_location').val(),
                vehicle_type: $('#schedule_roadtest_vehicle_type').val(),
                notes: $('#schedule_roadtest_notes').val()
            };
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.text();
            submitBtn.prop('disabled', true).text('Scheduling...');
            $.ajax({
                url: 'api/hiring_management.php?action=schedule_road_test',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showNotification('Road test scheduled successfully!', 'success');
                        $('#scheduleRoadTestModal').modal('hide');
                        $('#scheduleRoadTestForm')[0].reset();
                        loadRoadTestData();
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error scheduling road test: ' + error, 'danger');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });

        // Handle reschedule road test form submission
        $('#rescheduleRoadTestForm').on('submit', function(e) {
            e.preventDefault();
            const formData = {
                id: $('#reschedule_roadtest_id').val(),
                test_date: $('#reschedule_roadtest_date').val(),
                test_time: $('#reschedule_roadtest_time').val(),
                evaluator: $('#reschedule_roadtest_evaluator').val(),
                test_location: $('#reschedule_roadtest_location').val(),
                vehicle_type: $('#reschedule_roadtest_vehicle_type').val(),
                notes: $('#reschedule_roadtest_notes').val()
            };
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.text();
            submitBtn.prop('disabled', true).text('Saving...');
            $.ajax({
                url: 'api/hiring_management.php?action=reschedule_road_test',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showNotification('Road test rescheduled successfully!', 'success');
                        $('#rescheduleRoadTestModal').modal('hide');
                        $('#rescheduleRoadTestForm')[0].reset();
                        loadRoadTestData();
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error rescheduling road test: ' + error, 'danger');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });

        $('#dqfUpdateForm').on('submit', function(e) {
            e.preventDefault();
            const formData = {
                application_id: $('#dqf_update_application_id').val(),
                cdl_status: $('#dqf_update_cdl_status').val(),
                cdl_expiry: $('#dqf_update_cdl_expiry').val(),
                medical_cert_status: $('#dqf_update_medical_cert_status').val(),
                medical_expiry: $('#dqf_update_medical_expiry').val(),
                drug_test_status: $('#dqf_update_drug_test_status').val(),
                background_check_status: $('#dqf_update_background_check_status').val(),
                annual_review_status: $('#dqf_update_annual_review_status').val(),
                notes: $('#dqf_update_notes').val()
            };
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.text();
            submitBtn.prop('disabled', true).text('Saving...');
            $.ajax({
                url: 'api/hiring_management.php?action=update_dqf',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showNotification('DQF updated successfully!', 'success');
                        $('#dqfUpdateModal').modal('hide');
                        loadDQFData();
                    } else {
                        showNotification('Error: ' + response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    showNotification('Error updating DQF: ' + error, 'danger');
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
        // Hide completion fields when modal is closed
        $('#interviewModal').on('hidden.bs.modal', function() {
            $('#interviewCompletionFields').hide();
            $('#interviewForm input, #interviewForm select, #interviewForm textarea').prop('disabled', false);
            $('#markInterviewCompleted').show();
        });

        function loadHiringStats() {
            $.ajax({
                url: 'api/driver_applications.php?action=stats',
                type: 'GET',
                success: function(response) {
                    if (response.success) {
                        $('#totalApplicants').text(response.total);
                        $('#pendingReview').text(response.pending);
                        $('#inProcess').text(response.in_process);
                        $('#hiredThisMonth').text(response.hired_this_month);
                    }
                }
            });
        }

        // Add this JS function after screeningList rendering logic
        function removeApplicantFromView(btn) {
            const item = btn.closest('.applicant-item');
            if (!item) return;
            // Find the status badge with a class that includes 'bg-' (status badge)
            const badges = item.querySelectorAll('.badge');
            let status = '';
            badges.forEach(badge => {
                const text = badge.textContent.trim();
                // Check for known statuses
                if ([
                        'Pending', 'Under Review', 'Interviewed', 'Road Test Scheduled', 'Road Test Completed', 'Approved', 'Hired', 'Rejected'
                    ].includes(text)) {
                    status = text;
                }
            });
            if (status !== 'Hired') {
                alert('You can only remove applicants whose status is Hired.');
                return;
            }
            if (confirm('Are you sure you want to remove this applicant from the view?')) {
                item.remove();
            }
        }

        // Add this JS after loadScreeningData and before screeningList rendering logic
        $(document).on('input', '#screeningSearch', function() {
            const query = $(this).val().toLowerCase();
            $('#screeningList .applicant-item').each(function() {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(query) !== -1);
            });
        });

        // Add this JS after loadRoadTestData and before roadTestList rendering logic
        $(document).on('input', '#roadTestSearch', function() {
            const query = $(this).val().toLowerCase();
            $('#roadTestList .list-group-item').each(function() {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(query) !== -1);
            });
        });

        // Add the confirmInterview JS handler
        function confirmInterview(appId) {
            if (confirm('Are you sure you want to confirm the interview for this applicant?')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Road Test Scheduled',
                        notes: 'Interview confirmed by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Interview confirmed successfully!', 'success');
                            loadScreeningData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error confirming interview: ' + error, 'danger');
                    }
                });
            }
        }

        // Add the confirmInterview JS handler
        function confirmInterview(appId) {
            if (confirm('Are you sure you want to confirm the interview for this applicant?')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Road Test Scheduled',
                        notes: 'Interview confirmed by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Interview confirmed successfully!', 'success');
                            loadScreeningData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error confirming interview: ' + error, 'danger');
                    }
                });
            }
        }

        // Add the confirmInterview JS handler
        $('#confirmInterviewBtn').off('click').on('click', function() {
            const appId = $('#interview_application_id').val();
            if (confirm('Are you sure you want to confirm the interview for this applicant?')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Road Test Scheduled',
                        notes: 'Interview confirmed by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Interview confirmed successfully!', 'success');
                            $('#interviewModal').modal('hide');
                            loadScreeningData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error confirming interview: ' + error, 'danger');
                    }
                });
            }
        });

        $('#markAsCompletedBtn').off('click').on('click', function() {
            const appId = $('#interview_application_id').val();
            if (confirm('Are you sure you want to mark this review as completed?')) {
                $.ajax({
                    url: 'api/driver_applications.php?action=update_status',
                    type: 'POST',
                    data: {
                        application_id: appId,
                        status: 'Interviewed',
                        notes: 'Review marked as completed by admin'
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Review marked as completed!', 'success');
                            $('#interviewModal').modal('hide');
                            loadScreeningData();
                        } else {
                            showNotification('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showNotification('Error marking review as completed: ' + error, 'danger');
                    }
                });
            }
        });

        // Evaluation History Modal
        $('#evaluationHistoryModal').on('show.bs.modal', function() {
            // Modal will be populated by viewEvaluationHistory function
        });
    </script>

    <!-- Evaluation History Modal -->
    <div class="modal fade" id="evaluationHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Evaluation History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="evaluationHistoryBody">
                        <!-- Evaluation history will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Message Notification System -->
    <audio id="notificationSound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <script>
        // Audio context for Web Audio API
        let audioContext = null;
        let audioPermissionGranted = false;
        let lastMessageCount = 0;
        let messageNotificationInterval;

        // Request audio permission on user interaction
        function requestAudioPermission() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }
            
            audioPermissionGranted = true;
            console.log('✅ Audio permission granted');
        }

        // Add event listeners for audio permission
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('Attempting to play notification sound...');
            
            // Try HTML5 audio first (messenger.mp3)
            try {
                const notificationSound = document.getElementById('notificationSound');
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    notificationSound.volume = 0.5;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('✅ HTML5 audio notification played successfully');
                        }).catch(e => {
                            console.log('❌ HTML5 audio failed:', e);
                            // Fallback to Web Audio API
                            playWebAudioFallback();
                        });
                    }
                } else {
                    console.log('⚠️ No notification sound element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            } catch (e) {
                console.log('❌ Audio error, using Web Audio fallback:', e);
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
            if (audioContext && audioPermissionGranted) {
                try {
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();

                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);

                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);

                    console.log('✅ Web Audio fallback played successfully');
                } catch (e) {
                    console.log('❌ Web Audio fallback failed:', e);
                    // Final fallback - create simple beep
                    createSimpleBeep();
                }
            } else {
                console.log('⚠️ Web Audio not available, using simple beep');
                createSimpleBeep();
            }
        }

        // Simple beep fallback
        function createSimpleBeep() {
            try {
                const tempAudio = new Audio('tone/messenger.mp3');
                tempAudio.volume = 0.5;
                tempAudio.play().then(() => {
                    console.log('✅ Simple beep fallback played successfully');
                }).catch(e => {
                    console.log('❌ Simple beep fallback failed:', e);
                    // Final fallback - browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message' });
                        console.log('✅ Browser notification sent');
                    }
                });
            } catch (e) {
                console.log('❌ All audio methods failed:', e);
            }
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'safety'); ?>;

            if (!currentUserId) {
                console.log('⚠️ No current user ID found');
                return;
            }
            
            console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

            // Fetch both direct and group unread message counts
            Promise.all([
                    // Direct messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_unread_counts',
                            user_id: currentUserId,
                            user_type: currentUserType
                        })
                    }).then(res => res.json()),
                    // Group messages
                    fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'get_group_unread_counts',
                            user_id: currentUserId
                        })
                    }).then(res => res.json())
                ])
                .then(([directData, groupData]) => {
                    let totalUnreadCount = 0;

                    console.log('📨 Direct messages response:', directData);
                    console.log('👥 Group messages response:', groupData);

                    // Calculate direct message count
                    if (directData.success && directData.counts) {
                        const directCount = Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += directCount;
                        console.log(`📨 Direct unread count: ${directCount}`);
                    }

                    // Calculate group message count
                    if (groupData.success && groupData.counts) {
                        const groupCount = Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                        totalUnreadCount += groupCount;
                        console.log(`👥 Group unread count: ${groupCount}`);
                    }

                    console.log(`📊 Total unread count: ${totalUnreadCount}, Last count: ${lastMessageCount}`);

                    if (totalUnreadCount > lastMessageCount && lastMessageCount > 0) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;
                        console.log(`🎉 New messages detected: ${newMessagesCount}`);

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast if function exists
                        if (typeof showToast === 'function') {
                            showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                        }

                        lastMessageCount = totalUnreadCount;
                    } else if (directData.success || groupData.success) {
                        lastMessageCount = totalUnreadCount;
                    }
                })
                .catch(error => {
                    console.log('❌ Error checking for new messages:', error);
                });
        }

        // Start checking for new messages every 5 seconds
        messageNotificationInterval = setInterval(checkForNewMessages, 5000);

        // Also check once on page load
        setTimeout(checkForNewMessages, 1000);

        // Test buttons (invisible, development only)
        const isDevelopment = window.location.hostname === 'localhost' || 
                            window.location.hostname === '127.0.0.1' || 
                            window.location.hostname.includes('test');
        
        if (isDevelopment) {
            // Add test sound button
            const testSoundBtn = document.createElement('button');
            testSoundBtn.innerHTML = '🔊';
            testSoundBtn.title = 'Test Sound (Ctrl+Shift+S)';
            testSoundBtn.style.cssText = `
                position: fixed; top: 10px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testSoundBtn.onmouseenter = () => testSoundBtn.style.opacity = '0.8';
            testSoundBtn.onmouseleave = () => testSoundBtn.style.opacity = '0.1';
            testSoundBtn.onclick = playNotificationSound;
            document.body.appendChild(testSoundBtn);

            // Add test message check button
            const testMsgBtn = document.createElement('button');
            testMsgBtn.innerHTML = '📨';
            testMsgBtn.title = 'Test Message Check (Ctrl+Shift+M)';
            testMsgBtn.style.cssText = `
                position: fixed; top: 30px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testMsgBtn.onmouseenter = () => testMsgBtn.style.opacity = '0.8';
            testMsgBtn.onmouseleave = () => testMsgBtn.style.opacity = '0.1';
            testMsgBtn.onclick = checkForNewMessages;
            document.body.appendChild(testMsgBtn);

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey && e.shiftKey && e.key === 'S') {
                    e.preventDefault();
                    playNotificationSound();
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                    e.preventDefault();
                    checkForNewMessages();
                }
            });
        }
    </script>
</body>

</html>