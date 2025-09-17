<?php
// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    return; // Don't show the FAB if user is not logged in as admin
}

// Get admin information from database
require_once '../config/db_connect.php';
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT name, user_type FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Store admin ID for the sender
$senderId = $admin_id;
?>

<!-- Floating Action Button -->
<div class="fab-container">
    <div class="fab" id="fabButton">
        <i class="fas fa-plus"></i>
    </div>
    <div class="fab-menu" id="fabMenu">
        <div class="fab-menu-item" data-bs-toggle="modal" data-bs-target="#addNoteModal">
            <i class="fas fa-sticky-note"></i> Add Note
        </div>
        <div class="fab-menu-item" data-bs-toggle="modal" data-bs-target="#sendReminderModal">
            <i class="fas fa-bell"></i> Send Reminder
        </div>
    </div>
</div>

<!-- Add Note Modal -->
<div class="modal fade" id="addNoteModal" tabindex="-1" aria-labelledby="addNoteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addNoteModalLabel">Add Note</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addNoteForm">
                    <div class="mb-3">
                        <label for="noteContent" class="form-label">Note Content</label>
                        <textarea class="form-control" id="noteContent" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="reminderTime" class="form-label">Reminder Time</label>
                            <input type="number" class="form-control" id="reminderTime" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="timeUnit" class="form-label">Time Unit</label>
                            <select class="form-select" id="timeUnit" required>
                                <option value="minutes">Minutes</option>
                                <option value="hours">Hours</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveNote">Save Note</button>
            </div>
        </div>
    </div>
</div>

<!-- Send Reminder Modal -->
<div class="modal fade" id="sendReminderModal" tabindex="-1" aria-labelledby="sendReminderModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sendReminderModalLabel">Send Reminder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="sendReminderForm">
                    <div class="mb-3">
                        <label for="reminderContent" class="form-label">Reminder Content</label>
                        <textarea class="form-control" id="reminderContent" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="reminderDateTime" class="form-label">Date and Time</label>
                        <input type="datetime-local" class="form-control" id="reminderDateTime" required>
                    </div>
                    <div class="mb-3">
                        <label for="priorityLevel" class="form-label">Priority Level</label>
                        <select class="form-select" id="priorityLevel" required>
                            <option value="critical">Critical</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                            <option value="lowest">Lowest</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="sendTo" class="form-label">Send To</label>
                        <select class="form-select" id="sendTo" required>
                            <option value="">Select Recipient</option>
                        </select>
                    </div>
                    <input type="hidden" id="senderId" value="<?php echo htmlspecialchars($senderId); ?>">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="sendReminder">Send Reminder</button>
            </div>
        </div>
    </div>
</div>

<!-- FAB Styles -->
<style>
    .fab-container {
        position: fixed;
        bottom: 50px;
        right: 50px;
        z-index: 999;
    }

    .fab {
        width: 60px;
        height: 60px;
        background-color: #5e72e4;
        border-radius: 50%;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .fab:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
    }

    .fab i {
        color: white;
        font-size: 24px;
    }

    .fab-menu {
        position: absolute;
        bottom: 70px; /* 60px button + 10px gap */
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        display: none;
        min-width: 200px;
    }

    .fab-menu.show {
        display: block;
    }

    .fab-menu-item {
        padding: 12px 20px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .fab-menu-item:hover {
        background-color: #f8f9fa;
    }

    .fab-menu-item i {
        margin-right: 10px;
        color: #5e72e4;
    }
</style>

<!-- FAB JavaScript -->
<script>
    // Wait for both DOM and Bootstrap to be fully loaded
    window.addEventListener('load', function() {
        const fabButton = document.getElementById('fabButton');
        const fabMenu = document.getElementById('fabMenu');

        if (fabButton && fabMenu) {
            fabButton.addEventListener('click', function(e) {
                e.stopPropagation();
                fabMenu.classList.toggle('show');
            });

            // Close menu when clicking outside
            document.addEventListener('click', function(event) {
                if (!fabButton.contains(event.target) && !fabMenu.contains(event.target)) {
                    fabMenu.classList.remove('show');
                }
            });

            // Load users for the reminder dropdown
            fetch('../config/get_users.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const sendToSelect = document.getElementById('sendTo');
                        data.users.forEach(user => {
                            const option = document.createElement('option');
                            option.value = user.id;
                            option.textContent = user.display;
                            sendToSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => console.error('Error loading users:', error));

            // Handle Add Note
            const saveNoteBtn = document.getElementById('saveNote');
            if (saveNoteBtn) {
                saveNoteBtn.addEventListener('click', function() {
                    const noteContent = document.getElementById('noteContent').value;
                    const reminderTime = document.getElementById('reminderTime').value;
                    const timeUnit = document.getElementById('timeUnit').value;

                    if (noteContent && reminderTime) {
                        fetch('../config/save_note.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    noteContent: noteContent,
                                    reminderTime: reminderTime,
                                    timeUnit: timeUnit
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    // Show success message
                                    const toast = document.createElement('div');
                                    toast.className = 'toast align-items-center text-white bg-success border-0 position-fixed bottom-0 end-0 m-3';
                                    toast.setAttribute('role', 'alert');
                                    toast.setAttribute('aria-live', 'assertive');
                                    toast.setAttribute('aria-atomic', 'true');
                                    toast.innerHTML = `
                                    <div class="d-flex">
                                        <div class="toast-body">
                                            ${data.message}
                                        </div>
                                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                                    </div>
                                `;
                                    document.body.appendChild(toast);
                                    const bsToast = new bootstrap.Toast(toast);
                                    bsToast.show();

                                    // Close modal and reset form
                                    const modal = document.getElementById('addNoteModal');
                                    const modalInstance = bootstrap.Modal.getInstance(modal);
                                    if (modalInstance) {
                                        modalInstance.hide();
                                        // Remove modal backdrop
                                        document.body.classList.remove('modal-open');
                                        const backdrop = document.querySelector('.modal-backdrop');
                                        if (backdrop) {
                                            backdrop.remove();
                                        }
                                    }
                                    document.getElementById('addNoteForm').reset();

                                    // If we're on the dashboard, reload notes
                                    if (typeof loadNotes === 'function') {
                                        loadNotes();
                                    }
                                } else {
                                    alert(data.message || 'Error saving note');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error saving note. Please try again.');
                            });
                    }
                });
            }

            // Handle Send Reminder
            const sendReminderBtn = document.getElementById('sendReminder');
            if (sendReminderBtn) {
                sendReminderBtn.addEventListener('click', function() {
                    const reminderContent = document.getElementById('reminderContent').value;
                    const reminderDateTime = document.getElementById('reminderDateTime').value;
                    const priorityLevel = document.getElementById('priorityLevel').value;
                    const sendTo = document.getElementById('sendTo').value;
                    const senderId = document.getElementById('senderId').value;

                    if (reminderContent && reminderDateTime && sendTo) {
                        fetch('../config/save_reminder.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    content: reminderContent,
                                    datetime: reminderDateTime,
                                    priority: priorityLevel,
                                    recipient_id: sendTo,
                                    sender_id: senderId
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.status === 'success') {
                                    // Show success message
                                    const toast = document.createElement('div');
                                    toast.className = 'toast align-items-center text-white bg-success border-0 position-fixed bottom-0 end-0 m-3';
                                    toast.setAttribute('role', 'alert');
                                    toast.setAttribute('aria-live', 'assertive');
                                    toast.setAttribute('aria-atomic', 'true');
                                    toast.innerHTML = `
                                    <div class="d-flex">
                                        <div class="toast-body">
                                            ${data.message}
                                        </div>
                                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                                    </div>
                                `;
                                    document.body.appendChild(toast);
                                    const bsToast = new bootstrap.Toast(toast);
                                    bsToast.show();

                                    // Close modal and reset form
                                    const modal = document.getElementById('sendReminderModal');
                                    const modalInstance = bootstrap.Modal.getInstance(modal);
                                    if (modalInstance) {
                                        modalInstance.hide();
                                        // Remove modal backdrop
                                        document.body.classList.remove('modal-open');
                                        const backdrop = document.querySelector('.modal-backdrop');
                                        if (backdrop) {
                                            backdrop.remove();
                                        }
                                    }
                                    document.getElementById('sendReminderForm').reset();
                                } else {
                                    alert(data.message || 'Error sending reminder');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error sending reminder. Please try again.');
                            });
                    }
                });
            }

            // Add event listeners for modal close buttons
            document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(button => {
                button.addEventListener('click', function() {
                    const modal = this.closest('.modal');
                    const modalInstance = bootstrap.Modal.getInstance(modal);
                    if (modalInstance) {
                        modalInstance.hide();
                        // Remove modal backdrop
                        document.body.classList.remove('modal-open');
                        const backdrop = document.querySelector('.modal-backdrop');
                        if (backdrop) {
                            backdrop.remove();
                        }
                    }
                });
            });
        }
    });
</script>