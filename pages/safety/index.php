<?php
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
    <title>Dashboard - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <?php
            // Use $user_name from sidebar if available, otherwise fetch from DB
            if (!isset($user_name) || !$user_name) {
                $user_name = '';
                if (isset($_SESSION['user_id'])) {
                    if (!isset($conn)) {
                        require_once __DIR__ . '/../../config/db_connect.php';
                    }
                    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row && isset($row['name'])) {
                        $user_name = $row['name'];
                    }
                }
            }
            ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="card w-100 mb-4">
                        <div class="card-body">
                            <h4 class="card-title text-primary fw-bold mb-2" style="letter-spacing:1px;">Welcome</h4>
                            <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($user_name ?: ''); ?></h3>
                            <div class="text-secondary" style="font-size:1.1rem;">Manage Your Dashboard</div>
                        </div>
                    </div>
                </div>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-gradient-success text-white border-0">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1">Hired Drivers</h6>
                                    <h2 class="mb-0 fw-bold" id="hiredDriversCount">0</h2>
                                </div>
                                <div class="fs-1 opacity-75">
                                    <i class="bi bi-person-check"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-gradient-warning text-white border-0">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1">Upcoming Maintenance</h6>
                                    <h2 class="mb-0 fw-bold" id="upcomingMaintenanceCount">0</h2>
                                </div>
                                <div class="fs-1 opacity-75">
                                    <i class="bi bi-tools"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-gradient-danger text-white border-0">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1">Safety Alerts</h6>
                                    <h2 class="mb-0 fw-bold" id="safetyAlertsCount">0</h2>
                                </div>
                                <div class="fs-1 opacity-75">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-gradient-info text-white border-0">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1">Pending Applications</h6>
                                    <h2 class="mb-0 fw-bold" id="pendingApplicationsCount">0</h2>
                                </div>
                                <div class="fs-1 opacity-75">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Recent Activity -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Recent Safety Alerts</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Driver</th>
                                                <th>Type</th>
                                                <th>Severity</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody id="recentSafetyAlertsBody">
                                            <!-- Dynamic rows -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Upcoming Maintenance</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Type</th>
                                                <th>Description</th>
                                                <th>Due Date</th>
                                            </tr>
                                        </thead>
                                        <tbody id="upcomingMaintenanceBody">
                                            <!-- Dynamic rows -->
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function fetchRecentSafetyAlerts() {
            fetch('api/safety_alerts.php')
                .then(res => res.json())
                .then(data => {
                    console.log('Recent safety alerts raw data:', data);
                    const tbody = document.getElementById('recentSafetyAlertsBody');
                    tbody.innerHTML = '';
                    let alerts = [];
                    if (Array.isArray(data)) {
                        alerts = data;
                    } else if (Array.isArray(data.alerts)) {
                        alerts = data.alerts;
                    }
                    // Optionally filter for recent alerts (e.g., last 30 days)
                    // const now = new Date();
                    // alerts = alerts.filter(a => new Date(a.alert_date) >= new Date(now.getFullYear(), now.getMonth(), now.getDate() - 30));
                    alerts.slice(0, 5).forEach(alert => {
                        tbody.innerHTML += `<tr>
                            <td>${alert.driver_name && alert.driver_name.trim() ? alert.driver_name : 'Unknown'}</td>
                            <td>${alert.alert_type || ''}</td>
                            <td><span class="badge ${getSeverityClass(alert.severity)}">${alert.severity || ''}</span></td>
                            <td>${formatDate(alert.alert_date)}</td>
                        </tr>`;
                    });
                    if (tbody.innerHTML === '') {
                        tbody.innerHTML = '<tr><td colspan="4" class="text-muted">No recent alerts found.</td></tr>';
                    }
                });
        }

        function getSeverityClass(severity) {
            switch ((severity || '').toLowerCase()) {
                case 'minor':
                    return 'bg-primary';
                case 'repeat':
                    return 'bg-warning';
                case 'critical':
                    return 'bg-danger';
                default:
                    return 'bg-secondary';
            }
        }

        function formatDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            return d.toLocaleDateString(undefined, {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
        document.addEventListener('DOMContentLoaded', fetchRecentSafetyAlerts);

        function fetchUpcomingMaintenance() {
            fetch('api/maintenance_schedules.php')
                .then(res => res.json())
                .then(data => {
                    console.log('Upcoming maintenance raw data:', data);
                    const tbody = document.getElementById('upcomingMaintenanceBody');
                    tbody.innerHTML = '';
                    let maints = [];
                    if (Array.isArray(data)) {
                        maints = data;
                    } else if (Array.isArray(data.schedules)) {
                        maints = data.schedules;
                    }
                    // Filter for non-completed, upcoming schedules and sort by next service date ascending
                    maints = maints.filter(m => (m.status && m.status.toLowerCase() !== 'completed') && m.next_service_date && new Date(m.next_service_date) >= new Date())
                        .sort((a, b) => new Date(a.next_service_date) - new Date(b.next_service_date));
                    maints.slice(0, 5).forEach(m => {
                        tbody.innerHTML += `<tr>
                        <td>${m.maintenance_type || ''}</td>
                        <td>${m.notes || ''}</td>
                        <td>${formatDate(m.next_service_date)}</td>
                    </tr>`;
                    });
                    if (tbody.innerHTML === '') {
                        tbody.innerHTML = '<tr><td colspan="3" class="text-muted">No upcoming maintenance found.</td></tr>';
                    }
                });
        }
        document.addEventListener('DOMContentLoaded', fetchUpcomingMaintenance);

        function fetchHiredDriversCount() {
            fetch('api/driver_applications.php?action=list')
                .then(res => res.json())
                .then(data => {
                    let count = 0;
                    if (data && Array.isArray(data.applications)) {
                        // Log all statuses for debugging
                        console.log('Statuses:', data.applications.map(app => app.status));
                        count = data.applications.filter(app => (app.status || '').toLowerCase() === 'hired').length;
                    }
                    document.getElementById('hiredDriversCount').textContent = count;
                });
        }
        document.addEventListener('DOMContentLoaded', fetchHiredDriversCount);

        function fetchUpcomingMaintenanceCount() {
            fetch('api/maintenance_schedules.php')
                .then(res => res.json())
                .then(data => {
                    let maints = [];
                    if (Array.isArray(data)) {
                        maints = data;
                    } else if (Array.isArray(data.schedules)) {
                        maints = data.schedules;
                    }
                    // Only count non-completed, upcoming schedules
                    const count = maints.filter(m =>
                        (m.status && m.status.toLowerCase() !== 'completed') &&
                        m.next_service_date && new Date(m.next_service_date) >= new Date()
                    ).length;
                    document.getElementById('upcomingMaintenanceCount').textContent = count;
                });
        }
        document.addEventListener('DOMContentLoaded', fetchUpcomingMaintenanceCount);

        function fetchSafetyAlertsCount() {
            fetch('api/safety_alerts.php')
                .then(res => res.json())
                .then(data => {
                    let alerts = [];
                    if (Array.isArray(data)) {
                        alerts = data;
                    } else if (Array.isArray(data.alerts)) {
                        alerts = data.alerts;
                    }
                    document.getElementById('safetyAlertsCount').textContent = alerts.length;
                });
        }
        document.addEventListener('DOMContentLoaded', fetchSafetyAlertsCount);

        function fetchPendingApplicationsCount() {
            fetch('api/driver_applications.php?action=list')
                .then(res => res.json())
                .then(data => {
                    let count = 0;
                    if (data && Array.isArray(data.applications)) {
                        // Log all statuses for debugging
                        console.log('Statuses:', data.applications.map(app => app.status));
                        count = data.applications.filter(app => (app.status || '').toLowerCase() === 'pending').length;
                    }
                    document.getElementById('pendingApplicationsCount').textContent = count;
                });
        }
        document.addEventListener('DOMContentLoaded', fetchPendingApplicationsCount);

        function fetchMaintenanceScheduleStats() {
            fetch('api/maintenance_schedules.php')
                .then(res => res.json())
                .then(data => {
                    let maints = [];
                    if (Array.isArray(data)) {
                        maints = data;
                    } else if (Array.isArray(data.schedules)) {
                        maints = data.schedules;
                    }
                    const now = new Date();
                    // Only non-completed
                    const active = maints.filter(m => m.status && m.status.toLowerCase() !== 'completed' && m.next_service_date);
                    const overdue = active.filter(m => new Date(m.next_service_date) < now).length;
                    const upcoming = active.filter(m => new Date(m.next_service_date) >= now).length;
                    // Completed this month
                    const completedThisMonth = maints.filter(m => m.status && m.status.toLowerCase() === 'completed' && m.completed_at && (new Date(m.completed_at)).getMonth() === now.getMonth() && (new Date(m.completed_at)).getFullYear() === now.getFullYear()).length;
                    // Update dashboard
                    document.getElementById('upcomingMaintenanceCount').textContent = upcoming;
                    if (document.getElementById('overdueMaintenanceCount')) {
                        document.getElementById('overdueMaintenanceCount').textContent = overdue;
                    }
                    if (document.getElementById('completedMaintenanceCount')) {
                        document.getElementById('completedMaintenanceCount').textContent = completedThisMonth;
                    }
                });
        }
        document.addEventListener('DOMContentLoaded', fetchMaintenanceScheduleStats);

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