<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('userlogs-admin', 'view')) {
    header("Location: forbidden.view.php");
    exit();
}

if (!isset($pdo)) {
    $pdo = $conn;
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch user info (with user_type)
$userStmt = $conn->prepare("SELECT name, profile_photo, user_type FROM tbluser WHERE id = ?");
$userStmt->execute([$user_id]);
$userInfo = $userStmt->fetch(PDO::FETCH_ASSOC);

// Determine profile photo path
$profilePhoto = '../../media/asset-corp.png';
if (!empty($userInfo['profile_photo']) && file_exists(__DIR__ . '/../../uploads/profile_photos/' . $userInfo['profile_photo'])) {
    $profilePhoto = '../../uploads/profile_photos/' . htmlspecialchars($userInfo['profile_photo']);
}
$userName = !empty($userInfo['name']) ? htmlspecialchars($userInfo['name']) : 'Unknown User';
$userType = !empty($userInfo['user_type']) ? htmlspecialchars($userInfo['user_type']) : 'User';

// Fetch all logs for the user
$logStmt = $conn->prepare("
    SELECT l.action, l.status, l.timestamp, s.login_time, s.logout_time, s.session_duration
    FROM tbluser_session_logs l
    JOIN tbluser_sessions s ON l.session_id = s.id
    WHERE s.user_id = ?
    ORDER BY l.timestamp DESC
");
$logStmt->execute([$user_id]);
$allLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

// Filter logs to only today's date
$today = date('Y-m-d');
$logs = array_filter($allLogs, function ($log) use ($today) {
    return strpos($log['timestamp'], $today) === 0;
});
$logs = array_values($logs); // reindex for JS and PHP

function formatDuration($seconds)
{
    if (!$seconds)
        return 'N/A';
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    $s = $seconds % 60;
    if ($h)
        return "{$h}h {$m}m";
    if ($m)
        return "{$m}m";
    return "{$s}s";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>User Session Timeline</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .user-img-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid #eee;
        }

        .user-profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .user-profile-header .user-img-thumb {
            width: 60px;
            height: 60px;
            margin-right: 1rem;
        }

        .user-profile-header .user-name {
            font-size: 1.3rem;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 0.35em 0.7em;
            font-size: 0.85em;
            font-weight: 600;
            color: #fff;
            background-color: #2196f3;
            border-radius: 0.5em;
            margin-left: 0.5em;
            vertical-align: middle;
        }

        .bg-primary {
            background-color: #2196f3 !important;
        }

        .timeline {
            position: relative;
            margin: 2rem 0 2rem 2rem;
            padding-left: 2rem;
            overflow: visible;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #e0e0e0;
        }

        .timeline-event {
            position: relative;
            margin-bottom: 2rem;
        }

        .timeline-dot {
            position: absolute;
            left: -2.5rem;
            top: 0.8rem;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #2196f3;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #e0e0e0;
        }

        .timeline-dot.active {
            background: #4caf50;
        }

        .timeline-dot.inactive {
            background: #f44336;
        }

        .timeline-dot.other {
            background: #757575;
        }

        .timeline-time {
            color: #888;
            font-size: 0.95em;
            margin-bottom: 0.2em;
        }

        .timeline-desc {
            font-size: 1em;
        }

        .timeline-view-more {
            margin-top: 1.5rem;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">

            <div class="card mb-4">
                <div class="card-header pb-0">
                    <div class="user-profile-header">
                        <img src="<?= $profilePhoto ?>" class="user-img-thumb" alt="User Photo">
                        <span class="user-name"><?= $userName ?></span>
                        <span class="badge bg-primary"><?= $userType ?></span>
                    </div>
                    <h6>User Session Timeline</h6>
                    <p class="text-sm mb-0">
                        Session activities for this user <strong>today</strong>, shown as a timeline.
                    </p>
                </div>
                <div class="card-body">
                    <div class="timeline" id="timeline-list">
                        <?php
                        if (!$logs) {
                            echo '<div class="timeline-event"><span class="timeline-time">No session history found for today.</span></div>';
                        } else {
                            // Only render the first 3, the rest will be handled by JS
                            foreach ($logs as $i => $log) {
                                if ($i >= 3)
                                    break;
                                $login = $log['login_time'] ? date('M d, Y h:i A', strtotime($log['login_time'])) : 'N/A';
                                $logout = $log['logout_time'] ? date('M d, Y h:i A', strtotime($log['logout_time'])) : 'N/A';
                                $duration = formatDuration($log['session_duration']);
                                $status = $log['status'];
                                $action = ucfirst($log['action']);
                                $dotClass = $status === 'active' ? 'active' : ($status === 'inactive' ? 'inactive' : 'other');
                                ?>
                                <div class="timeline-event">
                                    <span class="timeline-dot <?= $dotClass ?>"></span>
                                    <?php if (strtolower($action) === 'login'): ?>
                                        <div class="timeline-time">Login at
                                            <?= date('M d, Y h:i A', strtotime($log['timestamp'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="timeline-time">Logout at <?= $logout ?></div>
                                    <?php endif; ?>
                                    <div class="timeline-desc"><strong>Status:</strong> <?= ucfirst($status) ?>
                                        <?php if (strtolower($action) === 'logout'): ?>
                                            | <strong>Duration:</strong> <?= $duration ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php
                            }
                        }
                        ?>
                    </div>
                    <?php if (count($logs) > 3): ?>
                        <div class="timeline-view-more">
                            <button id="viewMoreBtn" class="btn btn-outline btn-sm">View More</button>
                        </div>
                    <?php endif; ?>
                    <a href="session_logs.view.php" class="btn btn-secondary mt-3">Back</a>
                </div>
            </div>
        </div>
    </main>
    <script>
        // All logs as JSON for JS rendering
        const allLogs = <?= json_encode($logs) ?>;
        const timelineList = document.getElementById('timeline-list');
        let shown = 3;

        function formatDuration(seconds) {
            if (!seconds) return 'N/A';
            let h = Math.floor(seconds / 3600);
            let m = Math.floor((seconds % 3600) / 60);
            let s = seconds % 60;
            if (h) return `${h}h ${m}m`;
            if (m) return `${m}m`;
            return `${s}s`;
        }

        function renderTimeline(logs, from, to) {
            let html = '';
            for (let i = from; i < to && i < logs.length; i++) {
                const log = logs[i];
                const login = log.login_time ? new Date(log.login_time).toLocaleString() : 'N/A';
                const logout = log.logout_time ? new Date(log.logout_time).toLocaleString() : 'N/A';
                const duration = formatDuration(log.session_duration);
                const status = log.status;
                const action = log.action.charAt(0).toUpperCase() + log.action.slice(1);
                const dotClass = status === 'active' ? 'active' : (status === 'inactive' ? 'inactive' : 'other');
                html += `<div class="timeline-event">
                    <span class="timeline-dot ${dotClass}"></span>`;
                if (action.toLowerCase() === 'login') {
                    html += `<div class="timeline-time">Login at ${new Date(log.timestamp).toLocaleString()}</div>`;
                } else {
                    html += `<div class="timeline-time">Logout at ${logout}</div>`;
                }
                html += `<div class="timeline-desc"><strong>Status:</strong> ${status.charAt(0).toUpperCase() + status.slice(1)}`;
                if (action.toLowerCase() === 'logout') {
                    html += ` | <strong>Duration:</strong> ${duration}`;
                }
                html += `</div></div>`;
            }
            return html;
        }

        document.addEventListener('DOMContentLoaded', function () {
            const viewMoreBtn = document.getElementById('viewMoreBtn');
            if (viewMoreBtn) {
                viewMoreBtn.addEventListener('click', function () {
                    const next = shown + 3;
                    timelineList.innerHTML += renderTimeline(allLogs, shown, next);
                    shown = next;
                    if (shown >= allLogs.length) {
                        viewMoreBtn.style.display = 'none';
                    }
                });
            }
        });
    </script>
    </body>

</html>