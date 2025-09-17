<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety Compliance - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.css" rel="stylesheet">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">Safety Compliance Management</h2>
                        <p class="text-muted mb-0">Comprehensive safety monitoring and compliance tracking system</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAlertModal">
                        <i class="bi bi-plus-circle me-2"></i> Add Safety Alert
                    </button>
                </div>

                <!-- Alert Categories Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-gradient-primary text-white border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-1">Minor Violations</h6>
                                        <h2 class="mb-0 fw-bold" id="minorCount">0</h2>
                                    </div>
                                    <div class="fs-1 opacity-75">
                                        <i class="bi bi-exclamation-triangle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-gradient-warning text-white border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-1">Repeat Violations</h6>
                                        <h2 class="mb-0 fw-bold" id="repeatCount">0</h2>
                                    </div>
                                    <div class="fs-1 opacity-75">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-gradient-danger text-white border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-1">Critical Violations</h6>
                                        <h2 class="mb-0 fw-bold" id="criticalCount">0</h2>
                                    </div>
                                    <div class="fs-1 opacity-75">
                                        <i class="bi bi-shield-exclamation"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Safety Alerts Section -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Safety Alerts</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="alertsTable">
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>Alert Type</th>
                                        <th>Severity</th>
                                        <th>Description</th>
                                        <th>Media</th>
                                        <th>Action Taken</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="alertsTableBody">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Add Daily Monitoring Section -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Daily Monitoring</h5>
                    </div>
                    <div class="card-body">
                        <form class="row g-3" id="dailyMonitoringForm">
                            <div class="col-md-4">
                                <label class="form-label">Driver</label>
                                <select class="form-select" name="driver_id" id="monitoringDriverDropdown" required>
                                    <option value="" selected disabled>Select Driver</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Shift</label>
                                <select class="form-select" name="shift" required>
                                    <option value="" selected disabled>Select Shift</option>
                                    <option value="AM">AM Shift</option>
                                    <option value="PM">PM Shift</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Review Date</label>
                                <input type="date" class="form-control" name="review_date" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Review Time</label>
                                <input type="time" class="form-control" name="review_time" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="eld_reviewed" name="eld_reviewed">
                                    <label class="form-check-label" for="eld_reviewed">ELD Reviewed</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="dashcam_reviewed" name="dashcam_reviewed">
                                    <label class="form-check-label" for="dashcam_reviewed">Dashcam Reviewed</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="alerts_reviewed" name="alerts_reviewed">
                                    <label class="form-check-label" for="alerts_reviewed">Alerts Reviewed</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Submit Daily Monitoring</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Daily Monitoring History -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Daily Monitoring History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="dailyMonitoringTable">
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>Shift</th>
                                        <th>Review Date</th>
                                        <th>Review Time</th>
                                        <th>ELD</th>
                                        <th>Dashcam</th>
                                        <th>Alerts</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="dailyMonitoringTableBody">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Driver Safety Files -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Driver Safety Files</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#addSafetyFileModal">
                            <i class="bi bi-plus-circle me-2"></i> Add Safety File
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="safetyFilesTable">
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>Violation Type</th>
                                        <th>Violation Date</th>
                                        <th>Action Taken</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="safetyFilesTableBody">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Monthly Safety Dashboard -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Safety Dashboard</h5>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle" type="button" id="timePeriodDropdown"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-calendar3"></i> <span id="selectedPeriod">This Month</span>
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="timePeriodDropdown">
                                <li><a class="dropdown-item" href="#" data-period="today">Today</a></li>
                                <li><a class="dropdown-item" href="#" data-period="week">This Week</a></li>
                                <li><a class="dropdown-item" href="#" data-period="month">This Month</a></li>
                                <li><a class="dropdown-item" href="#" data-period="year">This Year</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Violations by Type</h6>
                                        <canvas id="violationsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Severity Distribution</h6>
                                        <canvas id="severityChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-body">
                                        <h6 class="card-title">Safety Summary</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm" id="safetySummaryTable">
                                                <thead>
                                                    <tr>
                                                        <th>Period</th>
                                                        <th>Total Violations</th>
                                                        <th>Minor</th>
                                                        <th>Repeat</th>
                                                        <th>Critical</th>
                                                        <th>Training Required</th>
                                                        <th>Resolved</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="safetySummaryTableBody">
                                                    <!-- Populated by JS -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Training Logs -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Training Logs</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#addTrainingModal">
                            <i class="bi bi-plus-circle me-2"></i> Add Training
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="trainingTable">
                                <thead>
                                    <tr>
                                        <th>Training Type</th>
                                        <th>Date</th>
                                        <th>Material</th>
                                        <th>Attendees</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="trainingTableBody">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Safety Alert Modal -->
    <div class="modal fade" id="addAlertModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Safety Alert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addAlertForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Driver</label>
                                <select class="form-select" name="driver_id" id="alertDriverDropdown" required>
                                    <option value="" selected disabled>Select Driver</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alert Type</label>
                                <select class="form-select" name="alert_type" required>
                                    <option value="" selected disabled>Select Type</option>
                                    <option value="Speeding">Speeding</option>
                                    <option value="Harsh Braking">Harsh Braking</option>
                                    <option value="Harsh Acceleration">Harsh Acceleration</option>
                                    <option value="Sharp Turn">Sharp Turn</option>
                                    <option value="Seatbelt Violation">Seatbelt Violation</option>
                                    <option value="Phone Usage">Phone Usage</option>
                                    <option value="Fatigue">Fatigue</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Severity</label>
                                <select class="form-select" name="severity" required>
                                    <option value="">Select Severity</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Repeat">Repeat</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Action Taken</label>
                                <select class="form-select" name="action_taken" required>
                                    <option value="Warning">Warning</option>
                                    <option value="Training Required">Training Required</option>
                                    <option value="Suspension">Suspension</option>
                                    <option value="Termination">Termination</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Video File (Max 100MB)</label>
                                <input type="file" class="form-control" name="video_file" accept="video/*">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Image File (Max 5MB)</label>
                                <input type="file" class="form-control" name="image_file" accept="image/*">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="2"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="addAlertForm" class="btn btn-primary">Add Alert</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Safety File Modal -->
    <div class="modal fade" id="addSafetyFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Safety File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addSafetyFileForm">
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_id" id="safetyFileDriverDropdown" required>
                                <option value="" selected disabled>Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Violation Type</label>
                            <select class="form-select" name="violation_type" required>
                                <option value="">Select Type</option>
                                <option value="Speeding">Speeding</option>
                                <option value="Harsh Braking">Harsh Braking</option>
                                <option value="Harsh Acceleration">Harsh Acceleration</option>
                                <option value="Sharp Turn">Sharp Turn</option>
                                <option value="Seatbelt Violation">Seatbelt Violation</option>
                                <option value="Phone Usage">Phone Usage</option>
                                <option value="Fatigue">Fatigue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Violation Date</label>
                            <input type="date" class="form-control" name="violation_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Action Taken</label>
                            <select class="form-select" name="action_taken" required>
                                <option value="" selected disabled>Select Action</option>
                                <option value="Warning">Warning</option>
                                <option value="Training Required">Training Required</option>
                                <option value="Suspension">Suspension</option>
                                <option value="Termination">Termination</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="addSafetyFileForm" class="btn btn-primary">Add Safety File</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Training Modal -->
    <div class="modal fade" id="addTrainingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Training</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addTrainingForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Training Type</label>
                                <select class="form-select" name="training_type" required>
                                    <option value="" selected disabled>Select Type</option>
                                    <option value="Safety Procedures">Safety Procedures</option>
                                    <option value="Defensive Driving">Defensive Driving</option>
                                    <option value="Vehicle Maintenance">Vehicle Maintenance</option>
                                    <option value="Emergency Response">Emergency Response</option>
                                    <option value="Regulatory Compliance">Regulatory Compliance</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Training Date</label>
                                <input type="date" class="form-control" name="training_date" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Training Material (PDF, Max 10MB)</label>
                                <input type="file" class="form-control" name="material_file" accept=".pdf">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Attendees</label>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Attendance</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody id="addTrainingAttendeesBody">
                                            <!-- Populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="addTrainingForm" class="btn btn-primary">Add Training</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Safety Alert Modal -->
    <div class="modal fade" id="editAlertModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Safety Alert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editAlertForm">
                        <input type="hidden" name="id" id="editAlertId">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Driver</label>
                                <select class="form-select" name="driver_id" id="editAlertDriver" required>
                                    <option value="" selected disabled>Select Driver</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alert Type</label>
                                <select class="form-select" name="alert_type" id="editAlertType" required>
                                    <option value="" selected disabled>Select Type</option>
                                    <option value="Speeding">Speeding</option>
                                    <option value="Harsh Braking">Harsh Braking</option>
                                    <option value="Harsh Acceleration">Harsh Acceleration</option>
                                    <option value="Sharp Turn">Sharp Turn</option>
                                    <option value="Seatbelt Violation">Seatbelt Violation</option>
                                    <option value="Phone Usage">Phone Usage</option>
                                    <option value="Fatigue">Fatigue</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Severity</label>
                                <select class="form-select" name="severity" id="editAlertSeverity" required>
                                    <option value="">Select Severity</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Repeat">Repeat</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" id="editAlertStatus" required>
                                    <option value="Pending">Pending</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Resolved">Resolved</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Action Taken</label>
                                <select class="form-select" name="action_taken" id="editAlertAction" required>
                                    <option value="Warning">Warning</option>
                                    <option value="Training Required">Training Required</option>
                                    <option value="Suspension">Suspension</option>
                                    <option value="Termination">Termination</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" id="editAlertDescription" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" id="editAlertNotes" rows="2"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="editAlertForm" class="btn btn-primary">Update Alert</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Daily Monitoring Modal -->
    <div class="modal fade" id="editMonitoringModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Daily Monitoring</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editMonitoringForm">
                        <input type="hidden" name="id" id="editMonitoringId">
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_id" id="editMonitoringDriver" required>
                                <option value="" selected disabled>Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Shift</label>
                            <select class="form-select" name="shift" id="editMonitoringShift" required>
                                <option value="" selected disabled>Select Shift</option>
                                <option value="AM">AM Shift</option>
                                <option value="PM">PM Shift</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Review Date</label>
                            <input type="date" class="form-control" name="review_date" id="editMonitoringDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Review Time</label>
                            <input type="time" class="form-control" name="review_time" id="editMonitoringTime" required>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="editEldReviewed" name="eld_reviewed">
                                <label class="form-check-label" for="editEldReviewed">ELD Reviewed</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="editDashcamReviewed" name="dashcam_reviewed">
                                <label class="form-check-label" for="editDashcamReviewed">Dashcam Reviewed</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="editAlertsReviewed" name="alerts_reviewed">
                                <label class="form-check-label" for="editAlertsReviewed">Alerts Reviewed</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="editMonitoringNotes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="editMonitoringForm" class="btn btn-primary">Update Monitoring</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Safety File Modal -->
    <div class="modal fade" id="editSafetyFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Safety File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editSafetyFileForm">
                        <input type="hidden" name="id" id="editSafetyFileId">
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_id" id="editSafetyFileDriver" required>
                                <option value="" selected disabled>Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Violation Type</label>
                            <select class="form-select" name="violation_type" id="editSafetyFileType" required>
                                <option value="">Select Type</option>
                                <option value="Speeding">Speeding</option>
                                <option value="Harsh Braking">Harsh Braking</option>
                                <option value="Harsh Acceleration">Harsh Acceleration</option>
                                <option value="Sharp Turn">Sharp Turn</option>
                                <option value="Seatbelt Violation">Seatbelt Violation</option>
                                <option value="Phone Usage">Phone Usage</option>
                                <option value="Fatigue">Fatigue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Violation Date</label>
                            <input type="date" class="form-control" name="violation_date" id="editSafetyFileDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Action Taken</label>
                            <select class="form-select" name="action_taken" id="editSafetyFileAction" required>
                                <option value="" selected disabled>Select Action</option>
                                <option value="Warning">Warning</option>
                                <option value="Training Required">Training Required</option>
                                <option value="Suspension">Suspension</option>
                                <option value="Termination">Termination</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="editSafetyFileNotes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="editSafetyFileForm" class="btn btn-primary">Update Safety File</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Training Modal -->
    <div class="modal fade" id="editTrainingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Training</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editTrainingForm">
                        <input type="hidden" name="id" id="editTrainingId">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Training Type</label>
                                <select class="form-select" name="training_type" id="editTrainingType" required>
                                    <option value="" selected disabled>Select Type</option>
                                    <option value="Safety Procedures">Safety Procedures</option>
                                    <option value="Defensive Driving">Defensive Driving</option>
                                    <option value="Vehicle Maintenance">Vehicle Maintenance</option>
                                    <option value="Emergency Response">Emergency Response</option>
                                    <option value="Regulatory Compliance">Regulatory Compliance</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Training Date</label>
                                <input type="date" class="form-control" name="training_date" id="editTrainingDate" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Training Material (PDF, Max 10MB)</label>
                                <input type="file" class="form-control" name="material_file" accept=".pdf">
                                <small class="text-muted">Leave empty to keep existing file</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" id="editTrainingNotes" rows="3"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Attendees</label>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Attendance</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody id="editTrainingAttendance">
                                            <!-- Populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="editTrainingForm" class="btn btn-primary">Update Training</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Media Viewer Modal -->
    <div class="modal fade" id="mediaViewerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="mediaViewerTitle">Media Viewer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="mediaViewerContent">
                        <!-- Video content -->
                        <video id="mediaVideo" controls style="max-width: 100%; display: none;">
                            <source id="videoSource" src="" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                        <!-- Image content -->
                        <img id="mediaImage" style="max-width: 100%; max-height: 500px; display: none;" alt="Safety Alert Image">
                        <!-- Download links -->
                        <div class="mt-3" id="mediaDownloadLinks" style="display: none;">
                            <a href="" id="downloadLink" class="btn btn-primary" download>
                                <i class="bi bi-download"></i> Download File
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Training Attendance Modal -->
    <div class="modal fade" id="trainingAttendanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="trainingAttendanceTitle">Training Attendance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Training Type:</strong> <span id="attendanceTrainingType"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Training Date:</strong> <span id="attendanceTrainingDate"></span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>Driver Name</th>
                                    <th>Driver Number</th>
                                    <th>Attendance Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceTableBody">
                                <!-- Attendance data will be populated here -->
                            </tbody>
                        </table>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h5 id="presentCount">0</h5>
                                    <small>Present</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-danger text-white">
                                <div class="card-body text-center">
                                    <h5 id="absentCount">0</h5>
                                    <small>Absent</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center">
                                    <h5 id="excusedCount">0</h5>
                                    <small>Excused</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Minimal Working Modal Test -->
    <button class="btn btn-success m-3" data-bs-toggle="modal" data-bs-target="#testModal">Open Test Modal</button>
    <div class="modal fade" id="testModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Test Modal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">Hello, world! This is a test modal.</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
    <!-- Ensure Bootstrap JS is loaded at the end of body -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>