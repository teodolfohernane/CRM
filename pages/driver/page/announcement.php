<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../../../config/db_connect.php';
require_once '../includes/theme-config.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle comment actions
if (
    isset($_POST['add_comment'], $_POST['announcement_id'], $_POST['comment'], $_POST['csrf_token']) &&
    !empty($_SESSION['driver_id']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $announcement_id = intval($_POST['announcement_id']);
    $user_id = intval($_SESSION['driver_id']);
    $comment = trim($_POST['comment']);
    $comment = strip_tags($comment);
    $comment = mb_substr($comment, 0, 1000);
    if ($comment !== '') {
        $stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$announcement_id, $user_id, $comment]);
        $_SESSION['comment_alert'] = "Comment posted successfully!";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }
} else if (isset($_POST['add_comment'])) {
    $_SESSION['comment_alert'] = "Invalid CSRF token. Please try again.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

if (
    isset($_POST['delete_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']) &&
    !empty($_SESSION['driver_id'])
) {
    $comment_id = intval($_POST['comment_id']);
    $user_id = intval($_SESSION['driver_id']);
    $stmt = $conn->prepare("DELETE FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $_SESSION['comment_alert'] = "Comment deleted.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

$edit_comment_id = null;
$edit_comment_text = '';
if (
    isset($_POST['edit_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']) &&
    !empty($_SESSION['driver_id'])
) {
    $comment_id = intval($_POST['comment_id']);
    $user_id = intval($_SESSION['driver_id']);
    $stmt = $conn->prepare("SELECT comment FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $row = $stmt->fetch();
    if ($row) {
        $edit_comment_id = $comment_id;
        $edit_comment_text = $row['comment'];
    }
}

if (
    isset($_POST['update_comment'], $_POST['comment_id'], $_POST['new_comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']) &&
    !empty($_SESSION['driver_id'])
) {
    $comment_id = intval($_POST['comment_id']);
    $user_id = intval($_SESSION['driver_id']);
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

// Fetch announcements
$stmt = $conn->prepare("SELECT id, title, details, image, department, user_type, archived, created_at, updated_at, author, is_active FROM announcements ORDER BY created_at DESC");
$stmt->execute();
$announcements = $stmt->fetchAll();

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

$driver_id = $_SESSION['driver_id'];
$driver_name = $_SESSION['driver_name'] ?? 'Driver';
$current_content_theme = $themes['content'][$_SESSION['content_theme']];

// Now include sidebar after all potential header redirects
require_once '../includes/sidebar.php';
?>

<?php include_once '../includes/quote_of_the_day.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Driver Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --neon-primary: #00f3ff;
            --neon-secondary: #9d00ff;
            --dark-bg: #0a0a1f;
            --card-bg: rgba(16, 16, 40, 0.6);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --neon-blue: var(--neon-primary);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            background: var(--dark-bg);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: var(--dark-bg);
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 0 20px var(--neon-blue);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h1 i {
            color: var(--neon-blue);
            font-size: 2rem;
        }

        .alert {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            border-left: 4px solid #48bb78;
            color: #48bb78;
        }

        .alert-danger {
            border-left: 4px solid #f56565;
            color: #f56565;
        }

        .announcements-container {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .announcement-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .announcement-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.05), rgba(157, 0, 255, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 243, 255, 0.1);
        }

        .announcement-card:hover::before {
            opacity: 1;
        }

        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 1;
        }

        .announcement-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
            flex: 1;
        }

        .announcement-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .announcement-date {
            color: #a0aec0;
            font-size: 0.9rem;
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
            letter-spacing: 0.5px;
        }

        .status-active {
            background: rgba(72, 187, 120, 0.2);
            color: #48bb78;
            border: 1px solid #48bb78;
            box-shadow: 0 0 10px rgba(72, 187, 120, 0.3);
        }

        .status-inactive {
            background: rgba(245, 101, 101, 0.2);
            color: #f56565;
            border: 1px solid #f56565;
            box-shadow: 0 0 10px rgba(245, 101, 101, 0.3);
        }

        .announcement-image {
            margin: 1.5rem 0;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            z-index: 1;
        }

        .announcement-image img {
            width: 100%;
            height: auto;
            border-radius: 12px;
        }

        .announcement-content {
            color: #cbd5e0;
            line-height: 1.7;
            margin-bottom: 1.5rem;
            white-space: pre-line;
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }

        .announcement-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 1;
        }

        .info-item {
            background: var(--glass-bg);
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid var(--glass-border);
            color: #a0aec0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-item strong {
            color: #fff;
            font-weight: 600;
        }

        .comments-section {
            border-top: 1px solid var(--glass-border);
            padding-top: 1.5rem;
            position: relative;
            z-index: 1;
        }

        .comments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .comments-title {
            color: #fff;
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .comments-title i {
            color: var(--neon-blue);
        }

        .comment-count {
            color: #a0aec0;
            font-weight: 400;
        }

        .color-legend {
            background: var(--glass-bg);
            border-radius: 8px;
            padding: 0.75rem;
            border: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .color-legend small {
            color: #a0aec0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-type-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-dispatch {
            background: rgba(72, 187, 120, 0.2);
            color: #48bb78;
            border: 1px solid #48bb78;
        }

        .badge-admin {
            background: rgba(66, 153, 225, 0.2);
            color: #4299e1;
            border: 1px solid #4299e1;
        }

        .badge-driver {
            background: rgba(237, 137, 54, 0.2);
            color: #ed8936;
            border: 1px solid #ed8936;
        }

        .badge-other {
            background: rgba(159, 122, 234, 0.2);
            color: #9f7aea;
            border: 1px solid #9f7aea;
        }

        .comments-list {
            margin-bottom: 1.5rem;
        }

        .comment-item {
            background: var(--glass-bg);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid var(--glass-border);
            position: relative;
            backdrop-filter: blur(5px);
        }

        .comment-item.dispatch-user {
            border-left: 4px solid #48bb78;
        }

        .comment-item.admin-user {
            border-left: 4px solid #4299e1;
        }

        .comment-item.driver-user {
            border-left: 4px solid #ed8936;
        }

        .comment-item.other-user {
            border-left: 4px solid #9f7aea;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .comment-author {
            color: #fff;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .comment-date {
            color: #718096;
            font-size: 0.8rem;
        }

        .comment-content {
            color: #cbd5e0;
            line-height: 1.5;
            margin-bottom: 0.5rem;
        }

        .comment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-secondary));
            color: #fff;
            box-shadow: 0 4px 15px rgba(0, 243, 255, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 243, 255, 0.4);
        }

        .btn-outline-primary {
            background: transparent;
            color: var(--neon-blue);
            border: 1px solid var(--neon-blue);
        }

        .btn-outline-primary:hover {
            background: var(--neon-blue);
            color: var(--dark-bg);
        }

        .btn-outline-danger {
            background: transparent;
            color: #f56565;
            border: 1px solid #f56565;
        }

        .btn-outline-danger:hover {
            background: #f56565;
            color: #fff;
        }

        .btn-secondary {
            background: #718096;
            color: #fff;
        }

        .btn-secondary:hover {
            background: #4a5568;
        }

        .no-comments {
            text-align: center;
            color: #718096;
            font-style: italic;
            padding: 2rem;
            background: var(--glass-bg);
            border-radius: 12px;
            border: 1px solid var(--glass-border);
        }

        .no-comments i {
            margin-right: 0.5rem;
            color: var(--neon-blue);
        }

        .add-comment-form {
            background: var(--glass-bg);
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-control {
            width: 100%;
            padding: 1rem;
            background: var(--dark-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: #fff;
            font-family: inherit;
            resize: vertical;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--neon-blue);
            box-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
        }

        .form-control::placeholder {
            color: #718096;
        }

        .no-announcements {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 4rem 2rem;
            text-align: center;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
        }

        .no-announcements i {
            font-size: 4rem;
            color: var(--neon-blue);
            margin-bottom: 1.5rem;
            text-shadow: 0 0 20px var(--neon-blue);
        }

        .no-announcements h3 {
            color: #fff;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .no-announcements p {
            color: #a0aec0;
            font-size: 1.1rem;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 80px;
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .announcement-card {
                padding: 1.5rem;
            }

            .announcement-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .announcement-meta {
                align-items: flex-start;
            }

            .announcement-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1>
                <i class="fas fa-bullhorn"></i>
                Announcements
            </h1>
        </div>

        <?php if (!empty($_SESSION['comment_alert'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['comment_alert']) ?>
            </div>
            <?php unset($_SESSION['comment_alert']); ?>
        <?php endif; ?>

        <div class="announcements-container">
            <?php if (empty($announcements)): ?>
                <div class="no-announcements">
                    <i class="fas fa-bullhorn"></i>
                    <h3>No Active Announcements</h3>
                    <p>There are currently no active announcements to display.</p>
                </div>
            <?php else: ?>
                <?php foreach ($announcements as $announcement): ?>
                    <div class="announcement-card">
                        <div class="announcement-header">
                            <div class="announcement-title">
                                <?= htmlspecialchars($announcement['title']) ?>
                            </div>
                            <div class="announcement-meta">
                                <div class="announcement-date">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                                    <?php if (!empty($announcement['updated_at']) && $announcement['updated_at'] !== $announcement['created_at']): ?>
                                        <span style="font-size: 0.8em; color: #888;">(Updated: <?= date('M d, Y', strtotime($announcement['updated_at'])) ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <span class="status-badge status-<?= $announcement['is_active'] ? 'active' : 'inactive' ?>">
                                    <?= $announcement['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </div>
                        </div>

                        <?php if (!empty($announcement['image'])): ?>
                            <div class="announcement-image">
                                <img src="<?= htmlspecialchars($announcement['image']) ?>" alt="Announcement Image">
                            </div>
                        <?php endif; ?>

                        <div class="announcement-content">
                            <?= nl2br(htmlspecialchars($announcement['details'])) ?>
                        </div>

                        <div class="announcement-info">
                            <div class="info-item">
                                <i class="fas fa-user"></i>
                                <strong>By:</strong> <?= htmlspecialchars($announcement['author'] ?? 'Unknown') ?>
                            </div>
                            <?php if (!empty($announcement['department'])): ?>
                                <div class="info-item">
                                    <i class="fas fa-building"></i>
                                    <strong>Department:</strong> <?= htmlspecialchars($announcement['department']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($announcement['user_type'])): ?>
                                <div class="info-item">
                                    <i class="fas fa-users"></i>
                                    <strong>User Type:</strong> <?= htmlspecialchars($announcement['user_type']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Comments Section -->
                        <div class="comments-section">
                            <div class="comments-header">
                                <h5 class="comments-title">
                                    <i class="fas fa-comments"></i>
                                    Comments
                                    <span class="comment-count">(<?= isset($comments[$announcement['id']]) ? count($comments[$announcement['id']]) : 0 ?>)</span>
                                </h5>
                            </div>

                            <!-- Color Legend -->
                            <div class="color-legend">
                                <small>
                                    <i class="fas fa-info-circle"></i>
                                    Color coding:
                                    <span class="user-type-badge badge-dispatch">Dispatch</span>
                                    <span class="user-type-badge badge-admin">Admin</span>
                                    <span class="user-type-badge badge-driver">Driver</span>
                                    <span class="user-type-badge badge-other">Other</span>
                                </small>
                            </div>

                            <?php if (!empty($comments[$announcement['id']])): ?>
                                <div class="comments-list">
                                    <?php foreach ($comments[$announcement['id']] as $comment): ?>
                                        <?php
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
                                                        <button type="button" class="btn btn-sm btn-secondary" onclick="window.location.reload()">Cancel</button>
                                                    </div>
                                                    <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                </form>
                                            <?php else: ?>
                                                <div class="comment-content">
                                                    <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                                                </div>
                                                <?php if ($comment['user_id'] == $_SESSION['driver_id']): ?>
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
                                <div class="form-group">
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
    </div>

    <!-- Message Notification System -->
    <div id="messageNotification" class="message-notification" style="display: none;">
        <div class="notification-content">
            <i class="fas fa-envelope"></i>
            <span id="notificationText">You have <span id="unreadCount">0</span> new message(s)</span>
            <div class="notification-actions">
                <button onclick="viewMessages()" class="btn-view">View Messages</button>
                <button onclick="dismissNotification()" class="btn-dismiss">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <style>
        .message-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-secondary));
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            max-width: 350px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideInRight 0.5s ease-out;
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-content i {
            font-size: 1.2rem;
            color: #fff;
        }

        .notification-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .btn-view {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        .btn-dismiss {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 6px 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-dismiss:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .message-notification.hide {
            animation: slideOutRight 0.5s ease-in forwards;
        }
    </style>

    </script>

    <!-- Audio element for notification sound -->
    <audio id="message-notification-sound" preload="auto">
        <source src="../tone/messenger.mp3" type="audio/mpeg">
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
                
                // Try HTML5 audio first (messenger.mp3)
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
                const currentUserId = <?php echo json_encode($_SESSION['driver_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'driver'); ?>;

                if (!currentUserId) {
                    console.log('⚠️ No current user ID found');
                    return;
                }
                
                console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

                // Fetch both direct and group unread message counts
                Promise.all([
                        // Direct messages
                        fetch('../../../ajax/messages_handler.php', {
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
                        fetch('../../../ajax/messages_handler.php', {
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

