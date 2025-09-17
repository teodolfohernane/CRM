<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: sign-in.php");
  exit();
}

if (!has_access('messages')) {
  header("Location: forbidden.view.php");
  exit();
}


if (!isset($_SESSION['initiated'])) {
  session_regenerate_id(true);
  $_SESSION['initiated'] = true;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Messages</title>
  <?php include 'includes/header_includes.php'; ?>
  <style>
    .chat-bubble {
      word-break: break-word;
      overflow-wrap: anywhere;
      white-space: pre-line;
    }

    /* Group Settings Sidebar Styles */
    .group-settings-sidebar {
      position: absolute;
      top: 0;
      right: -400px;
      width: 400px;
      height: 100%;
      background: white;
      box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
      z-index: 1050;
      transition: right 0.3s ease;
      overflow-y: auto;
      display: block;
    }

    .group-settings-sidebar.open {
      right: 0;
    }

    .group-settings-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.3);
      z-index: 1040;
      opacity: 0;
      visibility: hidden;
      transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    .group-settings-overlay.show {
      opacity: 1;
      visibility: visible;
    }

    .settings-header {
      padding: 20px;
      border-bottom: 1px solid #e9ecef;
      background: #f8f9fa;
    }

    .settings-content {
      padding: 20px;
    }

    .settings-option {
      padding: 15px;
      border-bottom: 1px solid #e9ecef;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .settings-option:hover {
      background-color: #f8f9fa;
    }

    .settings-option.danger {
      color: #dc3545;
    }

    .settings-option.danger:hover {
      background-color: #f8d7da;
    }

    /* Group profile and members styling */
    .settings-option .rounded-circle {
      border: 2px solid #e9ecef;
    }

    .settings-option .badge {
      font-size: 0.7em;
    }

    /* Ensure chat container has relative positioning for sidebar */
    .col-md-8.col-lg-9 {
      position: relative;
      overflow: hidden;
    }

    /* Custom Modal Styles with Amazing Animations */
    .custom-modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(8px);
      z-index: 9999;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      visibility: hidden;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .custom-modal-overlay.show {
      opacity: 1;
      visibility: visible;
    }

    .custom-modal {
      transform: scale(0.7) translateY(50px);
      opacity: 0;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .custom-modal-overlay.show .custom-modal {
      transform: scale(1) translateY(0);
      opacity: 1;
    }

    .custom-modal-content {
      background: white;
      border-radius: 20px;
      padding: 40px;
      text-align: center;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
      max-width: 400px;
      width: 90%;
      position: relative;
      overflow: hidden;
    }

    .custom-modal-content::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
      animation: shimmer 2s ease-in-out infinite;
    }

    @keyframes shimmer {

      0%,
      100% {
        transform: translateX(-100%);
      }

      50% {
        transform: translateX(100%);
      }
    }

    .confirmation-icon {
      margin-bottom: 30px;
      animation: iconFloat 3s ease-in-out infinite;
    }

    @keyframes iconFloat {

      0%,
      100% {
        transform: translateY(0px);
      }

      50% {
        transform: translateY(-10px);
      }
    }

    .icon-circle {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
      animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {

      0%,
      100% {
        transform: scale(1);
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
      }

      50% {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
      }
    }

    .icon-circle i {
      color: white;
      font-size: 32px;
      animation: iconRotate 4s linear infinite;
    }

    @keyframes iconRotate {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }

    .confirmation-title {
      font-size: 24px;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 15px;
      animation: slideInUp 0.6s ease-out;
    }

    .confirmation-message {
      color: #718096;
      font-size: 16px;
      line-height: 1.6;
      margin-bottom: 30px;
      animation: slideInUp 0.6s ease-out 0.1s both;
    }

    .confirmation-actions {
      display: flex;
      gap: 15px;
      justify-content: center;
      animation: slideInUp 0.6s ease-out 0.2s both;
    }

    .confirmation-actions .btn {
      padding: 12px 24px;
      border-radius: 12px;
      font-weight: 600;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .confirmation-actions .btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }

    .confirmation-actions .btn:hover::before {
      left: 100%;
    }

    .confirmation-actions .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    @keyframes slideInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Success animation for when members are added */
    .custom-modal-content.success .icon-circle {
      background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
      animation: successPulse 0.6s ease-out;
    }

    .custom-modal-content.success .icon-circle i {
      animation: successCheck 0.6s ease-out;
    }

    @keyframes successPulse {
      0% {
        transform: scale(1);
      }

      50% {
        transform: scale(1.2);
      }

      100% {
        transform: scale(1);
      }
    }

    @keyframes successCheck {
      0% {
        transform: rotate(0deg) scale(0.8);
      }

      50% {
        transform: rotate(180deg) scale(1.2);
      }

      100% {
        transform: rotate(360deg) scale(1);
      }
    }

    /* Sidebar Panel Transitions */
    .settings-content {
      transition: opacity 0.3s ease, transform 0.3s ease;
    }

    .settings-content.slide-out {
      opacity: 0;
      transform: translateX(20px);
    }

    .settings-content.slide-in {
      opacity: 0;
      transform: translateX(-20px);
    }

    .settings-content.slide-in.show {
      opacity: 1;
      transform: translateX(0);
    }

    /* Add Members Panel Specific Styles */
    .add-members-panel {
      opacity: 1;
      transform: translateX(0);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .add-members-panel.slide-in {
      opacity: 0;
      transform: translateX(-20px);
    }

    .add-members-panel.slide-in.show {
      opacity: 1;
      transform: translateX(0);
    }

    /* Edit Group Panel Specific Styles */
    .edit-group-panel {
      opacity: 1;
      transform: translateX(0);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .edit-group-panel.slide-in {
      opacity: 0;
      transform: translateX(-20px);
    }

    .edit-group-panel.slide-in.show {
      opacity: 1;
      transform: translateX(0);
    }

    /* Sticky Header for Group Settings */
    .settings-header {
      position: sticky;
      top: 0;
      background: white;
      z-index: 10;
      padding: 15px 20px;
      border-bottom: 1px solid #e9ecef;
      margin: 0 -20px 20px -20px;
    }

    .settings-header h5 {
      text-align: center;
      flex-grow: 1;
      margin: 0;
    }

    .settings-content {
      padding-top: 0;
    }

    /* Hide scrollbars but keep scrolling functionality */
    .group-settings-sidebar::-webkit-scrollbar,
    .settings-content::-webkit-scrollbar,
    #sidebarAddMembersList::-webkit-scrollbar {
      width: 0;
      background: transparent;
    }

    .group-settings-sidebar::-webkit-scrollbar-track,
    .settings-content::-webkit-scrollbar-track,
    #sidebarAddMembersList::-webkit-scrollbar-track {
      background: transparent;
    }

    .group-settings-sidebar::-webkit-scrollbar-thumb,
    .settings-content::-webkit-scrollbar-thumb,
    #sidebarAddMembersList::-webkit-scrollbar-thumb {
      background: transparent;
    }

    /* Firefox scrollbar hiding */
    .group-settings-sidebar,
    .settings-content,
    #sidebarAddMembersList {
      scrollbar-width: none;
      -ms-overflow-style: none;
    }

    /* Remove Member Modal Specific Styles */
    .remove-member-modal .icon-circle {
      background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
      box-shadow: 0 10px 30px rgba(229, 62, 62, 0.3);
      animation: removePulse 2s ease-in-out infinite;
    }

    @keyframes removePulse {

      0%,
      100% {
        transform: scale(1);
        box-shadow: 0 10px 30px rgba(229, 62, 62, 0.3);
      }

      50% {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(229, 62, 62, 0.4);
      }
    }

    .remove-member-modal .icon-circle i {
      animation: removeShake 3s ease-in-out infinite;
    }

    @keyframes removeShake {

      0%,
      100% {
        transform: rotate(0deg);
      }

      25% {
        transform: rotate(-5deg);
      }

      75% {
        transform: rotate(5deg);
      }
    }

    .remove-member-modal.success .icon-circle {
      background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
      animation: successPulse 0.6s ease-out;
    }

    .remove-member-modal.success .icon-circle i {
      animation: successCheck 0.6s ease-out;
    }

    /* Edit Group Modal Specific Styles */
    .edit-group-modal .icon-circle {
      background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
      box-shadow: 0 10px 30px rgba(66, 153, 225, 0.3);
      animation: editPulse 2s ease-in-out infinite;
    }

    @keyframes editPulse {

      0%,
      100% {
        transform: scale(1);
        box-shadow: 0 10px 30px rgba(66, 153, 225, 0.3);
      }

      50% {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(66, 153, 225, 0.4);
      }
    }

    .edit-group-modal .icon-circle i {
      animation: editBounce 3s ease-in-out infinite;
    }

    @keyframes editBounce {

      0%,
      100% {
        transform: translateY(0px);
      }

      50% {
        transform: translateY(-5px);
      }
    }

    .edit-group-modal.success .icon-circle {
      background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
      animation: successPulse 0.6s ease-out;
    }

    .edit-group-modal.success .icon-circle i {
      animation: successCheck 0.6s ease-out;
    }

    /* Media Grid Styles */
    .media-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
    }

    .media-item {
      aspect-ratio: 1;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s ease;
    }

    .media-item:hover {
      transform: scale(1.05);
    }

    .media-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    /* Video Styles */
    .video-item {
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      margin-bottom: 12px;
    }

    .video-item video {
      width: 100%;
      max-height: 200px;
      object-fit: cover;
    }

    /* Document List Styles */
    .list-group-item {
      padding: 0.75rem 1rem;
      border: 1px solid rgba(0, 0, 0, .125);
      margin-bottom: 0.5rem;
      border-radius: 0.375rem;
      transition: all 0.2s ease;
    }

    .list-group-item:hover {
      background-color: #f8f9fa;
      transform: translateY(-1px);
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .list-group-item .text-truncate {
      max-width: 100%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .list-group-item .flex-shrink-0 {
      flex-shrink: 0;
    }

    .list-group-item .min-w-0 {
      min-width: 0;
    }

    /* Attachment Styles */
    .attachment-only {
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s ease;
    }

    .attachment-only:hover {
      transform: scale(1.02);
    }

    .attachment-only img {
      max-width: 300px;
      max-height: 250px;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .attachment-only video {
      max-width: 300px;
      max-height: 250px;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .attachment-only .file-attachment {
      background: #f8f9fa;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      max-width: 300px;
    }

    /* Create Group Modal Specific Styles */
    .create-group-modal .icon-circle {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
      animation: createPulse 2s ease-in-out infinite;
    }

    @keyframes createPulse {

      0%,
      100% {
        transform: scale(1);
        box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
      }

      50% {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(16, 185, 129, 0.4);
      }
    }

    .create-group-modal .icon-circle i {
      animation: createBounce 3s ease-in-out infinite;
    }

    @keyframes createBounce {

      0%,
      100% {
        transform: translateY(0px) scale(1);
      }

      50% {
        transform: translateY(-5px) scale(1.1);
      }
    }

    .create-group-modal.success .icon-circle {
      background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
      animation: successPulse 0.6s ease-out;
    }

    .create-group-modal.success .icon-circle i {
      animation: successCheck 0.6s ease-out;
    }

    /* Leave Group Modal Specific Styles */
    .leave-group-modal .icon-circle {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
      animation: leavePulse 2s ease-in-out infinite;
    }

    @keyframes leavePulse {

      0%,
      100% {
        transform: scale(1);
        box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
      }

      50% {
        transform: scale(1.05);
        box-shadow: 0 15px 40px rgba(239, 68, 68, 0.4);
      }
    }

    .leave-group-modal .icon-circle i {
      animation: leaveShake 3s ease-in-out infinite;
    }

    @keyframes leaveShake {

      0%,
      100% {
        transform: translateX(0px) rotate(0deg);
      }

      25% {
        transform: translateX(-2px) rotate(-2deg);
      }

      75% {
        transform: translateX(2px) rotate(2deg);
      }
    }

    .leave-group-modal.success .icon-circle {
      background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
      animation: successPulse 0.6s ease-out;
    }

    .leave-group-modal.success .icon-circle i {
      animation: successCheck 0.6s ease-out;
    }
  </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
  <?php include 'includes/sidenav.php'; ?>

  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <?php include 'includes/header.php'; ?>
    <div class="container-fluid py-4">
      <!-- Header -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2 class="fw-bold mb-1">Messages</h2>
          <p class="text-muted mb-0">Communicate with your team and share files efficiently.</p>
        </div>
      </div>
      <div class="row g-0" style="height: 75vh; min-height: 500px;">
        <!-- Sidebar -->
        <div class="col-md-4 col-lg-3 border-end bg-white d-flex flex-column"
          style="min-width: 280px; max-width: 350px;">
          <div class="p-3">
            <div class="input-group mb-3">
              <span class="input-group-text bg-white border-end-0"><i class="fas fa-search"></i></span>
              <input type="text" class="form-control border-start-0" id="userSearch" placeholder="Search users...">
            </div>
            <ul class="nav nav-tabs mb-3" id="chatTypeTabs" role="tablist">
              <li class="nav-item flex-fill text-center" role="presentation">
                <button class="nav-link active w-100" id="direct-tab" data-bs-toggle="tab" data-bs-target="#direct"
                  type="button" role="tab">Direct</button>
              </li>
              <li class="nav-item flex-fill text-center" role="presentation">
                <button class="nav-link w-100" id="group-tab" data-bs-toggle="tab" data-bs-target="#group" type="button"
                  role="tab">Group</button>
              </li>
            </ul>
            <div class="tab-content" id="chatTypeTabsContent" style="height: calc(60vh - 100px); overflow-y: auto;">
              <div class="tab-pane fade show active " id="direct" role="tabpanel">
                <div id="userList" class="list-group list-group-flush theme-sidebar"></div>
              </div>
              <div class="tab-pane fade " id="group" role="tabpanel">
                <div class="d-flex flex-column gap-2 p-2 theme-sidebar">
                  <button id="addGroupChatBtn"
                    class="btn btn-success mb-2 w-100 d-flex align-items-center justify-content-center gap-2"
                    onclick="openNewGroupModal()">
                    <i class="fas fa-users me-2"></i> Add Group Chat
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
          <div id="chatHeader" class="d-flex align-items-center justify-content-between border-bottom p-3 bg-white"
            style="min-height: 70px; display:none;"></div>
          <!-- Chat Messages -->
          <div id="chatMessages" class="flex-grow-1 overflow-auto p-4" style="background:transparent;"></div>
          <!-- Message Input -->
          <div id="messageInputArea" class="border-top p-3 bg-white" style="display:none;">
            <form id="messageForm" class="d-flex align-items-center">
              <input type="file" id="attachment" name="attachment" class="form-control me-2" style="max-width:180px;">
              <button type="button" id="emojiBtn" class="btn btn-link text-muted p-0 me-2" tabindex="-1"><span
                  style="font-size: 1.3em;">😊</span></button>
              <input type="text" id="messageInput" name="message" class="form-control me-2"
                placeholder="Type a message..." autocomplete="off">
              <button type="submit" class="btn btn-primary rounded-circle"><i class="fas fa-paper-plane"></i></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- New Group Modal -->
  <div class="modal fade" id="newGroupModal" tabindex="-1" aria-labelledby="newGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="newGroupModalLabel">Create New Group</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
            onclick="closeNewGroupModal()"></button>
        </div>
        <form id="newGroupForm">
          <div class="modal-body pt-0">
            <div class="mb-4 d-flex flex-column align-items-center text-center">
              <label class="form-label text-secondary mb-2">Group Profile Image</label><br>
              <img id="groupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile"
                class="rounded-circle border mb-2" style="width:80px;height:80px;object-fit:cover;display:block;">
              <input type="file" id="groupProfileInput" accept="image/*" class="d-none"
                onchange="previewGroupProfile(event)">
              <button type="button" class="btn btn-sm btn-outline-secondary mt-2"
                onclick="document.getElementById('groupProfileInput').click();">Change Image</button>
            </div>
            <div class="mb-3">
              <label class="form-label">Group Name</label>
              <input type="text" class="form-control" id="groupNameInput" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Search Members</label>
              <div class="position-relative">
                <input type="text" id="groupUserSearch" class="form-control ps-5" placeholder="Search users">
                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"></i>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Select Members</label>
              <div id="groupUserList" class="overflow-auto" style="max-height:180px;"></div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
              onclick="closeNewGroupModal()">Cancel</button>
            <button type="submit" class="btn btn-primary">Create Group</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Group Settings Sidebar -->
  <div class="group-settings-sidebar" id="groupSettingsSidebar">
    <div class="settings-header d-flex justify-content-between align-items-center">
      <h5 class="fw-bold mb-0">Group Settings</h5>
      <button class="btn btn-link text-muted p-0" id="closeGroupSettingsBtn" style="font-size:1.3em;line-height:1;">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="settings-content">
      <div class="settings-option">
        <h6 class="fw-semibold mb-1">Group Information</h6>
        <p class="text-muted mb-2">Manage basic group details and members.</p>
        <button class="btn btn-sm btn-outline-primary w-100 mb-2" onclick="openEditGroupInfoModal()">Edit Group
          Info</button>
        <button class="btn btn-sm btn-outline-secondary w-100" onclick="openManageMembersModal()">Manage
          Members</button>
      </div>
      <div class="settings-option">
        <h6 class="fw-semibold mb-1">Group Actions</h6>
        <p class="text-muted mb-2">Perform actions specific to this group.</p>
        <button class="btn btn-sm btn-outline-danger w-100" onclick="openLeaveGroupModal()">Leave Group</button>
      </div>
    </div>
  </div>
  <div class="group-settings-overlay" id="groupSettingsOverlay"></div>

  <!-- Edit Group Info Modal -->
  <div class="modal fade" id="editGroupInfoModal" tabindex="-1" aria-labelledby="editGroupInfoModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="editGroupInfoModalLabel">Edit Group Info</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="editGroupInfoForm">
          <div class="modal-body pt-0">
            <div class="mb-4 d-flex flex-column align-items-center text-center">
              <label class="form-label text-secondary mb-2">Group Profile Image</label><br>
              <img id="editGroupProfilePreview" src="../../media/assetlogo-removebg-preview.png" alt="Group Profile"
                class="rounded-circle border mb-2" style="width:80px;height:80px;object-fit:cover;">
              <input type="file" id="editGroupProfileInput" accept="image/*" class="d-none"
                onchange="previewEditGroupProfile(event)">
              <button type="button" class="btn btn-sm btn-outline-secondary mt-2"
                onclick="document.getElementById('editGroupProfileInput').click();">Change Image</button>
            </div>
            <div class="mb-3">
              <label class="form-label">Group Name</label>
              <input type="text" class="form-control" id="editGroupNameInput" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Group Description</label>
              <textarea class="form-control" id="editGroupDescriptionInput" rows="3"></textarea>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Manage Members Modal -->
  <div class="modal fade" id="manageMembersModal" tabindex="-1" aria-labelledby="manageMembersModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="manageMembersModalLabel">Add Members</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0">
          <div class="mb-3">
            <label class="form-label">Search Members</label>
            <div class="position-relative">
              <input type="text" id="manageMembersUserSearch" class="form-control ps-5" placeholder="Search users">
              <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"></i>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Select Members to Add</label>
            <div id="groupUserList" class="overflow-auto" style="max-height:300px;"></div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" onclick="addMemberToGroup()">Add Selected Members</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Custom Add Members Confirmation Modal -->
  <div class="custom-modal-overlay" id="addMembersConfirmModal">
    <div class="custom-modal">
      <div class="custom-modal-content">
        <div class="confirmation-icon">
          <div class="icon-circle">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <h3 class="confirmation-title">Add Members</h3>
        <p class="confirmation-message">Are you sure you want to add <span id="selectedMembersCount">0</span> member(s)
          to this group?</p>
        <div class="confirmation-actions">
          <button class="btn btn-outline-secondary" onclick="closeAddMembersConfirmation()">Cancel</button>
          <button class="btn btn-primary" onclick="confirmAddMembers()">Add Members</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Custom Remove Member Confirmation Modal -->
  <div class="custom-modal-overlay" id="removeMemberConfirmModal">
    <div class="custom-modal">
      <div class="custom-modal-content remove-member-modal">
        <div class="confirmation-icon">
          <div class="icon-circle remove-icon-circle">
            <i class="fas fa-user-minus"></i>
          </div>
        </div>
        <h3 class="confirmation-title">Remove Member</h3>
        <p class="confirmation-message">Are you sure you want to remove <span id="memberToRemoveName">this member</span>
          from the group?</p>
        <div class="confirmation-actions">
          <button class="btn btn-outline-secondary" onclick="closeRemoveMemberConfirmation()">Cancel</button>
          <button class="btn btn-danger" onclick="confirmRemoveMember()">Remove Member</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Custom Edit Group Info Confirmation Modal -->
  <div class="custom-modal-overlay" id="editGroupConfirmModal">
    <div class="custom-modal">
      <div class="custom-modal-content edit-group-modal">
        <div class="confirmation-icon">
          <div class="icon-circle edit-icon-circle">
            <i class="fas fa-edit"></i>
          </div>
        </div>
        <h3 class="confirmation-title">Update Group Info</h3>
        <p class="confirmation-message">Are you sure you want to update the group information?</p>
        <div class="confirmation-actions">
          <button class="btn btn-outline-secondary" onclick="closeEditGroupConfirmation()">Cancel</button>
          <button class="btn btn-primary" onclick="confirmEditGroup()">Update Group</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Custom Create Group Confirmation Modal -->
  <div class="custom-modal-overlay" id="createGroupConfirmModal">
    <div class="custom-modal">
      <div class="custom-modal-content create-group-modal">
        <div class="confirmation-icon">
          <div class="icon-circle create-icon-circle">
            <i class="fas fa-users"></i>
          </div>
        </div>
        <h3 class="confirmation-title">Create New Group</h3>
        <p class="confirmation-message">Are you sure you want to create this group with <span
            id="selectedMembersCountCreate">0</span> member(s)?</p>
        <div class="confirmation-actions">
          <button class="btn btn-outline-secondary" onclick="closeCreateGroupConfirmation()">Cancel</button>
          <button class="btn btn-success" onclick="confirmCreateGroup()">Create Group</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Custom Leave Group Confirmation Modal -->
  <div class="custom-modal-overlay" id="leaveGroupConfirmModal">
    <div class="custom-modal">
      <div class="custom-modal-content leave-group-modal">
        <div class="confirmation-icon">
          <div class="icon-circle leave-icon-circle">
            <i class="fas fa-sign-out-alt"></i>
          </div>
        </div>
        <h3 class="confirmation-title">Leave Group</h3>
        <p class="confirmation-message">Are you sure you want to leave this group? You won't be able to see group
          messages anymore.</p>
        <div class="confirmation-actions">
          <button class="btn btn-outline-secondary" onclick="closeLeaveGroupConfirmation()">Cancel</button>
          <button class="btn btn-danger" onclick="confirmLeaveGroup()">Leave Group</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Leave Group Modal -->
  <div class="modal fade" id="leaveGroupModal" tabindex="-1" aria-labelledby="leaveGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="leaveGroupModalLabel">Leave Group</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0">
          <p>Are you sure you want to leave this group? This action cannot be undone.</p>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" onclick="confirmLeaveGroup()">Leave Group</button>
        </div>
      </div>
    </div>
  </div>

  <!-- JavaScript for interactive features -->
  <script>
    // Modal handling functions
    function openNewChatModal() {
      document.getElementById('newChatModal').classList.remove('hidden');
    }

    function closeNewChatModal() {
      document.getElementById('newChatModal').classList.add('hidden');
    }

    function openNewGroupModal() {
      const modal = new bootstrap.Modal(document.getElementById('newGroupModal'));
      modal.show();

      // Reset form fields
      setTimeout(() => {
        const form = document.getElementById('newGroupForm');
        if (form) form.reset();

        // Reset image preview
        const imagePreview = document.getElementById('groupProfilePreview');
        if (imagePreview) {
          imagePreview.src = '../../media/assetlogo-removebg-preview.png';
          imagePreview.style.display = 'block';
        }

        // Clear member selections
        const checkboxes = document.querySelectorAll('input[name="group_members[]"]');
        checkboxes.forEach(cb => cb.checked = false);

        // Clear group name
        const groupNameInput = document.getElementById('groupNameInput');
        if (groupNameInput) groupNameInput.value = '';
      }, 100);
    }

    function closeNewGroupModal() {
      const modalEl = document.getElementById('newGroupModal');
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();

      // Clear form data
      window.pendingGroupData = null;
    }

    function openFileUpload() {
      document.getElementById('fileUploadModal').classList.remove('hidden');
    }

    function closeFileUpload() {
      document.getElementById('fileUploadModal').classList.add('hidden');
    }

    // Chat type switching
    function switchChatType(type) {
      const tabs = document.querySelectorAll('.border-b button');
      tabs.forEach(tab => {
        tab.classList.remove('border-b-2', 'border-blue-500', 'text-blue-600');
        tab.classList.add('text-gray-500');
      });
      event.target.classList.add('border-b-2', 'border-blue-500', 'text-blue-600');
      event.target.classList.remove('text-gray-500');
      // Add your chat type switching logic here
    }

    // Form submission handlers
    document.addEventListener('DOMContentLoaded', function () {
      // --- Admin Direct Messaging Logic ---
      let currentUser = {
        id: <?php echo isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : 0; ?>,
        name: <?php echo json_encode($_SESSION['admin_name'] ?? 'Admin'); ?>,
        type: 'admin'
      };
      let selectedUser = null;
      let unreadCounts = {};
      let onlineUsers = {};
      let selectedGroup = null;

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
                        <div class="avatar bg-secondary text-white rounded-circle me-3" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${user.profile_initial}</div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between">
                                <span class="fw-semibold">${user.name}${onlineDot}${badge}</span>
                    <small class="text-muted">${user.type_label}</small>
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
        selectedUser = user;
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

      async function fetchUnreadCounts() {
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
            if (data.success) unreadCounts = data.counts || {};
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
              attachmentHTML = `<div class='attachment-only'><img src='../${msg.attachment}' alt='attachment' class='chat-img-thumb' data-full='../${msg.attachment}'></div>`;
            } else if (["mp4", "webm", "ogg"].includes(ext)) {
              attachmentHTML = `<div class='attachment-only'><video src='../${msg.attachment}' controls></video></div>`;
            } else {
              attachmentHTML = `<div class='attachment-only file-attachment'><i class='bi bi-paperclip text-primary fs-5 me-2'></i><a href='../${msg.attachment}' target='_blank' class='text-primary text-decoration-none'>${filename}</a></div>`;
            }
          }
          let unsentBtn = '';
          if (isSent && msg.message !== 'Message unsent') {
            unsentBtn = `
                            <div class="dropdown d-inline-block ms-2 message-menu">
                                <button class="btn btn-link p-0 text-dark message-menu-btn" data-id="${msg.id}" title="More" style="font-size:1.3em;line-height:1;opacity:1;visibility:visible;">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu" style="display:none;position:absolute;z-index:1000;min-width:120px;box-shadow:0 2px 8px rgba(0,0,0,0.15);background:#fff;border-radius:6px;padding:0.5em 0;">
                                    <button class="dropdown-item unsent-action" data-id="${msg.id}" style="width:100%;text-align:left;background:none;border:none;padding:8px 16px;cursor:pointer;">Unsent message</button>
                                </div>
                            </div>
                        `;
          }
          let unsentClass = '';
          let messageHTML = msg.message || '';
          if (msg.message === 'Message unsent') {
            messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
            attachmentHTML = '';
            unsentBtn = '';
            unsentClass = 'opacity-60';
          }
          // Check if message has attachment but no text
          const hasAttachmentOnly = msg.attachment && (!msg.message || msg.message.trim() === '');

          if (hasAttachmentOnly) {
            // Render attachment without chat bubble
            chat.innerHTML += `
                            <div class="d-flex ${align} mb-3 ${unsentClass}" data-msg-id="${msg.id}" style="position:relative;">
                                ${isSent ? '' : `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`}
                                <div>
                                    ${attachmentHTML}
                                    <small class="text-muted ms-2">${new Date(msg.sent_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>
                                </div>
                                ${isSent ? `<div class="avatar bg-info text-white rounded-circle ms-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                            </div>
                        `;
          } else {
            // Render text message with chat bubble
            chat.innerHTML += `
                        <div class="d-flex ${align} mb-3 ${unsentClass}" data-msg-id="${msg.id}" style="position:relative;">
                            ${isSent ? '' : `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`}
                            <div>
                                <div class="${bubble} rounded-3 p-3 shadow-sm mb-1 d-flex align-items-center chat-bubble" style="min-width:180px;max-width:350px;position:relative;">
                                    ${isSent ? `<span style='position:absolute;top:50%;right:10px;z-index:2;transform:translateY(-50%);'>${unsentBtn}</span>` : ''}
                                    <span class="mb-0">${messageHTML}</span>
                                </div>
                                ${attachmentHTML}
                                <small class="text-muted ms-2">${new Date(msg.sent_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>
                            </div>
                            ${isSent ? `<div class="avatar bg-info text-white rounded-circle ms-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                        </div>
                    `;
          }
        });
        if (isAtBottom) chat.scrollTop = chat.scrollHeight;
        // Add event listeners for 3-dot menu and unsent action
        setTimeout(() => {
          document.querySelectorAll('.message-menu-btn').forEach(btn => {
            btn.onclick = function (e) {
              e.stopPropagation();
              // Close any other open menus
              document.querySelectorAll('.dropdown-menu').forEach(menu => menu.style.display = 'none');
              const menu = this.parentElement.querySelector('.dropdown-menu');
              if (menu) {
                // Move menu to body for absolute positioning
                document.body.appendChild(menu);
                const rect = this.getBoundingClientRect();
                menu.style.display = 'block';
                menu.style.left = (rect.left + window.scrollX) + 'px';
                menu.style.top = (rect.bottom + window.scrollY + 4) + 'px';
              }
            };
          });
          // Hide menu on click outside
          document.addEventListener('mousedown', function hideMenu(e) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
              if (!menu.contains(e.target) && !document.querySelector('.message-menu-btn')?.contains(e.target)) {
                menu.style.display = 'none';
              }
            });
          });
          document.querySelectorAll('.unsent-action').forEach(btn => {
            btn.onclick = function (e) {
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
                      const msgDiv = document.querySelector(`[data-msg-id='${msgId}']`);
                      if (msgDiv) {
                        const msgText = msgDiv.querySelector('span.mb-0');
                        if (msgText) msgText.innerHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                        msgDiv.classList.add('opacity-60');
                        // Remove menu
                        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.style.display = 'none');
                        // Remove any attachments
                        const attach = msgDiv.querySelector('div.mt-2,div.d-flex.align-items-center');
                        if (attach) attach.innerHTML = '';
                      }
                    } else {
                      alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                    }
                  });
              }
            };
          });
        }, 0);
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

      // --- Emoji Picker Integration ---
      const emojiBtn = document.getElementById('emojiBtn');
      const messageInput = document.getElementById('messageInput');
      if (emojiBtn && messageInput) {
        let emojiPopover = document.createElement('div');
        emojiPopover.style.position = 'absolute';
        emojiPopover.style.zIndex = '9999';
        emojiPopover.style.display = 'none';
        emojiPopover.innerHTML = '<emoji-picker></emoji-picker>';
        document.body.appendChild(emojiPopover);
        const emojiPicker = emojiPopover.querySelector('emoji-picker');
        emojiBtn.addEventListener('click', function (e) {
          e.preventDefault();
          const rect = emojiBtn.getBoundingClientRect();
          emojiPopover.style.display = 'block';
          setTimeout(function () {
            const popoverHeight = emojiPopover.offsetHeight;
            emojiPopover.style.left = (rect.left + window.scrollX) + 'px';
            emojiPopover.style.top = (rect.top + window.scrollY - popoverHeight - 6) + 'px';
          }, 0);
        });
        emojiPicker.addEventListener('emoji-click', function (event) {
          const emoji = event.detail.unicode;
          const start = messageInput.selectionStart;
          const end = messageInput.selectionEnd;
          const value = messageInput.value;
          messageInput.value = value.substring(0, start) + emoji + value.substring(end);
          messageInput.focus();
          messageInput.selectionStart = messageInput.selectionEnd = start + emoji.length;
          emojiPopover.style.display = 'none';
        });
        document.addEventListener('mousedown', function (e) {
          if (emojiPopover.style.display === 'block' && !emojiPopover.contains(e.target) && e.target !== emojiBtn) {
            emojiPopover.style.display = 'none';
          }
        });
        window.addEventListener('scroll', function () {
          if (emojiPopover.style.display === 'block') {
            emojiPopover.style.display = 'none';
          }
        });
      }

      // Polling and search
      setInterval(() => {
        sendHeartbeat();
        fetchOnlineUsers().then(() => {
          loadUserList();
          loadGroupList();
        });
        if (selectedUser) loadMessages();
        if (selectedGroup) loadGroupMessages();
      }, 5000);
      document.getElementById('userSearch').addEventListener('input', function () {
        fetch('../../ajax/messages_handler.php?action=get_users')
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              const q = this.value.toLowerCase();
              const filtered = data.users.filter(u => u.name.toLowerCase().includes(q) || u.type_label.toLowerCase().includes(q));
              renderUserList(filtered);
            }
          });
      });
      // Initial load
      sendHeartbeat();
      fetchOnlineUsers().then(() => {
        loadUserList();
      });
      fetchUnreadCounts();

      // Tab switching logic for Direct/Group Chat
      const directTab = document.getElementById('direct-tab');
      const groupTab = document.getElementById('group-tab');
      const userList = document.getElementById('userList');
      const groupListDiv = document.getElementById('groupList').parentElement;
      const directTabPane = document.getElementById('direct');
      const groupTabPane = document.getElementById('group');
      directTab.addEventListener('click', function () {
        directTab.classList.add('active');
        groupTab.classList.remove('active');
        directTabPane.classList.add('show', 'active');
        groupTabPane.classList.remove('show', 'active');
        selectedUser = null; // Clear direct chat selection
        selectedGroup = null; // Clear group selection

        // Close any open settings sidebar
        if (typeof closeGroupSettings === 'function') {
          closeGroupSettings();
        }

        document.getElementById('chatHeader').style.display = 'none';
        document.getElementById('chatMessages').innerHTML = '';
        document.getElementById('messageInputArea').style.display = 'none';
      });
      groupTab.addEventListener('click', function () {
        groupTab.classList.add('active');
        directTab.classList.remove('active');
        groupTabPane.classList.add('show', 'active');
        directTabPane.classList.remove('show', 'active');
        loadGroupList();
        selectedUser = null; // Clear direct chat selection
        selectedGroup = null; // Clear group selection

        // Close any open settings sidebar
        if (typeof closeGroupSettings === 'function') {
          closeGroupSettings();
        }

        document.getElementById('chatHeader').style.display = 'none';
        document.getElementById('chatMessages').innerHTML = '';
        document.getElementById('messageInputArea').style.display = 'none';
      });

      // New Group Modal Logic
      window.previewGroupProfile = function (event) {
        console.log('previewGroupProfile called');
        const file = event.target.files[0];
        console.log('File selected:', file);

        if (file) {
          // Validate file type
          if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
            return;
          }

          // Validate file size (max 5MB)
          if (file.size > 5 * 1024 * 1024) {
            alert('Image file size should be less than 5MB.');
            return;
          }

          console.log('File validation passed, reading file...');
          const reader = new FileReader();
          reader.onload = function (e) {
            console.log('FileReader onload triggered');
            const preview = document.getElementById('groupProfilePreview');
            console.log('Preview element found:', preview);

            if (preview) {
              preview.src = e.target.result;
              preview.style.display = 'block';
              console.log('Image preview updated successfully');
              console.log('Image data length:', e.target.result.length);
            } else {
              console.error('groupProfilePreview element not found');
            }
          };
          reader.onerror = function () {
            alert('Error reading the image file.');
            console.error('FileReader error');
          };
          reader.readAsDataURL(file);
        } else {
          console.log('No file selected');
        }
      }



      function loadGroupUserList() {
        fetch('../../ajax/messages_handler.php?action=get_users')
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              const userList = document.getElementById('groupUserList');
              userList.innerHTML = '';

              data.users.forEach(user => {
                // Skip self
                if (String(user.id) == String(currentUser.id) && user.user_type === currentUser.type) return;

                const div = document.createElement('div');
                div.className = 'd-flex align-items-center gap-2 p-2 hover-bg-light rounded';
                let profileImg = user.profile_photo || user.sidebar_profile_img || '../../media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http')) {
                  profileImg = profileImg.replace(/^\/+/, '');
                  profileImg = '../' + profileImg;
                }
                const checkboxId = `group_member_${user.user_type}_${user.id}`;
                div.innerHTML = `
                                    <div class="form-check me-2 mb-0">
                                        <input type="checkbox" name="group_members[]" value="${user.id}" class="form-check-input" id="${checkboxId}">
                                    </div>
                                    <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;overflow:hidden;">
                                        <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                    </div>
                                    <div>
                                        <label for="${checkboxId}" class="form-check-label mb-0 text-sm fw-semibold">${user.name}</label>
                                        <p class="mb-0 text-xs text-muted">${user.type_label || ''}</p>
                                    </div>
                                `;
                userList.appendChild(div);
              });

              if (userList.children.length === 0) {
                userList.innerHTML = '<div class="text-center text-muted py-3">No users available.</div>';
              }
            }
          });
      }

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
              if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) groupImg = '../' + groupImg.replace(/^\/+/, '');
              else if (groupImg && groupImg.startsWith('/')) groupImg = '..' + groupImg;
              const unread = unreadCounts[group.id] || 0;
              const badge = unread > 0 ? `<span class='badge rounded-pill bg-danger ms-2'>${unread}</span>` : '';
              const div = document.createElement('a');
              div.href = '#';
              div.className = 'list-group-item list-group-item-action d-flex align-items-center';
              div.innerHTML = `
                                <div class="avatar bg-secondary text-white rounded-circle me-3" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;font-weight:bold;overflow:hidden;">
                                    <img src="${groupImg}" alt="Group" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">${group.name}${badge}</span>
                                    </div>
                                </div>
                            `;
              div.onclick = (e) => {
                e.preventDefault();
                selectGroup(group);
              };
              groupList.appendChild(div);
            });
          } else {
            groupList.innerHTML = '<div class="text-center text-muted py-3">No groups found.</div>';
          }
        });
      }

      async function selectGroup(group) {
        selectedUser = null;
        selectedGroup = group;

        // Close any open settings sidebar
        if (typeof closeGroupSettings === 'function') {
          closeGroupSettings();
        }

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
            renderGroupHeader(selectedGroup);
            document.getElementById('chatHeader').style.display = '';
            document.getElementById('messageInputArea').style.display = '';
            loadGroupMessages();
            loadGroupList(); // Refresh group list to update unread badge
          });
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
            selectedGroup.admin_id = data.admin_id;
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

      function renderGroupHeader(group) {
        let groupImg = group.image || 'media/assetlogo-removebg-preview.png';
        if (groupImg && groupImg.startsWith('data:image')) {
          // Handle base64 image data
          groupImg = groupImg;
        } else if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) {
          groupImg = '../' + groupImg.replace(/^\/+/, '');
        } else if (groupImg && groupImg.startsWith('/')) {
          groupImg = '..' + groupImg;
        }
        document.getElementById('chatHeader').innerHTML = `
                    <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center">
                        <div class="avatar bg-secondary text-white rounded-circle me-3" style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;font-weight:bold;overflow:hidden;">
                            <img src="${groupImg}" alt="Group" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                        </div>
                        <div>
                            <div class="fw-semibold">${group.name}</div>
                            <small class="text-muted">Group</small>
                        </div>
                        </div>
                        <button class="btn btn-link text-muted p-0" title="Group Settings" onclick="openGroupSettings()" style="font-size:1.3em;line-height:1;">
                            <i class="fas fa-cog"></i>
                        </button>
                    </div>
                `;
      }

      function renderGroupMessages(messages) {
        const chat = document.getElementById('chatMessages');
        const isAtBottom = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 50;
        chat.innerHTML = '';
        messages.forEach(msg => {
          const isSent = msg.sender_id == currentUser.id;
          const align = isSent ? 'justify-content-end' : 'justify-content-start';
          const bubble = isSent ? 'bg-primary text-white ms-2' : 'bg-white me-2';
          const initial = isSent ? currentUser.name.charAt(0).toUpperCase() : (msg.sender_name ? msg.sender_name.charAt(0).toUpperCase() : '?');
          let attachmentHTML = '';
          if (msg.attachment) {
            const filename = msg.attachment.split('/').pop();
            const ext = filename.split('.').pop().toLowerCase();
            if (["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes(ext)) {
              attachmentHTML = `<div class='attachment-only'><img src='../../${msg.attachment}' alt='attachment' class='chat-img-thumb' data-full='../../${msg.attachment}'></div>`;
            } else if (["mp4", "webm", "ogg"].includes(ext)) {
              attachmentHTML = `<div class='attachment-only'><video src='../../${msg.attachment}' controls></video></div>`;
            } else {
              attachmentHTML = `<div class='attachment-only file-attachment'><i class='bi bi-paperclip text-primary fs-5 me-2'></i><a href='../../${msg.attachment}' target='_blank' class='text-primary text-decoration-none'>${filename}</a></div>`;
            }
          }
          let unsentBtn = '';
          if (isSent && msg.message !== 'Message unsent') {
            unsentBtn = `
                            <div class="dropdown d-inline-block ms-2 message-menu">
                                <button class="btn btn-link p-0 text-dark message-menu-btn" data-id="${msg.id}" title="More" style="font-size:1.3em;line-height:1;opacity:1;visibility:visible;">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="dropdown-menu" style="display:none;position:absolute;z-index:1000;min-width:120px;box-shadow:0 2px 8px rgba(0,0,0,0.15);background:#fff;border-radius:6px;padding:0.5em 0;">
                                    <button class="dropdown-item unsent-action" data-id="${msg.id}" style="width:100%;text-align:left;background:none;border:none;padding:8px 16px;cursor:pointer;">Unsent message</button>
                                </div>
                            </div>
                        `;
          }
          let unsentClass = '';
          let messageHTML = msg.message || '';
          if (msg.message === 'Message unsent') {
            messageHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
            attachmentHTML = '';
            unsentBtn = '';
            unsentClass = 'opacity-60';
          }
          // Add sender name above the bubble for received messages
          let senderNameHTML = '';
          if (!isSent) {
            let senderName = msg.sender_name || '';
            if (selectedGroup && selectedGroup.admin_id && String(msg.sender_id) === String(selectedGroup.admin_id)) {
              senderName += ' <span style="color:#2563eb;font-weight:bold;background:rgba(37,99,235,0.08);padding:2px 8px;border-radius:6px;">- Admin</span>';
            }
            senderNameHTML = `<div class='fw-semibold text-primary mb-1' style='font-size:0.97em;'>${senderName}</div>`;
          }
          // Check if message has attachment but no text
          const hasAttachmentOnly = msg.attachment && (!msg.message || msg.message.trim() === '');

          if (hasAttachmentOnly) {
            // Render attachment without chat bubble
            chat.innerHTML += `
                            <div class="d-flex ${align} mb-3 ${unsentClass}" data-msg-id="${msg.id}" style="position:relative;">
                                ${isSent ? '' : `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`}
                                <div>
                                    ${senderNameHTML}
                                    ${attachmentHTML}
                                    <small class="text-muted ms-2">${new Date(msg.sent_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>
                                </div>
                                ${isSent ? `<div class="avatar bg-info text-white rounded-circle ms-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                            </div>
                        `;
          } else {
            // Render text message with chat bubble
            chat.innerHTML += `
                        <div class="d-flex ${align} mb-3 ${unsentClass}" data-msg-id="${msg.id}" style="position:relative;">
                            ${isSent ? '' : `<div class="avatar bg-secondary text-white rounded-circle me-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>`}
                    <div>
                                ${senderNameHTML}
                                <div class="${bubble} rounded-3 p-3 shadow-sm mb-1 d-flex align-items-center chat-bubble" style="min-width:180px;max-width:350px;position:relative;">
                                    ${isSent ? `<span style='position:absolute;top:50%;right:10px;z-index:2;transform:translateY(-50%);'>${unsentBtn}</span>` : ''}
                                    <span class="mb-0">${messageHTML}</span>
                                </div>
                                ${attachmentHTML}
                                <small class="text-muted ms-2">${new Date(msg.sent_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>
                    </div>
                            ${isSent ? `<div class="avatar bg-info text-white rounded-circle ms-2" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-weight:bold;">${initial}</div>` : ''}
                </div>
            `;
          }
        });
        if (isAtBottom) chat.scrollTop = chat.scrollHeight;
        // Add event listeners for 3-dot menu and unsent action
        setTimeout(() => {
          document.querySelectorAll('.message-menu-btn').forEach(btn => {
            btn.onclick = function (e) {
              e.stopPropagation();
              // Close any other open menus
              document.querySelectorAll('.dropdown-menu').forEach(menu => menu.style.display = 'none');
              const menu = this.parentElement.querySelector('.dropdown-menu');
              if (menu) {
                // Move menu to body for absolute positioning
                document.body.appendChild(menu);
                const rect = this.getBoundingClientRect();
                menu.style.display = 'block';
                menu.style.left = (rect.left + window.scrollX) + 'px';
                menu.style.top = (rect.bottom + window.scrollY + 4) + 'px';
              }
            };
          });
          // Hide menu on click outside
          document.addEventListener('mousedown', function hideMenu(e) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
              if (!menu.contains(e.target) && !document.querySelector('.message-menu-btn')?.contains(e.target)) {
                menu.style.display = 'none';
              }
            });
          });
          document.querySelectorAll('.unsent-action').forEach(btn => {
            btn.onclick = function (e) {
              e.stopPropagation();
              const msgId = this.getAttribute('data-id');
              if (confirm('Unsent this message?')) {
                fetch('../../ajax/messages_handler.php', {
                  method: 'POST',
                  body: new URLSearchParams({
                    action: selectedGroup ? 'unsent_group_message' : 'unsent_message',
                    message_id: msgId,
                    user_id: currentUser.id
                  })
                })
                  .then(res => res.json())
                  .then(data => {
                    if (data.success) {
                      // Update the message in the UI
                      const msgDiv = document.querySelector(`[data-msg-id='${msgId}']`);
                      if (msgDiv) {
                        const msgText = msgDiv.querySelector('span.mb-0');
                        if (msgText) msgText.innerHTML = `<span style='color:#888;font-style:italic;'>Message unsent</span>`;
                        msgDiv.classList.add('opacity-60');
                        // Remove menu
                        document.querySelectorAll('.dropdown-menu').forEach(menu => menu.style.display = 'none');
                        // Remove any attachments
                        const attach = msgDiv.querySelector('div.mt-2,div.d-flex.align-items-center');
                        if (attach) attach.innerHTML = '';
                      }
                    } else {
                      alert('Failed to unsent message: ' + (data.error || 'Unknown error'));
                    }
                  });
              }
            };
          });
        }, 0);
      }

      // Patch messageForm submission for group chat
      const messageForm = document.getElementById('messageForm');
      messageForm.onsubmit = function (e) {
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
        }
      };

      document.getElementById('groupUserSearch').addEventListener('input', function () {
        fetch('../../ajax/messages_handler.php?action=get_users')
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              const q = this.value.toLowerCase();
              const filtered = data.users.filter(u => u.name.toLowerCase().includes(q) || u.type_label.toLowerCase().includes(q));
              const groupUserList = document.getElementById('groupUserList');
              groupUserList.innerHTML = '';
              filtered.forEach(user => {
                if (user.id == currentUser.id && user.user_type === currentUser.type) return; // skip self
                const div = document.createElement('div');
                div.className = 'flex items-center space-x-3 p-2 hover:bg-gray-50 rounded-lg';
                let profileImg = user.profile_photo || user.sidebar_profile_img || '../../media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http')) {
                  profileImg = profileImg.replace(/^\/+/, '');
                  profileImg = '../' + profileImg;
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
      });

      document.getElementById('newGroupForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const groupName = document.getElementById('groupNameInput').value.trim();
        const memberCheckboxes = document.querySelectorAll('input[name="group_members[]"]:checked');
        const members = Array.from(memberCheckboxes).map(cb => cb.value);

        if (!groupName) {
          alert('Group name is required.');
          return;
        }
        if (members.length === 0) {
          alert('Select at least one member.');
          return;
        }

        // Store form data for later use
        const groupImage = document.getElementById('groupProfilePreview').src;
        console.log('Group image data length:', groupImage.length);
        console.log('Group image data starts with:', groupImage.substring(0, 100));

        window.pendingGroupData = {
          groupName: groupName,
          groupImage: groupImage,
          members: members
        };

        console.log('Pending group data stored:', {
          groupName: groupName,
          groupImageLength: groupImage.length,
          membersCount: members.length
        });

        // Show confirmation modal
        showCreateGroupConfirmation();
      });

      // Ensure group user list loads after modal is fully shown
      document.getElementById('newGroupModal').addEventListener('shown.bs.modal', loadGroupUserList);

      // Initialize group settings sidebar elements
      const sidebar = document.getElementById('groupSettingsSidebar');
      const overlay = document.getElementById('groupSettingsOverlay');
      const chatContainer = document.querySelector('.col-md-8.col-lg-9');

      // Ensure sidebar and overlay are in the chat container
      if (chatContainer && !chatContainer.contains(sidebar)) {
        chatContainer.appendChild(sidebar);
      }
      if (chatContainer && !chatContainer.contains(overlay)) {
        chatContainer.appendChild(overlay);
      }

      // Group Settings Sidebar Logic

      window.openGroupSettings = function () {
        const sidebar = document.getElementById('groupSettingsSidebar');
        const overlay = document.getElementById('groupSettingsOverlay');
        const chatContainer = document.querySelector('.col-md-8.col-lg-9'); // Main chat area

        // Check if elements exist
        if (!sidebar || !overlay || !chatContainer) {
          console.error('Group settings elements or chat container not found');
          return;
        }

        // Make sure elements are in the chat container
        if (!chatContainer.contains(sidebar)) {
          chatContainer.appendChild(sidebar);
        }
        if (!chatContainer.contains(overlay)) {
          chatContainer.appendChild(overlay);
        }

        // Remove any existing event listeners to prevent duplicates
        const closeBtn = document.getElementById('closeGroupSettingsBtn');
        if (closeBtn) {
          closeBtn.onclick = null;
          closeBtn.onclick = closeGroupSettings;
        }
        overlay.onclick = null;
        overlay.onclick = closeGroupSettings;

        sidebar.classList.add('open');
        overlay.classList.add('show');
        loadGroupSettings();

        // Refresh members list when sidebar opens
        setTimeout(() => {
          if (selectedGroup) {
            loadGroupMembersPreview();
          }
        }, 100);
      }

      window.closeGroupSettings = function () {
        const sidebar = document.getElementById('groupSettingsSidebar');
        const overlay = document.getElementById('groupSettingsOverlay');
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.getElementById('closeGroupSettingsBtn').onclick = null;
        overlay.onclick = null;
      }

      function loadGroupSettings() {
        if (!selectedGroup) return;
        const settingsContent = document.querySelector('.settings-content');
        settingsContent.innerHTML = ''; // Clear previous content

        // Remove any animation classes
        settingsContent.classList.remove('slide-out', 'slide-in', 'show');

        // Group Profile Section
        const groupProfileSection = document.createElement('div');
        groupProfileSection.className = 'settings-option';
        let groupImg = selectedGroup.image || '../../media/assetlogo-removebg-preview.png';
        if (groupImg && groupImg.startsWith('data:image')) {
          // Handle base64 image data
          groupImg = groupImg;
        } else if (groupImg && !groupImg.startsWith('http') && !groupImg.startsWith('/')) {
          groupImg = '../' + groupImg.replace(/^\/+/, '');
        } else if (groupImg && groupImg.startsWith('/')) {
          groupImg = '..' + groupImg;
        }

        // Force image refresh by adding timestamp
        if (!groupImg.startsWith('data:image')) {
          groupImg += (groupImg.includes('?') ? '&' : '?') + 't=' + Date.now();
        }

        groupProfileSection.innerHTML = `
                    <div class="text-center mb-3">
                        <img src="${groupImg}" alt="Group Profile" class="rounded-circle border mb-2" style="width:80px;height:80px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                             <div class="d-flex align-items-center justify-content-center gap-2">
                         <h6 class="fw-bold mb-1">${selectedGroup.name}</h6>
                         <button class="btn btn-sm btn-link p-0" onclick="openEditGroupInfoSidebar()" title="Edit Group Info">
                             <i class="fas fa-pencil-alt" style="font-size: 12px; color: #6c757d;"></i>
                         </button>
                     </div>
                        <p class="text-muted mb-0 small">${selectedGroup.description || 'No description'}</p>
                    </div>
                `;
        settingsContent.appendChild(groupProfileSection);

        // Group Members Section
        const groupMembersSection = document.createElement('div');
        groupMembersSection.className = 'settings-option';
        groupMembersSection.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-semibold mb-0">Group Members</h6>
                        ${currentUser.id == selectedGroup.admin_id ?
            `<button class="btn btn-sm btn-outline-primary" onclick="openAddMemberSidebar()" title="Add Member">
                                <i class="fas fa-plus" style="font-size: 10px;"></i> Add
                            </button>` : ''
          }
                    </div>
                    <div id="groupMembersPreview" class="mb-3" style="max-height: 200px; overflow-y: auto;">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin"></i> Loading members...
                        </div>
                    </div>
                `;
        settingsContent.appendChild(groupMembersSection);

        // Load group members
        loadGroupMembersPreview();

        // Group Media & Files Section
        const groupMediaSection = document.createElement('div');
        groupMediaSection.className = 'settings-option';
        groupMediaSection.innerHTML = `
                    <h6 class="fw-semibold mb-2">Group Media & Files</h6>
                    <div class="d-grid gap-2">
                        <button class="btn btn-sm btn-outline-purple" onclick="openMediaSidebar()">
                            <i class="fas fa-images me-2"></i>Media
                        </button>
                        <button class="btn btn-sm btn-outline-success" onclick="openLinksSidebar()">
                            <i class="fas fa-link me-2"></i>Links
                        </button>
                        <button class="btn btn-sm btn-outline-warning" onclick="openDocsSidebar()">
                            <i class="fas fa-file-alt me-2"></i>Documents
                        </button>
                    </div>
                `;
        settingsContent.appendChild(groupMediaSection);

        const groupActionsOption = document.createElement('div');
        groupActionsOption.className = 'settings-option';
        groupActionsOption.innerHTML = `
                    <button class="btn btn-sm btn-outline-danger w-100" onclick="showLeaveGroupConfirmation()">Leave Group</button>
                `;
        settingsContent.appendChild(groupActionsOption);
      }

      function loadGroupMembersPreview() {
        if (!selectedGroup) return;

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'get_group_members',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            const membersPreview = document.getElementById('groupMembersPreview');
            if (data.success && data.members) {
              let membersHTML = '';
              data.members.forEach(member => {
                let profileImg = member.profile_photo || member.sidebar_profile_img || '../../media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http')) {
                  profileImg = profileImg.replace(/^\/+/, '');
                  profileImg = '../' + profileImg;
                }
                membersHTML += `
                                <div class="d-flex align-items-center mb-2 p-2 rounded" style="background: #f8f9fa;">
                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2" style="width:32px;height:32px;overflow:hidden;">
                                        <img src="${profileImg}" alt="Member" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold small">${member.name}</div>
                                        <div class="text-muted small">${member.user_type}</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        ${selectedGroup.admin_id == member.id ? '<span class="badge bg-primary small">Admin</span>' : ''}
                                                                             ${currentUser.id == selectedGroup.admin_id && selectedGroup.admin_id != member.id ?
                    `<button class="btn btn-sm btn-link p-0 text-danger" onclick="removeMemberFromGroup('${member.id}', '${member.name}')" title="Remove Member">
                                             <i class="fas fa-times" style="font-size: 10px;"></i>
                                         </button>` : ''
                  }
                                    </div>
                                </div>
                            `;
              });
              membersPreview.innerHTML = membersHTML;
            } else {
              membersPreview.innerHTML = '<div class="text-center text-muted">No members found</div>';
            }
          })
          .catch(() => {
            const membersPreview = document.getElementById('groupMembersPreview');
            membersPreview.innerHTML = '<div class="text-center text-muted">Error loading members</div>';
          });
      }

      window.openEditGroupInfoModal = function () {
        const modal = new bootstrap.Modal(document.getElementById('editGroupInfoModal'));
        modal.show();
        document.getElementById('editGroupNameInput').value = selectedGroup.name;
        document.getElementById('editGroupDescriptionInput').value = selectedGroup.description || '';
        document.getElementById('editGroupProfilePreview').src = selectedGroup.image || '../../media/assetlogo-removebg-preview.png';
        document.getElementById('editGroupProfileInput').value = ''; // Clear file input
      }

      window.previewEditGroupProfile = function (event) {
        const file = event.target.files[0];
        if (file) {
          // Validate file type
          if (!file.type.startsWith('image/')) {
            alert('Please select an image file.');
            return;
          }

          // Validate file size (max 5MB)
          if (file.size > 5 * 1024 * 1024) {
            alert('Image file size should be less than 5MB.');
            return;
          }

          const reader = new FileReader();
          reader.onload = function (e) {
            const preview = document.getElementById('editGroupProfilePreview');
            if (preview) {
              preview.src = e.target.result;
              preview.style.display = 'block';
            }
          };
          reader.onerror = function () {
            alert('Error reading the image file.');
          };
          reader.readAsDataURL(file);
        }
      }

      window.openManageMembersModal = function () {
        const modal = new bootstrap.Modal(document.getElementById('manageMembersModal'));
        modal.show();
        loadGroupUserList(); // Load available users to add
      }

      window.loadCurrentMembers = function () {
        const currentMembersList = document.getElementById('currentMembersList');
        currentMembersList.innerHTML = '';

        if (!selectedGroup) return;

        // Fetch current members from server
        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'get_group_members',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            if (data.success && data.members) {
              data.members.forEach(member => {
                let profileImg = member.profile_photo || member.sidebar_profile_img || '../media/assetlogo-removebg-preview.png';
                if (profileImg && !profileImg.startsWith('http')) {
                  profileImg = profileImg.replace(/^\/+/, '');
                  profileImg = '../' + profileImg;
                }
                const div = document.createElement('div');
                div.className = 'd-flex align-items-center justify-content-between p-2 rounded';
                div.innerHTML = `
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-2" style="width:30px;height:30px;overflow:hidden;">
                                        <img src="${profileImg}" alt="Member" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                    </div>
                                    <div>
                                        <div class="fw-semibold small">${member.name}</div>
                                        <div class="text-muted small">${member.user_type}</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    ${selectedGroup.admin_id == member.id ? '<span class="badge bg-primary small">Admin</span>' : ''}
                                                                         ${currentUser.id == selectedGroup.admin_id && selectedGroup.admin_id != member.id ?
                    `<button class="btn btn-sm btn-outline-danger" onclick="removeMemberFromGroup('${member.id}', '${member.name}')">Remove</button>` : ''
                  }
                                </div>
                            `;
                currentMembersList.appendChild(div);
              });
            } else {
              currentMembersList.innerHTML = '<div class="text-center text-muted py-3">No members found</div>';
            }
          })
          .catch(() => {
            currentMembersList.innerHTML = '<div class="text-center text-muted py-3">Error loading members</div>';
          });
      }

      window.addMemberToGroup = function () {
        const groupUserList = document.getElementById('groupUserList');
        const selectedCheckboxes = groupUserList.querySelectorAll('input[name="group_members[]"]:checked');
        const selectedMemberIds = Array.from(selectedCheckboxes).map(cb => cb.value);

        if (selectedMemberIds.length === 0) {
          alert('Please select members to add.');
          return;
        }

        // Add members one by one (since the API expects individual calls)
        let addedCount = 0;
        let failedCount = 0;
        const totalCount = selectedMemberIds.length;

        const addNextMember = (index) => {
          if (index >= selectedMemberIds.length) {
            // All done
            if (addedCount > 0) {
              alert(`${addedCount} member(s) added successfully!${failedCount > 0 ? ` ${failedCount} failed.` : ''}`);
              closeManageMembersModal();
              loadGroupMembersPreview(); // Refresh members in sidebar
            } else {
              alert('Failed to add any members.');
            }
            return;
          }

          const memberId = selectedMemberIds[index];
          const params = new URLSearchParams();
          params.append('action', 'add_group_member');
          params.append('group_id', selectedGroup.id);
          params.append('user_id', memberId);
          params.append('current_user_id', currentUser.id);

          fetch('../../ajax/messages_handler.php', {
            method: 'POST',
            body: params
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                addedCount++;
              } else {
                failedCount++;
              }
              // Continue with next member
              addNextMember(index + 1);
            })
            .catch(() => {
              failedCount++;
              addNextMember(index + 1);
            });
        };

        // Start adding members
        addNextMember(0);
      }

      window.removeMemberFromGroup = function (memberId, memberName) {
        showRemoveMemberConfirmation(memberId, memberName);
      }

      window.openAddMemberModal = function () {
        const modal = new bootstrap.Modal(document.getElementById('manageMembersModal'));
        modal.show();
        loadGroupUserList(); // Load available users to add
      }

      // Add search functionality for manage members modal
      document.addEventListener('DOMContentLoaded', function () {
        const manageMembersUserSearch = document.getElementById('manageMembersUserSearch');
        if (manageMembersUserSearch) {
          manageMembersUserSearch.addEventListener('input', function () {
            const searchTerm = this.value.toLowerCase();
            const userItems = document.querySelectorAll('#groupUserList .d-flex.align-items-center');

            userItems.forEach(item => {
              const userName = item.querySelector('.form-check-label').textContent.toLowerCase();
              const userType = item.querySelector('.text-muted').textContent.toLowerCase();

              if (userName.includes(searchTerm) || userType.includes(searchTerm)) {
                item.style.display = '';
              } else {
                item.style.display = 'none';
              }
            });
          });
        }
      });

      window.closeManageMembersModal = function () {
        const modal = bootstrap.Modal.getInstance(document.getElementById('manageMembersModal'));
        if (modal) modal.hide();
      }

      window.openLeaveGroupModal = function () {
        const modal = new bootstrap.Modal(document.getElementById('leaveGroupModal'));
        modal.show();
      }

      window.confirmLeaveGroup = function () {
        if (confirm('Are you sure you want to leave this group? This action cannot be undone.')) {
          const params = new URLSearchParams();
          params.append('action', 'leave_group');
          params.append('group_id', selectedGroup.id);
          params.append('user_id', currentUser.id);

          fetch('../../ajax/messages_handler.php', {
            method: 'POST',
            body: params
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                alert('You have left the group.');
                closeLeaveGroupModal();
                // Redirect to messages page or update UI to show no group selected
                window.location.href = 'messages.php'; // Redirect to messages page
              } else {
                alert('Error leaving group: ' + (data.error || 'Unknown error'));
              }
            })
            .catch(() => {
              alert('A network error occurred while leaving group.');
            });
        }
      }

      window.closeLeaveGroupModal = function () {
        const modal = bootstrap.Modal.getInstance(document.getElementById('leaveGroupModal'));
        if (modal) modal.hide();
      }

      document.getElementById('editGroupInfoForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const groupName = document.getElementById('editGroupNameInput').value.trim();
        const groupDescription = document.getElementById('editGroupDescriptionInput').value.trim();
        const groupImageFile = document.getElementById('editGroupProfileInput').files[0];

        if (!groupName) {
          alert('Group name is required.');
          return;
        }

        const formData = new FormData();
        formData.append('action', 'update_group_info');
        formData.append('group_id', selectedGroup.id);
        formData.append('groupName', groupName);
        formData.append('groupDescription', groupDescription);

        if (groupImageFile) {
          formData.append('groupImage', groupImageFile);
        }

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: formData
        })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              alert('Group info updated successfully!');
              closeEditGroupInfoModal();
              // Update the selectedGroup object with new info
              selectedGroup.name = groupName;
              selectedGroup.description = groupDescription;
              if (data.imagePath) {
                selectedGroup.image = data.imagePath;
              }
              renderGroupHeader(selectedGroup); // Update header
              loadGroupSettings(); // Update settings sidebar
              loadGroupMembersPreview(); // Refresh members list
            } else {
              alert('Error updating group info: ' + (data.error || 'Unknown error'));
            }
          })
          .catch(() => {
            alert('A network error occurred while updating group info.');
          });
      });

      window.closeEditGroupInfoModal = function () {
        const modal = bootstrap.Modal.getInstance(document.getElementById('editGroupInfoModal'));
        if (modal) modal.hide();
      }

      // Add this function to render the add members UI in the sidebar
      window.openAddMemberSidebar = function () {
        const sidebarContent = document.querySelector('.settings-content');
        if (!sidebarContent) return;

        // Add slide-out animation to current content
        sidebarContent.classList.add('slide-out');

        setTimeout(() => {
          sidebarContent.innerHTML = `
                    <div class="add-members-panel slide-in">
                        <div class="d-flex align-items-center mb-3">
                            <h6 class="fw-bold mb-0">Add Members</h6>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Search Members</label>
                            <div class="position-relative">
                                <input type="text" id="sidebarAddMembersSearch" class="form-control ps-5" placeholder="Search users">
                                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary"></i>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Members to Add</label>
                            <div id="sidebarAddMembersList" class="overflow-auto" style="max-height:300px;"></div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button class="btn btn-secondary" onclick="returnToGroupSettings()">Cancel</button>
                            <button class="btn btn-primary" onclick="showAddMembersConfirmation()">Add Selected Members</button>
                        </div>
                    </div>
                `;

          // Remove slide-out class from parent
          sidebarContent.classList.remove('slide-out');

          // Trigger the slide-in animation for the add-members-panel
          setTimeout(() => {
            const addMembersPanel = sidebarContent.querySelector('.add-members-panel');
            if (addMembersPanel) {
              addMembersPanel.classList.add('show');
            }
          }, 50);

          loadSidebarAddMembersList();
          // Add search functionality
          setTimeout(() => {
            const searchInput = document.getElementById('sidebarAddMembersSearch');
            if (searchInput) {
              searchInput.addEventListener('input', function () {
                const q = this.value.toLowerCase();
                document.querySelectorAll('#sidebarAddMembersList > div').forEach(div => {
                  const name = div.querySelector('.form-check-label').textContent.toLowerCase();
                  const type = div.querySelector('.text-muted').textContent.toLowerCase();
                  div.style.display = name.includes(q) || type.includes(q) ? '' : 'none';
                });
              });
            }
          }, 100);
        }, 300); // Wait for slide-out animation
      };

      function loadSidebarAddMembersList() {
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
                  const userList = document.getElementById('sidebarAddMembersList');
                  userList.innerHTML = '';
                  data.users.forEach(user => {
                    // Skip self and users already in the group
                    if (String(user.id) == String(currentUser.id) && user.user_type === currentUser.type) return;
                    if (groupMemberIds.includes(String(user.id))) return;
                    const div = document.createElement('div');
                    div.className = 'd-flex align-items-center gap-2 p-2 hover-bg-light rounded';
                    let profileImg = user.profile_photo || user.sidebar_profile_img || 'media/assetlogo-removebg-preview.png';
                    if (profileImg && !profileImg.startsWith('http')) {
                      profileImg = profileImg.replace(/^\/+/, '');
                      profileImg = '../' + profileImg;
                    }
                    const checkboxId = `sidebar_add_member_${user.user_type}_${user.id}`;
                    div.innerHTML = `
                                            <div class="form-check me-2 mb-0">
                                                <input type="checkbox" name="sidebar_add_members[]" value="${user.id}" class="form-check-input" id="${checkboxId}">
                                            </div>
                                            <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center" style="width:36px;height:36px;overflow:hidden;">
                                                <img src="${profileImg}" alt="Profile" style="width:100%;height:100%;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                            </div>
                                            <div>
                                                <label for="${checkboxId}" class="form-check-label mb-0 text-sm fw-semibold">${user.name}</label>
                                                <p class="mb-0 text-xs text-muted">${user.type_label || ''}</p>
                                            </div>
                                        `;
                    userList.appendChild(div);
                  });
                  if (userList.children.length === 0) {
                    userList.innerHTML = '<div class="text-center text-muted py-3">All users are already in this group.</div>';
                  }
                });
            }
          });
      }

      window.showAddMembersConfirmation = function () {
        const userList = document.getElementById('sidebarAddMembersList');
        if (!userList) {
          console.error('sidebarAddMembersList not found');
          return;
        }

        const selectedCheckboxes = userList.querySelectorAll('input[name="sidebar_add_members[]"]:checked');
        const selectedMemberIds = Array.from(selectedCheckboxes).map(cb => cb.value);

        if (selectedMemberIds.length === 0) {
          alert('Please select members to add.');
          return;
        }

        // Update the count in the modal
        const countElement = document.getElementById('selectedMembersCount');
        if (countElement) {
          countElement.textContent = selectedMemberIds.length;
        }

        // Show the custom modal
        const modal = document.getElementById('addMembersConfirmModal');
        if (modal) {
          modal.classList.add('show');
          // Store the selected member IDs for later use
          modal.dataset.selectedMembers = JSON.stringify(selectedMemberIds);
        }
      };

      window.closeAddMembersConfirmation = function () {
        const modal = document.getElementById('addMembersConfirmModal');
        modal.classList.remove('show');

        // Reset modal content to initial state
        setTimeout(() => {
          const modalContent = modal.querySelector('.custom-modal-content');
          const icon = modalContent.querySelector('.icon-circle i');
          const title = modalContent.querySelector('.confirmation-title');
          const message = modalContent.querySelector('.confirmation-message');
          const actions = modalContent.querySelector('.confirmation-actions');

          // Reset to initial state
          icon.className = 'fas fa-users';
          title.textContent = 'Add Members';
          message.innerHTML = 'Are you sure you want to add <span id="selectedMembersCount">0</span> member(s) to this group?';
          actions.innerHTML = `
                        <button class="btn btn-outline-secondary" onclick="closeAddMembersConfirmation()">Cancel</button>
                        <button class="btn btn-primary" onclick="confirmAddMembers()">Add Members</button>
                    `;
          modalContent.classList.remove('success');
        }, 300);
      };

      window.confirmAddMembers = function () {
        const modal = document.getElementById('addMembersConfirmModal');
        const selectedMemberIds = JSON.parse(modal.dataset.selectedMembers || '[]');

        if (selectedMemberIds.length === 0) {
          closeAddMembersConfirmation();
          return;
        }

        // Change icon to checkmark and show success state
        const modalContent = modal.querySelector('.custom-modal-content');
        const icon = modalContent.querySelector('.icon-circle i');
        const title = modalContent.querySelector('.confirmation-title');
        const message = modalContent.querySelector('.confirmation-message');
        const actions = modalContent.querySelector('.confirmation-actions');

        icon.className = 'fas fa-check';
        title.textContent = 'Adding Members...';
        message.textContent = 'Please wait while we add the selected members to the group.';
        actions.style.display = 'none';

        modalContent.classList.add('success');

        let addedCount = 0;
        let failedCount = 0;

        const addNextMember = (index) => {
          if (index >= selectedMemberIds.length) {
            // Show final result
            if (addedCount > 0) {
              title.textContent = 'Success!';
              message.textContent = `${addedCount} member(s) added successfully!${failedCount > 0 ? ` ${failedCount} failed.` : ''}`;
              icon.className = 'fas fa-check-circle';
            } else {
              title.textContent = 'Failed';
              message.textContent = 'Failed to add any members.';
              icon.className = 'fas fa-times-circle';
              modalContent.classList.remove('success');
            }

            // Show close button
            actions.innerHTML = '<button class="btn btn-primary" onclick="closeAddMembersConfirmation()">Close</button>';
            actions.style.display = 'flex';

            // Auto close after 3 seconds if successful
            if (addedCount > 0) {
              setTimeout(() => {
                closeAddMembersConfirmation();
                loadGroupSettings(); // Return to main sidebar
                loadGroupMembersPreview();
              }, 3000);
            }
            return;
          }

          const memberId = selectedMemberIds[index];
          const params = new URLSearchParams();
          params.append('action', 'add_group_member');
          params.append('group_id', selectedGroup.id);
          params.append('user_id', memberId);
          params.append('current_user_id', currentUser.id);

          fetch('../../ajax/messages_handler.php', {
            method: 'POST',
            body: params
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                addedCount++;
              } else {
                failedCount++;
              }
              addNextMember(index + 1);
            })
            .catch(() => {
              failedCount++;
              addNextMember(index + 1);
            });
        };

        addNextMember(0);
      };

      window.returnToGroupSettings = function () {
        const sidebarContent = document.querySelector('.settings-content');
        if (!sidebarContent) return;

        // Add slide-out animation to current content
        sidebarContent.classList.add('slide-out');

        setTimeout(() => {
          // Force refresh of group settings with updated data
          loadGroupSettings();

          // Force refresh the group members preview as well
          setTimeout(() => {
            loadGroupMembersPreview();
          }, 100);

          // Remove slide-out class and add slide-in animation
          sidebarContent.classList.remove('slide-out');
          sidebarContent.classList.add('slide-in');

          // Trigger the slide-in animation
          setTimeout(() => {
            sidebarContent.classList.add('show');
          }, 50);
        }, 300); // Wait for slide-out animation
      };

      window.sidebarAddSelectedMembers = function () {
        showAddMembersConfirmation();
      };

      // Edit Group Info Sidebar Function
      window.openEditGroupInfoSidebar = function () {
        const sidebarContent = document.querySelector('.settings-content');
        if (!sidebarContent) return;

        // Add slide-out animation to current content
        sidebarContent.classList.add('slide-out');

        setTimeout(() => {
          // Prepare group image path
          let groupImg = selectedGroup.image || '../../media/assetlogo-removebg-preview.png';
          if (groupImg && groupImg.startsWith('data:image')) {
            // Handle base64 image data
            groupImg = groupImg;
          } else if (groupImg && !groupImg.startsWith('http')) {
            groupImg = '../' + groupImg.replace(/^\/+/, '');
          } else if (groupImg && groupImg.startsWith('/')) {
            groupImg = '..' + groupImg;
          }

          // Force image refresh by adding timestamp
          if (!groupImg.startsWith('data:image')) {
            groupImg += (groupImg.includes('?') ? '&' : '?') + 't=' + Date.now();
          }

          // Force image refresh by adding timestamp
          if (!groupImg.startsWith('data:image')) {
            groupImg += (groupImg.includes('?') ? '&' : '?') + 't=' + Date.now();
          }

          sidebarContent.innerHTML = `
                        <div class="edit-group-panel slide-in">
                            <div class="d-flex align-items-center mb-3">
                                <h6 class="fw-bold mb-0">Edit Group Info</h6>
                            </div>
                            <form id="editGroupForm">
                                <div class="mb-3">
                                    <label class="form-label">Group Name</label>
                                    <input type="text" id="editGroupName" class="form-control" value="${selectedGroup.name}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Group Description</label>
                                    <textarea id="editGroupDescription" class="form-control" rows="3" placeholder="Enter group description">${selectedGroup.description || ''}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Group Image</label>
                                    <div class="text-center mb-2">
                                        <img src="${groupImg}" alt="Current Group Image" class="rounded-circle border" style="width:80px;height:80px;object-fit:cover;" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                        <p class="text-muted small mb-2">Current Image</p>
                                    </div>
                                    <input type="file" id="editGroupImage" class="form-control" accept="image/*">
                                    <small class="text-muted">Choose a new image to replace the current one</small>
                                </div>
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-secondary" onclick="returnToGroupSettings()">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    `;

          // Remove slide-out class from parent
          sidebarContent.classList.remove('slide-out');

          // Trigger the slide-in animation for the edit-group-panel
          setTimeout(() => {
            const editGroupPanel = sidebarContent.querySelector('.edit-group-panel');
            if (editGroupPanel) {
              editGroupPanel.classList.add('show');
            }
          }, 50);

          // Add form submission handler
          const form = document.getElementById('editGroupForm');
          if (form) {
            form.addEventListener('submit', function (e) {
              e.preventDefault();
              showEditGroupConfirmation();
            });
          }
        }, 300); // Wait for slide-out animation
      };

      window.saveGroupChanges = function () {
        const groupName = document.getElementById('editGroupName').value.trim();
        const groupDescription = document.getElementById('editGroupDescription').value.trim();
        const groupImage = document.getElementById('editGroupImage').files[0];

        if (!groupName) {
          alert('Group name is required.');
          return;
        }

        // Helper function to convert file to base64
        const getBase64FromFile = (file) => {
          return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.readAsDataURL(file);
          });
        };

        // Prepare the request data
        const prepareRequest = async () => {
          let groupImageData = null;
          if (groupImage) {
            groupImageData = await getBase64FromFile(groupImage);
          } else if (selectedGroup.image) {
            groupImageData = selectedGroup.image;
          }

          const requestData = {
            group_id: selectedGroup.id,
            group_name: groupName,
            group_description: groupDescription,
            group_image: groupImageData
          };

          fetch('../../ajax/update_group.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(requestData)
          })
            .then(res => res.json())
            .then(data => {
              const modal = document.getElementById('editGroupConfirmModal');
              const modalContent = modal.querySelector('.custom-modal-content');
              const icon = modalContent.querySelector('.icon-circle i');
              const title = modalContent.querySelector('.confirmation-title');
              const message = modalContent.querySelector('.confirmation-message');
              const actions = modalContent.querySelector('.confirmation-actions');

              if (data.success) {
                // Update the selectedGroup object
                selectedGroup.name = groupName;
                selectedGroup.description = groupDescription;
                if (groupImageData) {
                  selectedGroup.image = groupImageData;
                }

                // Show success state
                title.textContent = 'Success!';
                message.textContent = 'Group information has been updated successfully.';
                icon.className = 'fas fa-check-circle';

                // Show close button
                actions.innerHTML = '<button class="btn btn-primary" onclick="closeEditGroupConfirmation()">Close</button>';
                actions.style.display = 'flex';

                // Auto close after 3 seconds
                setTimeout(() => {
                  closeEditGroupConfirmation();

                  // Update the group header in the main chat
                  renderGroupHeader(selectedGroup);

                  // Also refresh the group list to show updated name
                  loadGroupList();
                }, 3000);

                // Immediately return to group settings to show updated info
                returnToGroupSettings();
              } else {
                // Show error state
                title.textContent = 'Failed';
                message.textContent = 'Failed to update group info: ' + (data.error || 'Unknown error');
                icon.className = 'fas fa-times-circle';
                modalContent.classList.remove('success');

                // Show close button
                actions.innerHTML = '<button class="btn btn-primary" onclick="closeEditGroupConfirmation()">Close</button>';
                actions.style.display = 'flex';
              }
            })
            .catch(() => {
              const modal = document.getElementById('editGroupConfirmModal');
              const modalContent = modal.querySelector('.custom-modal-content');
              const icon = modalContent.querySelector('.icon-circle i');
              const title = modalContent.querySelector('.confirmation-title');
              const message = modalContent.querySelector('.confirmation-message');
              const actions = modalContent.querySelector('.confirmation-actions');

              // Show error state
              title.textContent = 'Failed';
              message.textContent = 'A network error occurred while updating group info.';
              icon.className = 'fas fa-times-circle';
              modalContent.classList.remove('success');

              // Show close button
              actions.innerHTML = '<button class="btn btn-primary" onclick="closeEditGroupConfirmation()">Close</button>';
              actions.style.display = 'flex';
            });
        };

        prepareRequest();
      };

      // Edit Group Confirmation Modal Functions
      window.showEditGroupConfirmation = function () {
        const modal = document.getElementById('editGroupConfirmModal');
        if (modal) {
          modal.classList.add('show');
        }
      };

      window.closeEditGroupConfirmation = function () {
        const modal = document.getElementById('editGroupConfirmModal');
        modal.classList.remove('show');

        // Reset modal content to initial state
        setTimeout(() => {
          const modalContent = modal.querySelector('.custom-modal-content');
          const icon = modalContent.querySelector('.icon-circle i');
          const title = modalContent.querySelector('.confirmation-title');
          const message = modalContent.querySelector('.confirmation-message');
          const actions = modalContent.querySelector('.confirmation-actions');

          // Reset to initial state
          icon.className = 'fas fa-edit';
          title.textContent = 'Update Group Info';
          message.textContent = 'Are you sure you want to update the group information?';
          actions.innerHTML = `
                        <button class="btn btn-outline-secondary" onclick="closeEditGroupConfirmation()">Cancel</button>
                        <button class="btn btn-primary" onclick="confirmEditGroup()">Update Group</button>
                    `;
          modalContent.classList.remove('success');
        }, 300);
      };

      window.confirmEditGroup = function () {
        const modal = document.getElementById('editGroupConfirmModal');

        // Change icon to checkmark and show success state
        const modalContent = modal.querySelector('.custom-modal-content');
        const icon = modalContent.querySelector('.icon-circle i');
        const title = modalContent.querySelector('.confirmation-title');
        const message = modalContent.querySelector('.confirmation-message');
        const actions = modalContent.querySelector('.confirmation-actions');

        icon.className = 'fas fa-check';
        title.textContent = 'Updating Group...';
        message.textContent = 'Please wait while we update the group information.';
        actions.style.display = 'none';

        modalContent.classList.add('success');

        // Call the actual save function
        saveGroupChanges();
      };

      // Create Group Confirmation Modal Functions
      window.showCreateGroupConfirmation = function () {
        const selectedMembers = document.querySelectorAll('input[name="group_members[]"]:checked');
        const memberCount = selectedMembers.length;

        // Update the count in the modal
        const countElement = document.getElementById('selectedMembersCountCreate');
        if (countElement) {
          countElement.textContent = memberCount;
        }

        // Show the custom modal
        const modal = document.getElementById('createGroupConfirmModal');
        if (modal) {
          modal.classList.add('show');
        }
      };

      window.closeCreateGroupConfirmation = function () {
        const modal = document.getElementById('createGroupConfirmModal');
        modal.classList.remove('show');

        // Reset modal content to initial state
        setTimeout(() => {
          const modalContent = modal.querySelector('.custom-modal-content');
          const icon = modalContent.querySelector('.icon-circle i');
          const title = modalContent.querySelector('.confirmation-title');
          const message = modalContent.querySelector('.confirmation-message');
          const actions = modalContent.querySelector('.confirmation-actions');

          // Reset to initial state
          icon.className = 'fas fa-users';
          title.textContent = 'Create New Group';
          message.innerHTML = 'Are you sure you want to create this group with <span id="selectedMembersCountCreate">0</span> member(s)?';
          actions.innerHTML = `
                        <button class="btn btn-outline-secondary" onclick="closeCreateGroupConfirmation()">Cancel</button>
                        <button class="btn btn-success" onclick="confirmCreateGroup()">Create Group</button>
                    `;
          modalContent.classList.remove('success');
        }, 300);
      };

      window.confirmCreateGroup = function () {
        const modal = document.getElementById('createGroupConfirmModal');

        // Change icon to checkmark and show success state
        const modalContent = modal.querySelector('.custom-modal-content');
        const icon = modalContent.querySelector('.icon-circle i');
        const title = modalContent.querySelector('.confirmation-title');
        const message = modalContent.querySelector('.confirmation-message');
        const actions = modalContent.querySelector('.confirmation-actions');

        icon.className = 'fas fa-check';
        title.textContent = 'Creating Group...';
        message.textContent = 'Please wait while we create your new group.';
        actions.style.display = 'none';

        modalContent.classList.add('success');

        // Call the actual create group function
        createNewGroup();
      };

      window.createNewGroup = function () {
        console.log('createNewGroup called');
        if (!window.pendingGroupData) {
          console.log('No pending group data found');
          closeCreateGroupConfirmation();
          return;
        }

        const {
          groupName,
          groupImage,
          members
        } = window.pendingGroupData;

        console.log('Creating group with data:', {
          groupName: groupName,
          groupImageLength: groupImage ? groupImage.length : 0,
          membersCount: members.length
        });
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
            const modal = document.getElementById('createGroupConfirmModal');
            const modalContent = modal.querySelector('.custom-modal-content');
            const icon = modalContent.querySelector('.icon-circle i');
            const title = modalContent.querySelector('.confirmation-title');
            const message = modalContent.querySelector('.confirmation-message');
            const actions = modalContent.querySelector('.confirmation-actions');

            if (data.success) {
              // Show success state
              title.textContent = 'Success!';
              message.textContent = 'Group created successfully!';
              icon.className = 'fas fa-check-circle';

              // Show close button
              actions.innerHTML = '<button class="btn btn-primary" onclick="closeCreateGroupConfirmation()">Close</button>';
              actions.style.display = 'flex';

              // Auto close after 3 seconds
              setTimeout(() => {
                closeCreateGroupConfirmation();
                closeNewGroupModal();

                // Clear form fields
                document.getElementById('groupNameInput').value = '';
                document.getElementById('groupProfilePreview').src = '../../media/assetlogo-removebg-preview.png';
                document.querySelectorAll('input[name="group_members[]"]').forEach(cb => cb.checked = false);

                // Reload group list
                if (typeof loadGroupList === 'function') loadGroupList();

                // Clear pending data
                window.pendingGroupData = null;
              }, 3000);
            } else {
              // Show error state
              title.textContent = 'Failed';
              message.textContent = 'Error creating group: ' + (data.error || 'Unknown error');
              icon.className = 'fas fa-times-circle';
              modalContent.classList.remove('success');

              // Show close button
              actions.innerHTML = '<button class="btn btn-primary" onclick="closeCreateGroupConfirmation()">Close</button>';
              actions.style.display = 'flex';
            }
          })
          .catch(() => {
            const modal = document.getElementById('createGroupConfirmModal');
            const modalContent = modal.querySelector('.custom-modal-content');
            const icon = modalContent.querySelector('.icon-circle i');
            const title = modalContent.querySelector('.confirmation-title');
            const message = modalContent.querySelector('.confirmation-message');
            const actions = modalContent.querySelector('.confirmation-actions');

            // Show error state
            title.textContent = 'Failed';
            message.textContent = 'A network error occurred while creating the group.';
            icon.className = 'fas fa-times-circle';
            modalContent.classList.remove('success');

            // Show close button
            actions.innerHTML = '<button class="btn btn-primary" onclick="closeCreateGroupConfirmation()">Close</button>';
            actions.style.display = 'flex';
          });
      };

      // Media, Links, and Docs Sidebar Functions
      window.openMediaSidebar = function () {
        const sidebar = document.getElementById('groupSettingsSidebar');
        const sidebarContent = sidebar.querySelector('.settings-content');

        // Store current content for back button
        window.previousSidebarContent = sidebarContent.innerHTML;

        // Render media content
        sidebarContent.innerHTML = `
                    <div class="settings-header sticky-top bg-white border-bottom p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-sm btn-outline-secondary" onclick="returnToGroupSettings()">
                                <i class="fas fa-arrow-left"></i>
                            </button>
                            <h5 class="mb-0 text-center flex-grow-1">Media</h5>
                            <div style="width: 30px;"></div>
                        </div>
                    </div>
                    <div class="p-3" style="height: calc(100vh - 200px); overflow-y: auto;">
                        <div class="mb-3">
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-sm btn-outline-primary active" onclick="switchMediaTab('images')">Images</button>
                                <button class="btn btn-sm btn-outline-primary" onclick="switchMediaTab('videos')">Videos</button>
                            </div>
                        </div>
                        <div id="mediaTabContent">
                            <div class="text-center text-muted">
                                <i class="fas fa-spinner fa-spin"></i> Loading media...
                            </div>
                        </div>
                    </div>
                `;

        // Load initial media content
        loadMediaContent('images');
      };

      window.openLinksSidebar = function () {
        const sidebar = document.getElementById('groupSettingsSidebar');
        const sidebarContent = sidebar.querySelector('.settings-content');

        // Store current content for back button
        window.previousSidebarContent = sidebarContent.innerHTML;

        // Render links content
        sidebarContent.innerHTML = `
                    <div class="settings-header sticky-top bg-white border-bottom p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-sm btn-outline-secondary" onclick="returnToGroupSettings()">
                                <i class="fas fa-arrow-left"></i>
                            </button>
                            <h5 class="mb-0 text-center flex-grow-1">Links</h5>
                            <div style="width: 30px;"></div>
                        </div>
                    </div>
                    <div class="p-3" style="height: calc(100vh - 200px); overflow-y: auto;">
                        <div id="linksContent">
                            <div class="text-center text-muted">
                                <i class="fas fa-spinner fa-spin"></i> Loading links...
                            </div>
                        </div>
                    </div>
                `;

        // Load links content
        loadLinksContent();
      };

      window.openDocsSidebar = function () {
        const sidebar = document.getElementById('groupSettingsSidebar');
        const sidebarContent = sidebar.querySelector('.settings-content');

        // Store current content for back button
        window.previousSidebarContent = sidebarContent.innerHTML;

        // Render docs content
        sidebarContent.innerHTML = `
                    <div class="settings-header sticky-top bg-white border-bottom p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-sm btn-outline-secondary" onclick="returnToGroupSettings()">
                                <i class="fas fa-arrow-left"></i>
                            </button>
                            <h5 class="mb-0 text-center flex-grow-1">Documents</h5>
                            <div style="width: 30px;"></div>
                        </div>
                    </div>
                    <div class="p-3" style="height: calc(100vh - 200px); overflow-y: auto;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">All documents shared in this group</span>
                        </div>
                        <div id="docsContent">
                            <div class="text-center text-muted">
                                <i class="fas fa-spinner fa-spin"></i> Loading documents...
                            </div>
                        </div>
                    </div>
                `;

        // Load docs content
        loadDocsContent();
      };

      window.switchMediaTab = function (tab) {
        // Update active tab
        const buttons = document.querySelectorAll('#groupSettingsSidebar .btn-group .btn');
        buttons.forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');

        // Load content for selected tab
        loadMediaContent(tab);
      };

      window.loadMediaContent = function (tab) {
        if (!selectedGroup) return;

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'get_group_messages',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            const mediaTabContent = document.getElementById('mediaTabContent');
            if (!data.success) {
              mediaTabContent.innerHTML = '<div class="text-center text-muted">Error loading media</div>';
              return;
            }

            const messages = data.messages || [];
            let html = '';

            if (tab === 'images') {
              const images = messages.filter(m => m.attachment && ["jpg", "jpeg", "png", "gif", "bmp", "webp"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
              if (images.length === 0) {
                html = '<div class="text-center text-muted py-4">No images found</div>';
              } else {
                html = '<div class="media-grid">';
                images.forEach(m => {
                  html += `
                                    <a href="../../${m.attachment}" target="_blank" class="media-item">
                                        <img src="../../${m.attachment}" alt="Image" onerror="this.onerror=null;this.src='../../media/assetlogo-removebg-preview.png';">
                                    </a>
                                `;
                });
                html += '</div>';
              }
            } else if (tab === 'videos') {
              const videos = messages.filter(m => m.attachment && ["mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));
              if (videos.length === 0) {
                html = '<div class="text-center text-muted py-4">No videos found</div>';
              } else {
                videos.forEach(m => {
                  html += `
                                    <div class="video-item">
                                        <video src="../${m.attachment}" controls></video>
                                    </div>
                                `;
                });
              }
            }

            mediaTabContent.innerHTML = html;
          })
          .catch(() => {
            const mediaTabContent = document.getElementById('mediaTabContent');
            mediaTabContent.innerHTML = '<div class="text-center text-muted">Error loading media</div>';
          });
      };

      window.loadLinksContent = function () {
        if (!selectedGroup) return;

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'get_group_messages',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            const linksContent = document.getElementById('linksContent');
            if (!data.success) {
              linksContent.innerHTML = '<div class="text-center text-muted">Error loading links</div>';
              return;
            }

            const messages = data.messages || [];
            let links = [];

            messages.forEach(m => {
              const urlRegex = /(https?:\/\/[\w\-\.\/\?#&=;%+~:,@!$'()*\[\]]+)/gi;
              let match;
              while ((match = urlRegex.exec(m.message || '')) !== null) {
                links.push(match[1]);
              }
            });

            if (links.length === 0) {
              linksContent.innerHTML = '<div class="text-center text-muted py-4">No links found</div>';
            } else {
              let html = '<div class="list-group">';
              links.forEach(link => {
                html += `
                                <a href="${link}" target="_blank" class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-external-link-alt me-2 text-primary flex-shrink-0"></i>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="text-break">${link}</div>
                                        </div>
                                    </div>
                                </a>
                            `;
              });
              html += '</div>';
              linksContent.innerHTML = html;
            }
          })
          .catch(() => {
            const linksContent = document.getElementById('linksContent');
            linksContent.innerHTML = '<div class="text-center text-muted">Error loading links</div>';
          });
      };

      window.loadDocsContent = function () {
        if (!selectedGroup) return;

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'get_group_messages',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            const docsContent = document.getElementById('docsContent');
            if (!data.success) {
              docsContent.innerHTML = '<div class="text-center text-muted">Error loading documents</div>';
              return;
            }

            const messages = data.messages || [];
            const files = messages.filter(m => m.attachment && !["jpg", "jpeg", "png", "gif", "bmp", "webp", "mp4", "webm", "ogg"].includes((m.attachment.split('.').pop() || '').toLowerCase()));

            if (files.length === 0) {
              docsContent.innerHTML = '<div class="text-center text-muted py-4">No documents found</div>';
            } else {
              let html = '<div class="list-group">';
              files.forEach(m => {
                const fileName = m.attachment.split('/').pop();
                const fileExt = fileName.split('.').pop().toUpperCase();
                let iconClass = 'fas fa-file';

                // Set appropriate icon based on file type
                if (['PDF'].includes(fileExt)) iconClass = 'fas fa-file-pdf';
                else if (['DOC', 'DOCX'].includes(fileExt)) iconClass = 'fas fa-file-word';
                else if (['XLS', 'XLSX'].includes(fileExt)) iconClass = 'fas fa-file-excel';
                else if (['PPT', 'PPTX'].includes(fileExt)) iconClass = 'fas fa-file-powerpoint';
                else if (['TXT'].includes(fileExt)) iconClass = 'fas fa-file-alt';
                else if (['ZIP', 'RAR'].includes(fileExt)) iconClass = 'fas fa-file-archive';

                html += `
                                <a href="../../${m.attachment}" target="_blank" class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <i class="${iconClass} me-2 text-primary flex-shrink-0"></i>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="text-truncate">${fileName}</div>
                                            <small class="text-muted">${new Date(m.created_at).toLocaleDateString()}</small>
                                        </div>
                                    </div>
                                </a>
                            `;
              });
              html += '</div>';
              docsContent.innerHTML = html;
            }
          })
          .catch(() => {
            const docsContent = document.getElementById('docsContent');
            docsContent.innerHTML = '<div class="text-center text-muted">Error loading documents</div>';
          });
      };

      // Leave Group Confirmation Modal Functions
      window.showLeaveGroupConfirmation = function () {
        // Show the custom modal
        const modal = document.getElementById('leaveGroupConfirmModal');
        if (modal) {
          modal.classList.add('show');
        }
      };

      window.closeLeaveGroupConfirmation = function () {
        const modal = document.getElementById('leaveGroupConfirmModal');
        modal.classList.remove('show');

        // Reset modal content to initial state
        setTimeout(() => {
          const modalContent = modal.querySelector('.custom-modal-content');
          const icon = modalContent.querySelector('.icon-circle i');
          const title = modalContent.querySelector('.confirmation-title');
          const message = modalContent.querySelector('.confirmation-message');
          const actions = modalContent.querySelector('.confirmation-actions');

          // Reset to initial state
          icon.className = 'fas fa-sign-out-alt';
          title.textContent = 'Leave Group';
          message.textContent = 'Are you sure you want to leave this group? You won\'t be able to see group messages anymore.';
          actions.innerHTML = `
                        <button class="btn btn-outline-secondary" onclick="closeLeaveGroupConfirmation()">Cancel</button>
                        <button class="btn btn-danger" onclick="confirmLeaveGroup()">Leave Group</button>
                    `;
          modalContent.classList.remove('success');
        }, 300);
      };

      window.confirmLeaveGroup = function () {
        const modal = document.getElementById('leaveGroupConfirmModal');

        // Change icon to checkmark and show success state
        const modalContent = modal.querySelector('.custom-modal-content');
        const icon = modalContent.querySelector('.icon-circle i');
        const title = modalContent.querySelector('.confirmation-title');
        const message = modalContent.querySelector('.confirmation-message');
        const actions = modalContent.querySelector('.confirmation-actions');

        icon.className = 'fas fa-check';
        title.textContent = 'Leaving Group...';
        message.textContent = 'Please wait while we process your request.';
        actions.style.display = 'none';

        modalContent.classList.add('success');

        // Call the actual leave group function
        leaveGroup();
      };

      window.leaveGroup = function () {
        if (!selectedGroup) {
          closeLeaveGroupConfirmation();
          return;
        }

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: new URLSearchParams({
            action: 'leave_group',
            group_id: selectedGroup.id
          })
        })
          .then(res => res.json())
          .then(data => {
            const modal = document.getElementById('leaveGroupConfirmModal');
            const modalContent = modal.querySelector('.custom-modal-content');
            const icon = modalContent.querySelector('.icon-circle i');
            const title = modalContent.querySelector('.confirmation-title');
            const message = modalContent.querySelector('.confirmation-message');
            const actions = modalContent.querySelector('.confirmation-actions');

            if (data.success) {
              // Show success state
              title.textContent = 'Success!';
              message.textContent = 'You have successfully left the group.';
              icon.className = 'fas fa-check-circle';

              // Show close button
              actions.innerHTML = '<button class="btn btn-primary" onclick="closeLeaveGroupConfirmation()">Close</button>';
              actions.style.display = 'flex';

              // Auto close after 3 seconds
              setTimeout(() => {
                closeLeaveGroupConfirmation();
                closeGroupSettings();

                // Clear chat area
                document.getElementById('chatHeader').style.display = 'none';
                document.getElementById('chatMessages').innerHTML = '';
                document.getElementById('messageInputArea').style.display = 'none';

                // Reload group list
                if (typeof loadGroupList === 'function') loadGroupList();
              }, 3000);
            } else {
              // Show error state
              title.textContent = 'Failed';
              message.textContent = 'Error leaving group: ' + (data.error || 'Unknown error');
              icon.className = 'fas fa-times-circle';
              modalContent.classList.remove('success');

              // Show close button
              actions.innerHTML = '<button class="btn btn-primary" onclick="closeLeaveGroupConfirmation()">Close</button>';
              actions.style.display = 'flex';
            }
          })
          .catch(() => {
            const modal = document.getElementById('leaveGroupConfirmModal');
            const modalContent = modal.querySelector('.custom-modal-content');
            const icon = modalContent.querySelector('.icon-circle i');
            const title = modalContent.querySelector('.confirmation-title');
            const message = modalContent.querySelector('.confirmation-message');
            const actions = modalContent.querySelector('.confirmation-actions');

            // Show error state
            title.textContent = 'Failed';
            message.textContent = 'A network error occurred while leaving the group.';
            icon.className = 'fas fa-times-circle';
            modalContent.classList.remove('success');

            // Show close button
            actions.innerHTML = '<button class="btn btn-primary" onclick="closeLeaveGroupConfirmation()">Close</button>';
            actions.style.display = 'flex';
          });
      };

      // Remove Member Modal Functions
      window.showRemoveMemberConfirmation = function (memberId, memberName) {
        // Update the member name in the modal
        const nameElement = document.getElementById('memberToRemoveName');
        if (nameElement) {
          nameElement.textContent = memberName;
        }

        // Store the member ID for later use
        const modal = document.getElementById('removeMemberConfirmModal');
        if (modal) {
          modal.dataset.memberId = memberId;
          modal.classList.add('show');
        }
      };

      window.closeRemoveMemberConfirmation = function () {
        const modal = document.getElementById('removeMemberConfirmModal');
        modal.classList.remove('show');

        // Reset modal content to initial state
        setTimeout(() => {
          const modalContent = modal.querySelector('.custom-modal-content');
          const icon = modalContent.querySelector('.icon-circle i');
          const title = modalContent.querySelector('.confirmation-title');
          const message = modalContent.querySelector('.confirmation-message');
          const actions = modalContent.querySelector('.confirmation-actions');

          // Reset to initial state
          icon.className = 'fas fa-user-minus';
          title.textContent = 'Remove Member';
          message.innerHTML = 'Are you sure you want to remove <span id="memberToRemoveName">this member</span> from the group?';
          actions.innerHTML = `
                        <button class="btn btn-outline-secondary" onclick="closeRemoveMemberConfirmation()">Cancel</button>
                        <button class="btn btn-danger" onclick="confirmRemoveMember()">Remove Member</button>
                    `;
          modalContent.classList.remove('success');
        }, 300);
      };

      window.confirmRemoveMember = function () {
        const modal = document.getElementById('removeMemberConfirmModal');
        const memberId = modal.dataset.memberId;

        if (!memberId) {
          closeRemoveMemberConfirmation();
          return;
        }

        // Change icon to checkmark and show success state
        const modalContent = modal.querySelector('.custom-modal-content');
        const icon = modalContent.querySelector('.icon-circle i');
        const title = modalContent.querySelector('.confirmation-title');
        const message = modalContent.querySelector('.confirmation-message');
        const actions = modalContent.querySelector('.confirmation-actions');

        icon.className = 'fas fa-check';
        title.textContent = 'Removing Member...';
        message.textContent = 'Please wait while we remove the member from the group.';
        actions.style.display = 'none';

        modalContent.classList.add('success');

        // Remove the member
        const params = new URLSearchParams();
        params.append('action', 'remove_group_member');
        params.append('group_id', selectedGroup.id);
        params.append('member_id', memberId);
        params.append('current_user_id', currentUser.id);

        fetch('../../ajax/messages_handler.php', {
          method: 'POST',
          body: params
        })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              title.textContent = 'Success!';
              message.textContent = 'Member has been removed from the group.';
              icon.className = 'fas fa-check-circle';
            } else {
              title.textContent = 'Failed';
              message.textContent = 'Failed to remove member from the group.';
              icon.className = 'fas fa-times-circle';
              modalContent.classList.remove('success');
            }

            // Show close button
            actions.innerHTML = '<button class="btn btn-primary" onclick="closeRemoveMemberConfirmation()">Close</button>';
            actions.style.display = 'flex';

            // Auto close after 3 seconds if successful
            if (data.success) {
              setTimeout(() => {
                closeRemoveMemberConfirmation();
                loadGroupSettings(); // Return to main sidebar
                loadGroupMembersPreview();
              }, 3000);
            }
          })
          .catch(() => {
            title.textContent = 'Failed';
            message.textContent = 'Failed to remove member from the group.';
            icon.className = 'fas fa-times-circle';
            modalContent.classList.remove('success');

            // Show close button
            actions.innerHTML = '<button class="btn btn-primary" onclick="closeRemoveMemberConfirmation()">Close</button>';
            actions.style.display = 'flex';
          });
      };
    });
  </script>
  <!-- Add emoji-picker-element CDN -->
  <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  </body>

</html>
