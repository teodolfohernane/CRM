<?php
// Get unread message count for current user
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $current_user_type = $_SESSION['user_type'] ?? 'driver';
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tblmessages WHERE receiver_id = ? AND receiver_type = ? AND seen = 0");
    $stmt->execute([$current_user_id, $current_user_type]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $unread_count = $result['count'];
}
?>
<div id="messageNotificationBar" class="alert alert-info alert-dismissible fade show" role="alert" style="position: fixed; bottom: 32px; right: 32px; width: 350px; max-width: 90vw; z-index: 9999; margin: 0; border-radius: 18px; background: linear-gradient(135deg, #007bff 0%, #00f3ff 100%); color: white; border: none; box-shadow: 0 8px 32px rgba(0, 123, 255, 0.18); display: <?php echo $unread_count > 0 ? 'block' : 'none'; ?>; padding: 1.5rem 1.5rem 1.2rem 1.5rem;">
    <div class="d-flex align-items-center">
        <div style="font-size: 2rem; margin-right: 1rem;"><i class="fas fa-envelope"></i></div>
        <div style="flex:1;">
            <strong>New Messages!</strong><br>
            <span>You have <span id="unreadCount"><?php echo $unread_count; ?></span> unread message<span id="messagePlural"><?php echo $unread_count > 1 ? 's' : ''; ?></span>.</span>
            <a href="messages.php" id="viewMessagesLink" class="alert-link text-white ms-2" style="text-decoration: underline; font-weight: 500;">View Messages</a>
        </div>
        <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<script>
setTimeout(function() {
    const notification = document.getElementById('messageNotificationBar');
    if (notification && notification.style.display !== 'none') {
        const bsAlert = new bootstrap.Alert(notification);
        bsAlert.close();
    }
}, 10000);
document.addEventListener('DOMContentLoaded', function() {
    const notification = document.getElementById('messageNotificationBar');
    if (notification) {
        const closeBtn = notification.querySelector('.btn-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                sessionStorage.setItem('messageNotificationDismissed', 'true');
            });
        }
        const viewLink = document.getElementById('viewMessagesLink');
        if (viewLink) {
            viewLink.addEventListener('click', function() {
                notification.style.display = 'none';
                sessionStorage.setItem('messageNotificationDismissed', 'true');
            });
        }
    }
    if (sessionStorage.getItem('messageNotificationDismissed') === 'true') {
        if (notification) {
            notification.style.display = 'none';
        }
    }
    setInterval(checkForNewMessages, 30000);
    checkForNewMessages();
});
function checkForNewMessages() {
    fetch('../../../ajax/messages_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=check_unread_count'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.unread_count > 0) {
            showMessageNotification(data.unread_count);
        } else if (data.success && data.unread_count === 0) {
            hideMessageNotification();
        }
    });
}
function showMessageNotification(count) {
    const notification = document.getElementById('messageNotificationBar');
    if (notification) {
        const countSpan = notification.querySelector('#unreadCount');
        const pluralSpan = notification.querySelector('#messagePlural');
        if (countSpan) countSpan.textContent = count;
        if (pluralSpan) pluralSpan.textContent = count > 1 ? 's' : '';
        notification.style.display = 'block';
        sessionStorage.removeItem('messageNotificationDismissed');
        setTimeout(function() {
            if (notification.style.display !== 'none') {
                const bsAlert = new bootstrap.Alert(notification);
                bsAlert.close();
            }
        }, 10000);
    }
}
function hideMessageNotification() {
    const notification = document.getElementById('messageNotificationBar');
    if (notification) {
        notification.style.display = 'none';
    }
}
</script>
