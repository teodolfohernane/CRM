<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl mt-3" id="navbarBlur"
    navbar-scroll="true">
    <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb" class="flex-grow-1">
            <div class="quote-header-bg mb-3" id="quote-header-bg" style="position:relative;">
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
                        <li class="px-2 pb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold" id="notif-header">You have 0 new announcements</span>
                                <a href="../pages/announcement.php" class="btn btn-link btn-sm p-0">View all</a>
                            </div>
                        </li>
                        <li id="notif-list-container">
                            <div id="notif-list" class="list-unstyled mb-0"></div>
                        </li>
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
                            <div class="fw-bold text-muted" style="font-size:0.95rem;">Messages notification<br>coming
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
                    <a href="#" class="icon-btn rounded-circle d-flex align-items-center justify-content-center"
                        id="settingsDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width:40px;height:40px;background:#222;">
                        <i class="fas fa-cog text-white"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end px-2 py-3 mt-2" aria-labelledby="settingsDropdown"
                        style="min-width: 220px;">
                        <li>
                            <a class="dropdown-item border-radius-md d-flex align-items-center"
                                href="../admin/account_settings.view.php">
                                <i class="fa fa-cog me-2"></i> Account Settings
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item border-radius-md d-flex align-items-center"
                                href="../admin/system_settings.view.php">
                                <i class="fa fa-tools me-2"></i> System Settings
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

<script>
    fetch('../admin/api/qoute_of_the_day.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('quote-text').textContent = '"' + data.quote + '"';
                document.getElementById('quote-author').textContent = '- ' + data.author;

                // Set background image and style if available
                const bgDiv = document.getElementById('quote-header-bg');
                if (data.bg && data.bg !== '') {
                    bgDiv.style.background = "none";
                    bgDiv.style.backgroundImage = "url('" + data.bg.replace(/'/g, "\\'") + "')";
                    bgDiv.style.backgroundSize = "contain";
                    bgDiv.style.backgroundRepeat = "no-repeat";
                    bgDiv.style.backgroundPosition = "center";
                    bgDiv.style.opacity = "1";
                } else {
                    bgDiv.style.background = "url('../../media/asset-cover.png') center center/cover no-repeat";
                }
            } else {
                document.getElementById('quote-text').textContent = 'No quote available.';
                document.getElementById('quote-author').textContent = '';
            }
        })
        .catch(() => {
            document.getElementById('quote-text').textContent = 'Error loading quote.';
            document.getElementById('quote-author').textContent = '';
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

    // Helper for escaping HTML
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
</script>

<style>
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
        min-height: 120px;
        position: relative;
        overflow: hidden;
        margin-bottom: 1.2rem;
        box-shadow: 0 4px 24px rgba(20, 20, 20, 0.08);
        background: url('../media/asset-cover.png') center center/cover no-repeat;
        transition: background-image 0.3s;
    }

    .quote-header-glass {
        position: absolute;
        inset: 0;
        background: rgba(20, 20, 20, 0.45);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
        border-radius: 1rem;
        padding: 1.5rem 2rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        height: 100%;
        width: 100%;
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
</style>