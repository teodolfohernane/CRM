<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/database.php';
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

$database = new Database();
$db = $database->getConnection();

$drivers_query = "SELECT id, name 
                  FROM tbluser 
                  WHERE user_type = 'driver' AND status = 'active' 
                  ORDER BY name";
$drivers_stmt = $db->prepare($drivers_query);
$drivers_stmt->execute();
$drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

$alerts_query = "SELECT sa.*, u.name as driver_name
                FROM safety_alerts sa
                LEFT JOIN tbluser u ON sa.driver_id = u.id
                ORDER BY sa.alert_date DESC";
$alerts_stmt = $db->prepare($alerts_query);
$alerts_stmt->execute();
$safety_alerts = $alerts_stmt->fetchAll(PDO::FETCH_ASSOC);

$monitoring_query = "SELECT dm.*, u.name as driver_name
                    FROM daily_monitoring dm
                    LEFT JOIN tbluser u ON dm.driver_id = u.id
                    ORDER BY dm.review_date DESC, dm.review_time DESC";
$monitoring_stmt = $db->prepare($monitoring_query);
$monitoring_stmt->execute();
$daily_monitoring = $monitoring_stmt->fetchAll(PDO::FETCH_ASSOC);

$files_query = "SELECT sf.*, u.name as driver_name
               FROM safety_files sf
               LEFT JOIN tbluser u ON sf.driver_id = u.id
               ORDER BY sf.violation_date DESC";
$files_stmt = $db->prepare($files_query);
$files_stmt->execute();
$safety_files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);

$training_query = "SELECT * FROM training_logs ORDER BY training_date DESC";
$training_stmt = $db->prepare($training_query);
$training_stmt->execute();
$training_logs = $training_stmt->fetchAll(PDO::FETCH_ASSOC);

$stats_query = "SELECT 
                COUNT(*) as total_violations,
                SUM(CASE WHEN severity = 'Minor' THEN 1 ELSE 0 END) as minor_count,
                SUM(CASE WHEN severity = 'Repeat' THEN 1 ELSE 0 END) as repeat_count,
                SUM(CASE WHEN severity = 'Critical' THEN 1 ELSE 0 END) as critical_count
                FROM safety_alerts 
                WHERE alert_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$dashboard_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dashboard - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>


<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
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
                                        <h2 class="mb-0 fw-bold"><?php echo $dashboard_stats['minor_count'] ?? 0; ?>
                                        </h2>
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
                                        <h2 class="mb-0 fw-bold"><?php echo $dashboard_stats['repeat_count'] ?? 0; ?>
                                        </h2>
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
                                        <h2 class="mb-0 fw-bold"><?php echo $dashboard_stats['critical_count'] ?? 0; ?>
                                        </h2>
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
                                        <th>Notes</th>
                                        <th>Media</th>
                                        <th>Action Taken</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($safety_alerts)): ?>
                                        <?php foreach ($safety_alerts as $alert): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-2">
                                                            <div class="avatar-initial rounded-circle bg-primary">
                                                                <?php echo substr($alert['driver_name'] ?? 'Unknown', 0, 2); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold">
                                                                <?php echo htmlspecialchars($alert['driver_name'] ?? 'Unknown Driver'); ?>
                                                            </div>
                                                            <small
                                                                class="text-muted"><?php echo htmlspecialchars($alert['driver_number'] ?? ''); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($alert['alert_type']); ?></td>
                                                <td>
                                                    <?php
                                                    $severity_class = '';
                                                    switch ($alert['severity']) {
                                                        case 'Minor':
                                                            $severity_class = 'bg-primary';
                                                            break;
                                                        case 'Repeat':
                                                            $severity_class = 'bg-warning';
                                                            break;
                                                        case 'Critical':
                                                            $severity_class = 'bg-danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span
                                                        class='badge <?php echo $severity_class; ?>'><?php echo htmlspecialchars($alert['severity']); ?></span>
                                                </td>
                                                <td><?php echo htmlspecialchars($alert['description']); ?></td>
                                                <td><?php echo htmlspecialchars($alert['notes'] ?? ''); ?></td>
                                                <td>
                                                    <div class="media-files">
                                                        <?php if ($alert['video_file']): ?>
                                                            <button class="btn btn-sm btn-outline-primary me-1 view-media"
                                                                data-type="video"
                                                                data-file="<?php echo htmlspecialchars($alert['video_file']); ?>"
                                                                title="View Video">
                                                                <i class="bi bi-camera-video"></i> Video
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if ($alert['image_file']): ?>
                                                            <button class="btn btn-sm btn-outline-info me-1 view-media"
                                                                data-type="image"
                                                                data-file="<?php echo htmlspecialchars($alert['image_file']); ?>"
                                                                title="View Image">
                                                                <i class="bi bi-image"></i> Image
                                                            </button>
                                                        <?php endif; ?>
                                                        <?php if (!$alert['video_file'] && !$alert['image_file']): ?>
                                                            <span class="text-muted small">No media</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($alert['action_taken']); ?></td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch ($alert['status']) {
                                                        case 'Pending':
                                                            $status_class = 'bg-warning';
                                                            break;
                                                        case 'In Progress':
                                                            $status_class = 'bg-info';
                                                            break;
                                                        case 'Resolved':
                                                            $status_class = 'bg-success';
                                                            break;
                                                    }
                                                    ?>
                                                    <span
                                                        class='badge <?php echo $status_class; ?>'><?php echo htmlspecialchars($alert['status']); ?></span>
                                                </td>
                                                <td><?php echo date('M j, Y H:i', strtotime($alert['alert_date'])); ?></td>
                                                <td>
                                                    <div class='btn-group' role='group' style='gap: 5px;'>
                                                        <button class='btn btn-sm btn-info edit-alert'
                                                            data-id="<?php echo $alert['id']; ?>">
                                                            <i class='bi bi-pencil'></i>
                                                        </button>
                                                        <button class='btn btn-sm btn-danger delete-alert'
                                                            data-id="<?php echo $alert['id']; ?>">
                                                            <i class='bi bi-trash'></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No safety alerts found</td>
                                        </tr>
                                    <?php endif; ?>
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
                                <select class="form-select" name="driver_id" required>
                                    <option value="" selected disabled>Select Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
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
                                    <input type="checkbox" class="form-check-input" id="eld_reviewed"
                                        name="eld_reviewed">
                                    <label class="form-check-label" for="eld_reviewed">ELD Reviewed</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="dashcam_reviewed"
                                        name="dashcam_reviewed">
                                    <label class="form-check-label" for="dashcam_reviewed">Dashcam Reviewed</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="alerts_reviewed"
                                        name="alerts_reviewed">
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
                                <tbody>
                                    <?php if (!empty($daily_monitoring)): ?>
                                        <?php foreach ($daily_monitoring as $monitoring): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-2">
                                                            <div class="avatar-initial rounded-circle bg-success">
                                                                <?php echo substr($monitoring['driver_name'] ?? 'Unknown', 0, 2); ?>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold">
                                                                <?php echo htmlspecialchars($monitoring['driver_name'] ?? 'Unknown Driver'); ?>
                                                            </div>
                                                            <small
                                                                class="text-muted"><?php echo htmlspecialchars($monitoring['driver_number'] ?? ''); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($monitoring['shift']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($monitoring['review_date'])); ?></td>
                                                <td><?php echo date('h:i A', strtotime($monitoring['review_time'])); ?></td>
                                                <td>
                                                    <?php if ($monitoring['eld_reviewed']): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($monitoring['dashcam_reviewed']): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($monitoring['alerts_reviewed']): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($monitoring['notes'] ?? ''); ?></td>
                                                <td>
                                                    <div class='btn-group' role='group' style='gap: 5px;'>
                                                        <button class='btn btn-sm btn-info edit-monitoring'
                                                            data-id="<?php echo $monitoring['id']; ?>">
                                                            <i class='bi bi-pencil'></i>
                                                        </button>
                                                        <button class='btn btn-sm btn-danger delete-monitoring'
                                                            data-id="<?php echo $monitoring['id']; ?>">
                                                            <i class='bi bi-trash'></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No daily monitoring records found
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Feedback for Driver Safety Files -->
                <div id="driverSafetyFilesFeedback"></div>
                <!-- Driver Safety Files -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Driver Safety Files</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#addDriverSafetyFileModal">
                            <i class="bi bi-plus-circle me-2"></i> Upload File
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="driverSafetyFilesTable">
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>File Type</th>
                                        <th>File</th>
                                        <th>Notes</th>
                                        <th>Uploaded</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- JS will populate rows here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <!-- Add Driver Safety File Modal -->
                <div class="modal fade" id="addDriverSafetyFileModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Upload Driver Safety File</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form id="addDriverSafetyFileForm" enctype="multipart/form-data">
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Driver</label>
                                        <select class="form-select" name="driver_id" required>
                                            <option value="" selected disabled>Select Driver</option>
                                            <?php foreach ($drivers as $driver): ?>
                                                <option value="<?php echo $driver['id']; ?>">
                                                    <?php echo htmlspecialchars($driver['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">File Type</label>
                                        <select class="form-select" name="file_type" required>
                                            <option value="Write-Up">Write-Up</option>
                                            <option value="Training Material">Training Material</option>
                                            <option value="Inspection Violation">Inspection Violation</option>
                                            <option value="Ticket">Ticket</option>
                                            <option value="Accident">Accident</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">File</label>
                                        <input type="file" class="form-control" name="file" required
                                          accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.mp4,.mov,.avi,.wmv,.mkv,image/*,video/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="2"></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Upload</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <script>
                    $(document).ready(function () {
                        function showDriverSafetyFilesFeedback(message, type = 'success') {
                            const html = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                                ${message}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>`;
                            $('#driverSafetyFilesFeedback').html(html);
                            setTimeout(() => {
                                $('#driverSafetyFilesFeedback .alert').alert('close');
                            }, 3000);
                        }
                        function loadDriverSafetyFiles() {
                            console.log('Loading driver safety files...');
                            $.get('api/driver_safety_files.php', function (response) {
                                console.log('API Response:', response);
                                if (response.success) {
                                    let html = '';
                                    console.log('Files found:', response.files.length);
                                    response.files.forEach(function (file) {
                                        console.log('Processing file:', file);
                                        html += `<tr>
                                            <td>${file.driver_name || 'No Name'}</td>
                                            <td>${file.file_type || ''}</td>
                                            <td><a href='uploads/driver_safety_files/${file.file_name}' target='_blank'>${file.original_name}</a></td>
                                            <td>${file.notes || ''}</td>
                                            <td>${file.uploaded_at}</td>
                                            <td>
                                                <button class='btn btn-info btn-sm edit-driver-safety-file' data-id='${file.id}' data-file_type='${file.file_type}' data-notes='${file.notes ? file.notes.replace(/'/g, '&#39;').replace(/"/g, '&quot;') : ''}' data-driver_id='${file.driver_id}'>
                                                    <i class='bi bi-pencil'></i>
                                                </button>
                                                <button class='btn btn-danger btn-sm delete-driver-safety-file' data-id='${file.id}'>
                                                    <i class='bi bi-trash'></i>
                                                </button>
                                            </td>
                                        </tr>`;
                                    });
                                    console.log('Generated HTML:', html);
                                    $('#driverSafetyFilesTable tbody').html(html);

                                    // Initialize or re-initialize DataTable
                                    if ($.fn.DataTable.isDataTable('#driverSafetyFilesTable')) {
                                        $('#driverSafetyFilesTable').DataTable().destroy();
                                    }
                                    $('#driverSafetyFilesTable').DataTable();
                                } else {
                                    console.error('API returned error:', response);
                                }
                            }).fail(function(xhr, status, error) {
                                console.error('AJAX request failed:', error);
                            });
                        }
                        loadDriverSafetyFiles();
                        // Handle file upload
                        $('#addDriverSafetyFileForm').on('submit', function (e) {
                            e.preventDefault();
                            var formData = new FormData(this);
                            $.ajax({
                                url: 'api/driver_safety_files.php',
                                type: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function (response) {
                                    if (response.success) {
                                        $('#addDriverSafetyFileModal').modal('hide');
                                        $('#addDriverSafetyFileForm')[0].reset();
                                        showDriverSafetyFilesFeedback('File uploaded successfully!', 'success');
                                        loadDriverSafetyFiles();
                                    } else {
                                        showDriverSafetyFilesFeedback('Error: ' + (response.error || 'Unknown error'), 'danger');
                                    }
                                }
                            });
                        });
                        // Handle file delete
                        $(document).on('click', '.delete-driver-safety-file', function () {
                            if (!confirm('Delete this file?')) return;
                            var id = $(this).data('id');
                            $.ajax({
                                url: 'api/driver_safety_files.php?id=' + id,
                                type: 'DELETE',
                                success: function (response) {
                                    if (response.success) {
                                        showDriverSafetyFilesFeedback('File deleted successfully!', 'success');
                                        loadDriverSafetyFiles();
                                    } else {
                                        showDriverSafetyFilesFeedback('Error deleting file', 'danger');
                                    }
                                }
                            });
                        });
                        // ... rest of your JS ...
                        // Edit button click handler
                        $(document).on('click', '.edit-driver-safety-file', function () {
                            const id = $(this).data('id');
                            const fileType = $(this).data('file_type');
                            const notes = $(this).data('notes');
                            const driverId = $(this).data('driver_id');
                            $('#editDriverSafetyFileId').val(id);
                            $('#editDriverSafetyFileType').val(fileType);
                            $('#editDriverSafetyFileNotes').val(notes);
                            $('#editDriverSafetyFileDriver').val(driverId);
                            $('#editDriverSafetyFileModal').modal('show');
                        });
                        // Edit form submit handler
                        $('#editDriverSafetyFileForm').on('submit', function (e) {
                            e.preventDefault();
                            var formData = new FormData(this);
                            var id = $('#editDriverSafetyFileId').val();
                            $.ajax({
                                url: 'api/driver_safety_files.php?id=' + id,
                                type: 'POST', // Use POST for file upload update
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function (response) {
                                    if (response.success) {
                                        $('#editDriverSafetyFileModal').modal('hide');
                                        showDriverSafetyFilesFeedback('File updated successfully!', 'success');
                                        loadDriverSafetyFiles();
                                    } else {
                                        showDriverSafetyFilesFeedback('Error: ' + (response.error || 'Unknown error'), 'danger');
                                    }
                                }
                            });
                        });
                    });
                </script>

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
                                                <tbody>
                                                    <tr>
                                                        <td>This Month</td>
                                                        <td>0</td>
                                                        <td>0</td>
                                                        <td>0</td>
                                                        <td>0</td>
                                                        <td>0</td>
                                                        <td>0</td>
                                                    </tr>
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
                                <tbody>
                                    <?php if (!empty($training_logs)): ?>
                                        <?php foreach ($training_logs as $training): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($training['training_type']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($training['training_date'])); ?></td>
                                                <td>
                                                    <?php 
$material = $training['material_file'];
if (is_array($material)) {
    $material = $material[0]; // or implode(',', $material) for multiple
}
?>
<?php if (!empty($material)): ?>
    <a href="uploads/training_materials/<?php echo htmlspecialchars($material); ?>" target="_blank">View Material</a>
<?php else: ?>
    <span class="text-muted">No file</span>
<?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    // Get attendee count for this training
                                                    $attendee_query = "SELECT COUNT(*) as count FROM training_attendance WHERE training_id = ?";
                                                    $attendee_stmt = $db->prepare($attendee_query);
                                                    $attendee_stmt->execute([$training['id']]);
                                                    $attendee_count = $attendee_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                                    echo $attendee_count . ' drivers';
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($training['notes'] ?? ''); ?></td>
                                                <td>
                                                    <button class='btn btn-sm btn-info view-attendance'
                                                        data-id="<?php echo $training['id']; ?>">
                                                        <i class='bi bi-people'></i>
                                                    </button>
                                                    <button class='btn btn-sm btn-primary edit-training'
                                                        data-id="<?php echo $training['id']; ?>">
                                                        <i class='bi bi-pencil'></i>
                                                    </button>
                                                    <button class='btn btn-sm btn-danger delete-training'
                                                        data-id="<?php echo $training['id']; ?>">
                                                        <i class='bi bi-trash'></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No training logs found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                                <select class="form-select" name="driver_id" required>
                                    <option value="" selected disabled>Select Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alert Type</label>
                                <select class="form-select" name="alert_type" id="alertTypeSelect" required>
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
                                <input type="text" class="form-control mt-2" name="alert_type_other" id="alertTypeOther" placeholder="Please specify" style="display:none;">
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
                                <select class="form-select" name="action_taken" id="actionTakenSelect" required>
                                    <option value="Warning">Warning</option>
                                    <option value="Training Required">Training Required</option>
                                    <option value="Suspension">Suspension</option>
                                    <option value="Termination">Termination</option>
                                    <option value="Other">Other</option>
                                </select>
                                <input type="text" class="form-control mt-2" name="action_taken_other" id="actionTakenOther" placeholder="Please specify" style="display:none;">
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
                            <select class="form-select" name="driver_id" required>
                                <option value="" selected disabled>Select Driver</option>
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>">
                                        <?php echo htmlspecialchars($driver['name']); ?>
                                    </option>
                                <?php endforeach; ?>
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
                                <input type="text" class="form-control mt-2" name="training_type_other" id="trainingTypeOther" placeholder="Please specify" style="display:none;">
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
                                        <tbody>
                                            <?php foreach ($drivers as $driver): ?>
                                            <tr>
                                                    <td><?php echo htmlspecialchars($driver['name']); ?></td>
                                                <td>
                                                        <select class='form-select form-select-sm' name="attendance[<?php echo $driver['id']; ?>][status]">
                                                        <option value='Present'>Present</option>
                                                        <option value='Absent'>Absent</option>
                                                        <option value='Excused'>Excused</option>
                                                    </select>
                                                </td>
                                                    <td>
                                                        <input type='text' class='form-control form-control-sm' 
                                                               name="attendance[<?php echo $driver['id']; ?>][notes]" 
                                                               placeholder='Notes'>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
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
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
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
                                <input type="text" class="form-control mt-2" name="alert_type_other" id="editAlertTypeOther" placeholder="Please specify" style="display:none;">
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
                                <input type="text" class="form-control mt-2" name="action_taken_other" id="editAlertActionOther" placeholder="Please specify" style="display:none;">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" id="editAlertDescription" rows="3" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" id="editAlertNotes" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Video File (Max 100MB)</label>
                                <input type="file" class="form-control" name="video_file" accept="video/*">
                                <small class="text-muted">Leave empty to keep existing file</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Image File (Max 5MB)</label>
                                <input type="file" class="form-control" name="image_file" accept="image/*">
                                <small class="text-muted">Leave empty to keep existing file</small>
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
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>">
                                        <?php echo htmlspecialchars($driver['name']); ?>
                                    </option>
                                <?php endforeach; ?>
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
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>">
                                        <?php echo htmlspecialchars($driver['name']); ?>
                                    </option>
                                <?php endforeach; ?>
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
                                            <?php foreach ($drivers as $driver): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($driver['name']); ?></td>
                                                <td>
                                                    <select class='form-select form-select-sm' name="attendance[<?php echo $driver['id']; ?>][status]">
                                                        <option value='Present'>Present</option>
                                                        <option value='Absent'>Absent</option>
                                                        <option value='Excused'>Excused</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type='text' class='form-control form-control-sm' 
                                                           name="attendance[<?php echo $driver['id']; ?>][notes]" 
                                                           placeholder='Notes'>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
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

   <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Safety Alert Form Submission
            const addAlertForm = document.getElementById('addAlertForm');
            if (addAlertForm) {
                addAlertForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    
                    fetch('api/safety_alerts.php', {
                        method: 'POST',
                        body: formData // Send FormData directly for file uploads
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Safety alert added successfully!');
                            this.reset();
                            bootstrap.Modal.getInstance(document.getElementById('addAlertModal')).hide();
                            location.reload(); // Refresh to show new data
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error adding safety alert');
                    });
                });
            }

            // Daily Monitoring Form Submission
            const dailyMonitoringForm = document.getElementById('dailyMonitoringForm');
            if (dailyMonitoringForm) {
                dailyMonitoringForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const data = Object.fromEntries(formData);
                    
                    // Convert checkboxes to boolean
                    data.eld_reviewed = formData.has('eld_reviewed');
                    data.dashcam_reviewed = formData.has('dashcam_reviewed');
                    data.alerts_reviewed = formData.has('alerts_reviewed');
                    
                    fetch('api/daily_monitoring.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Daily monitoring record added successfully!');
                            this.reset();
                            location.reload(); // Refresh to show new data
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error adding daily monitoring record');
                    });
                });
            }

            // Safety File Form Submission
            const addSafetyFileForm = document.getElementById('addSafetyFileForm');
            if (addSafetyFileForm) {
                addSafetyFileForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const data = Object.fromEntries(formData);
                    
                    fetch('api/safety_files.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                    alert('Safety file added successfully!');
                    this.reset();
                    bootstrap.Modal.getInstance(document.getElementById('addSafetyFileModal')).hide();
                            location.reload(); // Refresh to show new data
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error adding safety file');
                    });
                });
            }

            // Training Form Submission
            const addTrainingForm = document.getElementById('addTrainingForm');
            if (addTrainingForm) {
                addTrainingForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    if (formData.get('training_type') === 'Other') {
                        formData.set('training_type', formData.get('training_type_other'));
                    }
                    formData.delete('training_type_other');
                    // No need to manually process attendance: FormData will include all fields as needed
                    fetch('api/training_logs.php', {
                        method: 'POST',
                        body: formData // send FormData directly!
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Training session added successfully!');
                            this.reset();
                            bootstrap.Modal.getInstance(document.getElementById('addTrainingModal')).hide();
                            location.reload(); // Refresh to show new data
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error adding training session');
                    });
                });
            }

            // Delete handlers
            document.querySelectorAll('.delete-alert').forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Are you sure you want to delete this safety alert?')) {
                        const id = this.getAttribute('data-id');
                        fetch(`api/safety_alerts.php?id=${id}`, {
                            method: 'DELETE'
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                location.reload();
                            } else {
                                alert('Error deleting safety alert');
                            }
                        });
                    }
                });
            });

            document.querySelectorAll('.delete-monitoring').forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Are you sure you want to delete this monitoring record?')) {
                        const id = this.getAttribute('data-id');
                        fetch(`api/daily_monitoring.php?id=${id}`, {
                            method: 'DELETE'
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                location.reload();
                            } else {
                                alert('Error deleting monitoring record');
                            }
                        });
                    }
                });
            });

            document.querySelectorAll('.delete-safety-file').forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Are you sure you want to delete this safety file?')) {
                        const id = this.getAttribute('data-id');
                        fetch(`api/safety_files.php?id=${id}`, {
                            method: 'DELETE'
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                location.reload();
                            } else {
                                alert('Error deleting safety file');
                            }
                        });
                    }
                });
            });

            document.querySelectorAll('.delete-training').forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('Are you sure you want to delete this training record? This will also delete all associated attendance records.')) {
                        const id = this.getAttribute('data-id');
                        fetch(`api/training_logs.php?id=${id}`, {
                            method: 'DELETE'
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                alert('Training record deleted successfully!');
                                location.reload();
                            } else {
                                alert('Error deleting training record: ' + (result.error || 'Unknown error'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error deleting training record');
                        });
                    }
                });
            });

            // Edit Safety Alert functionality
            document.querySelectorAll('.edit-alert').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetch(`api/safety_alerts.php?id=${id}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editAlertId').value = data.id;
                            // Set driver dropdown, add if missing
                            const driverSelect = document.getElementById('editAlertDriver');
                            let foundDriver = false;
                            for (let i = 0; i < driverSelect.options.length; i++) {
                                if (String(driverSelect.options[i].value) === String(data.driver_id)) {
                                    driverSelect.value = driverSelect.options[i].value;
                                    foundDriver = true;
                                    break;
                                }
                            }
                            if (!foundDriver && data.driver_id) {
                                const tempOption = document.createElement('option');
                                tempOption.value = data.driver_id;
                                tempOption.textContent = (data.driver_name ? data.driver_name : 'Unknown Driver') + (data.driver_number ? ' (' + data.driver_number + ')' : '');
                                tempOption.selected = true;
                                tempOption.style.backgroundColor = '#ffeeba'; // highlight as temp
                                driverSelect.appendChild(tempOption);
                                driverSelect.value = data.driver_id;
                            }

                            // Handle Alert Type (Other)
                            const alertTypeSelect = document.getElementById('editAlertType');
                            const alertTypeOther = document.getElementById('editAlertTypeOther');
                            let foundType = false;
                            for (let i = 0; i < alertTypeSelect.options.length; i++) {
                                if (alertTypeSelect.options[i].value === data.alert_type) {
                                    alertTypeSelect.value = data.alert_type;
                                    foundType = true;
                                    break;
                                }
                            }
                            if (!foundType) {
                                alertTypeSelect.value = 'Other';
                                alertTypeOther.style.display = 'block';
                                alertTypeOther.required = true;
                                alertTypeOther.value = data.alert_type;
                            } else {
                                alertTypeOther.style.display = 'none';
                                alertTypeOther.required = false;
                                alertTypeOther.value = '';
                            }

                            document.getElementById('editAlertSeverity').value = data.severity;
                            document.getElementById('editAlertStatus').value = data.status;

                            // Handle Action Taken (Other)
                            const actionTakenSelect = document.getElementById('editAlertAction');
                            const actionTakenOther = document.getElementById('editAlertActionOther');
                            let foundAction = false;
                            for (let i = 0; i < actionTakenSelect.options.length; i++) {
                                if (actionTakenSelect.options[i].value === data.action_taken) {
                                    actionTakenSelect.value = data.action_taken;
                                    foundAction = true;
                                    break;
                                }
                            }
                            if (!foundAction) {
                                actionTakenSelect.value = 'Other';
                                actionTakenOther.style.display = 'block';
                                actionTakenOther.required = true;
                                actionTakenOther.value = data.action_taken;
                            } else {
                                actionTakenOther.style.display = 'none';
                                actionTakenOther.required = false;
                                actionTakenOther.value = '';
                            }

                            document.getElementById('editAlertDescription').value = data.description;
                            document.getElementById('editAlertNotes').value = data.notes || '';
                            
                            const modal = new bootstrap.Modal(document.getElementById('editAlertModal'));
                            modal.show();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading safety alert data');
                        });
                });
            });

            // Edit Safety Alert: Show/hide 'Other' fields
            const editAlertTypeSelect = document.getElementById('editAlertType');
            const editAlertTypeOther = document.getElementById('editAlertTypeOther');
            if (editAlertTypeSelect) {
                editAlertTypeSelect.addEventListener('change', function () {
                    if (this.value === 'Other') {
                        editAlertTypeOther.style.display = 'block';
                        editAlertTypeOther.required = true;
                    } else {
                        editAlertTypeOther.style.display = 'none';
                        editAlertTypeOther.required = false;
                        editAlertTypeOther.value = '';
                    }
                });
            }
            const editActionTakenSelect = document.getElementById('editAlertAction');
            const editActionTakenOther = document.getElementById('editAlertActionOther');
            if (editActionTakenSelect) {
                editActionTakenSelect.addEventListener('change', function () {
                    if (this.value === 'Other') {
                        editActionTakenOther.style.display = 'block';
                        editActionTakenOther.required = true;
                    } else {
                        editActionTakenOther.style.display = 'none';
                        editActionTakenOther.required = false;
                        editActionTakenOther.value = '';
                    }
                });
            }

            // Edit Daily Monitoring functionality
            document.querySelectorAll('.edit-monitoring').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetch(`api/daily_monitoring.php?id=${id}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editMonitoringId').value = data.id;
                            document.getElementById('editMonitoringDriver').value = data.driver_id;
                            document.getElementById('editMonitoringShift').value = data.shift;
                            document.getElementById('editMonitoringDate').value = data.review_date;
                            document.getElementById('editMonitoringTime').value = data.review_time;
                            document.getElementById('editEldReviewed').checked = data.eld_reviewed == 1;
                            document.getElementById('editDashcamReviewed').checked = data.dashcam_reviewed == 1;
                            document.getElementById('editAlertsReviewed').checked = data.alerts_reviewed == 1;
                            document.getElementById('editMonitoringNotes').value = data.notes || '';
                            
                            const modal = new bootstrap.Modal(document.getElementById('editMonitoringModal'));
                            modal.show();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading monitoring data');
                        });
                });
            });

            // Edit Safety File functionality
            document.querySelectorAll('.edit-safety-file').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetch(`api/safety_files.php?id=${id}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editSafetyFileId').value = data.id;
                            document.getElementById('editSafetyFileDriver').value = data.driver_id;
                            document.getElementById('editSafetyFileType').value = data.violation_type;
                            document.getElementById('editSafetyFileDate').value = data.violation_date;
                            document.getElementById('editSafetyFileAction').value = data.action_taken;
                            document.getElementById('editSafetyFileNotes').value = data.notes || '';
                            
                            const modal = new bootstrap.Modal(document.getElementById('editSafetyFileModal'));
                            modal.show();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading safety file data');
                        });
                });
            });

            // Edit Training functionality
            document.querySelectorAll('.edit-training').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    fetch(`api/training_logs.php?id=${id}`)
                        .then(response => response.json())
                        .then(data => {
                            document.getElementById('editTrainingId').value = data.id;
                            document.getElementById('editTrainingType').value = data.training_type;
                            document.getElementById('editTrainingDate').value = data.training_date;
                            document.getElementById('editTrainingNotes').value = data.notes || '';
                            
                            // Populate attendance data
                            if (data.attendance) {
                                data.attendance.forEach(attendance => {
                                    const statusSelect = document.querySelector(`#editTrainingAttendance select[name="attendance[${attendance.driver_id}][status]"]`);
                                    const notesInput = document.querySelector(`#editTrainingAttendance input[name="attendance[${attendance.driver_id}][notes]"]`);
                                    if (statusSelect) statusSelect.value = attendance.attendance_status;
                                    if (notesInput) notesInput.value = attendance.notes || '';
                                });
                            }
                            
                            const modal = new bootstrap.Modal(document.getElementById('editTrainingModal'));
                            modal.show();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading training data');
                        });
                });
            });

            // Edit Safety Alert Form Submission
            const editAlertForm = document.getElementById('editAlertForm');
            if (editAlertForm) {
                editAlertForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const id = formData.get('id');
                    formData.delete('id'); // id is in the URL, not needed in body
                    fetch(`api/safety_alerts.php?id=${id}`, {
                        method: 'POST', // Use POST for file upload update
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Safety alert updated successfully!');
                            bootstrap.Modal.getInstance(document.getElementById('editAlertModal')).hide();
                            location.reload();
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating safety alert');
                    });
                });
            }

            // Edit Daily Monitoring Form Submission
            const editMonitoringForm = document.getElementById('editMonitoringForm');
            if (editMonitoringForm) {
                editMonitoringForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const data = Object.fromEntries(formData);
                    const id = data.id;
                    delete data.id;
                    
                    // Convert checkboxes to boolean
                    data.eld_reviewed = formData.has('eld_reviewed');
                    data.dashcam_reviewed = formData.has('dashcam_reviewed');
                    data.alerts_reviewed = formData.has('alerts_reviewed');
                    
                    fetch(`api/daily_monitoring.php?id=${id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Daily monitoring record updated successfully!');
                            bootstrap.Modal.getInstance(document.getElementById('editMonitoringModal')).hide();
                            location.reload();
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating daily monitoring record');
                    });
                });
            }

            // Edit Safety File Form Submission
            const editSafetyFileForm = document.getElementById('editSafetyFileForm');
            if (editSafetyFileForm) {
                editSafetyFileForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const data = Object.fromEntries(formData);
                    const id = data.id;
                    delete data.id;
                    
                    fetch(`api/safety_files.php?id=${id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Safety file updated successfully!');
                            bootstrap.Modal.getInstance(document.getElementById('editSafetyFileModal')).hide();
                            location.reload();
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating safety file');
                    });
                });
            }

            // Edit Training Form Submission
            const editTrainingForm = document.getElementById('editTrainingForm');
            if (editTrainingForm) {
                editTrainingForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    const id = formData.get('id');
                    
                    // Convert FormData to JSON for PUT request
                    const data = {};
                    formData.forEach((value, key) => {
                        if (key !== 'id') {
                            data[key] = value;
                        }
                    });
                    
                    // Process attendance data
                    const attendance = {};
                    const attendanceElements = document.querySelectorAll('#editTrainingAttendance select, #editTrainingAttendance input');
                    attendanceElements.forEach(element => {
                        const name = element.name;
                        if (name && name.includes('attendance[')) {
                            const matches = name.match(/attendance\[(\d+)\]\[(\w+)\]/);
                            if (matches) {
                                const driverId = matches[1];
                                const field = matches[2];
                                if (!attendance[driverId]) {
                                    attendance[driverId] = {};
                                }
                                attendance[driverId][field] = element.value;
                            }
                        }
                    });
                    
                    // Convert attendance to array format expected by API
                    const attendanceArray = [];
                    Object.keys(attendance).forEach(driverId => {
                        attendanceArray.push({
                            driver_id: driverId,
                            attendance_status: attendance[driverId].status,
                            notes: attendance[driverId].notes || null
                        });
                    });
                    
                    data.attendance = attendanceArray;
                    
                    fetch(`api/training_logs.php?id=${id}`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Training session updated successfully!');
                            bootstrap.Modal.getInstance(document.getElementById('editTrainingModal')).hide();
                            location.reload();
                        } else {
                            alert('Error: ' + (result.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating training session');
                    });
                });
            }

            // Media Viewer functionality
            document.querySelectorAll('.view-media').forEach(button => {
                button.addEventListener('click', function() {
                    const type = this.getAttribute('data-type');
                    const file = this.getAttribute('data-file');
                    const filePath = `uploads/${file}`;
                    
                    // Reset modal content
                    document.getElementById('mediaVideo').style.display = 'none';
                    document.getElementById('mediaImage').style.display = 'none';
                    document.getElementById('mediaDownloadLinks').style.display = 'none';
                    
                    if (type === 'video') {
                        // Show video
                        document.getElementById('mediaViewerTitle').textContent = 'Video Viewer';
                        document.getElementById('videoSource').src = filePath;
                        document.getElementById('mediaVideo').style.display = 'block';
                        
                        // Load the video
                        const video = document.getElementById('mediaVideo');
                        video.load();
                        
                        // Show download link
                        document.getElementById('downloadLink').href = filePath;
                        document.getElementById('downloadLink').textContent = 'Download Video';
                        document.getElementById('mediaDownloadLinks').style.display = 'block';
                        
                    } else if (type === 'image') {
                        // Show image
                        document.getElementById('mediaViewerTitle').textContent = 'Image Viewer';
                        document.getElementById('mediaImage').src = filePath;
                        document.getElementById('mediaImage').style.display = 'block';
                        
                        // Show download link
                        document.getElementById('downloadLink').href = filePath;
                        document.getElementById('downloadLink').textContent = 'Download Image';
                        document.getElementById('mediaDownloadLinks').style.display = 'block';
                    }
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('mediaViewerModal'));
                    modal.show();
                });
            });

            // Reset video when modal is hidden
            document.getElementById('mediaViewerModal').addEventListener('hidden.bs.modal', function() {
                const video = document.getElementById('mediaVideo');
                video.pause();
                video.currentTime = 0;
            });

            // Training Attendance View functionality
            document.querySelectorAll('.view-attendance').forEach(button => {
                button.addEventListener('click', function() {
                    const trainingId = this.getAttribute('data-id');
                    
                    // Show loading state
                    document.getElementById('attendanceTableBody').innerHTML = '<tr><td colspan="4" class="text-center">Loading...</td></tr>';
                    
                    fetch(`api/training_logs.php?id=${trainingId}`)
                        .then(response => response.json())
                        .then(data => {
                            console.log('Training attendance data:', data);
                            
                            // Populate modal header
                            document.getElementById('attendanceTrainingType').textContent = data.training_type;
                            document.getElementById('attendanceTrainingDate').textContent = new Date(data.training_date).toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            });
                            
                            // Populate attendance table
                            const tbody = document.getElementById('attendanceTableBody');
                            tbody.innerHTML = '';
                            
                            let presentCount = 0;
                            let absentCount = 0;
                            let excusedCount = 0;
                            
                            if (data.attendance && data.attendance.length > 0) {
                                console.log('Attendance records found:', data.attendance.length);
                                data.attendance.forEach(attendance => {
                                    console.log('Processing attendance record:', attendance);
                                    const row = document.createElement('tr');
                                    
                                    // Determine status badge class
                                    let statusClass = '';
                                    switch(attendance.attendance_status) {
                                        case 'Present': 
                                            statusClass = 'bg-success'; 
                                            presentCount++;
                                            break;
                                        case 'Absent': 
                                            statusClass = 'bg-danger'; 
                                            absentCount++;
                                            break;
                                        case 'Excused': 
                                            statusClass = 'bg-warning'; 
                                            excusedCount++;
                                            break;
                                    }
                                    
                                    row.innerHTML = `
                                        <td>${attendance.driver_name || 'Unknown Driver'}</td>
                                        <td>${attendance.driver_number || 'N/A'}</td>
                                        <td><span class="badge ${statusClass}">${attendance.attendance_status}</span></td>
                                        <td>${attendance.notes || '-'}</td>
                                    `;
                                    tbody.appendChild(row);
                                });
                            } else {
                                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No attendance records found</td></tr>';
                            }
                            
                            // Update counts
                            document.getElementById('presentCount').textContent = presentCount;
                            document.getElementById('absentCount').textContent = absentCount;
                            document.getElementById('excusedCount').textContent = excusedCount;
                            
                            // Show modal
                            const modal = new bootstrap.Modal(document.getElementById('trainingAttendanceModal'));
                            modal.show();
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            document.getElementById('attendanceTableBody').innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error loading attendance data</td></tr>';
                            const modal = new bootstrap.Modal(document.getElementById('trainingAttendanceModal'));
                            modal.show();
                        });
                });
            });

            // --- Safety Dashboard Charts ---
            // Prepare data from PHP
            const safetyAlerts = <?php echo json_encode($safety_alerts); ?>;
            // Violations by Type
            const typeCounts = {};
            safetyAlerts.forEach(alert => {
                if (!typeCounts[alert.alert_type]) typeCounts[alert.alert_type] = 0;
                typeCounts[alert.alert_type]++;
            });
            const typeLabels = Object.keys(typeCounts);
            const typeData = Object.values(typeCounts);
            // Severity Distribution
            const severityCounts = { 'Minor': 0, 'Repeat': 0, 'Critical': 0 };
            safetyAlerts.forEach(alert => {
                if (severityCounts[alert.severity] !== undefined) severityCounts[alert.severity]++;
            });
            const severityLabels = Object.keys(severityCounts);
            const severityData = Object.values(severityCounts);
            // Render Violations by Type Chart
            if (document.getElementById('violationsChart')) {
                new Chart(document.getElementById('violationsChart').getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: typeLabels,
                        datasets: [{
                            label: 'Violations',
                            data: typeData,
                            backgroundColor: 'rgba(54, 162, 235, 0.7)'
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { display: false } }
                    }
                });
            }
            // Render Severity Distribution Chart
            if (document.getElementById('severityChart')) {
                new Chart(document.getElementById('severityChart').getContext('2d'), {
                    type: 'pie',
                    data: {
                        labels: severityLabels,
                        datasets: [{
                            data: severityData,
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(255, 205, 86, 0.7)',
                                'rgba(255, 99, 132, 0.7)'
                            ]
                        }]
                    },
                    options: {
                        responsive: true
                    }
                });
            }
            // Update Safety Summary Table
            const now = new Date();
            const thisMonth = now.getMonth() + 1;
            const thisYear = now.getFullYear();
            let total = 0, minor = 0, repeat = 0, critical = 0, training = 0, resolved = 0;
            safetyAlerts.forEach(alert => {
                const alertDate = new Date(alert.alert_date);
                if ((alertDate.getMonth() + 1) === thisMonth && alertDate.getFullYear() === thisYear) {
                    total++;
                    if (alert.severity === 'Minor') minor++;
                    if (alert.severity === 'Repeat') repeat++;
                    if (alert.severity === 'Critical') critical++;
                    if (alert.action_taken === 'Training Required') training++;
                    if (alert.status === 'Resolved') resolved++;
                }
            });
            const summaryRow = `<tr>
                <td>This Month</td>
                <td>${total}</td>
                <td>${minor}</td>
                <td>${repeat}</td>
                <td>${critical}</td>
                <td>${training}</td>
                <td>${resolved}</td>
            </tr>`;
            const summaryTable = document.querySelector('#safetySummaryTable tbody');
            if (summaryTable) summaryTable.innerHTML = summaryRow;

            // Add Safety Alert: Show/hide 'Other' fields
            const alertTypeSelect = document.getElementById('alertTypeSelect');
            const alertTypeOther = document.getElementById('alertTypeOther');
            if (alertTypeSelect) {
                alertTypeSelect.addEventListener('change', function () {
                    if (this.value === 'Other') {
                        alertTypeOther.style.display = 'block';
                        alertTypeOther.required = true;
                    } else {
                        alertTypeOther.style.display = 'none';
                        alertTypeOther.required = false;
                        alertTypeOther.value = '';
                    }
                });
            }
            const actionTakenSelect = document.getElementById('actionTakenSelect');
            const actionTakenOther = document.getElementById('actionTakenOther');
            if (actionTakenSelect) {
                actionTakenSelect.addEventListener('change', function () {
                    if (this.value === 'Other') {
                        actionTakenOther.style.display = 'block';
                        actionTakenOther.required = true;
                    } else {
                        actionTakenOther.style.display = 'none';
                        actionTakenOther.required = false;
                        actionTakenOther.value = '';
                    }
                });
            }

            if (window.jQuery && $('#alertsTable').length) {
                $('#alertsTable').DataTable();
            }

            // Training Type: Show/hide 'Other' field
            const trainingTypeSelect = document.querySelector('#addTrainingForm select[name="training_type"]');
            const trainingTypeOther = document.getElementById('trainingTypeOther');
            if (trainingTypeSelect && trainingTypeOther) {
                trainingTypeSelect.addEventListener('change', function () {
                    if (this.value === 'Other') {
                        trainingTypeOther.style.display = 'block';
                        trainingTypeOther.required = true;
                    } else {
                        trainingTypeOther.style.display = 'none';
                        trainingTypeOther.required = false;
                        trainingTypeOther.value = '';
                    }
                });
            }
        });
    </script>
    <!-- Edit Driver Safety File Modal -->
    <div class="modal fade" id="editDriverSafetyFileModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="editDriverSafetyFileForm" enctype="multipart/form-data">
            <div class="modal-header">
              <h5 class="modal-title">Edit Driver Safety File</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="id" id="editDriverSafetyFileId">
              <div class="mb-3">
                <label class="form-label">Driver</label>
                <select class="form-select" name="driver_id" id="editDriverSafetyFileDriver" required>
                  <option value="" selected disabled>Select Driver</option>
                  <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>">
                      <?php echo htmlspecialchars($driver['name']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">File Type</label>
                <select class="form-select" name="file_type" id="editDriverSafetyFileType" required>
                  <option value="Write-Up">Write-Up</option>
                  <option value="Training Material">Training Material</option>
                  <option value="Inspection Violation">Inspection Violation</option>
                  <option value="Ticket">Ticket</option>
                  <option value="Accident">Accident</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">File (leave empty to keep existing)</label>
                <input type="file" class="form-control" name="file"
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.mp4,.mov,.avi,.wmv,.mkv,image/*,video/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
              </div>
              <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" id="editDriverSafetyFileNotes" rows="2"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Update</button>
            </div>
          </form>
        </div>
      </div>
    </div>
</body>

</html>