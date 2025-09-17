<?php
session_start();
require_once '../config/db_connect.php';



// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get current admin's info (using tbladmin) and assign a default department (e.g. "Admin")
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();
if (!$admin) {
    die("Admin not found.");
}
// Assign a default department (for example, "Admin") for the current admin
$user_dept = "Admin";

// Get all other admins for the contact list (for 1:1 chat)
$stmt = $conn->prepare("SELECT id, name FROM tbladmin WHERE id != ? ORDER BY name");
$stmt->execute([$admin_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all groups (from chat_groups) – for example, "Accounting", "Safety", etc.
$stmt = $conn->query("SELECT cg.*, COUNT(cgm.user_id) as member_count FROM chat_groups cg LEFT JOIN chat_group_members cgm ON cg.id = cgm.group_id GROUP BY cg.id ORDER BY cg.is_department_group DESC, cg.name");
$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// (Removed query for "department" from tblusers – we now use a default "Admin" department.)

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Internal Messaging - Project Asset Management</title>

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
    <link rel="icon" type="image/png" href="../assets/img/corp.jpeg">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />

    <!-- Icons -->
    <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.0.7" rel="stylesheet" />

    <!-- Custom CSS for chat -->
    <style>
        html,
        body {
            height: 100%;
            overflow: hidden;
            scrollbar-width: none;
            /* Firefox */
            -ms-overflow-style: none;
            /* IE and Edge */
        }

        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
            /* Chrome, Safari and Opera */
        }

        .main-content {
            overflow-y: auto;
            /* Enable vertical scrolling for the main content area */
            height: calc(100vh - 0px);
            /* Adjust based on your navbar height if needed */
            scrollbar-width: none;
            /* Firefox */
            -ms-overflow-style: none;
            /* IE and Edge */
        }

        .main-content::-webkit-scrollbar {
            display: none;
            /* Chrome, Safari and Opera */
        }

        body {
            font-family: 'Inter', sans-serif;
            /* Ensure Inter font is applied */
            color: #344767;
            /* Default text color for Soft UI */
        }

        .chat-container {
            height: calc(100vh - 200px);
            display: flex;
            background: #fff;
            border-radius: 0.75rem;
            /* Increased border-radius for consistency */
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            /* Deeper shadow */
            margin-top: 1rem;
            overflow: hidden;
            /* Ensure content respects border-radius */
        }

        .chat-sidebar {
            width: 300px;
            border-right: 1px solid #dee2e6;
            /* Bootstrap border color */
            display: flex;
            flex-direction: column;
            background-color: #f8f9fa;
            /* Light background for sidebar */
            color: #344767;
            /* Consistent text color */
            overflow: hidden !important;
            /* Hide any overflow to remove scrollbar, with !important */
        }

        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background-color: #fff;
            color: #344767;
            /* Consistent text color */
        }

        .chat-header {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            background: #f8f9fa;
            font-weight: 700;
            /* Bolder for headers */
            color: #344767;
            /* Soft UI primary text color */
            font-size: 1.125rem;
            /* Equivalent to h6 in Soft UI */
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background-color: #e9ecef;
            /* Slightly darker background for messages area */
        }

        .chat-input {
            padding: 1rem;
            border-top: 1px solid #dee2e6;
            background: #f8f9fa;
        }

        .contact-list {
            flex: 1;
        }

        .contact-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            /* Lighter separator */
            transition: background-color 0.2s ease;
            /* Smooth transition */
            font-size: 0.875rem;
            /* text-sm equivalent */
            color: #344767;
        }

        .contact-item:hover {
            background: #e9ecef;
            /* Lighter hover */
        }

        .contact-item.active {
            background: #e2e6ea;
            /* More pronounced active state */
            font-weight: 600;
            color: #344767;
        }

        .message {
            margin-bottom: 1rem;
            max-width: 80%;
            clear: both;
            /* Ensure messages don't float next to each other */
        }

        .message.sent {
            margin-left: auto;
            text-align: right;
        }

        .message.received {
            margin-right: auto;
            text-align: left;
        }

        .message-content {
            padding: 0.75rem 1rem;
            border-radius: 1rem;
            /* More rounded bubbles */
            display: inline-block;
            /* Shrink to content */
            max-width: 100%;
            word-wrap: break-word;
            font-size: 0.875rem;
            /* text-sm equivalent */
            line-height: 1.5;
            /* Standard line height */
        }

        .message.sent .message-content {
            background: #5e72e4;
            /* Soft UI Primary Blue */
            color: white;
            border-bottom-right-radius: 0.25rem;
            /* Pointed corner */
        }

        .message.received .message-content {
            background: #fff;
            color: #344767;
            border: 1px solid #e9ecef;
            /* Subtle border for received messages */
            border-bottom-left-radius: 0.25rem;
            /* Pointed corner */
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            /* Slight shadow for received */
        }

        .message-time {
            font-size: 0.75rem;
            /* Adjusted for better readability, text-xs equivalent */
            color: #6c757d;
            margin-top: 0.25rem;
            display: block;
            /* Ensure time is on a new line */
        }

        .message.sent .message-time {
            text-align: right;
        }

        .message.received .message-time {
            text-align: left;
        }

        .search-box {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            background-color: #f8f9fa;
        }

        .department-header {
            padding: 0.75rem 1rem;
            background: #f0f2f5;
            /* Lighter background for headers */
            font-weight: 700;
            /* Bolder font */
            color: #344767;
            border-bottom: 1px solid #dee2e6;
            font-size: 0.875rem;
            /* text-sm equivalent */
            text-transform: uppercase;
            /* Consistent with dashboard headers */
        }

        .attachment-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 0.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .attachment-preview:hover {
            transform: scale(1.05);
        }

        .message-content img.attachment-preview {
            object-fit: cover;
            width: 100%;
            height: 200px;
        }

        .typing-indicator {
            font-size: 0.875rem;
            color: #6c757d;
            font-style: italic;
            padding: 0.5rem 1rem;
        }

        /* Emoji Picker Styles */
        #emojiPicker {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            /* Space between emojis */
            width: 200px;
            /* Adjust width as needed */
            justify-content: center;
            /* Center emojis horizontally */
            background-color: #fff;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 10px;
        }

        .emoji-item {
            font-size: 1.2rem;
            cursor: pointer;
            padding: 5px;
            /* Smaller padding for individual emojis */
            border-radius: 5px;
            transition: background-color 0.2s;
            display: inline-block;
            /* Ensure they respect padding and margins */
        }

        .emoji-item:hover {
            background-color: #e9ecef;
        }

        /* Reaction Badge Styles */
        .reaction-badge {
            font-size: 0.8rem;
            /* Adjusted font size for reactions */
            padding: 0.2em 0.5em;
            /* Adjusted padding */
            margin-right: 0.2rem;
            cursor: pointer;
            border-radius: 0.75rem;
            /* More rounded pills */
        }

        .reaction-badge.reacted-by-me {
            border: 1px solid #5e72e4;
            /* Highlight if reacted by current user */
        }

        /* Adjusting form control in chat input */
        .chat-input .form-control {
            border-radius: 0.5rem;
            /* Rounded input */
            font-size: 0.875rem;
            /* text-sm equivalent */
            color: #344767;
        }

        .chat-input .form-control::placeholder {
            color: #adb5bd;
            /* Consistent placeholder color */
            opacity: 1;
            /* Ensure placeholder is visible */
        }

        .chat-input .btn {
            border-radius: 0.5rem;
            /* Rounded buttons */
            font-size: 0.875rem;
            /* text-sm equivalent */
        }

        /* Text and button color adjustments for overall consistency */
        .text-dark {
            color: #344767 !important;
        }

        .btn-primary {
            background-color: #5e72e4 !important;
            border-color: #5e72e4 !important;
            color: white !important;
        }

        .btn-outline-secondary {
            border-color: #adb5bd !important;
            color: #adb5bd !important;
        }

        .btn-outline-secondary:hover {
            background-color: #adb5bd !important;
            color: white !important;
        }

        body.dark-mode .message-time,
        body.dark-mode small.text-muted {
            color: #adb5bd !important;
        }

        body.dark-mode .form-control {
            background-color: #495057;
            color: #e9ecef;
            border-color: #5a6268;
        }

        body.dark-mode .form-control::placeholder {
            color: #adb5bd !important;
            opacity: 1;
        }

        body.dark-mode .input-group-text {
            background-color: #5a6268;
            border-color: #5a6268;
            color: #e9ecef;
        }

        body.dark-mode .sidenav {
            background: #343a40 !important;
        }

        body.dark-mode .sidenav .navbar-brand-img {
            filter: brightness(0) invert(1);
        }

        body.dark-mode .sidenav .nav-link,
        body.dark-mode .sidenav .nav-link-text {
            color: #e9ecef !important;
        }

        body.dark-mode .sidenav .nav-link.active .icon-shape,
        body.dark-mode .sidenav .nav-link.active .nav-link-text {
            background-color: #5e72e4 !important;
            color: white !important;
        }

        body.dark-mode .sidenav .nav-link:not(.active):hover .icon-shape,
        body.dark-mode .sidenav .nav-link:not(.active):hover .nav-link-text {
            background-color: rgba(255, 255, 255, 0.1) !important;
        }

        body.dark-mode .chat-messages p.text-muted,
        body.dark-mode small.text-muted {
            color: #adb5bd !important;
        }

        body.dark-mode .chat-header h6.mb-0 {
            color: #e9ecef !important;
        }

        body.dark-mode .chat-input .form-control::placeholder {
            color: #adb5bd !important;
            opacity: 1;
        }

        body.dark-mode #searchContacts::placeholder {
            color: #adb5bd !important;
            opacity: 1;
        }

        body.dark-mode #conversationSearchInput::placeholder {
            color: #adb5bd !important;
            opacity: 1;
        }

        body.dark-mode .chat-messages p.text-center.text-muted {
            color: #adb5bd !important;
        }

        .message-content a {
            color: inherit;
            text-decoration: none;
            word-break: break-all;
        }

        .message-content a:hover {
            text-decoration: underline;
        }

        .message.sent .message-content a {
            color: white;
        }

        .message.received .message-content a {
            color: #5e72e4;
        }

        /* Add styles for clickable links in messages */
        .message-content .link-preview {
            display: inline-block;
            padding: 0.5rem;
            background: rgba(0, 0, 0, 0.05);
            border-radius: 0.5rem;
            margin-top: 0.5rem;
            max-width: 100%;
        }

        .message.sent .message-content .link-preview {
            background: rgba(255, 255, 255, 0.1);
        }

        .message.received .message-content .link-preview {
            background: rgba(0, 0, 0, 0.05);
        }

        .message-content .link-preview i {
            margin-right: 0.5rem;
        }

        /* Dark mode adjustments for links */
        body.dark-mode .message-content a {
            color: #5e72e4;
        }

        body.dark-mode .message.sent .message-content a {
            color: white;
        }

        body.dark-mode .message-content .link-preview {
            background: rgba(255, 255, 255, 0.1);
        }

        body.dark-mode .message.received .message-content .link-preview {
            background: rgba(255, 255, 255, 0.05);
        }

        .avatar {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.25rem;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .avatar-xl {
            width: 96px;
            height: 96px;
            font-size: 2rem;
        }

        #groupPhotoPreview {
            background-size: cover;
            background-position: center;
            transition: all 0.3s ease;
        }

        #groupPhotoPreview:hover {
            opacity: 0.9;
        }

        .contact-item .avatar {
            width: 32px;
            height: 32px;
            font-size: 1rem;
        }

        .contact-item .group-photo {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 0.5rem;
        }

        /* Custom scrollbar styles for chat messages only */
        .chat-messages::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #f8f9fa;
            border-radius: 3px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background-color: #e9ecef;
            border-radius: 3px;
            border: 2px solid #f8f9fa;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #dee2e6;
        }

        /* Dark mode scrollbar styles */
        body.dark-mode .chat-messages::-webkit-scrollbar-track {
            background: #2d3748;
        }

        body.dark-mode .chat-messages::-webkit-scrollbar-thumb {
            background-color: #4a5568;
            border: 2px solid #2d3748;
        }

        body.dark-mode .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #718096;
        }

        /* Firefox scrollbar styles */
        .chat-messages {
            scrollbar-width: thin;
            scrollbar-color: #e9ecef #f8f9fa;
        }

        body.dark-mode .chat-messages {
            scrollbar-color: #4a5568 #2d3748;
        }

        /* Hide scrollbars for sidenav and contact list */
        .sidenav,
        .contact-list {
            scrollbar-width: none;
            /* Firefox */
            -ms-overflow-style: none;
            /* IE and Edge */
        }

        .sidenav::-webkit-scrollbar,
        .contact-list::-webkit-scrollbar {
            display: none;
            /* Chrome, Safari and Opera */
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative border-radius-lg">


        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Internal Messaging</h6>
                                <div>
                                    <button class="btn btn-sm bg-gradient-primary mb-0 me-2" data-bs-toggle="modal" data-bs-target="#newGroupModal">
                                        <i class="fas fa-users me-2"></i>New Group
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="chat-container">
                                <!-- Left Sidebar -->
                                <div class="chat-sidebar">
                                    <div class="search-box">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                                            <input type="text" class="form-control" placeholder="Search users or groups..." id="searchContacts">
                                        </div>
                                    </div>

                                    <div class="contact-list">
                                        <!-- Department Groups -->
                                        <div class="department-header">Department Groups</div>
                                        <?php foreach ($groups as $group): ?>
                                            <?php if ($group['is_department_group']): ?>
                                                <div class="contact-item" data-type="group" data-id="<?php echo $group['id']; ?>">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <i class="fas fa-users me-2"></i>
                                                            <?php echo htmlspecialchars($group['name']); ?>
                                                        </div>
                                                        <span class="badge bg-gradient-secondary"><?php echo $group['member_count']; ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>

                                        <!-- Other Groups -->
                                        <div class="department-header mt-3">Other Groups</div>
                                        <?php foreach ($groups as $group): ?>
                                            <?php if (!$group['is_department_group']): ?>
                                                <div class="contact-item" data-type="group" data-id="<?php echo $group['id']; ?>">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <i class="fas fa-users me-2"></i>
                                                            <?php echo htmlspecialchars($group['name']); ?>
                                                        </div>
                                                        <span class="badge bg-gradient-secondary"><?php echo $group['member_count']; ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>

                                        <!-- (Optional) Users by Department (for example, "Admin") -->
                                        <div class="department-header mt-3">Direct Chats</div>
                                        <?php foreach ($users as $user): ?>
                                            <div class="contact-item" data-type="user" data-id="<?php echo $user['id']; ?>">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar avatar-sm rounded-circle bg-gradient-primary me-2">
                                                        <span class="text-white"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                                                    </div>
                                                    <?php echo htmlspecialchars($user['name']); ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Main Chat Area -->
                                <div class="chat-main">
                                    <div class="chat-header d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-sm rounded-circle bg-gradient-primary me-2">
                                                <span class="text-white" id="chatAvatar">?</span>
                                            </div>
                                            <div>
                                                <h6 class="mb-0" id="chatTitle">Select a chat</h6>
                                                <small class="text-muted" id="chatSubtitle"></small>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center ms-auto">
                                            <div class="input-group input-group-sm me-2">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="text" class="form-control" placeholder="Search in conversation..." id="conversationSearchInput" disabled>
                                            </div>
                                            <button class="btn btn-sm btn-outline-secondary mb-0" id="clearConversationSearch" style="display: none;">Clear</button>
                                            <button class="btn btn-sm bg-gradient-info mb-0 ms-2 d-none" id="editGroupButton" data-bs-toggle="modal" data-bs-target="#editGroupModal">
                                                <i class="fas fa-edit me-1"></i> Edit Group
                                            </button>
                                        </div>
                                    </div>

                                    <div class="chat-messages" id="chatMessages">
                                        <!-- Messages will be loaded here -->
                                    </div>

                                    <div class="typing-indicator d-none" id="typingIndicator">
                                        Someone is typing...
                                    </div>

                                    <div class="chat-input">
                                        <form id="messageForm" class="d-flex align-items-center">
                                            <input type="hidden" id="chatType" value="">
                                            <input type="hidden" id="chatId" value="">

                                            <button type="button" class="btn btn-link text-dark p-0 me-2" id="attachButton">
                                                <i class="fas fa-paperclip fa-lg"></i>
                                            </button>
                                            <button type="button" class="btn btn-link text-dark p-0 me-2" id="emojiButton">
                                                <i class="fas fa-smile fa-lg"></i>
                                            </button>
                                            <input type="file" id="attachment" class="d-none" accept="image/*,.pdf,.doc,.docx">

                                            <div class="flex-grow-1">
                                                <input type="text" class="form-control" id="messageInput" placeholder="Type a message..." disabled>
                                            </div>

                                            <button type="submit" class="btn btn-primary ms-2" disabled>
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </form>

                                        <div class="d-flex justify-content-end mt-2 d-none" id="editMessageActions">
                                            <button type="button" class="btn btn-sm btn-outline-secondary me-2" id="cancelEditBtn">Cancel</button>
                                            <button type="button" class="btn btn-sm btn-primary" id="saveEditBtn">Update Message</button>
                                        </div>
                                        <div id="emojiPicker" class="card shadow-sm p-2 d-none" style="position: absolute; bottom: 80px; right: 10px; z-index: 100;">
                                            <span class="emoji-item" data-emoji="👍">👍</span>
                                            <span class="emoji-item" data-emoji="❤️">❤️</span>
                                            <span class="emoji-item" data-emoji="😂">😂</span>
                                            <span class="emoji-item" data-emoji="😊">😊</span>
                                            <span class="emoji-item" data-emoji="😢">😢</span>
                                            <span class="emoji-item" data-emoji="🔥">🔥</span>
                                            <span class="emoji-item" data-emoji="🎉">🎉</span>
                                            <span class="emoji-item" data-emoji="🤔">🤔</span>
                                            <span class="emoji-item" data-emoji="🥳">🥳</span>
                                            <span class="emoji-item" data-emoji="😎">😎</span>
                                        </div>
                                        <div id="attachmentPreview" class="mt-2 d-none">
                                            <div class="d-flex align-items-center">
                                                <img id="previewImage" class="attachment-preview d-none">
                                                <div class="flex-grow-1">
                                                    <small id="attachmentName" class="text-muted"></small>
                                                </div>
                                                <button type="button" class="btn btn-link text-danger p-0" id="removeAttachment">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Image Viewer Modal -->
    <div class="modal fade" id="imageViewerModal" tabindex="-1" aria-labelledby="imageViewerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-dark">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center d-flex justify-content-center align-items-center" style="min-height: 80vh;">
                    <img id="modalImage" src="" class="img-fluid" style="max-width: 100%; max-height: 80vh; object-fit: contain;">
                </div>
            </div>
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
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" class="form-control" name="groupName" required>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="isDepartmentGroup" id="isDepartmentGroup">
                                <label class="form-check-label" for="isDepartmentGroup">Department Group</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Add Members (Optional – for now, no members are added)</label>
                            <select class="form-select" name="members[]" multiple>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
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

    <!-- Edit Group Modal -->
    <div class="modal fade" id="editGroupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Group Name</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editGroupForm">
                        <div class="mb-3">
                            <label class="form-label">New Group Name</label>
                            <input type="text" class="form-control" id="editGroupNameInput" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveEditedGroupNameBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <!-- Custom JS for chat (polling, send, attachment, etc.) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Remove Smooth Scrollbar initialization since we want to use native scrollbar
        /* var win = navigator.platform.indexOf('Win') > -1; // Checks if it's a Windows device
        if (win) { // Apply to sidenav if on Windows
            var options = {
                damping: '0.5' // Adjust damping for scroll smoothness
            }
            Scrollbar.init(document.querySelector('.sidenav'), options);
        } */

        let currentChatType = '';
        let currentChatId = null;
        let currentChatName = '';
        let currentChatSubtitle = '';

        const chatMessages = $('#chatMessages');
        const messageInput = $('#messageInput');
        const messageForm = $('#messageForm');
        const sendButton = messageForm.find('button[type="submit"]');
        const attachButton = $('#attachButton');
        const attachmentInput = $('#attachment');
        const attachmentPreviewDiv = $('#attachmentPreview');
        const previewImage = $('#previewImage');
        const attachmentName = $('#attachmentName');
        const removeAttachmentButton = $('#removeAttachment');
        const chatTitle = $('#chatTitle');
        const chatSubtitle = $('#chatSubtitle');
        const chatAvatar = $('#chatAvatar');
        const typingIndicator = $('#typingIndicator');
        const conversationSearchInput = $('#conversationSearchInput');
        const clearConversationSearchButton = $('#clearConversationSearch');
        const editGroupButton = $('#editGroupButton');
        const editGroupNameInput = $('#editGroupNameInput');
        const saveEditedGroupNameBtn = $('#saveEditedGroupNameBtn');
        const editMessageActions = $('#editMessageActions');
        const cancelEditBtn = $('#cancelEditBtn');
        const saveEditBtn = $('#saveEditBtn');

        let selectedAttachment = null;
        let allMessages = []; // Store all messages for client-side search
        let editingMessageId = null; // To store the ID of the message being edited

        // Function to load messages
        function loadMessages() {
            if (!currentChatType || currentChatId === null) {
                chatMessages.html('<p class="text-center text-muted mt-5">Select a user or group to start chatting.</p>');
                return;
            }

            $.ajax({
                url: '../ajax/get_messages.php',
                method: 'GET',
                data: {
                    type: currentChatType,
                    id: currentChatId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        chatMessages.empty();
                        if (response.messages.length === 0) {
                            chatMessages.append('<p class="text-center text-muted mt-5">No messages yet. Start the conversation!</p>');
                        } else {
                            allMessages = response.messages; // Store all messages
                            displayMessages(allMessages); // Display all messages initially
                        }
                        chatMessages.scrollTop(chatMessages[0].scrollHeight);
                    } else {
                        console.error('Error loading messages:', response.error);
                        chatMessages.html('<p class="text-center text-danger mt-5">Error loading messages: ' + response.error + '</p>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    chatMessages.html('<p class="text-center text-danger mt-5">Network error loading messages.</p>');
                }
            });
        }

        // Function to display messages (can be filtered)
        function displayMessages(messagesToDisplay) {
            chatMessages.empty();
            if (messagesToDisplay.length === 0) {
                chatMessages.append('<p class="text-center text-muted mt-5">No matching messages found.</p>');
                return;
            }

            const searchTerm = conversationSearchInput.val().toLowerCase();

            messagesToDisplay.forEach(function(msg) {
                const isSent = (msg.user_id == <?php echo json_encode($_SESSION['admin_id']); ?>);
                let senderName = isSent ? 'You' : (msg.sender_name || 'Unknown User');

                let attachmentHtml = '';
                if (msg.attachment_path) {
                    const fileExtension = msg.attachment_path.split('.').pop().toLowerCase();
                    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileExtension)) {
                        attachmentHtml = `<img src="${msg.attachment_path}" class="attachment-preview" alt="Attachment Image" onclick="openImageViewer('${msg.attachment_path}')">`;
                    } else {
                        // Check if it's a link and display it as such
                        if (msg.attachment_path.startsWith('http://') || msg.attachment_path.startsWith('https://')) {
                            attachmentHtml = `<a href="${msg.attachment_path}" target="_blank" class="link-preview">
                                <i class="fas fa-link"></i> ${msg.attachment_path}
                            </a>`;
                        } else {
                            attachmentHtml = `<a href="${msg.attachment_path}" target="_blank" class="link-preview">
                                <i class="fas fa-file-alt"></i> ${msg.attachment_path.split('/').pop()}
                            </a>`;
                        }
                    }
                }

                // Process message content to make URLs clickable
                let messageContentHtml = msg.message ? `<p class="mb-0">${makeLinksClickable(msg.message)}</p>` : '';

                // Highlight search term in message content
                if (searchTerm && msg.message) {
                    const regex = new RegExp(`(${searchTerm})`, 'gi');
                    messageContentHtml = `<p class="mb-0">${msg.message.replace(regex, '<span style="background-color: yellow;">$1</span>')}</p>`;
                }

                const messageHtml = `
                    <div class="message ${isSent ? 'sent' : 'received'}" data-message-id="${msg.id}">
                        <div class="message-content">
                            <div class="font-weight-bold mb-1">${senderName}
                                ${isSent ? `
                                    <div class="btn-group btn-group-sm ms-2">
                                        <button class="btn btn-link text-dark p-0 me-1 edit-message-btn" data-message-id="${msg.id}" data-message-content="${encodeURIComponent(msg.message)}">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-link text-danger p-0 delete-message-btn" data-message-id="${msg.id}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                            ${messageContentHtml}
                            ${attachmentHtml}
                        </div>
                        <div class="message-time">${msg.timestamp}
                            <div class="reaction-container d-inline-block ms-2">
                                ${msg.reactions.map(r => `
                                    <span class="badge bg-gradient-secondary reaction-badge ${r.reacted_by_me ? 'reacted-by-me' : ''}" data-reaction-type="${r.type}" data-message-id="${msg.id}">
                                        ${r.type} ${r.count}
                                    </span>
                                `).join('')}
                                <button class="btn btn-link btn-sm text-dark p-0 ms-1 add-reaction-btn" data-message-id="${msg.id}">
                                    <i class="fas fa-smile"></i>
                                </button>
                                <div class="reaction-picker d-none" data-message-id="${msg.id}">
                                    <span class="reaction-emoji" data-reaction-type="👍">👍</span>
                                    <span class="reaction-emoji" data-reaction-type="❤️">❤️</span>
                                    <span class="reaction-emoji" data-reaction-type="😂">😂</span>
                                    <span class="reaction-emoji" data-reaction-type="😊">😊</span>
                                    <span class="reaction-emoji" data-reaction-type="😢">😢</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                chatMessages.append(messageHtml);
            });
            chatMessages.scrollTop(chatMessages[0].scrollHeight);
        }

        // Function to make URLs in text clickable
        function makeLinksClickable(text) {
            const urlRegex = /(https?:\/\/[^\s]+)/g;
            return text.replace(urlRegex, function(url) {
                return `<a href="${url}" target="_blank" class="link-preview"><i class="fas fa-link"></i> ${url}</a>`;
            });
        }

        // Handle conversation search input
        conversationSearchInput.on('keyup', function() {
            const searchTerm = $(this).val().toLowerCase();
            if (searchTerm.length > 0) {
                clearConversationSearchButton.show();
                const filteredMessages = allMessages.filter(msg =>
                    (msg.message && msg.message.toLowerCase().includes(searchTerm)) ||
                    (msg.attachment_path && msg.attachment_path.toLowerCase().includes(searchTerm))
                );
                displayMessages(filteredMessages);
            } else {
                clearConversationSearchButton.hide();
                displayMessages(allMessages); // Show all messages if search is empty
            }
        });

        // Handle clear conversation search button
        clearConversationSearchButton.on('click', function() {
            conversationSearchInput.val('');
            $(this).hide();
            displayMessages(allMessages);
        });

        // Enable conversation search when a chat is selected
        $('.contact-item').on('click', function() {
            $('.contact-item').removeClass('active');
            $(this).addClass('active');

            currentChatType = $(this).data('type');
            currentChatId = $(this).data('id');
            currentChatName = $(this).text().trim();
            currentChatSubtitle = (currentChatType === 'group' ? 'Group Chat' : 'Direct Chat');

            // Update chat header
            chatTitle.text(currentChatName);
            chatSubtitle.text(currentChatSubtitle);
            chatAvatar.text(currentChatName.charAt(0).toUpperCase());

            // Enable message input and send button
            messageInput.prop('disabled', false);
            sendButton.prop('disabled', false);
            conversationSearchInput.prop('disabled', false); // Enable search input

            // Show/hide Edit Group button based on chat type
            if (currentChatType === 'group') {
                editGroupButton.removeClass('d-none');
            } else {
                editGroupButton.addClass('d-none');
            }

            loadMessages(); // Load messages for the selected chat
            // Implement real-time polling or websockets here later if needed
        });

        // Handle pre-filling edit group modal
        $('#editGroupModal').on('show.bs.modal', function() {
            if (currentChatType === 'group' && currentChatId !== null) {
                editGroupNameInput.val(chatTitle.text());
            }
        });

        // Handle saving edited group name
        saveEditedGroupNameBtn.on('click', function() {
            const newGroupName = editGroupNameInput.val().trim();
            if (newGroupName === '' || currentChatId === null) {
                alert('Group name cannot be empty or no group selected.');
                return;
            }

            $.ajax({
                url: '../ajax/update_group_name.php',
                method: 'POST',
                data: {
                    group_id: currentChatId,
                    group_name: newGroupName
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Group name updated successfully!');
                        $('#editGroupModal').modal('hide');
                        chatTitle.text(newGroupName); // Update chat title immediately
                        // Optionally, reload sidebar contacts to reflect change
                        location.reload();
                    } else {
                        alert('Error updating group name: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error updating group name.');
                }
            });
        });

        // Handle message editing
        $('.chat-messages').on('click', '.edit-message-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();

            editingMessageId = $(this).data('message-id');
            const messageContent = decodeURIComponent($(this).data('message-content'));

            messageInput.val(messageContent);
            sendButton.addClass('d-none');
            editMessageActions.removeClass('d-none');
            messageInput.focus();
        });

        // Cancel edit mode
        cancelEditBtn.on('click', function() {
            messageInput.val('');
            editingMessageId = null;
            sendButton.removeClass('d-none');
            editMessageActions.addClass('d-none');
        });

        // Save edited message
        saveEditBtn.on('click', function() {
            const newMessageContent = messageInput.val().trim();

            if (newMessageContent === '' || editingMessageId === null) {
                alert('Message content cannot be empty or no message selected for edit.');
                return;
            }

            $.ajax({
                url: '../ajax/edit_message.php',
                method: 'POST',
                data: {
                    message_id: editingMessageId,
                    message_content: newMessageContent
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        messageInput.val('');
                        editingMessageId = null;
                        sendButton.removeClass('d-none');
                        editMessageActions.addClass('d-none');
                        loadMessages(); // Reload messages to show the updated one
                    } else {
                        alert('Error editing message: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error editing message.');
                }
            });
        });

        // Handle sending messages (original send functionality)
        messageForm.on('submit', function(e) {
            e.preventDefault();

            // If we are in edit mode, the saveEditBtn handles the submission
            if (editingMessageId !== null) {
                saveEditBtn.click(); // Trigger the save function
                return;
            }

            const messageContent = messageInput.val().trim();

            if ((messageContent === '' && selectedAttachment === null) || !currentChatType || currentChatId === null) {
                return;
            }

            const formData = new FormData();
            formData.append('message', messageContent);
            formData.append('chat_type', currentChatType);
            formData.append('chat_id', currentChatId);
            if (selectedAttachment) {
                formData.append('attachment', selectedAttachment);
            }

            $.ajax({
                url: '../ajax/send_message.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        messageInput.val('');
                        removeAttachment(); // Clear attachment preview
                        loadMessages(); // Reload messages to show the new one
                    } else {
                        alert('Error sending message: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error sending message.');
                }
            });
        });

        // Attachment handling
        attachButton.on('click', function() {
            attachmentInput.click();
        });

        attachmentInput.on('change', function(e) {
            selectedAttachment = e.target.files[0];
            if (selectedAttachment) {
                attachmentName.text(selectedAttachment.name);
                if (selectedAttachment.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.attr('src', e.target.result).removeClass('d-none');
                    };
                    reader.readAsDataURL(selectedAttachment);
                } else {
                    previewImage.addClass('d-none');
                }
                attachmentPreviewDiv.removeClass('d-none');
            } else {
                removeAttachment();
            }
        });

        removeAttachmentButton.on('click', function() {
            removeAttachment();
        });

        function removeAttachment() {
            selectedAttachment = null;
            attachmentInput.val('');
            attachmentPreviewDiv.addClass('d-none');
            previewImage.addClass('d-none').attr('src', '');
            attachmentName.text('');
        }

        // Initial load/state
        loadMessages(); // Display initial instruction

        // Search contacts functionality (basic filter)
        $('#searchContacts').on('keyup', function() {
            const searchTerm = $(this).val().toLowerCase();
            $('.contact-item').each(function() {
                const contactName = $(this).text().toLowerCase();
                if (contactName.includes(searchTerm)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // New Group Modal - Create Group button handler
        $('#createGroupBtn').on('click', function() {
            const groupName = $('input[name="groupName"]').val().trim();
            const isDepartmentGroup = $('#isDepartmentGroup').is(':checked');
            const members = $('select[name="members[]"]').val(); // Array of selected member IDs

            if (!groupName) {
                alert('Group name cannot be empty.');
                return;
            }

            $.ajax({
                url: '../ajax/create_group.php',
                method: 'POST',
                data: {
                    groupName: groupName,
                    isDepartmentGroup: isDepartmentGroup ? 1 : 0,
                    members: members // Pass selected member IDs
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Group created successfully!');
                        $('#newGroupModal').modal('hide');
                        // Optionally, reload the page or update the contact list dynamically
                        location.reload();
                    } else {
                        alert('Error creating group: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error creating group.');
                }
            });
        });

        // Message Reactions
        $('.chat-messages').on('click', '.add-reaction-btn', function() {
            const messageId = $(this).data('message-id');
            $('.reaction-picker').not(`[data-message-id="${messageId}"]`).addClass('d-none'); // Hide other pickers
            $(`.reaction-picker[data-message-id="${messageId}"]`).toggleClass('d-none');
        });

        $('.chat-messages').on('click', '.reaction-emoji', function() {
            const messageId = $(this).closest('.reaction-picker').data('message-id');
            const reactionType = $(this).data('reaction-type');

            // Hide the picker
            $(`.reaction-picker[data-message-id="${messageId}"]`).addClass('d-none');

            $.ajax({
                url: '../ajax/add_reaction.php',
                method: 'POST',
                data: {
                    message_id: messageId,
                    reaction_type: reactionType
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        loadMessages(); // Reload messages to reflect new reactions
                    } else {
                        alert('Error adding reaction: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error adding reaction.');
                }
            });
        });

        // Handle clicking on an existing reaction badge
        $('.chat-messages').on('click', '.reaction-badge', function() {
            const messageId = $(this).data('message-id');
            const reactionType = $(this).data('reaction-type');

            // Simulate clicking the same emoji in the picker to trigger removal/update
            $.ajax({
                url: '../ajax/add_reaction.php',
                method: 'POST',
                data: {
                    message_id: messageId,
                    reaction_type: reactionType
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        loadMessages(); // Reload messages to reflect new reactions
                    } else {
                        alert('Error modifying reaction: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error modifying reaction.');
                }
            });
        });

        // Emoji picker for messages
        const emojiButton = $('#emojiButton');
        const emojiPicker = $('#emojiPicker');

        emojiButton.on('click', function() {
            emojiPicker.toggleClass('d-none');
        });

        emojiPicker.on('click', '.emoji-item', function() {
            const emoji = $(this).data('emoji');
            const currentMessage = messageInput.val();
            messageInput.val(currentMessage + emoji);
            emojiPicker.addClass('d-none'); // Hide picker after selection
            messageInput.focus(); // Keep focus on input
        });

        // Hide emoji picker if clicked outside
        $(document).on('click', function(e) {
            if (!emojiPicker.is(e.target) && !emojiButton.is(e.target) && emojiPicker.has(e.target).length === 0 && emojiButton.has(e.target).length === 0) {
                emojiPicker.addClass('d-none');
            }
        });

        // Update the openImageViewer function to handle image loading
        function openImageViewer(imagePath) {
            const modalImage = document.getElementById('modalImage');
            const modal = document.getElementById('imageViewerModal');

            // Show loading state
            modalImage.style.opacity = '0';

            // Load the image
            const img = new Image();
            img.onload = function() {
                modalImage.src = imagePath;
                modalImage.style.opacity = '1';
            };
            img.onerror = function() {
                alert('Error loading image. Please try again.');
                const imageViewerModal = bootstrap.Modal.getInstance(modal);
                if (imageViewerModal) {
                    imageViewerModal.hide();
                }
            };
            img.src = imagePath;

            const imageViewerModal = new bootstrap.Modal(modal);
            imageViewerModal.show();
        }

        // Add transition for image loading
        document.getElementById('modalImage').style.transition = 'opacity 0.3s ease-in-out';

        // Add keyboard event listener for closing modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const imageViewerModal = bootstrap.Modal.getInstance(document.getElementById('imageViewerModal'));
                if (imageViewerModal) {
                    imageViewerModal.hide();
                }
            }
        });

        // Add delete message handler after the edit message handlers
        // Handle message deletion
        $('.chat-messages').on('click', '.delete-message-btn', function() {
            if (!confirm('Are you sure you want to delete this message?')) {
                return;
            }

            const messageId = $(this).data('message-id');

            $.ajax({
                url: '../ajax/delete_message.php',
                method: 'POST',
                data: {
                    message_id: messageId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        loadMessages(); // Reload messages to reflect deletion
                    } else {
                        alert('Error deleting message: ' + response.error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    alert('Network error deleting message.');
                }
            });
        });
    </script>
</body>

</html>