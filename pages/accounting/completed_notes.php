<?php
// All PHP logic must come before any HTML output
require_once __DIR__ . '/../../config/db_connect.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for debugging
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Fetch completed personal notes for the logged-in user
$completed_notes = [];
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $notes_stmt = $conn->prepare(
        "SELECT id, content, reminder_time, time_unit, created_at 
         FROM tblusernotes 
         WHERE user_id = ? AND status = 'completed'
         ORDER BY created_at DESC"
    );
    $notes_stmt->execute([$current_user_id]);
    $completed_notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Now we can include the header and start the HTML
include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Completed Notes</title>
</head>

<body class="bg-gray-100 font-sans">
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-1 p-8">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800">Completed Personal Notes</h1>
                <a href="notes.php" class="theme-secondary-bg text-white px-4 py-2 rounded-md hover:opacity-90">
                    &larr; Back to Notes
                </a>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-medium text-gray-600">Total Completed</h3>
                    <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo count($completed_notes); ?></p>
                </div>
            </div>

            <!-- Completed Notes List -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-2xl font-semibold mb-4 text-gray-700">Completed Notes Archive</h2>
                <div class="space-y-4">
                    <?php if (empty($completed_notes)): ?>
                        <p class="text-center text-gray-500 py-4">You have no completed notes.</p>
                    <?php else: ?>
                        <?php foreach ($completed_notes as $note): ?>
                            <div id="note-card-<?php echo $note['id']; ?>" class="bg-gray-50 p-4 rounded-lg border border-gray-200 opacity-70 transition-opacity">
                                <p id="note-content-<?php echo $note['id']; ?>" class="text-gray-600 line-through mb-3"><?php echo htmlspecialchars($note['content']); ?></p>
                                <div class="flex justify-between items-center text-sm text-gray-400">
                                    <span>
                                        Reminder was set for:
                                        <span class="font-medium">
                                            <?php echo htmlspecialchars($note['reminder_time']) . ' ' . htmlspecialchars($note['time_unit']); ?>
                                        </span>
                                    </span>
                                    <div class="flex items-center space-x-4">
                                        <span>
                                            Completed on: <?php echo htmlspecialchars(date('M d, Y', strtotime($note['created_at']))); ?>
                                        </span>
                                        <button
                                            onclick="toggleNoteView('note-content-<?php echo $note['id']; ?>', 'note-card-<?php echo $note['id']; ?>', this)"
                                            class="font-medium text-blue-600 hover:underline">
                                            View
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleNoteView(contentId, cardId, button) {
            const content = document.getElementById(contentId);
            const card = document.getElementById(cardId);

            if (content.classList.contains('line-through')) {
                content.classList.remove('line-through');
                card.classList.remove('opacity-70');
                button.textContent = 'Hide';
            } else {
                content.classList.add('line-through');
                card.classList.add('opacity-70');
                button.textContent = 'View';
            }
        }
    </script>
</body>

</html>