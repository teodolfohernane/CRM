<?php
session_start();
require_once '../../config/db_connect.php';
// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
// Get safety user session
$currentUserId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
$currentUserName = $_SESSION['admin_name'] ?? '';
$currentUserType = $_SESSION['user_type'] ?? 'safety';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Messages - Safety</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        /* ... existing styles ... */
        .rounded-3.p-3 {
            word-break: break-word;
            overflow-wrap: anywhere;
            white-space: pre-line;
        }
    </style>
</head>

<body>
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Messages</h2>
                        <p class="text-muted mb-0">Communicate with your team and share files efficiently.</p>
                    </div>
                </div>
                <div class="row g-0" style="height: 75vh; min-height: 500px;">
                    <!-- Sidebar (Chat List) -->
                    <div class="col-md-4 col-lg-3 border-end bg-white d-flex flex-column" style="min-width: 260px; max-width: 350px;">
                        <div class="p-3">
                            <div class="input-group mb-3">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" id="userSearch" class="form-control border-start-0" placeholder="Search users...">
                            </div>
                            <ul class="nav nav-tabs mb-3" id="chatTypeTabs" role="tablist">
                                <li class="nav-item flex-fill text-center" role="presentation">
                                    <button class="nav-link active w-100" id="direct-tab" data-bs-toggle="tab" data-bs-target="#direct" type="button" role="tab">Direct</button>
                                </li>
                                <li class="nav-item flex-fill text-center" role="presentation">
                                    <button class="nav-link w-100" id="group-tab" data-bs-toggle="tab" data-bs-target="#group" type="button" role="tab">Group</button>
                                </li>
                            </ul>
                            <div class="tab-content" id="chatTypeTabsContent" style="height: calc(60vh - 100px); overflow-y: auto;">
                                <div class="tab-pane fade show active" id="direct" role="tabpanel">
                                    <div id="userList" class="list-group list-group-flush"></div>
                                </div>
                                <div class="tab-pane fade" id="group" role="tabpanel">
                                    <div class="d-flex flex-column gap-2 p-2">
                                        <button id="addGroupChatBtn" class="btn btn-success mb-2 w-100 d-flex align-items-center justify-content-center gap-2">
                                            <i class="bi bi-people"></i> Add Group Chat
                                        </button>
                                        <div id="groupList" class="list-group list-group-flush"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Main Chat Area -->
                    <div class="col-md-8 col-lg-9 d-flex flex-column bg-light" style="height: 100%;">
                        <!-- Chat Header -->
                        <div class="d-flex align-items-center justify-content-between border-bottom p-3 bg-white" id="chatHeader" style="min-height: 70px; display:none;"></div>
                        <!-- Chat Messages -->
                        <div class="flex-grow-1 overflow-auto p-4" id="chatMessages" style="background:transparent;"></div>
                        <!-- Message Input -->
                        <div class="border-top p-3 bg-white" id="messageInputArea" style="display:none;">
                            <form class="d-flex align-items-center" id="messageForm" enctype="multipart/form-data">
                                <input type="hidden" id="receiver_id" name="receiver_id">
                                <input type="hidden" id="receiver_type" name="receiver_type">
                                <button type="button" class="btn btn-link text-muted p-0 me-2" onclick="document.getElementById('attachment').click();"><i class="bi bi-paperclip"></i></button>
                                <button type="button" id="emojiBtn" class="btn btn-link text-muted p-0 me-2" tabindex="-1"><span style="font-size: 1.3em;">😊</span></button>
                                <input type="file" id="attachment" name="attachment" style="display:none;" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.mp4,.webm,.ogg">
                                <input type="text" id="messageInput" name="message" class="form-control me-2" placeholder="Type a message...">
                                <button type="submit" class="btn btn-primary rounded-circle"><i class="bi bi-send"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Group Chat Modal -->
    <div class="modal fade" id="newGroupModal" tabindex="-1" aria-labelledby="newGroupModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newGroupModalLabel">Create New Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="newGroupForm">
                    <div class="modal-body">
                        <div class="mb-3 text-center">
                            <label class="form-label">Group Profile Image</label><br>
                            <img id="groupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="rounded-circle border mb-2" style="width:70px;height:70px;object-fit:cover;">
                            <input type="file" id="groupProfileInput" accept="image/*" class="form-control d-none" onchange="previewGroupProfile(event)">
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="document.getElementById('groupProfileInput').click();">Change Image</button>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" class="form-control" id="groupNameInput" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Members</label>
                            <div id="groupUserList" class="overflow-auto" style="max-height:180px;"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Group</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Group Settings Modal -->
    <div class="modal fade" id="groupSettingsModal" tabindex="-1" aria-labelledby="groupSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupSettingsModalLabel">Group Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="groupSettingsForm">
                    <div class="modal-body">
                        <div class="mb-3 text-center">
                            <label class="form-label">Group Profile Image</label><br>
                            <img id="settingsGroupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="rounded-circle border mb-2" style="width:70px;height:70px;object-fit:cover;">
                            <input type="file" id="settingsGroupProfileInput" accept="image/*" class="form-control d-none" onchange="previewSettingsGroupProfile(event)">
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="document.getElementById('settingsGroupProfileInput').click();">Change Image</button>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" class="form-control" id="settingsGroupNameInput" required>
                        </div>
                        <button type="button" id="viewMediaBtn" class="mt-2 mb-4 btn btn-primary w-100">View Media/Files/Links</button>
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label mb-0">Members</label>
                            <button id="addMemberBtn" type="button" class="btn btn-sm btn-primary" style="display:none;" onclick="openAddMemberModal()">Add Member</button>
                        </div>
                        <div id="settingsGroupMembers" class="overflow-auto" style="max-height:180px;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Add Member Modal -->
    <div class="modal fade" id="addMemberModal" tabindex="-1" aria-labelledby="addMemberModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addMemberModalLabel">Add Member to Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="addMemberSearch" class="form-control mb-3" placeholder="Search users...">
                    <div id="addMemberUserList" class="overflow-auto" style="max-height:220px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Group Settings Modal -->
    <div class="modal fade" id="groupSettingsModal" tabindex="-1" aria-labelledby="groupSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupSettingsModalLabel">Group Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="groupSettingsForm">
                    <div class="modal-body">
                        <div class="mb-3 text-center">
                            <label class="form-label">Group Profile Image</label><br>
                            <img id="settingsGroupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="rounded-circle border mb-2" style="width:70px;height:70px;object-fit:cover;">
                            <input type="file" id="settingsGroupProfileInput" accept="image/*" class="form-control d-none" onchange="previewSettingsGroupProfile(event)">
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="document.getElementById('settingsGroupProfileInput').click();">Change Image</button>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" class="form-control" id="settingsGroupNameInput" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Members</label>
                            <div id="settingsGroupMembers" class="overflow-auto" style="max-height:180px;"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-body p-0 text-center">
                    <img id="imagePreviewModalImg" src="" alt="Full View" style="max-width:98vw;max-height:80vh;border-radius:10px;box-shadow:0 4px 24px rgba(0,0,0,0.25);">
                </div>
            </div>
        </div>
    </div>
    <div id="mediaFilesLinksModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Group Media, Files & Links</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 d-flex gap-2">
                        <button class="media-tab btn btn-outline-primary" data-tab="images">Images</button>
                        <button class="media-tab btn btn-outline-primary" data-tab="videos">Videos</button>
                        <button class="media-tab btn btn-outline-primary" data-tab="files">Files</button>
                        <button class="media-tab btn btn-outline-primary" data-tab="links">Links</button>
                    </div>
                    <div id="mediaTabContent" style="max-height:350px;overflow-y:auto;"></div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
    <script>
        const currentUser = {
            id: <?php echo json_encode($currentUserId); ?>,
            type: 'safety',
            name: <?php echo json_encode($currentUserName); ?>
        };
        let selectedUser = null;
        let unreadCounts = {};
        let onlineUsers = {};
        let selectedGroup = null;
        let groupAdminId = null; // cache for current group

        function fetchUnreadCounts() {
            return fetch('../../ajax/messages_handler.php', {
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
            fetch('../../ajax/user_online.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'heartbeat',
                    user_id: currentUser.id,
                    user_type: currentUser.type
                })
            });
        }

        function fetchOnlineUsers() {
            return fetch('../../ajax/user_online.php?action=get_online')
                .then(res => res.json())
                .then(data => {
                    if (data.success) onlineUsers = data.online;
                    else onlineUsers = {};
                });
        }

        function renderUserList(users) {
            const list = document.getElementById('userList');
            list.innerHTML = '';
            users.forEach(user => {
                if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                const key = user.id + ':' + user.user_type;
                const count = unreadCounts[key] || 0;
                const badge = count > 0 ? `<span class='badge rounded-pill bg-danger ms-2'>${count}</span>` : '';
                const isOnline = onlineUsers[key] || false;
                const onlineDot = `<span style='display:inline-block;width:10px;height:10px;border-radius:50%;background:${isOnline ? '#22c55e' : '#d1d5db'};margin-left:6px;vertical-align:middle;'></span>`;
                const item = document.createElement('a');
                item.href = '#';
                item.className = 'list-group-item list-group-item-action d-flex align-items-center';
                item.innerHTML = `
                    <div class=\"avatar bg-secondary text-white rounded-circle me-3\" style=\"width:40px;height:40px;display:flex;align-items:center;justify-content:center;font-weight:bold;\">${user.profile_initial}</div>
                    <div class=\"flex-grow-1\">
                        <div class=\"d-flex justify-content-between\">
                            <span class=\"fw-semibold\">${user.name}${onlineDot}${badge}</span>
                            <small class=\"text-muted\">${user.type_label}</small>
                        </div>
                    </div>
                `;
                item.onclick = (e) => {
                    e.preventDefault();
                    selectUser(user);
                };
                list.appendChild(item);
            });
        }

        async function selectUser(user) {
            if (typeof closeGroupChat === 'function') closeGroupChat(); // Always close any previous group chat
            selectedGroup = null; // Clear group selection when selecting a user
            selectedUser = user;
            document.getElementById('receiver_id').value = user.id;
            document.getElementById('receiver_type').value = user.user_type;
            // Mark messages as seen
            await fetch('../../ajax/messages_handler.php', {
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
            document.getElementById('chatHeader').innerHTML = `
                <div class="d-flex align-items-center">
                    <div class="avatar bg-secondary text-white rounded-circle me-3" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${user.profile_initial}</div>
                    <div>
                        <div class="fw-semibold">${user.name}</div>
                        <small class="text-muted">${user.type_label}</small>
                    </div>
                </div>
            `;
            document.getElementById('messageInputArea').style.display = '';
            loadMessages();
            // Refresh unread counts after marking as seen
            await fetchUnreadCounts();
            loadUserList();
        }

        async function loadUserList() {
            await fetchUnreadCounts();
            fetch('../../ajax/messages_handler.php?action=get_users')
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
            fetch('../../ajax/messages_handler.php', {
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
                const align = isSent ? 'justify-content-end' : 'justify-content-start';
                const bubble = isSent ? 'bg-primary text-white ms-2' : 'bg-white me-2';
                const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : selectedUser.profile_initial;
                let attachmentHTML = '';
                if (msg.attachment) {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><img src='../../${msg.attachment}' alt='attachment' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='d-flex align-items-center bg-light p-2 rounded border mt-2'><i class='bi bi-paperclip text-primary fs-5 me-2'></i><a href='../../${msg.attachment}' target='_blank' class='text-primary text-decoration-none'>${filename}</a></div>`;
                    }
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="direct" title="Unsent"><i class="bi bi-trash"></i></button>`;
                }
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    msg.message;
                chat.innerHTML += `
                <div class="d-flex align-items-end mb-3 ${align}" data-msgid="${msg.id}">
                    ${!isSent ? `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                    <div>
                        <div class="${bubble} rounded-3 p-3 shadow-sm mb-1" style="min-width:180px;max-width:350px;">
                            ${messageContent}
                            ${attachmentHTML}
                            ${unsentBtn}
                        </div>
                        <small class="text-muted ms-2">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</small>
                    </div>
                    ${isSent ? `<div class="avatar bg-secondary text-white rounded-circle ms-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                </div>
            `;
            });
            // Only scroll if user was already at the bottom
            if (isAtBottom) {
                chat.scrollTop = chat.scrollHeight;
            }
        }

        // Load and render group list
        function loadGroupList() {
            // Fetch groups and unread counts in parallel
            Promise.all([
                fetch('../../ajax/get_groups.php').then(res => res.json()),
                fetch('../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_group_unread_counts',
                        user_id: currentUser.id
                    })
                }).then(res => res.json())
            ]).then(([groupData, unreadData]) => {
                const groupList = document.getElementById('groupList');
                groupList.innerHTML = '';
                const unreadCounts = (unreadData && unreadData.success) ? unreadData.counts : {};
                if (groupData.success && groupData.groups.length > 0) {
                    groupData.groups.forEach(group => {
                        let groupImg = group.image || 'media/assetlogo-removebg-preview.png';
                        if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../' + groupImg.replace(/^\/+/, '');
                        else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
                        const unread = unreadCounts[group.id] || 0;
                        const badge = unread > 0 ? `<span class='badge rounded-pill bg-danger ms-2'>${unread}</span>` : '';
                        const div = document.createElement('a');
                        div.href = '#';
                        div.className = 'list-group-item list-group-item-action d-flex align-items-center';
                        div.innerHTML = `
                            <img src="${groupImg}" alt="Group" class="rounded-circle border me-3" style="width:40px;height:40px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                            <div class="flex-grow-1 d-flex align-items-center justify-content-between">
                                <span class="fw-semibold">${group.name}</span>
                                ${badge}
                            </div>
                        `;
                        div.onclick = (e) => {
                            e.preventDefault();
                            selectGroup(group);
                        };
                        groupList.appendChild(div);
                    });
                } else {
                    groupList.innerHTML = '<div class="text-muted text-center py-4">No groups found.</div>';
                }
            });
        }

        // Select a group and load its messages
        async function selectGroup(group) {
            if (typeof closeGroupChat === 'function') closeGroupChat(); // Always close any previous group chat
            selectedUser = null; // Deselect direct user when selecting a group
            selectedGroup = group;
            // Mark all as read for this group
            await fetch('../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'mark_group_seen',
                    group_id: group.id,
                    user_id: currentUser.id
                })
            });
            renderGroupHeader(group); // Use the new header with settings button
            document.getElementById('chatHeader').style.display = '';
            document.getElementById('messageInputArea').style.display = '';
            loadGroupMessages();
            // Refresh group list to update unread badge
            loadGroupList();
        }

        // Fetch group messages
        function loadGroupMessages() {
            if (!selectedGroup) return;
            // Fetch admin_id first
            fetch('../../ajax/messages_handler.php', {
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
                    fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) renderGroupMessages(data.messages);
                        });
                });
        }

        // Render group messages
        function renderGroupMessages(messages) {
            const chat = document.getElementById('chatMessages');
            // Check if user is near the bottom before rendering
            const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
            chat.innerHTML = '';
            messages.forEach(msg => {
                const isSent = msg.sender_id == currentUser.id;
                const align = isSent ? 'justify-content-end' : 'justify-content-start';
                const bubble = isSent ? 'bg-primary text-white ms-2' : 'bg-white me-2';
                let avatarHTML = '';
                if (isSent) {
                    let profileImg = currentUser.profile_photo || currentUser.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                    if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                    else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                    avatarHTML = `<img src="${profileImg}" alt="Me" class="rounded-circle border ms-2" style="width:32px;height:32px;object-fit:cover;">`;
                } else {
                    const initial = msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?';
                    avatarHTML = `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`;
                }
                let attachmentHTML = '';
                if (msg.attachment) {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><img src='../../${msg.attachment}' alt='attachment' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='d-flex align-items-center bg-light p-2 rounded border mt-2'><i class='bi bi-paperclip text-primary fs-5 me-2'></i><a href='../../${msg.attachment}' target='_blank' class='text-primary text-decoration-none'>${filename}</a></div>`;
                    }
                }
                // Make links in message clickable and highlight mentions
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    highlightMentions((msg.message || '').replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-primary text-decoration-underline">$1</a>'));
                // Reply preview (if this message is a reply)
                let replyPreviewHTML = '';
                if (msg.reply_to && msg.reply_preview) {
                    replyPreviewHTML = `<div class='reply-quote alert alert-primary py-2 px-3 mb-2 small'><span class='fw-bold text-primary'>Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>`;
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="group" title="Unsent"><i class="bi bi-trash"></i></button>`;
                }
                // Reply button (for all messages except unsent)
                let replyBtn = '';
                if (msg.message !== 'Message unsent') {
                    replyBtn = `<button class="btn btn-link text-primary p-0 ms-2 reply-btn" data-id="${msg.id}" title="Reply"><i class="bi bi-reply"></i></button>`;
                }
                chat.innerHTML += `
            <div class="d-flex align-items-end mb-3 ${align}" data-msgid="${msg.id}">
                ${isSent ? '' : avatarHTML}
                <div>
                    ${replyPreviewHTML}
                    <div class="${bubble} rounded-3 p-3 shadow-sm mb-1" style="min-width:180px;max-width:350px;">
                        ${messageContent}
                        ${attachmentHTML}
                        ${unsentBtn}
                        ${replyBtn}
                    </div>
                    <small class="text-muted ms-2">${msg.sender_name || ''} • ${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</small>
                </div>
                ${isSent ? avatarHTML : ''}
            </div>
        `;
            });
            // Only scroll if user was already at the bottom
            if (isAtBottom) {
                chat.scrollTop = chat.scrollHeight;
            }
            // Add event listeners for unsent buttons
            document.querySelectorAll('.unsent-btn').forEach(btn => {
                btn.onclick = function(e) {
                    e.stopPropagation();
                    const msgId = this.getAttribute('data-id');
                    if (confirm('Unsent this message?')) {
                        fetch('../../ajax/messages_handler.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'unsent_group_message',
                                    message_id: msgId,
                                    user_id: currentUser.id
                                })
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    const msgDiv = this.closest('[data-msgid]');
                                    if (msgDiv) {
                                        msgDiv.querySelector('.chat-img-thumb,video,a').remove();
                                        msgDiv.querySelector('.reply-quote') && msgDiv.querySelector('.reply-quote').remove();
                                        msgDiv.querySelector('.reply-btn') && msgDiv.querySelector('.reply-btn').remove();
                                        msgDiv.querySelector('.unsent-btn') && msgDiv.querySelector('.unsent-btn').remove();
                                        msgDiv.querySelector('.rounded-3').innerHTML = `<span class="text-muted fst-italic">Message unsent</span>`;
                                    }
                                } else {
                                    alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                                }
                            });
                    }
                };
            });
            // Add event listeners for reply buttons
            document.querySelectorAll('.reply-btn').forEach(btn => {
                btn.onclick = function(e) {
                    e.stopPropagation();
                    const msgId = this.getAttribute('data-id');
                    const msg = messages.find(m => String(m.id) === String(msgId));
                    if (msg) {
                        replyToMsgId = msg.id;
                        showReplyPreview(msg);
                    }
                };
            });
        }

        function renderGroupHeader(group) {
            let groupImg = group.image || 'media/assetlogo-removebg-preview.png';
            if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../' + groupImg.replace(/^\/+/, '');
            else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
            document.getElementById('chatHeader').innerHTML = `
                <div class="d-flex align-items-center">
                    <img src="${groupImg}" alt="Group" class="rounded-circle border me-3" style="width:40px;height:40px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                    <div>
                        <div class="fw-semibold" id="groupHeaderName">${group.name}</div>
                        <small class="text-muted">Group Chat</small>
                    </div>
                </div>
                <button class="btn btn-link ms-auto" title="Group Settings" onclick="openGroupSettingsModal()"><i class="bi bi-gear fs-4"></i></button>
            `;
        }

        function openGroupSettingsModal() {
            if (!selectedGroup) return;
            let groupImg = selectedGroup.image || 'media/assetlogo-removebg-preview.png';
            if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../' + groupImg.replace(/^\/+/, '');
            else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
            document.getElementById('settingsGroupProfilePreview').src = groupImg;
            document.getElementById('settingsGroupNameInput').value = selectedGroup.name;
            fetch('../../ajax/messages_handler.php', {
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
                            let profileImg = member.profile_photo || member.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                            const isAdmin = data.admin_id && String(member.id) === String(data.admin_id);
                            const canRemove = data.admin_id && String(currentUser.id) === String(data.admin_id) && !isAdmin;
                            const div = document.createElement('div');
                            div.className = 'd-flex align-items-center mb-2 group-member-row';
                            div.innerHTML = `
                    <img src="${profileImg}" alt="Member" class="rounded-circle border me-2" style="width:32px;height:32px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                    <div style="flex:1;">
                        <div class="fw-semibold">${member.name}${isAdmin ? ' <span style=\'color:#007bff;font-weight:bold\'>- Admin</span>' : ''}</div>
                        <small class="text-muted">${member.user_type}</small>
                    </div>
                    ${canRemove ? `<button type='button' class='remove-member-btn' data-member-id='${member.id}' style='background:#fff0f0;color:#e53e3e;border:none;border-radius:6px;padding:4px 10px;font-size:0.95em;transition:background 0.2s;box-shadow:0 2px 8px rgba(229,62,62,0.08);margin-left:8px;cursor:pointer;'>Remove</button>` : ''}
`;
                            membersDiv.appendChild(div);
                        });
                        bindRemoveMemberButtons();
                    } else {
                        membersDiv.innerHTML = '<div class="text-muted text-center py-2">No members found.</div>';
                    }
                    // Remove any existing delete group button
                    const existingDeleteBtn = document.getElementById('deleteGroupBtn');
                    if (existingDeleteBtn) existingDeleteBtn.remove();
                    // Add delete group button if current user is admin
                    if (data.admin_id && String(currentUser.id) === String(data.admin_id)) {
                        const footer = document.getElementById('groupSettingsModal').querySelector('.modal-footer');
                        if (footer && !document.getElementById('deleteGroupBtn')) {
                            const deleteBtn = document.createElement('button');
                            deleteBtn.id = 'deleteGroupBtn';
                            deleteBtn.type = 'button';
                            deleteBtn.textContent = 'Delete Group';
                            deleteBtn.className = 'btn btn-danger me-auto';
                            deleteBtn.onclick = showDeleteGroupConfirm;
                            footer.prepend(deleteBtn);
                        }
                    }
                    // Add Leave Group button to header if not present
                    const header = document.getElementById('groupSettingsModal').querySelector('.modal-header');
                    if (header && !document.getElementById('leaveGroupBtn')) {
                        const leaveBtn = document.createElement('button');
                        leaveBtn.id = 'leaveGroupBtn';
                        leaveBtn.className = 'btn btn-danger btn-sm ms-2';
                        leaveBtn.style.fontWeight = 'bold';
                        leaveBtn.textContent = 'Leave Group';
                        leaveBtn.onclick = function() {
                            if (!selectedGroup || !selectedGroup.id) {
                                alert('No group selected.');
                                return;
                            }
                            if (!confirm('Are you sure you want to leave this group?')) return;
                            fetch('../../ajax/messages_handler.php', {
                                    method: 'POST',
                                    body: new URLSearchParams({
                                        action: 'leave_group',
                                        group_id: selectedGroup.id
                                    })
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success) {
                                        alert('You have left the group.');
                                        var modal = bootstrap.Modal.getInstance(document.getElementById('groupSettingsModal'));
                                        if (modal) modal.hide();
                                        loadGroupList();
                                        document.getElementById('chatHeader').style.display = 'none';
                                        document.getElementById('chatMessages').innerHTML = '';
                                    } else {
                                        alert(data.error || 'Failed to leave group.');
                                    }
                                });
                        };
                        header.appendChild(leaveBtn);
                    }
                    const addMemberBtn = document.getElementById('addMemberBtn');
                    if (addMemberBtn) {
                        if (data.admin_id && String(currentUser.id) === String(data.admin_id)) {
                            addMemberBtn.style.display = '';
                        } else {
                            addMemberBtn.style.display = 'none';
                        }
                    }
                });
            var modal = new bootstrap.Modal(document.getElementById('groupSettingsModal'));
            modal.show();
        }

        function previewSettingsGroupProfile(event) {
            const input = event.target;
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('settingsGroupProfilePreview').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Patch messageForm submit for group chat to include reply_to
        const messageForm = document.getElementById('messageForm');
        const origMessageFormSubmit = messageForm.onsubmit;
        messageForm.onsubmit = function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            if (selectedGroup) {
                formData.append('action', 'send_group_message');
                formData.append('group_id', selectedGroup.id);
                formData.append('sender_id', currentUser.id);
                if (replyToMsgId) formData.append('reply_to', replyToMsgId);
                fetch('../../ajax/messages_handler.php', {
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
                formData.append('receiver_id', selectedUser.id);
                formData.append('receiver_type', selectedUser.user_type);
                fetch('../../ajax/messages_handler.php', {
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
            } else {
                origMessageFormSubmit && origMessageFormSubmit.call(this, e);
            }
        };

        document.getElementById('groupSettingsForm').onsubmit = function(e) {
            e.preventDefault();
            const newName = document.getElementById('settingsGroupNameInput').value.trim();
            const newImg = document.getElementById('settingsGroupProfilePreview').src;
            if (!newName) {
                alert('Group name cannot be empty.');
                return;
            }
            fetch('../../ajax/update_group.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        group_id: selectedGroup.id,
                        group_name: newName,
                        group_image: newImg
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Group updated successfully!');
                        var modal = bootstrap.Modal.getInstance(document.getElementById('groupSettingsModal'));
                        modal.hide();
                        loadGroupList();
                        selectedGroup.name = newName;
                        selectedGroup.image = newImg;
                        renderGroupHeader(selectedGroup);
                    } else {
                        alert('Error updating group: ' + (data.error || 'Unknown error'));
                    }
                });
        };

        // Initial load
        loadUserList();
        sendHeartbeat();
        fetchOnlineUsers().then(loadUserList);
        // Real-time polling
        setInterval(() => {
            sendHeartbeat();
            fetchOnlineUsers().then(() => {
                // If group tab is active, refresh group list
                const groupTab = document.getElementById('group-tab');
                if (groupTab && groupTab.classList.contains('active')) loadGroupList();
                // If direct tab is active, refresh user list
                const directTab = document.getElementById('direct-tab');
                if (directTab && directTab.classList.contains('active')) loadUserList();
            });
            const groupTab = document.getElementById('group-tab');
            const directTab = document.getElementById('direct-tab');
            if (directTab && directTab.classList.contains('active') && selectedUser) loadMessages();
            if (groupTab && groupTab.classList.contains('active') && selectedGroup) loadGroupMessages();
        }, 5000);
        // User search
        const userSearch = document.getElementById('userSearch');
        userSearch.addEventListener('input', function() {
            fetch('../../ajax/messages_handler.php?action=get_users')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const q = userSearch.value.toLowerCase();
                        const filtered = data.users.filter(u => u.name.toLowerCase().includes(q) || u.type_label.toLowerCase().includes(q));
                        renderUserList(filtered);
                    }
                });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // --- Emoji Picker Integration ---
            const emojiBtn = document.getElementById('emojiBtn');
            const messageInput = document.getElementById('messageInput');
            if (!emojiBtn || !messageInput) return;
            // Create popover only once
            let emojiPopover = document.createElement('div');
            emojiPopover.style.position = 'absolute';
            emojiPopover.style.zIndex = '9999';
            emojiPopover.style.display = 'none';
            emojiPopover.innerHTML = '<emoji-picker></emoji-picker>';
            document.body.appendChild(emojiPopover);
            const emojiPicker = emojiPopover.querySelector('emoji-picker');
            // Show/hide picker on button click
            emojiBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const rect = emojiBtn.getBoundingClientRect();
                emojiPopover.style.display = 'block';
                setTimeout(function() {
                    const popoverHeight = emojiPopover.offsetHeight;
                    emojiPopover.style.left = (rect.left + window.scrollX) + 'px';
                    emojiPopover.style.top = (rect.top + window.scrollY - popoverHeight - 6) + 'px';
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
            // Hide picker on scroll
            window.addEventListener('scroll', function() {
                if (emojiPopover.style.display === 'block') {
                    emojiPopover.style.display = 'none';
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const groupTab = document.getElementById('group-tab');
            const chatMessages = document.getElementById('chatMessages');
            const messageInputArea = document.getElementById('messageInputArea');
            const chatHeader = document.getElementById('chatHeader');
            groupTab && groupTab.addEventListener('shown.bs.tab', function() {
                if (chatMessages) chatMessages.innerHTML = '';
                if (messageInputArea) messageInputArea.style.display = '';
                if (chatHeader) chatHeader.style.display = 'none';
                loadGroupList(); // Load group list when group tab is shown
            });
            const directTab = document.getElementById('direct-tab');
            directTab && directTab.addEventListener('shown.bs.tab', function() {
                if (chatMessages) chatMessages.innerHTML = '';
                if (messageInputArea) messageInputArea.style.display = '';
                if (chatHeader) chatHeader.style.display = 'none';
            });
        });

        // Group chat modal logic
        const groupProfileInput = document.getElementById('groupProfileInput');
        const groupProfilePreview = document.getElementById('groupProfilePreview');
        const groupNameInput = document.getElementById('groupNameInput');
        const groupUserList = document.getElementById('groupUserList');
        const newGroupForm = document.getElementById('newGroupForm');

        // Preview group image
        function previewGroupProfile(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    groupProfilePreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        }

        // Populate group user list
        function loadGroupUserList() {
            fetch('../../ajax/messages_handler.php?action=get_users')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        groupUserList.innerHTML = '';
                        data.users.forEach(user => {
                            if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                            let profileImg = user.profile_photo || user.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                            const div = document.createElement('div');
                            div.className = 'd-flex align-items-center gap-2 mb-2';
                            div.innerHTML = `
                        <input type="checkbox" name="group_members[]" value="${user.id}" class="form-check-input me-2">
                        <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;overflow:hidden;">
                            <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                        </div>
                        <div>
                            <p class="mb-0 text-sm fw-semibold">${user.name}</p>
                            <p class="mb-0 text-xs text-muted">${user.type_label || ''}</p>
                        </div>
                    `;
                            groupUserList.appendChild(div);
                        });
                    }
                });
        }

        document.getElementById('addGroupChatBtn').addEventListener('click', function() {
            groupProfilePreview.src = '../../media/assetlogo-removebg-preview.png';
            groupNameInput.value = '';
            loadGroupUserList();
            const modal = new bootstrap.Modal(document.getElementById('newGroupModal'));
            modal.show();
        });

        newGroupForm.onsubmit = function(e) {
            e.preventDefault();
            const groupName = groupNameInput.value.trim();
            const groupImage = groupProfilePreview.src;
            const members = Array.from(groupUserList.querySelectorAll('input[type="checkbox"]:checked')).map(cb => cb.value);
            if (!groupName) {
                alert('Group name is required.');
                return;
            }
            if (members.length === 0) {
                alert('Select at least one member.');
                return;
            }
            const params = new URLSearchParams();
            params.append('groupName', groupName);
            params.append('groupImage', groupImage);
            members.forEach(m => params.append('members[]', m));
            fetch('../../ajax/create_group.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: params
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Group created successfully!');
                        bootstrap.Modal.getInstance(document.getElementById('newGroupModal')).hide();
                        location.reload();
                    } else {
                        alert('Error creating group: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(() => {
                    alert('A network error occurred while creating the group.');
                });
        };

        // Add custom confirmation and alert modals for removing member
        const confirmModal = document.createElement('div');
        confirmModal.id = 'removeMemberConfirmModal';
        confirmModal.style.display = 'none';
        confirmModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:360px;animation:popIn 0.25s;">
                    <h4 style="color:#e53e3e;font-weight:bold;margin-bottom:1.2rem;">Remove Member?</h4>
                    <p style="color:#232946;margin-bottom:1.5rem;">Are you sure you want to remove this member from the group?</p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="cancelRemoveMemberBtn" style="background:#f3f3f3;color:#232946;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">Cancel</button>
                        <button id="confirmRemoveMemberBtn" style="background:#e53e3e;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;box-shadow:0 2px 8px rgba(229,62,62,0.13);">Remove</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(confirmModal);

        const alertModal = document.createElement('div');
        alertModal.id = 'removeMemberAlertModal';
        alertModal.style.display = 'none';
        alertModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:360px;animation:popIn 0.25s;">
                    <h4 style="color:#007bff;font-weight:bold;margin-bottom:1.2rem;">Member Removed</h4>
                    <p id="removeMemberAlertMsg" style="color:#232946;margin-bottom:1.5rem;"></p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="closeRemoveMemberAlertBtn" style="background:#007bff;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">OK</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(alertModal);

        function showRemoveMemberConfirm(memberId) {
            confirmModal.style.display = 'flex';
            setTimeout(() => confirmModal.style.opacity = 1, 10);
            document.getElementById('cancelRemoveMemberBtn').onclick = function() {
                confirmModal.style.display = 'none';
            };
            document.getElementById('confirmRemoveMemberBtn').onclick = function() {
                confirmModal.style.display = 'none';
                fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        body: new URLSearchParams({
                            action: 'remove_group_member',
                            group_id: selectedGroup.id,
                            member_id: memberId
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        showRemoveMemberAlert(data.success ? 'Member removed successfully.' : (data.error || 'Failed to remove member.'));
                        if (data.success) {
                            fetch('../../ajax/messages_handler.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'send_group_system_message',
                                    group_id: selectedGroup.id,
                                    message: `${currentUser.name} - Admin removed ${data.removed_name} from the group.`
                                })
                            });
                            setTimeout(() => {
                                openGroupSettingsModal();
                                loadGroupList();
                                loadGroupMessages();
                            }, 600);
                        }
                    });
            };
        }

        function showRemoveMemberAlert(msg) {
            document.getElementById('removeMemberAlertMsg').textContent = msg;
            alertModal.style.display = 'flex';
            setTimeout(() => alertModal.style.opacity = 1, 10);
            document.getElementById('closeRemoveMemberAlertBtn').onclick = function() {
                alertModal.style.display = 'none';
                window.location.href = 'messages.php';
            };
        }

        function bindRemoveMemberButtons() {
            document.querySelectorAll('.remove-member-btn').forEach(btn => {
                btn.onclick = function(e) {
                    const memberId = this.getAttribute('data-member-id');
                    showRemoveMemberConfirm(memberId);
                };
            });
        }

        // Add custom confirmation and alert modals for deleting group
        const deleteGroupConfirmModal = document.createElement('div');
        deleteGroupConfirmModal.id = 'deleteGroupConfirmModal';
        deleteGroupConfirmModal.style.display = 'none';
        deleteGroupConfirmModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:360px;animation:popIn 0.25s;">
                    <h4 style="color:#e53e3e;font-weight:bold;margin-bottom:1.2rem;">Delete Group?</h4>
                    <p style="color:#232946;margin-bottom:1.5rem;">Are you sure you want to delete this group chat? This action cannot be undone and all members will lose access.</p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="cancelDeleteGroupBtn" class="btn btn-secondary">Cancel</button>
                        <button id="confirmDeleteGroupBtn" class="btn btn-danger">Delete</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(deleteGroupConfirmModal);

        const deleteGroupAlertModal = document.createElement('div');
        deleteGroupAlertModal.id = 'deleteGroupAlertModal';
        deleteGroupAlertModal.style.display = 'none';
        deleteGroupAlertModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:360px;animation:popIn 0.25s;">
                    <h4 style="color:#007bff;font-weight:bold;margin-bottom:1.2rem;">Group Deleted</h4>
                    <p id="deleteGroupAlertMsg" style="color:#232946;margin-bottom:1.5rem;">The group chat has been deleted for all members.</p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="closeDeleteGroupAlertBtn" class="btn btn-primary">OK</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(deleteGroupAlertModal);

        function showDeleteGroupConfirm() {
            deleteGroupConfirmModal.style.display = 'flex';
            setTimeout(() => deleteGroupConfirmModal.style.opacity = 1, 10);
            document.getElementById('cancelDeleteGroupBtn').onclick = function() {
                deleteGroupConfirmModal.style.display = 'none';
            };
            document.getElementById('confirmDeleteGroupBtn').onclick = function() {
                deleteGroupConfirmModal.style.display = 'none';
                // Call backend to delete group
                fetch('../../ajax/messages_handler.php', {
                        method: 'POST',
                        body: new URLSearchParams({
                            action: 'delete_group',
                            group_id: selectedGroup.id
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        showDeleteGroupAlert(data.success ? 'The group chat has been deleted for all members.' : (data.error || 'Failed to delete group.'));
                    });
            };
        }

        function showDeleteGroupAlert(msg) {
            document.getElementById('deleteGroupAlertMsg').textContent = msg;
            deleteGroupAlertModal.style.display = 'flex';
            setTimeout(() => deleteGroupAlertModal.style.opacity = 1, 10);
            document.getElementById('closeDeleteGroupAlertBtn').onclick = function() {
                deleteGroupAlertModal.style.display = 'none';
                window.location.href = 'messages.php';
            };
        }

        // Add Add Member Modal logic
        function openAddMemberModal() {
            var modal = new bootstrap.Modal(document.getElementById('addMemberModal'));
            modal.show();
            loadAddMemberUserList();
        }

        function loadAddMemberUserList() {
            fetch('../../ajax/messages_handler.php?action=get_users')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        fetch('../../ajax/messages_handler.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'get_group_members',
                                    group_id: selectedGroup.id
                                })
                            })
                            .then(res => res.json())
                            .then(groupData => {
                                const groupMemberIds = groupData.success ? groupData.members.map(m => String(m.id)) : [];
                                const userList = document.getElementById('addMemberUserList');
                                userList.innerHTML = '';
                                data.users.forEach(user => {
                                    if (groupMemberIds.includes(String(user.id))) return;
                                    const div = document.createElement('div');
                                    div.className = 'd-flex align-items-center justify-content-between p-2 border rounded mb-2';
                                    div.innerHTML = `
                                  <div class="d-flex align-items-center">
                                    <div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${user.profile_initial}</div>
                                    <div>
                                      <div class="fw-semibold">${user.name}</div>
                                      <small class="text-muted">${user.type_label}</small>
                                    </div>
                                  </div>
                                  <button class="btn btn-sm btn-success add-member-confirm-btn" data-user-id="${user.id}" data-user-name="${user.name}">Add</button>
                                `;
                                    userList.appendChild(div);
                                });
                                // Add event listeners
                                document.querySelectorAll('.add-member-confirm-btn').forEach(btn => {
                                    btn.onclick = function() {
                                        const userId = this.getAttribute('data-user-id');
                                        const userName = this.getAttribute('data-user-name');
                                        showAddMemberConfirm(userId, userName);
                                    };
                                });
                            });
                    }
                });
        }
        document.getElementById('addMemberSearch').addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('#addMemberUserList > div').forEach(div => {
                const name = div.querySelector('.fw-semibold').textContent.toLowerCase();
                div.style.display = name.includes(q) ? '' : 'none';
            });
        });
        // Add custom confirmation and alert modals for adding member
        const addMemberConfirmModal = document.createElement('div');
        addMemberConfirmModal.id = 'addMemberConfirmModal';
        addMemberConfirmModal.style.display = 'none';
        addMemberConfirmModal.innerHTML = `
  <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
    <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:340px;animation:popIn 0.25s;">
      <h4 style="color:#2563eb;font-weight:bold;margin-bottom:1.2rem;">Add Member?</h4>
      <p id="addMemberConfirmMsg" style="color:#232946;margin-bottom:1.5rem;"></p>
      <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
        <button id="cancelAddMemberBtn" class="btn btn-secondary">Cancel</button>
        <button id="confirmAddMemberBtn" class="btn btn-primary">Add</button>
      </div>
    </div>
  </div>
`;
        document.body.appendChild(addMemberConfirmModal);
        const addMemberAlertModal = document.createElement('div');
        addMemberAlertModal.id = 'addMemberAlertModal';
        addMemberAlertModal.style.display = 'none';
        addMemberAlertModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:340px;animation:popIn 0.25s;">
                    <h4 style="color:#2563eb;font-weight:bold;margin-bottom:1.2rem;">Member Added</h4>
                    <p id="addMemberAlertMsg" style="color:#232946;margin-bottom:1.5rem;"></p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="closeAddMemberAlertBtn" class="btn btn-primary">OK</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(addMemberAlertModal);

        function showAddMemberConfirm(userId, userName) {
            document.getElementById('addMemberConfirmMsg').textContent = `Are you sure you want to add ${userName} to the group?`;
            addMemberConfirmModal.style.display = 'flex';
            setTimeout(() => addMemberConfirmModal.style.opacity = 1, 10);
            document.getElementById('cancelAddMemberBtn').onclick = function() {
                addMemberConfirmModal.style.display = 'none';
            };
            document.getElementById('confirmAddMemberBtn').onclick = function() {
                addMemberConfirmModal.style.display = 'none';
                addMemberToGroup(userId, userName);
            };
        }

        function showAddMemberAlert(msg) {
            document.getElementById('addMemberAlertMsg').textContent = msg;
            addMemberAlertModal.style.display = 'flex';
            setTimeout(() => addMemberAlertModal.style.opacity = 1, 10);
            document.getElementById('closeAddMemberAlertBtn').onclick = function() {
                addMemberAlertModal.style.display = 'none';
                window.location.href = 'messages.php';
            };
        }

        function addMemberToGroup(userId, userName) {
            fetch('../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'add_group_member',
                        group_id: selectedGroup.id,
                        user_id: userId,
                        current_user_id: currentUser.id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Send system message (visible in chat)
                        fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'send_group_system_message',
                                group_id: selectedGroup.id,
                                message: `${userName} was added to the group.`
                            })
                        }).then(() => {
                            showAddMemberAlert(`${userName} was successfully added to the group.`);
                            var modal = bootstrap.Modal.getInstance(document.getElementById('addMemberModal'));
                            if (modal) modal.hide();
                            openGroupSettingsModal();
                            loadGroupMessages();
                        });
                    } else {
                        showAddMemberAlert('Failed to add member: ' + (data.error || 'Unknown error'));
                    }
                });
        }

        // --- Mention Dropdown for Group Chat ---
        let groupMembersForMentions = [];
        let mentionDropdown = null;

        function setupMentionDropdown() {
            const input = document.getElementById('messageInput');
            if (!input) return;
            // Remove any existing dropdown
            if (mentionDropdown) mentionDropdown.remove();
            mentionDropdown = document.createElement('div');
            mentionDropdown.id = 'mentionDropdown';
            mentionDropdown.style.position = 'absolute';
            mentionDropdown.style.background = '#fff';
            mentionDropdown.style.border = '1px solid #ccc';
            mentionDropdown.style.borderRadius = '6px';
            mentionDropdown.style.boxShadow = '0 2px 8px rgba(0,0,0,0.08)';
            mentionDropdown.style.zIndex = '9999';
            mentionDropdown.style.display = 'none';
            mentionDropdown.style.minWidth = '180px';
            mentionDropdown.style.maxHeight = '180px';
            mentionDropdown.style.overflowY = 'auto';
            mentionDropdown.style.fontSize = '0.98em';
            mentionDropdown.style.padding = '4px 0';
            document.body.appendChild(mentionDropdown);

            input.addEventListener('input', function(e) {
                if (!selectedGroup) return;
                const cursorPos = input.selectionStart;
                const text = input.value.substring(0, cursorPos);
                const atIdx = text.lastIndexOf('@');
                if (atIdx === -1 || (atIdx > 0 && /\S/.test(text[atIdx - 1]))) {
                    mentionDropdown.style.display = 'none';
                    return;
                }
                const query = text.substring(atIdx + 1).toLowerCase();
                const filtered = groupMembersForMentions.filter(m => m.name.toLowerCase().includes(query));
                if (filtered.length === 0) {
                    mentionDropdown.style.display = 'none';
                    return;
                }
                mentionDropdown.innerHTML = filtered.map(m => `<div class='mention-item' data-name="${m.name}">@${m.name}</div>`).join('');
                const rect = input.getBoundingClientRect();
                mentionDropdown.style.left = (rect.left + window.scrollX) + 'px';
                mentionDropdown.style.top = (rect.bottom + window.scrollY + 2) + 'px';
                mentionDropdown.style.display = 'block';
                // Click handler
                mentionDropdown.querySelectorAll('.mention-item').forEach(item => {
                    item.onclick = function() {
                        const name = this.getAttribute('data-name');
                        const before = input.value.substring(0, atIdx);
                        const after = input.value.substring(cursorPos);
                        input.value = before + '@' + name + ' ' + after;
                        input.focus();
                        mentionDropdown.style.display = 'none';
                    };
                });
            });
            // Hide dropdown on blur/click outside
            document.addEventListener('mousedown', function(e) {
                if (mentionDropdown.style.display === 'block' && !mentionDropdown.contains(e.target) && e.target !== input) {
                    mentionDropdown.style.display = 'none';
                }
            });
        }

        // Fetch group members for mentions when a group is selected
        async function fetchGroupMembersForMentions(groupId) {
            const res = await fetch('../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'get_group_members',
                    group_id: groupId
                })
            });
            const data = await res.json();
            if (data.success && data.members) {
                groupMembersForMentions = data.members.map(m => ({
                    id: m.id,
                    name: m.name
                }));
            } else {
                groupMembersForMentions = [];
            }
        }

        // Patch selectGroup to fetch members for mentions and setup dropdown
        const originalSelectGroup = selectGroup;
        selectGroup = async function(group) {
            await fetchGroupMembersForMentions(group.id);
            setupMentionDropdown();
            return originalSelectGroup.apply(this, arguments);
        };

        // --- Highlight @mentions in group messages ---
        function highlightMentions(text) {
            if (!groupMembersForMentions.length) return text;
            groupMembersForMentions.forEach(member => {
                // Use regex to match @Name (word boundary)
                const regex = new RegExp('(@' + member.name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')(?![\w@])', 'g');
                text = text.replace(regex, '<span class="mention-highlight">$1</span>');
            });
            return text;
        }
        // Add mention highlight style
        const mentionStyle = document.createElement('style');
        mentionStyle.innerHTML = `.mention-highlight { background: #e0e7ff; color: #2563eb; font-weight: 600; border-radius: 4px; padding: 0 4px; }`;
        document.head.appendChild(mentionStyle);
        // Patch renderGroupMessages to highlight mentions
        const originalRenderGroupMessages = renderGroupMessages;
        renderGroupMessages = function(messages) {
            // Patch groupMembersForMentions if not set
            if (!groupMembersForMentions.length && selectedGroup) {
                fetchGroupMembersForMentions(selectedGroup.id);
            }
            const chat = document.getElementById('chatMessages');
            // Check if user is near the bottom before rendering
            const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
            chat.innerHTML = '';
            messages.forEach(msg => {
                const isSent = msg.sender_id == currentUser.id;
                const align = isSent ? 'justify-content-end' : 'justify-content-start';
                const bubble = isSent ? 'bg-primary text-white ms-2' : 'bg-white me-2';
                let avatarHTML = '';
                if (isSent) {
                    let profileImg = currentUser.profile_photo || currentUser.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                    if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                    else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                    avatarHTML = `<img src="${profileImg}" alt="Me" class="rounded-circle border ms-2" style="width:32px;height:32px;object-fit:cover;">`;
                } else {
                    const initial = msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?';
                    avatarHTML = `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`;
                }
                let attachmentHTML = '';
                if (msg.attachment) {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><img src='../../${msg.attachment}' alt='attachment' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='d-flex align-items-center bg-light p-2 rounded border mt-2'><i class='bi bi-paperclip text-primary fs-5 me-2'></i><a href='../../${msg.attachment}' target='_blank' class='text-primary text-decoration-none'>${filename}</a></div>`;
                    }
                }
                // Make links in message clickable and highlight mentions
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    highlightMentions((msg.message || '').replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-primary text-decoration-underline">$1</a>'));
                // Reply preview (if this message is a reply)
                let replyPreviewHTML = '';
                if (msg.reply_to && msg.reply_preview) {
                    replyPreviewHTML = `<div class='reply-quote alert alert-primary py-2 px-3 mb-2 small'><span class='fw-bold text-primary'>Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>`;
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="group" title="Unsent"><i class="bi bi-trash"></i></button>`;
                }
                // Reply button (for all messages except unsent)
                let replyBtn = '';
                if (msg.message !== 'Message unsent') {
                    replyBtn = `<button class="btn btn-link text-primary p-0 ms-2 reply-btn" data-id="${msg.id}" title="Reply"><i class="bi bi-reply"></i></button>`;
                }
                chat.innerHTML += `
            <div class="d-flex align-items-end mb-3 ${align}" data-msgid="${msg.id}">
                ${isSent ? '' : avatarHTML}
                <div>
                    ${replyPreviewHTML}
                    <div class="${bubble} rounded-3 p-3 shadow-sm mb-1" style="min-width:180px;max-width:350px;">
                        ${messageContent}
                        ${attachmentHTML}
                        ${unsentBtn}
                        ${replyBtn}
                    </div>
                    <small class="text-muted ms-2">${msg.sender_name || ''} • ${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</small>
                </div>
                ${isSent ? avatarHTML : ''}
            </div>
        `;
            });
            // Only scroll if user was already at the bottom
            if (isAtBottom) {
                chat.scrollTop = chat.scrollHeight;
            }
            // Add event listeners for unsent buttons
            document.querySelectorAll('.unsent-btn').forEach(btn => {
                btn.onclick = function(e) {
                    e.stopPropagation();
                    const msgId = this.getAttribute('data-id');
                    if (confirm('Unsent this message?')) {
                        fetch('../../ajax/messages_handler.php', {
                                method: 'POST',
                                body: new URLSearchParams({
                                    action: 'unsent_group_message',
                                    message_id: msgId,
                                    user_id: currentUser.id
                                })
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success) {
                                    const msgDiv = this.closest('[data-msgid]');
                                    if (msgDiv) {
                                        msgDiv.querySelector('.chat-img-thumb,video,a').remove();
                                        msgDiv.querySelector('.reply-quote') && msgDiv.querySelector('.reply-quote').remove();
                                        msgDiv.querySelector('.reply-btn') && msgDiv.querySelector('.reply-btn').remove();
                                        msgDiv.querySelector('.unsent-btn') && msgDiv.querySelector('.unsent-btn').remove();
                                        msgDiv.querySelector('.rounded-3').innerHTML = `<span class="text-muted fst-italic">Message unsent</span>`;
                                    }
                                } else {
                                    alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                                }
                            });
                    }
                };
            });
            // Add event listeners for reply buttons
            document.querySelectorAll('.reply-btn').forEach(btn => {
                btn.onclick = function(e) {
                    e.stopPropagation();
                    const msgId = this.getAttribute('data-id');
                    const msg = messages.find(m => String(m.id) === String(msgId));
                    if (msg) {
                        replyToMsgId = msg.id;
                        showReplyPreview(msg);
                    }
                };
            });
        };

        // --- Threaded Reply Support for Group Chat ---
        let replyToMsgId = null;
        let replyToPreviewDiv = null;

        function showReplyPreview(msg) {
            if (replyToPreviewDiv) replyToPreviewDiv.remove();
            replyToPreviewDiv = document.createElement('div');
            replyToPreviewDiv.className = 'reply-preview alert alert-primary py-2 px-3 mb-2 d-flex align-items-center';
            replyToPreviewDiv.innerHTML = `
                <div class="flex-grow-1">
                    <div class="small fw-bold text-primary">Replying to: ${msg.sender_name || 'User'}</div>
                    <div class="small text-muted text-truncate" style="max-width:220px;">${msg.message ? msg.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>
                </div>
                <button type="button" class="btn btn-sm btn-link text-danger ms-3 p-0" id="cancelReplyBtn">&times;</button>
            `;
            const inputArea = document.getElementById('messageInputArea');
            inputArea.insertBefore(replyToPreviewDiv, inputArea.firstChild);
            document.getElementById('cancelReplyBtn').onclick = function() {
                replyToMsgId = null;
                replyToPreviewDiv.remove();
                replyToPreviewDiv = null;
            };
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatMessages').addEventListener('click', function(e) {
                if (e.target.classList.contains('chat-img-thumb')) {
                    document.getElementById('imagePreviewModalImg').src = e.target.getAttribute('data-full');
                    const modal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
                    modal.show();
                }
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatMessages').addEventListener('click', function(e) {
                if (e.target.closest('.unsent-btn')) {
                    const btn = e.target.closest('.unsent-btn');
                    const msgId = btn.getAttribute('data-id');
                    const msgType = btn.getAttribute('data-type');
                    if (confirm('Unsent this message?')) {
                        fetch('../../ajax/messages_handler.php', {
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
                                    if (msgType === 'group') loadGroupMessages();
                                    else loadMessages();
                                } else {
                                    alert(data.error || 'Failed to unsent message.');
                                }
                            });
                    }
                }
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var viewMediaBtn = document.getElementById('viewMediaBtn');
            if (viewMediaBtn) {
                viewMediaBtn.onclick = function() {
                    var modal = new bootstrap.Modal(document.getElementById('mediaFilesLinksModal'));
                    modal.show();
                    loadMediaFilesLinksTabs('images');
                };
            }
            document.querySelectorAll('.media-tab').forEach(tab => {
                tab.onclick = function() {
                    document.querySelectorAll('.media-tab').forEach(t => t.classList.remove('active'));
                    this.classList.add('active');
                    loadMediaFilesLinksTabs(this.getAttribute('data-tab'));
                };
            });
        });

        function loadMediaFilesLinksTabs(tab) {
            // Fetch all group messages for selectedGroup
            fetch('../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        action: 'get_group_messages',
                        group_id: selectedGroup.id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (!data.success) return;
                    const messages = data.messages || [];
                    let html = '';
                    if (tab === 'images') {
                        const imgs = messages.filter(m => m.attachment && ["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
                        if (imgs.length === 0) html = '<div class="text-muted text-center py-4">No images found.</div>';
                        else html = `<div class='row g-2'>` + imgs.map(m => `<div class='col-4'><a href='../../${m.attachment}' target='_blank'><img src='../../${m.attachment}' alt='Image' class='img-fluid rounded border'></a></div>`).join('') + '</div>';
                    } else if (tab === 'videos') {
                        const vids = messages.filter(m => m.attachment && ["mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
                        if (vids.length === 0) html = '<div class="text-muted text-center py-4">No videos found.</div>';
                        else html = vids.map(m => `<video src='../../${m.attachment}' controls style='max-width:100%;max-height:180px;border-radius:8px;margin-bottom:8px;'></video>`).join('');
                    } else if (tab === 'files') {
                        const files = messages.filter(m => m.attachment && !["jpg", "jpeg", "png", "gif", "bmp", "webp", "mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
                        if (files.length === 0) html = '<div class="text-muted text-center py-4">No files found.</div>';
                        else html = files.map(m => `<div class='mb-2'><i class='bi bi-paperclip text-primary'></i> <a href='../../${m.attachment}' target='_blank' class='text-primary'>${m.attachment.split('/').pop()}</a></div>`).join('');
                    } else if (tab === 'links') {
                        let links = [];
                        messages.forEach(m => {
                            const urlRegex = /(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi;
                            let match;
                            while ((match = urlRegex.exec(m.message || '')) !== null) {
                                links.push(match[1]);
                            }
                        });
                        if (links.length === 0) html = '<div class="text-muted text-center py-4">No links found.</div>';
                        else html = links.map(l => `<div class='mb-2'><a href='${l}' target='_blank' class='text-primary text-decoration-underline break-all'>${l}</a></div>`).join('');
                    }
                    document.getElementById('mediaTabContent').innerHTML = html;
                });
        }
    </script>

    <!-- Message Notification System -->
    <audio id="notificationSound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <script>
        // Audio context for Web Audio API
        let audioContext = null;
        let audioPermissionGranted = false;
        let lastMessageCount = 0;
        let messageNotificationInterval;

        // Request audio permission on user interaction
        function requestAudioPermission() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }
            
            audioPermissionGranted = true;
            console.log('✅ Audio permission granted');
        }

        // Add event listeners for audio permission
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('Attempting to play notification sound...');
            
            // Try HTML5 audio first (messenger.mp3)
            try {
                const notificationSound = document.getElementById('notificationSound');
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    notificationSound.volume = 0.5;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('✅ HTML5 audio notification played successfully');
                        }).catch(e => {
                            console.log('❌ HTML5 audio failed:', e);
                            // Fallback to Web Audio API
                            playWebAudioFallback();
                        });
                    }
                } else {
                    console.log('⚠️ No notification sound element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            } catch (e) {
                console.log('❌ Audio error, using Web Audio fallback:', e);
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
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

                    console.log('✅ Web Audio fallback played successfully');
                } catch (e) {
                    console.log('❌ Web Audio fallback failed:', e);
                    // Final fallback - create simple beep
                    createSimpleBeep();
                }
            } else {
                console.log('⚠️ Web Audio not available, using simple beep');
                createSimpleBeep();
            }
        }

        // Simple beep fallback
        function createSimpleBeep() {
            try {
                const tempAudio = new Audio('tone/messenger.mp3');
                tempAudio.volume = 0.5;
                tempAudio.play().then(() => {
                    console.log('✅ Simple beep fallback played successfully');
                }).catch(e => {
                    console.log('❌ Simple beep fallback failed:', e);
                    // Final fallback - browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message' });
                        console.log('✅ Browser notification sent');
                    }
                });
            } catch (e) {
                console.log('❌ All audio methods failed:', e);
            }
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'safety'); ?>;

            if (!currentUserId) {
                console.log('⚠️ No current user ID found');
                return;
            }
            
            console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

            // Fetch both direct and group unread message counts
            Promise.all([
                    // Direct messages
                    fetch('../../ajax/messages_handler.php', {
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
                    fetch('../../ajax/messages_handler.php', {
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

                    if (totalUnreadCount > lastMessageCount && lastMessageCount > 0) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;
                        console.log(`🎉 New messages detected: ${newMessagesCount}`);

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast if function exists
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

        // Test buttons (invisible, development only)
        const isDevelopment = window.location.hostname === 'localhost' || 
                            window.location.hostname === '127.0.0.1' || 
                            window.location.hostname.includes('test');
        
        if (isDevelopment) {
            // Add test sound button
            const testSoundBtn = document.createElement('button');
            testSoundBtn.innerHTML = '🔊';
            testSoundBtn.title = 'Test Sound (Ctrl+Shift+S)';
            testSoundBtn.style.cssText = `
                position: fixed; top: 10px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testSoundBtn.onmouseenter = () => testSoundBtn.style.opacity = '0.8';
            testSoundBtn.onmouseleave = () => testSoundBtn.style.opacity = '0.1';
            testSoundBtn.onclick = playNotificationSound;
            document.body.appendChild(testSoundBtn);

            // Add test message check button
            const testMsgBtn = document.createElement('button');
            testMsgBtn.innerHTML = '📨';
            testMsgBtn.title = 'Test Message Check (Ctrl+Shift+M)';
            testMsgBtn.style.cssText = `
                position: fixed; top: 30px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testMsgBtn.onmouseenter = () => testMsgBtn.style.opacity = '0.8';
            testMsgBtn.onmouseleave = () => testMsgBtn.style.opacity = '0.1';
            testMsgBtn.onclick = checkForNewMessages;
            document.body.appendChild(testMsgBtn);

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey && e.shiftKey && e.key === 'S') {
                    e.preventDefault();
                    playNotificationSound();
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                    e.preventDefault();
                    checkForNewMessages();
                }
            });
        }
    </script>
</body>

</html>