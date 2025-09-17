<?php
session_start();
require_once 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Messaging</title>

  <?php include 'includes/header_includes.php'; ?>


  <style>
    .messaging-grid {
      display: grid;
      grid-template-columns: 340px 1fr;
      gap: 32px;
      height: 100vh;
      background: transparent;
      max-width: 1200px;
      margin-left: auto;
      margin-right: auto;
    }

    .sidebar {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 2px 16px 0 rgba(136, 152, 170, .15);
      display: flex;
      flex-direction: column;
      padding: 0;
      height: 100%;
    }

    .sidebar-search {
      padding: 18px 18px 8px 18px;
      border-bottom: 1px solid #e9ecef;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .sidebar-search input {
      width: 100%;
      border: none;
      background: #f7f7f7;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 16px;
      outline: none;
      color: #344767;
    }

    .sidebar-search svg {
      color: #bfc9d8;
      font-size: 20px;
      margin-right: 6px;
    }

    .sidebar-tabs {
      display: flex;
      border-bottom: 1px solid #e9ecef;
      margin: 0 18px;
      margin-bottom: 0;
      font-size: 18px;
      font-weight: 500;
    }

    .sidebar-tab {
      flex: 1;
      text-align: center;
      padding: 14px 0 8px 0;
      cursor: pointer;
      color: #8392ab;
      border-bottom: 2px solid transparent;
      transition: color 0.2s, border-bottom 0.2s;
    }

    .sidebar-tab.active {
      color: var(--bs-primary);
      border-bottom: 2px solid var(--bs-primary);
    }

    .user-list {
      flex: 1;
      overflow-y: auto;
      padding: 0;
      margin: 0;
      list-style: none;
      background: #fff;
      border-radius: 0 0 18px 18px;
    }

    .user-list-item {
      display: flex;
      align-items: center;
      padding: 16px 18px;
      cursor: pointer;
      border-bottom: 1px solid #f0f0f0;
      transition: background 0.15s;
      background: #fff;
    }

    .user-list-item.selected,
    .user-list-item:hover {
      background: #f7f7f7;
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--bs-primary);
      color: #fff;
      font-weight: 600;
      font-size: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 14px;
      text-transform: uppercase;
    }

    .user-info {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    .user-name {
      font-size: 16px;
      font-weight: 600;
      color: #344767;
      text-transform: none;
    }

    .user-role {
      font-size: 13px;
      color: #8392ab;
      text-transform: none;
    }

    .user-status {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #bfc9d8;
      margin-left: 8px;
      display: inline-block;
    }

    .user-status.online {
      background: #4caf50;
    }

    .chat-area {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 2px 16px 0 rgba(136, 152, 170, .15);
      display: flex;
      flex-direction: column;
      height: 100%;
      min-width: 0;
      position: relative;
    }

    .chat-header {
      padding: 24px 32px 12px 32px;
      border-bottom: 1px solid #e9ecef;
      display: flex;
      align-items: center;
      gap: 16px;
      min-height: 60px;
    }

    .chat-header .user-avatar {
      width: 48px;
      height: 48px;
      font-size: 22px;
      margin-right: 12px;
    }

    .chat-header .user-name {
      font-size: 18px;
      font-weight: 600;
      color: #344767;
      text-transform: none;
    }

    .chat-header .user-role {
      font-size: 14px;
      color: #8392ab;
      text-transform: none;
    }

    .chat-messages {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      min-height: 0;
    }

    .chat-messages img {
      opacity: 0.13;
      width: 260px;
      max-width: 60%;
      margin-bottom: 30px;
    }

    .chat-messages .brand {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      color: #bfc9d8;
      font-size: 32px;
      font-weight: 600;
      opacity: 0.18;
      letter-spacing: 1px;
      user-select: none;
    }

    .chat-input-area {
      display: flex;
      align-items: center;
      padding: 18px 32px;
      border-top: 1px solid #e9ecef;
      background: #fff;
      gap: 10px;
    }

    .chat-input-attach {
      font-size: 22px;
      color: var(--bs-primary);
      cursor: pointer;
      margin-right: 8px;
    }

    .chat-input-emoji {
      font-size: 22px;
      color: var(--bs-primary);
      cursor: pointer;
      margin-right: 8px;
    }

    .chat-input {
      flex: 1;
      border: none;
      background: #f7f7f7;
      border-radius: 18px;
      padding: 12px 18px;
      font-size: 16px;
      outline: none;
    }

    .chat-send-btn {
      background: var(--bs-primary);
      color: #fff;
      border: none;
      border-radius: 50%;
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      cursor: pointer;
      transition: background 0.2s;
    }

    .chat-send-btn:hover {
      background: #D67128FF;
    }

    @media (max-width: 900px) {
      .messaging-grid {
        grid-template-columns: 1fr;
        gap: 18px;
        height: auto;
      }

      .sidebar,
      .chat-area {
        border-radius: 18px;
        min-width: 0;
      }

      .chat-area {
        min-height: 350px;
      }
    }


    .emoji-picker-popup {
      position: absolute;
      bottom: 70px;
      left: 0;
      z-index: 1000;
      box-shadow: 0 2px 16px 0 rgba(0, 0, 0, 0.25);
      background: #23272f;
      display: none;
      padding: 0;
      min-width: 340px;
      min-height: 380px;
      border: none;
    }


    emoji-picker::part(search) {
      background: #23272f;
      color: #fff;
      border-radius: 12px 12px 0 0;
      border: none;
      font-size: 16px;
    }

    emoji-picker::part(category-tabs) {
      background: #23272f;
      border-top: 1px solid #343942;
      border-radius: 0 0 16px 16px;
    }

    emoji-picker::part(category-button) {
      background: transparent;
      color: #bfc9d8;
      border-radius: 8px;
      margin: 0 2px;
    }

    emoji-picker::part(category-button[selected]) {
      background: #343942;
      color: #fff;
    }

    emoji-picker::part(emoji) {
      background: transparent;
      border-radius: 8px;
      transition: background 0.15s;
    }

    emoji-picker::part(emoji):hover {
      background: #343942;
    }

    emoji-picker::part(group) {
      background: #23272f;
      color: #fff;
    }

    emoji-picker::part(emoji-list) {
      background: #23272f;
    }

    emoji-picker::part(no-results) {
      color: #fff;
    }

    emoji-picker::part(footer) {
      background: #23272f;
      color: #bfc9d8;
    }

    emoji-picker::part(emoji-list)::-webkit-scrollbar {
      width: 8px;
      background: #23272f;
    }

    emoji-picker::part(emoji-list)::-webkit-scrollbar-thumb {
      background: #343942;
      border-radius: 8px;
    }



    @media (max-width: 900px) {
      .emoji-picker-popup {
        right: 10px;
        left: 10px;
      }
    }
  </style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <?php include 'includes/header_includes.php'; ?>
  <?php include 'includes/sidenav.php'; ?>
  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <?php include 'includes/header.php'; ?>
    <div class="container-fluid py-4">
      <div class="messaging-grid">
        <div class="sidebar">
          <div class="sidebar-search">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input type="text" placeholder="Search users...">
          </div>
          <div class="sidebar-tabs">
            <div class="sidebar-tab active" id="tabDirect" onclick="switchTab('direct')">Direct</div>
            <div class="sidebar-tab" id="tabGroup" onclick="switchTab('group')">Group</div>
          </div>
          <ul class="user-list" id="userListDirect">
            <li class="user-list-item selected">
              <div class="user-avatar">D</div>
              <div class="user-info">
                <span class="user-name">dave ledesma</span>
                <span class="user-role">driver</span>
              </div>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">K</div>
              <div class="user-info">
                <span class="user-name">klien</span>
                <span class="user-role">safety</span>
              </div>
              <span class="user-status"></span>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">K</div>
              <div class="user-info">
                <span class="user-name">kynt Ledenns</span>
                <span class="user-role">driver</span>
              </div>
              <span class="user-status"></span>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">T</div>
              <div class="user-info">
                <span class="user-name">Teodol Hernane</span>
                <span class="user-role">dispatch</span>
              </div>
              <span class="user-status"></span>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">D</div>
              <div class="user-info">
                <span class="user-name">dave</span>
                <span class="user-role">safety</span>
              </div>
              <span class="user-status"></span>
            </li>
          </ul>
          <ul class="user-list" id="userListGroup" style="display:none;">
            <li class="user-list-item">
              <div class="user-avatar">G</div>
              <div class="user-info">
                <span class="user-name">Safety Team</span>
                <span class="user-role">group</span>
              </div>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">G</div>
              <div class="user-info">
                <span class="user-name">Dispatchers</span>
                <span class="user-role">group</span>
              </div>
            </li>
            <li class="user-list-item">
              <div class="user-avatar">G</div>
              <div class="user-info">
                <span class="user-name">All Drivers</span>
                <span class="user-role">group</span>
              </div>
            </li>
          </ul>
        </div>
        <div class="chat-area" style="position:relative;">
          <div class="chat-header">
            <div class="user-avatar">D</div>
            <div>
              <div class="user-name">dave ledesma</div>
              <div class="user-role">driver</div>
            </div>
          </div>
          <div class="chat-messages">
            <div class="brand">
              <img src="../media/asset-corp.png" alt="Asset Transport"
                style="width:1200px;opacity:.9;display:block;margin:0 auto 10px auto;">
            </div>
          </div>
          <div class="chat-input-area" style="position:relative;">
            <span class="chat-input-attach"><i class="fa-solid fa-paperclip"></i></span>
            <span class="chat-input-emoji" id="emojiBtn"><i class="fa-regular fa-face-smile"></i></span>
            <input class="chat-input" id="chatInput" type="text" placeholder="Type a message...">
            <button class="chat-send-btn"><i class="fa-solid fa-paper-plane"></i></button>
            <div class="emoji-picker-popup" id="emojiPickerPopup">
              <emoji-picker id="emojiPicker"></emoji-picker>
            </div>
          </div>
        </div>
      </div>
      <footer class="footer pt-3">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                ©
                <script>
                  document.write(new Date().getFullYear())
                </script>
                Messaging
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </main>
  <script>
    function switchTab(tab) {
      const tabDirect = document.getElementById('tabDirect');
      const tabGroup = document.getElementById('tabGroup');
      const userListDirect = document.getElementById('userListDirect');
      const userListGroup = document.getElementById('userListGroup');
      if (tab === 'direct') {
        tabDirect.classList.add('active');
        tabGroup.classList.remove('active');
        userListDirect.style.display = '';
        userListGroup.style.display = 'none';
      } else {
        tabDirect.classList.remove('active');
        tabGroup.classList.add('active');
        userListDirect.style.display = 'none';
        userListGroup.style.display = '';
      }
    }


    document.addEventListener('DOMContentLoaded', function () {
      const emojiBtn = document.getElementById('emojiBtn');
      const emojiPickerPopup = document.getElementById('emojiPickerPopup');
      const emojiPicker = document.getElementById('emojiPicker');
      const chatInput = document.getElementById('chatInput');

      emojiBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        emojiPickerPopup.style.display = emojiPickerPopup.style.display === 'block' ? 'none' : 'block';
      });

      emojiPicker.addEventListener('emoji-click', event => {
        const emoji = event.detail.unicode;
        // Insert emoji at cursor position
        const start = chatInput.selectionStart;
        const end = chatInput.selectionEnd;
        const text = chatInput.value;
        chatInput.value = text.slice(0, start) + emoji + text.slice(end);
        chatInput.focus();
        chatInput.selectionStart = chatInput.selectionEnd = start + emoji.length;
        emojiPickerPopup.style.display = 'none';
      });

      // Hide picker when clicking outside
      document.addEventListener('click', function (e) {
        if (!emojiPickerPopup.contains(e.target) && e.target !== emojiBtn) {
          emojiPickerPopup.style.display = 'none';
        }
      });
    });
  </script>
</body>

</html>