<?php
session_start();
require_once __DIR__ . '/../../../config/db_connect.php';
require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';

// Check if driver is logged in
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

$driver_id = $_SESSION['driver_id'];
$driver_name = $_SESSION['driver_name'] ?? 'Driver';

// Mark all notifications as read when driver visits the page
try {
    $mark_read_stmt = $conn->prepare("
        UPDATE rate_confirmation_notifications 
        SET is_read = 1, read_at = CURRENT_TIMESTAMP 
        WHERE driver_id = ? AND is_read = 0
    ");
    $mark_read_stmt->execute([$driver_id]);
} catch (PDOException $e) {
    // Silently handle error
}

// Fetch rate confirmation files sent to this driver
$stmt = $conn->prepare("
    SELECT 
        f.id,
        f.original_name,
        f.file_path,
        f.file_size,
        f.file_type,
        f.uploaded_at,
        s.sent_at,
        u.name as sent_by_name
    FROM rate_confirmation_sends s
    JOIN rate_confirmation_files f ON s.file_id = f.id
    LEFT JOIN tbluser u ON f.uploaded_by = u.id
    WHERE s.driver_id = ?
    ORDER BY s.sent_at DESC
");
$stmt->execute([$driver_id]);
$rate_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format file sizes
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Get file icon based on file type
function getFileIcon($fileType) {
    $fileType = strtolower($fileType);
    if (strpos($fileType, 'pdf') !== false) {
        return 'fas fa-file-pdf';
    } elseif (strpos($fileType, 'doc') !== false) {
        return 'fas fa-file-word';
    } elseif (strpos($fileType, 'xls') !== false) {
        return 'fas fa-file-excel';
    } elseif (strpos($fileType, 'ppt') !== false) {
        return 'fas fa-file-powerpoint';
    } elseif (strpos($fileType, 'image') !== false || in_array($fileType, ['jpg', 'jpeg', 'png', 'gif', 'bmp'])) {
        return 'fas fa-file-image';
    } else {
        return 'fas fa-file';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Confirmation - Driver Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Theme variables for content */
        :root {
            <?php echo generateThemeCSS($current_content_theme, ''); ?>
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            background: var(--dark-bg);
            margin-left: 280px;
            color: #fff;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 20%, rgba(0, 243, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(157, 0, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .page-container {
            padding: 2rem;
            position: relative;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            position: relative;
        }

        .page-title h1 {
            font-size: 2.2rem;
            color: #ffffff;
            margin-bottom: 0.5rem;
            position: relative;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.5);
        }

        .page-title h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, var(--neon-blue), transparent);
        }

        .page-title p {
            color: #a0aec0;
            font-size: 1.1rem;
        }

        .content-card {
            background: var(--card-bg);
            border-radius: 16px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.05), rgba(157, 0, 255, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .content-card:hover::before {
            opacity: 1;
        }

        .no-files-message {
            text-align: center;
            padding: 3rem 2rem;
            color: #a0aec0;
        }

        .no-files-message i {
            font-size: 4rem;
            color: var(--neon-blue);
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .no-files-message h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #fff;
        }

        .no-files-message p {
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .file-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--neon-blue);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .file-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .file-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 243, 255, 0.2);
        }

        .file-item:hover::before {
            opacity: 1;
        }

        .file-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .file-icon {
            font-size: 2.5rem;
            color: var(--neon-blue);
            min-width: 50px;
            text-align: center;
        }

        .file-details h4 {
            color: #fff;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .file-meta {
            color: #a0aec0;
            font-size: 0.9rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .file-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-meta i {
            color: var(--neon-blue);
            font-size: 0.8rem;
        }

        .download-btn {
            background: linear-gradient(135deg, var(--neon-blue), #0056b3);
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
        }

        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 243, 255, 0.3);
            color: #fff;
            text-decoration: none;
        }

        .download-btn i {
            font-size: 1.1rem;
        }

        .sent-info {
            background: rgba(0, 243, 255, 0.1);
            border-radius: 8px;
            padding: 0.75rem 1rem;
            margin-top: 1rem;
            border-left: 3px solid var(--neon-blue);
        }

        .sent-info p {
            color: #a0aec0;
            font-size: 0.9rem;
            margin: 0;
        }

        .sent-info strong {
            color: #fff;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid var(--glass-border);
        }

        .stat-item .number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--neon-blue);
            margin-bottom: 0.5rem;
        }

        .stat-item .label {
            color: #a0aec0;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0;
            }

            .page-container {
                padding: 1rem;
            }

            .file-header {
                flex-direction: column;
                gap: 1rem;
            }

            .download-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <?php include '../includes/sidebar.php'; ?>

    <div class="page-container">
        <div class="page-header">
            <div class="page-title">
                <h1>Rate Confirmation</h1>
                <p>View and download rate confirmation files sent by dispatch</p>
            </div>
        </div>

        <!-- Statistics Summary -->
        <div class="stats-summary">
            <div class="stat-item">
                <div class="number"><?php echo count($rate_files); ?></div>
                <div class="label">Total Files</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo count(array_filter($rate_files, function($file) { return strtotime($file['sent_at']) >= strtotime('-7 days'); })); ?></div>
                <div class="label">This Week</div>
            </div>
            <div class="stat-item">
                <div class="number"><?php echo count(array_filter($rate_files, function($file) { return strtotime($file['sent_at']) >= strtotime('-30 days'); })); ?></div>
                <div class="label">This Month</div>
            </div>
        </div>

        <div class="content-card">
            <?php if (empty($rate_files)): ?>
                <div class="no-files-message">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h3>No Rate Confirmation Files</h3>
                    <p>You haven't received any rate confirmation files from dispatch yet.<br>
                    Files will appear here once they are sent to you.</p>
                </div>
            <?php else: ?>
                <h3 style="margin-bottom: 1.5rem; color: #fff; font-size: 1.3rem;">
                    <i class="fas fa-file-invoice-dollar" style="color: var(--neon-blue); margin-right: 0.5rem;"></i>
                    Rate Confirmation Files
                </h3>
                <div class="row g-4">
                <?php foreach ($rate_files as $file): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="file-item card h-100 shadow-lg border-0" style="background: rgba(255,255,255,0.07);">
                            <div class="file-header card-body">
                                <div class="file-info d-flex align-items-center mb-3">
                                    <div class="file-icon me-3">
                                        <i class="<?php echo getFileIcon($file['file_type']); ?>"></i>
                                    </div>
                                    <div class="file-details">
                                        <h4 class="card-title mb-1" style="color:#fff; font-size:1.1rem; font-weight:600;">
                                            <?php echo htmlspecialchars($file['original_name']); ?>
                                        </h4>
                                        <div class="file-meta mb-2" style="font-size:0.95rem; color:#a0aec0;">
                                            <span><i class="fas fa-hdd"></i> <?php echo formatFileSize($file['file_size']); ?></span>
                                            <span><i class="fas fa-calendar-alt"></i> Sent: <?php echo date('M d, Y g:i A', strtotime($file['sent_at'])); ?></span>
                                            <span><i class="fas fa-user"></i> By: <?php echo htmlspecialchars($file['sent_by_name'] ?? 'Dispatch'); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <!-- Buttons Column: Download and Send Back -->
                                <div class="d-flex flex-column gap-2 mt-2">
                                    <a href="download_rate_file.php?file=<?php echo $file['id']; ?>" class="download-btn btn btn-primary w-100">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                    <form class="upload-response-form" enctype="multipart/form-data" method="post" action="upload_rate_confirmation_response.php" data-file-id="<?php echo $file['id']; ?>" style="width:100%;">
                                        <input type="hidden" name="rate_file_id" value="<?php echo $file['id']; ?>">
                                        <input type="file" name="response_file" class="form-control form-control-sm d-none" style="display:none;" required>
                                        <a href="#" class="send-back-link download-btn btn w-100" style="background: linear-gradient(135deg, #00c851, #007e33); border: none; color: #fff;">
                                            <i class="fas fa-upload"></i> Send Back
                                        </a>
                                        <div class="upload-status mt-1" style="font-size:0.9rem;"></div>
                                    </form>
                                </div>
                            </div>
                            <div class="sent-info card-footer bg-transparent border-0 pt-0">
                                <p class="mb-0">
                                    <strong>File uploaded:</strong> <?php echo date('M d, Y g:i A', strtotime($file['uploaded_at'])); ?>
                                    <?php if ($file['sent_at'] != $file['uploaded_at']): ?>
                                        <br><strong>Sent to you:</strong> <?php echo date('M d, Y g:i A', strtotime($file['sent_at'])); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add any additional JavaScript functionality here
        // (Removed code that prevented default on .file-item clicks)

        // Modern file upload: open dialog on button click, upload on file select
        document.querySelectorAll('.upload-response-form').forEach(function(form) {
            const fileInput = form.querySelector('input[type="file"]');
            const sendLink = form.querySelector('.send-back-link');
            const statusDiv = form.querySelector('.upload-status');
            let uploading = false;
            sendLink.addEventListener('click', function(e) {
                if (uploading) {
                    e.preventDefault();
                    return;
                }
                e.preventDefault();
                fileInput.click();
            });
            fileInput.addEventListener('change', function() {
                if (!fileInput.files.length || uploading) return;
                uploading = true;
                sendLink.classList.add('disabled');
                sendLink.style.pointerEvents = 'none';
                statusDiv.textContent = 'Uploading...';
                const formData = new FormData(form);
                fetch('upload_rate_confirmation_response.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    uploading = false;
                    sendLink.classList.remove('disabled');
                    sendLink.style.pointerEvents = '';
                    if (data.success) {
                        statusDiv.textContent = 'File sent back successfully!';
                        statusDiv.style.color = 'limegreen';
                        fileInput.value = '';
                    } else {
                        statusDiv.textContent = data.error || 'Upload failed.';
                        statusDiv.style.color = 'red';
                    }
                })
                .catch(() => {
                    uploading = false;
                    sendLink.classList.remove('disabled');
                    sendLink.style.pointerEvents = '';
                    statusDiv.textContent = 'Upload failed.';
                    statusDiv.style.color = 'red';
                });
            });
        });
    </script>

    <!-- Audio element for notification sound -->
    <audio id="message-notification-sound" preload="auto">
        <source src="../tone/messenger.mp3" type="audio/mpeg">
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
                console.log('Attempting to play notification sound...');
                
                // Try HTML5 audio first (messenger.mp3)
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

                        console.log('✅ Web Audio notification played successfully');
                        return;
                    } catch (e) {
                        console.log('❌ Web Audio failed, trying HTML5 audio:', e);
                    }
                } else {
                    console.log('⚠️ Web Audio not available or permission not granted');
                }

                // Fallback to HTML5 audio
                try {
                    if (notificationSound) {
                        notificationSound.currentTime = 0;
                        notificationSound.volume = 0.5;
                        const playPromise = notificationSound.play();

                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                console.log('✅ HTML5 audio notification played successfully');
                            }).catch(e => {
                                console.log('❌ HTML5 audio failed:', e);
                                // Final fallback - create simple beep
                                createSimpleBeep();
                            });
                        }
                    } else {
                        console.log('⚠️ No notification sound element found, using simple beep');
                        createSimpleBeep();
                    }
                } catch (e) {
                    console.log('❌ Audio error, using simple beep:', e);
                    createSimpleBeep();
                }
            }

            // Simple beep fallback
            function createSimpleBeep() {
                try {
                    console.log('🔊 Creating fallback sound...');
                    const tempAudio = new Audio('../tone/messenger.mp3');
                    tempAudio.volume = 0.5;
                    tempAudio.play().then(() => {
                        console.log('✅ Fallback sound played successfully');
                    }).catch(e => {
                        console.log('❌ Fallback sound failed:', e);
                        // Last resort - try browser notification
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('New Message', { body: 'You have a new message' });
                        }
                    });
                } catch (e) {
                    console.log('❌ All audio methods failed:', e);
                }
            }

            // Function to check for new messages
            function checkForNewMessages() {
                const currentUserId = <?php echo json_encode($_SESSION['driver_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'driver'); ?>;

                if (!currentUserId) {
                    console.log('⚠️ No current user ID found');
                    return;
                }
                
                console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

                // Fetch both direct and group unread message counts
                Promise.all([
                        // Direct messages
                        fetch('../../../ajax/messages_handler.php', {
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
                        fetch('../../../ajax/messages_handler.php', {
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

                        if (totalUnreadCount > lastMessageCount) {
                            // New messages received
                            const newMessagesCount = totalUnreadCount - lastMessageCount;
                            console.log(`🎉 New messages detected: ${newMessagesCount}`);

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
                        console.log('❌ Error checking for new messages:', error);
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

