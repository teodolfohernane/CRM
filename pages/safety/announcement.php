<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();
if (!isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'safety' && $_SESSION['user_type'] !== 'admin')) {
    header("Location: ../sign-in.php");
    exit();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (
    isset($_POST['add_comment'], $_POST['announcement_id'], $_POST['comment'], $_POST['csrf_token']) &&
    !empty($_SESSION['user_type']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    require_once '../../config/db_connect.php';
    $announcement_id = intval($_POST['announcement_id']);
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    $comment = trim($_POST['comment']);
    $comment = strip_tags($comment);
    $comment = mb_substr($comment, 0, 1000);
    if ($comment !== '' && $user_id) {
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
    !empty($_SESSION['user_type'])
) {
    require_once '../../config/db_connect.php';
    $comment_id = intval($_POST['comment_id']);
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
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
    !empty($_SESSION['user_type'])
) {
    require_once '../../config/db_connect.php';
    $comment_id = intval($_POST['comment_id']);
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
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
    !empty($_SESSION['user_type'])
) {
    require_once '../../config/db_connect.php';
    $comment_id = intval($_POST['comment_id']);
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    $new_comment = trim($_POST['new_comment']);
    $new_comment = strip_tags($new_comment);
    $new_comment = mb_substr($new_comment, 0, 1000);
    if ($new_comment !== '' && $user_id) {
        $stmt = $conn->prepare("UPDATE announcement_comments SET comment = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_comment, $comment_id, $user_id]);
        $_SESSION['comment_alert'] = "Comment updated successfully.";
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}
require_once '../../config/db_connect.php';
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dashboard - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>

<style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }
    
        .announcement-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }
        .announcement-card {
            background: rgba(255, 255, 255, 0.85);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 1.5px solid #e0e7ef;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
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
        .comment-item.safety-user {
            border-left: 4px solid #20c997;
            background: rgba(32, 201, 151, 0.05);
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
                margin-left: 80px !important;
                padding: 1.5rem 1rem 1rem 1rem;
            }
        }
    </style>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="announcement-header mb-4">
                    <i class="fas fa-bullhorn me-2"></i>Driver Announcements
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
                                    <span style="font-size: 0.8em; color: #888;">(Updated:
                                        <?= date('M d, Y', strtotime($announcement['updated_at'])) ?>)</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($announcement['image'])): ?>
                                <div class="announcement-image mb-3">
                                    <img src="<?= htmlspecialchars($announcement['image']) ?>" alt="Announcement Image"
                                        class="img-fluid rounded" style="max-width: 100%; height: auto;">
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
                                    <span
                                        class="comment-count">(<?= isset($comments[$announcement['id']]) ? count($comments[$announcement['id']]) : 0 ?>)</span>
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
                                                        <span
                                                            class="user-type-badge badge-<?= $user_type_badge ?>"><?= ucfirst($user_type_badge) ?></span>
                                                    </strong>
                                                    <span
                                                        class="comment-date"><?= date('M d, Y H:i', strtotime($comment['created_at'])) ?></span>
                                                </div>
                                                <?php if ($edit_comment_id == $comment['id']): ?>
                                                    <form method="post" class="edit-comment-form">
                                                        <textarea name="new_comment" rows="3" class="form-control"
                                                            required><?= htmlspecialchars($edit_comment_text) ?></textarea>
                                                        <div class="comment-actions mt-2">
                                                            <button type="submit" name="update_comment"
                                                                class="btn btn-sm btn-primary">Save</button>
                                                            <button type="button" class="btn btn-sm btn-secondary"
                                                                onclick="window.location.reload()">Cancel</button>
                                                        </div>
                                                        <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                        <input type="hidden" name="csrf_token"
                                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    </form>
                                                <?php else: ?>
                                                    <div class="comment-content">
                                                        <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                                                    </div>
                                                    <?php if (($comment['user_id'] ?? null) == ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null)): ?>
                                                        <div class="comment-actions">
                                                            <form method="post" style="display:inline;">
                                                                <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                                <input type="hidden" name="csrf_token"
                                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                                <button type="submit" name="edit_comment"
                                                                    class="btn btn-sm btn-outline-primary">Edit</button>
                                                            </form>
                                                            <form method="post" style="display:inline;">
                                                                <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                                <input type="hidden" name="csrf_token"
                                                                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                                <button type="submit" name="delete_comment"
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Delete this comment?')">Delete</button>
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
                                        <textarea name="comment" rows="3" class="form-control" placeholder="Write a comment..."
                                            required></textarea>
                                    </div>
                                    <div class="form-group mt-2">
                                        <button type="submit" name="add_comment" class="btn btn-primary">
                                            <i class="fas fa-paper-plane me-1"></i>Post Comment
                                        </button>
                                    </div>
                                    <input type="hidden" name="announcement_id" value="<?= $announcement['id'] ?>">
                                    <input type="hidden" name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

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
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'safety'); ?>;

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