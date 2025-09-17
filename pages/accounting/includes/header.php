<?php include 'theme-config.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounting - Dashboard</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --color-primary: <?php echo $current_theme['primary']; ?>;
            --color-secondary: <?php echo $current_theme['secondary']; ?>;
            --color-accent: <?php echo $current_theme['accent']; ?>;
            --color-background: <?php echo $current_theme['background']; ?>;
            --color-text: <?php echo $current_theme['text']; ?>;
            --color-card: <?php echo $current_theme['card']; ?>;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--color-background);
            color: var(--color-text);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #1f2937;
        }

        ::-webkit-scrollbar-thumb {
            background: #4b5563;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #6b7280;
        }

        /* Sidebar Scrollbar - Completely Hidden */
        .sidebar-scroll::-webkit-scrollbar {
            width: 0px;
            display: none;
        }

        .sidebar-scroll::-webkit-scrollbar-track {
            display: none;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb {
            display: none;
        }

        /* Hide scrollbar completely */
        .sidebar-scroll {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        /* Glassmorphism Effect */
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Gradient Animations */
        .gradient-animate {
            background-size: 200% 200%;
            animation: gradient 15s ease infinite;
        }

        @keyframes gradient {
            0% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }

            100% {
                background-position: 0% 50%;
            }
        }

        /* Theme-specific styles */
        .theme-primary {
            color: var(--color-primary);
        }

        .theme-secondary {
            color: var(--color-secondary);
        }

        .theme-accent {
            color: var(--color-accent);
        }

        .theme-bg {
            background-color: var(--color-background);
        }

        .theme-text {
            color: var(--color-text);
        }

        .theme-card {
            background-color: var(--color-card);
        }

        .theme-primary-bg {
            background-color: var(--color-primary);
        }

        .theme-secondary-bg {
            background-color: var(--color-secondary);
        }

        .theme-accent-bg {
            background-color: var(--color-accent);
        }

        .theme-border-primary {
            border-color: var(--color-primary);
        }

        .theme-border-secondary {
            border-color: var(--color-secondary);
        }

        .theme-border-accent {
            border-color: var(--color-accent);
        }

        .theme-hover-primary:hover {
            background-color: var(--color-primary);
        }

        .theme-hover-secondary:hover {
            background-color: var(--color-secondary);
        }

        .theme-hover-accent:hover {
            background-color: var(--color-accent);
        }
    </style>
</head>

<body class="min-h-screen">
    <!-- Theme Switcher -->
    <div class="fixed top-4 right-4 z-50">
        <div class="relative group">
            <button class="p-2 rounded-lg bg-white shadow-lg hover:shadow-xl transition-all duration-200 flex items-center space-x-2">
                <i class="fas fa-palette text-lg" style="color: var(--color-primary);"></i>
                <span class="text-sm font-medium" style="color: var(--color-text);">Theme</span>
                <i class="fas fa-chevron-down text-xs" style="color: var(--color-text);"></i>
            </button>

            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform origin-top-right">
                <form method="POST" class="py-2">
                    <?php foreach ($themes as $key => $theme): ?>
                        <button type="submit" name="change_theme" value="<?php echo $key; ?>"
                            class="w-full px-4 py-2 text-left hover:bg-gray-100 transition-colors duration-200 flex items-center space-x-2 <?php echo $key === $_SESSION['theme'] ? 'bg-gray-50' : ''; ?>">
                            <div class="w-4 h-4 rounded-full" style="background-color: <?php echo $theme['primary']; ?>"></div>
                            <span class="text-sm" style="color: var(--color-text);"><?php echo $theme['name']; ?></span>
                            <?php if ($key === $_SESSION['theme']): ?>
                                <i class="fas fa-check ml-auto text-sm" style="color: var(--color-primary);"></i>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Content Wrapper -->
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content Area -->
        <div class="flex-1 ml-64 p-8 transition-all duration-300">
            <!-- Content will be injected here -->
            <div class="max-w-7xl mx-auto">

                <!-- Note Notification Pop-up Container (for multiple notes) -->
                <div id="note-notification-container" class="fixed top-5 right-5 flex flex-col space-y-3 z-50"></div>

                <!-- Message Notification Container -->
                <div id="message-notification-container" class="fixed top-5 right-5 flex flex-col space-y-3 z-50"></div>

                <!-- Audio element for notification sound -->
                <audio id="message-notification-sound" preload="auto">
                    <source src="../../assets/sounds/notification.mp3" type="audio/mpeg">
                    <source src="../../assets/sounds/notification.wav" type="audio/wav">
                </audio>



                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const container = document.getElementById('note-notification-container');
                        let notificationInterval;
                        let blinkerIntervals = {};
                        let currentNotes = {};

                        function stopBlinking(noteId) {
                            if (blinkerIntervals[noteId]) clearInterval(blinkerIntervals[noteId]);
                            const popup = document.getElementById('note-popup-' + noteId);
                            if (popup) popup.style.display = 'none';
                        }

                        function showNotification(note) {
                            // If already shown, do nothing
                            if (document.getElementById('note-popup-' + note.id)) return;

                            // Create notification element
                            const popup = document.createElement('div');
                            popup.id = 'note-popup-' + note.id;
                            popup.className = 'w-80 bg-white p-4 rounded-lg shadow-lg border transition-opacity duration-300';
                            popup.style.display = 'block';

                            popup.innerHTML = `
                                <div class="flex justify-between items-center mb-2">
                                    <h4 class="font-bold text-gray-800">
                                        <i class='fas fa-bell mr-2 text-yellow-500'></i>Note Reminder
                                    </h4>
                                </div>
                                <p class="text-gray-700 mb-4">${note.content}</p>
                                <div class="flex justify-end space-x-2">
                                    <button class="snooze-btn px-3 py-1 text-sm bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">Snooze (15m)</button>
                                    <button class="dismiss-btn px-3 py-1 text-sm bg-blue-500 text-white rounded-md hover:bg-blue-600">Dismiss</button>
                                </div>
                            `;

                            // Add to container
                            container.appendChild(popup);

                            // Blinking effect
                            blinkerIntervals[note.id] = setInterval(() => {
                                popup.style.display = (popup.style.display === 'none' ? 'block' : 'none');
                            }, 5000);

                            // Snooze logic
                            popup.querySelector('.snooze-btn').onclick = () => {
                                stopBlinking(note.id);
                                // Snooze for 15 minutes
                                const snoozeUntil = Date.now() + 15 * 60 * 1000;
                                sessionStorage.setItem('snoozed_note_' + note.id, snoozeUntil);
                                // Remove popup from DOM
                                popup.remove();
                            };

                            // Dismiss logic
                            popup.querySelector('.dismiss-btn').onclick = () => {
                                stopBlinking(note.id);
                                // Remove popup from DOM
                                popup.remove();
                                // Permanently dismiss via AJAX
                                const formData = new FormData();
                                formData.append('note_id', note.id);
                                fetch('ajax/dismiss_note_notification.php', {
                                        method: 'POST',
                                        body: formData
                                    })
                                    .then(response => response.json())
                                    .then(data => {
                                        if (!data.success) {
                                            console.error('Failed to dismiss notification:', data.message);
                                        }
                                    })
                                    .catch(error => console.error('Error dismissing notification:', error));
                            };
                        }

                        function fetchDueNotes() {
                            fetch('ajax/get_due_notes.php')
                                .then(response => response.json())
                                .then(data => {
                                    // Remove all popups that are not in the new data
                                    const newIds = (data.notes || []).map(n => n.id.toString());
                                    Array.from(container.children).forEach(child => {
                                        const id = child.id.replace('note-popup-', '');
                                        if (!newIds.includes(id)) {
                                            child.remove();
                                            stopBlinking(id);
                                        }
                                    });

                                    // Show all due notes
                                    (data.notes || []).forEach(note => {
                                        const noteId = note.id;
                                        // Check if snoozed
                                        const snoozeUntil = sessionStorage.getItem('snoozed_note_' + noteId);
                                        if (snoozeUntil && Date.now() < snoozeUntil) {
                                            // If snoozed, remove popup if exists
                                            const popup = document.getElementById('note-popup-' + noteId);
                                            if (popup) popup.remove();
                                            stopBlinking(noteId);
                                            return;
                                        }
                                        showNotification(note);
                                    });
                                })
                                .catch(error => console.error('Error fetching due notes:', error));
                        }

                        // Check for due notes every 30 seconds
                        notificationInterval = setInterval(fetchDueNotes, 30000);
                        // Also run once on page load
                        fetchDueNotes();
                    });
                </script>

                <!-- Message Notification System -->
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const messageContainer = document.getElementById('message-notification-container');
                        const notificationSound = document.getElementById('message-notification-sound');
                        let lastMessageCount = 0;
                        let messageNotificationInterval;
                        let messageNotifications = {};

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
                        document.addEventListener('click', requestAudioPermission, {
                            once: true
                        });
                        document.addEventListener('keydown', requestAudioPermission, {
                            once: true
                        });
                        document.addEventListener('touchstart', requestAudioPermission, {
                            once: true
                        });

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
                                const tempAudio = new Audio();
                                tempAudio.src = 'data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OScTgwOUarm7blmGgU7k9n1unEiBC13yO/eizEIHWq+8+OWT';
                                tempAudio.volume = 0.3;
                                tempAudio.play().catch(e => console.log('Simple beep failed:', e));
                            } catch (e) {
                                console.log('All audio methods failed:', e);
                            }
                        }

                        // Function to show message notification
                        function showMessageNotification(message) {
                            const notificationId = 'msg-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);

                            // Create notification element
                            const popup = document.createElement('div');
                            popup.id = notificationId;
                            popup.className = 'w-80 bg-white p-4 rounded-lg shadow-lg border-l-4 border-blue-500 transition-all duration-300 transform translate-x-full';
                            popup.style.display = 'block';

                            // Get sender name and type
                            const senderName = message.sender_name || 'Unknown User';
                            const senderType = message.sender_type || 'User';
                            const messagePreview = message.message ? message.message.substring(0, 100) + (message.message.length > 100 ? '...' : '') : 'New message';

                            popup.innerHTML = `
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white text-sm font-bold mr-2">
                                            ${senderName.charAt(0).toUpperCase()}
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-gray-800 text-sm">${senderName}</h4>
                                            <p class="text-xs text-gray-500">${senderType}</p>
                                        </div>
                                    </div>
                                    <button class="close-notification text-gray-400 hover:text-gray-600 text-lg font-bold" onclick="this.parentElement.parentElement.parentElement.remove()">&times;</button>
                                </div>
                                <p class="text-gray-700 text-sm mb-3">${messagePreview}</p>
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-gray-500">${new Date().toLocaleTimeString()}</span>
                                    <button class="view-message-btn px-3 py-1 text-xs bg-blue-500 text-white rounded-md hover:bg-blue-600 transition-colors">
                                        View Message
                                    </button>
                                </div>
                            `;

                            // Add to container
                            messageContainer.appendChild(popup);

                            // Animate in
                            setTimeout(() => {
                                popup.classList.remove('translate-x-full');
                            }, 100);

                            // Auto remove after 8 seconds
                            setTimeout(() => {
                                if (popup.parentNode) {
                                    popup.classList.add('translate-x-full');
                                    setTimeout(() => {
                                        if (popup.parentNode) {
                                            popup.remove();
                                        }
                                    }, 300);
                                }
                            }, 8000);

                            // View message button functionality
                            popup.querySelector('.view-message-btn').onclick = function() {
                                // Navigate to messages page
                                window.location.href = 'messages.php';
                            };

                            // Store notification reference
                            messageNotifications[notificationId] = popup;
                        }

                        // Function to check for new messages
                        function checkForNewMessages() {
                            // Get current user info from session or page
                            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
                            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? null); ?>;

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

                                        // Show notification for each new message (limit to 3)
                                        const notificationsToShow = Math.min(newMessagesCount, 3);
                                        for (let i = 0; i < notificationsToShow; i++) {
                                            setTimeout(() => {
                                                showMessageNotification({
                                                    sender_name: 'New Message',
                                                    sender_type: 'User',
                                                    message: `You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`
                                                });
                                            }, i * 500); // Stagger notifications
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

                        // Add test button for sound (only in development)
                        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
                            const testButton = document.createElement('button');
                            testButton.innerHTML = '🔊 Test Sound';
                            testButton.style.cssText = 'position:fixed;top:10px;left:10px;z-index:9999;padding:5px 10px;background:#007bff;color:white;border:none;border-radius:3px;cursor:pointer;font-size:12px;';
                            testButton.onclick = function() {
                                requestAudioPermission();
                                playNotificationSound();
                            };
                            document.body.appendChild(testButton);
                        }
                    });
                </script>