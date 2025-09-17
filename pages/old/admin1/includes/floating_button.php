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
                            <option value="john_doe">John Doe</option>
                            <option value="jane_smith">Jane Smith</option>
                            <option value="mike_johnson">Mike Johnson</option>
                            <option value="sarah_wilson">Sarah Wilson</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="sendReminder">Send Reminder</button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Floating Action Button Styles */
    .fab-container {
        position: fixed;
        bottom: 30px;
        left: 30px;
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
        bottom: 70px;
        left: 0;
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

<script>
    // Floating Action Button Logic
    document.addEventListener('DOMContentLoaded', function() {
        const fabButton = document.getElementById('fabButton');
        const fabMenu = document.getElementById('fabMenu');

        fabButton.addEventListener('click', function() {
            fabMenu.classList.toggle('show');
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if (!fabButton.contains(event.target) && !fabMenu.contains(event.target)) {
                fabMenu.classList.remove('show');
            }
        });

        // Handle Add Note
        document.getElementById('saveNote').addEventListener('click', function() {
            const noteContent = document.getElementById('noteContent').value;
            const reminderTime = document.getElementById('reminderTime').value;
            const timeUnit = document.getElementById('timeUnit').value;

            if (noteContent && reminderTime) {
                // Here you would typically send this data to your backend
                console.log('Note saved:', {
                    noteContent,
                    reminderTime,
                    timeUnit
                });
                bootstrap.Modal.getInstance(document.getElementById('addNoteModal')).hide();
                document.getElementById('addNoteForm').reset();
            }
        });

        // Handle Send Reminder
        document.getElementById('sendReminder').addEventListener('click', function() {
            const reminderContent = document.getElementById('reminderContent').value;
            const reminderDateTime = document.getElementById('reminderDateTime').value;
            const priorityLevel = document.getElementById('priorityLevel').value;
            const sendTo = document.getElementById('sendTo').value;

            if (reminderContent && reminderDateTime && sendTo) {
                // Here you would typically send this data to your backend
                console.log('Reminder sent:', {
                    reminderContent,
                    reminderDateTime,
                    priorityLevel,
                    sendTo
                });
                bootstrap.Modal.getInstance(document.getElementById('sendReminderModal')).hide();
                document.getElementById('sendReminderForm').reset();
            }
        });
    });
</script>