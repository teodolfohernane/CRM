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

if (!has_access('active_users')) {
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

if (!$user) {
    echo "<div style='padding:2rem;color:red;font-weight:bold;'>User not found.</div>";
    exit();
}

$logStmt = $conn->prepare("
    SELECT log_action, log_description, log_module, log_time
    FROM tbl_user_logs
    WHERE user_id = ?
    ORDER BY log_time DESC
");
$logStmt->execute([$user_id]);
$logs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

$moduleCounts = [];
foreach ($logs as $log) {
    $mod = $log['log_module'] ?: 'Other';
    if (!isset($moduleCounts[$mod]))
        $moduleCounts[$mod] = 0;
    $moduleCounts[$mod]++;
}
arsort($moduleCounts);

function formatDateTime($dt)
{
    return date('M d, Y h:i A', strtotime($dt));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <title>User Activity Timeline</title>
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

        .timeline-time {
            color: #888;
            font-size: 0.95em;
            margin-bottom: 0.2em;
        }

        .timeline-desc {
            font-size: 1em;
        }

        .timeline-view-more {
            display: flex;
            justify-content: center;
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
                    <h3 class="mb-0"><?= htmlspecialchars($user['name']) ?> - Activity Timeline</h3>
                </div>
            </div>
            <div class="row mb-4">
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>User Activity Timeline</h6>
                            <p class="text-sm mb-0">All activity logs for this user, shown as a timeline.</p>
                        </div>
                        <div class="card-body">
                            <div class="timeline" id="timeline-list">
                                <?php
                                if (!$logs) {
                                    echo '<div class="timeline-event"><span class="timeline-time">No activity found.</span></div>';
                                } else {
                                    foreach ($logs as $i => $log) {
                                        if ($i >= 3)
                                            break;
                                        echo '<div class="timeline-event">';
                                        echo "<span class='timeline-dot'></span>";
                                        echo "<div class='timeline-time'>" . formatDateTime($log['log_time']) . "</div>";
                                        echo "<div class='timeline-desc'><strong>" . htmlspecialchars($log['log_action']) . "</strong> in <em>" . htmlspecialchars($log['log_module']) . "</em><br>";
                                        echo htmlspecialchars($log['log_description']);
                                        echo "</div>";
                                        echo '</div>';
                                    }
                                }
                                ?>
                            </div>
                            <?php if (count($logs) > 3): ?>
                                <div class="timeline-view-more">
                                    <button id="viewMoreBtn" class="btn btn-outline-primary btn-sm">View More</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>Activity Analytics</h6>
                            <p class="text-sm mb-0">Modules with most activity (bar chart)</p>
                        </div>
                        <div class="card-body">
                            <canvas id="moduleChart" height="220"></canvas>
                            <script>
                                const ctx = document.getElementById('moduleChart').getContext('2d');
                                const moduleChart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: <?= json_encode(array_keys($moduleCounts)) ?>,
                                        datasets: [{
                                            label: 'Activity Count',
                                            data: <?= json_encode(array_values($moduleCounts)) ?>,
                                            backgroundColor: [
                                                'rgba(54, 162, 235, 0.7)',
                                                'rgba(255, 99, 132, 0.7)',
                                                'rgba(255, 206, 86, 0.7)',
                                                'rgba(75, 192, 192, 0.7)',
                                                'rgba(153, 102, 255, 0.7)',
                                                'rgba(255, 159, 64, 0.7)',
                                                'rgba(100, 181, 246, 0.7)'
                                            ]
                                        }]
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        plugins: {
                                            legend: { display: false }
                                        },
                                        scales: {
                                            x: { beginAtZero: true }
                                        }
                                    }
                                });
                            </script>
                        </div>
                    </div>
                </div>
            </div>
            <a href="user_logs.view.php" class="btn btn-secondary mt-3">Back to User Logs</a>
        </div>
    </main>
    <script>
        // All logs as JSON for JS rendering
        const allLogs = <?= json_encode($logs) ?>;
        const timelineList = document.getElementById('timeline-list');
        let shown = 3;

        function formatDateTime(dt) {
            const d = new Date(dt);
            return d.toLocaleString();
        }

        function renderTimeline(logs, from, to) {
            let html = '';
            for (let i = from; i < to && i < logs.length; i++) {
                const log = logs[i];
                html += `<div class="timeline-event">
                    <span class="timeline-dot"></span>
                    <div class="timeline-time">${formatDateTime(log.log_time)}</div>
                    <div class="timeline-desc"><strong>${log.log_action}</strong> in <em>${log.log_module}</em><br>
                    ${log.log_description ? escapeHtml(log.log_description) : ''}
                    </div>
                </div>`;
            }
            return html;
        }

        // Simple HTML escape for log descriptions
        function escapeHtml(text) {
            if (!text) return '';
            return text.replace(/[&<>"']/g, function (m) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                })[m];
            });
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