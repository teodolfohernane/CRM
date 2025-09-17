<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../../config/db_connect.php';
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
    <title>Maintenance - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
        <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>

            <!-- Main Content -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-tools"></i> Maintenance Management</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
                        <i class="bi bi-plus-circle"></i> Add Maintenance
                    </button>
                </div>

                <!-- Navigation Tabs -->
                <ul class="nav nav-tabs mb-4" id="maintenanceTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="maintenance-tab" data-bs-toggle="tab"
                            data-bs-target="#maintenance" type="button" role="tab">
                            <i class="bi bi-tools"></i> Maintenance
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="inspections-tab" data-bs-toggle="tab" data-bs-target="#inspections"
                            type="button" role="tab">
                            <i class="bi bi-clipboard-check"></i> Inspections
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming"
                            type="button" role="tab">
                            <i class="bi bi-calendar-event"></i> Upcoming
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history"
                            type="button" role="tab">
                            <i class="bi bi-clock-history"></i> History
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="schedules-tab" data-bs-toggle="tab" data-bs-target="#schedules"
                            type="button" role="tab">
                            <i class="bi bi-calendar-week"></i> Schedules
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="maintenanceTabsContent">
                    <!-- Maintenance Tab -->
                    <div class="tab-pane fade show active" id="maintenance" role="tabpanel">
                        <!-- Enhanced Bootstrap alert area above the Maintenance table -->
                        <div id="maintenanceAlert" class="alert d-none alert-warning" role="alert" style="
                            font-size:1.2em; font-weight:bold; 
                            box-shadow:0 6px 24px rgba(0,0,0,0.18); 
                            border-radius:12px; border-width:3px; 
                            display:flex; align-items:center; gap:12px;
                            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
                            color: #856404;
                            border-left: 8px solid #ffc107;">
                            <i id="maintenanceAlertIcon" class="bi bi-exclamation-triangle-fill" style="font-size:1.7em; color:#ffc107;"></i>
                            <span id="maintenanceAlertMessage"></span>
                        </div>
                        <div class="mb-3 d-flex justify-content-end">
                            <div class="input-group w-auto shadow-sm" style="border-radius: 2rem;">
                                <span class="input-group-text bg-white border-end-0"
                                    style="border-radius: 2rem 0 0 2rem;"><i class="bi bi-search"></i></span>
                                <input type="text" id="maintenanceSearch" class="form-control border-start-0"
                                    style="border-radius: 0 2rem 2rem 0; min-width: 260px; padding-left: 0;"
                                    placeholder="Search maintenance records...">
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Maintenance Records</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="maintenanceTable">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Vehicle Type</th>
                                                <th>Type</th>
                                                <th>Description</th>
                                                <th>Date</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                                <th>Picture</th>
                                                <th>Video</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Dynamic maintenance records will be loaded here via JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inspections Tab -->
                    <div class="tab-pane fade" id="inspections" role="tabpanel">
                        <!-- Enhanced Bootstrap alert area above the Vehicle Inspections table -->
                        <div id="inspectionAlert" class="alert d-none alert-warning" role="alert" style="
    font-size:1.2em; font-weight:bold; 
    box-shadow:0 6px 24px rgba(0,0,0,0.18); 
    border-radius:12px; border-width:3px; 
    display:flex; align-items:center; gap:12px;
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    color: #856404;
    border-left: 8px solid #ffc107;
">
                            <i id="inspectionAlertIcon" class="bi bi-exclamation-triangle-fill" style="font-size:1.7em; color:#ffc107;"></i>
                            <span id="inspectionAlertMessage"></span>
                        </div>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Vehicle Inspections</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#addInspectionModal">
                                    <i class="bi bi-plus-circle"></i> Add Inspection
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="mb-3 d-flex justify-content-end">
                                    <div class="input-group w-auto shadow-sm" style="border-radius: 2rem;">
                                        <span class="input-group-text bg-white border-end-0" style="border-radius: 2rem 0 0 2rem;"><i class="bi bi-search"></i></span>
                                        <input type="text" id="inspectionsSearch" class="form-control border-start-0" style="border-radius: 0 2rem 2rem 0; min-width: 260px; padding-left: 0;" placeholder="Search inspections...">
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped" id="inspectionsTable">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Vehicle</th>
                                                <th>Driver</th>
                                                <th>Inspection Type</th>
                                                <th>Date</th>
                                                <th>Inspector Name</th>
                                                <th>Status</th>
                                                <th>Findings</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Dynamic inspection records will be loaded here via JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Tab -->
                    <div class="tab-pane fade" id="upcoming" role="tabpanel">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Upcoming Maintenance</h5>
                            </div>
                            <div class="card-body">
                                <!-- Search bar for Upcoming Maintenance -->
                                <div class="mb-3 d-flex justify-content-end">
                                    <div class="input-group w-auto shadow-sm" style="border-radius: 2rem;">
                                        <span class="input-group-text bg-white border-end-0" style="border-radius: 2rem 0 0 2rem;"><i class="bi bi-search"></i></span>
                                        <input type="text" id="upcomingSearch" class="form-control border-start-0" style="border-radius: 0 2rem 2rem 0; min-width: 260px; padding-left: 0;" placeholder="Search upcoming maintenance...">
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped" id="upcomingTable">
                                        <thead>
                                            <tr>
                                                <th>Vehicle</th>
                                                <th>Maintenance Type</th>
                                                <th>Frequency</th>
                                                <th>Last Service</th>
                                                <th>Next Service</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                                <th>Picture</th>
                                                <th>Video</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Dynamic upcoming maintenance records will be loaded here via JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- History Tab -->
                    <div class="tab-pane fade" id="history" role="tabpanel">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Maintenance History</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="historyMaintenanceTable">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Vehicle Type</th>
                                                <th>Maintenance Type</th>
                                                <th>Description</th>
                                                <th>Date</th>
                                                <th>Cost</th>
                                                <th>Status</th>
                                                <th>Notes</th>
                                                <th>Picture</th>
                                                <th>Video</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Inspection History</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="historyInspectionTable">
                                        <thead>
                                            <tr>
                                                <th>Vehicle ID</th>
                                                <th>Driver ID</th>
                                                <th>Inspection Type</th>
                                                <th>Inspection Date</th>
                                                <th>Inspector Name</th>
                                                <th>Status</th>
                                                <th>Findings</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Maintenance Schedules History</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="historySchedulesTable">
                                        <thead>
                                            <tr>
                                                <th>Entity Type</th>
                                                <th>Vehicle ID</th>
                                                <th>Driver</th>
                                                <th>Driver ID</th>
                                                <th>Maintenance Type</th>
                                                <th>Frequency Value</th>
                                                <th>Frequency Unit</th>
                                                <th>Last Service Date</th>
                                                <th>Next Service Date</th>
                                                <th>Notes</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Schedules Tab -->
                    <div class="tab-pane fade" id="schedules" role="tabpanel">
                        <!-- Enhanced Bootstrap alert area above the Maintenance Schedules table -->
                        <div id="schedulesAlert" class="alert d-none alert-warning" role="alert" style="
                            font-size:1.2em; font-weight:bold; 
                            box-shadow:0 6px 24px rgba(0,0,0,0.18); 
                            border-radius:12px; border-width:3px; 
                            display:flex; align-items:center; gap:12px;
                            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
                            color: #856404;
                            border-left: 8px solid #ffc107;">
                            <i id="schedulesAlertIcon" class="bi bi-exclamation-triangle-fill" style="font-size:1.7em; color:#ffc107;"></i>
                            <span id="schedulesAlertMessage"></span>
                        </div>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Maintenance Schedules</h5>
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#addScheduleModal">
                                    <i class="bi bi-plus-circle"></i> Add Schedule
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="mb-3 d-flex justify-content-end">
                                    <div class="input-group w-auto shadow-sm" style="border-radius: 2rem;">
                                        <span class="input-group-text bg-white border-end-0" style="border-radius: 2rem 0 0 2rem;"><i class="bi bi-search"></i></span>
                                        <input type="text" id="schedulesSearch" class="form-control border-start-0" style="border-radius: 0 2rem 2rem 0; min-width: 260px; padding-left: 0;" placeholder="Search schedules...">
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped" id="schedulesTable">
                                        <thead>
                                            <tr>
                                                <th>Entity Type</th>
                                                <th>Vehicle ID</th>
                                                <th>Driver</th>
                                                <th>Maintenance Type</th>
                                                <th>Frequency Value</th>
                                                <th>Frequency Unit</th>
                                                <th>Last Service Date</th>
                                                <th>Next Service Date</th>
                                                <th>Notes</th>
                                                <th>Status</th>
                                                <th>Completed At</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Dynamic schedules will be loaded here via JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Maintenance Modal -->
    <div class="modal fade" id="addMaintenanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Maintenance Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Driver</label>
                                    <select class="form-select" name="driver_id">
                                        <option value="">Select Driver</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Vehicle Type</label>
                                    <input type="text" class="form-control" name="vehicle_type"
                                        placeholder="Enter vehicle type">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Maintenance Type</label>
                                    <select class="form-select" name="maintenance_type" id="maintenance_type">
                                        <option value="">Select Type</option>
                                        <option value="Oil Change">Oil Change</option>
                                        <option value="Tire Rotation">Tire Rotation</option>
                                        <option value="Brake Inspection">Brake Inspection</option>
                                        <option value="Filter Replacement">Filter Replacement</option>
                                        <option value="Battery Replacement">Battery Replacement</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="mb-3" id="other_maintenance_type_div" style="display: none;">
                                    <label class="form-label">Other Maintenance Type</label>
                                    <input type="text" class="form-control" name="other_maintenance_type"
                                        placeholder="Enter maintenance type">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3"
                                        placeholder="Enter description"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date Scheduled</label>
                                    <input type="date" class="form-control" name="maintenance_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Cost</label>
                                    <input type="number" class="form-control" name="cost" step="0.01"
                                        placeholder="0.00">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Video File</label>
                                    <input type="file" class="form-control" name="video" accept="video/*">
                                    <small class="text-muted">Max size: 500MB. Formats: MP4, AVI, MOV, WMV</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Picture File</label>
                                    <input type="file" class="form-control" name="picture" accept="image/*">
                                    <small class="text-muted">Max size: 10MB. Formats: JPG, JPEG, PNG</small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3"
                                placeholder="Enter additional notes"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Maintenance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Maintenance Modal -->
    <div class="modal fade" id="editMaintenanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Maintenance Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editMaintenanceForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="editMaintenanceId">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Driver</label>
                                    <select class="form-select" name="driver_id" id="editDriverId">
                                        <option value="" selected disabled>Select Driver</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Vehicle Type</label>
                                    <input type="text" class="form-control" name="vehicle_type" id="editVehicleType"
                                        placeholder="Enter vehicle type">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Maintenance Type</label>
                                    <select class="form-select" name="maintenance_type" id="editMaintenanceType">
                                        <option value="" selected disabled>Select Type</option>
                                        <option value="Oil Change">Oil Change</option>
                                        <option value="Tire Rotation">Tire Rotation</option>
                                        <option value="Brake Inspection">Brake Inspection</option>
                                        <option value="Filter Replacement">Filter Replacement</option>
                                        <option value="Battery Replacement">Battery Replacement</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="mb-3" id="editOtherMaintenanceTypeDiv" style="display: none;">
                                    <label class="form-label">Other Maintenance Type</label>
                                    <input type="text" class="form-control" name="other_maintenance_type"
                                        id="editOtherMaintenanceType" placeholder="Enter maintenance type">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" id="editDescription" rows="3"
                                        placeholder="Enter description"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date Scheduled</label>
                                    <input type="date" class="form-control" name="date_scheduled"
                                        id="editDateScheduled">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Cost</label>
                                    <input type="number" class="form-control" name="cost" id="editCost" step="0.01"
                                        placeholder="0.00">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Video File</label>
                                    <input type="file" class="form-control" name="video" id="editVideo"
                                        accept="video/*">
                                    <small class="text-muted">Max size: 500MB. Formats: MP4, AVI, MOV, WMV</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Picture File</label>
                                    <input type="file" class="form-control" name="picture" id="editPicture"
                                        accept="image/*">
                                    <small class="text-muted">Max size: 10MB. Formats: JPG, JPEG, PNG</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea class="form-control" name="notes" id="editNotes" rows="3"
                                        placeholder="Enter additional notes"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Maintenance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Inspection Modal -->
    <div class="modal fade" id="addInspectionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Inspection Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addInspectionForm">
                    <input type="hidden" name="inspection_id" id="inspectionId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Vehicle</label>
                            <input type="text" class="form-control" name="vehicle_id" placeholder="Enter Vehicle Name or ID" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_name" required>
                                <option value="" disabled selected>Select Driver</option>
                                <!-- Options loaded dynamically -->
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspection Type</label>
                            <select class="form-select" name="inspection_type" required>
                                <option value="">Select Type</option>
                                <option value="Pre-Trip">Pre-Trip</option>
                                <option value="Post-Trip">Post-Trip</option>
                                <option value="Annual">Annual</option>
                                <option value="Safety">Safety</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspection Date</label>
                            <input type="date" class="form-control" name="inspection_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspector Name</label>
                            <select class="form-select" name="inspector_name" required>
                                <option value="" disabled selected>Select Inspector</option>
                                <option value="Robert">Robert</option>
                                <option value="Roger">Roger</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="passed">Passed</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Findings</label>
                            <textarea class="form-control" name="findings" rows="3"
                                placeholder="Enter inspection findings"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Inspection</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Inspection Modal -->
    <div class="modal fade" id="editInspectionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Inspection Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editInspectionForm">
                    <input type="hidden" name="inspection_id" id="editInspectionId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Vehicle</label>
                            <input type="text" class="form-control" name="vehicle_id" id="editVehicleId" placeholder="Enter Vehicle Name or ID" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_name" id="editDriverName" required>
                                <option value="" disabled selected>Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspection Type</label>
                            <select class="form-select" name="inspection_type" id="editInspectionType" required>
                                <option value="">Select Type</option>
                                <option value="Pre-Trip">Pre-Trip</option>
                                <option value="Post-Trip">Post-Trip</option>
                                <option value="Annual">Annual</option>
                                <option value="Safety">Safety</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspection Date</label>
                            <input type="date" class="form-control" name="inspection_date" id="editInspectionDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inspector Name</label>
                            <select class="form-select" name="inspector_name" id="editInspectorName" required>
                                <option value="" disabled selected>Select Inspector</option>
                                <option value="Robert">Robert</option>
                                <option value="Roger">Roger</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="editStatus" required>
                                <option value="pending">Pending</option>
                                <option value="passed">Passed</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Findings</label>
                            <textarea class="form-control" name="findings" id="editFindings" rows="3"
                                placeholder="Enter inspection findings"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Inspection</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Maintenance Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_id" id="scheduleDriverId" required>
                                <option value="">Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Entity Type</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="entity_type" value="DRIVER"
                                    id="driver_entity">
                                <label class="form-check-label" for="driver_entity">DRIVER</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="entity_type" value="ASSET"
                                    id="asset_entity" checked>
                                <label class="form-check-label" for="asset_entity">ASSET</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vehicle</label>
                            <input type="text" class="form-control" name="vehicle_id" placeholder="Enter vehicle make/type" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Maintenance Type</label>
                            <select class="form-select" name="maintenance_type" id="scheduleMaintenanceType" required>
                                <option value="">Select Type</option>
                                <option value="Oil Change">Oil Change</option>
                                <option value="Tire Rotation">Tire Rotation</option>
                                <option value="Brake Inspection">Brake Inspection</option>
                                <option value="Filter Replacement">Filter Replacement</option>
                                <option value="Battery Replacement">Battery Replacement</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3" id="scheduleOtherMaintenanceTypeDiv" style="display: none;">
                            <label class="form-label">Other Maintenance Type</label>
                            <input type="text" class="form-control" name="other_maintenance_type" id="scheduleOtherMaintenanceType" placeholder="Enter maintenance type">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Frequency</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="frequency_value" placeholder="Value"
                                        required>
                                </div>
                                <div class="col-6">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="frequency_unit" value="MILES"
                                            id="miles_unit" autocomplete="off">
                                        <label class="btn btn-outline-primary btn-sm" for="miles_unit">MILES</label>

                                        <input type="radio" class="btn-check" name="frequency_unit" value="DAYS"
                                            id="days_unit" autocomplete="off" checked>
                                        <label class="btn btn-outline-primary btn-sm" for="days_unit">DAYS</label>

                                        <input type="radio" class="btn-check" name="frequency_unit" value="ENGINE_HOURS"
                                            id="hours_unit" autocomplete="off">
                                        <label class="btn btn-outline-primary btn-sm" for="hours_unit">ENGINE
                                            HOURS</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Last Service Date</label>
                            <input type="date" class="form-control" name="last_service_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Next Service Date</label>
                            <input type="date" class="form-control" name="next_service_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="scheduleNotes" rows="2" placeholder="Enter notes..."></textarea>
                        </div>
                        <input type="hidden" id="editScheduleId" name="editScheduleId" value="">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Maintenance Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editScheduleForm">
                    <input type="hidden" id="editScheduleId2" name="editScheduleId2" value="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Driver</label>
                            <select class="form-select" name="driver_id" id="editScheduleDriverId" required>
                                <option value="">Select Driver</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Entity Type</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="entity_type" value="DRIVER"
                                    id="edit_driver_entity">
                                <label class="form-check-label" for="edit_driver_entity">DRIVER</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="entity_type" value="ASSET"
                                    id="edit_asset_entity" checked>
                                <label class="form-check-label" for="edit_asset_entity">ASSET</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vehicle</label>
                            <input type="text" class="form-control" name="vehicle_id" id="editScheduleVehicleId" placeholder="Enter vehicle make/type" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Maintenance Type</label>
                            <select class="form-select" name="maintenance_type" id="editScheduleMaintenanceType" required>
                                <option value="">Select Type</option>
                                <option value="Oil Change">Oil Change</option>
                                <option value="Tire Rotation">Tire Rotation</option>
                                <option value="Brake Inspection">Brake Inspection</option>
                                <option value="Filter Replacement">Filter Replacement</option>
                                <option value="Battery Replacement">Battery Replacement</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3" id="editScheduleOtherMaintenanceTypeDiv" style="display: none;">
                            <label class="form-label">Other Maintenance Type</label>
                            <input type="text" class="form-control" name="other_maintenance_type" id="editScheduleOtherMaintenanceType" placeholder="Enter maintenance type">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Frequency</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="frequency_value" id="editScheduleFrequencyValue" placeholder="Value" required>
                                </div>
                                <div class="col-6">
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="frequency_unit" value="MILES"
                                            id="edit_miles_unit" autocomplete="off">
                                        <label class="btn btn-outline-primary btn-sm" for="edit_miles_unit">MILES</label>

                                        <input type="radio" class="btn-check" name="frequency_unit" value="DAYS"
                                            id="edit_days_unit" autocomplete="off" checked>
                                        <label class="btn btn-outline-primary btn-sm" for="edit_days_unit">DAYS</label>

                                        <input type="radio" class="btn-check" name="frequency_unit" value="ENGINE_HOURS"
                                            id="edit_hours_unit" autocomplete="off">
                                        <label class="btn btn-outline-primary btn-sm" for="edit_hours_unit">ENGINE HOURS</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Last Service Date</label>
                            <input type="date" class="form-control" name="last_service_date" id="editScheduleLastServiceDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Next Service Date</label>
                            <input type="date" class="form-control" name="next_service_date" id="editScheduleNextServiceDate" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" id="editScheduleNotes" rows="2" placeholder="Enter notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1100">
        <div id="toastContainer"></div>
    </div>

    <div class="modal fade" id="fileViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">View File</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="fileViewModalBody">
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="maintenanceDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle"></i> Maintenance Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light" id="maintenanceDetailBody">
                    <!-- Status badge will be injected here by JS -->
                    <!-- Details will be injected here -->
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="mediaViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Media Viewer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="mediaViewModalBody">
                    <!-- Media will be injected here -->
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="maintenanceVideoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Maintenance Video</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="maintenanceVideoModalBody">
                    <!-- Video will be loaded here -->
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fix: Add capitalizeStatus function for Inspections tab rendering
        function capitalizeStatus(status) {
            if (!status) return '';
            return status.charAt(0).toUpperCase() + status.slice(1).toLowerCase();
        }

        $(document).ready(function() {
            $('#addMaintenanceModal').on('show.bs.modal', function() {
                loadDriversForSelect('#addMaintenanceModal select[name="driver_id"]');
            });

            // Add this for Add Inspection Modal
            $('#addInspectionModal').on('show.bs.modal', function() {
                loadDriversForSelect('#addInspectionModal select[name="driver_name"]');
                $('#inspectionId').val('');
            });

            function loadDriversForSelect(selectId, selectedValue) {
                $.ajax({
                    url: 'api/drivers_tbluser.php', // new endpoint to fetch drivers from tbluser
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var select = $(selectId);
                        select.empty();
                        select.append('<option value="" selected disabled>Select Driver</option>');
                        if (response.success && response.drivers) {
                            response.drivers.forEach(function(driver) {
                                var option = `<option value="${driver.id}">${driver.name}</option>`;
                                select.append(option);
                            });
                            if (selectedValue) {
                                select.val(selectedValue);
                            }
                        }
                    },
                    error: function(xhr) {
                        var select = $(selectId);
                        select.empty();
                        select.append('<option value="" selected disabled>Select Driver</option>');
                    }
                });
            }

            $('#maintenance_type').on('change', function() {
                const otherDiv = $('#other_maintenance_type_div');
                if ($(this).val() === 'Other') {
                    otherDiv.show();
                } else {
                    otherDiv.hide();
                }
            });

            $('#editMaintenanceType').on('change', function() {
                const otherDiv = $('#editOtherMaintenanceTypeDiv');
                if (this.value === 'Other') {
                    otherDiv.show();
                } else {
                    otherDiv.hide();
                }
            });

            let editingMaintenanceId = null;

            $(document).on('click', '.delete-maintenance', function() {
                const id = $(this).data('id');
                if (!id) return;
                if (confirm('Are you sure you want to delete this maintenance record?')) {
                    $.ajax({
                        url: 'api/maintenance.php?id=' + id,
                        type: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showMaintenanceAlert('Maintenance record deleted successfully!', 'success');
                                loadMaintenanceRecords();
                            } else {
                                showMaintenanceAlert('Failed to delete maintenance record: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showMaintenanceAlert('Error deleting maintenance record: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });

            $(document).on('click', '.edit-maintenance', function() {
                const id = $(this).data('id');
                if (!id) return;
                $.ajax({
                    url: 'api/maintenance.php?id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (!data || !data.id) {
                            showToast('Failed to load maintenance record.', 'danger');
                            return;
                        }
                        // Load drivers and set selected after options are loaded
                        loadDriversForSelect('#editDriverId', data.driver_id);
                        $('#editMaintenanceId').val(data.id);
                        $('#editMaintenanceType').val(data.maintenance_type || '');
                        if (data.maintenance_type === 'Other') {
                            $('#editOtherMaintenanceTypeDiv').show();
                            $('#editOtherMaintenanceType').val(data.other_maintenance_type || '');
                        } else {
                            $('#editOtherMaintenanceTypeDiv').hide();
                            $('#editOtherMaintenanceType').val('');
                        }
                        $('#editDescription').val(data.description || '');
                        $('#editDateScheduled').val(data.maintenance_date || data.date_scheduled || '');
                        $('#editCost').val(data.cost || '');
                        $('#editStatus').val(data.status || 'Pending');
                        $('#editNotes').val(data.notes || '');

                        $('#editVehicleType').val(data.vehicle_type || '');
                        $('#editMaintenanceModal').modal('show');
                    },
                    error: function(xhr) {
                        showToast('Error loading maintenance record: ' + xhr.responseText, 'danger');
                    }
                });
            });

            $('#editMaintenanceForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var id = $('#editMaintenanceId').val();
                var formData = new FormData(form);
                if (formData.get('maintenance_type') === 'Other') {
                    formData.set('maintenance_type', formData.get('other_maintenance_type'));
                }
                if (formData.get('date_scheduled')) {
                    formData.set('maintenance_date', formData.get('date_scheduled'));
                    formData.delete('date_scheduled');
                }
                formData.append('_method', 'PUT');
                $.ajax({
                    url: 'api/maintenance.php?id=' + id,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            showMaintenanceAlert('Maintenance record updated successfully!', 'success');
                            $('#editMaintenanceModal').modal('hide');
                            form.reset();
                            loadMaintenanceRecords();
                        } else {
                            showMaintenanceAlert('Failed to update maintenance record: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showMaintenanceAlert('Error updating maintenance record: ' + xhr.responseText, 'danger');
                    }
                });
            });

            $('#addMaintenanceModal form').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = new FormData(form);
                if (formData.get('maintenance_type') === 'Other') {
                    formData.set('maintenance_type', formData.get('other_maintenance_type'));
                }
                if (formData.get('date_scheduled')) {
                    formData.set('maintenance_date', formData.get('date_scheduled'));
                    formData.delete('date_scheduled');
                }
                if (editingMaintenanceId) {} else {
                    $.ajax({
                        url: 'api/maintenance.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                showMaintenanceAlert('Maintenance record added successfully!', 'success');
                                $('#addMaintenanceModal').modal('hide');
                                form.reset();
                                loadMaintenanceRecords();
                            } else {
                                showMaintenanceAlert('Failed to add maintenance record: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showMaintenanceAlert('Error saving maintenance record: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });

            // Reset editing state when modal is closed
            $('#addMaintenanceModal').on('hidden.bs.modal', function() {
                editingMaintenanceId = null;
                $('#addMaintenanceModal form')[0].reset();
            });

            // Function to load maintenance records and populate the table
            function loadMaintenanceRecords() {
                $.ajax({
                    url: 'api/maintenance.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var records = response.maintenance || response;
                        var $tbody = $('.table tbody');
                        $tbody.empty();
                        if (Array.isArray(records) && records.length > 0) {
                            records.forEach(function(rec) {
                                var statusClass = 'bg-secondary';
                                if (rec.status) {
                                    if (rec.status.toLowerCase() === 'pending') statusClass = 'bg-warning';
                                    else if (rec.status.toLowerCase() === 'completed') statusClass = 'bg-success';
                                    else if (rec.status.toLowerCase() === 'in_progress') statusClass = 'bg-info';
                                    else if (rec.status.toLowerCase() === 'cancelled') statusClass = 'bg-danger';
                                }
                                var driver = rec.driver_name || rec.driver_id || '-';
                                var vehicleType = rec.vehicle_type || '-';
                                var pictureCell = '-';
                                if (rec.picture) {
                                    var ext = rec.picture.split('.').pop().toLowerCase();
                                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                                        pictureCell = `<img src='uploads/maintenance/${rec.picture}' class='img-thumbnail view-media' data-type='image' data-file='${rec.picture}' style='max-width:60px;max-height:40px;cursor:pointer;' alt='Picture'>`;
                                    } else {
                                        pictureCell = `<a href='uploads/maintenance/${rec.picture}' target='_blank'>View</a>`;
                                    }
                                }
                                var videoCell = '-';
                                if (rec.video) {
                                    var ext = rec.video.split('.').pop().toLowerCase();
                                    if (["mp4", "webm", "ogg", "mov", "avi", "wmv", "mkv"].includes(ext)) {
                                        videoCell = `<button class='btn btn-outline-dark btn-sm view-media' data-type='video' data-file='${rec.video}'><i class='bi bi-play-circle'></i> Play</button>`;
                                    } else {
                                        videoCell = `<a href='uploads/maintenance/${rec.video}' target='_blank'>View</a>`;
                                    }
                                }
                                var markDoneBtn = '';
                                if (rec.status && rec.status.toLowerCase() !== 'completed') {
                                    markDoneBtn = `<button class=\"btn btn-sm btn-success mark-done-maintenance me-1\" data-id=\"${rec.id}\" data-bs-toggle=\"tooltip\" title=\"Mark as Completed\"><i class=\"bi bi-check-circle\"></i></button>`;
                                }
                                var row = `<tr>
                                    <td>${driver}</td>
                                    <td>${vehicleType}</td>
                                    <td>${rec.maintenance_type || '-'}</td>
                                    <td>${rec.description || '-'}</td>
                                    <td>${rec.maintenance_date || '-'}</td>
                                    <td>${rec.cost !== null && rec.cost !== undefined ? '$' + parseFloat(rec.cost).toFixed(2) : '-'}</td>
                                    <td><span class=\"badge ${statusClass}\">${rec.status || '-'}</span></td>
                                    <td>${rec.notes || '-'}</td>
                                    <td>${pictureCell}</td>
                                    <td>${videoCell}</td>
                                    <td>
                                        ${markDoneBtn}
                                        <button class=\"btn btn-sm btn-outline-primary edit-maintenance\" data-id=\"${rec.id}\"><i class=\"bi bi-pencil\"></i></button>
                                        <button class=\"btn btn-sm btn-outline-danger delete-maintenance\" data-id=\"${rec.id}\"><i class=\"bi bi-trash\"></i></button>
                                    </td>
                                </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan=\"13\" class=\"text-center text-muted\">No maintenance records found.</td></tr>');
                        }
                    },
                    error: function(xhr) {
                        var $tbody = $('.table tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan=\"13\" class=\"text-danger\">Error loading maintenance records.</td></tr>');
                    }
                });
            }

            // Load records on page load
            loadMaintenanceRecords();

            // Toast function
            function showToast(message, type = 'success') {
                var toastId = 'toast' + Date.now();
                var toastHtml = `
                <div id="${toastId}" class="toast align-items-center bg-dark text-white border-0 shadow mb-2" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="3000">
                  <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                  </div>
                </div>`;
                $('#toastContainer').append(toastHtml);
                var toastEl = document.getElementById(toastId);
                var toast = new bootstrap.Toast(toastEl);
                toast.show();
                toastEl.addEventListener('hidden.bs.toast', function() {
                    $(toastEl).remove();
                });
            }

            // 4. Add JS to handle file view button click
            $(document).on('click', '.view-file-btn', function() {
                var type = $(this).data('type');
                var file = $(this).data('file');
                var html = '';
                if (type === 'image') {
                    html = `<img src='uploads/maintenance/${file}' class='img-fluid rounded w-100' alt='Picture'>`;
                } else if (type === 'video') {
                    html = `<video src='uploads/maintenance/${file}' controls class='w-100' style='max-height:500px'></video>`;
                }
                $('#fileViewModalBody').html(html);
                var modal = new bootstrap.Modal(document.getElementById('fileViewModal'));
                modal.show();
            });

            // Add JS to handle mark as completed
            $(document).on('click', '.mark-done-maintenance', function() {
                const id = $(this).data('id');
                if (!id) return;
                if (!confirm('Are you sure you want to mark this maintenance as completed?')) return;
                $.ajax({
                    url: 'api/maintenance.php?id=' + id,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        status: 'Completed'
                    }),
                    success: function(response) {
                        if (response.success) {
                            showMaintenanceAlert('Maintenance marked as completed!', 'success');
                            loadMaintenanceRecords();
                        } else {
                            showMaintenanceAlert('Failed to mark as completed: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showMaintenanceAlert('Error marking as completed: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Schedules Tab Dynamic Logic
            function loadSchedules() {
                $.ajax({
                    url: 'api/maintenance_schedules.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var $tbody = $('#schedulesTable tbody');
                        $tbody.empty();
                        if (response.success && response.schedules && response.schedules.length > 0) {
                            response.schedules.forEach(function(rec) {
                                var deleteBtn = `<button class='btn btn-danger btn-sm delete-schedule' data-id='${rec.id}' title='Delete'><i class='bi bi-trash'></i></button>`;
                                var editBtn = `<button class='btn btn-primary btn-sm edit-schedule' data-id='${rec.id}' title='Edit'><i class='bi bi-pencil'></i></button>`;
                                var markBtn = '';
                                if (rec.status !== 'Completed') {
                                    markBtn = `<button class='btn btn-success btn-sm mark-complete-schedule' data-id='${rec.id}' title='Mark as Complete'><i class='bi bi-check-circle'></i></button>`;
                                }
                                var row = `<tr>
                                    <td>${rec.entity_type || '-'}</td>
                                    <td>${rec.vehicle_id || '-'}</td>
                                    <td>${rec.driver_name || '-'}</td>
                                    <td>${rec.maintenance_type || '-'}</td>
                                    <td>${rec.frequency_value || '-'}</td>
                                    <td>${rec.frequency_unit || '-'}</td>
                                    <td>${rec.last_service_date || '-'}</td>
                                    <td>${rec.next_service_date || '-'}</td>
                                    <td>${rec.notes || '-'}</td>
                                    <td>${rec.status || '-'}</td>
                                    <td>${rec.completed_at || '-'}</td>
                                    <td class='text-nowrap'>${markBtn} ${editBtn} ${deleteBtn}</td>
                                </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan="13" class="text-center text-muted">No schedules found.</td></tr>');
                        }
                    },
                    error: function() {
                        var $tbody = $('#schedulesTable tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan="13" class="text-danger">Error loading schedules.</td></tr>');
                    }
                });
            }
            // Load schedules when Schedules tab is shown
            $('button[data-bs-target="#schedules"]').on('shown.bs.tab', loadSchedules);
            // Also load on page load if tab is active
            if ($('#schedules').hasClass('active')) loadSchedules();
            // Add Schedule form submission
            $('#addScheduleModal form').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = $(form).serializeArray();
                // If Other is selected, replace maintenance_type with the value from the other field
                var maintType = formData.find(f => f.name === 'maintenance_type');
                if (maintType && maintType.value === 'Other') {
                    var otherType = formData.find(f => f.name === 'other_maintenance_type');
                    if (otherType && otherType.value) {
                        maintType.value = otherType.value;
                    }
                }
                var data = $.param(formData);
                var editId = $('#editScheduleId').val();
                if (editId) {
                    // Edit mode
                    $.ajax({
                        url: 'api/maintenance_schedules.php?id=' + editId,
                        type: 'PUT',
                        data: data,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showSchedulesAlert('Schedule updated!', 'success');
                                $('#addScheduleModal').modal('hide');
                                form.reset();
                                $('#editScheduleId').val('');
                                loadSchedules();
                            } else {
                                showSchedulesAlert('Failed to update schedule: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showSchedulesAlert('Error updating schedule: ' + xhr.responseText, 'danger');
                        }
                    });
                } else {
                    // Add mode (existing code)
                    $.ajax({
                        url: 'api/maintenance_schedules.php',
                        type: 'POST',
                        data: data,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showSchedulesAlert('Schedule added!', 'success');
                                $('#addScheduleModal').modal('hide');
                                form.reset();
                                loadSchedules();
                            } else {
                                showSchedulesAlert('Failed to add schedule: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showSchedulesAlert('Error saving schedule: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });

            // Reset editing state when modal is closed
            $('#addScheduleModal').on('hidden.bs.modal', function() {
                $('#addScheduleModal form')[0].reset();
                $('#editScheduleId').val('');
            });

            // Add JS for Edit button
            $(document).on('click', '.edit-schedule', function() {
                var id = $(this).data('id');
                if (!id) return;
                // Fetch schedule data
                $.ajax({
                    url: 'api/maintenance_schedules.php?id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(rec) {
                        $('#editScheduleId2').val(rec.id);
                        loadDriversForSelect('#editScheduleDriverId', rec.driver_id);
                        $('#editScheduleVehicleId').val(rec.vehicle_id);
                        $('#editScheduleNotes').val(rec.notes);
                        // Handle custom maintenance type
                        var standardTypes = [
                            'Oil Change',
                            'Tire Rotation',
                            'Brake Inspection',
                            'Filter Replacement',
                            'Battery Replacement'
                        ];
                        if (standardTypes.includes(rec.maintenance_type)) {
                            $('#editScheduleMaintenanceType').val(rec.maintenance_type);
                            $('#editScheduleOtherMaintenanceTypeDiv').hide();
                            $('#editScheduleOtherMaintenanceType').val('');
                        } else {
                            $('#editScheduleMaintenanceType').val('Other');
                            $('#editScheduleOtherMaintenanceTypeDiv').show();
                            $('#editScheduleOtherMaintenanceType').val(rec.maintenance_type);
                        }
                        $('input[name="entity_type"][value="' + rec.entity_type + '"]').prop('checked', true);
                        $('#editScheduleFrequencyValue').val(rec.frequency_value);
                        $('input[name="frequency_unit"][value="' + rec.frequency_unit + '"]').prop('checked', true);
                        $('#editScheduleLastServiceDate').val(rec.last_service_date);
                        $('#editScheduleNextServiceDate').val(rec.next_service_date);
                        // Show modal
                        $('#editScheduleModal').modal('show');
                    },
                    error: function(xhr) {
                        showToast('Error loading schedule: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Update loadInspections function to populate the new columns
            function loadInspections() {
                $.ajax({
                    url: 'api/inspections.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var $tbody = $('#inspectionsTable tbody');
                        $tbody.empty();
                        if (response.success && response.inspections && response.inspections.length > 0) {
                            response.inspections.forEach(function(rec) {
                                var statusClass = 'bg-secondary';
                                if (rec.status) {
                                    if (rec.status.toLowerCase() === 'pending') statusClass = 'bg-warning';
                                    else if (rec.status.toLowerCase() === 'passed') statusClass = 'bg-success';
                                    else if (rec.status.toLowerCase() === 'failed') statusClass = 'bg-danger';
                                }
                                var driverName = rec.driver_name || '-';
                                var markDoneBtn = '';
                                if (rec.status && rec.status.toLowerCase() !== 'passed') {
                                    markDoneBtn = `<button class="btn btn-sm btn-success mark-done-inspection me-1" data-id="${rec.id}" data-bs-toggle="tooltip" title="Mark as Passed"><i class="bi bi-check-circle"></i></button>`;
                                }
                                var row = `<tr>
                                <td>${rec.id || '-'}</td>
                                <td>${rec.vehicle_id || '-'}</td>
                                <td>${driverName}</td>
                                <td>${rec.inspection_type || '-'}</td>
                                <td>${rec.inspection_date || '-'}</td>
                                <td>${rec.inspector_name || '-'}</td>
                                <td>${capitalizeStatus(rec.status)}</td>
                                <td>${rec.findings || '-'}</td>
                                <td>
                                    ${markDoneBtn}
                                    <button class="btn btn-sm btn-outline-primary edit-inspection me-1" data-id="${rec.id}" title="Edit"><i class="bi bi-pencil"></i></button>
                                    <button class="btn btn-sm btn-outline-danger delete-inspection" data-id="${rec.id}" title="Delete"><i class="bi bi-trash"></i></button>
                                </td>
                            </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan="10" class="text-center text-muted">No inspection records found.</td></tr>');
                        }
                    },
                    error: function() {
                        var $tbody = $('#inspectionsTable tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan="10" class="text-danger">Error loading inspections.</td></tr>');
                    }
                });
            }
            // Load inspections when Inspections tab is shown
            $('button[data-bs-target="#inspections"]').on('shown.bs.tab', loadInspections);
            // Also load on page load if tab is active
            if ($('#inspections').hasClass('active')) loadInspections();

            // Add AJAX handler for Add/Edit Inspection form
            $('#addInspectionForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = $(form).serialize();
                var inspectionId = $('#inspectionId').val();
                if (inspectionId) {
                    // Edit mode
                    $.ajax({
                        url: 'api/inspections.php?id=' + inspectionId,
                        type: 'POST',
                        data: formData + '&_method=PUT',
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showInspectionAlert('Inspection record updated!', 'success');
                                $('#addInspectionModal').modal('hide');
                                form.reset();
                                $('#inspectionId').val('');
                                loadInspections();
                            } else {
                                showInspectionAlert('Failed to update inspection: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showInspectionAlert('Error updating inspection: ' + xhr.responseText, 'danger');
                        }
                    });
                } else {
                    // Add mode (existing code)
                    $.ajax({
                        url: 'api/inspections.php',
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showInspectionAlert('Inspection record added!', 'success');
                                $('#addInspectionModal').modal('hide');
                                form.reset();
                                loadInspections();
                            } else {
                                showInspectionAlert('Failed to add inspection: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showInspectionAlert('Error saving inspection: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });
            // Reset the form when the modal closes
            $('#addInspectionModal').on('hidden.bs.modal', function() {
                $('#addInspectionForm')[0].reset();
                $('#inspectionId').val('');
                // Remove any dynamically added elements if needed (none in this modal, but placeholder for future)
            });

            // Add JS to handle image/video modal
            $(document).on('click', '.view-media', function() {
                var type = $(this).data('type');
                var file = $(this).data('file');
                var html = '';
                if (type === 'image') {
                    html = `<img src='uploads/maintenance/${file}' class='img-fluid rounded w-100' alt='Picture'>`;
                } else if (type === 'video') {
                    html = `<video src='uploads/maintenance/${file}' controls class='w-100' style='max-height:500px'></video>`;
                }
                $('#mediaViewModalBody').html(html);
                var modal = new bootstrap.Modal(document.getElementById('mediaViewModal'));
                modal.show();
            });

            // Add JS to filter the maintenance table rows in real time
            $('#maintenanceSearch').on('input', function() {
                var value = $(this).val().toLowerCase();
                $('#maintenanceTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Add JS to handle mark as passed for inspections
            $(document).on('click', '.mark-done-inspection', function() {
                const id = $(this).data('id');
                if (!id) return;
                if (!confirm('Are you sure you want to mark this inspection as passed?')) return;
                $.ajax({
                    url: 'api/inspections.php?id=' + id,
                    type: 'POST',
                    data: {
                        status: 'Passed',
                        _method: 'PUT'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showInspectionAlert('Inspection marked as passed!', 'success');
                            loadInspections();
                        } else {
                            showInspectionAlert('Failed to mark as passed: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showInspectionAlert('Error marking as passed: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Fix edit-inspection button to open and populate the modal
            $(document).on('click', '.edit-inspection', function() {
                var id = $(this).data('id');
                if (!id) return;
                $('#editInspectionForm')[0].reset();
                $.ajax({
                    url: 'api/inspections.php?id=' + id,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        if (!data || !data.id) {
                            showToast('Failed to load inspection record.', 'danger');
                            return;
                        }
                        // Load drivers for edit modal
                        loadDriversForSelect('#editDriverName', data.driver_name);
                        $('#editInspectionId').val(data.id);
                        $('#editVehicleId').val(data.vehicle_id);
                        $('#editInspectionType').val(data.inspection_type);
                        $('#editInspectionDate').val(data.inspection_date);
                        $('#editInspectorName').val(data.inspector_name);
                        $('#editStatus').val(data.status);
                        $('#editFindings').val(data.findings);
                        $('#editInspectionModal').modal('show');
                    },
                    error: function(xhr) {
                        showToast('Error loading inspection record: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Add a helper to show alert in the Vehicle Inspections tab
            function showInspectionAlert(message, type = 'success') {
                var $alert = $('#inspectionAlert');
                var $icon = $('#inspectionAlertIcon');
                var $msg = $('#inspectionAlertMessage');
                $alert.removeClass('d-none alert-success alert-danger alert-warning alert-info');
                $alert.addClass('alert-' + type);
                // Set background, border, and icon color based on type
                if(type === 'success') {
                    $alert.css({background: 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)', color: '#155724', borderLeft: '8px solid #28a745'});
                    $icon.removeClass().addClass('bi bi-check-circle-fill').css('color','#28a745');
                } else if(type === 'danger') {
                    $alert.css({background: 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)', color: '#721c24', borderLeft: '8px solid #dc3545'});
                    $icon.removeClass().addClass('bi bi-x-circle-fill').css('color','#dc3545');
                } else if(type === 'warning') {
                    $alert.css({background: 'linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%)', color: '#856404', borderLeft: '8px solid #ffc107'});
                    $icon.removeClass().addClass('bi bi-exclamation-triangle-fill').css('color','#ffc107');
                } else {
                    $alert.css({background: 'linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%)', color: '#0c5460', borderLeft: '8px solid #17a2b8'});
                    $icon.removeClass().addClass('bi bi-info-circle-fill').css('color','#17a2b8');
                }
                $msg.html(message);
                setTimeout(function() {
                    $alert.addClass('d-none');
                }, 3000);
            }

            // Add JS for mark as complete
            $(document).on('click', '.mark-complete-schedule', function() {
                var id = $(this).data('id');
                if (!id) return;
                if (!confirm('Are you sure you want to mark this schedule as complete?')) return;
                $.ajax({
                    url: 'api/maintenance_schedules.php?id=' + id,
                    type: 'PUT',
                    data: 'mark_complete=1',
                    success: function(response) {
                        if (response.success) {
                            showSchedulesAlert('Schedule marked as complete!', 'success');
                            loadSchedules();
                        } else {
                            showSchedulesAlert('Failed to mark as complete: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showSchedulesAlert('Error marking as complete: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Add JS for Delete button
            $(document).on('click', '.delete-schedule', function() {
                var id = $(this).data('id');
                if (!id) return;
                if (!confirm('Are you sure you want to delete this schedule?')) return;
                $.ajax({
                    url: 'api/maintenance_schedules.php?id=' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showSchedulesAlert('Schedule deleted!', 'success');
                            loadSchedules();
                        } else {
                            showSchedulesAlert('Failed to delete schedule: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showSchedulesAlert('Error deleting schedule: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Load history tables when History tab is shown
            function loadHistoryTables() {
                // Maintenance History
                $.ajax({
                    url: 'api/maintenance.php?status=Completed',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var records = response.maintenance || response;
                        var $tbody = $('#historyMaintenanceTable tbody');
                        $tbody.empty();
                        if (Array.isArray(records) && records.length > 0) {
                            records.forEach(function(rec) {
                                var pictureCell = rec.picture ? `<img src='uploads/maintenance/${rec.picture}' class='img-thumbnail' style='max-width:60px;max-height:40px;' alt='Picture'>` : '-';
                                var videoCell = '-';
                                if (rec.video) {
                                    var ext = rec.video.split('.').pop().toLowerCase();
                                    if (["mp4", "webm", "ogg", "mov", "avi", "wmv", "mkv"].includes(ext)) {
                                        videoCell = `<button class='btn btn-outline-dark btn-sm view-maintenance-video' data-file='${rec.video}'><i class='bi bi-play-circle'></i> Play</button>`;
                                    } else {
                                        videoCell = `<a href='uploads/maintenance/${rec.video}' target='_blank'>View</a>`;
                                    }
                                }
                                var row = `<tr>
                                    <td>${rec.driver_name || '-'}</td>
                                    <td>${rec.vehicle_type || '-'}</td>
                                    <td>${rec.maintenance_type || '-'}</td>
                                    <td>${rec.description || '-'}</td>
                                    <td>${rec.maintenance_date || '-'}</td>
                                    <td>${rec.cost !== null && rec.cost !== undefined ? '$' + parseFloat(rec.cost).toFixed(2) : '-'}</td>
                                    <td>${rec.status || '-'}</td>
                                    <td>${rec.notes || '-'}</td>
                                    <td>${pictureCell}</td>
                                    <td>${videoCell}</td>
                                </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan="9" class="text-center text-muted">No completed maintenance records found.</td></tr>');
                        }
                    },
                    error: function() {
                        var $tbody = $('#historyMaintenanceTable tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan="9" class="text-danger">Error loading maintenance history.</td></tr>');
                    }
                });
                // Inspection History
                $.ajax({
                    url: 'api/inspections.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var records = response.inspections || response;
                        var $tbody = $('#historyInspectionTable tbody');
                        $tbody.empty();
                        if (Array.isArray(records) && records.length > 0) {
                            records.forEach(function(rec) {
                                var row = `<tr>
                                    <td>${rec.vehicle_id || '-'}</td>
                                    <td>${rec.driver_name || rec.driver_id || '-'}</td>
                                    <td>${rec.inspection_type || '-'}</td>
                                    <td>${rec.inspection_date || '-'}</td>
                                    <td>${rec.inspector_name || '-'}</td>
                                    <td>${rec.status || '-'}</td>
                                    <td>${rec.findings || '-'}</td>
                                </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan="7" class="text-center text-muted">No inspection records found.</td></tr>');
                        }
                    },
                    error: function() {
                        var $tbody = $('#historyInspectionTable tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan="7" class="text-danger">Error loading inspection history.</td></tr>');
                    }
                });
                // Maintenance Schedules History
                $.ajax({
                    url: 'api/maintenance_schedules.php?status=Completed',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var records = response.schedules || response;
                        var $tbody = $('#historySchedulesTable tbody');
                        $tbody.empty();
                        if (Array.isArray(records) && records.length > 0) {
                            records.forEach(function(rec) {
                                var row = `<tr>
                                    <td>${rec.entity_type || '-'}</td>
                                    <td>${rec.vehicle_id || '-'}</td>
                                    <td>${rec.driver_name || '-'}</td>
                                    <td>${rec.driver_id || '-'}</td>
                                    <td>${rec.maintenance_type || '-'}</td>
                                    <td>${rec.frequency_value || '-'}</td>
                                    <td>${rec.frequency_unit || '-'}</td>
                                    <td>${rec.last_service_date || '-'}</td>
                                    <td>${rec.next_service_date || '-'}</td>
                                    <td>${rec.notes || '-'}</td>
                                    <td>${rec.status || '-'}</td>
                                </tr>`;
                                $tbody.append(row);
                            });
                        } else {
                            $tbody.append('<tr><td colspan="11" class="text-center text-muted">No completed schedules found.</td></tr>');
                        }
                    },
                    error: function() {
                        var $tbody = $('#historySchedulesTable tbody');
                        $tbody.empty();
                        $tbody.append('<tr><td colspan="11" class="text-danger">Error loading schedules history.</td></tr>');
                    }
                });
            }
            // Load history tables when History tab is shown
            $('button[data-bs-target="#history"]').on('shown.bs.tab', loadHistoryTables);
            // Also load on page load if tab is active
            if ($('#history').hasClass('active')) loadHistoryTables();

            // Add JS for Schedules search bar
            $('#schedulesSearch').on('input', function() {
                var value = $(this).val().toLowerCase();
                $('#schedulesTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Fetch notes count and update badge
            function updateNotesCountBadge() {
                fetch('../../config/get_notes.php')
                    .then(res => res.json())
                    .then(data => {
                        const badge = document.getElementById('notesCountBadge');
                        if (data.status === 'success' && data.total_count > 0) {
                            badge.textContent = data.total_count;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    });
            }
            updateNotesCountBadge();

            function loadDriversForScheduleSelect(selectedValue) {
                $.ajax({
                    url: 'api/drivers_tbluser.php',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        var select = $('#scheduleDriverId');
                        select.empty();
                        select.append('<option value="" selected disabled>Select Driver</option>');
                        if (response.success && response.drivers) {
                            response.drivers.forEach(function(driver) {
                                var option = `<option value="${driver.id}">${driver.name}</option>`;
                                select.append(option);
                            });
                            if (selectedValue) {
                                select.val(selectedValue);
                            }
                        }
                    },
                    error: function() {
                        var select = $('#scheduleDriverId');
                        select.empty();
                        select.append('<option value="" selected disabled>Select Driver</option>');
                    }
                });
            }
            // Load drivers when Add Schedule modal is shown
            $('#addScheduleModal').on('show.bs.modal', function() {
                loadDriversForScheduleSelect();
                var maintType = $('#scheduleMaintenanceType').val();
                var standardTypes = [
                    'Oil Change',
                    'Tire Rotation',
                    'Brake Inspection',
                    'Filter Replacement',
                    'Battery Replacement'
                ];
                if (maintType && !standardTypes.includes(maintType) && maintType !== '') {
                    $('#scheduleMaintenanceType').val('Other');
                    $('#scheduleOtherMaintenanceTypeDiv').show();
                    $('#scheduleOtherMaintenanceType').val(maintType);
                } else {
                    $('#scheduleOtherMaintenanceTypeDiv').hide();
                    $('#scheduleOtherMaintenanceType').val('');
                }
            });

            // Add JS to handle delete-inspection button
            $(document).on('click', '.delete-inspection', function() {
                var id = $(this).data('id');
                if (!id) return;
                if (!confirm('Are you sure you want to delete this inspection record?')) return;
                $.ajax({
                    url: 'api/inspections.php?id=' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showInspectionAlert('Inspection record deleted!', 'success');
                            loadInspections();
                        } else {
                            showInspectionAlert('Failed to delete inspection: ' + (response.error || 'Unknown error'), 'danger');
                        }
                    },
                    error: function(xhr) {
                        showInspectionAlert('Error deleting inspection: ' + xhr.responseText, 'danger');
                    }
                });
            });

            // Edit Inspection form submission
            $('#editInspectionForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = $(form).serialize();
                var inspectionId = $('#editInspectionId').val();
                if (inspectionId) {
                    $.ajax({
                        url: 'api/inspections.php?id=' + inspectionId,
                        type: 'POST',
                        data: formData + '&_method=PUT',
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showInspectionAlert('Inspection record updated!', 'success');
                                $('#editInspectionModal').modal('hide');
                                form.reset();
                                $('#editInspectionId').val('');
                                loadInspections();
                            } else {
                                showInspectionAlert('Failed to update inspection: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showInspectionAlert('Error updating inspection: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });

            // Reset edit modal on close
            $('#editInspectionModal').on('hidden.bs.modal', function() {
                $('#editInspectionForm')[0].reset();
                $('#editInspectionId').val('');
            });

            // Add showMaintenanceAlert function (like showInspectionAlert)
            function showMaintenanceAlert(message, type = 'success') {
                var $alert = $('#maintenanceAlert');
                var $icon = $('#maintenanceAlertIcon');
                var $msg = $('#maintenanceAlertMessage');
                $alert.removeClass('d-none alert-success alert-danger alert-warning alert-info');
                $alert.addClass('alert-' + type);
                // Set background, border, and icon color based on type
                if(type === 'success') {
                    $alert.css({background: 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)', color: '#155724', borderLeft: '8px solid #28a745'});
                    $icon.removeClass().addClass('bi bi-check-circle-fill').css('color','#28a745');
                } else if(type === 'danger') {
                    $alert.css({background: 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)', color: '#721c24', borderLeft: '8px solid #dc3545'});
                    $icon.removeClass().addClass('bi bi-x-circle-fill').css('color','#dc3545');
                } else if(type === 'warning') {
                    $alert.css({background: 'linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%)', color: '#856404', borderLeft: '8px solid #ffc107'});
                    $icon.removeClass().addClass('bi bi-exclamation-triangle-fill').css('color','#ffc107');
                } else {
                    $alert.css({background: 'linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%)', color: '#0c5460', borderLeft: '8px solid #17a2b8'});
                    $icon.removeClass().addClass('bi bi-info-circle-fill').css('color','#17a2b8');
                }
                $msg.html(message);
                setTimeout(function() {
                    $alert.addClass('d-none');
                }, 3000);
            }

            // Add JS to show/hide the Other Maintenance Type field in Add Schedule Modal
            $('#scheduleMaintenanceType').on('change', function() {
                const otherDiv = $('#scheduleOtherMaintenanceTypeDiv');
                if ($(this).val() === 'Other') {
                    otherDiv.show();
                } else {
                    otherDiv.hide();
                    $('#scheduleOtherMaintenanceType').val('');
                }
            });

            // Edit Schedule form submission
            $('#editScheduleForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = $(form).serializeArray();
                // If Other is selected, replace maintenance_type with the value from the other field
                var maintType = formData.find(f => f.name === 'maintenance_type');
                if (maintType && maintType.value === 'Other') {
                    var otherType = formData.find(f => f.name === 'other_maintenance_type');
                    if (otherType && otherType.value) {
                        maintType.value = otherType.value;
                    }
                }
                var data = $.param(formData);
                var editId = $('#editScheduleId2').val();
                if (editId) {
                    $.ajax({
                        url: 'api/maintenance_schedules.php?id=' + editId,
                        type: 'PUT',
                        data: data,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                showSchedulesAlert('Schedule updated successfully!', 'success');
                                $('#editScheduleModal').modal('hide');
                                form.reset();
                                $('#editScheduleId2').val('');
                                loadSchedules();
                            } else {
                                showSchedulesAlert('Failed to update schedule: ' + (response.error || 'Unknown error'), 'danger');
                            }
                        },
                        error: function(xhr) {
                            showSchedulesAlert('Error updating schedule: ' + xhr.responseText, 'danger');
                        }
                    });
                }
            });

            // Show/hide Other Maintenance Type field in Edit Schedule Modal
            $('#editScheduleMaintenanceType').on('change', function() {
                const otherDiv = $('#editScheduleOtherMaintenanceTypeDiv');
                if ($(this).val() === 'Other') {
                    otherDiv.show();
                } else {
                    otherDiv.hide();
                    $('#editScheduleOtherMaintenanceType').val('');
                }
            });

            // Add showSchedulesAlert function (like showMaintenanceAlert and showInspectionAlert)
            function showSchedulesAlert(message, type = 'success') {
                var $alert = $('#schedulesAlert');
                var $icon = $('#schedulesAlertIcon');
                var $msg = $('#schedulesAlertMessage');
                $alert.removeClass('d-none alert-success alert-danger alert-warning alert-info');
                $alert.addClass('alert-' + type);
                // Set background, border, and icon color based on type
                if(type === 'success') {
                    $alert.css({background: 'linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%)', color: '#155724', borderLeft: '8px solid #28a745'});
                    $icon.removeClass().addClass('bi bi-check-circle-fill').css('color','#28a745');
                } else if(type === 'danger') {
                    $alert.css({background: 'linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%)', color: '#721c24', borderLeft: '8px solid #dc3545'});
                    $icon.removeClass().addClass('bi bi-x-circle-fill').css('color','#dc3545');
                } else if(type === 'warning') {
                    $alert.css({background: 'linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%)', color: '#856404', borderLeft: '8px solid #ffc107'});
                    $icon.removeClass().addClass('bi bi-exclamation-triangle-fill').css('color','#ffc107');
                } else {
                    $alert.css({background: 'linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%)', color: '#0c5460', borderLeft: '8px solid #17a2b8'});
                    $icon.removeClass().addClass('bi bi-info-circle-fill').css('color','#17a2b8');
                }
                $msg.html(message);
                setTimeout(function() {
                    $alert.addClass('d-none');
                }, 3000);
            }

            // Add click handler for viewing maintenance videos
            $(document).on('click', '.view-maintenance-video', function() {
                var file = $(this).data('file');
                if (file) {
                    var html = `<video src='uploads/maintenance/${file}' controls class='w-100' style='max-height:500px'></video>`;
                    $('#maintenanceVideoModalBody').html(html);
                    var modal = new bootstrap.Modal(document.getElementById('maintenanceVideoModal'));
                    modal.show();
                }
            });

            // Add JS to filter the inspections table rows in real time
            $('#inspectionsSearch').on('input', function() {
                var value = $(this).val().toLowerCase();
                $('#inspectionsTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });

            // Add JS to filter the upcoming maintenance table rows in real time
            $('#upcomingSearch').on('input', function() {
                var value = $(this).val().toLowerCase();
                $('#upcomingTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
    </script>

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