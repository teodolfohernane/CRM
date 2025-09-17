<?php include 'includes/header.php'; 
include 'includes/quote_of_the_day.php';?>

<style>
    #chatMessages {
        position: relative;
        background: none !important;
    }

    #chatMessages::before {
        content: "";
        position: absolute;
        inset: 0;
        background: url('../../media/assetlogo-removebg-preview.png') no-repeat center center;
        background-size: 300px auto;
        opacity: 0.18;
        pointer-events: none;
        z-index: 0;
    }

    #chatMessages>* {
        position: relative;
        z-index: 1;
    }

    #chatMessages .rounded-lg.p-3 {
        max-width: 55% !important;
        word-break: break-word;
        overflow-wrap: anywhere;
        white-space: pre-line;
    }
</style>

<!-- Messages Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Messages</h1>
            <p class="text-gray-600">Communicate with your team and share files efficiently.</p>
        </div>
    </div>
</div>

<!-- Main Chat Container -->
<div class="grid grid-cols-12 gap-6">
    <!-- Chat List Sidebar -->
    <div class="col-span-3 theme-card rounded-xl shadow-lg p-4">
        <div class="mb-4">
            <div class="relative">
                <input type="text" id="userSearch" placeholder="Search users..." class="w-full pl-10 pr-4 py-2 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
        <div class="flex border-b mb-4">
            <button class="flex-1 py-2 px-4 text-center border-b-2 border-blue-500 text-blue-600 font-medium" onclick="switchChatType('direct')">Direct</button>
            <button class="flex-1 py-2 px-4 text-center text-gray-500 hover:text-gray-700" onclick="switchChatType('group')">Group</button>
        </div>
        <div id="addGroupChatBtnContainer" class="mb-4" style="display:none;">
            <button onclick="openNewGroupModal()" class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-green-400 text-white font-semibold rounded-lg shadow hover:from-blue-600 hover:to-green-500 transition-all duration-200">
                <i class="fas fa-users"></i> Add Group Chat
            </button>
        </div>
        <!-- User List -->
        <div id="userList" class="space-y-2 max-h-[calc(100vh-250px)] overflow-y-auto"></div>
        <div id="groupList" class="space-y-2 max-h-[calc(100vh-250px)] overflow-y-auto" style="display:none;"></div>
    </div>
    <!-- Chat Area -->
    <div class="col-span-9 theme-card rounded-xl shadow-lg flex flex-col h-[calc(100vh-200px)]">
        <!-- Chat Header -->
        <div class="p-4 border-b flex items-center justify-between" id="chatHeader" style="display:none;"></div>
        <!-- Chat Messages -->
        <div class="flex-1 p-4 overflow-y-auto space-y-4" id="chatMessages"></div>
        <!-- Message Input -->
        <div class="p-4 border-t" id="messageInputArea" style="display:none;">
            <form id="messageForm" class="flex items-center space-x-2" enctype="multipart/form-data">
                <input type="hidden" id="receiver_id" name="receiver_id">
                <input type="hidden" id="receiver_type" name="receiver_type">
                <button type="button" onclick="document.getElementById('attachment').click();" class="p-2 hover:bg-gray-100 rounded-full">
                    <i class="fas fa-paperclip text-gray-600"></i>
                </button>
                <button type="button" id="emojiBtn" class="p-2 hover:bg-gray-100 rounded-full" tabindex="-1">
                    <span style="font-size: 1.3em;">😊</span>
                </button>
                <input type="file" id="attachment" name="attachment" style="display:none;" accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.mp4,.webm,.ogg">
                <div class="flex-1 relative">
                    <input type="text" id="messageInput" name="message" placeholder="Type a message..." class="w-full pl-4 pr-10 py-2 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                </div>
                <button type="submit" class="theme-primary-bg text-white p-2 rounded-full hover:opacity-90">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- New Chat Modal -->
<div id="newChatModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">New Direct Chat</h3>
            <form id="newChatForm">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Search User</label>
                    <div class="relative">
                        <input type="text" class="w-full pl-10 pr-4 py-2 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Search by name or email">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <div class="mb-4 max-h-48 overflow-y-auto">
                    <!-- User List -->
                    <div class="space-y-2">
                        <div class="flex items-center space-x-3 p-2 hover:bg-gray-50 rounded-lg cursor-pointer">
                            <img src="https://ui-avatars.com/api/?name=John+Doe" alt="User" class="w-8 h-8 rounded-full">
                            <div>
                                <p class="text-sm font-medium theme-text">John Doe</p>
                                <p class="text-xs text-gray-500">john.doe@example.com</p>
                            </div>
                        </div>
                        <!-- Add more users here -->
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeNewChatModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Start Chat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- New Group Modal -->
<div id="newGroupModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Create New Group</h3>
            <form id="newGroupForm">
                <div class="mb-4 flex flex-col items-center">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Group Profile Image</label>
                    <img id="groupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="w-20 h-20 rounded-full object-cover border mb-2">
                    <input type="file" id="groupProfileInput" accept="image/*" class="mb-2" style="display:none;" onchange="previewGroupProfile(event)">
                    <button type="button" onclick="document.getElementById('groupProfileInput').click();" class="px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 text-xs">Change Image</button>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Group Name</label>
                    <input type="text" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Search Members</label>
                    <div class="relative">
                        <input type="text" class="w-full pl-10 pr-4 py-2 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="Search users">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                <div class="mb-4 max-h-48 overflow-y-auto">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Select Members</label>
                    <div id="groupUserList" class="space-y-2">
                        <!-- Dynamically populate with checkboxes for users -->
                    </div>
                </div>
                <div id="groupSettingsModalFooter" class="flex justify-end space-x-3">
                    <button type="button" onclick="closeNewGroupModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- File Upload Modal -->
<div id="fileUploadModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Upload File</h3>
            <form id="fileUploadForm">
                <div class="mb-4">
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                        <input type="file" id="fileInput" class="hidden" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <label for="fileInput" class="cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                            <p class="text-sm text-gray-600">Drag and drop files here or click to browse</p>
                            <p class="text-xs text-gray-500 mt-1">Supported formats: PDF, JPG, PNG, DOC</p>
                        </label>
                    </div>
                </div>
                <div id="selectedFiles" class="mb-4 space-y-2">
                    <!-- Selected files will appear here -->
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeFileUpload()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Group Settings Modal -->
<div id="groupSettingsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium leading-6 text-gray-900">Group Settings</h3>
                <button id="leaveGroupBtn" class="px-3 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 text-xs ml-2" style="font-weight:bold;">Leave Group</button>
            </div>
            <form id="groupSettingsForm">
                <div class="mb-4 flex flex-col items-center">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Group Profile Image</label>
                    <img id="settingsGroupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile" class="w-20 h-20 rounded-full object-cover border mb-2">
                    <input type="file" id="settingsGroupProfileInput" accept="image/*" class="mb-2" style="display:none;" onchange="previewSettingsGroupProfile(event)">
                    <button type="button" onclick="document.getElementById('settingsGroupProfileInput').click();" class="px-3 py-1 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 text-xs">Change Image</button>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Group Name</label>
                    <input type="text" id="settingsGroupNameInput" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <button type="button" id="viewMediaBtn" class="mt-2 mb-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 w-full">View Media/Files/Links</button>
                <div class="mb-4">
                    <div class="flex items-center justify-between">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Members</label>
                        <button id="addMemberBtn" type="button" style="display:none;background:#2563eb;color:#fff;border:none;border-radius:6px;padding:4px 14px;font-size:0.95em;transition:background 0.2s;box-shadow:0 2px 8px rgba(37,99,235,0.13);margin-left:8px;" onclick="openAddMemberModal()">Add Member</button>
                    </div>
                    <div id="settingsGroupMembers" class="space-y-2 max-h-32 overflow-y-auto"></div>
                </div>
                <div id="groupSettingsModalFooter" class="flex justify-end space-x-3">
                    <button type="button" onclick="closeGroupSettingsModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div id="addMemberModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Add Member to Group</h3>
            <div class="mb-4">
                <input type="text" id="addMemberSearch" placeholder="Search users..." class="w-full pl-10 pr-4 py-2 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
            <div id="addMemberUserList" class="mb-4 max-h-48 overflow-y-auto space-y-2"></div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddMemberModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Cancel</button>
            </div>
        </div>
    </div>
</div>



<!-- Add Media/Files/Links Modal -->
<div id="mediaFilesLinksModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-[480px] max-w-full shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-medium leading-6 text-gray-900">Group Media, Files & Links</h3>
            <button onclick="closeMediaFilesLinksModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
        </div>
        <div class="mb-4 flex gap-2">
            <button class="media-tab px-3 py-1 rounded bg-blue-100 text-blue-700 font-semibold" data-tab="images">Images</button>
            <button class="media-tab px-3 py-1 rounded bg-blue-100 text-blue-700 font-semibold" data-tab="videos">Videos</button>
            <button class="media-tab px-3 py-1 rounded bg-blue-100 text-blue-700 font-semibold" data-tab="files">Files</button>
            <button class="media-tab px-3 py-1 rounded bg-blue-100 text-blue-700 font-semibold" data-tab="links">Links</button>
        </div>
        <div id="mediaTabContent" class="overflow-y-auto max-h-[400px]"></div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- JavaScript for interactive features -->
<script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
<script>
    const currentUser = {
        id: <?php echo json_encode($_SESSION['admin_id']); ?>,
        type: 'accounting',
        name: <?php echo json_encode($_SESSION['admin_name'] ?? ''); ?>
    };
    let selectedUser = null;
    let unreadCounts = {};
    let onlineUsers = {};
    let selectedGroup = null;
    let groupAdminId = null; // cache for current group
    // Add a global variable to track the current chat type
    let currentChatType = 'direct';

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
            const badge = count > 0 ? `<span class='inline-flex items-center justify-center px-2 py-1 ml-2 text-xs font-bold leading-none text-white bg-red-600 rounded-full'>${count}</span>` : '';
            const isOnline = onlineUsers[key] || false;
            const onlineDot = `<span style='display:inline-block;width:10px;height:10px;border-radius:50%;background:${isOnline ? '#22c55e' : '#d1d5db'};margin-left:6px;vertical-align:middle;'></span>`;
            const item = document.createElement('div');
            item.className = 'p-3 rounded-lg hover:bg-gray-50 cursor-pointer flex items-center space-x-3';
            item.innerHTML = `
            <div class="w-10 h-10 rounded-full bg-blue-200 flex items-center justify-center text-lg font-bold theme-text">${user.profile_initial}</div>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-center">
                    <p class="text-sm font-medium theme-text truncate">${user.name}${onlineDot}</p>
                    <span class="text-xs text-gray-500">${user.type_label}${badge}</span>
                </div>
            </div>
        `;
            item.onclick = () => selectUser(user);
            list.appendChild(item);
        });
    }

    async function selectUser(user) {
        closeGroupChat(); // Always close any previous group chat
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
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-full bg-blue-200 flex items-center justify-center text-lg font-bold theme-text">${user.profile_initial}</div>
            <div>
                <h3 class="font-medium theme-text">${user.name}</h3>
                <p class="text-sm text-gray-500">${user.type_label}</p>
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
            const align = isSent ? 'justify-end' : 'justify-start';
            const bubble = isSent ? 'bg-blue-100 ml-auto' : 'bg-gray-100';
            const profile = isSent ? currentUser.name : selectedUser.name;
            const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : selectedUser.profile_initial;
            let attachmentHTML = '';
            if (msg.attachment) {
                const filename = msg.attachment.split('/').pop();
                const ext = filename.split('.').pop().toLowerCase();
                if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><img src='../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else if (["mp4", "webm", "ogg"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else {
                    attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                }
            }
            // Make links in message clickable
            let messageHTML = msg.message || '';
            messageHTML = messageHTML.replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-blue-600 underline">$1</a>');
            // Unsent logic
            let unsentBtn = '';
            if (isSent && msg.message !== 'Message unsent') {
                unsentBtn = `<button class='ml-2 text-gray-400 hover:text-red-600 unsent-btn' data-id='${msg.id}' title='Unsent'><i class='fas fa-trash'></i></button>`;
            }
            let unsentClass = '';
            if (msg.message === 'Message unsent') {
                messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                attachmentHTML = '';
                unsentBtn = '';
                unsentClass = 'opacity-60';
            }
            chat.innerHTML += `
            <div class="flex items-start ${align} space-x-2 ${unsentClass}" data-msg-id="${msg.id}">
                ${!isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text">${initial}</div>` : ''}
                <div class="flex-1">
                    <div class="${bubble} rounded-lg p-3 max-w-[70%] flex items-center">
                        <p class="text-sm theme-text mb-0">${messageHTML}</p>
                        ${unsentBtn}
                    </div>
                    ${attachmentHTML}
                    <span class="text-xs text-gray-500 block mt-1">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                </div>
                ${isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text ml-2">${initial}</div>` : ''}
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
                                action: 'unsent_message',
                                message_id: msgId,
                                user_id: currentUser.id
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                // Update the message in the UI
                                const msgDiv = this.closest('[data-msg-id]');
                                if (msgDiv) {
                                    msgDiv.querySelector('p').innerHTML = `<span style=\'color:#888;font-style:italic;\'>Message unsent</span>`;
                                    msgDiv.classList.add('opacity-60');
                                    this.remove();
                                    // Remove any attachments
                                    const attach = msgDiv.querySelector('div.flex-col,div.flex.items-center');
                                    if (attach) attach.innerHTML = '';
                                }
                            } else {
                                alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                            }
                        });
                }
            };
        });
    }

    // Initial load
    if (currentChatType === 'direct') loadUserList();
    sendHeartbeat();
    fetchOnlineUsers().then(() => {
        if (currentChatType === 'direct') loadUserList();
    });
    // Real-time polling
    setInterval(() => {
        sendHeartbeat();
        fetchOnlineUsers().then(() => {
            if (currentChatType === 'direct') loadUserList();
            if (currentChatType === 'group') loadGroupList();
        });
        if (currentChatType === 'direct' && selectedUser) loadMessages();
        if (currentChatType === 'group' && selectedGroup) loadGroupMessages();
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

    // Modal handling functions
    function openNewChatModal() {
        document.getElementById('newChatModal').classList.remove('hidden');
    }

    function closeNewChatModal() {
        document.getElementById('newChatModal').classList.add('hidden');
    }

    // Add JS to populate groupUserList with users from tbluser (same as direct chat)
    document.getElementById('newGroupModal').addEventListener('show', loadGroupUserList);

    function loadGroupUserList() {
        fetch('../../ajax/messages_handler.php?action=get_users')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const groupUserList = document.getElementById('groupUserList');
                    groupUserList.innerHTML = '';
                    data.users.forEach(user => {
                        if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                        const div = document.createElement('div');
                        div.className = 'flex items-center space-x-3 p-2 hover:bg-gray-50 rounded-lg';
                        let profileImg = user.profile_photo || user.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                        if (profileImg && !profileImg.startsWith('http')) {
                            profileImg = profileImg.replace(/^\/+/, ''); // remove all leading slashes
                            profileImg = '../../' + profileImg;
                        }
                        div.innerHTML = `
                            <input type="checkbox" name="group_members[]" value="${user.id}" class="form-checkbox h-5 w-5 text-blue-600">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-base font-bold theme-text overflow-hidden border" style="background:#e0e7ff;">
                                <img src="${profileImg}" alt="Profile" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                            </div>
                            <div>
                                <p class="text-sm font-medium theme-text">${user.name}</p>
                                <p class="text-xs text-gray-500">${user.type_label}</p>
                            </div>
                        `;
                        groupUserList.appendChild(div);
                    });
                }
            });
    }

    // Show group user list when modal opens
    function openNewGroupModal() {
        document.getElementById('newGroupModal').classList.remove('hidden');
        loadGroupUserList();
    }

    function closeNewGroupModal() {
        document.getElementById('newGroupModal').classList.add('hidden');
    }

    function openFileUpload() {
        document.getElementById('fileUploadModal').classList.remove('hidden');
    }

    function closeFileUpload() {
        document.getElementById('fileUploadModal').classList.add('hidden');
    }

    // Add this function to fetch and render groups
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
                    const badge = unread > 0 ? `<span class='inline-flex items-center justify-center px-2 py-1 ml-2 text-xs font-bold leading-none text-white bg-red-600 rounded-full'>${unread}</span>` : '';
                    const div = document.createElement('div');
                    div.className = 'p-3 rounded-lg hover:bg-gray-50 cursor-pointer flex items-center space-x-3';
                    div.innerHTML = `
                        <img src="${groupImg}" alt="Group" class="w-10 h-10 rounded-full object-cover border" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                        <div class="flex-1 min-w-0 flex items-center justify-between">
                            <p class="text-sm font-medium theme-text truncate">${group.name}</p>
                            ${badge}
                        </div>
                    `;
                    div.onclick = () => selectGroup(group);
                    groupList.appendChild(div);
                });
            } else {
                groupList.innerHTML = '<div class="text-gray-400 text-center py-8">No groups found.</div>';
            }
        });
    }

    // Select a group and load its messages
    async function selectGroup(group) {
        closeGroupChat(); // Always close any previous group chat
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
        // Fetch admin_id for the group
        fetch('../../ajax/messages_handler.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'get_group_members',
                    group_id: group.id
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.admin_id) {
                    selectedGroup.admin_id = data.admin_id;
                } else {
                    selectedGroup.admin_id = null;
                }
                renderGroupHeader(selectedGroup); // Use the new header with settings button
                document.getElementById('chatHeader').style.display = '';
                document.getElementById('messageInputArea').style.display = '';
                loadGroupMessages();
                // Refresh group list to update unread badge
                loadGroupList();
            });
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
            const align = isSent ? 'justify-end' : 'justify-start';
            const bubble = isSent ? 'bg-blue-100 ml-auto' : 'bg-gray-100';
            const initial = isSent ? (currentUser.name.charAt(0).toUpperCase()) : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
            let senderName = '';
            if (!isSent) {
                senderName = msg.sender_name || '';
                if (selectedGroup && selectedGroup.admin_id && String(msg.sender_id) === String(selectedGroup.admin_id)) {
                    senderName += ' <span style="color:#2563eb;font-weight:bold;background:rgba(37,99,235,0.08);padding:2px 8px;border-radius:6px;">- Admin</span>';
                }
            }
            let attachmentHTML = '';
            if (msg.attachment) {
                const filename = msg.attachment.split('/').pop();
                const ext = filename.split('.').pop().toLowerCase();
                if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><img src='../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else if (["mp4", "webm", "ogg"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else {
                    attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                }
            }
            // Make links in message clickable
            let messageHTML = msg.message || '';
            messageHTML = messageHTML.replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-blue-600 underline">$1</a>');
            // Unsent logic
            let unsentBtn = '';
            if (isSent && msg.message !== 'Message unsent') {
                unsentBtn = `<button class='ml-2 text-gray-400 hover:text-red-600 unsent-btn' data-id='${msg.id}' data-group='1' title='Unsent'><i class='fas fa-trash'></i></button>`;
            }
            let unsentClass = '';
            if (msg.message === 'Message unsent') {
                messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                attachmentHTML = '';
                unsentBtn = '';
                unsentClass = 'opacity-60';
            }
            chat.innerHTML += `
            <div class="flex items-start ${align} space-x-2 ${unsentClass}" data-msg-id="${msg.id}">
                ${!isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text">${initial}</div>` : ''}
                <div class="flex-1">
                    ${senderName ? `<div class="text-xs text-gray-500 mb-1">${senderName}</div>` : ''}
                    <div class="${bubble} rounded-lg p-3 max-w-[70%] flex items-center">
                        <p class="text-sm theme-text mb-0">${messageHTML}</p>
                        ${unsentBtn}
                    </div>
                    ${attachmentHTML}
                    <span class="text-xs text-gray-500 block mt-1">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                </div>
                ${isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text ml-2">${initial}</div>` : ''}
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
                const isGroup = this.getAttribute('data-group') === '1';
                if (confirm('Unsent this message?')) {
                    fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: isGroup ? 'unsent_group_message' : 'unsent_message',
                                message_id: msgId,
                                user_id: currentUser.id
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                // Update the message in the UI
                                const msgDiv = this.closest('[data-msg-id]');
                                if (msgDiv) {
                                    msgDiv.querySelector('p').innerHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                                    msgDiv.classList.add('opacity-60');
                                    this.remove();
                                    // Remove any attachments
                                    const attach = msgDiv.querySelector('div.flex-col,div.flex.items-center');
                                    if (attach) attach.innerHTML = '';
                                }
                            } else {
                                alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                            }
                        });
                }
            };
        });
    }

    // Chat type switching
    function switchChatType(type) {
        currentChatType = type;
        const tabs = document.querySelectorAll('.border-b button');
        tabs.forEach(tab => {
            tab.classList.remove('border-b-2', 'border-blue-500', 'text-blue-600');
            tab.classList.add('text-gray-500');
        });
        event.target.classList.add('border-b-2', 'border-blue-500', 'text-blue-600');
        event.target.classList.remove('text-gray-500');

        const userList = document.getElementById('userList');
        const chatMessages = document.getElementById('chatMessages');
        const messageInputArea = document.getElementById('messageInputArea');
        const chatHeader = document.getElementById('chatHeader');
        const addGroupChatBtnContainer = document.getElementById('addGroupChatBtnContainer');
        const groupList = document.getElementById('groupList');

        if (type === 'group') {
            if (userList) userList.innerHTML = '';
            if (chatMessages) chatMessages.innerHTML = '';
            if (messageInputArea) messageInputArea.style.display = 'none';
            if (chatHeader) chatHeader.style.display = 'none';
            addGroupChatBtnContainer.style.display = '';
            if (groupList) {
                groupList.style.display = '';
                loadGroupList();
            }
        } else {
            if (userList) userList.innerHTML = '';
            if (chatMessages) chatMessages.innerHTML = '';
            if (messageInputArea) messageInputArea.style.display = '';
            if (chatHeader) chatHeader.style.display = 'none';
            addGroupChatBtnContainer.style.display = 'none';
            if (groupList) groupList.style.display = 'none';
            if (typeof loadUserList === 'function') loadUserList();
        }
    }

    // Form submission handlers
    document.getElementById('newChatForm').addEventListener('submit', function(e) {
        e.preventDefault();
        // Add your new chat creation logic here
        closeNewChatModal();
    });

    document.getElementById('newGroupForm').addEventListener('submit', function(e) {
        e.preventDefault();

        // Get group name
        const groupName = this.querySelector('input[type="text"]').value.trim();
        // Get group image (base64 or default)
        const groupImage = document.getElementById('groupProfilePreview').src;
        // Get selected members
        const memberCheckboxes = this.querySelectorAll('input[type="checkbox"][name="group_members[]"]:checked');
        const members = Array.from(memberCheckboxes).map(cb => cb.value);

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
                    closeNewGroupModal();
                    location.reload();
                } else {
                    alert('Error creating group: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(() => {
                alert('A network error occurred while creating the group.');
            });
    });

    document.getElementById('fileUploadForm').addEventListener('submit', function(e) {
        e.preventDefault();
        // Add your file upload logic here
        closeFileUpload();
    });

    // File upload handling
    document.getElementById('fileInput').addEventListener('change', function(e) {
        const selectedFiles = document.getElementById('selectedFiles');
        selectedFiles.innerHTML = '';

        Array.from(e.target.files).forEach(file => {
            const fileElement = document.createElement('div');
            fileElement.className = 'flex items-center justify-between p-2 bg-gray-50 rounded-lg';
            fileElement.innerHTML = ` <
                        div class = "flex items-center space-x-3" >
                        <
                        i class = "fas ${getFileIcon(file.type)} text-gray-600" > < /i> <
                        div >
                        <
                        p class = "text-sm font-medium theme-text" > $ {
                            file.name
                        } < /p> <
                        p class = "text-xs text-gray-500" > $ {
                            formatFileSize(file.size)
                        } < /p> <
                        /div> <
                        /div> <
                        button type = "button"
                    class = "text-red-600 hover:text-red-800"
                    onclick = "removeFile(this)" >
                        <
                        i class = "fas fa-times" > < /i> <
                        /button>
                    `;
            selectedFiles.appendChild(fileElement);
        });
    });

    function getFileIcon(fileType) {
        const icons = {
            'application/pdf': 'fa-file-pdf',
            'image/jpeg': 'fa-file-image',
            'image/png': 'fa-file-image',
            'application/msword': 'fa-file-word',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'fa-file-word'
        };
        return icons[fileType] || 'fa-file';
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function removeFile(button) {
        button.parentElement.remove();
    }

    document.addEventListener('DOMContentLoaded', function() {
        // --- Online status mock (if needed) ---
        if (typeof users !== 'undefined' && Array.isArray(users)) {
            window._onlineUsers = {};
            users.forEach(user => {
                const key = user.id + ':' + user.user_type;
                window._onlineUsers[key] = false;
            });
            window._onlineUsers[currentUser.id + ':' + currentUser.type] = true;
        }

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
            // Wait for the popover to render and get its height
            setTimeout(function() {
                const popoverHeight = emojiPopover.offsetHeight;
                // Position above the button, accounting for scroll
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

    const messageForm = document.getElementById('messageForm');
    messageForm.onsubmit = function(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        if (selectedGroup) {
            formData.append('action', 'send_group_message');
            formData.append('group_id', selectedGroup.id);
            formData.append('sender_id', currentUser.id);
            fetch('../../ajax/messages_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('messageInput').value = '';
                        document.getElementById('attachment').value = '';
                        loadGroupMessages();
                    }
                });
        } else if (selectedUser) {
            formData.append('action', 'send_message');
            formData.append('sender_id', currentUser.id);
            formData.append('sender_type', currentUser.type);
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
        }
    };

    // Add settings button to group chat header
    function renderGroupHeader(group) {
        let groupImg = group.image || 'media/assetlogo-removebg-preview.png';
        if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../../' + groupImg.replace(/^\/+/, '');
        else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
        document.getElementById('chatHeader').innerHTML = `
            <div class="flex items-center space-x-3">
                <img src="${groupImg}" alt="Group" class="w-10 h-10 rounded-full object-cover border" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                <div>
                    <h3 class="font-medium theme-text" id="groupHeaderName">${group.name}</h3>
                    <p class="text-sm text-gray-500">Group Chat</p>
                </div>
            </div>
            <div class="flex items-center ml-auto gap-2">
                <button class="ml-auto p-2 rounded-full hover:bg-gray-100" title="Group Settings" onclick="openGroupSettingsModal()"><i class="fas fa-cog text-gray-600"></i></button>
                <button class="ml-auto p-2 rounded-full hover:bg-gray-100" title="Close Group Chat" onclick="closeGroupChat()"><i class="fas fa-times text-gray-600"></i></button>
            </div>
        `;
    }
    // Call renderGroupHeader(selectedGroup) when a group is selected
    // ... in your selectGroup or similar function, replace the chatHeader rendering with renderGroupHeader(selectedGroup)

    // Group Settings Modal logic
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
                        let profileImg = member.profile_photo || member.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                        if (profileImg && !profileImg.startsWith('http') && !profileImg.startsWith('/')) profileImg = '../../' + profileImg.replace(/^\/+/, '');
                        else if (profileImg && profileImg.startsWith('/')) profileImg = '..' + profileImg;
                        const isAdmin = data.admin_id && String(member.id) === String(data.admin_id);
                        const canRemove = data.admin_id && String(currentUser.id) === String(data.admin_id) && !isAdmin;
                        const div = document.createElement('div');
                        div.className = 'flex items-center space-x-3 p-2 rounded-lg group-member-row';
                        div.innerHTML = `
                        <img src="${profileImg}" alt="Member" class="w-8 h-8 rounded-full object-cover border" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                        <div style="flex:1;">
                            <p class="text-sm font-medium theme-text">${member.name}${isAdmin ? ' <span style=\'color:#007bff;font-weight:bold\'>- Admin</span>' : ''}</p>
                            <p class="text-xs text-gray-500">${member.user_type}</p>
                        </div>
                        ${canRemove ? `<button type='button' class='remove-member-btn' data-member-id='${member.id}' style='background:#fff0f0;color:#e53e3e;border:none;border-radius:6px;padding:4px 10px;font-size:0.95em;transition:background 0.2s;box-shadow:0 2px 8px rgba(229,62,62,0.08);margin-left:8px;cursor:pointer;'>Remove</button>` : ''}
                        `;
                        membersDiv.appendChild(div);
                    });
                    // Add event listeners for remove buttons
                    document.querySelectorAll('.remove-member-btn').forEach(btn => {
                        btn.onclick = function(e) {
                            const memberId = this.getAttribute('data-member-id');
                            showRemoveMemberConfirm(memberId);
                        };
                    });
                } else {
                    membersDiv.innerHTML = '<div class="text-gray-400 text-center py-2">No members found.</div>';
                }
                // After rendering members and before/after the admin check, always remove the delete group button if it exists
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
                // Add Add Member button if current user is admin
                const addMemberBtn = document.getElementById('addMemberBtn');
                if (addMemberBtn) {
                    if (data.admin_id && String(currentUser.id) === String(data.admin_id)) {
                        addMemberBtn.style.display = '';
                    } else {
                        addMemberBtn.style.display = 'none';
                    }
                }
            })
            .catch(error => {
                console.error('Error fetching group members:', error);
            });
        document.getElementById('groupSettingsModal').classList.remove('hidden');
    }

    function closeGroupSettingsModal() {
        document.getElementById('groupSettingsModal').classList.add('hidden');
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
    // Handle group settings form submit (update group name/image)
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
                    closeGroupSettingsModal();
                    // Optionally reload group list and header
                    loadGroupList();
                    selectedGroup.name = newName;
                    selectedGroup.image = newImg;
                    renderGroupHeader(selectedGroup);
                } else {
                    alert('Error updating group: ' + (data.error || 'Unknown error'));
                }
            });
    };

    // Add custom confirmation and alert modals for removing member
    const confirmModal = document.createElement('div');
    confirmModal.id = 'removeMemberConfirmModal';
    confirmModal.style.display = 'none';
    confirmModal.innerHTML = `
        <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
            <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:320px;max-width:90vw;animation:popIn 0.25s;">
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
            <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:320px;max-width:90vw;animation:popIn 0.25s;">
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
        // Animate in
        setTimeout(() => confirmModal.style.opacity = 1, 10);
        document.getElementById('cancelRemoveMemberBtn').onclick = function() {
            confirmModal.style.display = 'none';
        };
        document.getElementById('confirmRemoveMemberBtn').onclick = function() {
            confirmModal.style.display = 'none';
            // Call backend to remove member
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
                        // Send system message to group chat
                        fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: 'send_group_system_message',
                                group_id: selectedGroup.id,
                                message: `${currentUser.name} - Admin removed ${data.removed_name} from the group.`
                            })
                        });
                        // Refresh members and group list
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
        };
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

    function closeGroupChat() {
        selectedGroup = null;
        document.getElementById('chatHeader').style.display = 'none';
        document.getElementById('chatMessages').innerHTML = '';
        document.getElementById('messageInputArea').style.display = 'none';
    }

    // Add Member Modal logic
    function openAddMemberModal() {
        document.getElementById('addMemberModal').classList.remove('hidden');
        loadAddMemberUserList();
    }

    function closeAddMemberModal() {
        document.getElementById('addMemberModal').classList.add('hidden');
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
                                div.className = 'flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-50 cursor-pointer';
                                div.innerHTML = `
                                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-base font-bold theme-text overflow-hidden border" style="background:#e0e7ff;">
                                    <span>${user.profile_initial}</span>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium theme-text">${user.name}</p>
                                    <p class="text-xs text-gray-500">${user.type_label}</p>
                                </div>
                                <button class="theme-primary-bg text-white px-3 py-1 rounded hover:opacity-90 add-member-confirm-btn" data-user-id="${user.id}" data-user-name="${user.name}">Add</button>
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
                        closeAddMemberModal();
                        openGroupSettingsModal();
                        loadGroupMessages();
                    });
                } else {
                    showAddMemberAlert('Failed to add member: ' + (data.error || 'Unknown error'));
                }
            });
    }

    document.getElementById('addMemberSearch').addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#addMemberUserList > div').forEach(div => {
            const name = div.querySelector('p').textContent.toLowerCase();
            div.style.display = name.includes(q) ? '' : 'none';
        });
    });

    // Add custom confirmation and alert modals for adding member
    const addMemberConfirmModal = document.createElement('div');
    addMemberConfirmModal.id = 'addMemberConfirmModal';
    addMemberConfirmModal.style.display = 'none';
    addMemberConfirmModal.innerHTML = `
        <div class="modal-backdrop" style="position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(30,30,40,0.45);z-index:9999;display:flex;align-items:center;justify-content:center;animation:fadeIn 0.2s;">
            <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:320px;max-width:90vw;animation:popIn 0.25s;">
                <h4 style="color:#2563eb;font-weight:bold;margin-bottom:1.2rem;">Add Member?</h4>
                <p id="addMemberConfirmMsg" style="color:#232946;margin-bottom:1.5rem;"></p>
                <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                    <button id="cancelAddMemberBtn" style="background:#f3f3f3;color:#232946;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">Cancel</button>
                    <button id="confirmAddMemberBtn" style="background:#2563eb;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;box-shadow:0 2px 8px rgba(37,99,235,0.13);">Add</button>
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
            <div class="modal-content" style="background:#fff;border-radius:16px;box-shadow:0 8px 32px rgba(0,0,0,0.18);padding:2.2rem 2.5rem;min-width:320px;max-width:90vw;animation:popIn 0.25s;">
                <h4 style="color:#2563eb;font-weight:bold;margin-bottom:1.2rem;">Member Added</h4>
                <p id="addMemberAlertMsg" style="color:#232946;margin-bottom:1.5rem;"></p>
                <div style="display:flex;gap:1.2rem;justify-content:flex-end;">
                    <button id="closeAddMemberAlertBtn" style="background:#2563eb;color:#fff;border:none;border-radius:6px;padding:7px 18px;font-size:1em;">OK</button>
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
        };
    }

    document.getElementById('viewMediaBtn').onclick = function() {
        openMediaFilesLinksModal();
    };

    function openMediaFilesLinksModal() {
        document.getElementById('mediaFilesLinksModal').classList.remove('hidden');
        loadMediaFilesLinksTabs('images');
    }

    function closeMediaFilesLinksModal() {
        document.getElementById('mediaFilesLinksModal').classList.add('hidden');
    }
    document.querySelectorAll('.media-tab').forEach(tab => {
        tab.onclick = function() {
            document.querySelectorAll('.media-tab').forEach(t => t.classList.remove('bg-blue-600', 'text-white', 'bg-blue-100', 'text-blue-700'));
            this.classList.add('bg-blue-600', 'text-white');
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
                    if (imgs.length === 0) html = '<div class="text-gray-500 text-center py-6">No images found.</div>';
                    else html = `<div class='grid grid-cols-3 gap-3'>` + imgs.map(m => `<a href='../../${m.attachment}' target='_blank'><img src='../../${m.attachment}' alt='Image' class='rounded shadow border' style='max-width:100%;max-height:120px;object-fit:cover;'></a>`).join('') + '</div>';
                } else if (tab === 'videos') {
                    const vids = messages.filter(m => m.attachment && ["mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
                    if (vids.length === 0) html = '<div class="text-gray-500 text-center py-6">No videos found.</div>';
                    else html = vids.map(m => `<video src='../../${m.attachment}' controls style='max-width:100%;max-height:180px;border-radius:8px;margin-bottom:8px;'></video>`).join('');
                } else if (tab === 'files') {
                    const files = messages.filter(m => m.attachment && !["jpg", "jpeg", "png", "gif", "bmp", "webp", "mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
                    if (files.length === 0) html = '<div class="text-gray-500 text-center py-6">No files found.</div>';
                    else html = files.map(m => `<div class='flex items-center gap-2 mb-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../${m.attachment}' target='_blank' class='text-blue-600 hover:underline'>${m.attachment.split('/').pop()}</a></div>`).join('');
                } else if (tab === 'links') {
                    let links = [];
                    messages.forEach(m => {
                        const urlRegex = /(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi;
                        let match;
                        while ((match = urlRegex.exec(m.message || '')) !== null) {
                            links.push(match[1]);
                        }
                    });
                    if (links.length === 0) html = '<div class="text-gray-500 text-center py-6">No links found.</div>';
                    else html = links.map(l => `<div class='mb-2'><a href='${l}' target='_blank' class='text-blue-600 underline break-all'>${l}</a></div>`).join('');
                }
                document.getElementById('mediaTabContent').innerHTML = html;
            });
    }

    document.getElementById('leaveGroupBtn').onclick = function() {
        if (!selectedGroup) return;
        if (confirm('Are you sure you want to leave this group?')) {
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
                        closeGroupSettingsModal();
                        loadGroupList();
                        document.getElementById('chatHeader').style.display = 'none';
                        document.getElementById('chatMessages').innerHTML = '';
                        document.getElementById('messageInputArea').style.display = 'none';
                    } else {
                        alert(data.error || 'Failed to leave group.');
                    }
                });
        }
    };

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
            const align = isSent ? 'justify-end' : 'justify-start';
            const bubble = isSent ? 'bg-blue-100 ml-auto' : 'bg-gray-100';
            const initial = isSent ? (currentUser.name.charAt(0).toUpperCase()) : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
            let senderName = '';
            if (!isSent) {
                senderName = msg.sender_name || '';
                if (selectedGroup && selectedGroup.admin_id && String(msg.sender_id) === String(selectedGroup.admin_id)) {
                    senderName += ' <span style="color:#2563eb;font-weight:bold;background:rgba(37,99,235,0.08);padding:2px 8px;border-radius:6px;">- Admin</span>';
                }
            }
            let attachmentHTML = '';
            if (msg.attachment) {
                const filename = msg.attachment.split('/').pop();
                const ext = filename.split('.').pop().toLowerCase();
                if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><img src='../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else if (["mp4", "webm", "ogg"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else {
                    attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                }
            }
            // Make links in message clickable and highlight mentions
            let messageHTML = msg.message || '';
            messageHTML = messageHTML.replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-blue-600 underline">$1</a>');
            messageHTML = highlightMentions(messageHTML);
            // Unsent logic
            let unsentBtn = '';
            if (isSent && msg.message !== 'Message unsent') {
                unsentBtn = `<button class='ml-2 text-gray-400 hover:text-red-600 unsent-btn' data-id='${msg.id}' data-group='1' title='Unsent'><i class='fas fa-trash'></i></button>`;
            }
            let unsentClass = '';
            if (msg.message === 'Message unsent') {
                messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                attachmentHTML = '';
                unsentBtn = '';
                unsentClass = 'opacity-60';
            }
            chat.innerHTML += `
            <div class="flex items-start ${align} space-x-2 ${unsentClass}" data-msg-id="${msg.id}">
                ${!isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text">${initial}</div>` : ''}
                <div class="flex-1">
                    ${senderName ? `<div class="text-xs text-gray-500 mb-1">${senderName}</div>` : ''}
                    <div class="${bubble} rounded-lg p-3 max-w-[70%] flex items-center">
                        <p class="text-sm theme-text mb-0">${messageHTML}</p>
                        ${unsentBtn}
                    </div>
                    ${attachmentHTML}
                    <span class="text-xs text-gray-500 block mt-1">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                </div>
                ${isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text ml-2">${initial}</div>` : ''}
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
                const isGroup = this.getAttribute('data-group') === '1';
                if (confirm('Unsent this message?')) {
                    fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: isGroup ? 'unsent_group_message' : 'unsent_message',
                                message_id: msgId,
                                user_id: currentUser.id
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                // Update the message in the UI
                                const msgDiv = this.closest('[data-msg-id]');
                                if (msgDiv) {
                                    msgDiv.querySelector('p').innerHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                                    msgDiv.classList.add('opacity-60');
                                    this.remove();
                                    // Remove any attachments
                                    const attach = msgDiv.querySelector('div.flex-col,div.flex.items-center');
                                    if (attach) attach.innerHTML = '';
                                }
                            } else {
                                alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                            }
                        });
                }
            };
        });
    };

    // --- Threaded Reply Support for Group Chat ---
    let replyToMsgId = null;
    let replyToPreviewDiv = null;

    function showReplyPreview(msg) {
        // Remove any existing preview
        if (replyToPreviewDiv) replyToPreviewDiv.remove();
        replyToPreviewDiv = document.createElement('div');
        replyToPreviewDiv.className = 'reply-preview flex items-center bg-blue-50 border-l-4 border-blue-400 px-3 py-2 mb-2 rounded';
        replyToPreviewDiv.innerHTML = `
            <div class="flex-1">
                <div class="text-xs text-blue-700 font-semibold mb-1">Replying to: ${msg.sender_name || 'User'}</div>
                <div class="text-xs text-gray-700 truncate max-w-xs">${msg.message ? msg.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>
            </div>
            <button type="button" class="ml-3 text-blue-500 hover:text-red-500 text-xs font-bold" id="cancelReplyBtn">&times;</button>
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
        // Check if user is near the bottom before rendering
        const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
        chat.innerHTML = '';
        messages.forEach(msg => {
            const isSent = msg.sender_id == currentUser.id;
            const align = isSent ? 'justify-end' : 'justify-start';
            const bubble = isSent ? 'bg-blue-100 ml-auto' : 'bg-gray-100';
            const initial = isSent ? (currentUser.name.charAt(0).toUpperCase()) : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
            let senderName = '';
            if (!isSent) {
                senderName = msg.sender_name || '';
                if (selectedGroup && selectedGroup.admin_id && String(msg.sender_id) === String(selectedGroup.admin_id)) {
                    senderName += ' <span style="color:#2563eb;font-weight:bold;background:rgba(37,99,235,0.08);padding:2px 8px;border-radius:6px;">- Admin</span>';
                }
            }
            let attachmentHTML = '';
            if (msg.attachment) {
                const filename = msg.attachment.split('/').pop();
                const ext = filename.split('.').pop().toLowerCase();
                if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><img src='../../${msg.attachment}' alt='Image' style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else if (["mp4", "webm", "ogg"].includes(ext)) {
                    attachmentHTML = `<div class='flex flex-col items-start bg-white p-2 rounded border mt-2'><video src='../../${msg.attachment}' controls style='max-width:220px;max-height:180px;border-radius:8px;margin-bottom:4px;'></video><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline text-xs'>${filename}</a></div>`;
                } else {
                    attachmentHTML = `<div class='flex items-center space-x-2 bg-white p-2 rounded border mt-2'><i class='fas fa-paperclip text-blue-500'></i><a href='../../${msg.attachment}' target='_blank' class='text-blue-600 hover:underline'>${filename}</a></div>`;
                }
            }
            // Make links in message clickable and highlight mentions
            let messageHTML = msg.message || '';
            messageHTML = messageHTML.replace(/(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi, '<a href="$1" target="_blank" class="text-blue-600 underline">$1</a>');
            messageHTML = highlightMentions(messageHTML);
            // Reply preview (if this message is a reply)
            let replyPreviewHTML = '';
            if (msg.reply_to && msg.reply_preview) {
                replyPreviewHTML = `<div class='reply-quote bg-blue-50 border-l-4 border-blue-400 px-3 py-2 mb-2 rounded text-xs text-gray-700'><span class='font-semibold text-blue-700'>Replying to: ${msg.reply_preview.sender_id == currentUser.id ? 'You' : (msg.reply_preview.sender_name || 'User')}</span><br>${msg.reply_preview.message ? msg.reply_preview.message.replace(/<[^>]+>/g, '').slice(0, 80) : ''}</div>`;
            }
            // Unsent logic
            let unsentBtn = '';
            if (isSent && msg.message !== 'Message unsent') {
                unsentBtn = `<button class='ml-2 text-gray-400 hover:text-red-600 unsent-btn' data-id='${msg.id}' data-group='1' title='Unsent'><i class='fas fa-trash'></i></button>`;
            }
            // Reply button (for all messages except unsent)
            let replyBtn = '';
            if (msg.message !== 'Message unsent') {
                replyBtn = `<button class='ml-2 text-blue-400 hover:text-blue-700 reply-btn' data-id='${msg.id}' title='Reply'><i class='fas fa-reply'></i></button>`;
            }
            let unsentClass = '';
            if (msg.message === 'Message unsent') {
                messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                attachmentHTML = '';
                unsentBtn = '';
                replyBtn = '';
                unsentClass = 'opacity-60';
            }
            chat.innerHTML += `
            <div class="flex items-start ${align} space-x-2 ${unsentClass}" data-msg-id="${msg.id}">
                ${!isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text">${initial}</div>` : ''}
                <div class="flex-1">
                    ${senderName ? `<div class="text-xs text-gray-500 mb-1">${senderName}</div>` : ''}
                    ${replyPreviewHTML}
                    <div class="${bubble} rounded-lg p-3 max-w-[70%] flex items-center">
                        <p class="text-sm theme-text mb-0">${messageHTML}</p>
                        ${unsentBtn}
                        ${replyBtn}
                    </div>
                    ${attachmentHTML}
                    <span class="text-xs text-gray-500 block mt-1">${new Date(msg.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                </div>
                ${isSent ? `<div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-base font-bold theme-text ml-2">${initial}</div>` : ''}
            </div>
        `;
        });
        if (isAtBottom) chat.scrollTop = chat.scrollHeight;
        // Add event listeners for unsent buttons
        document.querySelectorAll('.unsent-btn').forEach(btn => {
            btn.onclick = function(e) {
                e.stopPropagation();
                const msgId = this.getAttribute('data-id');
                const isGroup = this.getAttribute('data-group') === '1';
                if (confirm('Unsent this message?')) {
                    fetch('../../ajax/messages_handler.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                action: isGroup ? 'unsent_group_message' : 'unsent_message',
                                message_id: msgId,
                                user_id: currentUser.id
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                const msgDiv = this.closest('[data-msg-id]');
                                if (msgDiv) {
                                    msgDiv.querySelector('p').innerHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                                    msgDiv.classList.add('opacity-60');
                                    this.remove();
                                    const attach = msgDiv.querySelector('div.flex-col,div.flex.items-center');
                                    if (attach) attach.innerHTML = '';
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

    // Patch messageForm submit for group chat to include reply_to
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
        } else {
            origMessageFormSubmit.call(this, e);
        }
    };
</script>