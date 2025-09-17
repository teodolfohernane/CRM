<?php
// Set session timeout to a longer duration (8 hours) - MUST be before session_start()
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.cookie_lifetime', 28800);

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Extend session lifetime on each request
if (isset($_SESSION['admin_id'])) {
    $_SESSION['last_activity'] = time();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    // Clear any existing session data
    session_destroy();
    header("Location: ../sign-in.php");
    exit();
}

// Check for session timeout (8 hours)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 28800)) {
    session_destroy();
    header("Location: ../sign-in.php?timeout=1");
    exit();
}

require_once '../../config/db_connect.php';

$user_id = $_SESSION['admin_id'];
$user_name = $_SESSION['admin_name'];
$user_type = $_SESSION['user_type'];

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $issue_type = trim($_POST['issue_type']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];

    if (!empty($issue_type) && !empty($title) && !empty($description)) {
        try {
            $stmt = $conn->prepare("INSERT INTO tbl_feedback (user_id, user_type, user_name, issue_type, title, description, priority) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $user_type, $user_name, $issue_type, $title, $description, $priority]);

            $success_message = "Feedback submitted successfully!";
        } catch (Exception $e) {
            $error_message = "Error submitting feedback. Please try again.";
        }
    } else {
        $error_message = "Please fill in all required fields.";
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $feedback_id = $_POST['feedback_id'];
    $comment = trim($_POST['comment']);

    if (!empty($comment)) {
        try {
            $stmt = $conn->prepare("INSERT INTO tbl_feedback_comments (feedback_id, user_id, user_type, user_name, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$feedback_id, $user_id, $user_type, $user_name, $comment]);

            $success_message = "Comment added successfully!";
        } catch (Exception $e) {
            $error_message = "Error adding comment. Please try again.";
        }
    } else {
        $error_message = "Please enter a comment.";
    }
}

// Get user's feedback
$user_feedback = [];
try {
    $stmt = $conn->prepare("
        SELECT f.*, 
               (SELECT COUNT(*) FROM tbl_feedback_comments WHERE feedback_id = f.id) as comment_count
        FROM tbl_feedback f 
        WHERE f.user_id = ? 
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $user_feedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading feedback.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Center - Accounting</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="bg-gray-100">
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <div class="ml-64 p-6">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Feedback Center</h1>
            <p class="text-gray-600">Report bugs, issues, or provide suggestions to help improve the system.</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Submit Feedback Form -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-plus-circle text-blue-500 mr-2"></i>
                Submit New Feedback
            </h2>

            <form method="POST" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="issue_type" class="block text-sm font-medium text-gray-700 mb-1">Issue Type *</label>
                        <select name="issue_type" id="issue_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Issue Type</option>
                            <option value="Bug">Bug Report</option>
                            <option value="Feature Request">Feature Request</option>
                            <option value="UI/UX Issue">UI/UX Issue</option>
                            <option value="Performance Issue">Performance Issue</option>
                            <option value="Data Issue">Data Issue</option>
                            <option value="Security Concern">Security Concern</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Priority *</label>
                        <select name="priority" id="priority" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Title *</label>
                    <input type="text" name="title" id="title" required maxlength="255"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Brief description of the issue">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description *</label>
                    <textarea name="description" id="description" required rows="4"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Please provide detailed information about the issue, including steps to reproduce if applicable"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" name="submit_feedback"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-md transition duration-200">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Submit Feedback
                    </button>
                </div>
            </form>
        </div>

        <!-- User's Feedback History -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-history text-green-500 mr-2"></i>
                My Feedback History
            </h2>

            <?php if (empty($user_feedback)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-inbox text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">No feedback submitted yet.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
                    <?php foreach ($user_feedback as $feedback): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition duration-200">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        <?php
                                        switch ($feedback['status']) {
                                            case 'pending':
                                                echo 'bg-yellow-100 text-yellow-800';
                                                break;
                                            case 'in_progress':
                                                echo 'bg-blue-100 text-blue-800';
                                                break;
                                            case 'resolved':
                                                echo 'bg-green-100 text-green-800';
                                                break;
                                            case 'closed':
                                                echo 'bg-gray-100 text-gray-800';
                                                break;
                                        }
                                        ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    <?php
                                    switch ($feedback['priority']) {
                                        case 'low':
                                            echo 'bg-gray-100 text-gray-800';
                                            break;
                                        case 'medium':
                                            echo 'bg-blue-100 text-blue-800';
                                            break;
                                        case 'high':
                                            echo 'bg-orange-100 text-orange-800';
                                            break;
                                        case 'urgent':
                                            echo 'bg-red-100 text-red-800';
                                            break;
                                    }
                                    ?>">
                                    <?php echo ucfirst($feedback['priority']); ?>
                                </span>
                            </div>

                            <h3 class="font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($feedback['title']); ?></h3>
                            <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($feedback['issue_type']); ?></p>
                            <p class="text-sm text-gray-500 mb-3 line-clamp-3"><?php echo htmlspecialchars(substr($feedback['description'], 0, 100)) . (strlen($feedback['description']) > 100 ? '...' : ''); ?></p>

                            <div class="flex justify-between items-center text-xs text-gray-500 mb-3">
                                <span><?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?></span>
                                <span><?php echo $feedback['comment_count']; ?> comment<?php echo $feedback['comment_count'] != 1 ? 's' : ''; ?></span>
                            </div>

                            <button onclick="viewFeedback(<?php echo $feedback['id']; ?>)"
                                class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-sm transition duration-200">
                                <i class="fas fa-eye mr-1"></i>
                                View Details
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Feedback Detail Modal -->
    <div id="feedbackModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-semibold text-gray-800">Feedback Details</h3>
                        <button onclick="closeFeedbackModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>

                    <div id="feedbackContent">
                        <!-- Content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewFeedback(feedbackId) {
            // Load feedback details via AJAX
            $.ajax({
                url: 'ajax/get_feedback_details.php',
                method: 'POST',
                data: {
                    feedback_id: feedbackId
                },
                success: function(response) {
                    $('#feedbackContent').html(response);
                    $('#feedbackModal').removeClass('hidden');
                },
                error: function() {
                    alert('Error loading feedback details.');
                }
            });
        }

        function closeFeedbackModal() {
            $('#feedbackModal').addClass('hidden');
        }

        // Close modal when clicking outside
        $('#feedbackModal').click(function(e) {
            if (e.target === this) {
                closeFeedbackModal();
            }
        });

        // Auto-resize textarea
        $('#description').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    </script>
</body>

</html>