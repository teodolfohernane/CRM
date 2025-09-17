<?php
require_once '../../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/theme-config.php';

try {
    $hof_query = "SELECT h.id, h.user_id, h.title, h.card_bg_color, h.avatar_border, h.badge_name, h.badge_color, h.created_at, u.name as user_name, u.user_type FROM tbl_hof h LEFT JOIN tbluser u ON h.user_id = u.id ORDER BY h.created_at DESC";
    $hof_stmt = $conn->prepare($hof_query);
    $hof_stmt->execute();
    $hof_entries = $hof_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Hall of Fame database error: " . $e->getMessage());
    $hof_entries = [];
}

$driver_id = $_SESSION['driver_id'];
$driver_name = $_SESSION['driver_name'] ?? 'Driver';
$current_content_theme = $themes['content'][$_SESSION['content_theme']];

// Include sidebar after all potential redirects
require_once '../includes/sidebar.php';
?>

<?php include_once '../includes/quote_of_the_day.php'; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hall of Fame - Driver Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --neon-primary: #00f3ff;
            --neon-secondary: #9d00ff;
            --dark-bg: #0a0a1f;
            --card-bg: rgba(16, 16, 40, 0.6);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --neon-blue: var(--neon-primary);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            background: var(--dark-bg);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: var(--dark-bg);
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 0 20px var(--neon-blue);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h1 i {
            color: var(--neon-blue);
            font-size: 2rem;
        }

        .hof-container {
            display: grid;
            grid-template-columns: 1fr 3fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .hof-sidebar {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hof-sidebar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .hof-sidebar:hover::before {
            opacity: 1;
        }

        .hof-logo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            background: var(--glass-bg);
            margin-bottom: 1.5rem;
            border: 2px solid var(--neon-blue);
            box-shadow: 0 0 20px rgba(0, 243, 255, 0.3);
            position: relative;
            z-index: 1;
        }

        .hof-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--neon-blue);
            letter-spacing: 2px;
            text-shadow: 0 0 15px var(--neon-blue);
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .hof-subtitle {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--neon-secondary);
            letter-spacing: 1px;
            text-shadow: 0 0 10px var(--neon-secondary);
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 1;
        }

        .hof-desc {
            color: #cbd5e0;
            font-size: 1rem;
            line-height: 1.6;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .hof-main {
            display: flex;
            flex-direction: column;
        }

        .hof-header {
            font-size: 2.2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 2rem;
            text-shadow: 0 0 15px var(--neon-blue);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .hof-header i {
            color: var(--neon-blue);
        }

        .hof-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .hof-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .hof-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.05), rgba(157, 0, 255, 0.05));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .hof-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 243, 255, 0.2);
        }

        .hof-card:hover::before {
            opacity: 1;
        }

        .hof-badge-img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            margin-bottom: 1.5rem;
            border-radius: 50%;
            border: 3px solid var(--neon-blue);
            box-shadow: 0 0 20px rgba(0, 243, 255, 0.3);
            background: var(--glass-bg);
            position: relative;
            z-index: 1;
        }

        .hof-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
            position: relative;
            z-index: 1;
        }

        .hof-dept {
            font-size: 1.1rem;
            color: var(--neon-blue);
            margin-bottom: 1rem;
            font-weight: 600;
            position: relative;
            z-index: 1;
        }

        .hof-badge {
            display: inline-block;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            color: #fff;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-secondary));
            box-shadow: 0 4px 15px rgba(0, 243, 255, 0.3);
            font-style: italic;
            position: relative;
            z-index: 1;
        }

        .no-data {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 4rem 2rem;
            text-align: center;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            grid-column: 1 / -1;
        }

        .no-data i {
            font-size: 4rem;
            color: var(--neon-blue);
            margin-bottom: 1.5rem;
            text-shadow: 0 0 20px var(--neon-blue);
        }

        .no-data h3 {
            color: #fff;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .no-data p {
            color: #a0aec0;
            font-size: 1.1rem;
        }

        @media (max-width: 1200px) {
            .hof-container {
                grid-template-columns: 1fr;
            }

            .hof-sidebar {
                order: 2;
            }

            .hof-main {
                order: 1;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 80px;
                padding: 1rem;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .hof-title {
                font-size: 2rem;
            }

            .hof-subtitle {
                font-size: 1.5rem;
            }

            .hof-cards-grid {
                grid-template-columns: 1fr;
            }

            .hof-card {
                padding: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1>
                <i class="fas fa-trophy"></i>
                Hall of Fame
            </h1>
        </div>

        <div class="hof-container">
            <div class="hof-sidebar">
                <img src="../../../media/assetlogo.jpg" alt="AssetCorp Logo" class="hof-logo">
                <div class="hof-title">ASSETCORP</div>
                <div class="hof-subtitle">HALL OF FAME</div>
                <div class="hof-desc">
                    The AssetCorp Hall of Fame recognizes individuals who have made outstanding contributions to our company. Hall of Fame members are selected for their excellence, dedication, and positive impact on our organization and community.
                </div>
            </div>

            <div class="hof-main">
                <div class="hof-header">
                    <i class="fas fa-crown"></i>
                    Hall of Fame
                </div>

                <div class="hof-cards-grid">
                    <?php if (empty($hof_entries)): ?>
                        <div class="no-data">
                            <i class="fas fa-trophy"></i>
                            <h3>No Achievements Yet</h3>
                            <p>No hall of fame entries have been added yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($hof_entries as $entry): ?>
                            <div class="hof-card">
                                <img src="../../../media/assetlogo.jpg" alt="Badge" class="hof-badge-img">
                                <div class="hof-name"><?= htmlspecialchars($entry['user_name'] ?? 'N/A') ?></div>
                                <div class="hof-dept"><?= htmlspecialchars($entry['user_type'] ?? 'N/A') ?></div>
                                <?php if ($entry['badge_name']): ?>
                                    <div class="hof-badge">
                                        "<?= htmlspecialchars($entry['badge_name']) ?>"
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Message Notification System -->
    <div id="messageNotification" class="message-notification" style="display: none;">
        <div class="notification-content">
            <i class="fas fa-envelope"></i>
            <span id="notificationText">You have <span id="unreadCount">0</span> new message(s)</span>
            <div class="notification-actions">
                <button onclick="viewMessages()" class="btn-view">View Messages</button>
                <button onclick="dismissNotification()" class="btn-dismiss">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <style>
        .message-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--neon-blue), var(--neon-secondary));
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            max-width: 350px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideInRight 0.5s ease-out;
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-content i {
            font-size: 1.2rem;
            color: #fff;
        }

        .notification-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }

        .btn-view {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-view:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        .btn-dismiss {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 6px 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-dismiss:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .message-notification.hide {
            animation: slideOutRight 0.5s ease-in forwards;
        }
    </style>

    <script>
        let notificationTimeout;
        let checkInterval;

        function checkNewMessages() {
            fetch('../ajax/check_new_messages.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=check_unread_count'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.unread_count > 0) {
                        showNotification(data.unread_count);
                    }
                })
                .catch(error => {
                    console.error('Error checking messages:', error);
                });
        }

        function showNotification(count) {
            const notification = document.getElementById('messageNotification');
            const unreadCount = document.getElementById('unreadCount');
            const notificationText = document.getElementById('notificationText');

            unreadCount.textContent = count;
            notificationText.textContent = `You have ${count} new message${count > 1 ? 's' : ''}`;

            notification.style.display = 'block';
            notification.classList.remove('hide');

            // Auto-hide after 10 seconds
            clearTimeout(notificationTimeout);
            notificationTimeout = setTimeout(() => {
                dismissNotification();
            }, 10000);
        }

        function dismissNotification() {
            const notification = document.getElementById('messageNotification');
            notification.classList.add('hide');
            setTimeout(() => {
                notification.style.display = 'none';
                notification.classList.remove('hide');
            }, 500);
        }

        function viewMessages() {
            window.location.href = 'messages.php';
        }

        // Start checking for new messages every 30 seconds
        document.addEventListener('DOMContentLoaded', function() {
            checkNewMessages();
            checkInterval = setInterval(checkNewMessages, 30000);
        });

        // Clean up interval when page unloads
        window.addEventListener('beforeunload', function() {
            if (checkInterval) {
                clearInterval(checkInterval);
            }
        });
    </script>
</body>

</html>

