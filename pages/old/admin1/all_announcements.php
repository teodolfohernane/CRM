<?php
session_start();
require_once 'config/db_connect.php';

// Fetch unique departments from tbluser for modal select options
$departments = $conn->query("SELECT DISTINCT department FROM tbluser WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_ASSOC);
$user_types = ['Safety', 'Dispatch', 'Accounting', 'Driver'];

// Fetch all announcements (active and archived)
try {
    $stmt = $conn->query("SELECT id, title, details, image, department, user_type, archived, created_at, author FROM announcements ORDER BY created_at DESC");
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $error = '';
} catch (Exception $e) {
    $announcements = [];
    $error = "Failed to fetch announcements.";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Announcements</title>
    <link rel="stylesheet" href="./assets/css/dashboard.css">
    <style>
        .assetcorp-card {
            max-width: 900px;
            margin: 24px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
            padding: 0;
            overflow: hidden;
            transition: box-shadow 0.15s;
        }

        .assetcorp-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.13);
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
            font-size: 1.25rem;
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

        .assetcorp-tag.archived {
            background: #888;
        }

        .assetcorp-image {
            width: 100%;
            max-height: 320px;
            object-fit: contain;
            background: #eee;
            display: block;
        }

        .assetcorp-content {
            padding: 14px 24px 0 24px;
            font-size: 1.05rem;
            color: #222;
            min-height: 48px;
            max-height: 80px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: pre-line;
        }

        .assetcorp-footer {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 14px 24px 14px 24px;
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

        .assetcorp-action-btn:hover {
            background: #f0f2f5;
            color: #0d6efd;
        }

        .assetcorp-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        @media (max-width: 700px) {
            .assetcorp-card {
                max-width: 100%;
                margin: 0 0 18px 0;
                border-radius: 0;
            }

            .assetcorp-header,
            .assetcorp-title,
            .assetcorp-tags,
            .assetcorp-content,
            .assetcorp-footer {
                padding-left: 10px;
                padding-right: 10px;
            }
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-bullhorn fa-2x me-3"></i>
                                    <div>
                                        <h4 class="mb-0">Announcements</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Announcements List -->
            <div class="row">
                <div class="col-12">
                    <?php if (empty($announcements)): ?>
                        <div class="text-center text-muted p-5">No announcements found.</div>
                    <?php else: ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="assetcorp-card mb-4">
                                <!-- Header -->
                                <div class="assetcorp-header">
                                    <img src="../../media/asset-corp.png" class="assetcorp-avatar" alt="Avatar">
                                    <div class="assetcorp-meta">
                                        <div class="assetcorp-department">
                                            <?= htmlspecialchars($announcement['department']) ?>
                                        </div>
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
                                <a class="assetcorp-link" href="announcement_view.php?id=<?= $announcement['id'] ?>">
                                    <div class="assetcorp-title">
                                        <?= htmlspecialchars($announcement['title']) ?>
                                    </div>
                                </a>
                                <!-- Tags -->
                                <div class="assetcorp-tags">
                                    <?php if (!empty($announcement['user_type'])): ?>
                                        <span class="assetcorp-tag"><?= htmlspecialchars($announcement['user_type']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($announcement['archived']): ?>
                                        <span class="assetcorp-tag archived">Archived</span>
                                    <?php endif; ?>
                                </div>
                                <?php
                                $announcementImage = !empty($announcement['image'])
                                    ? '../../uploads/announcements/' . htmlspecialchars($announcement['image'])
                                    : '../../media/asset-corp.png';
                                ?>
                                <a class="assetcorp-link" href="announcement_view.php?id=<?= $announcement['id'] ?>">
                                    <img src="<?= $announcementImage ?>" class="assetcorp-image" alt="Announcement Image">
                                </a>
                                <!-- Content (short preview) -->
                                <div class="assetcorp-content py-2">
                                    <?= nl2br(htmlspecialchars(mb_strimwidth($announcement['details'], 0, 180, '...'))) ?>
                                </div>
                                <!-- Footer Actions -->
                                <div class="assetcorp-footer">
                                    <button class="assetcorp-action-btn" type="button" disabled>
                                        <i class="fa fa-thumbs-up"></i>
                                        <span>Like</span>
                                    </button>
                                    <a class="assetcorp-action-btn"
                                        href="announcement_view.php?id=<?= $announcement['id'] ?>&show_comments=1">
                                        <i class="fa fa-comment"></i>
                                        <span>Comment</span>
                                    </a>
                                    <button class="assetcorp-action-btn" type="button" disabled>
                                        <i class="fa fa-share"></i>
                                        <span>Share</span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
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
                                All Announcements
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
</body>

</html>