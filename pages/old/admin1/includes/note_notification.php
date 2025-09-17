<?php
// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    return;
}
?>

<!-- Note Notification Container -->
<div id="noteNotificationContainer" class="position-fixed top-0 start-0 p-3" style="z-index: 9999;">
    <!-- Notifications will be added here dynamically -->
</div>

<style>
    .note-notification {
        background: #fff9c4;
        border-left: 4px solid #ffc107;
        padding: 1rem;
        margin-bottom: 0.5rem;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        max-width: 300px;
        animation: slideIn 0.5s ease-out;
    }

    .note-notification.hide {
        animation: slideOut 0.5s ease-out forwards;
    }

    .note-notification .note-content {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .note-notification .note-meta {
        font-size: 0.8rem;
        color: #666;
    }

    @keyframes slideIn {
        from {
            transform: translateX(-100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }

        to {
            transform: translateX(-100%);
            opacity: 0;
        }
    }
</style>

<script>
    // Store active notifications
    let activeNotifications = new Map();

    // Load dismissed and snoozed notes from localStorage
    let dismissedNotes = new Set(JSON.parse(localStorage.getItem('dismissedNotes') || '[]'));
    let snoozedNotes = JSON.parse(localStorage.getItem('snoozedNotes') || '{}');

    // Function to create a notification
    function createNoteNotification(note) {
        const container = document.getElementById('noteNotificationContainer');
        const notification = document.createElement('div');
        notification.className = 'note-notification';
        notification.innerHTML = `
            <div class="note-content">${note.content}</div>
            <div class="note-meta">
                <i class="fas fa-clock me-1"></i>
                ${note.reminder_time} ${note.time_unit}
            </div>
            <div class="mt-2 d-flex justify-content-end gap-2">
                <button class="btn btn-sm btn-warning snooze-btn">Snooze</button>
                <button class="btn btn-sm btn-danger dismiss-btn">Dismiss</button>
            </div>
        `;

        // Add event listeners for snooze and dismiss
        notification.querySelector('.snooze-btn').addEventListener('click', function() {
            snoozeNotification(note.id);
        });
        notification.querySelector('.dismiss-btn').addEventListener('click', function() {
            dismissNotification(note.id);
        });

        container.appendChild(notification);
        return notification;
    }

    // Function to show/hide notification
    function toggleNotification(notification) {
        if (notification.classList.contains('hide')) {
            notification.classList.remove('hide');
        } else {
            notification.classList.add('hide');
        }
    }

    // Function to start notification cycle
    function startNotificationCycle(note) {
        if (dismissedNotes.has(note.id)) return;
        if (snoozedNotes[note.id] && snoozedNotes[note.id] > Date.now()) return;

        const notification = createNoteNotification(note);
        let isVisible = true;

        // Convert reminder time to milliseconds
        const timeUnit = note.time_unit.toLowerCase();
        let interval = parseInt(note.reminder_time);
        if (timeUnit === 'minutes') {
            interval *= 60 * 1000;
        } else if (timeUnit === 'hours') {
            interval *= 60 * 60 * 1000;
        }

        // Store notification data
        activeNotifications.set(note.id, {
            notification,
            interval,
            timer: setInterval(() => {
                toggleNotification(notification);
                isVisible = !isVisible;
            }, 5000) // Toggle every 5 seconds
        });
    }

    // Function to stop notification cycle
    function stopNotificationCycle(noteId) {
        const notificationData = activeNotifications.get(noteId);
        if (notificationData) {
            clearInterval(notificationData.timer);
            notificationData.notification.remove();
            activeNotifications.delete(noteId);
        }
    }

    // Snooze functionality: hide notification for 15 minutes, then show again and resume cycle
    function snoozeNotification(noteId) {
        const notificationData = activeNotifications.get(noteId);
        if (notificationData) {
            notificationData.notification.classList.add('hide');
            clearInterval(notificationData.timer);
            // Set timeout to show again after 15 minutes (900000 ms)
            const snoozeUntil = Date.now() + 900000;
            snoozedNotes[noteId] = snoozeUntil;
            localStorage.setItem('snoozedNotes', JSON.stringify(snoozedNotes));
            notificationData.snoozeTimeout = setTimeout(() => {
                notificationData.notification.classList.remove('hide');
                // Resume toggling every 5 seconds
                notificationData.timer = setInterval(() => {
                    toggleNotification(notificationData.notification);
                }, 5000);
            }, 900000);
        }
    }

    // Dismiss functionality: permanently dismiss notification for this session
    function dismissNotification(noteId) {
        dismissedNotes.add(noteId);
        localStorage.setItem('dismissedNotes', JSON.stringify(Array.from(dismissedNotes)));
        stopNotificationCycle(noteId);
    }

    // Function to check and start notifications for notes
    function checkAndStartNotifications(notes) {
        notes.forEach(note => {
            // Convert reminder time to milliseconds
            const timeUnit = note.time_unit.toLowerCase();
            let reminderTime = parseInt(note.reminder_time);
            if (timeUnit === 'minutes') {
                reminderTime *= 60 * 1000;
            } else if (timeUnit === 'hours') {
                reminderTime *= 60 * 60 * 1000;
            }

            // Check if it's time to show the notification
            const noteDate = new Date(note.created_at);
            const now = new Date();
            const timeDiff = now - noteDate;

            if (timeDiff >= reminderTime) {
                startNotificationCycle(note);
            }
        });
    }
</script>

<!-- Include note functions -->
<script src="../assets/js/note_functions.js"></script>