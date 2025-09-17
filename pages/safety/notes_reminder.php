<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
// require_once '../../includes/functions.php';

// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id']) || !isAdmin($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
// Notes & Reminder page for Safety section, matching index.php design
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Notes & Reminder - Safety</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Notes & Reminder</h2>
                </div>
                <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addNoteModal">
                    <i class="bi bi-plus-circle me-1"></i> Create Note
                </button>
                <button class="btn btn-warning mb-3 ms-2" data-bs-toggle="modal" data-bs-target="#sendReminderModal">
                    <i class="bi bi-bell me-1"></i> Send Reminder
                </button>
                <button class="btn btn-info mb-3 ms-2" data-bs-toggle="modal" data-bs-target="#viewSentRemindersModal">
                    <i class="bi bi-list-check me-1"></i> View Sent Reminders
                </button>
                <button class="btn btn-secondary mb-3 ms-2" data-bs-toggle="modal" data-bs-target="#viewCompletedRemindersModal">
                    <i class="bi bi-check2-all me-1"></i> View Completed Sent Reminders
                </button>
                <!-- Notes Card List -->
                <div id="notesList" class="row g-3 mb-4"></div>
                <!-- Modal -->
                <div class="modal fade" id="addNoteModal" tabindex="-1" aria-labelledby="addNoteModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content shadow-lg rounded-4 border-0">
                            <div class="modal-header text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                                <h5 class="modal-title" id="addNoteModalLabel">Add Personal Note</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <form id="noteForm">
                                    <div class="mb-3">
                                        <label for="noteContent" class="form-label fw-semibold">Note Content</label>
                                        <textarea class="form-control rounded-3" id="noteContent" name="note_content" rows="3" required></textarea>
                                    </div>
                                    <div class="mb-3 row g-2 align-items-end">
                                        <div class="col-6">
                                            <label for="reminderTime" class="form-label fw-semibold">Reminder Time</label>
                                            <input type="number" class="form-control rounded-3" id="reminderTime" name="reminder_time" min="1" required>
                                        </div>
                                        <div class="col-6">
                                            <label for="timeUnit" class="form-label fw-semibold">Time Unit</label>
                                            <select class="form-select rounded-3" id="timeUnit" name="time_unit" required>
                                                <option value="minute">Minute(s)</option>
                                                <option value="hour">Hour(s)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div id="noteMsg" class="mb-2"></div>
                                    <button type="submit" class="btn btn-primary w-100 py-2 mt-2 fw-bold">Save Note</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Send Reminder Modal -->
                <div class="modal fade" id="sendReminderModal" tabindex="-1" aria-labelledby="sendReminderModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content shadow-lg rounded-4 border-0">
                            <div class="modal-header text-white" style="background: linear-gradient(135deg, #ff9800 0%, #ff5e62 100%); border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                                <h5 class="modal-title" id="sendReminderModalLabel">Send Reminder</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <form id="reminderForm">
                                    <div class="mb-3">
                                        <label for="reminderDriver" class="form-label fw-semibold">Select Driver</label>
                                        <select class="form-select rounded-3" id="reminderDriver" name="driver_id" required>
                                            <option value="">Loading drivers...</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reminderMessage" class="form-label fw-semibold">Message</label>
                                        <textarea class="form-control rounded-3" id="reminderMessage" name="message" rows="3" required></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reminderDateTime" class="form-label fw-semibold">Date & Time</label>
                                        <input type="datetime-local" class="form-control rounded-3" id="reminderDateTime" name="reminder_datetime" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="reminderPriority" class="form-label fw-semibold">Priority</label>
                                        <select class="form-select rounded-3" id="reminderPriority" name="priority" required>
                                            <option value="critical">Critical</option>
                                            <option value="medium">Medium</option>
                                            <option value="low">Low</option>
                                            <option value="lowest">Lowest</option>
                                        </select>
                                    </div>
                                    <div id="reminderMsg" class="mb-2"></div>
                                    <button type="submit" class="btn btn-warning w-100 py-2 mt-2 fw-bold">Send Reminder</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- View Sent Reminders Modal -->
                <div class="modal fade" id="viewSentRemindersModal" tabindex="-1" aria-labelledby="viewSentRemindersModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content shadow-lg rounded-4 border-0">
                            <div class="modal-header text-white" style="background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%); border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                                <h5 class="modal-title" id="viewSentRemindersModalLabel">Sent Reminders</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div id="sentRemindersList">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- View Completed Sent Reminders Modal -->
                <div class="modal fade" id="viewCompletedRemindersModal" tabindex="-1" aria-labelledby="viewCompletedRemindersModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content shadow-lg rounded-4 border-0">
                            <div class="modal-header text-white" style="background: linear-gradient(135deg, #00c6ff 0%, #0072ff 100%); border-top-left-radius: 1rem; border-top-right-radius: 1rem;">
                                <h5 class="modal-title" id="viewCompletedRemindersModalLabel">Completed Sent Reminders</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div id="completedRemindersList">Loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fetch and display notes
        function loadNotes() {
            fetch('../../config/get_notes.php')
                .then(res => res.json())
                .then(data => {
                    const notesList = document.getElementById('notesList');
                    notesList.innerHTML = '';
                    if (data.status === 'success' && data.notes.length > 0) {
                        data.notes.forEach(note => {
                            notesList.innerHTML += `
                        <div class="col-md-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-primary text-white">${note.time_unit === 'hours' ? note.reminder_time + ' hour(s)' : note.reminder_time + ' min(s)'}</span>
                                        <span class="badge bg-dark text-white">${new Date(note.created_at).toLocaleDateString()}</span>
                                    </div>
                                    <div class="mb-2">${note.content.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</div>
                                    <div class="d-flex justify-content-end">
                                        <button class="btn btn-success btn-sm mark-done-btn" data-id="${note.id}" ${note.status === 'completed' ? 'disabled' : ''}>
                                            <i class="bi bi-check2-circle"></i> ${note.status === 'completed' ? 'Done' : 'Mark as Done'}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                        });
                    } else {
                        notesList.innerHTML = '<div class="col-12 text-center text-muted">No notes found.</div>';
                    }
                });
        }
        loadNotes();

        // Save note via AJAX
        document.getElementById('noteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const noteContent = document.getElementById('noteContent').value.trim();
            const reminderTime = document.getElementById('reminderTime').value;
            const timeUnit = document.getElementById('timeUnit').value;
            const noteMsg = document.getElementById('noteMsg');
            noteMsg.textContent = '';
            fetch('../../config/save_note.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        noteContent,
                        reminderTime,
                        timeUnit
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        noteMsg.innerHTML = '<span class="text-success">Note saved!</span>';
                        document.getElementById('noteForm').reset();
                        loadNotes();
                        setTimeout(() => {
                            var modal = bootstrap.Modal.getInstance(document.getElementById('addNoteModal'));
                            modal.hide();
                            noteMsg.textContent = '';
                        }, 800);
                    } else {
                        noteMsg.innerHTML = '<span class="text-danger">' + (data.message || 'Error saving note') + '</span>';
                    }
                })
                .catch(() => {
                    noteMsg.innerHTML = '<span class="text-danger">Network error. Please try again.</span>';
                });
        });

        // Mark as Done event
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('mark-done-btn') || (e.target.closest('.mark-done-btn'))) {
                const btn = e.target.closest('.mark-done-btn');
                const noteId = btn.getAttribute('data-id');
                btn.disabled = true;
                fetch('../../config/mark_note_done.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            note_id: noteId
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            loadNotes();
                        } else {
                            btn.disabled = false;
                            alert(data.message || 'Error marking note as done');
                        }
                    })
                    .catch(() => {
                        btn.disabled = false;
                        alert('Network error. Please try again.');
                    });
            }
        });

        // Load drivers for reminder modal
        function loadDrivers() {
            fetch('../../config/get_drivers.php')
                .then(res => res.json())
                .then(data => {
                    const driverSelect = document.getElementById('reminderDriver');
                    driverSelect.innerHTML = '';
                    if (data.status === 'success' && data.drivers.length > 0) {
                        data.drivers.forEach(driver => {
                            driverSelect.innerHTML += `<option value="${driver.id}">${driver.name}</option>`;
                        });
                    } else {
                        driverSelect.innerHTML = '<option value="">No drivers found</option>';
                    }
                });
        }
        document.getElementById('sendReminderModal').addEventListener('show.bs.modal', loadDrivers);

        // Send Reminder form submit
        document.getElementById('reminderForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const driver_id = document.getElementById('reminderDriver').value;
            const message = document.getElementById('reminderMessage').value.trim();
            const reminder_datetime = document.getElementById('reminderDateTime').value;
            const priority = document.getElementById('reminderPriority').value;
            const reminderMsg = document.getElementById('reminderMsg');
            reminderMsg.textContent = '';
            fetch('../../config/send_reminder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        driver_id,
                        message,
                        reminder_datetime,
                        priority
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        reminderMsg.innerHTML = '<span class="text-success">Reminder sent!</span>';
                        document.getElementById('reminderForm').reset();
                        setTimeout(() => {
                            var modal = bootstrap.Modal.getInstance(document.getElementById('sendReminderModal'));
                            modal.hide();
                            reminderMsg.textContent = '';
                        }, 800);
                    } else {
                        reminderMsg.innerHTML = '<span class="text-danger">' + (data.message || 'Error sending reminder') + '</span>';
                    }
                })
                .catch(() => {
                    reminderMsg.innerHTML = '<span class="text-danger">Network error. Please try again.</span>';
                });
        });

        // Load sent reminders for the current user
        function loadSentReminders() {
            fetch('../../config/get_sent_reminders.php')
                .then(res => res.json())
                .then(data => {
                    const list = document.getElementById('sentRemindersList');
                    if (data.status === 'success' && data.reminders.length > 0) {
                        const filtered = data.reminders.filter(r => r.status !== 'completed');
                        if (filtered.length > 0) {
                            list.innerHTML = `<div class='table-responsive'><table class='table table-bordered table-striped'><thead><tr><th>Driver</th><th>Message</th><th>Date & Time</th><th>Priority</th><th>Status</th><th>Created</th></tr></thead><tbody>` +
                                filtered.map(r => `<tr><td>${r.driver_name}</td><td>${r.content.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</td><td>${r.reminder_datetime}</td><td><span class='badge bg-${r.priority_level === 'critical' ? 'danger' : r.priority_level === 'medium' ? 'warning' : r.priority_level === 'low' ? 'info' : 'secondary'} text-white'>${r.priority_level.charAt(0).toUpperCase() + r.priority_level.slice(1)}</span></td><td>${r.status.charAt(0).toUpperCase() + r.status.slice(1)}</td><td>${new Date(r.created_at).toLocaleString()}</td></tr>`).join('') +
                                '</tbody></table></div>';
                        } else {
                            list.innerHTML = '<div class="text-center text-muted">No active reminders sent.</div>';
                        }
                    } else {
                        list.innerHTML = '<div class="text-center text-muted">No reminders sent.</div>';
                    }
                });
        }
        document.getElementById('viewSentRemindersModal').addEventListener('show.bs.modal', loadSentReminders);

        // Load completed sent reminders for the current user
        function loadCompletedReminders() {
            fetch('../../config/get_sent_reminders.php')
                .then(res => res.json())
                .then(data => {
                    const list = document.getElementById('completedRemindersList');
                    if (data.status === 'success' && data.reminders.length > 0) {
                        const filtered = data.reminders.filter(r => r.status === 'completed');
                        if (filtered.length > 0) {
                            list.innerHTML = `<div class='table-responsive'><table class='table table-bordered table-striped'><thead><tr><th>Driver</th><th>Message</th><th>Date & Time</th><th>Priority</th><th>Status</th><th>Created</th></tr></thead><tbody>` +
                                filtered.map(r => `<tr><td>${r.driver_name}</td><td>${r.content.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</td><td>${r.reminder_datetime}</td><td><span class='badge bg-${r.priority_level === 'critical' ? 'danger' : r.priority_level === 'medium' ? 'warning' : r.priority_level === 'low' ? 'info' : 'secondary'} text-white'>${r.priority_level.charAt(0).toUpperCase() + r.priority_level.slice(1)}</span></td><td>${r.status.charAt(0).toUpperCase() + r.status.slice(1)}</td><td>${new Date(r.created_at).toLocaleString()}</td></tr>`).join('') +
                                '</tbody></table></div>';
                        } else {
                            list.innerHTML = '<div class="text-center text-muted">No completed reminders sent.</div>';
                        }
                    } else {
                        list.innerHTML = '<div class="text-center text-muted">No reminders sent.</div>';
                    }
                });
        }
        document.getElementById('viewCompletedRemindersModal').addEventListener('show.bs.modal', loadCompletedReminders);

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
        // Optionally, call updateNotesCountBadge() after adding/deleting notes as well
    </script>
</body>

</html>