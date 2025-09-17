<?php
// pages/dispatch/notes.php
require_once __DIR__ . '/../../config/db_connect.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow access if user_type is 'dispatch' (tbladmin)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'dispatch') {
    header("Location: ../sign-in.php");
    exit();
}

// Get the appropriate user ID based on user type
$user_id = $_SESSION['admin_id'] ?? null;

if (!$user_id) {
    header("Location: ../sign-in.php");
    exit();
}
// Enable error reporting for debugging
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$reminder_error = '';
$reminder_success = false;
$note_error = '';
$note_success = false;

// TEMP: Allow personal notes/reminders for testing if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Replace 1 with your actual user ID from tbluser
    $_SESSION['user_type'] = 'dispatch'; // Or the correct type
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'send_reminder') {
        $sender_id = $_SESSION['user_id'] ?? 0;
        $sender_type = 'user';
        $recipient_id = $_POST['recipient_id'] ?? '';
        $message = $_POST['message'] ?? '';
        $datetime = $_POST['datetime'] ?? '';
        $priority = $_POST['priority'] ?? '';

        if (!$sender_id) {
            $reminder_error = 'Could not identify sender. Are you logged in?';
        } elseif (!$recipient_id || !$message || !$datetime || !$priority) {
            $reminder_error = 'Please fill in all required fields.';
        } else {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO tblreminders (sender, sender_type, recipient_id, content, reminder_datetime, priority_level) 
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$sender_id, $sender_type, $recipient_id, $message, $datetime, $priority]);
                header('Location: notes.php?reminder_success=1');
                exit();
            } catch (PDOException $e) {
                $reminder_error = "Database error: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'save_note') {
        $note_content = $_POST['note_content'] ?? '';
        $reminder_time = $_POST['reminder_time'] ?? '';
        $time_unit = $_POST['time_unit'] ?? '';
        $user_id = $_SESSION['user_id'] ?? 0;

        if (!$user_id) {
            $note_error = 'Could not identify user. Please log in again.';
        } elseif (!$note_content || $reminder_time === '' || !$time_unit) {
            $note_error = 'Please fill out all fields for the note.';
        } else {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO tblusernotes (user_id, content, reminder_time, time_unit) 
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([$user_id, $note_content, $reminder_time, $time_unit]);
                header('Location: notes.php?note_success=1');
                exit();
            } catch (PDOException $e) {
                $note_error = "Database error: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'complete_note') {
        $note_id = $_POST['note_id'] ?? 0;
        $user_id = $_SESSION['user_id'] ?? 0;

        if ($note_id && $user_id) {
            try {
                $stmt = $conn->prepare(
                    "UPDATE tblusernotes SET status = 'completed' WHERE id = ? AND user_id = ?"
                );
                $stmt->execute([$note_id, $user_id]);
                header('Location: notes.php?note_completed=1'); // Redirect with success message
                exit();
            } catch (PDOException $e) {
                // Optional: handle or log the error
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_note') {
        $note_id = $_POST['note_id'] ?? 0;
        $user_id = $_SESSION['user_id'] ?? 0;

        if ($note_id && $user_id) {
            try {
                // Soft delete by updating status
                $stmt = $conn->prepare(
                    "UPDATE tblusernotes SET status = 'deleted' WHERE id = ? AND user_id = ?"
                );
                $stmt->execute([$note_id, $user_id]);
                header('Location: notes.php?note_deleted=1'); // Redirect with success message
                exit();
            } catch (PDOException $e) {
                // Optional: handle or log the error
            }
        }
    }
}

// Fetch all users for the reminder dropdown
$users_stmt = $conn->query("SELECT id, name, user_type FROM tbluser ORDER BY name ASC");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch sent reminders for the logged-in user
$sent_reminders = [];
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $sent_reminders_stmt = $conn->prepare(
        "SELECT r.content, r.reminder_datetime, r.priority_level, r.status, u.name AS recipient_name
         FROM tblreminders r
         JOIN tbluser u ON r.recipient_id = u.id
         WHERE r.sender = ? AND r.sender_type = 'user' AND r.status = 'pending'
         ORDER BY r.reminder_datetime DESC"
    );
    $sent_reminders_stmt->execute([$current_user_id]);
    $sent_reminders = $sent_reminders_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch active personal notes for the logged-in user
$personal_notes = [];
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $notes_stmt = $conn->prepare(
        "SELECT id, content, reminder_time, time_unit, created_at 
         FROM tblusernotes 
         WHERE user_id = ? AND status = 'active'
         ORDER BY created_at DESC"
    );
    $notes_stmt->execute([$current_user_id]);
    $personal_notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Notes and Reminders</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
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

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-top: 2rem;
        }

        .header-title h4 {
            font-weight: 700;
            color: #4a4a4a;
            margin-bottom: 5px;
        }

        .header-title p {
            color: #888;
        }

        .card {
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: none;
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(8px);
        }

        .card-header {
            font-weight: 600;
            font-size: 1.1rem;
            background-color: transparent;
            border-bottom: none;
            padding: 1.5rem 1.5rem 0 1.5rem;
            color: #232946;
        }

        .personal-notes .note {
            padding: 1.5rem;
        }

        .note-title {
            font-weight: 600;
            color: #cb2d6f;
            font-size: 1.1rem;
        }

        .note-meta {
            font-size: 0.85rem;
            color: #888;
            margin-bottom: 1rem;
        }

        .note-content {
            margin-bottom: 1rem;
        }

        .note-reminder {
            font-size: 0.9rem;
            color: #555;
        }

        .note-actions {
            float: right;
        }

        .note-actions .badge {
            font-size: 0.8rem;
            padding: 0.5em 0.75em;
        }

        .note-actions a {
            color: #888;
            margin-left: 10px;
        }

        .sent-reminders .table {
            margin-bottom: 0;
        }

        .sent-reminders .table th {
            border-top: none;
            font-size: 0.8rem;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sent-reminders .table td {
            vertical-align: middle;
            font-size: 0.95rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .avatar {
            width: 36px;
            height: 36px;
            background-color: #eee;
            color: #555;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: 600;
            margin-right: 10px;
        }

        .recipient-name {
            font-weight: 600;
        }

        .badge-high {
            background-color: #ffdde1;
            color: #d94c65;
        }

        .badge-pending {
            background-color: #fffacd;
            color: #a08c3d;
        }

        .header-actions .btn {
            border-radius: 12px;
            font-weight: 600;
        }
    </style>
</head>

<body class="bg-gray-100 font-sans">
    <?php include 'includes/message_notification.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="hero-header mb-4 mt-4 d-flex align-items-center gap-4" style="background: rgba(255,255,255,0.7); border-radius: 32px; box-shadow: 0 8px 32px rgba(44,62,80,0.10); padding: 2.5rem 2rem 2rem 2rem;">
                    <img src="https://cdn-icons-png.flaticon.com/512/1048/1048314.png" alt="Notes" class="company-logo" style="width:48px;height:48px;border-radius:12px;object-fit:cover;margin-right:0.75rem;box-shadow:0 2px 8px rgba(44,62,80,0.10);">
                    <div>
                        <div class="hero-title" style="font-size:2.2rem;font-weight:700;color:#232946;margin-bottom:0.5rem;">Notes & Reminders</div>
                        <div class="hero-welcome" style="font-size:1.2rem;color:#4f5d75;font-weight:500;">Manage your personal notes and reminders here.</div>
                    </div>
                    <div class="ms-auto">
                        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#newNoteModal">Create Personal Note</button>
                        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#newReminderModal">Set Reminder</button>
                    </div>
                </div>
                <?php if (isset($_GET['note_completed'])): ?>
                    <div class="alert alert-success mb-4" role="alert">
                        <strong>Success!</strong> Note marked as complete.
                    </div>
                <?php endif; ?>
                <?php if (isset($_GET['note_deleted'])): ?>
                    <div class="alert alert-warning mb-4" role="alert">
                        <strong>Success!</strong> Note has been deleted.
                    </div>
                <?php endif; ?>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">My Personal Notes</h5>
                                <a href="completed_notes.php" class="btn btn-link btn-sm">View Completed</a>
                        </div>
                            <div class="card-body">
                            <?php if (empty($personal_notes)): ?>
                                    <p class="text-center text-muted py-4">You have no active personal notes.</p>
                            <?php else: ?>
                                <?php foreach ($personal_notes as $note): ?>
                                        <div class="border rounded p-3 mb-3 bg-light">
                                            <p class="mb-2 text-dark"><?php echo htmlspecialchars($note['content']); ?></p>
                                            <div class="d-flex justify-content-between align-items-center small text-muted">
                                                <span>Reminder in: <span class="fw-bold text-dark"><?php echo htmlspecialchars($note['reminder_time']) . ' ' . htmlspecialchars($note['time_unit']); ?></span></span>
                                                <div class="d-flex gap-2">
                                                    <form method="post" action="notes.php" class="d-inline">
                                                    <input type="hidden" name="action" value="complete_note">
                                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check-circle"></i> Complete</button>
                                                </form>
                                                    <form method="post" action="notes.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this note?');">
                                                    <input type="hidden" name="action" value="delete_note">
                                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Sent Reminders</h5>
                                <a href="completed_reminders.php" class="btn btn-link btn-sm">View Completed</a>
                        </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                    <tr>
                                                <th>Recipient</th>
                                                <th>Message</th>
                                                <th>Date</th>
                                                <th>Priority</th>
                                                <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($sent_reminders)): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">You have not sent any reminders yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($sent_reminders as $reminder): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($reminder['recipient_name']); ?></td>
                                                        <td class="text-truncate" style="max-width: 180px;"><?php echo htmlspecialchars($reminder['content']); ?></td>
                                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($reminder['reminder_datetime']))); ?></td>
                                                        <td>
                                                    <?php
                                                    $priority_classes = [
                                                                'critical' => 'badge bg-danger',
                                                                'medium' => 'badge bg-warning text-dark',
                                                                'low' => 'badge bg-info',
                                                                'lowest' => 'badge bg-secondary',
                                                    ];
                                                            $class = $priority_classes[strtolower($reminder['priority_level'])] ?? 'badge bg-secondary';
                                                    ?>
                                                            <span class="<?php echo $class; ?>">
                                                        <?php echo htmlspecialchars(ucfirst($reminder['priority_level'])); ?>
                                                    </span>
                                                </td>
                                                        <td>
                                                    <?php
                                                    $status_classes = [
                                                                'pending' => 'badge bg-secondary',
                                                                'sent' => 'badge bg-success',
                                                                'read' => 'badge bg-info',
                                                                'completed' => 'badge bg-primary',
                                                    ];
                                                            $class = $status_classes[strtolower($reminder['status'])] ?? 'badge bg-secondary';
                                                    ?>
                                                            <span class="<?php echo $class; ?>">
                                                        <?php echo htmlspecialchars(ucfirst($reminder['status'])); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                    </div>
                </div>
                <!-- Modals -->
                <div class="modal fade" id="newNoteModal" tabindex="-1" aria-labelledby="newNoteModalLabel" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="newNoteModalLabel">Create Personal Note</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form id="personalNoteForm" method="post" action="notes.php">
                            <input type="hidden" name="action" value="save_note">
                        <div class="modal-body">
                          <?php if ($note_error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($note_error); ?></div>
                          <?php elseif ($note_success || isset($_GET['note_success'])): ?>
                            <div class="alert alert-success">Personal note saved successfully!</div>
                          <?php endif; ?>
                          <div class="mb-3">
                            <label for="note_content" class="form-label">Note Content</label>
                            <textarea id="note_content" name="note_content" rows="4" class="form-control" required></textarea>
                                </div>
                          <div class="row g-2">
                            <div class="col-md-6">
                              <label for="reminder_time" class="form-label">Reminder Time</label>
                              <input type="number" id="reminder_time" name="reminder_time" value="5" min="1" class="form-control" required>
                                    </div>
                            <div class="col-md-6">
                              <label for="time_unit" class="form-label">Time Unit</label>
                              <select id="time_unit" name="time_unit" class="form-select" required>
                                            <option value="minutes">Minute(s)</option>
                                            <option value="hours">Hour(s)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                          <button type="submit" class="btn btn-primary">Save Note</button>
                            </div>
                        </form>
                    </div>
                    </div>
                </div>
                <div class="modal fade" id="newReminderModal" tabindex="-1" aria-labelledby="newReminderModalLabel" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="newReminderModalLabel">Send Reminder</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                      <form id="reminderForm" method="post" action="notes.php">
                        <input type="hidden" name="action" value="send_reminder">
                        <div class="modal-body">
                        <?php if ($reminder_error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($reminder_error); ?></div>
                        <?php elseif ($reminder_success || isset($_GET['reminder_success'])): ?>
                            <div class="alert alert-success">Reminder sent successfully!</div>
                        <?php endif; ?>
                          <div class="mb-3">
                            <label class="form-label">Send To</label>
                            <select name="recipient_id" class="form-select" required>
                                    <option value="">Select Recipient</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['name']) . ' (' . htmlspecialchars($user['user_type']) . ')'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                          <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="message" rows="3" class="form-control" required></textarea>
                            </div>
                          <div class="mb-3">
                            <label class="form-label">Date and Time</label>
                            <input name="datetime" type="datetime-local" class="form-control" required>
                            </div>
                          <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select" required>
                                    <option value="critical">Critical</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="low">Low</option>
                                    <option value="lowest">Lowest</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                          <button type="submit" class="btn btn-danger">Send Reminder</button>
                            </div>
                        </form>
                    </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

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
                console.log('Attempting to play notification sound...');
                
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
                    const tempAudio = new Audio('tone/messenger.mp3');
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
                const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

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