<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
file_put_contents(__DIR__ . 'session_debug.txt', date('Y-m-d H:i:s') . "\n", FILE_APPEND);
echo '<!-- Debug: schedule.php loaded at ' . date('Y-m-d H:i:s') . ' -->';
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
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (
    isset($_POST['add_comment'], $_POST['announcement_id'], $_POST['comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $announcement_id = intval($_POST['announcement_id']);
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
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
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
$stmt = $conn->prepare("SELECT id, title, details, image, department, user_type, archived, created_at, updated_at, author, is_active FROM announcements WHERE is_active = 1 ORDER BY created_at DESC");
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Dispatch Announcements</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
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
        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }
        .page-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }
        .card-announcement {
            border-radius: 1.5rem;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            background: rgba(255,255,255,0.95);
            margin-bottom: 2rem;
            padding: 2rem 2rem 1.5rem 2rem;
        }
        .announcement-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.2rem;
        }
        .announcement-meta {
            font-size: 1.1rem;
            color: #3b82f6;
            margin-bottom: 1.1rem;
        }
        .announcement-content {
            color: #444;
            font-size: 1rem;
            margin-bottom: 1.1rem;
            text-align: left;
        }
        .announcement-date {
            color: #888;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }
        .announcement-badge {
            display: inline-block;
            font-size: 1rem;
            font-weight: 600;
            padding: 0.35rem 1.2rem;
            border-radius: 1.2rem;
            margin-top: 0.5rem;
            color: #fff;
            background: #006d5b;
            box-shadow: 0 2px 8px rgba(44,62,80,0.10);
            font-style: italic;
        }
        .announcement-img {
            width: 90px;
            height: 90px;
            object-fit: contain;
            margin-bottom: 1.2rem;
            border-radius: 50%;
            border: 5px solid #fff;
            box-shadow: 0 2px 8px rgba(44,62,80,0.10);
        }
        .comments-section {
            margin-top: 1.5rem;
        }
        .comments-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #232946;
            margin-bottom: 0.5rem;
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
        .user-type-badge.badge-dispatch {
            background: #4CAF50;
            color: white;
        }
        .user-type-badge.badge-admin {
            background: #2196F3;
            color: white;
        }
        .user-type-badge.badge-driver {
            background: #FF9800;
            color: white;
        }
        .user-type-badge.badge-other {
            background: #9C27B0;
            color: white;
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .comment-author {
            font-weight: 600;
            color: #3b82f6;
        }
        .user-type-badge {
            margin-left: 0.5rem;
            font-size: 0.9em;
            padding: 0.2em 0.7em;
            border-radius: 1em;
            background: #eebbc3;
            color: #232946;
        }
        .comment-date {
            color: #888;
            font-size: 0.95rem;
        }
        .comment-content {
            color: #444;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        .comment-actions {
            margin-top: 0.5rem;
        }
        .no-comments, .no-data {
            text-align: center;
            color: #888;
            margin: 2rem 0;
        }
        .add-comment-form textarea {
            resize: vertical;
        }
        @media (max-width: 1200px) {
            .main-content { padding: 1.2rem 0.5rem; }
        }
        @media (max-width: 900px) {
            .card-announcement { padding: 1.2rem; }
        }
        @media (max-width: 768px) {
            .main-content { padding: 0.5rem; }
            .page-header { font-size: 1.3rem; }
        }
    </style>
</head>
<body>
    <?php include 'includes/message_notification.php'; ?>
    <div class="container-fluid">
        <div class="row">
<?php include 'includes/sidebar.php'; ?>
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="page-header mb-4">
                    <i class="fas fa-bullhorn me-2"></i>Dispatch Announcements
    </div>
            <?php if (empty($announcements)): ?>
                    <div class="card card-announcement no-data">
                        <i class="fas fa-bullhorn fa-2x mb-2"></i>
                        <h3>No Active Announcements</h3>
                        <p>There are currently no active announcements to display.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="card card-announcement mb-5 p-4" style="border-radius: 1.5rem; box-shadow: 0 4px 24px rgba(44,62,80,0.10); border: 1px solid #e0e7ef;">
                            <div class="mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="flex-grow-1">
                                        <h2 class="fw-bold mb-1" style="font-size: 1.5rem; color: #232946;"><?= htmlspecialchars($announcement['title']) ?></h2>
                                        <div class="d-flex align-items-center text-muted mb-2" style="font-size: 1rem;">
                                            <i class="fas fa-calendar-alt me-2"></i> <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill bg-success ms-2" style="font-size: 1rem;">ACTIVE</span>
                                </div>
                                <div class="mb-3" style="font-size: 1.08rem; color: #444; white-space: pre-line;">
                                    <?= nl2br(htmlspecialchars($announcement['details'])) ?>
                                </div>
                                <?php if (!empty($announcement['updated_at']) && $announcement['updated_at'] !== $announcement['created_at']): ?>
                                    <div class="text-muted mb-2" style="font-size: 0.95rem;">
                                        <i class="fas fa-edit me-1"></i> Updated: <?= date('M d, Y', strtotime($announcement['updated_at'])) ?>
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex flex-wrap align-items-center gap-3 mb-2" style="font-size: 1rem;">
                                    <span><i class="fas fa-user-tie me-1"></i> <span class="text-secondary">By:</span> <?= htmlspecialchars($announcement['author'] ?: 'HR Department') ?></span>
                                    <span><i class="fas fa-building me-1"></i> <span class="text-secondary">Department:</span> <?= htmlspecialchars($announcement['department'] ?: 'HR') ?></span>
                                    <span><i class="fas fa-users me-1"></i> <span class="text-secondary">User Type:</span> <?= htmlspecialchars($announcement['user_type'] ?: 'all') ?></span>
                                </div>
                            </div>
                            <hr class="my-3" />
                            <div class="mb-2 d-flex align-items-center gap-3">
                                <span class="fw-semibold" style="font-size: 1.1rem;"><i class="fas fa-comments me-2"></i>Comments (<?= isset($comments[$announcement['id']]) ? count($comments[$announcement['id']]) : 0 ?>)</span>
                                <span class="ms-auto d-flex align-items-center gap-2" style="font-size: 0.95rem;">
                                    <span class="me-2">Color coding:</span>
                                    <span class="user-type-badge badge-dispatch me-1">DISPATCH</span>
                                    <span class="user-type-badge badge-admin me-1">ADMIN</span>
                                    <span class="user-type-badge badge-driver me-1">DRIVER</span>
                                    <span class="user-type-badge badge-other me-1">OTHER</span>
                                </span>
                            </div>
                            <div class="comments-section mt-2 w-100">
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
                                                        <?= htmlspecialchars($comment['name'] ?? '', ENT_QUOTES, 'utf-8') ?>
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
                                    <div class="no-comments d-flex align-items-center gap-2 p-3">
                                        <i class="fas fa-comment-slash fa-lg text-muted"></i>
                                        <span class="text-muted">No comments yet.</span>
                                    </div>
                                <?php endif; ?>
                                <!-- Add Comment Form -->
                                <form method="post" class="add-comment-form mt-3 p-3" style="background: #f8fafc; border-radius: 1rem; box-shadow: 0 2px 8px rgba(44,62,80,0.03); border: 1px solid #e0e7ef;">
                                    <div class="form-group mb-2">
                                        <textarea name="comment" rows="3" class="form-control" placeholder="Write a comment..." required style="border-radius: 0.75rem;"></textarea>
                                    </div>
                                    <div class="form-group mt-2 text-end">
                                        <button type="submit" name="add_comment" class="btn btn-primary px-4 fw-bold" style="border-radius: 0.75rem;">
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