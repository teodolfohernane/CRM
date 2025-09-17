<?php
session_start();
require_once '../../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';

if (!isset($_SESSION['driver_id'])) {
    header('Location: ../../sign-in.php');
    exit();
}
$driver_id = $_SESSION['driver_id'];

$stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'driver' LIMIT 1");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);

// Profile update logic
$profile_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($name) || empty($email)) {
        $profile_msg = '<div class="alert alert-danger">Name and Email are required.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profile_msg = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    } else {
        // Check if email already exists for another user
        $check_email = $conn->prepare("SELECT id FROM tbluser WHERE email = ? AND id != ?");
        $check_email->execute([$email, $driver_id]);
        if ($check_email->fetch()) {
            $profile_msg = '<div class="alert alert-danger">Email address already exists.</div>';
        } else {
            $update = $conn->prepare("UPDATE tbluser SET name = ?, email = ? WHERE id = ?");
            if ($update->execute([$name, $email, $driver_id])) {
                $profile_msg = '<div class="alert alert-success">Profile updated successfully.</div>';
                // Update $driver for immediate display
                $driver['name'] = $name;
                $driver['email'] = $email;
            } else {
                $profile_msg = '<div class="alert alert-danger">Failed to update profile. Please try again.</div>';
            }
        }
    }
}

$profile_photo = '../../../media/assetlogo.jpg';
if (!empty($driver['profile_photo'])) {
    $profile_photo = '../../../' . htmlspecialchars($driver['profile_photo']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            <?php echo generateThemeCSS($current_content_theme, ''); ?>
        }
        body {
            background: var(--dark-bg);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin-left: 280px;
            color: #fff;
            position: relative;
            overflow-x: hidden;
        }
        .main-content {
            padding: 2rem;
        }
        .hero-header {
            background: rgba(255,255,255,0.07);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44,62,80,0.10);
            padding: 2rem 2rem 1.5rem 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #fff;
        }
        .hero-welcome {
            font-size: 1.1rem;
            color: #a0aec0;
            font-weight: 500;
        }
        .profile-container {
            max-width: 540px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 1.5rem;
            box-shadow: 0 2px 16px rgba(0,0,0,0.08);
            padding: 2.5rem 2rem;
            color: #fff;
            border: 1px solid var(--glass-border);
        }
        .profile-photo {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #00f3ff33;
            margin-bottom: 1.5rem;
        }
        .profile-title {
            font-size: 2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.5rem;
        }
        .profile-label {
            font-weight: 600;
            color: #a0aec0;
        }
        .profile-value {
            color: #fff;
        }
        .profile-section {
            margin-bottom: 1.2em;
        }
        .edit-profile-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #fff;
            margin-top: 2rem;
            margin-bottom: 1rem;
        }
        .form-control {
            background: rgba(255,255,255,0.1);
            border: 1px solid var(--glass-border);
            color: #fff;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.15);
            border-color: var(--neon-primary);
            color: #fff;
            box-shadow: 0 0 0 0.2rem rgba(0,243,255,0.25);
        }
        .form-control::placeholder {
            color: #a0aec0;
        }
        .btn-edit {
            background: var(--neon-primary);
            border: none;
            color: #000;
            font-weight: 600;
        }
        .btn-edit:hover {
            background: #00d4e0;
            color: #000;
        }
        @media (max-width: 900px) {
            body { margin-left: 0; }
            .main-content { padding: 1rem; }
        }
    </style>
</head>
<body>
<div class="main-content">
    <div class="hero-header d-flex align-items-center mb-4">
        <i class="fas fa-user-circle fa-3x" style="color:var(--neon-primary);"></i>
        <div>
            <div class="hero-title">Driver Profile</div>
            <div class="hero-welcome">View your personal information.</div>
        </div>
    </div>
    <div class="profile-container text-center">
        <img src="<?php echo $profile_photo; ?>" alt="Profile Photo" class="profile-photo mb-3">
        <div class="profile-title mb-2"><?php echo htmlspecialchars($driver['name'] ?? ''); ?></div>
        <div class="mb-4 text-muted" style="color:#a0aec0!important;">Driver Profile</div>
        
        <div class="profile-section">
            <span class="profile-label"><i class="fas fa-user"></i> Name:</span>
            <span class="profile-value ms-2"><?php echo htmlspecialchars($driver['name'] ?? ''); ?></span>
        </div>
        <div class="profile-section">
            <span class="profile-label"><i class="fas fa-user-tag"></i> User Type:</span>
            <span class="profile-value ms-2"><?php echo htmlspecialchars($driver['user_type'] ?? ''); ?></span>
        </div>
        <div class="profile-section">
            <span class="profile-label"><i class="fas fa-calendar-alt"></i> Birthday:</span>
            <span class="profile-value ms-2"><?php echo htmlspecialchars($driver['birthdate'] ?? 'Not set'); ?></span>
        </div>
        <div class="profile-section">
            <span class="profile-label"><i class="fas fa-envelope"></i> Email:</span>
            <span class="profile-value ms-2"><?php echo htmlspecialchars($driver['email'] ?? ''); ?></span>
        </div>
        
        <?php if ($profile_msg) echo $profile_msg; ?>
        <div class="edit-profile-title"><i class="fas fa-edit me-2"></i>Edit Profile</div>
        <form method="post" autocomplete="off">
            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($driver['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($driver['email']); ?>" required>
            </div>
            <button type="submit" name="update_profile" class="btn btn-edit w-100">Update Profile</button>
        </form>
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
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
<script>
    function updateThemeClass() {
        const contentTheme = document.querySelector("select[name='content_theme']").value;
        document.body.dataset.theme = contentTheme;
    }
    document.addEventListener("DOMContentLoaded", updateThemeClass);
    document.querySelector("select[name='content_theme']").addEventListener("change", updateThemeClass);
</script>
</body>

</html> 

