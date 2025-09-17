<!-- Fonts and icons -->
<link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
<link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
<!-- Nucleo Icons -->
<link href="/projectasset/assets/css/nucleo-icons.css" rel="stylesheet" />
<link href="/projectasset/assets/css/nucleo-svg.css" rel="stylesheet" />
<!-- Font Awesome Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
<!-- CSS Files -->
<link id="pagestyle" href="/projectasset/assets/css/soft-ui-dashboard.css?v=2.1.0" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="/projectasset/assets/js/core/popper.min.js"></script>
<script src="/projectasset/assets/js/core/popper.min.js"></script>
<script src="/projectasset/assets/js/core/bootstrap.min.js"></script>
<script src="/projectasset/assets/js/plugins/perfect-scrollbar.min.js"></script>
<script src="/projectasset/assets/js/plugins/smooth-scrollbar.min.js"></script>
<script src="/projectasset/assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script type="module">
    import emojiPickerElement from 'https://cdn.jsdelivr.net/npm/emoji-picker-element@1.26.3/+esm'
</script>
<script src="https://cdn.jsdelivr.net/npm/fuse.js@7.0.0"></script>

<style>
    body,
    body .card,
    body .navbar,
    body .modal-content,
    body .sidenav,
    body .main-content {
        transition: background 0.4s, color 0.4s, border-color 0.4s;
    }

    :root {
        --primary-color: #1a76bf;
        --secondary-color: #212830;
        --success-color: #7ac354;
        --warning-color: #f97316;
        --danger-color: #ef4444;
        --info-color: #3b82f6;
        --light-bg: #f6f8fa;
        --light-color: #FFFFFFFF;
        --semi-light: rgba(255, 255, 255, 0.18);
        --dark-bg: #010409;
        --dark-color: #0d1117;
        --badge-primary-bg: #2563eb;
        --badge-secondary-bg: #64748b;
        --badge-success-bg: #10b981;
        --badge-warning-bg: #f59e0b;
        --badge-danger-bg: #ef4444;
        --badge-info-bg: #3b82f6;
        --badge-light-bg: #f1f5f9;
        --badge-dark-bg: #1e293b;
        --badge-primary-text: #fff;
        --badge-secondary-text: #fff;
        --badge-success-text: #fff;
        --badge-warning-text: #fff;
        --badge-danger-text: #fff;
        --badge-info-text: #fff;
        --badge-light-text: #222;
        --badge-dark-text: #fff;
        --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --card-shadow-hover: 0 8px 25px -8px rgba(0, 0, 0, 0.3);
        --profile-border-color: #1a76bf;
    }

    .module-permissions {
        background: #f6f6f6;
        color: #222;
        border-radius: 6px;
        padding: 0.75em 1em 0.75em 1.5em;
        margin-bottom: 0.5em;
        margin-top: 0.25em;
    }

    .module-permissions .form-check-label {
        color: #222 !important;
    }

    /* Dark Theme */
    body.dark-theme .module-permissions {
        background: #23272b !important;
        color: #f1f1f1 !important;
    }

    body.dark-theme .module-permissions .form-check-label {
        color: #f1f1f1 !important;
    }

    /* Green Theme */
    body.green-theme .module-permissions {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .module-permissions .form-check-label {
        color: #1a3d1a !important;
    }

    /* Blue Theme */
    body.blue-theme .module-permissions {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .module-permissions .form-check-label {
        color: #15395b !important;
    }

    body.dark-theme .theme-sidebar,
    body.dark-theme .theme-sidebar .list-group-item {
        background: #23272b !important;
        border-color: 2px var(--light-color) !important;
        color: #f1f1f1 !important;
    }

    body.green-theme .theme-sidebar,
    body.green-theme .theme-sidebar .list-group-item {
        background: #e6f9ed !important;
        border-color: 2px #b6e7c9 !important;
        color: #1a3d1a !important;
    }

    body.blue-theme .theme-sidebar,
    body.blue-theme .theme-sidebar .list-group-item {
        background: #eaf3fb !important;
        border-color: 2px #b6d8f7 !important;
        color: #15395b !important;
    }

    body.light-theme .theme-sidebar,
    body.light-theme .theme-sidebar .list-group-item {
        background: #fff !important;
        border-color: 2px #e0e7ef !important;
        color: #222 !important;
    }

    .chat-bubble {
        word-break: break-word;
        overflow-wrap: anywhere;
        white-space: pre-line;
        transition: background 0.3s, color 0.3s;
    }

    /* Chat Bubble Colors */
    body.light-theme .chat-bubble.bg-primary {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.light-theme .chat-bubble.bg-white {
        background: #fff !important;
        color: #222 !important;
    }

    body.dark-theme .chat-bubble.bg-primary {
        background: var(--secondary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .chat-bubble.bg-white {
        background: #23272b !important;
        color: #f1f1f1 !important;
    }

    body.green-theme .chat-bubble.bg-primary {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .chat-bubble.bg-white {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.blue-theme .chat-bubble.bg-primary {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .chat-bubble.bg-white {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    /* Chat Area Background */
    body.dark-theme #chatMessages,
    body.dark-theme .tab-content,
    body.dark-theme .modal-content {
        background: #181c23 !important;
        color: #f1f1f1 !important;
    }

    body.green-theme #chatMessages,
    body.green-theme .tab-content,
    body.green-theme .modal-content {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.blue-theme #chatMessages,
    body.blue-theme .tab-content,
    body.blue-theme .modal-content {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.light-theme #chatMessages,
    body.light-theme .tab-content,
    body.light-theme .modal-content {
        background: #fff !important;
        color: #222 !important;
    }

    /* Sidebar */
    body.dark-theme .border-end.bg-white {
        background: #23272b !important;
        border-color: #23272b !important;
    }

    body.green-theme .border-end.bg-white {
        background: #e6f9ed !important;
        border-color: #b6e7c9 !important;
    }

    body.blue-theme .border-end.bg-white {
        background: #eaf3fb !important;
        border-color: #b6d8f7 !important;
    }

    body.light-theme .border-end.bg-white {
        background: #fff !important;
        border-color: #e0e7ef !important;
    }

    /* Chat Header */
    body.dark-theme #chatHeader,
    body.dark-theme .bg-white {
        background: #23272b !important;
        color: #f1f1f1 !important;
    }

    body.green-theme #chatHeader,
    body.green-theme .bg-white {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.blue-theme #chatHeader,
    body.blue-theme .bg-white {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.light-theme #chatHeader,
    body.light-theme .bg-white {
        background: #fff !important;
        color: #222 !important;
    }

    /* Message Input Area */
    body.dark-theme #messageInputArea {
        background: #23272b !important;
    }

    body.green-theme #messageInputArea {
        background: #e6f9ed !important;
    }

    body.blue-theme #messageInputArea {
        background: #eaf3fb !important;
    }

    body.light-theme #messageInputArea {
        background: #fff !important;
    }

    /* Input fields */
    body.dark-theme .form-control {
        background: #181c23 !important;
        color: #f1f1f1 !important;
        border-color: #444 !important;
    }

    body.green-theme .form-control {
        background: #fff !important;
        color: #1a3d1a !important;
        border-color: #b6e7c9 !important;
    }

    body.blue-theme .form-control {
        background: #fff !important;
        color: #15395b !important;
        border-color: #b6d8f7 !important;
    }

    body.light-theme .form-control {
        background: #fff !important;
        color: #222 !important;
        border-color: #e0e7ef !important;
    }

    /* Avatars */
    .avatar {
        transition: background 0.3s, color 0.3s;
    }

    body.dark-theme .avatar.bg-secondary {
        background: #23272b !important;
        color: #fff !important;
    }

    body.green-theme .avatar.bg-secondary {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.blue-theme .avatar.bg-secondary {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.light-theme .avatar.bg-secondary {
        background: #f7f7f7 !important;
        color: #222 !important;
    }


    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link,
    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link,
    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link,
    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link {
        color: inherit !important;
        text-decoration: underline !important;
        font-weight: 500;
        opacity: 0.85;
        transition: color 0.2s;
    }

    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link:hover {
        color: #7ac354 !important;
    }

    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link:hover {
        color: #22c55e !important;
    }

    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link:hover {
        color: #1a76bf !important;
    }

    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .btn-link:hover {
        color: #1a76bf !important;
    }


    /* Announcement Dropdown Theme Support */
    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] {
        background: #23272b !important;
        color: #f1f1f1 !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
        box-shadow: 0 2px 12px rgba(20, 20, 20, 0.18) !important;
    }

    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .dropdown-item,
    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .fw-bold,
    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .text-muted {
        background: transparent !important;
        color: #f1f1f1 !important;
    }

    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .announcement-read {
        background: #181c23 !important;
        color: #b0b3b8 !important;
    }

    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement {
        background: #23272b !important;
        color: #f1f1f1 !important;
    }

    body.dark-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement:hover {
        background: #1a76bf22 !important;
        color: #fff !important;
    }

    /* Green Theme */
    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .dropdown-item,
    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .fw-bold,
    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .text-muted {
        background: transparent !important;
        color: #1a3d1a !important;
    }

    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .announcement-read {
        background: #fff !important;
        color: #4e944f !important;
    }

    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement:hover {
        background: #7ac35422 !important;
        color: #1a3d1a !important;
    }

    /* Blue Theme */
    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] {
        background: #eaf3fb !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .dropdown-item,
    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .fw-bold,
    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .text-muted {
        background: transparent !important;
        color: #15395b !important;
    }

    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .announcement-read {
        background: #fff !important;
        color: #1a76bf !important;
    }

    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement:hover {
        background: #1a76bf22 !important;
        color: #15395b !important;
    }

    /* Light Theme (default) */
    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .dropdown-item,
    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .fw-bold,
    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .text-muted {
        background: transparent !important;
        color: #222 !important;
    }

    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .announcement-read {
        background: #f3f4f6 !important;
        color: #64748b !important;
    }

    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .dropdown-menu[aria-labelledby="notifDropdown"] .notif-announcement:hover {
        background: #f3f4f6 !important;
        color: #222 !important;
    }



    /* Dark Theme Styles */

    body.dark-theme {
        background: var(--dark-bg) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme h1,
    h2,
    h3,
    h4,
    h5,
    h6,
    p,
    label {
        color: #e5e7eb !important;
    }

    body.dark-theme .card,
    body.dark-theme .navbar,
    body.dark-theme .modal-content {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
    }

    body.dark-theme .modal-content {
        background: #23272b !important;
        color: #f1f1f1 !important;
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(20, 20, 20, 0.28) !important;
        border: none !important;
    }

    body.dark-theme .modal-header {
        background: transparent !important;
        border-bottom: none !important;
        color: #f1f1f1 !important;
    }

    body.dark-theme .modal-title {
        color: #fff !important;
    }

    body.dark-theme .modal-footer {
        background: transparent !important;
        border-top: none !important;
    }

    body.dark-theme .form-check-label,
    body.dark-theme .form-check-input {
        color: #f1f1f1 !important;
    }

    body.dark-theme .form-check-input:checked {
        background-color: #444 !important;
        border-color: #888 !important;
    }

    body.dark-theme .sidenav,
    body.dark-theme .sidenav.custom-sidenav {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-right: 2px solid var(--profile-border-color) !important;
        box-shadow: 2px 0 16px rgba(0, 0, 0, 0.25);
    }

    body.dark-theme .sidenav .nav-link,
    body.dark-theme .sidenav .nav-link .icon,
    body.dark-theme .sidenav .nav-link .nav-link-text {
        background: transparent !important;
        color: var(--light-color) !important;
        transition: background 0.2s, color 0.2s;
    }

    body.dark-theme .sidenav .nav-link.active,
    body.dark-theme .sidenav .nav-link.active .nav-link-text {
        background: var(--dark-bg) !important;
        border-radius: 8px;
    }

    body.dark-theme .sidenav .icon,
    body.dark-theme .sidenav .icon.icon-shape {
        background: var(--dark-bg) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .sidenav .nav-link[aria-expanded]::after,
    body.dark-theme .sidenav .nav-link.collapsed::after {
        color: var(--semi-light) !important;

    }

    body.dark-theme #profile-name {
        color: var(--light-color) !important;
    }

    body.dark-theme #profile-email {
        color: #eee !important;
    }

    body.dark-theme .sidenav .nav-link.active .icon,
    body.dark-theme .sidenav .nav-link.active .icon.icon-shape {
        background: var(--dark-color) !important;
    }

    body.dark-theme ul.nav.flex-column.ps-5 .nav-link {
        transition: border-color 0.2s, color 0.2s;
    }

    body.dark-theme ul.nav.flex-column.ps-5 .nav-link.active {
        background: transparent !important;
        color: var(--light-color) !important;
        font-weight: 600;
        border-radius: 0;
        border-left: 3px solid var(--light-color);
        box-shadow: none !important;
        text-decoration: none !important;
    }

    body.dark-theme ul.nav.flex-column.ps-5 .nav-link:hover {
        background: transparent !important;
        color: var(--light-color) !important;
        border-left: 3px solid var(--light-color);
    }




    body.dark-theme .sidenav .nav-link.disabled,
    body.dark-theme .sidenav .nav-link[aria-disabled="true"] {
        color: #888 !important;
        opacity: 0.5;
    }

    body.dark-theme .user-img-thumb {
        border: 1px solid #444 !important;
        background: var(--light-bg) !important;
    }


    body.dark-theme .profile-photo-img,
    body.dark-theme .profile-photo-placeholder {
        border: 2px solid var(--profile-border-color) !important;
    }

    body.dark-theme .hero {
        background: var(--dark-color) !important;
        color: #fff;
        position: relative;
        overflow: hidden;
    }



    .body.dark-theme,

    body.dark-theme .card-header {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.18) !important;
    }

    body.dark-theme .dashboard-badge {
        background: var(--dark-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
    }

    body.dark-theme .announcement-featured-card {
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
    }


    body.dark-theme .bg-transparent {
        background-color: transparent !important;


    }

    body.dark-theme .hero::before {
        background: var(--dark-color);
        content: "";
        position: absolute;
        top: -40px;
        right: -40px;
        width: 160px;
        height: 160px;
        background: #e0e7ef;
        border-radius: 50%;
        z-index: 0;
    }

    body.dark-theme .hero h2,
    body.dark-theme .hero p {
        color: #fff !important;
    }

    body.dark-theme .btn-outline,
    body.dark-theme .btn.btn-outline {
        background: var(--secondary-color) !important;
        color: #fff !important;
        border: 1px solid var(--light-color) !important;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
    }

    body.dark-theme .btn-primary,
    body.dark-theme .btn .btn-primary {
        background: var(--secondary-color) !important;
        color: #fff !important;
    }

    body.dark-theme {
        --profile-border-color: var(--light-color);
    }


    body.dark-theme .form-control,
    body.dark-theme input,
    body.dark-theme textarea,
    body.dark-theme select {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border-color: var(--light-color) !important;
    }


    body.dark-theme .table th,
    td {
        color: var(--light-color) !important;

    }

    body.dark-theme .table {
        background: var(--dark-color) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
    }



    body.dark-theme .tab-pane {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .nav-tabs .nav-link {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;

    }

    body.dark-theme .nav-tabs {
        background: var(--dark-color) !important;
        border-radius: 16px 16px 0 0;

        border: none;

    }


    body.dark-theme .nav-tabs .nav-link.active {
        background: var(--dark-bg) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        color: #fff !important;
    }

    body.dark-theme .toast {
        background: var(--dark-bg) !important;
        color: var(--light-color) !important;
        border-color: var(--light-color) !important;
    }

    body.dark-theme #profileToastMsg {
        color: #fff !important;
    }

    body.dark-theme .dropdown-menu {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
    }


    body.dark-theme .nav-tabs {
        background: var(--dark-color) !important;
        border-radius: 12px 12px 0 0 !important;
        border: none !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
    }

    body.dark-theme .nav-tabs .nav-link {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border: none !important;
        border-radius: 8px 8px 0 0 !important;
        font-weight: 500 !important;
        transition: background 0.2s, color 0.2s;
    }

    body.dark-theme .nav-tabs .nav-link.active {
        background: var(--dark-bg) !important;
        color: #fff !important;
        border: none !important;
        margin-bottom: .5rem !important;
    }

    body.dark-theme .tab-content {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;

    }

    body.dark-theme .table-responsive {
        border-radius: 0 0 12px 12px !important;
        background: var(--dark-color) !important;
    }

    body.dark-theme .table {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
    }

    body.dark-theme .table th {
        background-color: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border-bottom: 2px solid rgba(255, 255, 255, 0.18) !important;
    }

    body.dark-theme .table td {
        color: var(--light-color) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .no-record {
        color: #64748b !important;
    }

    body.dark-theme .no-record i {
        opacity: 0.5;
    }


    body.dark-theme .user-card {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.18) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .user-avatar {
        background: #23272f !important;
        border: 2px solid var(--secondary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .user-avatar.initials {
        background: var(--primary-color) !important;
    }

    body.dark-theme .user-email {
        color: #a0aec0 !important;
    }

    body.dark-theme .user-meta {
        color: #64748b !important;
    }

    body.dark-theme .user-status {
        background: #22c55e !important;
        color: #fff !important;
    }

    body.dark-theme .user-status.inactive {
        background: #ef4444 !important;
    }


    body.dark-theme .hof-board-title {
        background: var(--dark-color) !important;
        color: #fff !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        color: #FFC524FF !important;
        font-size: 2rem !important;
        font-weight: 900 !important;
        padding: 0.4em 2em !important;
        border-radius: 2em !important;
        letter-spacing: 2px !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18) !important;
        text-align: center !important;
        margin-top: -2.5rem !important;
    }

    body.dark-theme .hof-card-label {
        color: var(--light-color) !important;
        text-shadow: none !important;
    }

    body.dark-theme .hof-card-category-badge {
        background: var(--primary-color) !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.13) !important;
    }



    body.dark-theme .hof-side-panel {
        background: var(--dark-color) !important;
        color: #fff !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
    }

    body.dark-theme .hof-side-panel .side-title,
    body.dark-theme .hof-side-panel .side-sub {
        color: #ffd700 !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.13) !important;
    }

    body.dark-theme .hof-side-panel .side-desc {
        color: #e5e7eb !important;
        opacity: 0.85 !important;
    }



    body.dark-theme .gradient-box,
    body.dark-theme .avatar-border-thumb {
        border: 2px solid #23272f !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.13) !important;
    }

    body.dark-theme .gradient-box.selected,
    body.dark-theme .avatar-border-thumb.selected {
        border: 2px solid #FFC524FF !important;
    }

    body.dark-theme .autocomplete-suggestions {
        background: #23272f !important;
        color: var(--light-color) !important;
        border: 1px solid #444 !important;
    }

    body.dark-theme .autocomplete-suggestion {
        background: transparent !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .autocomplete-suggestion:hover {
        background: #1a76bf !important;
        color: #fff !important;
    }


    /* FILE MANAGER DARK THEME */
    body.dark-theme .file-card {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .file-card.selected {
        border: 2px solid var(--primary-color) !important;
        background: var(--dark-bg) !important;
    }

    body.dark-theme .recent-file {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .recent-file .file-meta {
        color: #a0aec0 !important;
    }

    body.dark-theme .recent-file .fa-trash {
        color: #ef4444 !important;
    }

    body.dark-theme .recent-file .fa-download {
        color: var(--primary-color) !important;
    }

    body.dark-theme .sidebar-card {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .storage-bar-bg {
        background: var(--secondary-color) !important;
    }

    body.dark-theme .storage-bar-fill {
        background: var(--primary-color) !important;
    }

    body.dark-theme .shared-folder {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border: 1px solid var(--light-color) !important;
    }

    body.dark-theme .folder-actions-dropdown {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border: 1px solid #444 !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18) !important;
    }

    body.dark-theme .folder-actions-dropdown .dropdown-item {
        background: transparent !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .folder-actions-dropdown .dropdown-item.text-danger {
        color: #ef4444 !important;
    }

    body.dark-theme .add-more-btn {
        background: var(--dark-color) !important;
        color: var(--primary-color) !important;
    }

    body.dark-theme .category-card {
        background: var(--dark-color) !important;
        color: #fff !important;
    }

    body.dark-theme .search-bar {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border: 1px solid #444 !important;
    }

    /* FILE MANAGER */

    /* SCHEDULING */
    /* Scheduling & FullCalendar Dark Theme */
    body.dark-theme #calendar,
    body.dark-theme .fc {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
    }

    body.dark-theme .fc .fc-toolbar-title,
    body.dark-theme .fc .fc-col-header-cell-cushion,
    body.dark-theme .fc .fc-daygrid-day-number,
    body.dark-theme .fc .fc-list-day-cushion,
    body.dark-theme .fc .fc-list-event-title,
    body.dark-theme .fc .fc-list-event-time,
    body.dark-theme .fc .fc-list-event-dot {
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-button,
    body.dark-theme .fc .fc-button-primary {
        background-color: var(--secondary-color) !important;
        border-color: var(--secondary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .fc .fc-button:disabled,
    body.dark-theme .fc .fc-button-primary:disabled {
        background-color: #444 !important;
        border-color: #444 !important;
        color: #bbb !important;
    }

    body.dark-theme .fc .fc-button-active,
    body.dark-theme .fc .fc-button-primary.fc-button-active {
        background-color: var(--dark-color) !important;
        border-color: var(--light-color) !important;
        color: #fff !important;
    }

    body.dark-theme .fc .fc-daygrid-day,
    body.dark-theme .fc .fc-daygrid-day-bg,
    body.dark-theme .fc .fc-daygrid-day-frame {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-day-today {
        background: #23272f !important;

    }

    body.dark-theme .fc .fc-daygrid-event {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border: none !important;
    }

    body.dark-theme .fc-event-custom-title,
    body.dark-theme .fc-event-custom-time,
    body.dark-theme .fc-event-custom-more {
        color: var(--dark-color) !important;
    }

    body.dark-theme .fc-event-custom-avatar {
        border: 1.5px solid #23272f !important;
        background: #23272f !important;
    }

    body.dark-theme .fc .fc-list-event {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-list-event:hover {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .fc .fc-list-table {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-list-day-cushion {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-popover {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border: 1px solid #444 !important;
    }

    body.dark-theme .fc .fc-popover-header {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-popover-body {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-scrollgrid {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-scrollgrid-section-header,
    body.dark-theme .fc .fc-scrollgrid-section-footer {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-col-header-cell {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border-bottom: 1px solid #23272f !important;
    }

    body.dark-theme .fc .fc-daygrid-day-number {
        color: var(--light-color) !important;
    }

    body.dark-theme .fc .fc-daygrid-day.fc-day-today {
        background: #23272f !important;
    }

    body.dark-theme .fc .fc-highlight {
        background: #1a76bf33 !important;
    }

    body.dark-theme .fc .fc-list-event-dot {
        border-color: var(--primary-color) !important;
        background: var(--primary-color) !important;
    }

    body.dark-theme .fc .fc-list-event-title {
        color: var(--dark-color) !important;
    }

    body.dark-theme .fc .fc-list-event-time {
        color: #a0aec0 !important;
    }

    body.dark-theme .fc .fc-list-event:hover .fc-list-event-title {
        color: #000 !important;
    }

    body.dark-theme .fc .fc-list-event:hover .fc-list-event-time {
        color: #000 !important;
    }

    /*SCHEDULING */

    body.dark-theme .modal-content {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(60, 72, 100, 0.18) !important;
        border: none !important;
    }

    body.dark-theme .modal-header,
    body.dark-theme .modal-body,
    body.dark-theme .modal-footer {
        background: transparent !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .form-control,
    body.dark-theme input,
    body.dark-theme textarea,
    body.dark-theme select {
        background: var(--secondary-color) !important;
        color: var(--light-color) !important;
        border-color: var(--light-color) !important;
    }

    body.dark-theme .progress {
        background: var(--dark-color) !important;
    }

    body.dark-theme .progress-bar {
        background: var(--dark-color) !important;
        color: #fff !important;
    }



    /**Dark Theme  **/


    /* Light Theme Styles */

    body.light-theme {
        background: var(--light-bg) !important;
        color: var(var(--dark-color)) !important;
    }

    body.light-theme h1,
    body.light-theme h2,
    body.light-theme h3,
    body.light-theme h4,
    body.light-theme h5,
    body.light-theme h6,
    body.light-theme p,
    body.light-theme label {
        color: var(--dark-color) !important;
    }

    body.light-theme .card,
    body.light-theme .navbar,
    body.light-theme .modal-content {
        background: #fff !important;
        color: var(--dark-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid #e0e7ef;
    }

    body.light-theme .sidenav,
    body.light-theme .sidenav.custom-sidenav {
        background: #fff !important;
        color: var(--dark-color) !important;
        box-shadow: 2px 0 16px rgba(0, 0, 0, 0.08);
    }

    body.light-theme .sidenav .nav-link,
    body.light-theme .sidenav .nav-link .icon,
    body.light-theme .sidenav .nav-link .nav-link-text {
        background: transparent !important;
        color: var(--dark-color) !important;
        transition: background 0.2s, color 0.2s;
    }

    body.light-theme .sidenav .nav-link.active,
    body.light-theme .sidenav .nav-link.active .nav-link-text {
        background: var(--light-bg) !important;

    }

    body.light-theme .sidenav .icon,
    body.light-theme .sidenav .icon.icon-shape {
        background: var(--light-bg) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        border: 1px solid #e0e7ef !important;
        color: #222 !important;
    }

    body.light-theme .sidenav .nav-link[aria-expanded]::after,
    body.light-theme .sidenav .nav-link.collapsed::after {
        color: #bdbdbd !important;
    }

    body.light-theme #profile-name {
        color: var(--dark-color) !important;
    }

    body.light-theme #profile-email {
        color: #64748b !important;
    }

    body.light-theme .sidenav .nav-link.active .icon,
    body.light-theme .sidenav .nav-link.active .icon.icon-shape {
        background: var(--primary-color) !important;

    }

    body.light-theme ul.nav.flex-column.ps-5 .nav-link {
        transition: border-color 0.2s, color 0.2s;
    }

    body.light-theme ul.nav.flex-column.ps-5 .nav-link.active {
        background: transparent !important;
        color: #222 !important;
        font-weight: 600;
        border-radius: 0;
        border-left: 3px solid var(--primary-color);
        box-shadow: none !important;
        text-decoration: none !important;
    }

    body.light-theme ul.nav.flex-column.ps-5 .nav-link:hover {
        background: transparent !important;
        color: var(--primary-color) !important;
        border-left: 3px solid var(--primary-color);
    }

    body.light-theme .sidenav .nav-link.disabled,
    body.light-theme .sidenav .nav-link[aria-disabled="true"] {
        color: #bdbdbd !important;
        opacity: 0.5;
    }

    /* body.light-theme .profile-photo-img,
    body.light-theme .profile-photo-placeholder {
        border: 2px solid var(--profile-border-color) !important;
    } */

    body.light-theme .hero {
        background: var(--light-color) !important;
        color: var(--dark-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid #e0e7ef !important;
        /* light gray border */
    }

    body.light-theme .card-header {
        background: #fff !important;
        color: #222 !important;
        border-bottom: 1px solid #e0e7ef !important;
    }

    body.light-theme .dashboard-badge {
        background: #fff !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .announcement-featured-card {
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .bg-transparent {
        background-color: transparent !important;
    }

    body.light-theme .hero::before {
        background: #e0e7ef;
    }

    body.light-theme .hero h2,
    body.light-theme .hero p {
        color: var(--dark-color) !important;
    }

    /* Theme-aware breadcrumbs + page title */
    .asset-breadcrumb .breadcrumb {
        background: transparent;
        margin-bottom: .25rem;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .asset-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
        content: "/";
        padding: 0 .5rem;
        color: inherit;
        opacity: .75;
    }
    .asset-breadcrumb .breadcrumb-item a {
        text-decoration: none;
    }
    .page-title { font-weight: 800; margin: 0 0 1rem 0; }

    /* Light */
    body.light-theme .asset-breadcrumb .breadcrumb-item,
    body.light-theme .asset-breadcrumb .breadcrumb-item a { color: #6b7280 !important; }
    body.light-theme .asset-breadcrumb .breadcrumb-item.active { color: #111827 !important; font-weight: 700; }
    body.light-theme .page-title { color: #0f172a !important; }

    /* Dark */
    body.dark-theme .asset-breadcrumb .breadcrumb-item,
    body.dark-theme .asset-breadcrumb .breadcrumb-item a { color: #9ca3af !important; }
    body.dark-theme .asset-breadcrumb .breadcrumb-item.active { color: #e5e7eb !important; font-weight: 700; }
    body.dark-theme .page-title { color: #ffffff !important; }

    /* Blue */
    body.blue-theme .asset-breadcrumb .breadcrumb-item,
    body.blue-theme .asset-breadcrumb .breadcrumb-item a { color: #4b6b8c !important; }
    body.blue-theme .asset-breadcrumb .breadcrumb-item.active { color: #15395b !important; font-weight: 700; }
    body.blue-theme .page-title { color: #0f2f4a !important; }

    /* Green */
    body.green-theme .asset-breadcrumb .breadcrumb-item,
    body.green-theme .asset-breadcrumb .breadcrumb-item a { color: #4e944f !important; }
    body.green-theme .asset-breadcrumb .breadcrumb-item.active { color: #1a3d1a !important; font-weight: 700; }
    body.green-theme .page-title { color: #123216 !important; }

    body.light-theme .btn-outline,
    body.light-theme .btn.btn-outline {
        background: #fff !important;
        color: #1a76bf !important;
        border: 1px solid #1a76bf !important;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
    }

    body.light-theme .btn-primary,
    body.light-theme .btn .btn-primary {
        background: #1a76bf !important;
        color: #fff !important;
    }

    body.light-theme {
        --profile-border-color: #1a76bf;
    }

    body.light-theme .form-control,
    body.light-theme input,
    body.light-theme textarea,
    body.light-theme select {
        background: #fff !important;
        color: #222 !important;
        border-color: #e0e7ef !important;
    }

    body.light-theme .table th,
    body.light-theme td {
        color: #222 !important;
    }

    body.light-theme .table {
        background: #fff !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .tab-pane {
        background: #fff !important;
        color: var(--da) !important;
    }

    body.light-theme .nav-tabs .nav-link {
        background: #f7f7f7 !important;
        color: #222 !important;
    }

    body.light-theme .nav-tabs {
        background: #fff !important;
        border-radius: 16px 16px 0 0;
        border: none;
    }

    body.light-theme .nav-tabs .nav-link.active {
        background: var(--primary-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid #e0e7ef !important;
        color: #fff !important;
        margin-bottom: .5rem !important;
    }

    body.light-theme .toast {
        background: #fff !important;
        color: #222 !important;
        border-color: #e0e7ef !important;
    }

    body.light-theme #profileToastMsg {
        color: #222 !important;
    }

    body.light-theme .dropdown-menu {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .nav-tabs {
        background: #fff !important;
        border-radius: 12px 12px 0 0 !important;
        border: none !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
    }

    body.light-theme .nav-tabs .nav-link {
        background: #f7f7f7 !important;
        color: #222 !important;
        border: none !important;
        border-radius: 8px 8px 0 0 !important;
        font-weight: 500 !important;
        transition: background 0.2s, color 0.2s;
    }

    body.light-theme .nav-tabs .nav-link.active {
        background: var(--primary-color) !important;
        color: #fff !important;
        border: none !important;
        margin-bottom: .5rem !important;
    }

    body.light-theme .tab-content {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .table-responsive {
        border-radius: 0 0 12px 12px !important;
        background: #fff !important;
    }

    body.light-theme .table {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .table th {
        background-color: #f7f7f7 !important;
        color: #222 !important;
        border-bottom: 2px solid #e0e7ef !important;
    }

    body.light-theme .table td {
        color: #222 !important;
        border-bottom: 1px solid #e0e7ef !important;
    }

    body.light-theme .no-record {
        color: #bdbdbd !important;
    }

    body.light-theme .no-record i {
        opacity: 0.5;
    }

    body.light-theme .user-card {
        background: #fff !important;
        color: #222 !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.18) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .user-avatar {
        background: #f1f5f9 !important;
        border: 2px solid #1a76bf !important;
        color: #222 !important;
    }

    body.light-theme .user-avatar.initials {
        background: #1a76bf !important;
        color: #fff !important;
    }

    body.light-theme .user-email {
        color: #64748b !important;
    }

    body.light-theme .user-meta {
        color: #bdbdbd !important;
    }

    body.light-theme .user-status {
        background: #22c55e !important;
        color: #fff !important;
    }

    body.light-theme .user-status.inactive {
        background: #ef4444 !important;
    }

    body.light-theme .hof-board-title {
        background: #fff !important;
        color: #FFC524FF !important;
        border: 1px solid #e0e7ef !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        font-size: 2rem !important;
        font-weight: 900 !important;
        padding: 0.4em 2em !important;
        border-radius: 2em !important;
        letter-spacing: 2px !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
        text-align: center !important;
        margin-top: -2.5rem !important;
    }

    body.light-theme .hof-card-label {
        color: #222 !important;
        text-shadow: none !important;
    }

    body.light-theme .hof-card-category-badge {
        background: #1a76bf !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.13) !important;
    }

    body.light-theme .hof-side-panel {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
    }

    body.light-theme .hof-side-panel .side-title,
    body.light-theme .hof-side-panel .side-sub {
        color: #ffd700 !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    }

    body.light-theme .hof-side-panel .side-desc {
        color: #222 !important;
        opacity: 0.85 !important;
    }

    body.light-theme .gradient-box,
    body.light-theme .avatar-border-thumb {
        border: 2px solid #e0e7ef !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    }

    body.light-theme .gradient-box.selected,
    body.light-theme .avatar-border-thumb.selected {
        border: 2px solid #FFC524FF !important;
    }

    body.light-theme .autocomplete-suggestions {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .autocomplete-suggestion {
        background: transparent !important;
        color: #222 !important;
    }

    body.light-theme .autocomplete-suggestion:hover {
        background: #1a76bf !important;
        color: #fff !important;
    }

    /* STAT CARDS THEME SUPPORT */
    .stat-card { transition: background .2s, color .2s, border-color .2s, box-shadow .2s; }
    .stat-label { transition: color .2s; }
    .stat-value { transition: color .2s; }

    /* Light */
    body.light-theme .stat-card { background: #fff !important; border: 1px solid #e0e7ef !important; box-shadow: var(--card-shadow) !important; }
    body.light-theme .stat-label { color: #222 !important; }
    body.light-theme .stat-value { color: #222 !important; }

    /* Dark */
    body.dark-theme .stat-card { background: var(--dark-color) !important; border: 1px solid rgba(255,255,255,0.10) !important; box-shadow: 0 2px 8px rgba(60,72,100,0.07) !important; }
    body.dark-theme .stat-label { color: #e5e7eb !important; }
    body.dark-theme .stat-value { color: #fff !important; }

    /* Blue */
    body.blue-theme .stat-card { background: #fff !important; border: 1px solid #b6d8f7 !important; box-shadow: 0 2px 8px rgba(26,118,191,0.07) !important; }
    body.blue-theme .stat-label { color: #15395b !important; }
    body.blue-theme .stat-value { color: #15395b !important; }

    /* Green */
    body.green-theme .stat-card { background: #fff !important; border: 1px solid #b6e7c9 !important; box-shadow: 0 2px 8px rgba(60,150,100,0.07) !important; }
    body.green-theme .stat-label { color: #1a3d1a !important; }
    body.green-theme .stat-value { color: #1a3d1a !important; }

    /* QUICKLINKS THEME SUPPORT */
    /* Base tweaks share variables; detailed colors are overridden per theme below */
    .quicklink-card {
        background: #fff;
        color: #222;
        border: 1px solid #e0e7ef;
        box-shadow: var(--card-shadow);
    }
    .quicklink-visit-btn:hover { opacity: 0.95; }

    /* Light theme */
    body.light-theme .quicklink-card { background: #fff !important; color: #222 !important; border: 1px solid #e0e7ef !important; box-shadow: var(--card-shadow) !important; }
    body.light-theme .quicklink-title { color: #222 !important; }
    body.light-theme .quicklink-description { color: #64748b !important; }
    body.light-theme .quicklink-icon { background: var(--info-color) !important; color: #fff !important; }
    body.light-theme .quicklink-visit-btn { background: #f3f4f6 !important; color: #374151 !important; }
    body.light-theme .quicklink-visit-btn:hover { background: #e5e7eb !important; }
    body.light-theme .add-link-btn { background: var(--badge-success-bg) !important; color: #fff !important; }
    body.light-theme .add-link-btn:hover { background: var(--success-color) !important; }

    /* Dark theme */
    body.dark-theme .quicklink-card { background: var(--dark-color) !important; color: var(--light-color) !important; border: 1px solid rgba(255,255,255,0.10) !important; box-shadow: 0 2px 8px rgba(60,72,100,0.07) !important; }
    body.dark-theme .quicklink-title { color: #e5e7eb !important; }
    body.dark-theme .quicklink-description { color: #b0b3b8 !important; }
    body.dark-theme .quicklink-icon { background: var(--primary-color) !important; color: #fff !important; }
    body.dark-theme .quicklink-visit-btn { background: #23272b !important; color: #e5e7eb !important; }
    body.dark-theme .quicklink-visit-btn:hover { background: #2b3138 !important; }
    body.dark-theme .add-link-btn { background: var(--secondary-color) !important; color: #fff !important; }
    body.dark-theme .add-link-btn:hover { background: var(--primary-color) !important; }

    /* Blue theme */
    body.blue-theme .quicklink-card { background: #fff !important; color: #15395b !important; border: 1px solid #b6d8f7 !important; box-shadow: 0 2px 8px rgba(26,118,191,0.07) !important; }
    body.blue-theme .quicklink-title { color: #15395b !important; }
    body.blue-theme .quicklink-description { color: #1a76bf !important; }
    body.blue-theme .quicklink-icon { background: var(--primary-color) !important; color: #fff !important; }
    body.blue-theme .quicklink-visit-btn { background: #eaf3fb !important; color: #15395b !important; }
    body.blue-theme .quicklink-visit-btn:hover { background: #dbeeff !important; }
    body.blue-theme .add-link-btn { background: var(--primary-color) !important; color: #fff !important; border: 1px solid #b6d8f7 !important; }
    body.blue-theme .add-link-btn:hover { background: #155e9a !important; }

    /* Green theme */
    body.green-theme .quicklink-card { background: #fff !important; color: #1a3d1a !important; border: 1px solid #b6e7c9 !important; box-shadow: 0 2px 8px rgba(60,150,100,0.07) !important; }
    body.green-theme .quicklink-title { color: #1a3d1a !important; }
    body.green-theme .quicklink-description { color: #4e944f !important; }
    body.green-theme .quicklink-icon { background: var(--success-color) !important; color: #fff !important; }
    body.green-theme .quicklink-visit-btn { background: #e6f9ed !important; color: #1a3d1a !important; }
    body.green-theme .quicklink-visit-btn:hover { background: #d8f4e3 !important; }
    body.green-theme .add-link-btn { background: var(--success-color) !important; color: #fff !important; border: 1px solid #b6e7c9 !important; }
    body.green-theme .add-link-btn:hover { background: #1ea75a !important; }

    /* FILE MANAGER LIGHT THEME */
    body.light-theme .file-card {
        background: #fff !important;
        color: #222 !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .file-card.selected {
        border: 2px solid #1a76bf !important;
        background: #f1f5f9 !important;
    }

    body.light-theme .recent-file {
        background: #fff !important;
        color: #222 !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .recent-file .file-meta {
        color: #64748b !important;
    }

    body.light-theme .recent-file .fa-trash {
        color: #ef4444 !important;
    }

    body.light-theme .recent-file .fa-download {
        color: #1a76bf !important;
    }

    body.light-theme .sidebar-card {
        background: #fff !important;
        color: #222 !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .storage-bar-bg {
        background: #f7f7f7 !important;
    }

    body.light-theme .storage-bar-fill {
        background: #1a76bf !important;
    }

    body.light-theme .shared-folder {
        background: #f7f7f7 !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .folder-actions-dropdown {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    }

    body.light-theme .folder-actions-dropdown .dropdown-item {
        background: transparent !important;
        color: #222 !important;
    }

    body.light-theme .folder-actions-dropdown .dropdown-item.text-danger {
        color: #ef4444 !important;
    }

    body.light-theme .add-more-btn {
        background: #fff !important;
        color: #1a76bf !important;
    }

    body.light-theme .category-card {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .search-bar {
        background: #f7f7f7 !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    /* SCHEDULING & FullCalendar Light Theme */
    body.light-theme #calendar,
    body.light-theme .fc {
        background: #fff !important;
        color: #222 !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.13) !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .fc .fc-toolbar-title,
    body.light-theme .fc .fc-col-header-cell-cushion,
    body.light-theme .fc .fc-daygrid-day-number,
    body.light-theme .fc .fc-list-day-cushion,
    body.light-theme .fc .fc-list-event-title,
    body.light-theme .fc .fc-list-event-time,
    body.light-theme .fc .fc-list-event-dot {
        color: #222 !important;
    }

    body.light-theme .fc .fc-button,
    body.light-theme .fc .fc-button-primary {
        background-color: #1a76bf !important;
        border-color: #1a76bf !important;
        color: #fff !important;
    }

    body.light-theme .fc .fc-button:disabled,
    body.light-theme .fc .fc-button-primary:disabled {
        background-color: #e0e7ef !important;
        border-color: #e0e7ef !important;
        color: #bdbdbd !important;
    }

    body.light-theme .fc .fc-button-active,
    body.light-theme .fc .fc-button-primary.fc-button-active {
        background-color: #f7f7f7 !important;
        border-color: #1a76bf !important;
        color: #1a76bf !important;
    }

    body.light-theme .fc .fc-daygrid-day,
    body.light-theme .fc .fc-daygrid-day-bg,
    body.light-theme .fc .fc-daygrid-day-frame {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-day-today {
        background: #f1f5f9 !important;
    }

    body.light-theme .fc .fc-daygrid-event {
        background: #1a76bf !important;
        color: #fff !important;
        border: none !important;
    }

    body.light-theme .fc-event-custom-title,
    body.light-theme .fc-event-custom-time,
    body.light-theme .fc-event-custom-more {
        color: #fff !important;
    }

    body.light-theme .fc-event-custom-avatar {
        border: 1.5px solid #f1f5f9 !important;
        background: #f1f5f9 !important;
    }

    body.light-theme .fc .fc-list-event {
        background: #f7f7f7 !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-list-event:hover {
        background: #1a76bf !important;
        color: #fff !important;
    }

    body.light-theme .fc .fc-list-table {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-list-day-cushion {
        background: #f7f7f7 !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-popover {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e0e7ef !important;
    }

    body.light-theme .fc .fc-popover-header {
        background: #f7f7f7 !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-popover-body {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-scrollgrid {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-scrollgrid-section-header,
    body.light-theme .fc .fc-scrollgrid-section-footer {
        background: #f7f7f7 !important;
        color: #222 !important;
    }

    body.light-theme .fc .fc-col-header-cell {
        background: #f7f7f7 !important;
        color: #222 !important;
        border-bottom: 1px solid #e0e7ef !important;
    }

    body.light-theme .fc .fc-daygrid-day-number {
        color: #222 !important;
    }

    body.light-theme .fc .fc-daygrid-day.fc-day-today {
        background: #f1f5f9 !important;
    }

    body.light-theme .fc .fc-highlight {
        background: #1a76bf33 !important;
    }

    body.light-theme .fc .fc-list-event-dot {
        border-color: #1a76bf !important;
        background: #1a76bf !important;
    }

    body.light-theme .fc .fc-list-event-title {
        color: #fff !important;
    }

    body.light-theme .fc .fc-list-event-time {
        color: #64748b !important;
    }

    body.light-theme .fc .fc-list-event:hover .fc-list-event-title {
        color: #fff !important;
    }

    body.light-theme .fc .fc-list-event:hover .fc-list-event-time {
        color: #fff !important;
    }

    body.light-theme .modal-content {
        background: #fff !important;
        color: #222 !important;
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(60, 72, 100, 0.18) !important;
        border: none !important;
    }

    body.light-theme .modal-header,
    body.light-theme .modal-body,
    body.light-theme .modal-footer {
        background: transparent !important;
        color: #222 !important;
    }

    body.light-theme .form-control,
    body.light-theme input,
    body.light-theme textarea,
    body.light-theme select {
        background: #fff !important;
        color: #222 !important;
        border-color: #e0e7ef !important;
    }

    body.light-theme .progress {
        background: #f7f7f7 !important;
    }

    body.light-theme .progress-bar {
        background: #1a76bf !important;
        color: #fff !important;
    }

    /**Light Theme**/


    /* Green Theme Styles */

    body.green-theme {
        background: #f6fbf7 !important;
        color: #1a3d1a !important;
    }

    body.green-theme h1,
    body.green-theme h2,
    body.green-theme h3,
    body.green-theme h4,
    body.green-theme h5,
    body.green-theme h6,
    body.green-theme p,
    body.green-theme label {
        color: var(--dark-color) !important;
    }

    body.green-theme .card,
    body.green-theme .navbar,
    body.green-theme .modal-content {
        background: #fff !important;
        color: #1a3d1a !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.10);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid #b6e7c9;
    }

    body.green-theme .sidenav,
    body.green-theme .sidenav.custom-sidenav {
        background: #fff !important;
        color: #1a3d1a !important;
        box-shadow: 2px 0 16px rgba(60, 150, 100, 0.08);
    }

    body.green-theme .sidenav .nav-link,
    body.green-theme .sidenav .nav-link .icon,
    body.green-theme .sidenav .nav-link .nav-link-text {
        background: transparent !important;
        color: #1a3d1a !important;
        transition: background 0.2s, color 0.2s;
    }

    body.green-theme .sidenav .nav-link.active,
    body.green-theme .sidenav .nav-link.active .nav-link-text {
        background: #e6f9ed !important;
        border-radius: 8px;
    }

    body.green-theme .sidenav .icon,
    body.green-theme .sidenav .icon.icon-shape {
        background: #e6f9ed !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07) !important;
        border: 1px solid #b6e7c9 !important;
        color: #1a3d1a !important;
    }

    body.green-theme .sidenav .nav-link[aria-expanded]::after,
    body.green-theme .sidenav .nav-link.collapsed::after {
        color: #7ac354 !important;
    }

    body.green-theme #profile-name {
        color: #1a3d1a !important;
    }

    body.green-theme #profile-email {
        color: #4e944f !important;
    }

    body.green-theme .sidenav .nav-link.active .icon,
    body.green-theme .sidenav .nav-link.active .icon.icon-shape {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme ul.nav.flex-column.ps-5 .nav-link {
        transition: border-color 0.2s, color 0.2s;
    }

    body.green-theme ul.nav.flex-column.ps-5 .nav-link.active {
        background: transparent !important;
        color: #1a3d1a !important;
        font-weight: 600;
        border-radius: 0;
        border-left: 3px solid var(--success-color);
        box-shadow: none !important;
        text-decoration: none !important;
    }

    body.green-theme ul.nav.flex-column.ps-5 .nav-link:hover {
        background: transparent !important;
        color: var(--success-color) !important;
        border-left: 3px solid var(--success-color);
    }

    body.green-theme .sidenav .nav-link.disabled,
    body.green-theme .sidenav .nav-link[aria-disabled="true"] {
        color: #bdbdbd !important;
        opacity: 0.5;
    }



    body.green-theme .hero {
        background: var(--success-color) !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.10) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .card-header {
        background: #fff !important;
        color: #1a3d1a !important;
        border-bottom: 1px solid #b6e7c9 !important;
    }

    body.green-theme .dashboard-badge {
        background: #e6f9ed !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .announcement-featured-card {
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .bg-transparent {
        background-color: transparent !important;
    }

    body.green-theme .hero::before {
        background: #b6e7c9;
    }

    body.green-theme .hero h2,
    body.green-theme .hero p {
        color: #fff !important;
    }

    body.green-theme .btn-outline,
    body.green-theme .btn.btn-outline {
        background: #fff !important;
        color: var(--success-color) !important;
        border: 1.5px solid var(--success-color) !important;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
    }

    body.green-theme .btn-primary,
    body.green-theme .btn .btn-primary {
        background: var(--success-color) !important;
        color: #fff !important;
        border: 1.5px solid var(--success-color) !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.10);
    }

    body.green-theme {
        --profile-border-color: var(--success-color);
    }

    body.green-theme .form-control,
    body.green-theme input,
    body.green-theme textarea,
    body.green-theme select {
        background: #fff !important;
        color: #1a3d1a !important;
        border-color: #b6e7c9 !important;
    }

    body.green-theme .table th,
    body.green-theme td {
        color: #1a3d1a !important;
    }

    body.green-theme .table {
        background: #fff !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .tab-pane {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .nav-tabs .nav-link {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .nav-tabs {
        background: #fff !important;
        border-radius: 16px 16px 0 0;
        border: none;
    }

    body.green-theme .nav-tabs .nav-link.active {
        background: var(--success-color) !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07) !important;
        border: 1px solid #b6e7c9 !important;
        color: #fff !important;
        margin-bottom: .5rem !important;
    }

    body.green-theme .toast {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border-color: #b6e7c9 !important;
    }

    body.green-theme #profileToastMsg {
        color: #1a3d1a !important;
    }

    body.green-theme .dropdown-menu {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .nav-tabs {
        background: #fff !important;
        border-radius: 12px 12px 0 0 !important;
        border: none !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07) !important;
    }

    body.green-theme .nav-tabs .nav-link {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border: none !important;
        border-radius: 8px 8px 0 0 !important;
        font-weight: 500 !important;
        transition: background 0.2s, color 0.2s;
    }

    body.green-theme .nav-tabs .nav-link.active {
        background: var(--success-color) !important;
        color: #fff !important;
        border: none !important;
        margin-bottom: .5rem !important;
    }

    body.green-theme .tab-content {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .table-responsive {
        border-radius: 0 0 12px 12px !important;
        background: #fff !important;
    }

    body.green-theme .table {
        background: #fff !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .table th {
        background-color: #e6f9ed !important;
        color: #1a3d1a !important;
        border-bottom: 2px solid #b6e7c9 !important;
    }

    body.green-theme .table td {
        color: #1a3d1a !important;
        border-bottom: 1px solid #b6e7c9 !important;
    }

    body.green-theme .no-record {
        color: #7ac354 !important;
    }

    body.green-theme .no-record i {
        opacity: 0.5;
    }

    body.green-theme .user-card {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.18) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .user-avatar {
        background: #e6f9ed !important;
        border: 2px solid var(--success-color) !important;
        color: #1a3d1a !important;
    }

    body.green-theme .user-avatar.initials {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .user-email {
        color: #4e944f !important;
    }

    body.green-theme .user-meta {
        color: #7ac354 !important;
    }

    body.green-theme .user-status {
        background: #22c55e !important;
        color: #fff !important;
        box-shadow: 0 0 0 3px #e6f9ed;
        border-radius: 8px;
        font-weight: bold;
    }

    body.green-theme .user-status.inactive {
        background: #ef4444 !important;
    }

    body.green-theme .hof-board-title {
        background: #fff !important;
        color: #22c55e !important;
        border: 1px solid #b6e7c9 !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07);
        font-size: 2rem !important;
        font-weight: 900 !important;
        padding: 0.4em 2em !important;
        border-radius: 2em !important;
        letter-spacing: 2px !important;
        text-shadow: 0 2px 8px rgba(34, 196, 94, 0.18) !important;
        text-align: center !important;
        margin-top: -2.5rem !important;
    }

    body.green-theme .hof-card-label {
        color: #1a3d1a !important;
        text-shadow: none !important;
    }

    body.green-theme .hof-card-category-badge {
        background: var(--success-color) !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(34, 196, 94, 0.13) !important;
    }

    body.green-theme .hof-side-panel {
        background: #fff !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.07);
    }

    body.green-theme .hof-side-panel .side-title,
    body.green-theme .hof-side-panel .side-sub {
        color: #22c55e !important;
        text-shadow: 0 2px 8px rgba(34, 196, 94, 0.08) !important;
    }

    body.green-theme .hof-side-panel .side-desc {
        color: #1a3d1a !important;
        opacity: 0.85 !important;
    }

    body.green-theme .gradient-box,
    body.green-theme .avatar-border-thumb {
        border: 2px solid #b6e7c9 !important;
        box-shadow: 0 2px 8px rgba(34, 196, 94, 0.08) !important;
    }

    body.green-theme .gradient-box.selected,
    body.green-theme .avatar-border-thumb.selected {
        border: 2px solid #22c55e !important;
    }

    body.green-theme .autocomplete-suggestions {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .autocomplete-suggestion {
        background: transparent !important;
        color: #1a3d1a !important;
    }

    body.green-theme .autocomplete-suggestion:hover {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    /* FILE MANAGER GREEN THEME */
    body.green-theme .file-card {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.13) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .file-card.selected {
        border: 2px solid var(--success-color) !important;
        background: #e6f9ed !important;
    }

    body.green-theme .recent-file {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.13) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .recent-file .file-meta {
        color: #4e944f !important;
    }

    body.green-theme .recent-file .fa-trash {
        color: #ef4444 !important;
    }

    body.green-theme .recent-file .fa-download {
        color: var(--success-color) !important;
    }

    body.green-theme .sidebar-card {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.13) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .storage-bar-bg {
        background: #e6f9ed !important;
    }

    body.green-theme .storage-bar-fill {
        background: var(--success-color) !important;
    }

    body.green-theme .shared-folder {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .folder-actions-dropdown {
        background: #fff !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
        box-shadow: 0 2px 8px rgba(34, 196, 94, 0.08) !important;
    }

    body.green-theme .folder-actions-dropdown .dropdown-item {
        background: transparent !important;
        color: #1a3d1a !important;
    }

    body.green-theme .folder-actions-dropdown .dropdown-item.text-danger {
        color: #ef4444 !important;
    }

    body.green-theme .add-more-btn {
        background: #fff !important;
        color: var(--success-color) !important;
    }

    body.green-theme .category-card {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .search-bar {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    /* SCHEDULING & FullCalendar Green Theme */
    body.green-theme #calendar,
    body.green-theme .fc {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.13) !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .fc .fc-toolbar-title,
    body.green-theme .fc .fc-col-header-cell-cushion,
    body.green-theme .fc .fc-daygrid-day-number,
    body.green-theme .fc .fc-list-day-cushion,
    body.green-theme .fc .fc-list-event-title,
    body.green-theme .fc .fc-list-event-time,
    body.green-theme .fc .fc-list-event-dot {
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-button,
    body.green-theme .fc .fc-button-primary {
        background-color: var(--success-color) !important;
        border-color: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .fc .fc-button:disabled,
    body.green-theme .fc .fc-button-primary:disabled {
        background-color: #b6e7c9 !important;
        border-color: #b6e7c9 !important;
        color: #7ac354 !important;
    }

    body.green-theme .fc .fc-button-active,
    body.green-theme .fc .fc-button-primary.fc-button-active {
        background-color: #e6f9ed !important;
        border-color: var(--success-color) !important;
        color: var(--success-color) !important;
    }

    body.green-theme .fc .fc-daygrid-day,
    body.green-theme .fc .fc-daygrid-day-bg,
    body.green-theme .fc .fc-daygrid-day-frame {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-day-today {
        background: #e6f9ed !important;
    }

    body.green-theme .fc .fc-daygrid-event {
        color: #fff !important;
        border: none !important;
    }

    body.green-theme .fc-event-custom-title,
    body.green-theme .fc-event-custom-time,
    body.green-theme .fc-event-custom-more {
        color: #000 !important;
    }

    body.green-theme .fc-event-custom-avatar {
        border: 1.5px solid #e6f9ed !important;
        background: #e6f9ed !important;
    }

    body.green-theme .fc .fc-list-event {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-list-event:hover {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .fc .fc-list-table {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-list-day-cushion {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-popover {
        background: #fff !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .fc .fc-popover-header {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-popover-body {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-scrollgrid {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-scrollgrid-section-header,
    body.green-theme .fc .fc-scrollgrid-section-footer {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-col-header-cell {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        border-bottom: 1px solid #b6e7c9 !important;
    }

    body.green-theme .fc .fc-daygrid-day-number {
        color: #1a3d1a !important;
    }

    body.green-theme .fc .fc-daygrid-day.fc-day-today {
        background: #e6f9ed !important;
    }

    body.green-theme .fc .fc-highlight {
        background: #22c55e33 !important;
    }

    body.green-theme .fc .fc-list-event-dot {
        border-color: var(--success-color) !important;
        background: var(--success-color) !important;
    }

    body.green-theme .fc .fc-list-event-title {
        color: #fff !important;
    }

    body.green-theme .fc .fc-list-event-time {
        color: #4e944f !important;
    }

    body.green-theme .fc .fc-list-event:hover .fc-list-event-title {
        color: #fff !important;
    }

    body.green-theme .fc .fc-list-event:hover .fc-list-event-time {
        color: #fff !important;
    }

    body.green-theme .modal-content {
        background: #fff !important;
        color: #1a3d1a !important;
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(60, 150, 100, 0.18) !important;
        border: none !important;
    }

    body.green-theme .modal-header,
    body.green-theme .modal-body,
    body.green-theme .modal-footer {
        background: transparent !important;
        color: #1a3d1a !important;
    }

    body.green-theme .form-control,
    body.green-theme input,
    body.green-theme textarea,
    body.green-theme select {
        background: #fff !important;
        color: #1a3d1a !important;
        border-color: #b6e7c9 !important;
    }

    body.green-theme .progress {
        background: #e6f9ed !important;
    }

    body.green-theme .progress-bar {
        background: var(--success-color) !important;
        color: #fff !important;
        box-shadow: 0 0 8px 2px #7ac35455;
    }

    /**Green Theme**/


    /* Blue Theme Styles */

    body.blue-theme {
        background: #f5f8fd !important;
        color: #15395b !important;
    }

    body.blue-theme h1,
    body.blue-theme h2,
    body.blue-theme h3,
    body.blue-theme h4,
    body.blue-theme h5,
    body.blue-theme h6,
    body.blue-theme p,
    body.blue-theme label {
        color: #15395b !important;
    }

    body.blue-theme .card,
    body.blue-theme .navbar,
    body.blue-theme .modal-content {
        background: #fff !important;
        color: #15395b !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.10);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid #b6d8f7;
    }

    body.blue-theme .sidenav,
    body.blue-theme .sidenav.custom-sidenav {
        background: #fff !important;
        color: #15395b !important;
        box-shadow: 2px 0 16px rgba(26, 118, 191, 0.08);
    }

    body.blue-theme .sidenav .nav-link,
    body.blue-theme .sidenav .nav-link .icon,
    body.blue-theme .sidenav .nav-link .nav-link-text {
        background: transparent !important;
        color: #15395b !important;
        transition: background 0.2s, color 0.2s;
    }

    body.blue-theme .sidenav .nav-link.active,
    body.blue-theme .sidenav .nav-link.active .nav-link-text {
        background: #eaf3fb !important;
        border-radius: 8px;
    }

    body.blue-theme .sidenav .icon,
    body.blue-theme .sidenav .icon.icon-shape {
        background: #eaf3fb !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07) !important;
        border: 1px solid #b6d8f7 !important;
        color: #15395b !important;
    }

    body.blue-theme .sidenav .nav-link[aria-expanded]::after,
    body.blue-theme .sidenav .nav-link.collapsed::after {
        color: var(--primary-color) !important;
    }

    body.blue-theme #profile-name {
        color: #15395b !important;
    }

    body.blue-theme #profile-email {
        color: #1a76bf !important;
    }

    body.blue-theme .sidenav .nav-link.active .icon,
    body.blue-theme .sidenav .nav-link.active .icon.icon-shape {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme ul.nav.flex-column.ps-5 .nav-link {
        transition: border-color 0.2s, color 0.2s;
    }

    body.blue-theme ul.nav.flex-column.ps-5 .nav-link.active {
        background: transparent !important;
        color: #15395b !important;
        font-weight: 600;
        border-radius: 0;
        border-left: 3px solid var(--primary-color);
        box-shadow: none !important;
        text-decoration: none !important;
    }

    body.blue-theme ul.nav.flex-column.ps-5 .nav-link:hover {
        background: transparent !important;
        color: var(--primary-color) !important;
        border-left: 3px solid var(--primary-color);
    }

    body.blue-theme .sidenav .nav-link.disabled,
    body.blue-theme .sidenav .nav-link[aria-disabled="true"] {
        color: #bdbdbd !important;
        opacity: 0.5;
    }



    body.blue-theme .hero {
        background: linear-gradient(90deg, var(--primary-color) 60%, #4fc3f7 100%) !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.10) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .card-header {
        background: #fff !important;
        color: #15395b !important;
        border-bottom: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .dashboard-badge {
        background: #eaf3fb !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .announcement-featured-card {
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .bg-transparent {
        background-color: transparent !important;
    }

    body.blue-theme .hero::before {
        background: #b6d8f7;
    }

    body.blue-theme .hero h2,
    body.blue-theme .hero p {
        color: #fff !important;
    }

    body.blue-theme .btn-outline,
    body.blue-theme .btn.btn-outline {
        background: #fff !important;
        color: var(--primary-color) !important;
        border: 1.5px solid var(--primary-color) !important;
        transition: background 0.2s, color 0.2s, border-color 0.2s;
    }

    body.blue-theme .btn-primary,
    body.blue-theme .btn .btn-primary {
        background: var(--primary-color) !important;
        color: #fff !important;
        border: 1.5px solid var(--primary-color) !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.10);
    }

    body.blue-theme {
        --profile-border-color: var(--primary-color);
    }

    body.blue-theme .form-control,
    body.blue-theme input,
    body.blue-theme textarea,
    body.blue-theme select {
        background: #fff !important;
        color: #15395b !important;
        border-color: #b6d8f7 !important;
    }

    body.blue-theme .table th,
    body.blue-theme td {
        color: #15395b !important;
    }

    body.blue-theme .table {
        background: #fff !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .tab-pane {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .nav-tabs .nav-link {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .nav-tabs {
        background: #fff !important;
        border-radius: 16px 16px 0 0;
        border: none;
    }

    body.blue-theme .nav-tabs .nav-link.active {
        background: var(--primary-color) !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07) !important;
        border: 1px solid #b6d8f7 !important;
        color: #fff !important;
        margin-bottom: .5rem !important;
    }

    body.blue-theme .toast {
        background: #eaf3fb !important;
        color: #15395b !important;
        border-color: #b6d8f7 !important;
    }

    body.blue-theme #profileToastMsg {
        color: #15395b !important;
    }

    body.blue-theme .dropdown-menu {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .nav-tabs {
        background: #fff !important;
        border-radius: 12px 12px 0 0 !important;
        border: none !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07) !important;
    }

    body.blue-theme .nav-tabs .nav-link {
        background: #eaf3fb !important;
        color: #15395b !important;
        border: none !important;
        border-radius: 8px 8px 0 0 !important;
        font-weight: 500 !important;
        transition: background 0.2s, color 0.2s;
    }

    body.blue-theme .nav-tabs .nav-link.active {
        background: var(--primary-color) !important;
        color: #fff !important;
        border: none !important;
        margin-bottom: .5rem !important;
    }

    body.blue-theme .tab-content {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .table-responsive {
        border-radius: 0 0 12px 12px !important;
        background: #fff !important;
    }

    body.blue-theme .table {
        background: #fff !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .table th {
        background-color: #eaf3fb !important;
        color: #15395b !important;
        border-bottom: 2px solid #b6d8f7 !important;
    }

    body.blue-theme .table td {
        color: #15395b !important;
        border-bottom: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .no-record {
        color: #1a76bf !important;
    }

    body.blue-theme .no-record i {
        opacity: 0.5;
    }

    body.blue-theme .user-card {
        background: #fff !important;
        color: #15395b !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.18) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .user-avatar {
        background: #eaf3fb !important;
        border: 2px solid var(--primary-color) !important;
        color: #15395b !important;
    }

    body.blue-theme .user-avatar.initials {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .user-email {
        color: #1a76bf !important;
    }

    body.blue-theme .user-meta {
        color: #4fc3f7 !important;
    }

    body.blue-theme .user-status {
        background: #1a76bf !important;
        color: #fff !important;
        box-shadow: 0 0 0 3px #eaf3fb;
        border-radius: 8px;
        font-weight: bold;
    }

    body.blue-theme .user-status.inactive {
        background: #ef4444 !important;
    }

    body.blue-theme .hof-board-title {
        background: #fff !important;
        color: #1a76bf !important;
        border: 1px solid #b6d8f7 !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07);
        font-size: 2rem !important;
        font-weight: 900 !important;
        padding: 0.4em 2em !important;
        border-radius: 2em !important;
        letter-spacing: 2px !important;
        text-shadow: 0 2px 8px rgba(26, 118, 191, 0.18) !important;
        text-align: center !important;
        margin-top: -2.5rem !important;
    }

    body.blue-theme .hof-card-label {
        color: #15395b !important;
        text-shadow: none !important;
    }

    body.blue-theme .hof-card-category-badge {
        background: var(--primary-color) !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.13) !important;
    }

    body.blue-theme .hof-side-panel {
        background: #fff !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.07);
    }

    body.blue-theme .hof-side-panel .side-title,
    body.blue-theme .hof-side-panel .side-sub {
        color: #1a76bf !important;
        text-shadow: 0 2px 8px rgba(26, 118, 191, 0.08) !important;
    }

    body.blue-theme .hof-side-panel .side-desc {
        color: #15395b !important;
        opacity: 0.85 !important;
    }

    body.blue-theme .gradient-box,
    body.blue-theme .avatar-border-thumb {
        border: 2px solid #b6d8f7 !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.08) !important;
    }

    body.blue-theme .gradient-box.selected,
    body.blue-theme .avatar-border-thumb.selected {
        border: 2px solid #1a76bf !important;
    }

    body.blue-theme .autocomplete-suggestions {
        background: #eaf3fb !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .autocomplete-suggestion {
        background: transparent !important;
        color: #15395b !important;
    }

    body.blue-theme .autocomplete-suggestion:hover {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    /* FILE MANAGER BLUE THEME */
    body.blue-theme .file-card {
        background: #fff !important;
        color: #15395b !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.13) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .file-card.selected {
        border: 2px solid var(--primary-color) !important;
        background: #eaf3fb !important;
    }

    body.blue-theme .recent-file {
        background: #fff !important;
        color: #15395b !important;
        border-radius: 12px !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.13) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .recent-file .file-meta {
        color: #1a76bf !important;
    }

    body.blue-theme .recent-file .fa-trash {
        color: #ef4444 !important;
    }

    body.blue-theme .recent-file .fa-download {
        color: var(--primary-color) !important;
    }

    body.blue-theme .sidebar-card {
        background: #fff !important;
        color: #15395b !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.13) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .storage-bar-bg {
        background: #eaf3fb !important;
    }

    body.blue-theme .storage-bar-fill {
        background: var(--primary-color) !important;
    }

    body.blue-theme .shared-folder {
        background: #eaf3fb !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .folder-actions-dropdown {
        background: #fff !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.08) !important;
    }

    body.blue-theme .folder-actions-dropdown .dropdown-item {
        background: transparent !important;
        color: #15395b !important;
    }

    body.blue-theme .folder-actions-dropdown .dropdown-item.text-danger {
        color: #ef4444 !important;
    }

    body.blue-theme .add-more-btn {
        background: #fff !important;
        color: var(--primary-color) !important;
    }

    body.blue-theme .category-card {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .search-bar {
        background: #eaf3fb !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    /* SCHEDULING & FullCalendar Blue Theme */
    body.blue-theme #calendar,
    body.blue-theme .fc {
        background: #fff !important;
        color: #000 !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.13) !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .fc .fc-toolbar-title,
    body.blue-theme .fc .fc-col-header-cell-cushion,
    body.blue-theme .fc .fc-daygrid-day-number,
    body.blue-theme .fc .fc-list-day-cushion,
    body.blue-theme .fc .fc-list-event-title,
    body.blue-theme .fc .fc-list-event-time,
    body.blue-theme .fc .fc-list-event-dot {
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-button,
    body.blue-theme .fc .fc-button-primary {
        background-color: var(--primary-color) !important;
        border-color: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .fc .fc-button:disabled,
    body.blue-theme .fc .fc-button-primary:disabled {
        background-color: #b6d8f7 !important;
        border-color: #b6d8f7 !important;
        color: #1a76bf !important;
    }

    body.blue-theme .fc .fc-button-active,
    body.blue-theme .fc .fc-button-primary.fc-button-active {
        background-color: #eaf3fb !important;
        border-color: var(--primary-color) !important;
        color: var(--primary-color) !important;
    }

    body.blue-theme .fc .fc-daygrid-day,
    body.blue-theme .fc .fc-daygrid-day-bg,
    body.blue-theme .fc .fc-daygrid-day-frame {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-day-today {
        background: #eaf3fb !important;
    }

    body.blue-theme .fc .fc-daygrid-event {
        /* background: var(--primary-color) !important; */
        color: #000 !important;
        border: none !important;
    }

    body.blue-theme .fc-event-custom-title,
    body.blue-theme .fc-event-custom-time,
    body.blue-theme .fc-event-custom-more {
        color: #000 !important;
    }

    body.blue-theme .fc-event-custom-avatar {
        border: 1.5px solid #eaf3fb !important;
        background: #eaf3fb !important;
    }

    body.blue-theme .fc .fc-list-event {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-list-event:hover {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .fc .fc-list-table {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-list-day-cushion {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-popover {
        background: #fff !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .fc .fc-popover-header {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-popover-body {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-scrollgrid {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-scrollgrid-section-header,
    body.blue-theme .fc .fc-scrollgrid-section-footer {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-col-header-cell {
        background: #eaf3fb !important;
        color: #15395b !important;
        border-bottom: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .fc .fc-daygrid-day-number {
        color: #15395b !important;
    }

    body.blue-theme .fc .fc-daygrid-day.fc-day-today {
        background: #eaf3fb !important;
    }

    body.blue-theme .fc .fc-highlight {
        background: #1a76bf33 !important;
    }

    body.blue-theme .fc .fc-list-event-dot {
        border-color: var(--primary-color) !important;
        background: var(--primary-color) !important;
    }

    body.blue-theme .fc .fc-list-event-title {
        color: #fff !important;
    }

    body.blue-theme .fc .fc-list-event-time {
        color: #1a76bf !important;
    }

    body.blue-theme .fc .fc-list-event:hover .fc-list-event-title {
        color: #fff !important;
    }

    body.blue-theme .fc .fc-list-event:hover .fc-list-event-time {
        color: #fff !important;
    }

    body.blue-theme .modal-content {
        background: #fff !important;
        color: #15395b !important;
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(26, 118, 191, 0.18) !important;
        border: none !important;
    }

    body.blue-theme .modal-header,
    body.blue-theme .modal-body,
    body.blue-theme .modal-footer {
        background: transparent !important;
        color: #15395b !important;
    }

    body.blue-theme .form-control,
    body.blue-theme input,
    body.blue-theme textarea,
    body.blue-theme select {
        background: #fff !important;
        color: #15395b !important;
        border-color: #b6d8f7 !important;
    }

    body.blue-theme .progress {
        background: #eaf3fb !important;
    }

    body.blue-theme .progress-bar {
        background: var(--primary-color) !important;
        color: #fff !important;
        box-shadow: 0 0 8px 2px #1a76bf33;
    }

    /**Blue Theme**/


    body.light-theme .form-check-input {
        background-color: #d1d5db !important;
        border-color: #888 !important;
    }

    body.light-theme .form-check-input:checked {
        background-color: #222 !important;
        /* almost black */
        border-color: #222 !important;
    }

    body.green-theme .form-check-input {
        background-color: #c6e7d1 !important;
        border-color: #4e944f !important;
    }

    body.green-theme .form-check-input:checked {
        background-color: #22c55e !important;
        /* green */
        border-color: #1a3d1a !important;
    }

    body.blue-theme .form-check-input {
        background-color: #b6d8f7 !important;
        border-color: #1a76bf !important;
    }

    body.blue-theme .form-check-input:checked {
        background-color: #1a76bf !important;
        /* blue */
        border-color: #15395b !important;
    }



    body.green-theme .preview-card p {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
        padding: 4px 8px;
        border-radius: 4px;
        display: inline-block;
    }

    body.blue-theme .preview-card p {
        background: #1a76bf !important;
        color: #fff !important;
        padding: 4px 8px;
        border-radius: 4px;
        display: inline-block;
    }

    body.light-theme .preview-card p {
        background: #f7f7f7 !important;
        color: #222 !important;
        padding: 4px 8px;
        border-radius: 4px;
        display: inline-block;
    }



    /* Theme support for announcement view */

    /* DARK THEME */
    body.dark-theme .assetcorp-card,
    body.dark-theme .assetcorp-comment-section {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.18);
    }

    body.dark-theme .assetcorp-header,
    body.dark-theme .assetcorp-title,
    body.dark-theme .assetcorp-tags,
    body.dark-theme .assetcorp-content,
    body.dark-theme .assetcorp-footer {
        background: var(--dark-color) !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .assetcorp-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.10) !important;
        background: #181c23 !important;
    }

    body.dark-theme .assetcorp-tag {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .assetcorp-comment-bubble {
        background: #23272b !important;
        color: var(--light-color) !important;
    }

    body.dark-theme .assetcorp-comment-inputbar {
        background: #181c23 !important;
        border: 1px solid #23272b !important;
    }

    body.dark-theme .assetcorp-comment-input {
        background: #23272b !important;
        color: var(--light-color) !important;
        border: 1px solid #23272b !important;
    }

    body.dark-theme .assetcorp-comment-sendbtn {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.dark-theme .assetcorp-no-comments-title {
        color: var(--light-color) !important;
    }

    body.dark-theme .assetcorp-no-comments-desc {
        color: #888 !important;
    }

    body.dark-theme .assetcorp-comment-user {
        color: var(--light-color) !important;
    }

    body.dark-theme .assetcorp-comment-time,
    body.dark-theme .assetcorp-comment-action {
        color: #b0b3b8 !important;
    }

    body.dark-theme .assetcorp-comment-action:hover {
        color: #e74c3c !important;
    }

    body.dark-theme .assetcorp-avatar,
    body.dark-theme .assetcorp-comment-avatar {
        border: 2px solid #23272b !important;
    }

    body.dark-theme .assetcorp-image {
        background: #23272b !important;
    }

    body.dark-theme .assetcorp-comment-text {
        color: var(--light-color) !important;
    }

    /* LIGHT THEME */
    body.light-theme .assetcorp-card,
    body.light-theme .assetcorp-comment-section {
        background: #fff !important;
        color: #222 !important;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
    }

    body.light-theme .assetcorp-header,
    body.light-theme .assetcorp-title,
    body.light-theme .assetcorp-tags,
    body.light-theme .assetcorp-content,
    body.light-theme .assetcorp-footer {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .assetcorp-footer {
        border-top: 1px solid #eee !important;
        background: #fafbfc !important;
    }

    body.light-theme .assetcorp-tag {
        background: #e74c3c !important;
        color: #fff !important;
    }

    body.light-theme .assetcorp-comment-bubble {
        background: #fff !important;
        color: #222 !important;
    }

    body.light-theme .assetcorp-comment-inputbar {
        background: #f4f6fa !important;
        border: 1px solid #e4e6eb !important;
    }

    body.light-theme .assetcorp-comment-input {
        background: #fff !important;
        color: #222 !important;
        border: 1px solid #e4e6eb !important;
    }

    body.light-theme .assetcorp-comment-sendbtn {
        background: #e74c3c !important;
        color: #fff !important;
    }

    body.light-theme .assetcorp-no-comments-title {
        color: #222 !important;
    }

    body.light-theme .assetcorp-no-comments-desc {
        color: #b0b3b8 !important;
    }

    body.light-theme .assetcorp-comment-user {
        color: #1a76bf !important;
    }

    body.light-theme .assetcorp-comment-time,
    body.light-theme .assetcorp-comment-action {
        color: #b0b3b8 !important;
    }

    body.light-theme .assetcorp-comment-action:hover {
        color: #e74c3c !important;
    }

    body.light-theme .assetcorp-avatar,
    body.light-theme .assetcorp-comment-avatar {
        border: 2px solid #e4e6eb !important;
        background: #fff !important;
    }

    body.light-theme .assetcorp-image {
        background: #eee !important;
    }

    /* GREEN THEME */
    body.green-theme .assetcorp-card,
    body.green-theme .assetcorp-comment-section {
        background: #fff !important;
        color: #1a3d1a !important;
        box-shadow: 0 2px 8px rgba(60, 150, 100, 0.10);
    }

    body.green-theme .assetcorp-header,
    body.green-theme .assetcorp-title,
    body.green-theme .assetcorp-tags,
    body.green-theme .assetcorp-content,
    body.green-theme .assetcorp-footer {
        background: #fff !important;
        color: #1a3d1a !important;
    }

    body.green-theme .assetcorp-footer {
        border-top: 1px solid #b6e7c9 !important;
        background: #e6f9ed !important;
    }

    body.green-theme .assetcorp-tag {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .assetcorp-comment-bubble {
        background: #e6f9ed !important;
        color: #1a3d1a !important;
    }

    body.green-theme .assetcorp-comment-inputbar {
        background: #e6f9ed !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .assetcorp-comment-input {
        background: #fff !important;
        color: #1a3d1a !important;
        border: 1px solid #b6e7c9 !important;
    }

    body.green-theme .assetcorp-comment-sendbtn {
        background: var(--success-color) !important;
        color: #fff !important;
    }

    body.green-theme .assetcorp-no-comments-title {
        color: #1a3d1a !important;
    }

    body.green-theme .assetcorp-no-comments-desc {
        color: #4e944f !important;
    }

    body.green-theme .assetcorp-comment-user {
        color: var(--success-color) !important;
    }

    body.green-theme .assetcorp-comment-time,
    body.green-theme .assetcorp-comment-action {
        color: #4e944f !important;
    }

    body.green-theme .assetcorp-comment-action:hover {
        color: #ef4444 !important;
    }

    body.green-theme .assetcorp-avatar,
    body.green-theme .assetcorp-comment-avatar {
        border: 2px solid #b6e7c9 !important;
        background: #e6f9ed !important;
    }

    body.green-theme .assetcorp-image {
        background: #e6f9ed !important;
    }

    /* BLUE THEME */
    body.blue-theme .assetcorp-card,
    body.blue-theme .assetcorp-comment-section {
        background: #fff !important;
        color: #15395b !important;
        box-shadow: 0 2px 8px rgba(26, 118, 191, 0.10);
    }

    body.blue-theme .assetcorp-header,
    body.blue-theme .assetcorp-title,
    body.blue-theme .assetcorp-tags,
    body.blue-theme .assetcorp-content,
    body.blue-theme .assetcorp-footer {
        background: #fff !important;
        color: #15395b !important;
    }

    body.blue-theme .assetcorp-footer {
        border-top: 1px solid #b6d8f7 !important;
        background: #eaf3fb !important;
    }

    body.blue-theme .assetcorp-tag {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .assetcorp-comment-bubble {
        background: #eaf3fb !important;
        color: #15395b !important;
    }

    body.blue-theme .assetcorp-comment-inputbar {
        background: #eaf3fb !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .assetcorp-comment-input {
        background: #fff !important;
        color: #15395b !important;
        border: 1px solid #b6d8f7 !important;
    }

    body.blue-theme .assetcorp-comment-sendbtn {
        background: var(--primary-color) !important;
        color: #fff !important;
    }

    body.blue-theme .assetcorp-no-comments-title {
        color: #15395b !important;
    }

    body.blue-theme .assetcorp-no-comments-desc {
        color: #1a76bf !important;
    }

    body.blue-theme .assetcorp-comment-user {
        color: var(--primary-color) !important;
    }

    body.blue-theme .assetcorp-comment-time,
    body.blue-theme .assetcorp-comment-action {
        color: #1a76bf !important;
    }

    body.blue-theme .assetcorp-comment-action:hover {
        color: #ef4444 !important;
    }

    body.blue-theme .assetcorp-avatar,
    body.blue-theme .assetcorp-comment-avatar {
        border: 2px solid #b6d8f7 !important;
        background: #eaf3fb !important;
    }

    body.blue-theme .assetcorp-image {
        background: #eaf3fb !important;
    }






    .modal-content {
        border-radius: 18px !important;
        box-shadow: 0 8px 32px rgba(60, 72, 100, 0.18) !important;
        border: none !important;
        background: #fff !important;
        padding: 0;
    }

    .modal-header {
        border-bottom: none;
        background: transparent;
        padding: 1.5rem 1.5rem 0.5rem 1.5rem;
    }

    .modal-title {
        font-weight: 700;
        font-size: 1.25rem;
        color: #222;
    }

    .modal-body {
        padding: 0.5rem 1.5rem 1.5rem 1.5rem;
        color: #222;
        font-size: 1rem;
    }

    .modal-footer {
        border-top: none;
        background: transparent;
        padding: 1rem 1.5rem 1.5rem 1.5rem;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .dropdown-menu {
        z-index: 1080 !important;

        position: absolute !important;
    }

    .navbar,
    .toast,
    .navbar-main {
        z-index: 1040 !important;
    }

    .modal-footer .btn {
        min-width: 100px;
        font-weight: 600;
        border-radius: 8px;
    }

    @media (max-width: 576px) {
        .modal-content {
            border-radius: 10px !important;
            padding: 0;
        }

        .modal-header,
        .modal-body,
        .modal-footer {
            padding-left: 1rem;
            padding-right: 1rem;
        }
    }


    /* .tab-pane {
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
    } */

    #profileToastMsg {
        color: #222;
    }

    .nav-tabs {
        border-bottom: none;
        gap: 8px;
    }

    .nav-tabs .nav-link {
        border: none;
        border-radius: 10px 10px 0 0;
        background: #f7f7f7;
        color: #222;
        font-weight: 500;
        padding: 12px 28px;
        margin-bottom: -2px;
        transition: background 0.2s, color 0.2s;
    }

    .nav-tabs {
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07) !important;
        backdrop-filter: blur(8px) !important;
        -webkit-backdrop-filter: blur(8px) !important;
        border: 1px solid rgba(255, 255, 255, 0.18) !important;
        background: white;
        border-radius: 12px 12px 0 0;
        padding: 0.5rem 1rem 0 1rem;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
    }

    .nav-tabs .nav-link {
        border: none;
        color: #000;
        font-weight: 500;
        padding: 0.75rem 1rem;
        margin-right: 0.5rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .nav-tabs .nav-link.active {
        background: var(--primary-color);
        margin-bottom: .5rem;
        color: white;
        border: none;
    }

    .toast {
        box-shadow: 0 4px 24px rgba(60, 72, 100, 0.10);
        border: 1px solid #e0e7ef;
        padding: 0;
    }

    .toast .toast-progress {
        transition: width 3s linear;
    }





    .nav-link.active .icon,
    .nav-link.active .icon.icon-shape {
        background: var(--primary-color) !important;
        color: #fff !important;
        transition: background 0.2s;
    }

    .nav-link.active .icon i {
        color: #fff !important;
    }

    /* COMPREHENSIVE FIX FOR SIDEBAR ICON MOVEMENT DURING SCROLL */
    
    /* Remove all transforms and force static positioning */
    .sidenav .icon,
    .sidenav .icon.icon-shape,
    .sidenav .nav-link .icon,
    .sidenav .nav-link .icon.icon-shape,
    #sidenav-main .nav-link .icon,
    #sidenav-main .nav-link .icon.icon-shape,
    .sidenav.custom-sidenav .nav-link .icon,
    .sidenav.custom-sidenav .nav-link .icon.icon-shape {
        /* Remove all transforms */
        transform: none !important;
        -webkit-transform: none !important;
        -moz-transform: none !important;
        -ms-transform: none !important;
        
        /* Remove filters that can cause movement */
        filter: none !important;
        -webkit-filter: none !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        
        /* Force stable positioning */
        position: relative !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        
        /* Fixed dimensions */
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        min-height: 32px !important;
        
        /* Prevent GPU acceleration issues */
        will-change: auto !important;
        backface-visibility: visible !important;
        
        /* Smooth transitions only for safe properties */
        transition: background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease !important;
        
        /* Force layout containment */
        contain: layout !important;
        isolation: isolate !important;
        
        /* Prevent perspective issues */
        perspective: none !important;
        -webkit-perspective: none !important;
    }
    
    /* Remove shadows that might cause movement */
    .sidenav .icon.shadow,
    .sidenav .nav-link .icon.shadow {
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12) !important;
    }
    
    /* Force stable icon content */
    .sidenav .icon i,
    .sidenav .nav-link .icon i {
        transform: none !important;
        position: static !important;
        display: block !important;
    }
    
    /* Disable any CSS animations on icons during scroll */
    .sidenav .icon,
    .sidenav .nav-link .icon {
        animation: none !important;
        -webkit-animation: none !important;
    }
    
    /* Override Soft UI Dashboard default styles */
    .sidenav .icon.icon-shape.icon-sm {
        transform: none !important;
        position: relative !important;
        left: auto !important;
        top: auto !important;
        right: auto !important;
        bottom: auto !important;
    }
    
    /* Fix for Bootstrap collapse animation interference */
    .sidenav .collapsing .icon,
    .sidenav .collapse.show .icon {
        transform: none !important;
        position: relative !important;
    }
    
    /* Ensure sidebar container stability */
    .sidenav,
    .sidenav.custom-sidenav,
    #sidenav-main {
        transform: none !important;
        -webkit-transform: none !important;
        position: fixed !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        /* Smooth scrolling for better UX */
        scroll-behavior: smooth !important;
        /* Hardware acceleration for smooth scrolling */
        -webkit-overflow-scrolling: touch !important;
    }
    
    /* Prevent any nav-link movement */
    .sidenav .nav-link {
        transform: none !important;
        position: relative !important;
        display: flex !important;
        align-items: center !important;
    }
    
    /* Force static positioning for all sidebar text */
    .sidenav .nav-link-text {
        transform: none !important;
        position: static !important;
        flex: 1 !important;
    }

    /* HOVER-TRIGGERED SCROLLBAR FOR SIDENAV NAV ITEMS */
    
    /* Hide scrollbar by default */
    .navbar-nav.custom-navbar::-webkit-scrollbar {
        width: 0px !important;
        background-color: transparent !important;
        transition: width 0.3s ease !important;
    }
    
    .navbar-nav.custom-navbar {
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }
    
    /* Show scrollbar on sidenav hover */
    .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar,
    .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar,
    #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar {
        width: 6px !important;
        background-color: transparent !important;
    }
    
    .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-track,
    .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-track,
    #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-track {
        background: transparent !important;
        border-radius: 3px !important;
    }
    
    .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb {
        background-color: rgba(0, 0, 0, 0.2) !important;
        border-radius: 3px !important;
        transition: background-color 0.2s ease !important;
    }
    
    .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover {
        background-color: rgba(0, 0, 0, 0.3) !important;
    }
    
    /* Firefox hover support */
    .sidenav:hover .navbar-nav.custom-navbar,
    .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar,
    #sidenav-main:hover .navbar-nav.custom-navbar {
        scrollbar-width: thin !important;
        scrollbar-color: rgba(0, 0, 0, 0.2) transparent !important;
    }
    
    /* Theme-specific hover scrollbar colors */
    
    /* Dark theme */
    body.dark-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.dark-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.dark-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb {
        background-color: rgba(255, 255, 255, 0.2) !important;
    }
    
    body.dark-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.dark-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.dark-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover {
        background-color: rgba(255, 255, 255, 0.3) !important;
    }
    
    body.dark-theme .sidenav:hover .navbar-nav.custom-navbar,
    body.dark-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar,
    body.dark-theme #sidenav-main:hover .navbar-nav.custom-navbar {
        scrollbar-color: rgba(255, 255, 255, 0.2) transparent !important;
    }
    
    /* Green theme */
    body.green-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.green-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.green-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb {
        background-color: rgba(122, 195, 84, 0.3) !important;
    }
    
    body.green-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.green-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.green-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover {
        background-color: rgba(122, 195, 84, 0.5) !important;
    }
    
    body.green-theme .sidenav:hover .navbar-nav.custom-navbar,
    body.green-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar,
    body.green-theme #sidenav-main:hover .navbar-nav.custom-navbar {
        scrollbar-color: rgba(122, 195, 84, 0.3) transparent !important;
    }
    
    /* Blue theme */
    body.blue-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.blue-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb,
    body.blue-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb {
        background-color: rgba(26, 118, 191, 0.3) !important;
    }
    
    body.blue-theme .sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.blue-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover,
    body.blue-theme #sidenav-main:hover .navbar-nav.custom-navbar::-webkit-scrollbar-thumb:hover {
        background-color: rgba(26, 118, 191, 0.5) !important;
    }
    
    body.blue-theme .sidenav:hover .navbar-nav.custom-navbar,
    body.blue-theme .sidenav.custom-sidenav:hover .navbar-nav.custom-navbar,
    body.blue-theme #sidenav-main:hover .navbar-nav.custom-navbar {
        scrollbar-color: rgba(26, 118, 191, 0.3) transparent !important;
    }
    
    /* Keep sidenav container scrollbar hidden */
    .sidenav::-webkit-scrollbar,
    .sidenav.custom-sidenav::-webkit-scrollbar,
    #sidenav-main::-webkit-scrollbar {
        display: none !important;
    }
    
    .sidenav,
    .sidenav.custom-sidenav,
    #sidenav-main {
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }


    .search-box {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }

    .user-img-thumb {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 50%;
        border: 1px solid #eee;
    }





    #sidenav-collapse-main .nav .nav-item .nav-link:before,
    #sidenav-collapse-main .nav .nav-link:before,
    .nav .nav-item .nav-link:before,
    .nav .nav-link:before {
        display: none !important;
        content: none !important;
        background: none !important;
        width: 0 !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        position: static !important;
    }

    .no-users {
        text-align: center;
        padding: 3rem;
        color: #64748b;
    }

    .no-users i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }


    .hero {
        background: linear-gradient(90deg, #1a76bf 50%, #7ac354 100%);
        border-radius: 1rem;
        padding: 2.5rem 2rem 2rem 2rem;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
    }

    .hero::before {
        content: "";
        position: absolute;
        top: -40px;
        right: -40px;
        width: 160px;
        height: 160px;
        background: #e0e7ef;
        border-radius: 50%;
        z-index: 0;
    }

    .hero h2 {
        text-transform: capitalize;
        font-weight: 700;
        z-index: 1;
        position: relative;
    }

    .hero p {
        color: #fff;
        z-index: 1;
        position: relative;
    }



    .pagination {
        margin: 0;
        gap: 5px;
    }

    .pagination .page-item .page-link {
        border: 1px solid #dee2e6;
        color: #6c757d;
        background-color: #fff;
        padding: 8px 12px;
        border-radius: 6px;
        transition: all 0.2s ease;
        min-width: 40px;
        text-align: center;
        text-decoration: none;
    }

    .pagination .page-item .page-link:hover {
        background-color: #e9ecef;
        border-color: #adb5bd;
        color: #495057;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .pagination .page-item.active .page-link {
        background-color: #ff7300;
        border-color: #ff7300;
        color: #fff;
        font-weight: 600;
    }

    .pagination .page-item.disabled .page-link {
        background-color: #f8f9fa;
        border-color: #dee2e6;
        color: #6c757d;
        cursor: not-allowed;
        opacity: 0.6;
    }

    .pagination .page-item .page-link:focus {
        box-shadow: 0 0 0 0.2rem rgba(255, 115, 0, 0.25);
        outline: none;
    }

    .pagination .page-item:not(.disabled) .page-link:active {
        transform: translateY(0);
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    #profile-photo-wrapper {
        position: absolute;
        left: 50%;
        bottom: -50px;
        transform: translateX(-50%);
        width: 100px;
        height: 100px;
        background: #fff;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }

    .profile-photo-img {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #fff;
        display: block;
    }

    #profile-info-wrapper {
        margin-bottom: 1rem;
        text-align: center;
        width: 100%;
        position: relative;
        z-index: 2;
    }

    #profile-name {
        font-weight: bold;
        font-size: 1rem;
        color: #000;
        text-align: center;
        word-break: break-all;
    }

    #profile-email {
        font-size: 0.8rem;
        color: #575656FF;
        text-align: center;
        word-break: break-all;
    }

    .custom-sidenav {
        overflow-y: auto;
        max-height: 100vh;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    .custom-sidenav::-webkit-scrollbar {
        display: none;
    }

    .navbar-nav.custom-navbar {
        max-height: calc(100vh - 280px);
        overflow-y: auto;
        padding-right: 8px;
    }


    .sidenav .collapse.navbar-collapse {
        max-height: none !important;
        height: auto !important;
        overflow: visible !important;
    }

    .sidenav,
    .sidenav.custom-sidenav,
    .sidenav.navbar-vertical,
    .sidenav.navbar-expand-xs,
    .sidenav.border-radius-xl,
    .sidenav .navbar-collapse,
    #sidenav-main {
        border-radius: 0 !important;
    }



    #systemManagementMenu {
        transition: height 0.2s;
    }

    #systemManagementMenu.show {
        display: block !important;
    }

    #systemManagementMenu {
        display: none;
    }

    .nav-link-text {
        font-size: 0.7rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .toast {
        border: 1px solid #e0e7ef;
        background: #fff;
    }

    .badge-message-count {
        position: absolute;
        top: -6px;
        right: -6px;
        background: #f97316;
        color: #fff;
        font-size: 0.75em;
        font-weight: bold;
        padding: 2px 7px;
        border-radius: 12px;
        min-width: 22px;
        text-align: center;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.10);
        z-index: 2;
        border: 2px solid #fff;
        line-height: 1.2;
    }

    .square-btn {
        aspect-ratio: 1/1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        font-size: 0.95em;
        min-width: 0;
        min-height: 80px;
        white-space: normal;
    }

    .square-btn i {
        font-size: 1.5em;
        margin-bottom: 0.3em;
    }


    .company-banner {
        position: relative;
        background-size: cover;
        background-position: center;
        min-height: 160px;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        transition: min-height 0.2s;
    }


    #profile-photo-wrapper {
        position: absolute;
        left: 50%;
        bottom: -50px;
        transform: translateX(-50%);
        width: 100px;
        height: 100px;
        background: #fff;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
        transition: width 0.2s, height 0.2s, bottom 0.2s;
    }


    #profile-info-wrapper {
        margin-top: 3.5rem;
        margin-bottom: 1rem;
        text-align: center;
        width: 100%;
        position: relative;
        z-index: 2;
        transition: margin 0.2s;
    }

    #profile-name {
        font-weight: bold;
        font-size: 1rem;
        color: #000;
        text-align: center;
        word-break: break-all;
    }

    #profile-email {
        font-size: 0.8rem;
        color: #575656FF;
        text-align: center;
        word-break: break-all;
    }

    /* === PURE BODY – BASE TOKENS (opt‑in via body.pure-body) === */
    body.pure-body {
        --pure-bg: #ffffff;
        --pure-text: #222222;
        --pure-border: #e0e7ef;
        --pure-muted: #64748b;
    }

    /* Theme overrides */
    body.light-theme.pure-body {
        --pure-bg: #ffffff;
        --pure-text: #222222;
        --pure-border: #e0e7ef;
        --pure-muted: #64748b;
    }
    body.dark-theme.pure-body {
        --pure-bg: #000000;
        --pure-text: #ffffff;
        --pure-border: #111418;
        --pure-muted: #b0b3b8;
    }
    body.green-theme.pure-body {
        --pure-bg: #e6f9ed;
        --pure-text: #1a3d1a;
        --pure-border: #b6e7c9;
        --pure-muted: #4e944f;
    }
    body.blue-theme.pure-body {
        --pure-bg: #eaf3fb;
        --pure-text: #15395b;
        --pure-border: #b6d8f7;
        --pure-muted: #1a76bf;
    }

    /* === PURE BODY – SURFACES === */
    body.pure-body,
    body.pure-body .main-content {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
    }
    body.pure-body .card,
    body.pure-body .navbar,
    body.pure-body .modal-content,
    body.pure-body .sidenav,
    body.pure-body .bg-white,
    body.pure-body .dropdown-menu,
    body.pure-body .toast,
    body.pure-body .tab-content {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
        border: 1px solid var(--pure-border) !important;
        box-shadow: none !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
    }
    body.pure-body .sidenav { border-right: 1px solid var(--pure-border) !important; }

    /* Tables & forms */
    body.pure-body .table,
    body.pure-body .table th,
    body.pure-body .table td {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
        border-color: var(--pure-border) !important;
    }
    body.pure-body .form-control,
    body.pure-body input,
    body.pure-body select,
    body.pure-body textarea {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
        border-color: var(--pure-border) !important;
    }

    /* Tabs */
    body.pure-body .nav-tabs {
        background: var(--pure-bg) !important;
        border: 1px solid var(--pure-border) !important;
        box-shadow: none !important;
    }
    body.pure-body .nav-tabs .nav-link {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
        border: none !important;
    }
    body.pure-body .nav-tabs .nav-link.active {
        background: var(--pure-border) !important;
        color: var(--pure-text) !important;
    }

    /* Breadcrumbs */
    body.pure-body .breadcrumb { background: transparent !important; }
    body.pure-body .breadcrumb .breadcrumb-item,
    body.pure-body .breadcrumb .breadcrumb-item a {
        color: var(--pure-muted) !important;
    }

    /* FullCalendar (Scheduling) */
    body.pure-body #calendar,
    body.pure-body .fc {
        background: var(--pure-bg) !important;
        color: var(--pure-text) !important;
        border: 1px solid var(--pure-border) !important;
    }
    body.pure-body .fc .fc-button,
    body.pure-body .fc .fc-button-primary {
        background: var(--pure-border) !important;
        border-color: var(--pure-border) !important;
        color: var(--pure-text) !important;
    }
    body.pure-body .fc .fc-daygrid-day,
    body.pure-body .fc .fc-daygrid-day-bg,
    body.pure-body .fc .fc-daygrid-day-frame {
        background: var(--pure-bg) !important;
    }
    body.pure-body .fc .fc-day-today {
        background: var(--pure-border) !important;
    }

    /* Keep brand buttons/colors as-is; pure layer only flattens surfaces */
</style>

<script>
    function showAccountingModal(e) {
        e.preventDefault();
        var modal = new bootstrap.Modal(document.getElementById('accountingViewModal'));
        modal.show();
    }

    function showSafetyModal(e) {
        e.preventDefault();
        var modal = new bootstrap.Modal(document.getElementById('safetyViewModal'));
        modal.show();
    }

    function showDispatchModal(e) {
        e.preventDefault();
        var modal = new bootstrap.Modal(document.getElementById('dispatchViewModal'));
        modal.show(); q
    }

    fetch('/projectasset/pages/admin/api/session_info.php')
        .then(res => res.json())
        .then(data => {
            const wrapper = document.getElementById('profile-photo-wrapper');
            let imgHtml = '';
            if (data.status === 'success' && data.admin) {
                if (data.admin.profile_photo) {
                    imgHtml = `<img src="/projectasset/uploads/profile_photos/${data.admin.profile_photo}" alt="Profile Photo" class="profile-photo-img">`;
                } else {
                    imgHtml = `<div class="profile-photo-placeholder d-flex align-items-center justify-content-center">
      <i class="fas fa-user fa-2x text-secondary"></i>
    </div>`;
                }
                document.getElementById('profile-name').textContent = data.admin.name || '';
                document.getElementById('profile-email').textContent = data.admin.email || '';
            } else {
                imgHtml = `<div class="profile-photo-placeholder d-flex align-items-center justify-content-center">
    <i class="fas fa-user fa-2x text-secondary"></i>
  </div>`;
                document.getElementById('profile-name').textContent = '';
                document.getElementById('profile-email').textContent = '';
            }
            wrapper.innerHTML = imgHtml;
        })
        .catch(() => {
            document.getElementById('profile-name').textContent = 'Error';
            document.getElementById('profile-email').textContent = '';
            document.getElementById('profile-img-wrapper').innerHTML = `
        <div class="profile-img d-flex align-items-center justify-content-center bg-secondary" style="width:100%;height:100%;">
          <i class="fas fa-user fa-2x text-white"></i>
        </div>
        <span class="profile-status-indicator offline"></span>
      `;
        });

    // Sidebar overlay and close logic
    document.addEventListener('DOMContentLoaded ', function () {
        var sidebar = document.getElementById('sidenav - main ');
        var collapse = document.getElementById('sidenav - collapse - main ');
        var closeBtn = sidebar.querySelector('.sidebar - close - btn ');
        var toggler = sidebar.querySelector('.navbar - toggler ');

        function showOverlay() {
            // overlay.style.display = 'block'; // Removed overlay
            // closeBtn.style.display = 'block'; // Removed overlay
            setTimeout(() => {
                // overlay.classList.add('active'); // Removed overlay
                sidebar.classList.add('sidebar-open');
            }, 10);
        }

        function hideOverlay() {
            // overlay.classList.remove('active'); // Removed overlay
            sidebar.classList.remove('sidebar-open');
            // closeBtn.style.display = 'none'; // Removed overlay
            setTimeout(() => {
                // overlay.style.display = 'none'; // Removed overlay
            }, 300);
        }

        // Only trigger overlay logic for the main sidebar collapse, not nested ones
        collapse.addEventListener('show.bs.collapse', function (e) {
            if (e.target === collapse) showOverlay();
        });
        collapse.addEventListener('hide.bs.collapse', function (e) {
            if (e.target === collapse) hideOverlay();
        });

        // Clicking overlay closes sidebar
        // overlay.addEventListener('click', function () { // Removed overlay
        //   var bsCollapse = bootstrap.Collapse.getInstance(collapse);
        //   if (bsCollapse) bsCollapse.hide();
        // });

        // Close button closes sidebar
        closeBtn.addEventListener('click', function () {
            var bsCollapse = bootstrap.Collapse.getInstance(collapse);
            if (bsCollapse) bsCollapse.hide();
        });
    });
</script>

<?php

if (!function_exists('formatDateTime')) {
    function formatDateTime($dt)
    {
        return date('M d, Y h:i A', strtotime($dt)); // 12-hour format with AM/PM
    }
}
?>