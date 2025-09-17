<?php
session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}
require_once '../../../config/db_connect.php';
require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';
$driver_id = $_SESSION['driver_id'];

// Fetch maintenance history for this driver
$maintenance_stmt = $conn->prepare('
    SELECT id, maintenance_date, vehicle_type, description, status, notes
    FROM maintenance
    WHERE driver_id = ?
    ORDER BY maintenance_date DESC
');
$maintenance_stmt->execute([$driver_id]);
$maintenance_records = $maintenance_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch upcoming scheduled maintenance for this driver
$today = date('Y-m-d');
$upcoming_stmt = $conn->prepare('
    SELECT id, vehicle_id, maintenance_type, next_service_date, frequency_value, frequency_unit, status, notes
    FROM maintenance_schedules
    WHERE driver_id = ? AND next_service_date >= ?
    ORDER BY next_service_date ASC
');
$upcoming_stmt->execute([$driver_id, $today]);
$upcoming_records = $upcoming_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance | Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --neon-primary: #00f3ff;
            --neon-secondary: #9d00ff;
            --dark-bg: #0a0a1f;
            --card-bg: rgba(16, 16, 40, 0.6);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --neon-blue: var(--neon-primary);
        }

        body {
            background: var(--dark-bg);
            margin-left: 280px;
            color: #fff;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .main-content {
            padding: 2rem;
            position: relative;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2rem;
            color: #fff;
            margin: 0;
        }

        .maintenance-section {
            margin-bottom: 2.5rem;
        }

        .card {
            background: var(--card-bg);
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--glass-border);
        }

        .maintenance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }

        .maintenance-table th,
        .maintenance-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--glass-border);
            color: #cbd5e0;
        }

        .maintenance-table th {
            background: var(--glass-bg);
            font-weight: 600;
            color: #fff;
        }

        .maintenance-table tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            padding: 0.3em 0.8em;
            border-radius: 0.7em;
            font-size: 0.95em;
            font-weight: 600;
            color: #fff;
        }

        .status-completed {
            background: #22c55e;
        }

        .status-pending {
            background: #f59e42;
        }

        .status-inprogress {
            background: #6366f1;
        }

        .add-btn {
            background: var(--neon-primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 1.5rem;
            transition: background 0.2s;
        }

        .add-btn:hover {
            background: var(--neon-secondary);
            color: #fff;
        }

        .content-theme-switcher h4 {
            color: #fff;
            font-size: 0.9rem;
            margin-bottom: 0.8rem;
            opacity: 0.8;
        }

        .content-theme-form select {
            width: 100%;
            padding: 0.8rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: #fff;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .content-theme-form select option {
            background: var(--dark-bg);
            color: #fff;
            padding: 0.8rem;
        }

        @media (max-width: 900px) {
            body {
                margin-left: 0;
            }

            .main-content {
                padding: 1rem;
            }
        }
    </style>
</head>

<body>
    <?php // Sidebar is already included above 
    ?>
    <div class="main-content">
        <div class="page-header">
            <i class="fas fa-tools fa-2x" style="color:var(--neon-primary);"></i>
            <h1>Maintenance</h1>
        </div>
        <div class="maintenance-section">
            <!-- Removed Add Maintenance button -->
            <div class="card">
                <h2 class="mb-3" style="color:#fff;font-size:1.3rem;"><i class="fas fa-calendar-alt"></i> Upcoming Scheduled Maintenance</h2>
                <?php if (empty($upcoming_records)): ?>
                    <div class="text-center" style="color: #a0aec0;">No upcoming scheduled maintenance found.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="maintenance-table">
                            <thead>
                                <tr>
                                    <th>Next Service Date</th>
                                    <th>Vehicle ID</th>
                                    <th>Maintenance Type</th>
                                    <th>Frequency</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_records as $rec): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($rec['next_service_date']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['vehicle_id']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['maintenance_type']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['frequency_value'] . ' ' . $rec['frequency_unit']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['status']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['notes']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="maintenance-section">
            <div class="card">
                <h2 class="mb-3" style="color:#fff;font-size:1.3rem;"><i class="fas fa-history"></i> Maintenance History</h2>
                <?php if (empty($maintenance_records)): ?>
                    <div class="text-center" style="color: #a0aec0;">No maintenance records found.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="maintenance-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Vehicle Type</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance_records as $rec): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($rec['maintenance_date']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['vehicle_type']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['description']); ?></td>
                                        <td>
                                            <?php
                                            $status = strtolower($rec['status']);
                                            $badge = 'status-pending';
                                            if ($status === 'completed') $badge = 'status-completed';
                                            elseif ($status === 'in progress') $badge = 'status-inprogress';
                                            ?>
                                            <span class="status-badge <?php echo $badge; ?>"><?php echo ucfirst($rec['status']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($rec['notes']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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
                            <select class="form-select" name="driver_id" readonly>
                                <option value="<?php echo htmlspecialchars($driver_id); ?>">
                                    <?php echo htmlspecialchars($_SESSION['driver_name'] ?? 'Current Driver'); ?>
                                </option>
                            </select>
                        </div>
                        <!-- ... existing code ... -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <!-- Message Notification System -->
    <div id="messageNotification" class="message-notification" style="display: none;">
        <div class="notification-content">
            <i class="fas fa-envelope"></i>
            <span id="notificationText">You have <span id="unreadCount">0</span> new message(s)</span>
            <div class="notification-actions">
                <button onclick="viewMessages()" class="btn-view">View Messages</button>
                <button onclick="dismissNotification()" class="btn-dismiss">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <style>
        .message-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            max-width: 350px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideInRight 0.5s ease-out;
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-content i {
            font-size: 1.2rem;
            color: #fff;
        }

        .notification-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .btn-view {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        .btn-dismiss {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 6px 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-dismiss:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .message-notification.hide {
            animation: slideOutRight 0.5s ease-in forwards;
        }
    </style>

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
                if (audioPermissionGranted) return;
                
                try {
                    if (typeof AudioContext !== 'undefined' || typeof webkitAudioContext !== 'undefined') {
                        audioContext = new (AudioContext || webkitAudioContext)();
                        console.log('🔊 Audio context created successfully');
                        audioPermissionGranted = true;
                    }
                } catch (error) {
                    console.log('⚠️ Could not create audio context:', error);
                }
            }

            // Request permission on any user interaction
            document.addEventListener('click', requestAudioPermission, { once: true });
            document.addEventListener('keydown', requestAudioPermission, { once: true });
            document.addEventListener('touchstart', requestAudioPermission, { once: true });

            // Function to play notification sound
            function playNotificationSound() {
                console.log('🔊 Attempting to play notification sound...');
                
                // Try HTML5 Audio first (messenger.mp3)
                if (notificationSound) {
                    try {
                        notificationSound.volume = 0.5;
                        notificationSound.currentTime = 0;
                        const playPromise = notificationSound.play();
                        
                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                console.log('🔊 HTML5 Audio sound played successfully');
                            }).catch(error => {
                                console.log('⚠️ HTML5 Audio failed:', error);
                                playWebAudioFallback();
                            });
                        }
                    } catch (error) {
                        console.log('⚠️ HTML5 Audio error:', error);
                        playWebAudioFallback();
                    }
                } else {
                    console.log('⚠️ No audio element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            }

            // Web Audio API fallback
            function playWebAudioFallback() {
                if (audioContext && audioContext.state === 'running') {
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
                        
                        console.log('🔊 Web Audio fallback played successfully');
                    } catch (error) {
                        console.log('⚠️ Web Audio fallback failed:', error);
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
                        console.log('🔊 Fallback beep played successfully');
                    }).catch(error => {
                        console.log('⚠️ Fallback beep failed:', error);
                        // Final fallback: browser notification
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('New Message', { body: 'You have a new message!' });
                        }
                    });
                } catch (error) {
                    console.log('⚠️ All audio methods failed:', error);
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
    <script>
        function updateThemeClass() {
            const contentTheme = document.querySelector("select[name='content_theme']").value;
            document.body.dataset.theme = contentTheme;
        }
        document.addEventListener("DOMContentLoaded", updateThemeClass);
        document.querySelector("select[name='content_theme']").addEventListener("change", updateThemeClass);
    </script>
</body>

</html>

