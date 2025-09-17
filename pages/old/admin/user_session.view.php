<?php

session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('user_logs')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$user_id) {
    echo "Invalid user.";
    exit();
}

$stmt = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$logStmt = $conn->prepare("
    SELECT l.action, l.status, l.timestamp, s.login_time, s.logout_time, s.session_duration
    FROM tbluser_session_logs l
    JOIN tbluser_sessions s ON l.session_id = s.id
    WHERE s.user_id = ?
    ORDER BY l.timestamp DESC
");
$logStmt->execute([$user_id]);
$logs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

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
            left: -2.6rem;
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
            <div class="row mb-4">
                <div class="col-12 d-flex align-items-center">
                    <img src="<?= $user['profile_photo'] ?: '../../media/asset-corp.png' ?>" class="user-img-thumb me-3"
                        alt="User">
                    <h3 class="mb-0"><?= htmlspecialchars($user['name']) ?> - Session Timeline</h3>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <h6>User Session Timeline</h6>
                    <p class="text-sm mb-0">
                        All session activities for this user, shown as a timeline.
                    </p>
                </div>
                <div class="card-body">
                    <div class="timeline" id="timeline-list">
                        <?php
                        if (!$logs) {
                            echo '<div class="timeline-event"><span class="timeline-time">No session history found.</span></div>';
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
                                        <div class="timeline-time">Logout at <?= $logout ?> (<?= $action ?> at
                                            <?= date('M d, Y h:i A', strtotime($log['timestamp'])) ?>)
                                        </div>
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
                    <a href="availability.view.php" class="btn btn-secondary mt-3">Back to Active Users</a>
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
                    html += `<div class="timeline-time">Logout at ${logout} (${action} at ${new Date(log.timestamp).toLocaleString()})</div>`;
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