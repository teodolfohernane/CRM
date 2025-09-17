<?php
if (!function_exists('e')) {
    function e($string)
    {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}
$today = date('Y-m-d');
$birthdays_stmt = $conn->prepare("
    SELECT b.id, b.greeting, b.image AS birthday_image, b.scheduled_at, u.name AS user_name
    FROM birthdays b
    LEFT JOIN tbluser u ON b.user_id = u.id
    WHERE b.scheduled_at >= ?
    ORDER BY b.scheduled_at ASC
");
$birthdays_stmt->execute([$today]);
$notif_birthdays = $birthdays_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl mt-3" id="navbarBlur"
    navbar-scroll="true">

    <div class="container-fluid py-1 px-3">
        <!-- Sidebar Toggler for Mobile (always visible) -->
        <button class="btn d-lg-none me-2" type="button" data-bs-toggle="collapse"
            data-bs-target="#sidenav-collapse-main" aria-controls="sidenav-collapse-main" aria-expanded="false"
            aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <nav aria-label="breadcrumb" class="flex-grow-1 w-100">
            <div class="quote-header-bg mb-3" id="quote-header-bg" style="position:relative; cursor:pointer;"
                data-bs-toggle="modal" data-bs-target="#editQuoteModal">
                <!-- Edit icon in top right -->
                <span class="edit-quote-icon"
                    style="position:absolute;top:14px;right:18px;z-index:2;color:#fff;opacity:0.7;font-size:1.3rem;">
                    <i class="fas fa-edit"></i>
                </span>
                <div class="quote-header-glass">
                    <h6 class="font-weight-bolder mb-0 text-white">"Quote of The Day"</h6>
                    <div id="quote-of-the-day" class="quote-of-the-day mt-2"
                        style="font-size:1.1rem;font-style:italic;max-width:600px;position:relative;">
                        <span id="quote-text" class="text-white">Loading...</span>
                        <br>
                        <span id="quote-author" class="text-white" style="font-size:0.95rem;font-weight:500;"></span>
                    </div>
                </div>
            </div>
        </nav>


        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4 justify-content-end" id="navbar">
            <ul class="navbar-nav align-items-center ms-3">
                <!-- Announcements Dropdown -->
                <li class="nav-item dropdown d-flex align-items-center gap-2 me-3">
                    <a href="#"
                        class="icon-btn position-relative rounded-circle d-flex align-items-center justify-content-center"
                        id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width:40px;height:40px;background:#222;">
                        <i class="fas fa-bell text-white"></i>
                        <span
                            class="badge position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary"
                            style="font-size:0.75rem;" id="notif-count"></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="notifDropdown"
                        style="min-width:340px;max-width:370px;">
                        <!-- Announcements Section -->
                        <li class="px-2 pb-2">
                            <div class="fw-bold text-primary mb-2" style="font-size:1.05rem;">
                                <i class="fa fa-bullhorn me-1"></i> Announcements
                            </div>
                            <div id="notif-list" class="list-unstyled mb-0"></div>
                            <div class="text-center mt-2" id="view-more-announcements-container" style="display:none;">
                                <button type="button" class="btn btn-link btn-sm fw-bold" id="view-more-announcements"
                                    style="color:#0d6efd;">
                                    View More
                                </button>
                            </div>
                        </li>

                        <!-- Birthdays Section -->
                        <?php if (!empty($notif_birthdays)): ?>
                            <li class="px-2 pt-2 pb-1" id="birthdays-dropdown-list">
                                <div class="fw-bold text-success mb-2" style="font-size:1.05rem;">
                                    <i class="fa fa-birthday-cake me-1"></i> Today's Birthdays
                                </div>
                                <?php foreach ($notif_birthdays as $i => $bday): ?>
                                    <div class="dropdown-item d-flex align-items-center py-2 birthday-item"
                                        style="background:#f8fff4;border-radius:8px;margin-bottom:4px;<?= $i >= 3 ? 'display:none;' : '' ?>">
                                        <img src="<?= !empty($bday['birthday_image']) ? '../../uploads/birthdays/' . e($bday['birthday_image']) : '../../media/asset-corp.png'; ?>"
                                            alt="<?= e($bday['user_name']) ?>"
                                            style="width:38px;height:38px;object-fit:cover;border-radius:8px;margin-right:10px;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.07);background:#fff;">
                                        <div style="min-width:0;">
                                            <div class="fw-bold text-success"><?= e($bday['user_name']) ?></div>
                                            <div class="small text-muted"
                                                style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                <?= e($bday['greeting']) ?>
                                            </div>
                                            <div class="text-xs text-secondary">
                                                <?= date('M d', strtotime($bday['scheduled_at'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($notif_birthdays) > 3): ?>
                                    <div class="text-center mt-2">
                                        <button type="button" class="btn btn-link btn-sm fw-bold" id="view-more-birthdays"
                                            style="color:#198754;">
                                            View More
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endif; ?>

                        <!-- Coming Soon Section -->
                        <li class="text-center py-3">
                            <img src="../media/asset-construction.png" alt="Coming Soon"
                                style="max-width:110px;display:block;margin:0 auto 8px;">
                            <div class="fw-bold text-muted" style="font-size:0.95rem;">Other notification
                                types<br>coming soon</div>
                        </li>
                        <li>
                            <a href="../admin/all_announcements.php"
                                class="dropdown-item text-center text-primary fw-bold py-2">
                                Show all announcements
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item dropdown d-flex align-items-center gap-2 me-3">
                    <a href="#"
                        class="icon-btn position-relative rounded-circle d-flex align-items-center justify-content-center"
                        id="msgDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width:40px;height:40px;background:#222;">
                        <i class="fas fa-comment text-white"></i>
                        <!-- No badge for messages -->
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="msgDropdown"
                        style="min-width:340px;max-width:370px;">
                        <li class="px-2 pb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Messages</span>
                                <a href="#" class="btn btn-link btn-sm p-0 disabled" tabindex="-1"
                                    aria-disabled="true">View all</a>
                            </div>
                        </li>
                        <li class="text-center py-3">
                            <img src="../media/asset-construction.png" alt="Coming Soon"
                                style="max-width:110px;display:block;margin:0 auto 8px;">
                            <div class="fw-bold text-muted" style="font-size:0.95rem;">Messages
                                notification<br>coming
                                soon</div>
                        </li>
                        <li>
                            <a href="#" class="dropdown-item text-center text-primary fw-bold py-2 disabled"
                                tabindex="-1" aria-disabled="true">
                                Show all messages
                            </a>
                        </li>
                    </ul>
                </li>
                <!-- Settings Dropdown -->
                <li class="nav-item dropdown d-flex align-items-center">
                    <a href="#" class="icon-btn rounded-circle d-flex align-items-center justify-content-center p-0"
                        id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width:40px;height:40px;overflow:hidden;background:#e5e5e5;">
                        <div class="profile-img-status-wrapper position-absolute" style="width:100%;height:100%;">
                            <img id="header-profile-img" src="../../media/assetlogo-removebg-preview.png" alt="Profile"
                                style="width:100%;height:100%;object-fit:cover;">
                            <span class="profile-status-indicator online"></span>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="profileDropdown"
                        style="min-width: 220px;">
                        <li class="px-2 pb-2">
                            <div class="d-flex align-items-center">
                                <img id="dropdown-profile-img" src="../../media/assetlogo-removebg-preview.png"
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
                                href="../admin/system_settings.view.php">
                                <i class="fa fa-tools me-2"></i> Settings
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item border-radius-md d-flex align-items-center text-danger fw-bold"
                                href="../../logout.php">
                                <i class="fa fa-sign-out-alt me-2"></i> Sign out
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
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
    fetch('../admin/api/qoute_of_the_day.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('quote-text').textContent = '"' + data.quote + '"';
                document.getElementById('quote-author').textContent = '- ' + data.author;
                // Set background image if available
                const bgDiv = document.getElementById('quote-header-bg');
                if (data.image) {
                    bgDiv.style.backgroundImage = `url('../../uploads/quote-bg/${encodeURIComponent(data.image)}')`;
                } else {
                    bgDiv.style.backgroundImage = "url('../../media/asset-cover.png')";
                }
                // Set modal fields for editing
                document.getElementById('quoteInput').value = data.quote;
                document.getElementById('authorInput').value = data.author;
                document.getElementById('quoteIdInput').value = data.id || '';
                // Show current image in modal
                const currentImgDiv = document.getElementById('currentQuoteImage');
                if (data.image) {
                    currentImgDiv.innerHTML = `<img src="../../uploads/quote-bg/${encodeURIComponent(data.image)}" alt="Current Quote Image" style="max-width:120px;max-height:80px;border-radius:6px;">`;
                } else {
                    currentImgDiv.innerHTML = '';
                }
            } else {
                document.getElementById('quote-text').textContent = 'No quote available.';
                document.getElementById('quote-author').textContent = '';
                document.getElementById('quote-header-bg').style.backgroundImage = "url('../media/asset-cover.png')";
            }
        });

    document.getElementById('editQuoteForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        if (!formData.get('id')) formData.append('action', 'add');
        fetch('../admin/process/process_update_quote.php', {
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
                    fetch('../admin/api/qoute_of_the_day.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                document.getElementById('quote-text').textContent = '"' + data.quote + '"';
                                document.getElementById('quote-author').textContent = '- ' + data.author;
                                const bgDiv = document.getElementById('quote-header-bg');
                                if (data.bg || data.image) {
                                    // Support both keys for compatibility
                                    const img = data.bg || data.image;
                                    bgDiv.style.backgroundImage = `url('../../uploads/quote-bg/${encodeURIComponent(img)}')`;
                                    const currentImgDiv = document.getElementById('currentQuoteImage');
                                    currentImgDiv.innerHTML = `<img src="../../uploads/quote-bg/${encodeURIComponent(img)}" alt="Current Quote Image" style="max-width:120px;max-height:80px;border-radius:6px;">`;
                                } else {
                                    bgDiv.style.backgroundImage = "url('../../media/asset-cover.png')";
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

    fetch('../admin/api/announcements_latest.php')
        .then(res => res.json())
        .then(data => {
            const notifList = document.getElementById('notif-list');
            const notifCount = document.getElementById('notif-count');
            const notifHeader = document.getElementById('notif-header');
            notifList.innerHTML = '';
            let unreadCount = 0;
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(a => {
                    let title = escapeHTML(a.title);
                    let details = escapeHTML(a.details);
                    if (title.length > 30) title = title.substring(0, 30) + '...';
                    if (details.length > 60) details = details.substring(0, 60) + '...';
                    let bg = a.is_active == 1 ? '#f3f4f6' : '#fff';
                    if (a.is_active == 1) unreadCount++;
                    notifList.innerHTML += `
<a href="../admin/announcement_view.php?id=${a.id}" class="dropdown-item px-2 py-2 notif-announcement${a.is_active == 0 ? ' announcement-read' : ''}" data-id="${a.id}" style="background:${bg}; text-decoration:none;">
    <div class="d-flex align-items-start">
      <img src="${a.image ? '../../uploads/announcements/' + encodeURIComponent(a.image) : '../../media/asset-corp.png'}" alt="img" style="width:32px;height:32px;object-fit:cover;border-radius:6px;margin-right:10px;">
        <div>
            <div class="fw-bold">${title}</div>
            <div class="small text-muted" style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${details}</div>
            <div class="text-xs text-secondary" style="display:flex;flex-direction:column;gap:0;">
                <span><span class="fw-bold">${escapeHTML(a.author || 'Unknown')}</span></span>
                <span>${escapeHTML(a.created_at)}</span>
            </div>
        </div>
    </div>
</a>`;
                });
                notifCount.textContent = unreadCount;
                notifCount.style.display = unreadCount > 0 ? '' : 'none';
                notifHeader.textContent = unreadCount > 0 ? `You have ${unreadCount} new announcements` : 'No new announcements';
            } else {
                notifCount.textContent = '';
                notifCount.style.display = 'none';
                notifHeader.textContent = 'No new announcements';
                notifList.innerHTML = `<div class="dropdown-item text-center text-muted py-3">No new announcements</div>`;
            }
        })
        .catch(() => {
            document.getElementById('notif-count').textContent = '';
            document.getElementById('notif-count').style.display = 'none';
            document.getElementById('notif-header').textContent = 'No new announcements';
            document.getElementById('notif-list').innerHTML = `<div class="dropdown-item text-center text-muted py-3">No new announcements</div>`;
        });

    document.getElementById('notif-list').addEventListener('click', function (e) {
        const item = e.target.closest('.notif-announcement');
        if (!item || item.classList.contains('announcement-read')) return;
        const announcementId = item.getAttribute('data-id');
        item.style.transition = "background 0.3s";
        item.style.background = '#fff';
        item.classList.add('announcement-read');

        fetch('../admin/api/announcement_mark.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: announcementId
            })
        })
            .then(res => res.json())
            .then(resp => {
                if (resp.status === 'success') {
                    // Update count
                    const unread = document.querySelectorAll('.notif-announcement:not(.announcement-read)');
                    const notifCount = document.getElementById('notif-count');
                    if (unread.length === 0) {
                        notifCount.textContent = '';
                        notifCount.style.display = 'none';
                        document.getElementById('notif-header').textContent = 'No new announcements';
                    } else {
                        notifCount.textContent = unread.length;
                        document.getElementById('notif-header').textContent = `You have ${unread.length} new announcements`;
                    }
                }
            });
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

    fetch('../admin/api/session_info.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Set profile image in navbar and dropdown
                const imgSrc = data.admin.profile_photo ?
                    `../../uploads/profile_photos/${data.admin.profile_photo}` :
                    '../../media/assetlogo-removebg-preview.png';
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

    .quote-header-bg {
        border-radius: 1rem;
        min-height: 150px;
        width: 700px;
        position: relative;
        overflow: hidden;
        background: url('../media/asset-cover.png') center center/cover no-repeat;
        object-fit: contain;
        transition: background-image 0.3s;
    }

    .edit-quote-icon {
        transition: opacity 0.2s;
        cursor: pointer;
    }

    .quote-header-bg:hover .edit-quote-icon {
        opacity: 1;
    }

    .quote-header-glass {
        position: absolute;
        inset: 0;
        background: rgba(20, 20, 20, 0.45);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        border-radius: 1rem;
        border: 1px solid rgba(0, 0, 0, 0.08);
        padding: 1.5rem 2rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        height: 100%;
        width: 100%;
    }

    body.dark-theme .quote-header-glass {
        background: rgba(20, 20, 20, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    body.green-theme .quote-header-glass {
        background: #7ac354;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    body.blue-theme .quote-header-glass {
        background: #1a76bf;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }



    .quote-header-glass h6,
    .quote-header-glass .text-white {
        color: #fff !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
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

    @media (max-width: 575.98px) {
        #navbar .navbar-nav {
            flex-direction: row !important;
            justify-content: flex-end !important;
            align-items: center !important;
            gap: 0.5rem;
            margin-left: 0 !important;
        }

        #navbar .nav-item {
            margin-right: 0 !important;
            margin-left: 0 !important;
        }

        #navbar .icon-btn,
        #navbar .icon-btn.rounded-circle {
            width: 32px !important;
            height: 32px !important;
            min-width: 32px !important;
            min-height: 32px !important;
            font-size: 1.1rem !important;
            padding: 0 !important;
        }

        #navbar .profile-img-status-wrapper {
            width: 32px !important;
            height: 32px !important;
            min-width: 32px !important;
            min-height: 32px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        #header-profile-img,
        #dropdown-profile-img,
        #navbar .dropdown-menu img {
            width: 32px !important;
            height: 32px !important;
            min-width: 32px !important;
            min-height: 32px !important;
            object-fit: cover !important;
            border-radius: 50% !important;
            margin-right: 8px !important;
        }

        #navbar .dropdown-menu {
            min-width: 85vw !important;
            max-width: 95vw !important;
            left: auto !important;
            right: 0 !important;
            font-size: 0.93rem !important;
            padding: 0.5rem 0.3rem !important;
            box-sizing: border-box !important;
        }

        #navbar .dropdown-menu .px-2 {
            padding-left: 0.3rem !important;
            padding-right: 0.3rem !important;
        }

        #navbar .dropdown-menu .fw-bold,
        #navbar .dropdown-menu .text-muted {
            font-size: 0.93rem !important;
            word-break: break-all;
        }

        #navbar .dropdown-menu .dropdown-item {
            font-size: 0.93rem !important;
            padding: 0.5rem 0.7rem !important;
        }

        #navbar .dropdown-menu .dropdown-item i {
            font-size: 0.95rem !important;
            margin-right: 0.5rem !important;
        }

        #navbar .dropdown-menu .dropdown-divider {
            margin: 0.15rem 0 !important;
        }

        #navbar .dropdown-menu .d-flex.align-items-center {
            flex-direction: row !important;
            align-items: center !important;
        }

        #dropdown-profile-name,
        #dropdown-profile-email {
            font-size: 0.91rem !important;
            word-break: break-all;
            max-width: 120px;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    }
</style>