<?php
session_start();
require_once '../../config/db_connect.php';

// Authentication check
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'dispatch') {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_name = $_SESSION['admin_name'] ?? 'Dispatch User';
$user_type = $_SESSION['user_type'];

// Get current user's name from database to ensure it's up to date
try {
    $stmt = $conn->prepare('SELECT name FROM tbluser WHERE id = ?');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result && !empty($result['name'])) {
        $user_name = $result['name'];
    }
} catch (Exception $e) {
    // Fallback to session name if database query fails
    $user_name = $_SESSION['admin_name'] ?? 'Dispatch User';
}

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
    <title>Feedback Center - Dispatch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        .main-content {
            padding: 2rem;
        }

        .hero-header {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.5rem;
        }

        .hero-welcome {
            font-size: 1.2rem;
            color: #4f5d75;
            font-weight: 500;
        }

        .feedback-card {
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.55);
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.2rem 1.5rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(8px);
            transition: transform 0.15s, box-shadow 0.15s;
            border: none;
        }

        .feedback-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(44, 62, 80, 0.15);
        }

        .card-header {
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            color: white;
            border-radius: 20px 20px 0 0 !important;
            border: none;
            padding: 1.5rem;
        }

        .form-control,
        .form-select {
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #eebbc3;
            box-shadow: 0 0 0 3px rgba(238, 187, 195, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2d3748 0%, #232946 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(35, 41, 70, 0.3);
        }

        .btn-outline-primary {
            border: 2px solid #232946;
            color: #232946;
            border-radius: 12px;
            padding: 0.5rem 1.5rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-outline-primary:hover {
            background: #232946;
            color: white;
            transform: translateY(-2px);
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .priority-badge {
            font-size: 0.75rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .feedback-history-card {
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.7);
            box-shadow: 0 4px 20px rgba(44, 62, 80, 0.08);
            border: none;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .feedback-history-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(44, 62, 80, 0.12);
        }

        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .alert {
            border-radius: 16px;
            border: none;
            padding: 1rem 1.5rem;
        }

        .modal-content {
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 60px rgba(44, 62, 80, 0.15);
        }

        .modal-header {
            border-bottom: 1px solid #e2e8f0;
            border-radius: 24px 24px 0 0;
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            color: white;
        }

        .modal-header .btn-close {
            filter: invert(1);
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <div class="col-md-10 main-content">
                <!-- Hero Header -->
                <div class="hero-header">
                    <div>
                        <h1 class="hero-title">Feedback Center</h1>
                        <p class="hero-welcome">Report bugs, issues, or provide suggestions to help improve the system.</p>
                    </div>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Submit Feedback Form -->
                <div class="feedback-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>
                            Submit New Feedback
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" class="row g-4">
                            <div class="col-md-6">
                                <label for="issue_type" class="form-label fw-semibold">Issue Type *</label>
                                <select name="issue_type" id="issue_type" required class="form-select">
                                    <option value="">Select Issue Type</option>
                                    <option value="Bug">Bug Report</option>
                                    <option value="Feature Request">Feature Request</option>
                                    <option value="UI/UX Issue">UI/UX Issue</option>
                                    <option value="Performance Issue">Performance Issue</option>
                                    <option value="Data Issue">Data Issue</option>
                                    <option value="Security Concern">Security Concern</option>
                                    <option value="Dispatch System Issue">Dispatch System Issue</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="priority" class="form-label fw-semibold">Priority *</label>
                                <select name="priority" id="priority" required class="form-select">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="title" class="form-label fw-semibold">Title *</label>
                                <input type="text" name="title" id="title" required maxlength="255"
                                    class="form-control" placeholder="Brief description of the issue">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Description *</label>
                                <textarea name="description" id="description" required rows="4"
                                    class="form-control" placeholder="Please provide detailed information about the issue, including steps to reproduce if applicable"></textarea>
                            </div>

                            <div class="col-12 text-end">
                                <button type="submit" name="submit_feedback" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>
                                    Submit Feedback
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User's Feedback History -->
                <div class="feedback-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>
                            My Feedback History
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($user_feedback)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox text-muted" style="font-size: 4rem; opacity: 0.5;"></i>
                                <p class="text-muted mt-3 fs-5">No feedback submitted yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($user_feedback as $feedback): ?>
                                    <div class="col-lg-4 col-md-6 mb-4">
                                        <div class="feedback-history-card h-100">
                                            <div class="card-body p-4">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div>
                                                        <?php
                                                        $status_class = '';
                                                        switch ($feedback['status']) {
                                                            case 'pending':
                                                                $status_class = 'bg-warning text-dark';
                                                                break;
                                                            case 'in_progress':
                                                                $status_class = 'bg-info text-white';
                                                                break;
                                                            case 'resolved':
                                                                $status_class = 'bg-success text-white';
                                                                break;
                                                            case 'closed':
                                                                $status_class = 'bg-secondary text-white';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="status-badge <?php echo $status_class; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                                                        </span>
                                                    </div>
                                                    <?php
                                                    $priority_class = '';
                                                    switch ($feedback['priority']) {
                                                        case 'low':
                                                            $priority_class = 'bg-secondary text-white';
                                                            break;
                                                        case 'medium':
                                                            $priority_class = 'bg-info text-white';
                                                            break;
                                                        case 'high':
                                                            $priority_class = 'bg-warning text-dark';
                                                            break;
                                                        case 'urgent':
                                                            $priority_class = 'bg-danger text-white';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="priority-badge <?php echo $priority_class; ?>">
                                                        <?php echo ucfirst($feedback['priority']); ?>
                                                    </span>
                                                </div>

                                                <h6 class="card-title fw-bold mb-2"><?php echo htmlspecialchars($feedback['title']); ?></h6>
                                                <p class="text-muted small mb-2"><?php echo htmlspecialchars($feedback['issue_type']); ?></p>
                                                <p class="card-text small text-muted line-clamp-3 mb-3">
                                                    <?php echo htmlspecialchars(substr($feedback['description'], 0, 100)) . (strlen($feedback['description']) > 100 ? '...' : ''); ?>
                                                </p>

                                                <div class="d-flex justify-content-between align-items-center text-muted small mb-3">
                                                    <span><?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?></span>
                                                    <span><?php echo $feedback['comment_count']; ?> comment<?php echo $feedback['comment_count'] != 1 ? 's' : ''; ?></span>
                                                </div>

                                                <button onclick="viewFeedback(<?php echo $feedback['id']; ?>)"
                                                    class="btn btn-outline-primary btn-sm w-100">
                                                    <i class="fas fa-eye me-1"></i>
                                                    View Details
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Feedback Detail Modal -->
    <div class="modal fade" id="feedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-comment-dots me-2"></i>
                        Feedback Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="feedbackContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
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
                    $('#feedbackModal').modal('show');
                },
                error: function() {
                    alert('Error loading feedback details.');
                }
            });
        }

        // Auto-resize textarea
        $('#description').on('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    </script>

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
                    const tempAudio = new Audio('tone/messenger.mp3');
                    tempAudio.volume = 0.3;
                    tempAudio.play().catch(e => console.log('Fallback sound failed:', e));
                } catch (e) {
                    console.log('All audio methods failed:', e);
                }
            }

            // Function to check for new messages
            function checkForNewMessages() {
                const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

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
                        console.log('Error checking for new messages:', error);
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