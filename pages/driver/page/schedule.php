<?php
// pages/driver/page/schedule.php
require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';
$driver_name = $_SESSION['driver_name'] ?? 'Driver';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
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
        .dashboard-container {
            padding: 2rem;
            position: relative;
        }
        .page-header {
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 1.5rem;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.5);
        }
        .calendar-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 24px rgba(35,41,70,0.07);
            color: #232946;
        }
        .content-theme-switcher {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            z-index: 100;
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
        .content-theme-form select:hover {
            border-color: var(--neon-primary);
        }
        .content-theme-form select:focus {
            outline: none;
            border-color: var(--neon-primary);
            box-shadow: 0 0 0 2px rgba(0, 243, 255, 0.2);
        }
        .content-theme-form select option {
            background: var(--dark-bg);
            color: #fff;
            padding: 0.8rem;
        }
        @media (max-width: 768px) {
            body { margin-left: 80px; }
            .dashboard-container { padding: 1rem; }
            .page-header { font-size: 1.8rem; }
        }
    </style>
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
</head>
<body>
    <div class="content-theme-switcher">
        <h4>Content Theme</h4>
        <form method="POST" class="content-theme-form">
            <select name="content_theme" onchange="this.form.submit()">
                <?php foreach ($themes['content'] as $key => $theme): ?>
                    <option value="<?php echo $key; ?>" <?php echo $_SESSION['content_theme'] === $key ? 'selected' : ''; ?>>
                        <?php echo $theme['name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="change_theme" value="1">
        </form>
    </div>
    <div class="dashboard-container">
        <div class="page-header mb-4">
            <i class="fas fa-calendar-alt me-2"></i>Schedule
        </div>
        <div class="calendar-card">
            <div id='calendar'></div>
        </div>
    </div>
<!-- Add Event Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="eventModalLabel">Set Availability</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="eventForm">
            <input type="hidden" id="eventStartDate" name="startDate">
            <input type="hidden" id="eventEndDate" name="endDate">
            <div class="mb-3">
                <label for="eventTitle" class="form-label">Title / Note</label>
                <input type="text" class="form-control" id="eventTitle" name="title" placeholder="e.g., Personal day, On duty">
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="availability" id="statusAvailable" value="Available" checked>
                    <label class="form-check-label" for="statusAvailable">Available</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="availability" id="statusUnavailable" value="Unavailable">
                    <label class="form-check-label" for="statusUnavailable">Unavailable</label>
                </div>
            </div>
             <div class="mb-3 form-check form-switch">
                <input class="form-check-input" type="checkbox" id="allDaySwitch" checked>
                <label class="form-check-label" for="allDaySwitch">All day</label>
            </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" id="saveEvent">Save</button>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var calendarEl = document.getElementById('calendar');
        var eventModal = new bootstrap.Modal(document.getElementById('eventModal'));
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            editable: true,
            selectable: true,
            select: function(info) {
                document.getElementById('eventForm').reset();
                document.getElementById('eventStartDate').value = info.startStr;
                document.getElementById('eventEndDate').value = info.endStr;
                eventModal.show();
            },
            events: [ 
                { title: 'Available', start: '2024-07-29', end: '2024-08-02', backgroundColor: '#28a745', borderColor: '#28a745' },
                { title: 'Unavailable', start: '2024-08-05', backgroundColor: '#dc3545', borderColor: '#dc3545' }
            ]
        });
        calendar.render();
        document.getElementById('saveEvent').addEventListener('click', function() {
            const title = document.getElementById('eventTitle').value;
            const status = document.querySelector('input[name="availability"]:checked').value;
            const startDate = document.getElementById('eventStartDate').value;
            const endDate = document.getElementById('eventEndDate').value;
            const allDay = document.getElementById('allDaySwitch').checked;
            if (status) {
                calendar.addEvent({
                    title: title || status,
                    start: startDate,
                    end: endDate,
                    allDay: allDay,
                    backgroundColor: status === 'Available' ? '#28a745' : '#dc3545',
                    borderColor: status === 'Available' ? '#28a745' : '#dc3545'
                });
            }
            eventModal.hide();
        });

        // Message Notification System
        const notificationSound = document.createElement('audio');
        notificationSound.id = 'message-notification-sound';
        notificationSound.preload = 'auto';
        notificationSound.innerHTML = '<source src="../tone/messenger.mp3" type="audio/mpeg">';
        document.body.appendChild(notificationSound);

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
</body>
</html> 

