<?php
// pages/IT/notes.php
require_once __DIR__ . '/../../config/db_connect.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for debugging
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$reminder_error = '';
$reminder_success = false;
$note_error = '';
$note_success = false;

// Check if user wants to view completed items
$view_completed = isset($_GET['view']) && $_GET['view'] === 'completed';

// TEMP: Allow personal notes/reminders for testing if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Replace 1 with your actual user ID from tbluser
    $_SESSION['user_type'] = 'it'; // Or the correct type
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
                                            header('Location: notes.php?note_completed=1' . ($view_completed ? '&view=completed' : '')); // Redirect with success message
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
                                            header('Location: notes.php?note_deleted=1' . ($view_completed ? '&view=completed' : '')); // Redirect with success message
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
$completed_reminders = [];
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    
    // Get pending reminders
    $sent_reminders_stmt = $conn->prepare(
        "SELECT r.content, r.reminder_datetime, r.priority_level, r.status, u.name AS recipient_name
         FROM tblreminders r
         JOIN tbluser u ON r.recipient_id = u.id
         WHERE r.sender = ? AND r.sender_type = 'user' AND r.status = 'pending'
         ORDER BY r.reminder_datetime DESC"
    );
    $sent_reminders_stmt->execute([$current_user_id]);
    $sent_reminders = $sent_reminders_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get completed reminders
    $completed_reminders_stmt = $conn->prepare(
        "SELECT r.content, r.reminder_datetime, r.priority_level, r.status, u.name AS recipient_name
         FROM tblreminders r
         JOIN tbluser u ON r.recipient_id = u.id
         WHERE r.sender = ? AND r.sender_type = 'user' AND r.status IN ('completed', 'read')
         ORDER BY r.reminder_datetime DESC"
    );
    $completed_reminders_stmt->execute([$current_user_id]);
    $completed_reminders = $completed_reminders_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch active personal notes for the logged-in user
$personal_notes = [];
$completed_notes = [];
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    
    // Get active notes
    $notes_stmt = $conn->prepare(
        "SELECT id, content, reminder_time, time_unit, created_at 
         FROM tblusernotes 
         WHERE user_id = ? AND status = 'active'
         ORDER BY created_at DESC"
    );
    $notes_stmt->execute([$current_user_id]);
    $personal_notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get completed notes
    $completed_notes_stmt = $conn->prepare(
        "SELECT id, content, reminder_time, time_unit, created_at
         FROM tblusernotes 
         WHERE user_id = ? AND status = 'completed'
         ORDER BY created_at DESC"
    );
    $completed_notes_stmt->execute([$current_user_id]);
    $completed_notes = $completed_notes_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpg">
    <title>IT • Notes & Reminders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="min-h-screen bg-[#f5f7fb] text-[#0f172a]">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <main class="flex-1 flex flex-col">
            <?php include __DIR__ . '/includes/topbar.php'; ?>
            
            <div class="max-w-7xl mx-auto w-full px-4 py-6">
                <!-- Quote of the Day 
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?> -->
                
                <!-- Header Section -->
                <?php
                    $hero_title = 'Notes & Reminders';
                    $hero_subtitle = 'Manage your personal notes and reminders here';
                    $hero_actions_html = '<div class="flex gap-3">'
                        . '<button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white text-emerald-700 shadow-sm hover:shadow transition" data-bs-toggle="modal" data-bs-target="#newNoteModal">'
                        . '<i class="fas fa-plus"></i><span>Create Note</span></button>'
                        . '<button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white text-emerald-700 shadow-sm hover:shadow transition" data-bs-toggle="modal" data-bs-target="#newReminderModal">'
                        . '<i class="fas fa-bell"></i><span>Set Reminder</span></button>'
                        . '</div>';
                    $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                    include __DIR__ . '/includes/hero_banner.php';
                ?>

                <!-- Success/Error Messages -->
                <?php if (isset($_GET['note_completed'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                        <strong>Success!</strong> Note marked as complete.
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['note_deleted'])): ?>
                    <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-lg mb-6">
                        <strong>Success!</strong> Note has been deleted.
                    </div>
                <?php endif; ?>

                <!-- Main Content -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Personal Notes -->
                    <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/60">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-slate-800">
                                <?php echo $view_completed ? 'Completed Notes' : 'My Personal Notes'; ?>
                            </h3>
                            <?php if ($view_completed): ?>
                                <a href="notes.php" class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">← Back to Active Notes</a>
                            <?php else: ?>
                                <a href="notes.php?view=completed" class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">View Completed</a>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        $notes_to_show = $view_completed ? $completed_notes : $personal_notes;
                        $empty_message = $view_completed ? 'You have no completed notes.' : 'You have no active personal notes.';
                        ?>
                        
                        <?php if (empty($notes_to_show)): ?>
                            <div class="text-center py-8">
                                <div class="text-slate-400 text-4xl mb-3">📝</div>
                                <p class="text-slate-500"><?php echo $empty_message; ?></p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($notes_to_show as $note): ?>
                                    <div class="border border-slate-200 rounded-xl p-4 <?php echo $view_completed ? 'bg-green-50/50' : 'bg-slate-50/50'; ?>">
                                        <p class="text-slate-800 mb-3"><?php echo htmlspecialchars($note['content']); ?></p>
                                        <div class="flex items-center justify-between text-sm">
                                            <div class="flex items-center gap-4">
                                                <span class="text-slate-600">
                                                    Reminder in: <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($note['reminder_time']) . ' ' . htmlspecialchars($note['time_unit']); ?></span>
                                                </span>
                                                <?php if ($view_completed): ?>
                                                    <span class="text-slate-500 text-xs">
                                                        Completed: <?php echo date('M d, Y', strtotime($note['created_at'])); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!$view_completed): ?>
                                                <div class="flex gap-2">
                                                                                    <form method="post" action="notes.php<?php echo $view_completed ? '?view=completed' : ''; ?>" class="inline">
                                    <input type="hidden" name="action" value="complete_note">
                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                    <button type="submit" class="px-3 py-1 bg-emerald-500 hover:bg-emerald-600 text-white text-xs rounded-lg transition-colors">
                                        <i class="fas fa-check-circle mr-1"></i>Complete
                                    </button>
                                </form>
                                <form method="post" action="notes.php<?php echo $view_completed ? '?view=completed' : ''; ?>" class="inline" onsubmit="return confirm('Are you sure you want to delete this note?');">
                                    <input type="hidden" name="action" value="delete_note">
                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                    <button type="submit" class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-xs rounded-lg transition-colors">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <!-- Sent Reminders -->
                    <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/60">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-slate-800">
                                <?php echo $view_completed ? 'Completed Reminders' : 'Sent Reminders'; ?>
                            </h3>
                            <?php if ($view_completed): ?>
                                <a href="notes.php" class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">← Back to Active Reminders</a>
                            <?php else: ?>
                                <a href="notes.php?view=completed" class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">View Completed</a>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        $reminders_to_show = $view_completed ? $completed_reminders : $sent_reminders;
                        $empty_message = $view_completed ? 'You have no completed reminders.' : 'You have not sent any reminders yet.';
                        ?>
                        
                        <?php if (empty($reminders_to_show)): ?>
                            <div class="text-center py-8">
                                <div class="text-slate-400 text-4xl mb-3">🔔</div>
                                <p class="text-slate-500"><?php echo $empty_message; ?></p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-slate-200">
                                            <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Recipient</th>
                                            <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Message</th>
                                            <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Date</th>
                                            <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Priority</th>
                                            <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Status</th>
                                            <?php if ($view_completed): ?>
                                                <th class="text-left py-3 px-2 text-xs font-medium text-slate-500 uppercase tracking-wider">Completed</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200">
                                        <?php foreach ($reminders_to_show as $reminder): ?>
                                            <tr class="hover:bg-slate-50">
                                                <td class="py-3 px-2">
                                                    <div class="flex items-center">
                                                        <div class="w-8 h-8 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-600 text-sm font-semibold mr-3">
                                                            <?php echo strtoupper(substr($reminder['recipient_name'], 0, 1)); ?>
                                                        </div>
                                                        <span class="font-medium text-slate-800"><?php echo htmlspecialchars($reminder['recipient_name']); ?></span>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-2">
                                                    <div class="max-w-xs truncate text-slate-700" title="<?php echo htmlspecialchars($reminder['content']); ?>">
                                                        <?php echo htmlspecialchars($reminder['content']); ?>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-2 text-sm text-slate-600">
                                                    <?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($reminder['reminder_datetime']))); ?>
                                                </td>
                                                <td class="py-3 px-2">
                                                    <?php
                                                    $priority_classes = [
                                                        'critical' => 'bg-red-100 text-red-800',
                                                        'medium' => 'bg-yellow-100 text-yellow-800',
                                                        'low' => 'bg-blue-100 text-blue-800',
                                                        'lowest' => 'bg-slate-100 text-slate-800',
                                                    ];
                                                    $class = $priority_classes[strtolower($reminder['priority_level'])] ?? 'bg-slate-100 text-slate-800';
                                                    ?>
                                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $class; ?>">
                                                        <?php echo htmlspecialchars(ucfirst($reminder['priority_level'])); ?>
                                                    </span>
                                                </td>
                                                <td class="py-3 px-2">
                                                    <?php
                                                    $status_classes = [
                                                        'pending' => 'bg-slate-100 text-slate-800',
                                                        'sent' => 'bg-green-100 text-green-800',
                                                        'read' => 'bg-blue-100 text-blue-800',
                                                        'completed' => 'bg-emerald-100 text-emerald-800',
                                                    ];
                                                    $class = $status_classes[strtolower($reminder['status'])] ?? 'bg-slate-100 text-slate-800';
                                                    ?>
                                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $class; ?>">
                                                        <?php echo htmlspecialchars(ucfirst($reminder['status'])); ?>
                                                    </span>
                                                </td>
                                                <?php if ($view_completed): ?>
                                                    <td class="py-3 px-2 text-sm text-slate-600">
                                                        <?php echo htmlspecialchars(date('M d, Y', strtotime($reminder['reminder_datetime']))); ?>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <!-- Modals -->
                <!-- New Note Modal -->
                <div class="modal fade" id="newNoteModal" tabindex="-1" aria-labelledby="newNoteModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title text-lg font-semibold text-slate-800" id="newNoteModalLabel">Create Personal Note</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form id="personalNoteForm" method="post" action="notes.php">
                                <input type="hidden" name="action" value="save_note">
                                <div class="modal-body px-6 py-4">
                                    <?php if ($note_error): ?>
                                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6"><?php echo htmlspecialchars($note_error); ?></div>
                                    <?php elseif ($note_success || isset($_GET['note_success'])): ?>
                                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">Personal note saved successfully!</div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-6">
                                        <label for="note_content" class="block text-sm font-medium text-slate-700 mb-2">Note Content</label>
                                        <textarea id="note_content" name="note_content" rows="4" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent resize-vertical" placeholder="Enter your note content here..." required></textarea>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label for="reminder_time" class="block text-sm font-medium text-slate-700 mb-2">Reminder Time</label>
                                            <input type="number" id="reminder_time" name="reminder_time" value="5" min="1" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" required>
                                        </div>
                                        <div>
                                            <label for="time_unit" class="block text-sm font-medium text-slate-700 mb-2">Time Unit</label>
                                            <select id="time_unit" name="time_unit" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" required>
                                                <option value="minutes">Minute(s)</option>
                                                <option value="hours">Hour(s)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0 px-6 pb-6">
                                    <button type="button" class="px-4 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg transition-colors ml-3">Save Note</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- New Reminder Modal -->
                <div class="modal fade" id="newReminderModal" tabindex="-1" aria-labelledby="newReminderModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title text-lg font-semibold text-slate-800" id="newReminderModalLabel">Send Reminder</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form id="reminderForm" method="post" action="notes.php">
                                <input type="hidden" name="action" value="send_reminder">
                                <div class="modal-body px-6 py-4">
                                    <?php if ($reminder_error): ?>
                                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6"><?php echo htmlspecialchars($reminder_error); ?></div>
                                    <?php elseif ($reminder_success || isset($_GET['reminder_success'])): ?>
                                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">Reminder sent successfully!</div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-6">
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Send To</label>
                                        <select name="recipient_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" required>
                                            <option value="">Select Recipient</option>
                                            <?php foreach ($users as $user): ?>
                                                <option value="<?php echo $user['id']; ?>">
                                                    <?php echo htmlspecialchars($user['name']) . ' (' . htmlspecialchars($user['user_type']) . ')'; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-6">
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Message</label>
                                        <textarea name="message" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent resize-vertical" placeholder="Enter your reminder message here..." required></textarea>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-2">Date and Time</label>
                                            <input name="datetime" type="datetime-local" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" required>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-slate-700 mb-2">Priority</label>
                                            <select name="priority" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" required>
                                                <option value="critical">Critical</option>
                                                <option value="medium" selected>Medium</option>
                                                <option value="low">Low</option>
                                                <option value="lowest">Lowest</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0 px-6 pb-6">
                                    <button type="button" class="px-4 py-2 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg transition-colors ml-3">Send Reminder</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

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
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'it'); ?>;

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
