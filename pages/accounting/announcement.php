
<?php
// pages/accounting/announcement.php
require_once __DIR__ . '/../../config/db_connect.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow access if user_type is 'accounting' (tbladmin)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

// Get the appropriate user ID based on user type
$user_id = $_SESSION['admin_id'] ?? null;

if (!$user_id) {
    header("Location: ../sign-in.php");
    exit();
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle comment submission
if (
    isset($_POST['add_comment'], $_POST['announcement_id'], $_POST['comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $announcement_id = intval($_POST['announcement_id']);
    $comment = trim($_POST['comment']);
    $comment = strip_tags($comment); // Remove HTML tags
    $comment = mb_substr($comment, 0, 1000); // Limit length
    if ($comment !== '') {
        $stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$announcement_id, $user_id, $comment]);
        $_SESSION['comment_alert'] = "Comment posted successfully!";
        header("Location: " . $_SERVER['REQUEST_URI']); // Prevent resubmission
        exit();
    }
} else if (isset($_POST['add_comment'])) {
    $_SESSION['comment_alert'] = "Invalid CSRF token. Please try again.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Handle delete comment
if (
    isset($_POST['delete_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $stmt = $conn->prepare("DELETE FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $_SESSION['comment_alert'] = "Comment deleted.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Handle edit comment (show edit form)
$edit_comment_id = null;
$edit_comment_text = '';
if (
    isset($_POST['edit_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $stmt = $conn->prepare("SELECT comment FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $row = $stmt->fetch();
    if ($row) {
        $edit_comment_id = $comment_id;
        $edit_comment_text = $row['comment'];
    }
}

// Handle update comment
if (
    isset($_POST['update_comment'], $_POST['comment_id'], $_POST['new_comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $new_comment = trim($_POST['new_comment']);
    $new_comment = strip_tags($new_comment);
    $new_comment = mb_substr($new_comment, 0, 1000);
    if ($new_comment !== '') {
        $stmt = $conn->prepare("UPDATE announcement_comments SET comment = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_comment, $comment_id, $user_id]);
        $_SESSION['comment_alert'] = "Comment updated successfully.";
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Fetch all active announcements, newest first
$stmt = $conn->prepare("
    SELECT id, title, details, image, department, user_type, archived, created_at, updated_at, author, is_active 
    FROM announcements 
    WHERE is_active = 1 
    ORDER BY created_at DESC
");
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch comments for all announcements
$announcementIds = array_column($announcements, 'id');
$comments = [];
if ($announcementIds) {
    $in = str_repeat('?,', count($announcementIds) - 1) . '?';
    $stmt = $conn->prepare("SELECT c.*, u.name, u.user_type FROM announcement_comments c LEFT JOIN tbluser u ON c.user_id = u.id WHERE c.announcement_id IN ($in) ORDER BY c.created_at ASC");
    $stmt->execute($announcementIds);
    foreach ($stmt->fetchAll() as $comment) {
        $comments[$comment['announcement_id']][] = $comment;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include'includes/header.php'; ?>
    <title>Announcements - Accounting</title>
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

        .main-content {
            margin-left: 256px; /* Account for sidebar width */
            padding: 2.5rem 2rem 2rem 2rem;
            min-height: 100vh;
        }

        .announcement-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }

        .announcement-card {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(44, 62, 80, 0.15);
        }

        .announcement-title {
            color: #232946;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            line-height: 1.3;
        }

        .announcement-date {
            color: #4f5d75;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .announcement-content {
            color: #4f5d75;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            white-space: pre-line;
            font-size: 1rem;
        }

        .announcement-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #e0e7ff;
            font-size: 0.9rem;
            color: #4f5d75;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .no-announcements {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            padding: 4rem 2rem;
            text-align: center;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
        }

        .no-announcements i {
            font-size: 4rem;
            color: #b8c1ec;
            margin-bottom: 1.5rem;
        }

        .no-announcements h3 {
            color: #232946;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .no-announcements p {
            color: #4f5d75;
            font-size: 1.1rem;
        }

        .department-info {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e0e7ff;
        }

        .department-info .meta-item {
            margin-bottom: 0.5rem;
        }

        /* Comments Section Styles */
        .comments-section {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e7ff;
        }

        .comments-title {
            color: #232946;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .comment-count {
            color: #4f5d75;
            font-weight: 400;
        }

        .comments-list {
            margin-bottom: 1.5rem;
        }

        .comment-item {
            background: rgba(255, 255, 255, 0.5);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e0e7ff;
            position: relative;
        }

        /* Comment color coding based on user type */
        .comment-item.dispatch-user {
            border-left: 4px solid #4CAF50;
            background: rgba(76, 175, 80, 0.05);
        }

        .comment-item.admin-user {
            border-left: 4px solid #2196F3;
            background: rgba(33, 150, 243, 0.05);
        }

        .comment-item.driver-user {
            border-left: 4px solid #FF9800;
            background: rgba(255, 152, 0, 0.05);
        }

        .comment-item.other-user {
            border-left: 4px solid #9C27B0;
            background: rgba(156, 39, 176, 0.05);
        }

        .comment-item.safety-user {
            border-left: 4px solid #20c997;
            background: rgba(32, 201, 151, 0.05);
        }

        /* User type badges */
        .user-type-badge {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 0.5rem;
        }

        .badge-dispatch {
            background: #4CAF50;
            color: white;
        }

        .badge-admin {
            background: #2196F3;
            color: white;
        }

        .badge-driver {
            background: #FF9800;
            color: white;
        }

        .badge-other {
            background: #9C27B0;
            color: white;
        }

        .badge-safety {
            background: #20c997;
            color: white;
        }

        .color-legend {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            border: 1px solid #e0e7ff;
        }

        .color-legend .user-type-badge {
            font-size: 0.6rem;
            padding: 0.15rem 0.4rem;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .comment-author {
            color: #232946;
            font-size: 0.9rem;
        }

        .comment-date {
            color: #4f5d75;
            font-size: 0.8rem;
        }

        .comment-content {
            color: #4f5d75;
            line-height: 1.5;
            margin-bottom: 0.5rem;
        }

        .comment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .comment-actions .btn {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }

        .no-comments {
            text-align: center;
            color: #4f5d75;
            font-style: italic;
            padding: 1rem;
        }

        .no-comments i {
            margin-right: 0.5rem;
        }

        .add-comment-form {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid #e0e7ff;
        }

        .add-comment-form textarea {
            border: 1px solid #e0e7ff;
            border-radius: 8px;
            resize: vertical;
        }

        .add-comment-form textarea:focus {
            border-color: #a3cef1;
            box-shadow: 0 0 0 0.2rem rgba(163, 206, 241, 0.25);
        }

        .edit-comment-form textarea {
            border: 1px solid #e0e7ff;
            border-radius: 8px;
            resize: vertical;
        }

        .edit-comment-form textarea:focus {
            border-color: #a3cef1;
            box-shadow: 0 0 0 0.2rem rgba(163, 206, 241, 0.25);
        }

        /* Alert Styles */
        .alert {
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: none;
        }

        .alert-success {
            background: rgba(212, 237, 218, 0.8);
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: rgba(248, 215, 218, 0.8);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1.5rem 1rem 1rem 1rem;
            }
            
            .announcement-header {
                font-size: 1.5rem;
            }
            
            .announcement-card {
                padding: 1.5rem;
            }
            
            .announcement-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="announcement-header mb-4">
            <i class="fas fa-bullhorn me-2"></i>Announcements
        </div>
        
        <?php if (!empty($_SESSION['comment_alert'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_SESSION['comment_alert']) ?>
            </div>
            <?php unset($_SESSION['comment_alert']); ?>
        <?php endif; ?>
        
        <?php if (empty($announcements)): ?>
            <div class="no-announcements">
                <i class="fas fa-bullhorn"></i>
                <h3>No Active Announcements</h3>
                <p>There are currently no active announcements to display.</p>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $announcement): ?>
                <div class="announcement-card">
                    <div class="announcement-title">
                        <?= htmlspecialchars($announcement['title']) ?>
                    </div>
                    
                    <div class="announcement-date">
                        <i class="fas fa-calendar-alt"></i>
                        <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                        <?php if (!empty($announcement['updated_at']) && $announcement['updated_at'] !== $announcement['created_at']): ?>
                            <span style="font-size: 0.8em; color: #888;">(Updated: <?= date('M d, Y', strtotime($announcement['updated_at'])) ?>)</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($announcement['image'])): ?>
                        <div class="announcement-image mb-3">
                            <img src="<?= htmlspecialchars($announcement['image']) ?>" alt="Announcement Image" class="img-fluid rounded" style="max-width: 100%; height: auto;">
                        </div>
                    <?php endif; ?>
                    
                    <div class="announcement-content">
                        <?= nl2br(htmlspecialchars($announcement['details'])) ?>
                    </div>
                    
                    <div class="announcement-meta">
                        <div class="meta-item">
                            <i class="fas fa-user"></i>
                            <span>By: <?= htmlspecialchars($announcement['author'] ?? 'Unknown') ?></span>
                        </div>
                        
                        <div class="meta-item">
                            <i class="fas fa-circle"></i>
                            <span class="status-badge status-<?= $announcement['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $announcement['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (!empty($announcement['department'])): ?>
                        <div class="department-info">
                            <div class="meta-item">
                                <i class="fas fa-building"></i>
                                <span>Department: <?= htmlspecialchars($announcement['department']) ?></span>
                            </div>
                            
                            <?php if (!empty($announcement['user_type'])): ?>
                                <div class="meta-item">
                                    <i class="fas fa-users"></i>
                                    <span>User Type: <?= htmlspecialchars($announcement['user_type']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Comments Section -->
                    <div class="comments-section">
                        <h5 class="comments-title">
                            <i class="fas fa-comments me-2"></i>Comments
                            <span class="comment-count">(<?= isset($comments[$announcement['id']]) ? count($comments[$announcement['id']]) : 0 ?>)</span>
                        </h5>
                        
                        <!-- Color Legend -->
                        <div class="color-legend mb-3">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>Color coding:
                                <span class="user-type-badge badge-dispatch me-1">Dispatch</span>
                                <span class="user-type-badge badge-admin me-1">Admin</span>
                                <span class="user-type-badge badge-driver me-1">Driver</span>
                                <span class="user-type-badge badge-safety me-1">Safety</span>
                                <span class="user-type-badge badge-other me-1">Other</span>
                            </small>
                        </div>
                        
                        <?php if (!empty($comments[$announcement['id']])): ?>
                            <div class="comments-list">
                                <?php foreach ($comments[$announcement['id']] as $comment): ?>
                                    <?php
                                    // Determine user type for color coding
                                    $user_type_class = 'other-user';
                                    $user_type_badge = 'other';
                                    
                                    if (isset($comment['user_type'])) {
                                        switch (strtolower($comment['user_type'])) {
                                            case 'dispatch':
                                                $user_type_class = 'dispatch-user';
                                                $user_type_badge = 'dispatch';
                                                break;
                                            case 'admin':
                                                $user_type_class = 'admin-user';
                                                $user_type_badge = 'admin';
                                                break;
                                            case 'driver':
                                                $user_type_class = 'driver-user';
                                                $user_type_badge = 'driver';
                                                break;
                                            case 'safety':
                                                $user_type_class = 'safety-user';
                                                $user_type_badge = 'safety';
                                                break;
                                        }
                                    }
                                    ?>
                                    <div class="comment-item <?= $user_type_class ?>">
                                        <div class="comment-header">
                                            <strong class="comment-author">
                                                <?= htmlspecialchars($comment['name']) ?>
                                                <span class="user-type-badge badge-<?= $user_type_badge ?>"><?= ucfirst($user_type_badge) ?></span>
                                            </strong>
                                            <span class="comment-date"><?= date('M d, Y H:i', strtotime($comment['created_at'])) ?></span>
                                        </div>
                                        
                                        <?php if ($edit_comment_id == $comment['id']): ?>
                                            <form method="post" class="edit-comment-form">
                                                <textarea name="new_comment" rows="3" class="form-control" required><?= htmlspecialchars($edit_comment_text) ?></textarea>
                                                <div class="comment-actions mt-2">
                                                    <button type="submit" name="update_comment" class="btn btn-sm btn-primary">Save</button>
                                                    <button type="button" class="btn btn-sm btn-secondary" onclick="cancelEdit()">Cancel</button>
                                                </div>
                                                <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                            </form>
                                        <?php else: ?>
                                            <div class="comment-content">
                                                <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                                            </div>
                                            
                                            <?php if ($comment['user_id'] == $user_id): ?>
                                                <div class="comment-actions">
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                        <button type="submit" name="edit_comment" class="btn btn-sm btn-outline-primary">Edit</button>
                                                    </form>
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                        <button type="submit" name="delete_comment" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this comment?')">Delete</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="no-comments">
                                <i class="fas fa-comment-slash"></i>
                                <span>No comments yet.</span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Add Comment Form -->
                        <form method="post" class="add-comment-form">
                            <div class="form-group">
                                <textarea name="comment" rows="3" class="form-control" placeholder="Write a comment..." required></textarea>
                            </div>
                            <div class="form-group mt-2">
                                <button type="submit" name="add_comment" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i>Post Comment
                                </button>
                            </div>
                            <input type="hidden" name="announcement_id" value="<?= $announcement['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth scrolling and any additional interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to cards
            const cards = document.querySelectorAll('.announcement-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Function to cancel comment editing
        function cancelEdit() {
            // Reload the page to cancel editing
            window.location.reload();
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html> 