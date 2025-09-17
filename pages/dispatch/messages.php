<?php
session_start();
require_once '../../config/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$currentUserId = $_SESSION['admin_id'];
$currentUserName = $_SESSION['admin_name'] ?? '';
$currentUserType = $_SESSION['user_type'] ?? 'dispatch';

// Get all users for the new group modal
$stmt = $conn->prepare("SELECT id, name FROM tbluser ORDER BY name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dispatch Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .chat-container {
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        .chat-container .sidebar {
            width: 320px;
            background-color: #232946;
            display: flex;
            flex-direction: column;
            border-right: 1px solid #2a2a45;
            border-radius: 16px 0 0 16px;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
        }

        .chat-container .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid #2a2a45;
        }

        .chat-container .search-bar {
            background-color: #2a2a45;
            border: none;
            border-radius: 10px;
            color: #e0e0e0;
        }

        .chat-container .search-bar::placeholder {
            color: #7a7a8c;
        }

        .chat-container .sidebar-nav {
            padding: 1rem;
            border-bottom: 1px solid #2a2a45;
        }

        .chat-container .contact-list {
            flex-grow: 1;
            overflow-y: auto;
        }

        .chat-container .contact-item,
        .chat-container .group-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            cursor: pointer;
            border-bottom: 1px solid #2a2a45;
            transition: background-color 0.2s;
        }

        .chat-container .contact-item.active,
        .chat-container .group-item.active {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }

        .chat-container .contact-item:hover,
        .chat-container .group-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .chat-container .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            margin-right: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .chat-container .avatar.jd {
            background-color: #7b2cbf;
        }

        .chat-container .avatar.ms {
            background-color: #e63946;
        }

        .chat-container .contact-info {
            flex-grow: 1;
        }

        .chat-container .contact-name {
            font-weight: 600;
        }

        .chat-container .contact-role {
            font-size: 0.85rem;
            color: #7a7a8c;
        }

        .chat-container .chat-main {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .chat-container .chat-header {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            background-color: #232946;
            border-bottom: 1px solid #2a2a45;
        }

        .chat-container .chat-title {
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }

        .chat-container .chat-members {
            font-size: 0.9rem;
            color: #7a7a8c;
        }

        .chat-container .chat-actions i {
            margin-left: 1.5rem;
            cursor: pointer;
        }

        .chat-container .chat-body {
            flex-grow: 1;
            padding: 2rem;
            overflow-y: auto;
            background: #18182f;
        }

        .chat-container .message-row {
            display: flex;
            align-items: flex-end;
            gap: 0.6rem;
            margin-bottom: 1.2rem;
        }

        .chat-container .message-row.outgoing {
            flex-direction: row-reverse;
        }

        .chat-container .message-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #007bff 60%, #00f3ff 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
        }

        .chat-container .message-bubble {
            max-width: 65vw;
            padding: 1rem 1.3rem;
            border-radius: 18px;
            position: relative;
            font-size: 1rem;
            word-break: break-word;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.13);
            border: 1.5px solid rgba(0, 123, 255, 0.10);
            margin-bottom: 2px;
            overflow-wrap: break-word;
            white-space: pre-line;
        }

        .chat-container .message-row.outgoing .message-bubble {
            background: linear-gradient(135deg, #007bff 60%, #00f3ff 100%);
            color: #232946;
            margin-right: 0.2rem;
            margin-left: 0;
        }

        .chat-container .message-row.incoming .message-bubble {
            background: rgba(255, 255, 255, 0.13);
            color: #fff;
            margin-left: 0.2rem;
            margin-right: 0;
        }

        .chat-container .message-meta {
            font-size: 0.8rem;
            color: #a0aec0;
            margin-top: 0.3rem;
            text-align: right;
        }

        .chat-container .chat-footer {
            padding: 1.5rem;
            background-color: #232946;
            border-top: 1px solid #2a2a45;
        }

        .chat-container .message-input {
            background-color: #2a2a45;
            border: none;
            border-radius: 10px;
            color: #e0e0e0;
            padding: 0.75rem 1.25rem;
        }

        .chat-container .message-input::placeholder {
            color: #7a7a8c;
        }

        .chat-container .btn-send {
            background-color: #007bff;
            border: none;
            border-radius: 10px;
            color: white;
        }

        /* Attachment Styles */
        .chat-container .message-attachment {
            background-color: #2a2a45;
            border-radius: 20px;
            border-top-left-radius: 0;
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
        }

        .chat-container .attachment-icon {
            font-size: 2rem;
            color: #eebbc3;
            margin-right: 1rem;
        }

        .chat-container .attachment-info {
            flex-grow: 1;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .chat-container .attachment-name {
            font-weight: 600;
        }

        .chat-container .attachment-size {
            font-size: 0.8rem;
            color: #7a7a8c;
        }

        .chat-container .attachment-download {
            color: #a3cef1;
            font-size: 1.2rem;
            margin-left: 1rem;
        }

        /* Main Sidebar Styles - Matching Dashboard */
        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }

        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }

        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }

        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }

        /* Message notification badge styles */
        .sidebar .nav-link {
            position: relative;
        }

        .sidebar .nav-link .badge {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.7rem;
            padding: 0.25em 0.5em;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Chat Sidebar Styles */
        .chat-container .sidebar {
            width: 320px;
            background-color: #161625;
            display: flex;
            flex-direction: column;
            border-right: 1px solid #2a2a45;
        }

        .modal-content {
            color: #212529;
        }

        /* Layout styles to ensure proper sidebar integration */
        /* Ensure the main content area takes full height */
        main.col-md-10 {
            height: 100vh;
            overflow: hidden;
        }

        /* Make sure the chat container takes full height */
        .chat-container {
            height: 100vh;
            display: flex;
        }

        /* Responsive styles matching dashboard */
        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
                padding: 1rem;
                border-radius: 0 0 24px 24px;
            }
        }
    </style>
</head>

<body>
    <!-- Message Notification Bar -->
    <?php include 'includes/message_notification.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            <!-- Chat Main -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="chat-container">
                    <!-- Chat Sidebar -->
                    <div class="sidebar">
                        <div class="sidebar-header">
                            <input type="text" id="userSearch" class="form-control search-bar" placeholder="Search users...">
                        </div>
                        <div class="sidebar-nav">
                            <ul class="nav nav-pills nav-fill">
                                <li class="nav-item">
                                    <a class="nav-link active" data-bs-toggle="tab" href="#contacts">Contacts</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" data-bs-toggle="tab" href="#groups">Groups</a>
                                </li>
                            </ul>
                        </div>
                        <div class="tab-content contact-list">
                            <div class="tab-pane fade show active" id="contacts">
                                <div id="userList"></div>
                            </div>
                            <div class="tab-pane fade" id="groups">
                                <div class="d-flex flex-column gap-2 p-2">
                                    <button id="addGroupChatBtn" class="btn btn-primary mb-2" data-bs-toggle="modal" data-bs-target="#newGroupModal">
                                        <i class="fas fa-users me-2"></i> Add Group Chat
                                    </button>
                                    <div id="groupList"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Main -->
                    <div class="chat-main">
                        <div class="chat-header" id="chatHeader" style="display:none;"></div>
                        <div class="chat-body" id="chatMessages"></div>
                        <div class="chat-footer" id="messageInputArea" style="display:none;">
                            <form class="input-group" id="messageForm" enctype="multipart/form-data">
                                <input type="hidden" id="receiver_id" name="receiver_id">
                                <input type="hidden" id="receiver_type" name="receiver_type">
                                <button class="btn btn-secondary" type="button" onclick="document.getElementById('attachment').click();"><i class="fas fa-paperclip"></i></button>
                                <button type="button" id="emojiBtn" class="btn btn-secondary" tabindex="-1" style="margin-left:6px;"><span style="font-size: 1.3em;">😊</span></button>
                                <input type="file" id="attachment" name="attachment" style="display:none;" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.mp4,.webm,.ogg">
                                <input type="text" id="messageInput" name="message" class="form-control message-input" placeholder="Type a message...">
                                <button class="btn btn-send" type="submit"><i class="fas fa-paper-plane"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- New Group Modal -->
    <div class="modal fade" id="newGroupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newGroupForm">
                        <div class="mb-3 text-center">
                            <label for="groupImageInput" class="form-label">Group Image</label><br>
                            <input type="file" id="groupImageInput" name="groupImage" accept="image/*" style="display:none;">
                            <img id="groupImagePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Image" class="rounded-circle border mb-2" style="width:80px;height:80px;object-fit:cover;cursor:pointer;">
                            <div class="text-muted small">Click image to change</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" class="form-control" name="groupName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Members</label>
                            <div id="groupUserList" class="d-flex flex-column gap-2" style="max-height:220px;overflow-y:auto;"></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="createGroupBtn">Create Group</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Group Settings Modal -->
    <div class="modal fade" id="groupSettingsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Group Settings</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="closeGroupSettingsModal()"></button>
                </div>
                <form id="groupSettingsForm">
                    <div class="modal-body">
                        <div class="mb-3 text-center">
                            <label class="form-label">Group Profile Image</label><br>
                            <img id="settingsGroupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="rounded-circle border mb-2" style="width:80px;height:80px;object-fit:cover;">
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
                    <div class="modal-footer" id="groupSettingsModalFooter">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="closeGroupSettingsModal()">Cancel</button>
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

    <!-- Image Preview Modal -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-labelledby="imagePreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <div class="modal-body p-0 text-center">
                    <img id="imagePreviewModalImg" src="" alt="Full View" style="max-width:98vw;max-height:80vh;border-radius:10px;box-shadow:0 4px 24px rgba(0,0,0,0.25);">
                </div>
            </div>
        </div>
    </div>

    <!-- Media/Files/Links Modal -->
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
    <script>
        // --- Threaded Reply Support for Group Chat ---
        let replyToMsgId = null;
        let replyToPreviewDiv = null;

        let selectedGroup = null; // Ensure this is at the top-level, before any function definitions
        $(document).ready(function() {
            // Group image preview logic
            $('#groupImagePreview').on('click', function() {
                $('#groupImageInput').click();
            });
            $('#groupImageInput').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        $('#groupImagePreview').attr('src', ev.target.result);
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Populate group user list
            $('#newGroupModal').on('show.bs.modal', function() {
                fetch('../../ajax/messages_handler.php?action=get_users')
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const groupUserList = document.getElementById('groupUserList');
                            groupUserList.innerHTML = '';
                            data.users.forEach(user => {
                                if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                                let profileImg = user.profile_img || 'media/assetlogo-removebg-preview.png';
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
            });

            $('#createGroupBtn').on('click', function() {
                const groupName = $('input[name="groupName"]').val().trim();
                const members = [];
                $('#groupUserList input[type="checkbox"]:checked').each(function() {
                    members.push($(this).val());
                });
                if (!groupName) {
                    alert('Group name cannot be empty.');
                    return;
                }
                if (members.length < 1) {
                    alert('Select at least one member.');
                    return;
                }
                // For now, just use the default image or uploaded image as base64
                let groupImage = $('#groupImagePreview').attr('src');
                $.ajax({
                    url: '../../ajax/create_group.php',
                    method: 'POST',
                    data: {
                        groupName: groupName,
                        groupImage: groupImage,
                        members: members
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Group created successfully!');
                            $('#newGroupModal').modal('hide');
                            location.reload();
                        } else {
                            alert('Error creating group: ' + response.error);
                        }
                    },
                    error: function() {
                        alert('An error occurred while creating the group.');
                    }
                });
            });

            // --- GROUP CHAT LOGIC START ---
            let groupList = [];
            let groupAdminId = null; // cache for current group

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
                    groupList = groupData.groups || [];
                    const unreadCounts = (unreadData && unreadData.success) ? unreadData.counts : {};
                    renderGroupList(unreadCounts);
                });
            }

            function renderGroupList(unreadCounts = {}) {
                const groupListDiv = document.getElementById('groupList');
                groupListDiv.innerHTML = '';
                if (!groupList.length) {
                    groupListDiv.innerHTML = '<div class="text-muted text-center">No groups yet.</div>';
                    return;
                }
                groupList.forEach(group => {
                    let img = group.image || 'media/assetlogo-removebg-preview.png';
                    if (img && !img.startsWith('http') && !img.startsWith('/')) img = '../../' + img.replace(/^\/+/, '');
                    else if (img && img.startsWith('/')) img = '..' + img;
                    const unread = unreadCounts[group.id] || 0;
                    const badge = unread > 0 ? `<span class='badge rounded-pill bg-danger ms-2'>${unread}</span>` : '';
                    const div = document.createElement('div');
                    div.className = 'group-item d-flex align-items-center';
                    div.innerHTML = `
                        <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center me-2" style="width:42px;height:42px;overflow:hidden;">
                            <img src="${img}" alt="Group" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                        </div>
                        <div class="flex-grow-1 d-flex align-items-center justify-content-between">
                            <div class="fw-semibold">${group.name}</div>
                            ${badge}
                        </div>
                    `;
                    div.onclick = () => selectGroup(group);
                    if (selectedGroup && selectedGroup.id == group.id) div.classList.add('active');
                    groupListDiv.appendChild(div);
                });
            }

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
                // Highlight selected group
                renderGroupList();
                // Show group chat header
                let img = group.image || 'media/assetlogo-removebg-preview.png';
                if (img && !img.startsWith('http') && !img.startsWith('/')) img = '../../' + img.replace(/^\/+/, '');
                else if (img && img.startsWith('/')) img = '..' + img;
                document.getElementById('chatHeader').style.display = '';
                document.getElementById('chatHeader').innerHTML = `
                    <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center me-3" style="width:48px;height:48px;overflow:hidden;">
                        <img src="${img}" alt="Group" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                    </div>
                    <div class="flex-grow-1">
                        <div class="chat-title">${group.name}</div>
                        <div class="chat-members">Group Chat</div>
                    </div>
                    <button class="btn btn-link ms-2" title="Group Settings" onclick="openGroupSettingsModal()"><i class="fas fa-cog"></i></button>
                `;
                document.getElementById('messageInputArea').style.display = '';
                loadGroupMessages();
                // Refresh group list to update unread badge
                loadGroupList();
            }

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

            function renderGroupMessages(messages) {
                const chat = document.getElementById('chatMessages');
                // Check if user is near the bottom before rendering
                const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
                chat.innerHTML = '';
                messages.forEach(msg => {
                    const isSent = msg.sender_id == currentUser.id;
                    const align = isSent ? 'outgoing' : 'incoming';
                    const initial = isSent ? (currentUser.name.charAt(0).toUpperCase()) : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
                    let avatarHTML = `<div class="message-avatar">${initial}</div>`;
                    let attachmentHTML = '';
                    if (msg.attachment && msg.message !== 'Message unsent') {
                        const filename = msg.attachment.split('/').pop();
                        const ext = filename.split('.').pop().toLowerCase();
                        if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                            attachmentHTML = `<div class='message-attachment mt-2'><img src='../../${msg.attachment}' alt='Image' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                        } else if (["mp4", "webm", "ogg"].includes(ext)) {
                            attachmentHTML = `<div class='message-attachment mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video></div>`;
                        } else {
                            attachmentHTML = `<div class='message-attachment mt-2'><i class='fas fa-paperclip attachment-icon'></i><a href='../../${msg.attachment}' target='_blank' class='attachment-info text-decoration-none'>${filename}</a></div>`;
                        }
                    }
                    // Reply preview (if this message is a reply)
                    let replyPreviewHTML = '';
                    if (msg.reply_to && msg.reply_preview) {
                        replyPreviewHTML = `<div class='reply-quote' style='background:#232946;border-left:4px solid #00f3ff;padding:8px 16px;border-radius:8px;margin-bottom:6px;font-size:0.95em;'><span class='fw-bold text-info'>Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>`;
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
                        msg.message;
                    chat.innerHTML += `
                        <div class="message-row ${align}" data-msgid="${msg.id}">
                            ${avatarHTML}
                            <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:${isSent ? 'flex-end' : 'flex-start'};">
                                ${replyPreviewHTML}
                                <div class="message-bubble">${messageContent}${attachmentHTML}${unsentBtn}${replyBtn}</div>
                                <div class="message-meta">${msg.sender_name || ''} &middot; ${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                            </div>
                        </div>
                    `;
                });
                if (isAtBottom) chat.scrollTop = chat.scrollHeight;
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
                                            msgDiv.querySelector('.chat-img-thumb,video,a') && msgDiv.querySelector('.chat-img-thumb,video,a').remove();
                                            msgDiv.querySelector('.reply-quote') && msgDiv.querySelector('.reply-quote').remove();
                                            msgDiv.querySelector('.reply-btn') && msgDiv.querySelector('.reply-btn').remove();
                                            msgDiv.querySelector('.unsent-btn') && msgDiv.querySelector('.unsent-btn').remove();
                                            msgDiv.querySelector('.message-bubble').innerHTML = `<span class="text-muted fst-italic">Message unsent</span>`;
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
                // In renderGroupMessages, after rendering all messages:
                window.lastGroupMessages = messages;
            }

            // Send group message
            $('#messageForm').off('submit').on('submit', function(e) {
                e.preventDefault();
                if (selectedGroup) {
                    const formData = new FormData(this);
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
                    const formData = new FormData(this);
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
            });

            // When switching to Groups tab, load group list and clear chat
            $('a[data-bs-toggle="tab"][href="#groups"]').on('shown.bs.tab', function() {
                selectedUser = null; // Clear direct chat selection
                loadGroupList();
                $('#chatMessages').html('<div class="d-flex justify-content-center align-items-center h-100 w-100 text-muted" style="min-height:200px;">Select a group to start chatting.</div>');
                $('#messageInputArea').hide();
                $('#chatHeader').hide();
            });

            // When switching to Contacts tab, clear group selection
            $('a[data-bs-toggle="tab"][href="#contacts"]').on('shown.bs.tab', function() {
                selectedGroup = null; // Clear group chat selection
                $('#chatMessages').html('');
                $('#messageInputArea').show();
                $('#chatHeader').hide();
            });

            // Initial load: load user list and group list
            loadUserList();
            loadGroupList();
            sendHeartbeat();
            fetchOnlineUsers().then(loadUserList);
            // Real-time polling for group list
            setInterval(() => {
                const groupsTab = document.querySelector('.nav-link[href="#groups"]');
                const contactsTab = document.querySelector('.nav-link[href="#contacts"]');
                if (groupsTab && groupsTab.classList.contains('active')) {
                    loadGroupList();
                    if (selectedGroup) {
                        loadGroupMessages();
                    }
                }
                if (contactsTab && contactsTab.classList.contains('active')) {
                    if (selectedUser) {
                        loadMessages();
                    }
                }
            }, 5000);
        });

        <?php
        // Get current user's profile image
        $current_user_profile_img = 'media/assetlogo-removebg-preview.png';
        if (isset($_SESSION['admin_id'])) {
            $stmt = $conn->prepare('SELECT profile_photo FROM tbluser WHERE id = ?');
            $stmt->execute([$_SESSION['admin_id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['profile_photo'])) {
                $current_user_profile_img = $row['profile_photo'];
            }
        }
        ?>
        const currentUser = {
            id: <?php echo json_encode($currentUserId); ?>,
            type: 'dispatch',
            name: <?php echo json_encode($currentUserName); ?>,
            profile_img: <?php echo json_encode($current_user_profile_img); ?>
        };
        console.log('Current user:', currentUser);
        let selectedUser = null;
        let unreadCounts = {};
        let onlineUsers = {};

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
                const badge = count > 0 ? `<span style='margin-left:6px;min-width:18px;display:inline-block;background:#e53e3e;color:#fff;border-radius:9999px;font-size:12px;padding:0 6px;text-align:center;'>${count}</span>` : '';
                const isOnline = onlineUsers[key] || false;
                const onlineDot = `<span style='display:inline-block;width:10px;height:10px;border-radius:50%;background:${isOnline ? '#22c55e' : '#d1d5db'};margin-left:6px;vertical-align:middle;'></span>`;
                const item = document.createElement('div');
                item.className = 'contact-item d-flex align-items-center';
                let profileImg = user.profile_img || 'media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                item.innerHTML = `
                    <div class="avatar" style="background:#007bff;color:#fff;overflow:hidden;border-radius:50%;">
                        <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                    </div>
                    <div class="contact-info">
                        <div class="contact-name">${user.name}${onlineDot}${badge}</div>
                        <div class="contact-role">${user.type_label}</div>
                    </div>
                `;
                item.onclick = () => selectUser(user);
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
            let profileImg = user.profile_img || 'media/assetlogo-removebg-preview.png';
            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
            document.getElementById('chatHeader').innerHTML = `
                <div class="avatar me-3" style="background:#007bff;color:#fff;overflow:hidden;border-radius:50%;">
                    <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                </div>
                <div class="flex-grow-1">
                    <div class="chat-title">${user.name}</div>
                    <div class="chat-members">${user.type_label}</div>
                </div>
                <div class="chat-actions">
                    <i class="fas fa-phone"></i>
                    <i class="fas fa-video"></i>
                    <i class="fas fa-info-circle"></i>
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
                const align = isSent ? 'outgoing' : 'incoming';
                const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : selectedUser.profile_initial;
                // Get profile image for chat bubbles
                let profileImg = isSent ? (currentUser.profile_img || 'media/assetlogo-removebg-preview.png') : (selectedUser.profile_img || 'media/assetlogo-removebg-preview.png');
                if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                let avatarHTML = `<div class="message-avatar" style="overflow:hidden;border-radius:50%;"><img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';"></div>`;
                let attachmentHTML = '';
                if (msg.attachment && msg.message !== 'Message unsent') {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='message-attachment mt-2'><img src='../../${msg.attachment}' alt='Image' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='message-attachment mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='message-attachment mt-2'><i class='fas fa-paperclip attachment-icon'></i><a href='../../${msg.attachment}' target='_blank' class='attachment-info text-decoration-none'>${filename}</a></div>`;
                    }
                }
                // Unsent button for your own messages
                let unsentBtn = '';
                if (isSent && msg.message !== 'Message unsent') {
                    unsentBtn = `<button class="btn btn-link text-danger p-0 ms-2 unsent-btn" data-id="${msg.id}" data-type="direct" title="Unsent"><i class="fas fa-trash"></i></button>`;
                }
                let messageContent = msg.message === 'Message unsent' ?
                    `<span class="text-muted fst-italic">Message unsent</span>` :
                    msg.message;
                chat.innerHTML += `
                    <div class="message-row ${align}" data-msgid="${msg.id}">
                        ${avatarHTML}
                        <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:${isSent ? 'flex-end' : 'flex-start'};">
                            <div class="message-bubble">${messageContent}${attachmentHTML}${unsentBtn}</div>
                            <div class="message-meta">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                        </div>
                    </div>
                `;
            });
            if (isAtBottom) chat.scrollTop = chat.scrollHeight;
        }

        // Initial load
        loadUserList();
        sendHeartbeat();
        fetchOnlineUsers().then(loadUserList);
        // Real-time polling
        setInterval(() => {
            sendHeartbeat();
            fetchOnlineUsers().then(loadUserList);
            if (selectedUser) loadMessages();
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

            // --- Image Preview Modal Integration ---
            document.getElementById('chatMessages').addEventListener('click', function(e) {
                if (e.target.classList.contains('chat-img-thumb')) {
                    document.getElementById('imagePreviewModalImg').src = e.target.getAttribute('data-full');
                    const modal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
                    modal.show();
                }
            });
        });

        // --- GROUP SETTINGS LOGIC ---
        function openGroupSettingsModal() {
            if (!selectedGroup) return;
            // Set current group image and name
            let groupImg = selectedGroup.image || 'media/assetlogo-removebg-preview.png';
            if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../' + groupImg.replace(/^\/+/, '');
            else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
            document.getElementById('settingsGroupProfilePreview').src = groupImg;
            document.getElementById('settingsGroupNameInput').value = selectedGroup.name;
            // Fetch and render members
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
                            let profileImg = member.profile_img || 'media/assetlogo-removebg-preview.png';
                            if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                            else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                            let memberLabel = member.name;
                            if (data.admin_id && member.id == data.admin_id) memberLabel += ' - Admin';
                            const isAdmin = data.admin_id && String(member.id) === String(data.admin_id);
                            const canRemove = data.admin_id && String(currentUser.id) === String(data.admin_id) && !isAdmin;
                            const div = document.createElement('div');
                            div.className = 'd-flex align-items-center gap-2 mb-2 group-member-row';
                            div.innerHTML = `
                            <img src="${profileImg}" alt="Member" class="rounded-circle border" style="width:36px;height:36px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                            <div style="flex:1;">
                                <div class="fw-semibold">${memberLabel}</div>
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
                        const footer = document.getElementById('groupSettingsModalFooter');
                        if (footer && !document.getElementById('deleteGroupBtn')) {
                            const deleteBtn = document.createElement('button');
                            deleteBtn.id = 'deleteGroupBtn';
                            deleteBtn.type = 'button';
                            deleteBtn.textContent = 'Delete Group';
                            deleteBtn.style = 'background:#e53e3e;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;margin-right:auto;transition:background 0.2s;box-shadow:0 2px 8px rgba(229,62,62,0.13);';
                            deleteBtn.onclick = showDeleteGroupConfirm;
                            footer.prepend(deleteBtn);
                        }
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
            const modal = new bootstrap.Modal(document.getElementById('groupSettingsModal'));
            modal.show();
            // Add Leave Group button to header if not present
            const header = document.querySelector('#groupSettingsModal .modal-header');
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
                                const modal = bootstrap.Modal.getInstance(document.getElementById('groupSettingsModal'));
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
        }

        function closeGroupSettingsModal() {
            const modal = new bootstrap.Modal(document.getElementById('groupSettingsModal'));
            modal.hide();
        }

        $('#groupSettingsForm').on('submit', function(e) {
            e.preventDefault();
            if (!selectedGroup) return;
            const formData = new FormData(this);
            formData.append('action', 'update_group');
            formData.append('group_id', selectedGroup.id);
            formData.append('group_name', $('#settingsGroupNameInput').val());
            formData.append('group_image', $('#settingsGroupProfileInput').prop('files')[0]); // Get the file object
            fetch('../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Group settings updated successfully!');
                        closeGroupSettingsModal();
                        location.reload(); // Reload to show updated image
                    } else {
                        alert('Error updating group settings: ' + data.error);
                    }
                });
        });

        // Preview group profile image for settings modal
        function previewSettingsGroupProfile(event) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('settingsGroupProfilePreview').src = e.target.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }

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

        // --- Delete Group Modals and Logic ---
        const deleteGroupConfirmModal = document.createElement('div');
        deleteGroupConfirmModal.id = 'deleteGroupConfirmModal';
        deleteGroupConfirmModal.style.display = 'none';
        deleteGroupConfirmModal.innerHTML = `
            <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
                <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:260px;max-width:360px;animation:popIn 0.25s;">
                    <h4 style="color:#e53e3e;font-weight:bold;margin-bottom:1.2rem;">Delete Group?</h4>
                    <p style="color:#232946;margin-bottom:1.5rem;">Are you sure you want to delete this group chat? This action cannot be undone and all members will lose access.</p>
                    <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                        <button id="cancelDeleteGroupBtn" style="background:#f3f3f3;color:#232946;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">Cancel</button>
                        <button id="confirmDeleteGroupBtn" style="background:#e53e3e;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;box-shadow:0 2px 8px rgba(229,62,62,0.13);">Delete</button>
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
                        <button id="closeDeleteGroupAlertBtn" style="background:#007bff;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">OK</button>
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

        // --- Add Member Logic ---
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
                        });
                    } else {
                        showAddMemberAlert('Failed to add member: ' + (data.error || 'Unknown error'));
                    }
                });
        }

        // --- Media/Files/Links Modal Logic ---
        document.getElementById('viewMediaBtn').onclick = function() {
            var modal = new bootstrap.Modal(document.getElementById('mediaFilesLinksModal'));
            modal.show();
            loadMediaFilesLinksTabs('images');
        };
        document.querySelectorAll('.media-tab').forEach(tab => {
            tab.onclick = function() {
                document.querySelectorAll('.media-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                loadMediaFilesLinksTabs(this.getAttribute('data-tab'));
            };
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
                        else html = files.map(m => `<div class='mb-2'><i class='fas fa-paperclip text-primary'></i> <a href='../../${m.attachment}' target='_blank' class='text-primary'>${m.attachment.split('/').pop()}</a></div>`).join('');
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

        // --- Unsent button handler ---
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

        // --- Mention Dropup for Group Chat ---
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
            mentionDropdown.style.background = '#232946';
            mentionDropdown.style.border = '1px solid #00f3ff';
            mentionDropdown.style.borderRadius = '8px';
            mentionDropdown.style.boxShadow = '0 2px 8px rgba(0,0,0,0.08)';
            mentionDropdown.style.zIndex = '9999';
            mentionDropdown.style.display = 'none';
            mentionDropdown.style.padding = '4px 0';
            mentionDropdown.style.minWidth = '180px';
            mentionDropdown.style.fontSize = '15px';
            document.body.appendChild(mentionDropdown);

            // Remove previous event listeners
            input.removeEventListener('input', handleMentionInput);
            input.addEventListener('input', handleMentionInput);
            input.removeEventListener('keydown', handleMentionKeydown);
            input.addEventListener('keydown', handleMentionKeydown);

            function handleMentionInput(e) {
                const value = input.value;
                const cursorPos = input.selectionStart;
                const atIdx = value.lastIndexOf('@', cursorPos - 1);
                if (atIdx === -1 || (atIdx > 0 && /\S/.test(value[atIdx - 1]))) {
                    mentionDropdown.style.display = 'none';
                    return;
                }
                const query = value.slice(atIdx + 1, cursorPos).toLowerCase();
                const matches = groupMembersForMentions.filter(m => m.name.toLowerCase().startsWith(query));
                if (matches.length === 0) {
                    mentionDropdown.style.display = 'none';
                    return;
                }
                mentionDropdown.innerHTML = '';
                matches.forEach(member => {
                    const item = document.createElement('div');
                    item.textContent = member.name;
                    item.style.padding = '6px 16px';
                    item.style.cursor = 'pointer';
                    item.style.color = '#00f3ff';
                    item.onmouseenter = () => item.style.background = '#1a1a2e';
                    item.onmouseleave = () => item.style.background = 'transparent';
                    item.onclick = function() {
                        const before = value.slice(0, atIdx + 1);
                        const after = value.slice(cursorPos);
                        input.value = before + member.name + ' ' + after;
                        input.focus();
                        mentionDropdown.style.display = 'none';
                    };
                    mentionDropdown.appendChild(item);
                });
                // Position dropup or dropdown
                const rect = input.getBoundingClientRect();
                const dropHeight = matches.length * 32 + 8;
                const spaceAbove = rect.top;
                const spaceBelow = window.innerHeight - rect.bottom;
                if (spaceAbove > dropHeight + 10) {
                    // Dropup
                    mentionDropdown.style.left = rect.left + 'px';
                    mentionDropdown.style.top = (rect.top - dropHeight) + 'px';
                } else {
                    // Dropdown
                    mentionDropdown.style.left = rect.left + 'px';
                    mentionDropdown.style.top = (rect.bottom + 2) + 'px';
                }
                mentionDropdown.style.width = rect.width + 'px';
                mentionDropdown.style.display = 'block';
            }

            function handleMentionKeydown(e) {
                if (e.key === 'Escape' && mentionDropdown.style.display === 'block') {
                    mentionDropdown.style.display = 'none';
                }
            }
            // Hide dropdown on click outside
            document.addEventListener('mousedown', function hideDropdown(ev) {
                if (mentionDropdown && !mentionDropdown.contains(ev.target) && ev.target !== input) {
                    mentionDropdown.style.display = 'none';
                }
            });
        }

        // Patch selectGroup to fetch members for mentions and setup dropdown after message input is visible
        const originalSelectGroup = selectGroup;
        selectGroup = async function(group) {
            await fetchGroupMembersForMentions(group.id);
            const result = await originalSelectGroup.apply(this, arguments);
            setTimeout(setupMentionDropdown, 100);
            return result;
        };

        async function fetchGroupMembersForMentions(groupId) {
            // Fetch group members for mentions (reuse your existing AJAX or API call)
            // Example:
            const res = await fetch('../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'get_group_members',
                    group_id: groupId
                })
            });
            const data = await res.json();
            groupMembersForMentions = Array.isArray(data.members) ? data.members : [];
        }

        // --- Highlight @mentions in group messages ---
        function highlightMentions(text) {
            return text.replace(/@([\w\s]+)/g, '<span style="color:#00f3ff;font-weight:bold;">@$1</span>');
        }

        // In your group message rendering logic, use highlightMentions(msg.text) when displaying message text.
        // ... existing code ...



        function showReplyPreview(msg) {
            if (replyToPreviewDiv) replyToPreviewDiv.remove();
            replyToPreviewDiv = document.createElement('div');
            replyToPreviewDiv.className = 'reply-preview d-flex align-items-center mb-2';
            replyToPreviewDiv.style.background = '#232946';
            replyToPreviewDiv.style.borderLeft = '4px solid #00f3ff';
            replyToPreviewDiv.style.padding = '8px 16px';
            replyToPreviewDiv.style.borderRadius = '8px';
            replyToPreviewDiv.innerHTML = `
                <div class="flex-grow-1">
                    <div class="small fw-bold text-info">Replying to: ${msg.sender_name || 'User'}</div>
                    <div class="small text-light text-truncate" style="max-width:220px;">${msg.message ? msg.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>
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

        // Patch renderGroupMessages to add Reply button and show reply previews
        const origRenderGroupMessages = renderGroupMessages;
        renderGroupMessages = function(messages) {
            const chat = document.getElementById('chatMessages');
            const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
            chat.innerHTML = '';
            messages.forEach(msg => {
                const isSent = msg.sender_id == currentUser.id;
                const align = isSent ? 'outgoing' : 'incoming';
                const initial = isSent ? (currentUser.name.charAt(0).toUpperCase()) : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
                let avatarHTML = `<div class="message-avatar">${initial}</div>`;
                let attachmentHTML = '';
                if (msg.attachment && msg.message !== 'Message unsent') {
                    const filename = msg.attachment.split('/').pop();
                    const ext = filename.split('.').pop().toLowerCase();
                    if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                        attachmentHTML = `<div class='message-attachment mt-2'><img src='../../${msg.attachment}' alt='Image' class='chat-img-thumb' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;cursor:pointer;' data-full='../../${msg.attachment}'></div>`;
                    } else if (["mp4", "webm", "ogg"].includes(ext)) {
                        attachmentHTML = `<div class='message-attachment mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video></div>`;
                    } else {
                        attachmentHTML = `<div class='message-attachment mt-2'><i class='fas fa-paperclip attachment-icon'></i><a href='../../${msg.attachment}' target='_blank' class='attachment-info text-decoration-none'>${filename}</a></div>`;
                    }
                }
                // Reply preview (if this message is a reply)
                let replyPreviewHTML = '';
                if (msg.reply_to && msg.reply_preview) {
                    replyPreviewHTML = `<div class='reply-quote' style='background:#232946;border-left:4px solid #00f3ff;padding:8px 16px;border-radius:8px;margin-bottom:6px;font-size:0.95em;'><span class='fw-bold text-info'>Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>`;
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
                    msg.message;
                chat.innerHTML += `
                    <div class="message-row ${align}" data-msgid="${msg.id}">
                        ${avatarHTML}
                        <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:${isSent ? 'flex-end' : 'flex-start'};">
                            ${replyPreviewHTML}
                            <div class="message-bubble">${messageContent}${attachmentHTML}${unsentBtn}${replyBtn}</div>
                            <div class="message-meta">${msg.sender_name || ''} &middot; ${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                        </div>
                    </div>
                `;
            });
            if (isAtBottom) chat.scrollTop = chat.scrollHeight;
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
                                        msgDiv.querySelector('.chat-img-thumb,video,a') && msgDiv.querySelector('.chat-img-thumb,video,a').remove();
                                        msgDiv.querySelector('.reply-quote') && msgDiv.querySelector('.reply-quote').remove();
                                        msgDiv.querySelector('.reply-btn') && msgDiv.querySelector('.reply-btn').remove();
                                        msgDiv.querySelector('.unsent-btn') && msgDiv.querySelector('.unsent-btn').remove();
                                        msgDiv.querySelector('.message-bubble').innerHTML = `<span class="text-muted fst-italic">Message unsent</span>`;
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
            // In renderGroupMessages, after rendering all messages:
            window.lastGroupMessages = messages;
        };

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatMessages').addEventListener('click', function(e) {
                if (e.target.closest('.reply-btn')) {
                    const btn = e.target.closest('.reply-btn');
                    const msgId = btn.getAttribute('data-id');
                    const msg = (window.lastGroupMessages || []).find(m => String(m.id) === String(msgId));
                    if (msg) {
                        replyToMsgId = msg.id;
                        showReplyPreview(msg);
                    }
                }
            });
        });
    </script>

            <!-- Audio element for notification sound -->
        <audio id="message-notification-sound" preload="auto">
            <source src="tone/messenger.mp3" type="audio/mpeg">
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
                    
                    // Try Web Audio API first (more reliable)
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
                    const tempAudio = new Audio('tone/messenger.mp3');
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
                const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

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