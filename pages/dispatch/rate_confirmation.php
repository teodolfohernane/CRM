<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$currentUserId = $_SESSION['admin_id'];
$currentUserName = $_SESSION['admin_name'] ?? '';
$currentUserType = $_SESSION['user_type'] ?? 'dispatch';

// Fetch drivers for sending files
$drivers_query = "SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name";
$drivers_stmt = $conn->query($drivers_query);
$drivers_list = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle file upload
$upload_message = '';
$upload_status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['rate_file'])) {
    $file = $_FILES['rate_file'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    // Get file extension
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Allowed file types
    $allowed_extensions = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png');
    
    if ($file_error === 0) {
        if (in_array($file_ext, $allowed_extensions)) {
            if ($file_size < 10485760) { // 10MB limit
                // Create uploads directory if it doesn't exist
                $upload_dir = '../../uploads/rate_confirmation/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $file_name_new = uniqid() . '_' . $file_name;
                $file_destination = $upload_dir . $file_name_new;
                
                if (move_uploaded_file($file_tmp, $file_destination)) {
                    // Save to database
                    try {
                        $stmt = $conn->prepare("INSERT INTO rate_confirmation_files (file_name, original_name, file_path, uploaded_by, uploaded_at) VALUES (?, ?, ?, ?, NOW())");
                        $stmt->execute([$file_name_new, $file_name, $file_destination, $currentUserId]);
                        $upload_message = "File uploaded successfully!";
                        $upload_status = "success";
                    } catch (Exception $e) {
                        $upload_message = "Database error: " . $e->getMessage();
                        $upload_status = "error";
                    }
                } else {
                    $upload_message = "Error uploading file.";
                    $upload_status = "error";
                }
            } else {
                $upload_message = "File size too large. Maximum size is 10MB.";
                $upload_status = "error";
            }
        } else {
            $upload_message = "File type not allowed. Allowed types: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG";
            $upload_status = "error";
        }
    } else {
        $upload_message = "Error uploading file.";
        $upload_status = "error";
    }
}

// Handle sending file to driver
$send_message = '';
$send_status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_file'])) {
    $file_id = $_POST['file_id'];
    $driver_id = $_POST['driver_id'];
    $message = $_POST['message'] ?? '';
    
    try {
        // Get file details
        $file_query = "SELECT * FROM rate_confirmation_files WHERE id = ?";
        $file_stmt = $conn->prepare($file_query);
        $file_stmt->execute([$file_id]);
        $file_data = $file_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($file_data) {
            // Insert into messages table (as before)
            $message_query = "INSERT INTO messages (sender_id, sender_type, receiver_id, receiver_type, message, attachment) VALUES (?, ?, ?, ?, ?, ?)";
            $message_stmt = $conn->prepare($message_query);
            $message_stmt->execute([
                $currentUserId,
                'dispatch',
                $driver_id,
                'driver',
                $message ?: "Rate confirmation file: " . $file_data['original_name'],
                $file_data['file_path']
            ]);

            // Insert into send history
            $send_history_query = "INSERT INTO rate_confirmation_sends (file_id, driver_id) VALUES (?, ?)";
            $send_history_stmt = $conn->prepare($send_history_query);
            $send_history_stmt->execute([$file_id, $driver_id]);

            // Create notification for the driver
            $notification_query = "INSERT INTO rate_confirmation_notifications (driver_id, file_id, message) VALUES (?, ?, ?)";
            $notification_stmt = $conn->prepare($notification_query);
            $notification_stmt->execute([$driver_id, $file_id, $message ?: "Rate confirmation file: " . $file_data['original_name']]);

            $send_message = "File sent successfully to driver!";
            $send_status = "success";
        } else {
            $send_message = "File not found.";
            $send_status = "error";
        }
    } catch (Exception $e) {
        $send_message = "Error sending file: " . $e->getMessage();
        $send_status = "error";
    }
}

// Fetch uploaded files with driver info
$files_query = "SELECT f.*, u.name as driver_name 
                FROM rate_confirmation_files f 
                LEFT JOIN tbluser u ON f.sent_to_driver = u.id 
                ORDER BY f.uploaded_at DESC";
$files_stmt = $conn->query($files_query);
$uploaded_files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch driver-uploaded response files
$response_query = "SELECT r.*, d.name as driver_name, f.original_name as original_file_name FROM rate_confirmation_responses r JOIN tbluser d ON r.driver_id = d.id JOIN rate_confirmation_files f ON r.rate_file_id = f.id ORDER BY r.uploaded_at DESC";
$response_stmt = $conn->query($response_query);
$driver_responses = $response_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Rate Confirmation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }

        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }

        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }

        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }

        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }

        .page-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }

        .upload-card {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .file-upload-area {
            border: 3px dashed #007bff;
            border-radius: 16px;
            padding: 3rem 2rem;
            text-align: center;
            background: rgba(0, 123, 255, 0.05);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .file-upload-area:hover {
            border-color: #0056b3;
            background: rgba(0, 123, 255, 0.1);
        }

        .file-upload-area.dragover {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.1);
        }

        .upload-icon {
            font-size: 3rem;
            color: #007bff;
            margin-bottom: 1rem;
        }

        .file-input {
            display: none;
        }

        .btn-upload {
            background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
        }

        .files-card {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2rem;
        }

        .file-item {
            background: rgba(255, 255, 255, 0.8);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }

        .file-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .file-icon {
            font-size: 2rem;
            color: #007bff;
            margin-right: 1rem;
        }

        .file-info h6 {
            color: #232946;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .file-meta {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .alert {
            border-radius: 12px;
            border: none;
            font-weight: 500;
        }

        .progress {
            height: 8px;
            border-radius: 4px;
            background: rgba(0, 123, 255, 0.1);
        }

        .progress-bar {
            background: linear-gradient(90deg, #007bff 0%, #0056b3 100%);
        }
    </style>
</head>

<body>
    <?php include 'includes/message_notification.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="page-header mb-4">
                    <i class="fas fa-file-invoice-dollar me-2"></i>Rate Confirmation
                </div>

                <!-- Upload Section -->
                <div class="upload-card">
                    <h4 class="mb-3"><i class="fas fa-cloud-upload-alt me-2"></i>Upload Rate Confirmation File</h4>
                    
                    <?php if ($upload_message): ?>
                        <div class="alert alert-<?php echo $upload_status === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $upload_status === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($upload_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($send_message): ?>
                        <div class="alert alert-<?php echo $send_status === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $send_status === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                            <?php echo htmlspecialchars($send_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="uploadForm">
                        <div class="file-upload-area" id="uploadArea">
                            <div class="upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <h5 class="mb-2">Drag & Drop files here</h5>
                            <p class="text-muted mb-3">or click to browse</p>
                            <input type="file" name="rate_file" id="fileInput" class="file-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" style="display:none;">
                            <div class="d-flex flex-column align-items-center justify-content-center mt-3">
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-upload" id="chooseFileBtn">
                                        <i class="fas fa-folder-open me-2"></i>Choose File
                                    </button>
                                    <span id="selectedFileName" class="text-primary"></span>
                                    <button type="button" class="btn btn-outline-danger btn-sm" id="clearFileBtn" style="display:none;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="text-center mt-3">
                                    <button type="submit" class="btn btn-upload" id="submitBtn" disabled>
                                        <i class="fas fa-upload me-2"></i>Upload File
                                    </button>
                                </div>
                            </div>
                            <p class="text-muted mt-2 mb-0">
                                <small>Supported formats: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG (Max: 10MB)</small>
                            </p>
                        </div>
                        
                        <div class="mt-3" id="fileInfo" style="display: none;">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-file me-2 text-primary"></i>
                                <span id="fileName"></span>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="clearFile()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Files List -->
                <div class="files-card">
                    <h4 class="mb-3"><i class="fas fa-folder-open me-2"></i>Uploaded Files</h4>
                    
                    <?php if (empty($uploaded_files)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No files uploaded yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($uploaded_files as $file): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="file-item">
                                        <div class="d-flex align-items-start">
                                            <div class="file-icon">
                                                <?php
                                                $ext = strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION));
                                                $icon_map = [
                                                    'pdf' => 'fa-file-pdf',
                                                    'doc' => 'fa-file-word',
                                                    'docx' => 'fa-file-word',
                                                    'xls' => 'fa-file-excel',
                                                    'xlsx' => 'fa-file-excel',
                                                    'jpg' => 'fa-file-image',
                                                    'jpeg' => 'fa-file-image',
                                                    'png' => 'fa-file-image'
                                                ];
                                                $icon = $icon_map[$ext] ?? 'fa-file';
                                                ?>
                                                <i class="fas <?php echo $icon; ?>"></i>
                                            </div>
                                            <div class="file-info flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($file['original_name']); ?></h6>
                                                <div class="file-meta">
                                                    <div><i class="fas fa-calendar me-1"></i><?php echo date('M d, Y H:i', strtotime($file['uploaded_at'])); ?></div>
                                                    <div><i class="fas fa-user me-1"></i>Uploaded by: <?php echo htmlspecialchars($currentUserName); ?></div>
                                                </div>
                                            </div>
                                            <div class="ms-2 d-flex flex-column gap-1">
                                                <a href="<?php echo $file['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <?php if (!$file['sent_to_driver']): ?>
                                                    <button type="button" class="btn btn-sm btn-success" title="Send to Driver" 
                                                            onclick="openSendModal(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['original_name']); ?>')">
                                                        <i class="fas fa-paper-plane"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="badge bg-success" title="Sent to <?php echo htmlspecialchars($file['driver_name']); ?>">
                                                        <i class="fas fa-check me-1"></i>Sent
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Driver Responses List -->
                <div class="files-card mt-4">
                    <h4 class="mb-3"><i class="fas fa-reply me-2"></i>Files Sent Back by Drivers</h4>
                    <?php if (empty($driver_responses)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No files have been sent back by drivers yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($driver_responses as $resp): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="file-item">
                                        <div class="d-flex align-items-start">
                                            <div class="file-icon">
                                                <i class="fas fa-upload text-success"></i>
                                            </div>
                                            <div class="file-info flex-grow-1">
                                                <h6 class="mb-1">Response to: <?php echo htmlspecialchars($resp['original_file_name']); ?></h6>
                                                <div class="file-meta">
                                                    <div><i class="fas fa-user me-1"></i>Driver: <?php echo htmlspecialchars($resp['driver_name']); ?></div>
                                                    <div><i class="fas fa-calendar me-1"></i><?php echo date('M d, Y H:i', strtotime($resp['uploaded_at'])); ?></div>
                                                </div>
                                            </div>
                                            <div class="ms-2 d-flex flex-column gap-1">
                                                <a href="../../<?php echo $resp['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline-success" title="Download Response">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Send to Driver Modal -->
    <div class="modal fade" id="sendModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-paper-plane me-2"></i>Send File to Driver</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="send_file" value="1">
                        <input type="hidden" name="file_id" id="sendFileId">
                        
                        <div class="mb-3">
                            <label class="form-label">File</label>
                            <input type="text" class="form-control" id="sendFileName" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Select Driver</label>
                            <select class="form-select" name="driver_id" required>
                                <option value="">Choose a driver...</option>
                                <?php foreach ($drivers_list as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Message (Optional)</label>
                            <textarea class="form-control" name="message" rows="3" placeholder="Add a message to accompany the file..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane me-2"></i>Send File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const submitBtn = document.getElementById('submitBtn');
        const chooseFileBtn = document.getElementById('chooseFileBtn');
        const selectedFileName = document.getElementById('selectedFileName');
        const clearFileBtn = document.getElementById('clearFileBtn');

        // Drag and drop functionality
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect();
            }
        });

        // Click to upload
        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });

        fileInput.addEventListener('change', function() {
            if (fileInput.files.length > 0) {
                selectedFileName.textContent = fileInput.files[0].name;
                submitBtn.disabled = false;
                clearFileBtn.style.display = 'inline-block';
            } else {
                selectedFileName.textContent = '';
                submitBtn.disabled = true;
                clearFileBtn.style.display = 'none';
            }
        });

        clearFileBtn.addEventListener('click', function() {
            fileInput.value = '';
            selectedFileName.textContent = '';
            submitBtn.disabled = true;
            clearFileBtn.style.display = 'none';
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Send modal functionality
        function openSendModal(fileId, fileName) {
            document.getElementById('sendFileId').value = fileId;
            document.getElementById('sendFileName').value = fileName;
            const sendModal = new bootstrap.Modal(document.getElementById('sendModal'));
            sendModal.show();
        }
    </script>

    <!-- Audio element for notification sound -->
    <audio id="message-notification-sound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <!-- Message Notification System -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notificationSound = document.getElementById('message-notification-sound');
            let lastMessageCount = 0;
            let messageNotificationInterval;
            let audioContext = null;
            let audioPermissionGranted = false;

            // Function to request audio permission
            function requestAudioPermission() {
                try {
                    if (!audioContext) {
                        audioContext = new(window.AudioContext || window.webkitAudioContext)();
                    }
                    audioPermissionGranted = true;
                    console.log('Audio permission granted');
                } catch (e) {
                    console.log('Audio permission denied:', e);
                }
            }

            // Request permission on any user interaction
            document.addEventListener('click', requestAudioPermission, { once: true });
            document.addEventListener('keydown', requestAudioPermission, { once: true });
            document.addEventListener('touchstart', requestAudioPermission, { once: true });

            // Function to play notification sound
            function playNotificationSound() {
                // Try Web Audio API first (more reliable)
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

                        console.log('Web Audio notification played');
                        return;
                    } catch (e) {
                        console.log('Web Audio failed, trying HTML5 audio:', e);
                    }
                }

                // Fallback to HTML5 audio
                try {
                    if (notificationSound) {
                        notificationSound.currentTime = 0;
                        const playPromise = notificationSound.play();

                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                console.log('HTML5 audio notification played');
                            }).catch(e => {
                                console.log('HTML5 audio failed:', e);
                                // Final fallback - create simple beep
                                createSimpleBeep();
                            });
                        }
                    } else {
                        createSimpleBeep();
                    }
                } catch (e) {
                    console.log('Audio error, using simple beep:', e);
                    createSimpleBeep();
                }
            }

            // Simple beep fallback
            function createSimpleBeep() {
                try {
                    const tempAudio = new Audio('tone/messenger.mp3');
                    tempAudio.volume = 0.3;
                    tempAudio.play().catch(e => console.log('Fallback sound failed:', e));
                } catch (e) {
                    console.log('All audio methods failed:', e);
                }
            }

            // Function to check for new messages
            function checkForNewMessages() {
                const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

                if (!currentUserId) return;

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

                        // Calculate direct message count
                        if (directData.success && directData.counts) {
                            totalUnreadCount += Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                        }

                        // Calculate group message count
                        if (groupData.success && groupData.counts) {
                            totalUnreadCount += Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                        }

                        if (totalUnreadCount > lastMessageCount) {
                            // New messages received
                            const newMessagesCount = totalUnreadCount - lastMessageCount;

                            // Play notification sound
                            playNotificationSound();

                            // Show notification toast
                            if (typeof showToast === 'function') {
                                showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                            }

                            lastMessageCount = totalUnreadCount;
                        } else if (directData.success || groupData.success) {
                            lastMessageCount = totalUnreadCount;
                        }
                    })
                    .catch(error => {
                        console.log('Error checking for new messages:', error);
                    });
            }

            // Start checking for new messages every 5 seconds
            messageNotificationInterval = setInterval(checkForNewMessages, 5000);

            // Also check once on page load
            setTimeout(checkForNewMessages, 1000);

            // Add invisible test buttons (only in development/localhost)
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.hostname.includes('test')) {
                // Test sound button (invisible but clickable)
                const testButton = document.createElement('button');
                testButton.innerHTML = '🔊';
                testButton.style.cssText = 'position:fixed;top:5px;left:5px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                testButton.title = 'Test Sound (Debug)';
                testButton.onclick = function() {
                    console.log('🔊 Test sound button clicked');
                    requestAudioPermission();
                    playNotificationSound();
                };
                document.body.appendChild(testButton);

                // Simulate new message button (invisible but clickable)
                const simulateButton = document.createElement('button');
                simulateButton.innerHTML = '📨';
                simulateButton.style.cssText = 'position:fixed;top:5px;left:30px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                simulateButton.title = 'Simulate New Message (Debug)';
                simulateButton.onclick = function() {
                    console.log('📨 Simulating new message...');
                    // Temporarily set lastMessageCount to 0 to trigger notification
                    const originalCount = lastMessageCount;
                    lastMessageCount = 0;
                    checkForNewMessages();
                    // Restore original count after a short delay
                    setTimeout(() => {
                        lastMessageCount = originalCount;
                    }, 2000);
                };
                document.body.appendChild(simulateButton);

                // Add keyboard shortcuts for testing (Ctrl+Shift+S for sound, Ctrl+Shift+M for message)
                document.addEventListener('keydown', function(e) {
                    if (e.ctrlKey && e.shiftKey) {
                        if (e.key === 'S') {
                            e.preventDefault();
                            console.log('🔊 Keyboard shortcut: Test sound');
                            requestAudioPermission();
                            playNotificationSound();
                        } else if (e.key === 'M') {
                            e.preventDefault();
                            console.log('📨 Keyboard shortcut: Simulate message');
                            const originalCount = lastMessageCount;
                            lastMessageCount = 0;
                            checkForNewMessages();
                            setTimeout(() => {
                                lastMessageCount = originalCount;
                            }, 2000);
                        }
                    }
                });
            }
        });
    </script>
</body>

</html> 