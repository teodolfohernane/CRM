<?php

date_default_timezone_set('UTC');
if (!isset($_SESSION['birthday_check']) || $_SESSION['birthday_check'] !== date('Y-m-d')) {
    include_once 'process/process_birthday_auto.php';
    $_SESSION['birthday_check'] = date('Y-m-d');
}

// Clean up old birthday notifications (run once per day)
if (!isset($_SESSION['birthday_notif_cleanup']) || $_SESSION['birthday_notif_cleanup'] !== date('Y-m-d')) {
    cleanup_old_birthday_notifications($conn);
    $_SESSION['birthday_notif_cleanup'] = date('Y-m-d');
}

function cleanup_old_birthday_notifications($conn)
{
    try {
        // Clean up birthday notifications older than 3 days
        $cleanup_date = date('Y-m-d', strtotime('-3 days'));

        // Get old birthday notification IDs
        $old_notif_stmt = $conn->prepare("
            SELECT n.id 
            FROM tbl_notifications n 
            WHERE n.type = 'birthday' 
            AND DATE(n.created_at) < ?
        ");
        $old_notif_stmt->execute([$cleanup_date]);
        $old_notification_ids = $old_notif_stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($old_notification_ids)) {
            // Delete from tbl_user_notifications first
            $placeholders = str_repeat('?,', count($old_notification_ids) - 1) . '?';
            $delete_user_notif_stmt = $conn->prepare("DELETE FROM tbl_user_notifications WHERE notification_id IN ($placeholders)");
            $delete_user_notif_stmt->execute($old_notification_ids);

            // Delete from tbl_notifications
            $delete_notif_stmt = $conn->prepare("DELETE FROM tbl_notifications WHERE id IN ($placeholders)");
            $delete_notif_stmt->execute($old_notification_ids);

            error_log("Cleaned up " . count($old_notification_ids) . " old birthday notifications");
        }
    } catch (Exception $e) {
        error_log("Error cleaning up birthday notifications: " . $e->getMessage());
    }
}

if (!function_exists('e')) {
    function e($string)
    {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}


$current_user_id = $_SESSION['admin_id'] ?? null;
$current_user_type = $_SESSION['user_type'] ?? null;

$notif_stmt = $conn->prepare("
    SELECT n.*, un.is_read,
        a.title AS announcement_title,
        a.details AS announcement_details,
        a.image AS announcement_image,
        a.author AS announcement_author
    FROM tbl_notifications n
    JOIN tbl_user_notifications un ON n.id = un.notification_id
    LEFT JOIN announcements a ON n.type = 'announcement' AND n.ref_id = a.id
    WHERE un.user_id = ? AND un.user_type = ?
    ORDER BY n.created_at DESC
    LIMIT 10
");
$notif_stmt->execute([$current_user_id, $current_user_type]);
$all_notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

$notif_count = 0;
foreach ($all_notifications as $notif) {
    if (empty($notif['is_read']))
        $notif_count++;
}

function timeAgo($datetime)
{
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return $diff . 's ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    } else {
        return date('M d', $timestamp);
    }
}
?>

<!-- New Side-by-Side Layout: Quote on Left, Header Navigation on Right -->
<div class="header-layout-container mx-4 pt-3 mb-3">
    <div class="header-flex-wrapper">
        <!-- Quote Section on the Left -->
        <div class="quote-section" data-bs-toggle="modal" data-bs-target="#editQuoteModal">
            <div class="quote-card">
                <div class="quote-card-header">
                    <div class="quote-icon">
                        <i class="fas fa-quote-left"></i>
                    </div>
                    <h6 class="quote-title">"Quote of The Day"</h6>
                    <div class="quote-icon">
                        <i class="fas fa-quote-right"></i>
                    </div>
                </div>
                <div class="quote-content">
                    <blockquote class="quote-text" id="quote-text">Loading...</blockquote>
                    <cite class="quote-author" id="quote-author"></cite>
                </div>
            </div>
        </div>

        <!-- Header Navigation Section on the Right -->
        <div class="header-nav-section">
            <nav class="navbar navbar-main navbar-expand-lg px-0 shadow-none border-radius-xl" id="navbarBlur">
                <div class="container-fluid py-1 px-3">
                    <!-- Sidebar Toggler for Mobile (always visible) -->
                    <button class="btn d-lg-none me-2" type="button" data-bs-toggle="collapse"
                        data-bs-target="#sidenav-collapse-main" aria-controls="sidenav-collapse-main" aria-expanded="false"
                        aria-label="Toggle sidebar">
                        <i class="fas fa-bars"></i>
                    </button>
                    <nav aria-label="breadcrumb" class="flex-grow-1 w-100">
                        <!-- Breadcrumb or other navigation content can go here -->
                    </nav>

                    <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4 justify-content-end" id="navbar">
                        <ul class="navbar-nav align-items-center ms-3">
                            <!-- Notifications Dropdown -->
                            <li class="nav-item dropdown d-flex align-items-center gap-2 me-3">
                                <a href="#"
                                    class="icon-btn position-relative rounded-circle d-flex align-items-center justify-content-center"
                                    id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                    style="width:40px;height:40px;background:#222;">
                                    <i class="fas fa-bell text-warning"></i>
                                    <span
                                        class="badge position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary"
                                        style="font-size:0.75rem;<?= $notif_count == 0 ? 'display:none;' : '' ?>" id="notif-count">
                                        <?= $notif_count > 0 ? $notif_count : '' ?>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="notifDropdown"
                                    style="min-width:340px;max-width:370px;">
                                    <li class="px-2 pb-2">
                                        <div class="fw-bold text-primary mb-2" style="font-size:1.05rem;">
                                            <i class="fa fa-bell me-1 text-warning"></i> Notifications
                                        </div>
                                        <?php if (count($all_notifications) > 0): ?>
                                            <?php foreach ($all_notifications as $notif): ?>
                                                <div class="dropdown-item d-flex align-items-center py-2 notification-item<?= !$notif['is_read'] ? ' unread' : '' ?>"
                                                    data-id="<?= $notif['id'] ?>"
                                                    style="background:<?= !$notif['is_read'] ? '#e6f3ff' : '#f8fff4' ?>;border-radius:8px;margin-bottom:4px;">
                                                    <?php if ($notif['type'] === 'birthday'): ?>
                                                        <?php
                                                        $profile_img = '/projectasset/media/asset-corp.png';
                                                        if (!empty($notif['ref_id'])) {
                                                            $stmt = $conn->prepare("SELECT u.profile_photo FROM tbluser u JOIN birthdays b ON u.id = b.user_id WHERE b.id = ?");
                                                            $stmt->execute([$notif['ref_id']]);
                                                            $user = $stmt->fetch(PDO::FETCH_ASSOC);
                                                            if ($user && !empty($user['profile_photo'])) {
                                                                $profile_img = '/projectasset/uploads/profile_photos/' . e($user['profile_photo']);
                                                            }
                                                        }
                                                        ?>
                                                        <span class="position-relative" style="margin-right:14px;">
                                                            <img src="<?= $profile_img ?>" alt="Birthday"
                                                                style="width:48px;height:48px;object-fit:cover;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.07);background:#fff;">
                                                            <span style="position:absolute;bottom:-4px;right:-4px;font-size:1.3rem;">
                                                                <i class="fas fa-birthday-cake text-warning"></i>
                                                            </span>
                                                        </span>
                                                        <div style="min-width:0;">
                                                            <div class="fw-bold text-success">
                                                                Birthday
                                                            </div>
                                                            <div class="small text-muted" style="
                                                                max-width:220px;
                                                                display:-webkit-box;
                                                                -webkit-line-clamp:3;
                                                                -webkit-box-orient:vertical;
                                                                overflow:hidden;
                                                                text-overflow:ellipsis;
                                                                white-space:normal;
                                                            ">
                                                                "<?= e($notif['message']) ?>"
                                                            </div>
                                                            <div class="text-xs text-secondary notif-time"
                                                                data-created="<?= htmlspecialchars($notif['created_at']) ?>">
                                                                <?= timeAgo($notif['created_at']) ?>
                                                            </div>
                                                        </div>

                                                    <?php elseif ($notif['type'] === 'schedule'): ?>
                                                        <span class="position-relative" style="margin-right:14px;">
                                                            <div
                                                                style="width:48px;height:48px;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);border-radius:12px;display:flex;align-items-center;justify-content:center;box-shadow:0 2px 8px rgba(102,126,234,0.3);">
                                                                <i class="fas fa-calendar-alt text-white" style="font-size:1.4rem;"></i>
                                                            </div>
                                                            <span
                                                                style="position:absolute;bottom:-4px;right:-4px;background:#fff;border-radius:50%;padding:2px;box-shadow:0 1px 4px rgba(0,0,0,0.1);">
                                                                <i class="fas fa-clock text-primary" style="font-size:0.9rem;"></i>
                                                            </span>
                                                        </span>
                                                        <div style="min-width:0;">
                                                            <div class="fw-bold text-primary">
                                                                Schedule
                                                            </div>
                                                            <div class="small text-muted" style="
                                                            max-width:220px;
                                                            display:-webkit-box;
                                                            -webkit-line-clamp:3;
                                                            -webkit-box-orient:vertical;
                                                            overflow:hidden;
                                                            text-overflow:ellipsis;
                                                            white-space:normal;
                                                        ">
                                                                <?= e($notif['message']) ?>
                                                            </div>
                                                            <div class="text-xs text-secondary notif-time"
                                                                data-created="<?= htmlspecialchars($notif['created_at']) ?>">
                                                                <?= timeAgo($notif['created_at']) ?>
                                                            </div>
                                                        </div>
                                                    <?php elseif ($notif['type'] === 'announcement'): ?>
                                                        <span class="position-relative" style="margin-right:14px;">
                                                            <img src="<?= !empty($notif['announcement_image']) ? '/projectasset/uploads/announcements/' . e($notif['announcement_image']) : '/projectasset/media/asset-bullhorn.png' ?>"
                                                                alt="Announcement"
                                                                style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                                                            <span style="position:absolute;bottom:-4px;right:-4px;font-size:1.3rem;">
                                                                <i class="fas fa-bullhorn text-info"></i>
                                                            </span>
                                                        </span>
                                                        <div style="min-width:0;">
                                                            <div>
                                                                <span class="fw-bold text-primary"
                                                                    style="max-width:140px;display:inline-block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;vertical-align:bottom;">
                                                                    <?= e($notif['announcement_title']) ?>
                                                                </span>
                                                            </div>
                                                            <div class="small text-muted" style="
                                                                max-width:220px;
                                                                display:-webkit-box;
                                                                -webkit-line-clamp:3;
                                                                -webkit-box-orient:vertical;
                                                                overflow:hidden;
                                                                text-overflow:ellipsis;
                                                                white-space:normal;
                                                            ">
                                                                "<?= e($notif['announcement_details']) ?>"
                                                            </div>
                                                            <div class="text-xs text-secondary notif-time"
                                                                data-created="<?= htmlspecialchars($notif['created_at']) ?>">
                                                                <?= timeAgo($notif['created_at']) ?>
                                                            </div>
                                                        </div>

                                                    <?php else: ?>
                                                        <img src="/projectasset/media/asset-corp.png" alt="Notification"
                                                            style="width:32px;height:32px;object-fit:cover;border-radius:6px;margin-right:10px;">
                                                        <div style="min-width:0;">
                                                            <div class="fw-bold text-primary">
                                                                <?= ucfirst($notif['type']) ?>
                                                            </div>
                                                            <div class="small text-muted"
                                                                style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                                <?= e($notif['message']) ?>
                                                            </div>
                                                            <div class="text-xs text-secondary notif-time"
                                                                data-created="<?= htmlspecialchars($notif['created_at']) ?>">
                                                                <?= timeAgo($notif['created_at']) ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!$notif['is_read']): ?>
                                                        <span class="unread-dot"
                                                            style="width:10px;height:10px;background:#2196f3;border-radius:50%;display:inline-block;margin-left:8px;"></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="dropdown-item text-center text-muted py-3">No notifications</div>
                                        <?php endif; ?>
                                    </li>
                                    <li>
                                        <a href="/projectasset/pages/admin/all_notifications.php"
                                            class="dropdown-item text-center text-primary fw-bold py-2">
                                            Show all notifications
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <!-- Settings/Profile Dropdown (unchanged) -->
                            <li class="nav-item dropdown d-flex align-items-center">
                                <a href="#" class="icon-btn rounded-circle d-flex align-items-center justify-content-center p-0"
                                    id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                    style="width:40px;height:40px;overflow:hidden;background:#e5e5e5;">
                                    <div class="profile-img-status-wrapper position-absolute" style="width:100%;height:100%;">
                                        <img id="header-profile-img" src="/projectasset/media/assetlogo-removebg-preview.png" alt="Profile"
                                            style="width:100%;height:100%;object-fit:cover;">
                                        <span class="profile-status-indicator online"></span>
                                    </div>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="profileDropdown"
                                    style="min-width: 220px;">
                                    <li class="px-2 pb-2">
                                        <div class="d-flex align-items-center">
                                            <img id="dropdown-profile-img" src="/projectasset/media/assetlogo-removebg-preview.png"
                                                alt="Profile"
                                                style="width:48px;height:48px;object-fit:cover;border-radius:50%;margin-right:14px;">
                                            <div>
                                                <div id="dropdown-profile-name" class="fw-bold"></div>
                                                <div id="dropdown-profile-email" class="small text-muted"></div>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li>
                                        <a class="dropdown-item border-radius-md d-flex align-items-center"
                                            href="/projectasset/pages/admin/system_settings.view.php">
                                            <i class="fa fa-tools me-2"></i> System Settings
                                        </a>
                                    </li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li>
                                        <a class="dropdown-item border-radius-md d-flex align-items-center text-danger fw-bold"
                                            href="/projectasset/logout.php">
                                            <i class="fa fa-sign-out-alt me-2"></i> Sign out
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </div>
</div>
<div class="modal fade" id="editQuoteModal" tabindex="-1" aria-labelledby="editQuoteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editQuoteForm" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title" id="editQuoteModalLabel">Edit Quote of the Day</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="quoteInput" class="form-label">Quote</label>
                    <textarea class="form-control" id="quoteInput" name="quote" rows="3" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="authorInput" class="form-label">Author</label>
                    <input type="text" class="form-control" id="authorInput" name="author" required>
                </div>
                <div class="mb-3">
                    <label for="quoteImageInput" class="form-label">Quote Image (optional)</label>
                    <input type="file" class="form-control" id="quoteImageInput" name="quote_image" accept="image/*">
                    <div id="currentQuoteImage" class="mt-2"></div>
                </div>
                <input type="hidden" id="quoteIdInput" name="id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>

    function jsTimeAgo(dateString) {
        const now = new Date();
        const then = new Date(dateString + ' UTC'); // ensure UTC
        const diff = Math.floor((now - then) / 1000);

        if (diff < 60) return diff + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
        return then.toLocaleDateString();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.notif-time').forEach(function (el) {
            const created = el.getAttribute('data-created');
            if (created) {
                el.textContent = jsTimeAgo(created);
            }
        });

        // Per-notification mark as read
        document.querySelectorAll('.notification-item.unread').forEach(function (item) {
            item.addEventListener('click', function () {
                const notifId = this.getAttribute('data-id');
                fetch('/projectasset/pages/admin/api/mark_notification_read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notification_id: notifId })
                }).then(res => res.json()).then(resp => {
                    if (resp.success) {
                        this.classList.remove('unread');
                        this.style.background = '#f8fff4';
                        const dot = this.querySelector('.unread-dot');
                        if (dot) dot.remove();
                        // Update badge count
                        let badge = document.getElementById('notif-count');
                        let count = parseInt(badge.textContent) || 0;
                        if (count > 1) {
                            badge.textContent = count - 1;
                        } else {
                            badge.textContent = '';
                            badge.style.display = 'none';
                        }
                    }
                });
            });
        });
    });

    let announcementsShown = 3;
    function showMoreAnnouncements() {
        const items = document.querySelectorAll('.notif-announcement');
        for (let i = announcementsShown; i < announcementsShown + 3 && i < items.length; i++) {
            items[i].style.display = '';
        }
        announcementsShown += 3;
        if (announcementsShown >= items.length) {
            document.getElementById('view-more-announcements-container').style.display = 'none';
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        const viewMoreBtn = document.getElementById('view-more-announcements');
        if (viewMoreBtn) {
            viewMoreBtn.addEventListener('click', showMoreAnnouncements);
        }
    });

    // Birthdays "View More"
    document.addEventListener('DOMContentLoaded', function () {
        let shown = 3;
        const allItems = document.querySelectorAll('.birthday-item');
        const viewMoreBtn = document.getElementById('view-more-birthdays');
        if (viewMoreBtn) {
            viewMoreBtn.addEventListener('click', function () {
                let nextShown = shown + 3;
                for (let i = shown; i < nextShown && i < allItems.length; i++) {
                    allItems[i].style.display = '';
                }
                shown = nextShown;
                if (shown >= allItems.length) {
                    viewMoreBtn.style.display = 'none';
                }
            });
        }
    });
    let currentQuoteId = null;
    fetch('/projectasset/pages/admin/api/qoute_of_the_day.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('quote-text').textContent = data.quote;
                document.getElementById('quote-author').textContent = '— ' + data.author;
                
                // Set background image for the entire quote card if available
                if (data.image) {
                    // Add a custom style to override the card background
                    const existingStyle = document.getElementById('dynamic-quote-bg');
                    if (existingStyle) existingStyle.remove();
                    
                    const style = document.createElement('style');
                    style.id = 'dynamic-quote-bg';
                    style.textContent = `
                        .quote-card {
                            background-image: url('/projectasset/uploads/quote-bg/${encodeURIComponent(data.image)}') !important;
                            background-size: cover !important;
                            background-position: center !important;
                            background-repeat: no-repeat !important;
                        }
                    `;
                    document.head.appendChild(style);
                }
                
                // Set modal fields for editing
                document.getElementById('quoteInput').value = data.quote;
                document.getElementById('authorInput').value = data.author;
                document.getElementById('quoteIdInput').value = data.id || '';
                // Show current image in modal
                const currentImgDiv = document.getElementById('currentQuoteImage');
                if (data.image) {
                    currentImgDiv.innerHTML = `<img src="/projectasset/uploads/quote-bg/${encodeURIComponent(data.image)}" alt="Current Quote Image" style="max-width:120px;max-height:80px;border-radius:6px;">`;
                } else {
                    currentImgDiv.innerHTML = '';
                }
            } else {
                document.getElementById('quote-text').textContent = 'No quote available.';
                document.getElementById('quote-author').textContent = '';
            }
        });

    document.getElementById('editQuoteForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        if (!formData.get('id')) formData.append('action', 'add');
        fetch('/projectasset/pages/admin/process/process_update_quote.php', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(resp => {
                if (resp.status === 'success') {
                    var modal = bootstrap.Modal.getInstance(document.getElementById('editQuoteModal'));
                    modal.hide();
                    showToast(resp.message || "Quote saved successfully!");
                    // Reload quote and background image
                    fetch('/projectasset/pages/admin/api/qoute_of_the_day.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                document.getElementById('quote-text').textContent = data.quote;
                                document.getElementById('quote-author').textContent = '— ' + data.author;
                                
                                if (data.bg || data.image) {
                                    // Support both keys for compatibility
                                    const img = data.bg || data.image;
                                    
                                    // Update the background for the new card design
                                    const existingStyle = document.getElementById('dynamic-quote-bg');
                                    if (existingStyle) existingStyle.remove();
                                    
                                    const style = document.createElement('style');
                                    style.id = 'dynamic-quote-bg';
                                    style.textContent = `
                                        .quote-card {
                                            background-image: url('/projectasset/uploads/quote-bg/${encodeURIComponent(img)}') !important;
                                            background-size: cover !important;
                                            background-position: center !important;
                                            background-repeat: no-repeat !important;
                                        }
                                    `;
                                    document.head.appendChild(style);
                                    
                                    const currentImgDiv = document.getElementById('currentQuoteImage');
                                    currentImgDiv.innerHTML = `<img src="/projectasset/uploads/quote-bg/${encodeURIComponent(img)}" alt="Current Quote Image" style="max-width:120px;max-height:80px;border-radius:6px;">`;
                                } else {
                                    // Remove any custom background if no image
                                    const existingStyle = document.getElementById('dynamic-quote-bg');
                                    if (existingStyle) existingStyle.remove();
                                    document.getElementById('currentQuoteImage').innerHTML = '';
                                }
                            }
                        });
                } else {
                    showToast(resp.message || "Failed to save quote.", "error");
                }
            })
            .catch(() => showToast("Error updating quote.", "error"));
    });




    function escapeHTML(str) {
        return String(str).replace(/[&<>"'`=\/]/g, function (s) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
                '`': '&#96;',
                '=': '&#61;',
                '/': '&#47;'
            })[s];
        });
    }

    fetch('/projectasset/pages/admin/api/session_info.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Set profile image in navbar and dropdown
                const imgSrc = data.admin.profile_photo ?
                    `/projectasset/uploads/profile_photos/${data.admin.profile_photo}` :
                    '/projectasset/media/assetlogo-removebg-preview.png';
                document.getElementById('header-profile-img').src = imgSrc;
                document.getElementById('dropdown-profile-img').src = imgSrc;
                document.getElementById('dropdown-profile-name').textContent = data.admin.name;
                document.getElementById('dropdown-profile-email').textContent = data.admin.email;
            }
        });
</script>

<style>
    .navbar-well {
        background: #fff;
        border-radius: 1.25rem;
        box-shadow: 0 4px 24px rgba(20, 20, 20, 0.08);
        padding: 1.5rem 2rem;
        margin-bottom: 1.2rem;
    }

    .coming-soon-notif img {
        max-width: 110px;
        display: block;
        margin: 0 auto 8px;
    }

    .coming-soon-notif .fw-bold {
        font-size: 0.95rem;
        color: #888 !important;
    }

    .announcement-read {
        background: #fff !important;
    }

    /* NEW SIDE-BY-SIDE HEADER LAYOUT */
    .header-layout-container {
        max-width: 100%;
        margin: 0 auto;
    }

    .header-flex-wrapper {
        display: flex;
        gap: 2rem;
        align-items: stretch;
        min-height: 120px;
    }

    .quote-section {
        flex: 0 0 400px;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .quote-section:hover {
        transform: translateY(-1px);
    }

    .header-nav-section {
        flex: 1;
        display: flex;
        align-items: flex-start;
        min-height: 120px;
    }

    .header-nav-section .navbar {
        width: 100%;
        min-height: auto;
    }

    .quote-card {
        background: linear-gradient(135deg, #4a148c 0%, #7b1fa2 25%, #ff6b35 50%, #ff8a50 75%, #4a148c 100%);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        overflow: hidden;
        border: none;
        transition: all 0.3s ease;
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
        padding: 2rem;
    }

    .quote-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at center, rgba(255, 107, 53, 0.3) 0%, rgba(74, 20, 140, 0.1) 70%);
        z-index: 1;
    }

    .quote-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.15);
        z-index: 1;
    }

    .quote-card:hover {
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
    }

    .quote-card-header {
        background: transparent;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        z-index: 2;
        margin-bottom: 1rem;
    }

    .quote-card-header > * {
        position: relative;
        z-index: 3;
    }

    .quote-icon {
        display: none;
    }

    .quote-title {
        display: none;
    }



    .quote-content {
        padding: 0;
        text-align: center;
        position: relative;
        z-index: 2;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .quote-text {
        font-size: 1.4rem;
        font-style: italic;
        line-height: 1.4;
        color: rgba(255, 255, 255, 0.95);
        margin: 0 0 1rem 0;
        font-weight: 600;
        position: relative;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8), 0 0 8px rgba(0, 0, 0, 0.5);
        background: rgba(0, 0, 0, 0.3);
        padding: 1rem;
        border-radius: 8px;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }

    .quote-text::before {
        content: '"';
        font-size: 4rem;
        color: rgba(255, 255, 255, 0.6);
        position: absolute;
        left: -2rem;
        top: -1rem;
        font-family: Georgia, serif;
        font-weight: 300;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
    }

    .quote-text::after {
        content: '"';
        font-size: 4rem;
        color: rgba(255, 255, 255, 0.6);
        position: absolute;
        right: -2rem;
        bottom: -1rem;
        font-family: Georgia, serif;
        font-weight: 300;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
    }

    .quote-author {
        color: rgba(255, 255, 255, 0.95);
        font-size: 1rem;
        font-weight: 600;
        font-style: normal;
        display: block;
        margin-top: 1rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8), 0 0 6px rgba(0, 0, 0, 0.4);
        background: rgba(0, 0, 0, 0.4);
        padding: 0.5rem 1rem;
        border-radius: 6px;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: inline-block;
    }

    /* THEME SUPPORT FOR SIDE-BY-SIDE HEADER LAYOUT */

    /* Dark Theme */
    body.dark-theme .quote-card::before {
        background: rgba(13, 17, 23, 0.85);
    }

    body.dark-theme .quote-text {
        color: var(--light-color);
    }

    body.dark-theme .quote-author {
        color: #b0b3b8;
    }

    body.dark-theme .quote-card-header {
        background: linear-gradient(135deg, rgba(26, 118, 191, 0.9) 0%, rgba(33, 40, 48, 0.9) 100%);
    }



    /* Green Theme */
    body.green-theme .quote-card::before {
        background: rgba(230, 249, 237, 0.3);
    }

    body.green-theme .quote-card-header {
        background: linear-gradient(135deg, rgba(122, 195, 84, 0.4) 0%, rgba(78, 148, 79, 0.4) 100%);
    }

    body.green-theme .quote-text {
        background: rgba(0, 0, 0, 0.4);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 8px rgba(0, 0, 0, 0.6);
    }

    body.green-theme .quote-text::before,
    body.green-theme .quote-text::after {
        color: #7ac354;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9);
    }

    body.green-theme .quote-author {
        background: rgba(0, 0, 0, 0.5);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 6px rgba(0, 0, 0, 0.5);
    }

    /* Blue Theme */
    body.blue-theme .quote-card::before {
        background: rgba(234, 243, 251, 0.3);
    }

    body.blue-theme .quote-card-header {
        background: linear-gradient(135deg, rgba(26, 118, 191, 0.4) 0%, rgba(79, 195, 247, 0.4) 100%);
    }

    body.blue-theme .quote-text {
        background: rgba(0, 0, 0, 0.4);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 8px rgba(0, 0, 0, 0.6);
    }

    body.blue-theme .quote-text::before,
    body.blue-theme .quote-text::after {
        color: #1a76bf;
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9);
    }

    body.blue-theme .quote-author {
        background: rgba(0, 0, 0, 0.5);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 6px rgba(0, 0, 0, 0.5);
    }

    /* Light Theme */
    body.light-theme .quote-card::before {
        background: rgba(255, 255, 255, 0.3);
    }

    body.light-theme .quote-card-header {
        background: linear-gradient(135deg, rgba(26, 118, 191, 0.4) 0%, rgba(255, 107, 53, 0.4) 100%);
    }

    body.light-theme .quote-text {
        background: rgba(0, 0, 0, 0.4);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 8px rgba(0, 0, 0, 0.6);
    }

    body.light-theme .quote-text::before,
    body.light-theme .quote-text::after {
        color: rgba(255, 255, 255, 0.6);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9);
    }

    body.light-theme .quote-author {
        background: rgba(0, 0, 0, 0.5);
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.9), 0 0 6px rgba(0, 0, 0, 0.5);
    }



    .dropdown-menu::before,
    .dropdown-menu::after {
        display: none !important;
    }

    .dropdown-menu {
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    }

    .dropdown-item i {
        width: 20px;
        text-align: center;
    }

    .icon-btn {
        transition: background 0.2s;
    }

    .icon-btn:hover {
        background: #ff8800 !important;
        text-decoration: none;
    }

    .gap-2>*+* {
        margin-left: 0.5rem !important;
    }

    .dropdown-menu .fw-bold {
        font-weight: 600 !important;
    }

    .dropdown-menu .text-muted {
        color: #6c757d !important;
    }

    .dropdown-menu .dropdown-item.text-danger {
        color: #dc3545 !important;
    }

    .dropdown-menu .dropdown-item.text-danger:hover {
        background: #ffeaea !important;
        color: #b52a37 !important;
    }

    #profileDropdown img,
    #dropdown-profile-img {
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #e5e5e5;
        background: #e5e5e5;
    }

    .profile-img-status-wrapper {
        width: 100%;
        height: 100%;
        position: relative;
        display: flex;
    }

    .profile-status-indicator {
        position: absolute;
        overflow: visible;
        bottom: -2px;
        right: -1px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 2px solid #e5e5e5;
        background: #bbb;
        z-index: 2;
        box-shadow: 0 0 0 2px #fff;
    }

    .profile-status-indicator.online {
        background: var(--success-color);
    }

    .profile-status-indicator.offline {
        background: var(--danger-color);
    }
    
    /* Fix sidebar overlay and text visibility */
    .company-banner {
        position: relative;
    }
    
    .company-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(30,40,50,0.05);
        z-index: 1;
    }
    
    .company-banner * {
        position: relative;
        z-index: 2;
    }
    
    /* Ensure sidebar text follows Soft UI Dashboard theme */
    .sidenav .nav-link,
    .navbar-vertical .navbar-nav .nav-link {
        color: rgba(24, 24, 27, 0.5) !important;
        font-weight: 500 !important;
        transition: all 0.2s ease-in-out;
    }
    
    .sidenav .nav-link:hover,
    .navbar-vertical .navbar-nav .nav-link:hover {
        color: rgba(24, 24, 27, 0.8) !important;
    }
    
    .sidenav .nav-link.active,
    .navbar-vertical .navbar-nav .nav-link.active {
        color: #27272a !important;
        background-color: #fff !important;
        font-weight: 600 !important;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1) !important;
        border-radius: 0.75rem !important;
    }
    
    /* Fix company banner text */
    .company-banner .text-white,
    .company-banner .text-light {
        color: #ffffff !important;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8) !important;
        font-weight: 600 !important;
    }
    
    /* Ensure sidebar headings follow theme */
    .sidenav h6,
    .navbar-vertical h6 {
        color: rgba(24, 24, 27, 0.7) !important;
        font-weight: 600 !important;
    }
    
    /* Fix sidebar navigation text */
    .sidenav .nav-link-text,
    .navbar-vertical .nav-link-text {
        color: inherit !important;
    }


</style>