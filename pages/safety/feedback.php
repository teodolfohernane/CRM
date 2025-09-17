<?php
session_start();
require_once '../../config/db_connect.php';

// Authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'safety') {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['safety_name'] ?? 'Safety User';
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
    $user_name = $_SESSION['safety_name'] ?? 'Safety User';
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
    <title>Feedback Center - Safety</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }

        .main-content {
            margin-left: 16.666667%;
            /* col-md-2 equivalent */
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }

        .card-header {
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            border: none;
            border-radius: 10px;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2d3748 0%, #232946 100%);
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .priority-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .feedback-card {
            transition: transform 0.2s;
        }

        .feedback-card:hover {
            transform: translateY(-2px);
        }

        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>

<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <h1 class="h3 mb-2 text-dark">Feedback Center</h1>
                    <p class="text-muted">Report bugs, issues, or provide suggestions to help improve the system.</p>
                </div>
            </div>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Submit Feedback Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-plus-circle me-2"></i>
                        Submit New Feedback
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <div class="col-md-6">
                            <label for="issue_type" class="form-label">Issue Type *</label>
                            <select name="issue_type" id="issue_type" required class="form-select">
                                <option value="">Select Issue Type</option>
                                <option value="Bug">Bug Report</option>
                                <option value="Feature Request">Feature Request</option>
                                <option value="UI/UX Issue">UI/UX Issue</option>
                                <option value="Performance Issue">Performance Issue</option>
                                <option value="Data Issue">Data Issue</option>
                                <option value="Security Concern">Security Concern</option>
                                <option value="Safety System Issue">Safety System Issue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="priority" class="form-label">Priority *</label>
                            <select name="priority" id="priority" required class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" name="title" id="title" required maxlength="255"
                                class="form-control" placeholder="Brief description of the issue">
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Description *</label>
                            <textarea name="description" id="description" required rows="4"
                                class="form-control" placeholder="Please provide detailed information about the issue, including steps to reproduce if applicable"></textarea>
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" name="submit_feedback" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i>
                                Submit Feedback
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- User's Feedback History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history me-2"></i>
                        My Feedback History
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($user_feedback)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3">No feedback submitted yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($user_feedback as $feedback): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card feedback-card h-100">
                                        <div class="card-body">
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
                                                    <span class="badge status-badge <?php echo $status_class; ?>">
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
                                                <span class="badge priority-badge <?php echo $priority_class; ?>">
                                                    <?php echo ucfirst($feedback['priority']); ?>
                                                </span>
                                            </div>

                                            <h6 class="card-title fw-bold"><?php echo htmlspecialchars($feedback['title']); ?></h6>
                                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($feedback['issue_type']); ?></p>
                                            <p class="card-text small text-muted line-clamp-3">
                                                <?php echo htmlspecialchars(substr($feedback['description'], 0, 100)) . (strlen($feedback['description']) > 100 ? '...' : ''); ?>
                                            </p>

                                            <div class="d-flex justify-content-between align-items-center text-muted small mb-3">
                                                <span><?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?></span>
                                                <span><?php echo $feedback['comment_count']; ?> comment<?php echo $feedback['comment_count'] != 1 ? 's' : ''; ?></span>
                                            </div>

                                            <button onclick="viewFeedback(<?php echo $feedback['id']; ?>)"
                                                class="btn btn-outline-primary btn-sm w-100">
                                                <i class="bi bi-eye me-1"></i>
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

    <!-- Feedback Detail Modal -->
    <div class="modal fade" id="feedbackModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Feedback Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="feedbackContent">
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
</body>

</html>