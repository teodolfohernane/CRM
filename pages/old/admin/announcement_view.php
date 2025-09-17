<?php
session_start();
require_once 'config/db_connect.php';
require_once 'includes/functions.php';
require_once 'helper/theme.php';
require_once 'helper/user_access.php';


// --- USER ACCESS CHECK ---
if (!has_access('announcement')) {
    header("Location: forbidden.view.php");
    exit();
}

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

if (!isset($pdo)) {
    $pdo = $conn;
}

// Get announcement ID from URL
$announcement_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$announcement = null;

if ($announcement_id > 0) {
    $sql = "SELECT id, title, details, image, department, user_type, archived, created_at, updated_at, author, is_active FROM announcements WHERE id = $announcement_id";
    $result = $conn->query($sql);
    if ($result && $announcement = $result->fetch(PDO::FETCH_ASSOC)) {
        // $announcement is now set
    } else {
        $announcement = null;
    }
}

// Demo: Store comments in session for this example
if (!isset($_SESSION['comments'])) {
    $_SESSION['comments'] = [];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    $comment = trim($_POST['comment_text']);
    if ($comment !== '') {
        // Use session admin_name if set, otherwise fallback to 'Anonymous'
        $userName = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Anonymous';
        $_SESSION['comments'][] = [
            'user' => htmlspecialchars($userName),
            'text' => htmlspecialchars($comment),
            'time' => date('Y-m-d H:i')
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Announcement</title>
    <style>
        .assetcorp-card {
            max-width: 1200px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
            padding: 0;
            overflow: hidden;
        }

        .assetcorp-header {
            display: flex;
            align-items: center;
            padding: 20px 24px 0 24px;
        }

        .assetcorp-avatar {
            width: 40px;
            height: 40px;
            border: 2px solid #ddd;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 12px;
        }

        .assetcorp-meta {
            flex: 1;
        }

        .assetcorp-meta .assetcorp-department {
            font-weight: 600;
            font-size: 1rem;
        }

        .assetcorp-meta .assetcorp-user-time {
            font-size: 0.95rem;
            color: #888;
        }

        .assetcorp-title {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 10px 0 0 0;
            padding: 0 24px;
        }

        .assetcorp-tags {
            padding: 8px 24px 0 24px;
        }

        .assetcorp-tag {
            display: inline-block;
            background: #e74c3c;
            color: #fff;
            font-size: 0.85rem;
            border-radius: 6px;
            padding: 2px 10px;
            margin-bottom: 4px;
        }

        .assetcorp-image {
            width: 100%;
            max-height: 420px;
            object-fit: contain;
            background: #eee;
            display: block;
        }

        .assetcorp-content {
            padding: 18px 24px 0 24px;
            font-size: 1.08rem;
            color: #222;
        }

        .assetcorp-footer {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 18px 24px 18px 24px;
            border-top: 1px solid #eee;
            background: #fafbfc;
        }

        .assetcorp-action-btn {
            background: none;
            border: none;
            color: #555;
            font-size: 1.08rem;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            border-radius: 6px;
            padding: 4px 10px;
            transition: background 0.15s;
        }

        .assetcorp-action-btn:hover,
        .assetcorp-action-btn.active {
            background: #f0f2f5;
            color: #0d6efd;
        }

        .fa-thumbs-up.liked {
            color: #0d6efd;
        }

        .share-tooltip {
            position: absolute;
            background: #222;
            color: #fff;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            top: -30px;
            left: 0;
            opacity: 0;
            transition: opacity 0.2s;
            pointer-events: none;
        }

        .share-btn-group {
            position: relative;
        }

        .assetcorp-comment-section {
            background: #f4f6fa;
            padding: 0 0 18px 0;
            border-radius: 0 0 12px 12px;
        }

        .assetcorp-no-comments {
            text-align: center;
            padding: 40px 0 30px 0;
        }

        .assetcorp-no-comments img {
            width: 60px;
            opacity: 0.7;
            margin-bottom: 10px;
        }

        .assetcorp-no-comments-title {
            color: #222;
            font-size: 1.2rem;
            font-weight: 600;
        }

        .assetcorp-no-comments-desc {
            color: #b0b3b8;
        }

        .assetcorp-comments-list {
            padding: 0 16px;
        }

        .assetcorp-comment-row {
            display: flex;
            align-items: flex-start;
            margin-bottom: 18px;
        }

        .assetcorp-comment-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            border: 2px solid #e4e6eb;
            background: #fff;
        }

        .assetcorp-comment-bubble {
            background: #fff;
            border-radius: 16px;
            padding: 10px 16px;
            min-width: 0;
            flex: 1;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        }

        .assetcorp-comment-header {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .assetcorp-comment-user {
            color: #1a237e;
            font-weight: 600;
        }

        .assetcorp-comment-time {
            color: #b0b3b8;
            font-size: 0.9em;
        }

        .assetcorp-comment-text {
            color: #222;
            margin-top: 2px;
            word-break: break-word;
        }

        .assetcorp-comment-actions {
            margin-top: 6px;
        }

        .assetcorp-comment-action {
            color: #b0b3b8;
            font-size: 0.95em;
            cursor: pointer;
            margin-right: 16px;
            transition: color 0.2s;
        }

        .assetcorp-comment-action:hover {
            color: #e74c3c;
        }

        .assetcorp-comment-inputbar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f4f6fa;
            padding: 12px 16px;
            border-radius: 24px;
            margin: 16px 12px 12px 12px;
            border: 1px solid #e4e6eb;
        }

        .assetcorp-comment-inputbar .assetcorp-comment-avatar {
            width: 32px;
            height: 32px;
            margin-right: 0;
        }

        .assetcorp-comment-input {
            background: #fff;
            color: #222;
            border: 1px solid #e4e6eb;
            border-radius: 18px;
            padding-left: 16px;
            flex: 1;
            transition: border 0.2s;
        }

        .assetcorp-comment-input:focus {
            border: 1.5px solid #e74c3c;
            outline: none;
        }

        .assetcorp-comment-sendbtn {
            background: #e74c3c;
            border: none;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            transition: background 0.2s;
        }

        .assetcorp-comment-sendbtn:hover {
            background: #c0392b;
        }

        .assetcorp-comment {
            border-bottom: 1px solid #eee;
            padding: 0.5rem 0;
        }

        @media (max-width: 700px) {
            .assetcorp-card {
                max-width: 100%;
                margin: 0;
                border-radius: 0;
            }

            .assetcorp-header,
            .assetcorp-title,
            .assetcorp-tags,
            .assetcorp-content,
            .assetcorp-footer,
            .assetcorp-comment-section {
                padding-left: 10px;
                padding-right: 10px;
            }
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>

    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="alert alert-info text-center mt-4 shadow-sm" role="alert"
            style="max-width:700px;margin:auto;border-radius:16px;background:linear-gradient(90deg,#f8fafc 60%,#e9ecef 100%);border:1.5px solid #e74c3c;">
            <div style="font-size:1.25rem; color:#1a237e;">
                <strong>Dear AssetCorp User,</strong>
            </div>
            <div class="mt-2" style="font-size:1.08rem; color:#444;">
                We appreciate your continued support and engagement.<br>
                <span style="color:#e74c3c;font-weight:600;">This announcement feature is currently in preview
                    mode.</span><br>
                Please stay tuned for more interactive options and improvements in the near future.
            </div>
            <div class="mt-3" style="font-size:1.02rem; color:#888;">
                Sincerely,<br>
                <span style="color:#1a237e;font-weight:600;">IT TEAM ANDY</span>
            </div>
        </div>
        <div class="assetcorp-card">
            <?php if ($announcement): ?>
                <!-- Header -->
                <div class="assetcorp-header">
                    <?php if (!empty($announcement['profile_image'])): ?>
                        <img src="<?= '../../uploads/profiles/' . htmlspecialchars($announcement['profile_image']) ?>"
                            class="assetcorp-avatar" alt="Avatar">
                    <?php else: ?>
                        <img src="../../media/asset-corp.png" class="assetcorp-avatar" alt="Default Avatar">
                    <?php endif; ?>
                    <div class="assetcorp-meta">
                        <div class="assetcorp-department"><?= htmlspecialchars($announcement['department']) ?></div>
                        <div class="assetcorp-user-time">
                            Posted by <b><?= htmlspecialchars($announcement['author']) ?></b>
                            • <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                        </div>
                    </div>
                    <div>
                        <i class="fa fa-ellipsis-h" style="color:#bbb;"></i>
                    </div>
                </div>
                <!-- Title -->
                <div class="assetcorp-title">
                    <?= htmlspecialchars($announcement['title']) ?>
                </div>
                <div class="assetcorp-tags">
                    <?php if (!empty($announcement['user_type'])): ?>
                        <span class="assetcorp-tag"><?= htmlspecialchars($announcement['user_type']) ?></span>
                    <?php endif; ?>
                    <?php if ($announcement['archived']): ?>
                        <span class="assetcorp-tag archived">Archived</span>
                    <?php endif; ?>
                </div>

                <?php
                // Show announcement image or default
                $announcementImage = !empty($announcement['image'])
                    ? '../../uploads/announcements/' . htmlspecialchars($announcement['image'])
                    : '../../media/asset-corp.png';
                ?>
                <img src="<?= $announcementImage ?>" class="assetcorp-image" alt="Announcement Image">
                <!-- Content -->
                <div class="assetcorp-content py-2 mt-2">
                    <?= nl2br(htmlspecialchars($announcement['details'])) ?>
                </div>
                <!-- Footer Actions -->
                <div class="assetcorp-footer">
                    <button id="assetcorpReactBtn" class="assetcorp-action-btn" type="button">
                        <i id="assetcorpLikeIcon" class="fa fa-thumbs-up"></i>
                        <span id="assetcorpLikeCount">0</span>
                    </button>
                    <button id="assetcorpCommentBtn" class="assetcorp-action-btn" type="button">
                        <i class="fa fa-comment"></i>
                        <span>Comment</span>
                    </button>
                    <div class="share-btn-group" style="position:relative;">
                        <button id="assetcorpShareBtn" class="assetcorp-action-btn" type="button">
                            <i class="fa fa-share"></i>
                            <span>Share</span>
                        </button>
                        <span id="assetcorpShareTooltip" class="share-tooltip">Copied!</span>
                    </div>
                </div>
                <!-- Comment Section -->
                <div id="assetcorpCommentSection" class="assetcorp-comment-section">
                    <?php if (empty($_SESSION['comments'])): ?>
                        <div class="assetcorp-no-comments">
                            <img src="../../media/chat-balloon.png" alt="No comments">
                            <div class="assetcorp-no-comments-title">No comments yet</div>
                            <div class="assetcorp-no-comments-desc">Be the first to comment.</div>
                        </div>
                    <?php else: ?>
                        <div class="assetcorp-comments-list mt-3">
                            <?php foreach (array_reverse($_SESSION['comments']) as $comment): ?>
                                <div class="assetcorp-comment-row">
                                    <!-- Avatar -->
                                    <img src="<?= isset($_SESSION['admin_profile_photo']) && $_SESSION['admin_profile_photo'] ? '../../uploads/profiles/' . htmlspecialchars($_SESSION['admin_profile_photo']) : '../../media/asset-corp.png' ?>"
                                        alt="Avatar" class="assetcorp-comment-avatar">
                                    <div class="assetcorp-comment-bubble">
                                        <div class="assetcorp-comment-header">
                                            <span class="assetcorp-comment-user"><?= $comment['user'] ?></span>
                                            <span class="assetcorp-comment-time"><?= $comment['time'] ?></span>
                                        </div>
                                        <div class="assetcorp-comment-text"><?= $comment['text'] ?></div>
                                        <div class="assetcorp-comment-actions">
                                            <span class="assetcorp-comment-action">Like</span>
                                            <span class="assetcorp-comment-action">Reply</span>
                                            <span class="assetcorp-comment-action"><?= rand(1, 5) ?>w</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Comment input bar -->
                    <form method="post" class="assetcorp-comment-inputbar">
                        <!-- Avatar -->
                        <img src="<?= isset($_SESSION['admin_profile_photo']) && $_SESSION['admin_profile_photo'] ? '../../uploads/profiles/' . htmlspecialchars($_SESSION['admin_profile_photo']) : '../../media/asset-corp.png' ?>"
                            alt="Avatar" class="assetcorp-comment-avatar">
                        <!-- Input -->
                        <input type="text" name="comment_text" class="assetcorp-comment-input"
                            placeholder="Comment as <?= isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Anonymous' ?>"
                            required>
                        <!-- Send Button -->
                        <button type="submit" class="assetcorp-comment-sendbtn">
                            <i class="fa fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="p-5 text-center text-muted">
                    Announcement not found.
                </div>
            <?php endif; ?>
        </div>
        <footer class="footer pt-3">
            <div class="container-fluid">
                <div class="row align-items-center justify-content-lg-between">
                    <div class="col-lg-6 mb-lg-0 mb-4">
                        <div class="copyright text-center text-sm text-muted text-lg-start">
                            ©
                            <script>
                                document.write(new Date().getFullYear())
                            </script>
                            Announcement View - AssetCorp
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </main>

    <script>
        // Like/React logic
        let liked = false;
        let likeCount = 0;
        const reactBtn = document.getElementById('assetcorpReactBtn');
        const likeIcon = document.getElementById('assetcorpLikeIcon');
        const likeCountSpan = document.getElementById('assetcorpLikeCount');
        reactBtn.addEventListener('click', function () {
            liked = !liked;
            likeIcon.classList.toggle('liked', liked);
            reactBtn.classList.toggle('active', liked);
            likeCount += liked ? 1 : -1;
            likeCountSpan.textContent = likeCount;
        });

        // Comment toggle
        const commentBtn = document.getElementById('assetcorpCommentBtn');
        const commentSection = document.getElementById('assetcorpCommentSection');
        commentBtn.addEventListener('click', function () {
            commentSection.style.display = commentSection.style.display === 'none' ? 'block' : 'none';
        });

        // Share logic
        const shareBtn = document.getElementById('assetcorpShareBtn');
        const shareTooltip = document.getElementById('assetcorpShareTooltip');
        shareBtn.addEventListener('click', function () {
            navigator.clipboard.writeText(window.location.href).then(function () {
                shareTooltip.style.opacity = 1;
                setTimeout(() => { shareTooltip.style.opacity = 0; }, 1200);
            });
        });
        if (window.location.search.includes('show_comments=1')) {
            commentSection.style.display = 'block';
            window.scrollTo({ top: commentSection.offsetTop - 100, behavior: 'smooth' });
        }
    </script>
    </body>

</html>