<?php
session_start();
require_once 'config/db_connect.php';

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
        $_SESSION['comments'][] = [
            'user' => 'You',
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
            margin-right: 8px;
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
            padding: 0 24px 18px 24px;
            background: #fafbfc;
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

<body>
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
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
                <!-- Tags -->
                <div class="assetcorp-tags">
                    <?php if (!empty($announcement['user_type'])): ?>
                        <span class="assetcorp-tag"><?= htmlspecialchars($announcement['user_type']) ?></span>
                    <?php endif; ?>
                    <?php if ($announcement['archived']): ?>
                        <span class="assetcorp-tag" style="background:#888;">Archived</span>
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
                <div id="assetcorpCommentSection" class="assetcorp-comment-section" style="display:none;">
                    <form method="post" class="mb-3 d-flex gap-2">
                        <input type="text" name="comment_text" class="form-control" placeholder="Write a comment..."
                            required>
                        <button type="submit" class="btn btn-primary btn-sm">Post</button>
                    </form>
                    <div>
                        <?php foreach (array_reverse($_SESSION['comments']) as $comment): ?>
                            <div class="assetcorp-comment">
                                <strong><?= $comment['user'] ?></strong>
                                <span class="text-muted" style="font-size:0.85em;"><?= $comment['time'] ?></span>
                                <div><?= $comment['text'] ?></div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($_SESSION['comments'])): ?>
                            <div class="text-muted">No comments yet.</div>
                        <?php endif; ?>
                    </div>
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
                            Messaging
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