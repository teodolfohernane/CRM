<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'helper/user_access.php';

// --- USER ACCESS CHECK ---
if (!has_access('announcement')) {
    header("Location: forbidden.view.php");
    exit();
}

// Fetch unique departments from tbluser for modal select options
$departments = $conn->query("SELECT DISTINCT department FROM tbluser WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_ASSOC);
$user_types = ['Safety', 'Dispatch', 'Accounting'];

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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .assetcorp-card {
            max-width: 650px;
            margin: 32px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(60, 72, 100, 0.07);
            padding: 0;
            overflow: hidden;
            border: 1px solid #f0f2f5;
            transition: box-shadow 0.18s;
            position: relative;
        }

        .assetcorp-card:hover {
            box-shadow: 0 6px 24px rgba(60, 72, 100, 0.13);
        }

        .assetcorp-header {
            display: flex;
            align-items: center;
            padding: 22px 28px 0 28px;
            gap: 14px;
        }

        .assetcorp-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e4e6eb;
            background: #f6f8fa;
        }

        .assetcorp-meta {
            flex: 1;
            min-width: 0;
        }

        .assetcorp-meta .assetcorp-author {
            font-weight: 700;
            color: #222;
            font-size: 1.12rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .assetcorp-meta .assetcorp-role {
            color: #888;
            font-size: 0.99rem;
            font-weight: 500;
        }

        .assetcorp-meta .assetcorp-user-time {
            font-size: 0.97rem;
            color: #b0b3b8;
        }

        .assetcorp-pin {
            color: #1a76bf;
            font-size: 1.1rem;
            margin-right: 8px;
            font-weight: 600;
            background: #eaf3fb;
            border-radius: 5px;
            padding: 2px 8px;
        }

        .assetcorp-more {
            color: #bbb;
            font-size: 1.2rem;
            margin-left: 10px;
            cursor: pointer;
        }

        .assetcorp-type {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 1.02rem;
            font-weight: 600;
            margin: 12px 0 0 0;
            padding: 0 28px;
        }

        .assetcorp-type .fa {
            font-size: 1.1rem;
        }

        .assetcorp-type.general {
            color: #388e3c;
        }

        .assetcorp-type.sop {
            color: #1976d2;
        }

        .assetcorp-type.safety {
            color: #f59e0b;
        }

        .assetcorp-type.dispatch {
            color: #7c3aed;
        }

        .assetcorp-type.accounting {
            color: #ef4444;
        }

        .assetcorp-title {
            font-size: 1.22rem;
            font-weight: 700;
            margin: 10px 0 0 0;
            padding: 0 28px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .assetcorp-content {
            padding: 14px 28px 0 28px;
            font-size: 1.07rem;
            color: #222;
            min-height: 48px;
            white-space: normal;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            /* Show only 3 lines */
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            max-height: 4.5em;
            /* Adjust based on font-size and line count */
        }

        .assetcorp-image {
            width: 100%;
            max-height: 260px;
            object-fit: cover;
            background: #eaf3fb;
            display: block;
            margin-top: 16px;
        }

        .assetcorp-footer {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 14px 28px 14px 28px;
            border-top: 1px solid #f0f2f5;
            background: #fafbfc;
            font-size: 1.01rem;
            justify-content: space-between;
        }

        .assetcorp-footer-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .assetcorp-footer-right {
            display: flex;
            align-items: center;
            gap: 18px;
            color: #888;
            font-size: 0.97rem;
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
            transition: background 0.15s, color 0.15s;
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

        .assetcorp-tag {
            display: inline-block;
            background: #eaf3fb;
            color: #1a76bf;
            font-size: 0.92rem;
            border-radius: 6px;
            padding: 2px 10px;
            margin-right: 8px;
            margin-bottom: 4px;
            font-weight: 600;
        }

        .assetcorp-tag.archived {
            background: #f3f3f3;
            color: #888;
        }

        @media (max-width: 700px) {
            .assetcorp-card {
                max-width: 100%;
                margin: 0 0 18px 0;
                border-radius: 0;
            }

            .assetcorp-header,
            .assetcorp-title,
            .assetcorp-type,
            .assetcorp-content,
            .assetcorp-footer {
                padding-left: 12px;
                padding-right: 12px;
            }
        }

        /* Theme support (reuse your previous theme CSS for .assetcorp-card, .assetcorp-footer, etc.) */
        body.dark-theme .assetcorp-card,
        body.dark-theme .assetcorp-footer {
            background: var(--dark-color) !important;
            color: var(--light-color) !important;
            border: 1px solid #23272b !important;
        }

        body.dark-theme .assetcorp-header,
        body.dark-theme .assetcorp-title,
        body.dark-theme .assetcorp-type,
        body.dark-theme .assetcorp-content {
            background: var(--dark-color) !important;
            color: var(--light-color) !important;
        }

        body.dark-theme .assetcorp-tag {
            background: #23272b !important;
            color: var(--primary-color) !important;
        }

        body.dark-theme .assetcorp-tag.archived {
            background: #23272b !important;
            color: #888 !important;
        }

        body.dark-theme .assetcorp-image {
            background: #23272b !important;
        }

        body.dark-theme .assetcorp-avatar {
            border: 2px solid #23272b !important;
            background: #181c23 !important;
        }

        body.dark-theme .assetcorp-action-btn {
            color: #b0b3b8 !important;
        }

        body.dark-theme .assetcorp-action-btn:hover {
            background: #23272b !important;
            color: var(--primary-color) !important;
        }

        body.light-theme .assetcorp-card,
        body.light-theme .assetcorp-footer {
            background: #fff !important;
            color: #222 !important;
            border: 1px solid #f0f2f5 !important;
        }

        body.light-theme .assetcorp-header,
        body.light-theme .assetcorp-title,
        body.light-theme .assetcorp-type,
        body.light-theme .assetcorp-content {
            background: #fff !important;
            color: #222 !important;
        }

        body.light-theme .assetcorp-tag {
            background: #eaf3fb !important;
            color: #1a76bf !important;
        }

        body.light-theme .assetcorp-tag.archived {
            background: #f3f3f3 !important;
            color: #888 !important;
        }

        body.light-theme .assetcorp-image {
            background: #eaf3fb !important;
        }

        body.light-theme .assetcorp-avatar {
            border: 2px solid #e4e6eb !important;
            background: #f6f8fa !important;
        }

        body.light-theme .assetcorp-action-btn {
            color: #555 !important;
        }

        body.light-theme .assetcorp-action-btn:hover {
            background: #f0f2f5 !important;
            color: #0d6efd !important;
        }

        body.green-theme .assetcorp-card,
        body.green-theme .assetcorp-footer {
            background: #fff !important;
            color: #1a3d1a !important;
            border: 1px solid #b6e7c9 !important;
        }

        body.green-theme .assetcorp-header,
        body.green-theme .assetcorp-title,
        body.green-theme .assetcorp-type,
        body.green-theme .assetcorp-content {
            background: #fff !important;
            color: #1a3d1a !important;
        }

        body.green-theme .assetcorp-tag {
            background: #e6f9ed !important;
            color: #4e944f !important;
        }

        body.green-theme .assetcorp-tag.archived {
            background: #e6f9ed !important;
            color: #888 !important;
        }

        body.green-theme .assetcorp-image {
            background: #e6f9ed !important;
        }

        body.green-theme .assetcorp-avatar {
            border: 2px solid #b6e7c9 !important;
            background: #e6f9ed !important;
        }

        body.green-theme .assetcorp-action-btn {
            color: #4e944f !important;
        }

        body.green-theme .assetcorp-action-btn:hover {
            background: #e6f9ed !important;
            color: #1a76bf !important;
        }

        body.blue-theme .assetcorp-card,
        body.blue-theme .assetcorp-footer {
            background: #fff !important;
            color: #15395b !important;
            border: 1px solid #b6d8f7 !important;
        }

        body.blue-theme .assetcorp-header,
        body.blue-theme .assetcorp-title,
        body.blue-theme .assetcorp-type,
        body.blue-theme .assetcorp-content {
            background: #fff !important;
            color: #15395b !important;
        }

        body.blue-theme .assetcorp-tag {
            background: #eaf3fb !important;
            color: #1a76bf !important;
        }

        body.blue-theme .assetcorp-tag.archived {
            background: #eaf3fb !important;
            color: #888 !important;
        }

        body.blue-theme .assetcorp-image {
            background: #eaf3fb !important;
        }

        body.blue-theme .assetcorp-avatar {
            border: 2px solid #b6d8f7 !important;
            background: #eaf3fb !important;
        }

        body.blue-theme .assetcorp-action-btn {
            color: #1a76bf !important;
        }

        body.blue-theme .assetcorp-action-btn:hover {
            background: #eaf3fb !important;
            color: #0d6efd !important;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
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
                            <?php
                            // Announcement type logic for icon and color
                            $type = strtolower(trim($announcement['title']));
                            $typeClass = '';
                            $typeIcon = '';
                            $typeLabel = '';
                            if (stripos($type, 'general') !== false) {
                                $typeClass = 'general';
                                $typeIcon = 'fa-solid fa-table-cells-large';
                                $typeLabel = 'General';
                            } elseif (stripos($type, 'sop') !== false) {
                                $typeClass = 'sop';
                                $typeIcon = 'fa-solid fa-file-lines';
                                $typeLabel = 'SOP Updates';
                            } elseif (stripos($type, 'safety') !== false) {
                                $typeClass = 'safety';
                                $typeIcon = 'fa-solid fa-shield-halved';
                                $typeLabel = 'Safety';
                            } elseif (stripos($type, 'dispatch') !== false) {
                                $typeClass = 'dispatch';
                                $typeIcon = 'fa-solid fa-truck-fast';
                                $typeLabel = 'Dispatch';
                            } elseif (stripos($type, 'accounting') !== false) {
                                $typeClass = 'accounting';
                                $typeIcon = 'fa-solid fa-calculator';
                                $typeLabel = 'Accounting';
                            } else {
                                $typeClass = 'general';
                                $typeIcon = 'fa-solid fa-table-cells-large';
                                $typeLabel = 'General';
                            }
                            ?>
                            <div class="assetcorp-card mb-4">
                                <!-- Header -->
                                <div class="assetcorp-header">
                                    <img src="../../media/asset-corp.png" class="assetcorp-avatar" alt="Avatar">
                                    <div class="assetcorp-meta">
                                        <div class="assetcorp-author"><?= htmlspecialchars($announcement['author']) ?></div>
                                        <?php if (!empty($announcement['user_type'])): ?>
                                            <div class="assetcorp-role"><?= htmlspecialchars($announcement['user_type']) ?></div>
                                        <?php endif; ?>
                                        <div class="assetcorp-user-time">
                                            <?= date('M d, Y', strtotime($announcement['created_at'])) ?>,
                                            <?= date('h:i a', strtotime($announcement['created_at'])) ?>
                                        </div>
                                    </div>
                                    <?php if ($announcement['archived']): ?>
                                        <span class="assetcorp-pin"><i class="fa-solid fa-thumbtack"></i> Pinned</span>
                                    <?php endif; ?>
                                    <span class="assetcorp-more"><i class="fa fa-ellipsis-h"></i></span>
                                </div>
                                <!-- Announcement Type -->
                                <div class="assetcorp-type <?= $typeClass ?>">
                                    <i class="<?= $typeIcon ?>"></i>
                                    <?= $typeLabel ?>
                                </div>
                                <!-- Title -->
                                <a class="assetcorp-link" href="announcement_view.php?id=<?= $announcement['id'] ?>">
                                    <div class="assetcorp-title">
                                        <?= htmlspecialchars($announcement['title']) ?>
                                    </div>
                                </a>
                                <!-- Content (short preview) -->
                                <div class="assetcorp-content">
                                    <?php
                                    $details = mb_strimwidth($announcement['details'], 0, 220, '...');
                                    $details = preg_replace('/\.([A-Z])/', '. $1', $details);
                                    echo nl2br(htmlspecialchars($details));
                                    ?>
                                </div>
                                <!-- Image (if any) -->
                                <?php if (!empty($announcement['image'])): ?>
                                    <a class="assetcorp-link" href="announcement_view.php?id=<?= $announcement['id'] ?>">
                                        <img src="../../uploads/announcements/<?= htmlspecialchars($announcement['image']) ?>"
                                            class="assetcorp-image" alt="Announcement Image">
                                    </a>
                                <?php endif; ?>
                                <!-- Footer Actions -->
                                <div class="assetcorp-footer">
                                    <div class="assetcorp-footer-left">
                                        <button class="assetcorp-action-btn" type="button" disabled>
                                            <i class="fa fa-thumbs-up"></i>
                                            <span>React</span>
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
                                    <div class="assetcorp-footer-right">
                                        <a class="assetcorp-action-btn"
                                            href="announcement_view.php?id=<?= $announcement['id'] ?>">
                                            <i class="fa fa-arrow-right"></i>
                                            <span>View Full Post</span>
                                        </a>
                                    </div>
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