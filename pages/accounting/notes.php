<?php
// All PHP logic must come before any HTML output
require_once __DIR__ . '/../../config/db_connect.php';


// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

// Enable error reporting for debugging
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$reminder_error = '';
$reminder_success = false;
$note_error = '';
$note_success = false;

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

// All data fetching should also happen before the header is included.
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

// Now we can include the header and start the HTML
include 'includes/header.php';
include 'includes/quote_of_the_day.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Notes & Reminders</title>
</head>

<body class="bg-gray-100 font-sans">
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800">Notes & Reminders</h1>
                <div>
                    <button onclick="toggleNewNoteModal()" class="theme-primary-bg text-white px-4 py-2 rounded-md hover:opacity-90 mr-2">
                        Create Personal Note
                    </button>
                    <button onclick="toggleNewReminderModal()" class="theme-secondary-bg text-white px-4 py-2 rounded-md hover:opacity-90">
                        Set Reminder
                    </button>
                </div>
            </div>

            <!-- Success Messages -->
            <?php if (isset($_GET['note_completed'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline">Note marked as complete.</span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['note_deleted'])): ?>
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline">Note has been deleted.</span>
                </div>
            <?php endif; ?>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Column: Personal Notes -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-2xl font-semibold text-gray-700">My Personal Notes</h2>
                        <a href="completed_notes.php" class="text-sm theme-text hover:underline">View Completed</a>
                    </div>
                    <div class="space-y-4">
                        <?php if (empty($personal_notes)): ?>
                            <p class="text-center text-gray-500 py-4">You have no active personal notes.</p>
                        <?php else: ?>
                            <?php foreach ($personal_notes as $note): ?>
                                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                    <p class="text-gray-800 mb-3"><?php echo htmlspecialchars($note['content']); ?></p>
                                    <div class="flex justify-between items-center text-sm text-gray-500">
                                        <span>
                                            Reminder in:
                                            <span class="font-medium text-gray-700">
                                                <?php echo htmlspecialchars($note['reminder_time']) . ' ' . htmlspecialchars($note['time_unit']); ?>
                                            </span>
                                        </span>
                                        <div class="flex items-center space-x-3">
                                            <form method="post" action="notes.php">
                                                <input type="hidden" name="action" value="complete_note">
                                                <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                                <button type="submit" class="text-green-600 hover:text-green-800" title="Mark as Complete">
                                                    <i class="fas fa-check-circle"></i> Complete
                                                </button>
                                            </form>
                                            <form method="post" action="notes.php" onsubmit="return confirm('Are you sure you want to delete this note?');">
                                                <input type="hidden" name="action" value="delete_note">
                                                <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-800" title="Delete Note">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Sent Reminders -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-2xl font-semibold text-gray-700">Sent Reminders</h2>
                        <a href="completed_reminders.php" class="text-sm theme-text hover:underline">View Completed</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Recipient</th>
                                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Message</th>
                                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Date</th>
                                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Priority</th>
                                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sent_reminders)): ?>
                                    <tr class="border-b">
                                        <td colspan="5" class="py-3 px-4 text-center text-gray-500">You have not sent any reminders yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sent_reminders as $reminder): ?>
                                        <tr class="border-b hover:bg-gray-50">
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($reminder['recipient_name']); ?></td>
                                            <td class="py-3 px-4 max-w-xs truncate"><?php echo htmlspecialchars($reminder['content']); ?></td>
                                            <td class="py-3 px-4 whitespace-nowrap"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($reminder['reminder_datetime']))); ?></td>
                                            <td class="py-3 px-4">
                                                <?php
                                                $priority_classes = [
                                                    'critical' => 'text-red-700 bg-red-100',
                                                    'medium' => 'text-yellow-700 bg-yellow-100',
                                                    'low' => 'text-blue-700 bg-blue-100',
                                                    'lowest' => 'text-gray-700 bg-gray-100',
                                                ];
                                                $class = $priority_classes[strtolower($reminder['priority_level'])] ?? 'text-gray-700 bg-gray-100';
                                                ?>
                                                <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?php echo $class; ?>">
                                                    <?php echo htmlspecialchars(ucfirst($reminder['priority_level'])); ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-4">
                                                <?php
                                                $status_classes = [
                                                    'pending' => 'text-gray-700 bg-gray-100',
                                                    'sent' => 'text-green-700 bg-green-100',
                                                    'read' => 'text-blue-700 bg-blue-100',
                                                    'completed' => 'text-purple-700 bg-purple-100',
                                                ];
                                                $class = $status_classes[strtolower($reminder['status'])] ?? 'text-gray-700 bg-gray-100';
                                                ?>
                                                <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?php echo $class; ?>">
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

            <!-- Modals should be inside the main container to ensure they are part of the DOM tree -->
            <!-- New Personal Note Modal -->
            <div id="newNoteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-md">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Create Personal Note</h3>
                        <button onclick="toggleNewNoteModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
                    </div>
                    <?php if ($note_error): ?>
                        <div class="bg-red-100 text-red-700 p-2 rounded mb-4"><?php echo htmlspecialchars($note_error); ?></div>
                    <?php elseif ($note_success || isset($_GET['note_success'])): ?>
                        <div class="bg-green-100 text-green-700 p-2 rounded mb-4">Personal note saved successfully!</div>
                    <?php endif; ?>
                    <form id="personalNoteForm" method="post" action="notes.php">
                        <input type="hidden" name="action" value="save_note">
                        <div class="space-y-4">
                            <div>
                                <label for="note_content" class="block text-sm font-medium text-gray-700">Note Content</label>
                                <textarea id="note_content" name="note_content" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="reminder_time" class="block text-sm font-medium text-gray-700">Reminder Time</label>
                                    <input type="number" id="reminder_time" name="reminder_time" value="5" min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                </div>
                                <div>
                                    <label for="time_unit" class="block text-sm font-medium text-gray-700">Time Unit</label>
                                    <select id="time_unit" name="time_unit" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                        <option value="minutes">Minute(s)</option>
                                        <option value="hours">Hour(s)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end space-x-3 mt-6">
                            <button type="button" onclick="toggleNewNoteModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
                                Cancel
                            </button>
                            <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-md hover:opacity-90">
                                Save Note
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Send Reminder Modal -->
            <div id="newReminderModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-md">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Send Reminder</h3>
                        <button onclick="toggleNewReminderModal()" class="text-gray-500 hover:text-gray-800">&times;</button>
                    </div>
                    <?php if ($reminder_error): ?>
                        <div class="bg-red-100 text-red-700 p-2 rounded mb-4"><?php echo htmlspecialchars($reminder_error); ?></div>
                    <?php elseif ($reminder_success || isset($_GET['reminder_success'])): ?>
                        <div class="bg-green-100 text-green-700 p-2 rounded mb-4">Reminder sent successfully!</div>
                    <?php endif; ?>
                    <form id="reminderForm" class="space-y-4" method="post" action="notes.php">
                        <input type="hidden" name="action" value="send_reminder">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Send To</label>
                            <select name="recipient_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                <option value="">Select Recipient</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name']) . ' (' . htmlspecialchars($user['user_type']) . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Message</label>
                            <textarea name="message" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date and Time</label>
                            <input name="datetime" type="datetime-local" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Priority</label>
                            <select name="priority" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                <option value="critical">Critical</option>
                                <option value="medium" selected>Medium</option>
                                <option value="low">Low</option>
                                <option value="lowest">Lowest</option>
                            </select>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="toggleNewReminderModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
                                Cancel
                            </button>
                            <button type="submit" id="sendReminderBtn" class="theme-primary-bg text-white px-4 py-2 rounded-md hover:opacity-90">
                                Send Reminder
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Toggle modals
        function toggleNewNoteModal() {
            const modal = document.getElementById('newNoteModal');
            modal.classList.toggle('hidden');
            modal.classList.toggle('flex');
        }

        function toggleNewReminderModal() {
            const modal = document.getElementById('newReminderModal');
            modal.classList.toggle('hidden');
            modal.classList.toggle('flex');
        }

        // Initialize any additional interactive components
        document.addEventListener('DOMContentLoaded', function() {
            // Check for success URL parameters and open the relevant modal
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('reminder_success')) {
                toggleNewReminderModal();
            }
            if (urlParams.has('note_success')) {
                toggleNewNoteModal();
            }

            // The form will now submit normally without JS interference
        });
    </script>
</body>

</html>