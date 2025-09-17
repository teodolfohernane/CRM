<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}
require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Theme variables for content */
        :root {
            <?php echo generateThemeCSS($current_content_theme, ''); ?>
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            background: var(--dark-bg);
            margin-left: 280px;
            color: #fff;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 20%, rgba(0, 243, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(157, 0, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .messages-container {
            padding: 2rem;
            position: relative;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 1.5rem;
            height: calc(100vh - 4rem);
        }

        .chat-sidebar {
            background: var(--card-bg);
            border-radius: 16px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .chat-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .chat-header h1 {
            font-size: 1.4rem;
            background: none;
            color: #00f3ff;
            font-weight: bold;
            margin-bottom: 0.5rem;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
        }

        .chat-tabs {
            display: flex;
            gap: 1rem;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--glass-border);
        }

        .chat-tab {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            color: #a0aec0;
        }

        .chat-tab.active {
            background: var(--neon-blue);
            color: #232946;
            font-weight: bold;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        }

        .chat-list {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }

        .chat-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
        }

        .chat-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .chat-item.active {
            background: rgba(0, 243, 255, 0.1);
        }

        .chat-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--neon-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-weight: bold;
        }

        .chat-info {
            flex: 1;
        }

        .chat-info h4 {
            color: #fff;
            margin-bottom: 0.2rem;
        }

        .chat-info p {
            color: #a0aec0;
            font-size: 0.85rem;
        }

        .chat-main {
            background: var(--card-bg);
            border-radius: 16px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 0;
        }

        .chat-main-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-main-header h2 {
            font-size: 1.2rem;
            color: #fff;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            min-height: 0;
        }

        .message-row {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .message-row.sent {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00f3ff 60%, #007cf0 100%);
            color: #232946;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
        }

        .message-bubble {
            max-width: 75vw;
            padding: 1.05rem 1.3rem;
            border-radius: 18px;
            position: relative;
            font-size: 1rem;
            word-break: break-word;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.13);
            border: 1.5px solid rgba(0, 243, 255, 0.08);
            margin-bottom: 2px;
        }

        .message-row.sent .message-bubble {
            background: linear-gradient(135deg, #00f3ff 60%, #007cf0 100%);
            color: #232946;
            margin-right: 0.2rem;
            margin-left: 0;
        }

        .message-row.received .message-bubble {
            background: rgba(255, 255, 255, 0.13);
            color: #fff;
            margin-left: 0.2rem;
            margin-right: 0;
        }

        .message-meta {
            font-size: 0.8rem;
            color: #a0aec0;
            margin-top: 0.3rem;
            text-align: right;
        }

        .message-sender {
            font-size: 0.85rem;
            color: #00f3ff;
            font-weight: 500;
            margin-bottom: 0.2rem;
            margin-left: 2px;
        }

        .chat-input {
            padding: 1.5rem;
            border-top: 1px solid var(--glass-border);
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .chat-input input {
            flex: 1;
            padding: 1rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: #fff;
            font-size: 0.95rem;
        }

        .chat-input input:focus {
            outline: none;
            border-color: var(--neon-blue);
        }

        .upload-btn {
            padding: 1rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .upload-btn:hover {
            background: var(--neon-blue);
        }

        .send-btn {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            background: #00f3ff;
            border: 2px solid #00c3cc;
            color: #232946;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        }

        .send-btn:hover {
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 24px rgba(0, 243, 255, 0.25);
            background: #00e0e6;
        }

        .user-search-bar {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.10);
            border-radius: 24px;
            padding: 0.5rem 1rem;
            margin: 1rem 1.5rem 0.5rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1.5px solid var(--glass-border, #2d3748);
            position: relative;
        }

        .user-search-bar input {
            background: transparent;
            border: none;
            outline: none;
            color: #fff;
            font-size: 1rem;
            flex: 1;
            padding: 0.5rem 0.5rem 0.5rem 2.2rem;
        }

        .user-search-bar input::placeholder {
            color: #a0aec0;
            opacity: 1;
        }

        .user-search-bar:focus-within {
            border-color: #00f3ff;
            box-shadow: 0 0 0 2px #00f3ff33;
        }

        .user-search-icon {
            position: absolute;
            left: 1rem;
            color: #00f3ff;
            font-size: 1.1rem;
            pointer-events: none;
        }

        @media (max-width: 768px) {
            body {
                margin-left: 80px;
            }

            .messages-container {
                grid-template-columns: 1fr;
                padding: 1rem;
            }

            .chat-sidebar {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="messages-container">
        <div class="chat-sidebar">
            <div class="chat-header">
                <h1>Messages</h1>
            </div>
            <div class="chat-tabs">
                <div class="chat-tab active" id="directTab">Direct Chat</div>
                <div class="chat-tab" id="groupTab">Group Chat</div>
            </div>
            <div class="user-search-bar">
                <span class="user-search-icon"><i class="fas fa-search"></i></span>
                <input type="text" id="userSearch" placeholder="Search users...">
            </div>
            <div id="userList" class="chat-list"></div>
            <div id="groupList" class="chat-list" style="display:none;"></div>
        </div>
        <div class="chat-main">
            <div class="chat-main-header" id="chatHeader" style="display:none;"></div>
            <div class="chat-messages" id="chatMessages"></div>
            <form class="chat-input" id="messageForm" enctype="multipart/form-data" style="display:none;">
                <input type="hidden" id="receiver_id" name="receiver_id">
                <input type="hidden" id="receiver_type" name="receiver_type">
                <input type="text" id="messageInput" name="message" placeholder="Type your message...">
                <label class="upload-btn">
                    <i class="fas fa-paperclip"></i>
                    <input type="file" id="attachment" name="attachment" hidden accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.mp4,.webm,.ogg">
                </label>
                <button type="button" id="emojiBtn" class="upload-btn" tabindex="-1" style="margin-left:6px;"><span style="font-size: 1.3em;">😊</span></button>
                <button type="submit" class="send-btn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Message Notification Component -->
    <div id="messageNotification" class="message-notification" style="display: none; position: fixed; top: 20px; right: 20px; background: linear-gradient(135deg, #00f3ff 0%, #007cf0 100%); color: #232946; padding: 1rem 1.5rem; border-radius: 12px; box-shadow: 0 8px 32px rgba(0, 243, 255, 0.25); z-index: 9999; max-width: 350px; animation: slideInRight 0.5s ease-out;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="font-size: 1.5rem;"><i class="fas fa-envelope"></i></div>
            <div style="flex: 1;">
                <div style="font-weight: bold; margin-bottom: 4px;">New Message!</div>
                <div id="notificationText" style="font-size: 0.9rem;">You have a new message</div>
            </div>
            <button onclick="dismissNotification()" style="background: none; border: none; color: #232946; font-size: 1.2rem; cursor: pointer; padding: 0;">&times;</button>
        </div>
    </div>

    <!-- Audio for notification sound -->
    <audio id="notificationSound" preload="auto">
        <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OScTgwOUarm7blmGgU7k9n1unEiBC13yO/eizEIHWq+8+OWT" type="audio/wav">
    </audio>

    <style>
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

    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
    <script>
        <?php
        // Get current user's profile image
        $current_user_profile_img = 'media/assetlogo-removebg-preview.png';
        if (isset($_SESSION['driver_id'])) {
            $stmt = $conn->prepare('SELECT profile_photo FROM tbluser WHERE id = ?');
            $stmt->execute([$_SESSION['driver_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['profile_photo'])) {
                $current_user_profile_img = $row['profile_photo'];
            }
        }
        ?>
        const currentUser = {
            id: <?php echo json_encode($_SESSION['driver_id']); ?>,
            type: 'driver',
            name: <?php echo json_encode($_SESSION['driver_name'] ?? ''); ?>,
            profile_img: <?php echo json_encode($current_user_profile_img); ?>
        };
        let selectedUser = null;
        let selectedGroup = null;
        let groupList = [];
        let unreadCounts = {};
        let onlineUsers = {};
        let groupAdminId = null; // cache for current group
        let lastUnreadCount = 0; // Track previous unread count for notifications

        function fetchUnreadCounts() {
            return fetch('../../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_unread_counts',
                        user_id: currentUser.id,
                        user_type: currentUser.type
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) unreadCounts = data.counts;
                    else unreadCounts = {};
                });
        }

        function sendHeartbeat() {
            fetch('../../../ajax/user_online.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'heartbeat',
                    user_id: currentUser.id,
                    user_type: currentUser.type
                })
            });
        }

        function fetchOnlineUsers() {
            return fetch('../../../ajax/user_online.php?action=get_online')
                .then(res => res.json())
                .then(data => {
                    if (data.success) onlineUsers = data.online;
                    else onlineUsers = {};
                });
        }

        function showNotification(message = 'You have a new message!') {
            const notification = document.getElementById('messageNotification');
            const notificationText = document.getElementById('notificationText');
            const notificationSound = document.getElementById('notificationSound');

            notificationText.textContent = message;
            notification.style.display = 'block';
            notification.classList.remove('hide');

            // Play notification sound
            if (notificationSound) {
                notificationSound.currentTime = 0;
                notificationSound.play().catch(e => console.log('Audio play failed:', e));
            }

            // Show browser notification if permission is granted
            if (Notification.permission === 'granted') {
                new Notification('New Message', {
                    body: message,
                    icon: '../../../media/assetlogo-removebg-preview.png'
                });
            }

            // Auto-hide after 5 seconds
            setTimeout(() => {
                dismissNotification();
            }, 5000);
        }

        function dismissNotification() {
            const notification = document.getElementById('messageNotification');
            notification.classList.add('hide');
            setTimeout(() => {
                notification.style.display = 'none';
                notification.classList.remove('hide');
            }, 500);
        }

        function renderUserList(users) {
            const list = document.getElementById('userList');
            list.innerHTML = '';
            users.forEach(user => {
                if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                const key = user.id + ':' + user.user_type;
                const count = unreadCounts[key] || 0;
                const badge = count > 0 ? `<span style='margin-left:6px;min-width:18px;display:inline-block;background:#e53e3e;color:#fff;border-radius:9999px;font-size:12px;padding:0 6px;text-align:center;'>${count}</span>` : '';
                const isOnline = onlineUsers[key] || false;
                const onlineDot = `<span style='display:inline-block;width:10px;height:10px;border-radius:50%;background:${isOnline ? '#22c55e' : '#d1d5db'};margin-left:6px;vertical-align:middle;'></span>`;
                const item = document.createElement('div');
                item.className = 'chat-item flex items-center';
                let profileImg = user.profile_img || 'media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../../' + profileImg.replace(/^\/+/, '');
                else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                item.innerHTML = `
            <div class="chat-avatar" style="overflow:hidden;border-radius:50%;">
                <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../../media/assetlogo-removebg-preview.png';">
            </div>
            <div class="chat-info">
                <h4>${user.name}${onlineDot}${badge}</h4>
                <p style="font-size:0.85rem;color:#a0aec0;">${user.type_label}</p>
            </div>
        `;
                item.onclick = () => selectUser(user);
                list.appendChild(item);
            });
        }

        async function selectUser(user) {
            selectedUser = user;
            document.getElementById('receiver_id').value = user.id;
            document.getElementById('receiver_type').value = user.user_type;
            // Mark messages as seen
            await fetch('../../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'mark_seen',
                    user_id: currentUser.id,
                    user_type: currentUser.type,
                    sender_id: user.id,
                    sender_type: user.user_type
                })
            });
            // Show chat header
            document.getElementById('chatHeader').style.display = '';
            let profileImg = user.profile_img || 'media/assetlogo-removebg-preview.png';
            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../../' + profileImg.replace(/^\/+/, '');
            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
            document.getElementById('chatHeader').innerHTML = `
        <div class="flex items-center">
            <div class="chat-avatar" style="overflow:hidden;border-radius:50%;">
                <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../../media/assetlogo-removebg-preview.png';">
            </div>
            <div style="margin-left:1rem;">
                <h2 style="color:#00f3ff;">${user.name}</h2>
                <div style="font-size:0.95rem;color:#a0aec0;">${user.type_label}</div>
            </div>
        </div>
    `;
            document.getElementById('messageForm').style.display = '';
            loadMessages();
            // Refresh unread counts after marking as seen
            await fetchUnreadCounts();
            loadUserList();
        }

        async function loadUserList() {
            await fetchUnreadCounts();
            fetch('../../../ajax/messages_handler.php?action=get_users')
                .then(res => res.json())
                .then(data => {
                    if (data.success) renderUserList(data.users);
                });
        }

        function loadMessages() {
            if (!selectedUser) return;
            const formData = new FormData();
            formData.append('action', 'get_messages');
            formData.append('sender_id', currentUser.id);
            formData.append('sender_type', currentUser.type);
            formData.append('receiver_id', selectedUser.id);
            formData.append('receiver_type', selectedUser.user_type);
            fetch('../../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) renderMessages(data.messages);
                });
        }

        function renderMessages(messages) {
            const chat = document.getElementById('chatMessages');
            // Check if user is near the bottom before rendering
            const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
            chat.innerHTML = '';
            messages.forEach(msg => {
                const isSent = msg.sender_id == currentUser.id && msg.sender_type === currentUser.type;
                const align = isSent ? 'sent' : 'received';
                const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : selectedUser.profile_initial;
                // Get profile image for chat bubbles
                let profileImg = isSent ? (currentUser.profile_img || 'media/assetlogo-removebg-preview.png') : (selectedUser.profile_img || 'media/assetlogo-removebg-preview.png');
                if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../../' + profileImg.replace(/^\/+/, '');
                else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                let attachmentHTML = '';
                if (msg.attachment) {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='flex items-center justify-${isSent ? 'end' : 'start'} mt-2'><img src='../../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='flex items-center justify-${isSent ? 'end' : 'start'} mt-2'><video src='../../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                    }
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="direct" title="Unsent"><i class="fas fa-trash"></i></button>`;
                }
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    (msg.message || '');
                let opacityClass = msg.message === 'Message unsent' ? 'opacity-60' : '';
                if (msg.message === 'Message unsent') attachmentHTML = '';
                chat.innerHTML += `
                <div class="message-row ${align} ${opacityClass}" data-msg-id="${msg.id}">
                    <div class="message-avatar" style="overflow:hidden;border-radius:50%;">
                        <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../../media/assetlogo-removebg-preview.png';">
                    </div>
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:${isSent ? 'flex-end' : 'flex-start'};">
                        ${!isSent ? `<div class='message-sender'>${selectedUser.name}</div>` : ''}
                        <div class="message-bubble">${messageContent}${attachmentHTML}${unsentBtn}</div>
                        <div class="message-meta">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                    </div>
                </div>
                `;
            });
            // Only scroll if user was already at the bottom
            if (isAtBottom) {
                chat.scrollTop = chat.scrollHeight;
            }
        }

        // --- GROUP CHAT LOGIC FOR DRIVERS ---
        function loadGroupList() {
            // Fetch groups and unread counts in parallel
            Promise.all([
                fetch('../../../ajax/get_groups.php').then(res => res.json()),
                fetch('../../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_group_unread_counts',
                        user_id: currentUser.id
                    })
                }).then(res => res.json())
            ]).then(([groupData, unreadData]) => {
                groupList = groupData.groups || [];
                const unreadCounts = (unreadData && unreadData.success) ? unreadData.counts : {};
                renderGroupList(unreadCounts);
            });
        }

        function renderGroupList(unreadCounts = {}) {
            const groupListDiv = document.getElementById('groupList');
            groupListDiv.innerHTML = '';
            if (!groupList.length) {
                groupListDiv.innerHTML = '<div style="padding:2rem;text-align:center;color:#a0aec0;">You will see your group chats here if you are added by others.</div>';
                return;
            }
            groupList.forEach(group => {
                let img = group.image || 'media/assetlogo-removebg-preview.png';
                if (img && !img.startsWith('http') && !img.startsWith('/')) img = '../../../' + img.replace(/^\/+/, '');
                else if (img && img.startsWith('/')) img = '..' + img;
                const unread = unreadCounts[group.id] || 0;
                const badge = unread > 0 ? `<span style='margin-left:8px;min-width:18px;display:inline-block;background:#e53e3e;color:#fff;border-radius:9999px;font-size:12px;padding:0 6px;text-align:center;'>${unread}</span>` : '';
                const div = document.createElement('div');
                div.className = 'chat-item flex items-center';
                div.innerHTML = `
            <div class="chat-avatar"><img src="${img}" alt="Group" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"></div>
            <div class="chat-info">
                <h4>${group.name}${badge}</h4>
            </div>
        `;
                div.onclick = () => selectGroup(group);
                groupListDiv.appendChild(div);
            });
        }

        async function selectGroup(group) {
            selectedGroup = group;
            selectedUser = null;
            // Mark all as read for this group
            await fetch('../../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'mark_group_seen',
                    group_id: group.id,
                    user_id: currentUser.id
                })
            });
            // Highlight selected group
            renderGroupList();
            // Show group chat header
            let img = group.image || 'media/assetlogo-removebg-preview.png';
            if (img && !img.startsWith('http') && !img.startsWith('/')) img = '../../../' + img.replace(/^\/+/, '');
            else if (img && img.startsWith('/')) img = '..' + img;
            document.getElementById('chatHeader').style.display = '';
            document.getElementById('chatHeader').innerHTML = `
                <div class="flex items-center">
                    <div class="chat-avatar"><img src="${img}" alt="Group" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"></div>
                    <div style="margin-left:1rem;">
                        <h2 style="color:#00f3ff;">${group.name}</h2>
                        <div style="font-size:0.95rem;color:#a0aec0;">Group Chat</div>
                    </div>
                    <button class="btn btn-link ms-2" title="Group Settings" style="margin-left:auto;font-size:1.3em;color:#00f3ff;background:none;border:none;outline:none;cursor:pointer;" onclick="openGroupSettingsModal()"><i class="fas fa-cog"></i></button>
                </div>
            `;
            document.getElementById('messageForm').style.display = '';
            loadGroupMessages();
            // Refresh group list to update unread badge
            loadGroupList();
        }

        function loadGroupMessages() {
            if (!selectedGroup) return;
            // Fetch admin_id first
            fetch('../../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_group_members',
                        group_id: selectedGroup.id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    groupAdminId = data.admin_id;
                    // Now fetch messages
                    const formData = new FormData();
                    formData.append('action', 'get_group_messages');
                    formData.append('group_id', selectedGroup.id);
                    fetch('../../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) renderGroupMessages(data.messages);
                        });
                });
        }

        function renderGroupMessages(messages) {
            const chat = document.getElementById('chatMessages');
            // Check if user is near the bottom before rendering
            const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
            chat.innerHTML = '';
            messages.forEach(msg => {
                const isSent = msg.sender_id == currentUser.id;
                const align = isSent ? 'sent' : 'received';
                const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
                let avatarHTML = `<div class="message-avatar">${initial}</div>`;
                let attachmentHTML = '';
                if (msg.attachment) {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='flex items-center justify-${isSent ? 'end' : 'start'} mt-2'><img src='../../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='flex items-center justify-${isSent ? 'end' : 'start'} mt-2'><video src='../../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                    }
                }
                // Reply preview (if this message is a reply)
                let replyPreviewHTML = '';
                if (msg.reply_to && msg.reply_preview) {
                    replyPreviewHTML = `
        <div class="reply-quote" style="background:rgba(0,243,255,0.08);border-left:4px solid #00f3ff;padding:10px 18px 10px 14px;border-radius:10px 14px 14px 10px;margin-bottom:8px;display:flex;align-items:flex-start;gap:10px;">
            <div style="flex:1;">
                <span style="font-weight:600;color:#00f3ff;">Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>
                <span style="font-size:0.97em;color:#7de3f7;">${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 120) : ''}</span>
            </div>
        </div>`;
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="group" title="Unsent"><i class="fas fa-trash"></i></button>`;
                }
                // Reply button (for all messages except unsent)
                let replyBtn = '';
                if (msg.message !== 'Message unsent') {
                    replyBtn = `<button class="btn btn-link text-info p-0 ms-2 reply-btn" data-id="${msg.id}" title="Reply"><i class="fas fa-reply"></i></button>`;
                }
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    (msg.message || '');
                let opacityClass = msg.message === 'Message unsent' ? 'opacity-60' : '';
                if (msg.message === 'Message unsent') attachmentHTML = '';
                chat.innerHTML += `
                <div class="message-row ${align} ${opacityClass}" data-msg-id="${msg.id}">
                    <div class="message-avatar">${initial}</div>
                    <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:${isSent ? 'flex-end' : 'flex-start'};">
                        ${!isSent && msg.sender_name ? `<div class='message-sender'>${msg.sender_name}</div>` : ''}
                        ${replyPreviewHTML}
                        <div class="message-bubble">${messageContent}${attachmentHTML}${unsentBtn}${replyBtn}</div>
                        <div class="message-meta">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                    </div>
                </div>
                `;
            });
            // Only scroll if user was already at the bottom
            if (isAtBottom) {
                chat.scrollTop = chat.scrollHeight;
            }
            // Store last messages for reply lookup
            window.lastGroupMessages = messages;
        }

        function showReplyPreview(msg) {
            if (replyToPreviewDiv) replyToPreviewDiv.remove();
            replyToPreviewDiv = document.createElement('div');
            replyToPreviewDiv.className = 'reply-preview';
            replyToPreviewDiv.style.background = 'rgba(0,243,255,0.10)';
            replyToPreviewDiv.style.borderLeft = '4px solid #00f3ff';
            replyToPreviewDiv.style.padding = '10px 18px 10px 14px';
            replyToPreviewDiv.style.borderRadius = '10px 14px 14px 10px';
            replyToPreviewDiv.style.marginBottom = '10px';
            replyToPreviewDiv.style.display = 'flex';
            replyToPreviewDiv.style.alignItems = 'flex-start';
            replyToPreviewDiv.style.gap = '10px';
            replyToPreviewDiv.innerHTML = `
                <div style="flex:1;">
                    <span style="font-weight:600;color:#00f3ff;">Replying to: ${msg.sender_name || 'User'}</span><br>
                    <span style="font-size:0.97em;color:#7de3f7;">${msg.message ? msg.message.replace(/<[^>]+>/g, '').slice(0, 120) : ''}</span>
                </div>
                <button type="button" class="ml-3 text-blue-500 hover:text-red-500 text-xs font-bold" id="cancelReplyBtn" style="background:none;border:none;font-size:1.3em;line-height:1;cursor:pointer;">&times;</button>
            `;
            const inputArea = document.getElementById('messageForm');
            inputArea.parentNode.insertBefore(replyToPreviewDiv, inputArea);
            document.getElementById('cancelReplyBtn').onclick = function() {
                replyToMsgId = null;
                replyToPreviewDiv.remove();
                replyToPreviewDiv = null;
            };
        }

        // Send message handler (group or direct)
        document.getElementById('messageForm').onsubmit = function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            if (selectedGroup) {
                formData.append('action', 'send_group_message');
                formData.append('group_id', selectedGroup.id);
                formData.append('sender_id', currentUser.id);
                if (replyToMsgId) formData.append('reply_to', replyToMsgId);
                fetch('../../../ajax/messages_handler.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('messageInput').value = '';
                            document.getElementById('attachment').value = '';
                            replyToMsgId = null;
                            if (replyToPreviewDiv) {
                                replyToPreviewDiv.remove();
                                replyToPreviewDiv = null;
                            }
                            loadGroupMessages();
                        }
                    });
            } else if (selectedUser) {
                formData.append('action', 'send_message');
                formData.append('sender_id', currentUser.id);
                formData.append('sender_type', currentUser.type);
                fetch('../../../ajax/messages_handler.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('messageInput').value = '';
                            document.getElementById('attachment').value = '';
                            loadMessages();
                        }
                    });
            }
        };

        // Tab switching logic for Direct/Group Chat
        const directTab = document.getElementById('directTab');
        const groupTab = document.getElementById('groupTab');
        const userList = document.getElementById('userList');
        const groupListDiv = document.getElementById('groupList');
        directTab.addEventListener('click', function() {
            directTab.classList.add('active');
            groupTab.classList.remove('active');
            userList.style.display = '';
            groupListDiv.style.display = 'none';
            selectedGroup = null; // Clear group chat selection
            document.getElementById('chatHeader').style.display = 'none';
            document.getElementById('chatMessages').innerHTML = '';
            document.getElementById('messageForm').style.display = 'none';
        });
        groupTab.addEventListener('click', function() {
            groupTab.classList.add('active');
            directTab.classList.remove('active');
            userList.style.display = 'none';
            groupListDiv.style.display = '';
            loadGroupList();
            selectedUser = null; // Clear direct chat selection
            document.getElementById('chatHeader').style.display = 'none';
            document.getElementById('chatMessages').innerHTML = '';
            document.getElementById('messageForm').style.display = 'none';
        });

        document.addEventListener('DOMContentLoaded', function() {
            // --- Emoji Picker Integration ---
            const emojiBtn = document.getElementById('emojiBtn');
            const messageInput = document.getElementById('messageInput');
            if (!emojiBtn || !messageInput) return;
            // Create popover only once
            let emojiPopover = document.createElement('div');
            emojiPopover.style.position = 'fixed';
            emojiPopover.style.zIndex = '99999';
            emojiPopover.style.display = 'none';
            emojiPopover.style.border = '1px solid #222';
            emojiPopover.style.boxShadow = '0 8px 32px rgba(0,0,0,0.35)';
            emojiPopover.style.background = 'var(--card-bg, #232946)';
            emojiPopover.innerHTML = '<emoji-picker class="dark"></emoji-picker>';
            document.body.appendChild(emojiPopover);
            const emojiPicker = emojiPopover.querySelector('emoji-picker');
            // Show/hide picker on button click
            emojiBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const rect = emojiBtn.getBoundingClientRect();
                emojiPopover.style.display = 'block';
                setTimeout(function() {
                    const popoverHeight = emojiPopover.offsetHeight;
                    const popoverWidth = emojiPopover.offsetWidth;
                    let left = rect.left;
                    let top = rect.top - popoverHeight - 6;
                    // If not enough space above, show below
                    if (top < 0) top = rect.bottom + 6;
                    // If picker would go off right edge, shift left
                    if (left + popoverWidth > window.innerWidth) left = window.innerWidth - popoverWidth - 10;
                    // If picker would go off left edge, shift right
                    if (left < 0) left = 10;
                    emojiPopover.style.left = left + 'px';
                    emojiPopover.style.top = top + 'px';
                }, 0);
            });
            // Insert emoji into input
            emojiPicker.addEventListener('emoji-click', function(event) {
                const emoji = event.detail.unicode;
                const start = messageInput.selectionStart;
                const end = messageInput.selectionEnd;
                const value = messageInput.value;
                messageInput.value = value.substring(0, start) + emoji + value.substring(end);
                messageInput.focus();
                messageInput.selectionStart = messageInput.selectionEnd = start + emoji.length;
                emojiPopover.style.display = 'none';
            });
            // Hide picker on click outside
            document.addEventListener('mousedown', function(e) {
                if (emojiPopover.style.display === 'block' && !emojiPopover.contains(e.target) && e.target !== emojiBtn) {
                    emojiPopover.style.display = 'none';
                }
            });
            // Hide picker on scroll or resize
            window.addEventListener('scroll', function() {
                if (emojiPopover.style.display === 'block') {
                    emojiPopover.style.display = 'none';
                }
            });
            window.addEventListener('resize', function() {
                if (emojiPopover.style.display === 'block') {
                    emojiPopover.style.display = 'none';
                }
            });
        });

        // Initial load
        loadUserList();
        sendHeartbeat();
        fetchOnlineUsers().then(loadUserList);

        // Initialize unread count tracking
        fetchUnreadCounts().then(() => {
            lastUnreadCount = Object.values(unreadCounts).reduce((sum, count) => sum + count, 0);
        });

        // Request notification permission
        if (Notification.permission === 'default') {
            Notification.requestPermission();
        }
        // Real-time polling for chat and unread counts
        setInterval(() => {
            // Update unread counts in real-time
            fetchUnreadCounts().then(() => {
                // Calculate total unread count
                const totalUnread = Object.values(unreadCounts).reduce((sum, count) => sum + count, 0);

                // Check if there are new unread messages
                if (totalUnread > lastUnreadCount && lastUnreadCount > 0) {
                    const newMessages = totalUnread - lastUnreadCount;
                    showNotification(`You have ${newMessages} new message${newMessages > 1 ? 's' : ''}!`);
                }

                lastUnreadCount = totalUnread;

                // Re-render user list with updated unread counts
                fetch('../../../ajax/messages_handler.php?action=get_users')
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) renderUserList(data.users);
                    });
            });

            // Update chat messages
            if (groupTab.classList.contains('active')) {
                if (selectedGroup) loadGroupMessages();
            }
            if (directTab.classList.contains('active')) {
                if (selectedUser) loadMessages();
            }
        }, 3000); // Reduced to 3 seconds for more responsive updates

        // --- Unsent button handler ---
        document.getElementById('chatMessages').addEventListener('click', function(e) {
            const btn = e.target.closest('.unsent-btn');
            if (!btn) return;
            const msgId = btn.getAttribute('data-id');
            const msgType = btn.getAttribute('data-type');
            if (confirm('Unsent this message?')) {
                fetch('../../../ajax/messages_handler.php', {
                        method: 'POST',
                        body: new URLSearchParams({
                            action: msgType === 'group' ? 'unsent_group_message' : 'unsent_message',
                            message_id: msgId,
                            user_id: currentUser.id
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // Reload messages
                            if (msgType === 'group') loadGroupMessages();
                            else loadMessages();
                        } else {
                            alert(data.error || 'Failed to unsent message.');
                        }
                    });
            }
        });

        // --- Threaded Reply Support for Group Chat ---
        let replyToMsgId = null;
        let replyToPreviewDiv = null;
        document.getElementById('chatMessages').addEventListener('click', function(e) {
            const btn = e.target.closest('.reply-btn');
            if (!btn) return;
            const msgId = btn.getAttribute('data-id');
            const msg = (window.lastGroupMessages || []).find(m => String(m.id) === String(msgId));
            if (msg) {
                replyToMsgId = msg.id;
                showReplyPreview(msg);
            }
        });
    </script>

    <script>
        function openGroupSettingsModal() {
            if (!selectedGroup) return;
            // Set group image and name
            let groupImg = selectedGroup.image || 'media/assetlogo-removebg-preview.png';
            if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../../' + groupImg.replace(/^\/+/, '');
            else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
            document.getElementById('settingsGroupProfilePreview').src = groupImg;
            document.getElementById('settingsGroupName').textContent = selectedGroup.name;
            // Fetch and render members
            fetch('../../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_group_members',
                        group_id: selectedGroup.id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    const membersDiv = document.getElementById('settingsGroupMembers');
                    membersDiv.innerHTML = '';
                    if (data.success && data.members.length > 0) {
                        data.members.forEach(member => {
                            let profileImg = member.profile_img || 'media/assetlogo-removebg-preview.png';
                            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../../' + profileImg.replace(/^\/+/, '');
                            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                            const div = document.createElement('div');
                            div.className = 'd-flex align-items-center gap-2 mb-2';
                            // Add '- Admin' if this member is the admin
                            let memberLabel = member.name;
                            if (data.admin_id && member.id == data.admin_id) memberLabel += ' - Admin';
                            div.innerHTML = `
                        <img src="${profileImg}" alt="Member" class="rounded-circle border" style="width:36px;height:36px;object-fit:cover;" onerror="this.onerror=null;this.src='../../../media/assetlogo-removebg-preview.png';">
                        <div>
                            <div class="fw-semibold" style="color:#fff;">${memberLabel}</div>
                            <small class="text-muted">${member.user_type}</small>
                        </div>
                    `;
                            membersDiv.appendChild(div);
                        });
                    } else {
                        membersDiv.innerHTML = '<div class="text-muted text-center py-2">No members found.</div>';
                    }
                });
            // Show modal (Bootstrap 5)
            const modal = new bootstrap.Modal(document.getElementById('groupSettingsModal'));
            modal.show();
        }
    </script>

    <!-- Audio element for notification sound -->
    <audio id="message-notification-sound" preload="auto">
        <source src="../tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <!-- Message Notification System -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notificationSound = document.getElementById('message-notification-sound');
            let lastMessageCount = 0;
            let messageNotificationInterval;
            let audioContext = null;
            let audioPermissionGranted = false;

            // Function to request audio permission
            function requestAudioPermission() {
                try {
                    if (!audioContext) {
                        audioContext = new(window.AudioContext || window.webkitAudioContext)();
                    }
                    audioPermissionGranted = true;
                    console.log('Audio permission granted');
                } catch (e) {
                    console.log('Audio permission denied:', e);
                }
            }

            // Request permission on any user interaction
            document.addEventListener('click', requestAudioPermission, { once: true });
            document.addEventListener('keydown', requestAudioPermission, { once: true });
            document.addEventListener('touchstart', requestAudioPermission, { once: true });

            // Function to play notification sound
            function playNotificationSound() {
                console.log('Attempting to play notification sound...');
                
                // Try HTML5 audio first (messenger.mp3)
                if (audioContext && audioPermissionGranted) {
                    try {
                        const oscillator = audioContext.createOscillator();
                        const gainNode = audioContext.createGain();

                        oscillator.connect(gainNode);
                        gainNode.connect(audioContext.destination);

                        oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                        oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                        oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                        gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                        oscillator.start(audioContext.currentTime);
                        oscillator.stop(audioContext.currentTime + 0.3);

                        console.log('✅ Web Audio notification played successfully');
                        return;
                    } catch (e) {
                        console.log('❌ Web Audio failed, trying HTML5 audio:', e);
                    }
                } else {
                    console.log('⚠️ Web Audio not available or permission not granted');
                }

                // Fallback to HTML5 audio
                try {
                    if (notificationSound) {
                        notificationSound.currentTime = 0;
                        notificationSound.volume = 0.5;
                        const playPromise = notificationSound.play();

                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                console.log('✅ HTML5 audio notification played successfully');
                            }).catch(e => {
                                console.log('❌ HTML5 audio failed:', e);
                                // Final fallback - create simple beep
                                createSimpleBeep();
                            });
                        }
                    } else {
                        console.log('⚠️ No notification sound element found, using simple beep');
                        createSimpleBeep();
                    }
                } catch (e) {
                    console.log('❌ Audio error, using simple beep:', e);
                    createSimpleBeep();
                }
            }

            // Simple beep fallback
            function createSimpleBeep() {
                try {
                    console.log('🔊 Creating fallback sound...');
                    const tempAudio = new Audio('../tone/messenger.mp3');
                    tempAudio.volume = 0.5;
                    tempAudio.play().then(() => {
                        console.log('✅ Fallback sound played successfully');
                    }).catch(e => {
                        console.log('❌ Fallback sound failed:', e);
                        // Last resort - try browser notification
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('New Message', { body: 'You have a new message' });
                        }
                    });
                } catch (e) {
                    console.log('❌ All audio methods failed:', e);
                }
            }

            // Function to check for new messages
            function checkForNewMessages() {
                const currentUserId = <?php echo json_encode($_SESSION['driver_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'driver'); ?>;

                if (!currentUserId) {
                    console.log('⚠️ No current user ID found');
                    return;
                }
                
                console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

                // Fetch both direct and group unread message counts
                Promise.all([
                        // Direct messages
                        fetch('../../../ajax/messages_handler.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                action: 'get_unread_counts',
                                user_id: currentUserId,
                                user_type: currentUserType
                            })
                        }).then(res => res.json()),
                        // Group messages
                        fetch('../../../ajax/messages_handler.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                action: 'get_group_unread_counts',
                                user_id: currentUserId
                            })
                        }).then(res => res.json())
                    ])
                    .then(([directData, groupData]) => {
                        let totalUnreadCount = 0;

                        console.log('📨 Direct messages response:', directData);
                        console.log('👥 Group messages response:', groupData);

                        // Calculate direct message count
                        if (directData.success && directData.counts) {
                            const directCount = Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                            totalUnreadCount += directCount;
                            console.log(`📨 Direct unread count: ${directCount}`);
                        }

                        // Calculate group message count
                        if (groupData.success && groupData.counts) {
                            const groupCount = Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                            totalUnreadCount += groupCount;
                            console.log(`👥 Group unread count: ${groupCount}`);
                        }

                        console.log(`📊 Total unread count: ${totalUnreadCount}, Last count: ${lastMessageCount}`);

                        if (totalUnreadCount > lastMessageCount) {
                            // New messages received
                            const newMessagesCount = totalUnreadCount - lastMessageCount;
                            console.log(`🎉 New messages detected: ${newMessagesCount}`);

                            // Play notification sound
                            playNotificationSound();

                            // Show notification toast
                            if (typeof showToast === 'function') {
                                showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                            }

                            lastMessageCount = totalUnreadCount;
                        } else if (directData.success || groupData.success) {
                            lastMessageCount = totalUnreadCount;
                        }
                    })
                    .catch(error => {
                        console.log('❌ Error checking for new messages:', error);
                    });
            }

            // Start checking for new messages every 5 seconds
            messageNotificationInterval = setInterval(checkForNewMessages, 5000);

            // Also check once on page load
            setTimeout(checkForNewMessages, 1000);

            // Add invisible test buttons (only in development/localhost)
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.hostname.includes('test')) {
                // Test sound button (invisible but clickable)
                const testButton = document.createElement('button');
                testButton.innerHTML = '🔊';
                testButton.style.cssText = 'position:fixed;top:5px;left:5px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                testButton.title = 'Test Sound (Debug)';
                testButton.onclick = function() {
                    console.log('🔊 Test sound button clicked');
                    requestAudioPermission();
                    playNotificationSound();
                };
                document.body.appendChild(testButton);

                // Simulate new message button (invisible but clickable)
                const simulateButton = document.createElement('button');
                simulateButton.innerHTML = '📨';
                simulateButton.style.cssText = 'position:fixed;top:5px;left:30px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                simulateButton.title = 'Simulate New Message (Debug)';
                simulateButton.onclick = function() {
                    console.log('📨 Simulating new message...');
                    // Temporarily set lastMessageCount to 0 to trigger notification
                    const originalCount = lastMessageCount;
                    lastMessageCount = 0;
                    checkForNewMessages();
                    // Restore original count after a short delay
                    setTimeout(() => {
                        lastMessageCount = originalCount;
                    }, 2000);
                };
                document.body.appendChild(simulateButton);

                // Add keyboard shortcuts for testing (Ctrl+Shift+S for sound, Ctrl+Shift+M for message)
                document.addEventListener('keydown', function(e) {
                    if (e.ctrlKey && e.shiftKey) {
                        if (e.key === 'S') {
                            e.preventDefault();
                            console.log('🔊 Keyboard shortcut: Test sound');
                            requestAudioPermission();
                            playNotificationSound();
                        } else if (e.key === 'M') {
                            e.preventDefault();
                            console.log('📨 Keyboard shortcut: Simulate message');
                            const originalCount = lastMessageCount;
                            lastMessageCount = 0;
                            checkForNewMessages();
                            setTimeout(() => {
                                lastMessageCount = originalCount;
                            }, 2000);
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>

