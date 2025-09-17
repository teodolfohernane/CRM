<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'helper/present_gradients.php';

if (!isset($_SESSION['admin_id'])) {
  header("Location: ../sign-in.php");
  exit();
}

// Check user access to halloffame-admin module
if (!has_access('halloffame-admin')) {
  header("Location: forbidden.view.php");
  exit();
}

// Get permissions dynamically for this module
$current_user_permissions = get_module_permissions('halloffame-admin');

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];


// Helper function to handle avatar border paths
function getAvatarBorderPath($border_path) {
    if (empty($border_path)) {
        return '';
    }
    
    // If it's already a relative path starting with ../../media/, return as is
    if (strpos($border_path, '../../media/') === 0) {
        return $border_path;
    }
    
    // If it's a full path, extract the filename and create relative path
    if (strpos($border_path, 'media/avatar_borders/') !== false) {
        $filename = basename($border_path);
        return '../../media/avatar_borders/' . $filename;
    }
    
    // If it's just a filename, assume it's in the avatar_borders directory
    if (strpos($border_path, '/') === false) {
        return '../../media/avatar_borders/' . $border_path;
    }
    
    // Default fallback
    return $border_path;
}

$hof_entries = [];
$res = $conn->query("SELECT h.*, u.name, u.department, u.user_type, u.profile_photo FROM tbl_hof h JOIN tbluser u ON h.user_id = u.id ORDER BY h.created_at DESC");
while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
  // Fetch month badges from separate table
  $month_stmt = $conn->prepare("SELECT month FROM month_badges WHERE hof_id = ? ORDER BY month ASC");
  $month_stmt->execute([$row['id']]);
  $month_badges = $month_stmt->fetchAll(PDO::FETCH_COLUMN);
  $row['month_badges'] = $month_badges;
  
  // Fix department display - show user_type for drivers or when department is 'N/A'
  if ($row['user_type'] === 'driver' || $row['department'] === 'N/A') {
    $row['department'] = ucfirst($row['user_type']); // Capitalize user type
  }
  
  $hof_entries[] = $row;
}

$users = [];
$res = $conn->query("SELECT id, name, department, user_type, profile_photo FROM tbluser ORDER BY name ASC");
while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
  // Fix department display for users list too
  if ($row['user_type'] === 'driver' || $row['department'] === 'N/A') {
    $row['department'] = ucfirst($row['user_type']); // Capitalize user type
  }
  $users[] = $row;
}

$avatar_borders = [];
$res = $conn->query("SELECT id, border_path, border_name FROM  tbl_avatar_borders ORDER BY id ASC");
while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
  // Fix the border path to ensure it's correct
  $row['border_path'] = getAvatarBorderPath($row['border_path']);
  $avatar_borders[] = $row;
}


$months = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December'
];
$preset_gradients = get_preset_gradients();

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>AssetCorp Hall Of Fame</title>
  <?php include 'includes/header_includes.php'; ?>
  <style>
    .hof-card-actions {
      position: absolute;
      top: 12px;
      right: 12px;
      z-index: 10;
    }

    .hof-card-avatar-border {
      position: absolute;
      left: 0;
      top: 0;
      width: 120px;
      height: 120px;
      z-index: 1;
      pointer-events: none;
    }

    .gradient-box {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      margin: 0 6px 6px 0;
      display: inline-block;
      cursor: pointer;
      border: 2px solid #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
    }

    .gradient-box.selected {
      border: 2px solid #007bff;
    }

    .avatar-border-thumb {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      object-fit: cover;
      margin: 0 6px 6px 0;
      border: 2px solid #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      cursor: pointer;
    }

    .avatar-border-thumb.selected {
      border: 2px solid #007bff;
    }

    .badge-preview {
      display: block;
      margin: 0.7rem auto 0 auto;
      background: var(--hof-card-badge, #007bff);
      color: #fff;
      font-size: 0.7rem;
      font-style: italic;
      font-weight: 400;
      border-radius: 1rem;
      padding: 0.18rem 0.8rem;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      text-transform: none;
      text-align: center;
      max-width: 100%;
      word-wrap: break-word;
      white-space: normal;
      overflow: visible;
      line-height: 1.3;
      min-height: auto;
    }

    .modal-preview-card {
      border-radius: 1.2rem;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
      border: none;
      width: 250px;
      display: flex;
      flex-direction: column;
      align-items: center;
      overflow: hidden;
      padding: 1.2rem 1rem 1.5rem 1rem;
      position: relative;
      min-height: 380px;
      transition: transform 0.18s;
    }

    .modal-preview-avatar-wrap {
      position: relative;
      width: 120px;
      height: 120px;
      margin: 0 auto 0.7rem auto;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .modal-preview-avatar-border {
      position: absolute;
      left: 0;
      top: 0;
      width: 120px;
      height: 120px;
      z-index: 1;
      pointer-events: none;
    }

    .modal-preview-avatar-img {
      position: absolute;
      left: 50%;
      top: 50%;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      object-fit: cover;
      transform: translate(-50%, -50%);
      z-index: 2;
      background: #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
    }

    .hof-main-board {
      display: flex;
      flex-wrap: wrap;
      gap: 0;
    }

    .hof-side-panel {
      color: #fff;
      min-width: 340px;
      max-width: 400px;
      flex: 0 0 340px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 3rem 2rem 2rem 2rem;
      border-radius: 2rem 0 0 2rem;
      position: relative;
      z-index: 2;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.13);
      background: linear-gradient(135deg, #1a76bf 50%, #7ac354 100%);
    }

    .hof-side-panel .company-logo {
      width: 150px;
      height: 150px;
      object-fit: contain;
      background: #fff;
      border-radius: 50%;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.13);
      margin-bottom: 1.5rem;
      border: 3px solid #fff;
    }

    .hof-side-panel .side-title {
      font-size: 2.5rem;
      font-weight: 900;
      letter-spacing: 2px;
      margin-bottom: 0rem;
      text-transform: uppercase;
      line-height: 1.1;
    }

    .hof-side-panel .side-sub {
      font-size: 2rem;
      font-weight: 700;
      color: #ffd700;
      margin-bottom: 2rem;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .hof-side-panel .side-desc {
      font-size: 1.05rem;
      color: #000;
      margin-bottom: 2rem;
      margin-top: 1.5rem;
      line-height: 1.5;
      text-align: left;
      opacity: 0.95;
    }

    .hof-side-panel .side-year {
      font-size: 1.2rem;
      font-weight: 600;
      color: #FFC524FF;
      margin-bottom: 0.5rem;
      letter-spacing: 1px;
    }

    .hof-board-panel {
      flex: 1 1 0;
      background: transparent;
      padding: 2.5rem 1rem 2rem 1rem;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      justify-content: flex-start;
      min-width: 0;
    }

    .hof-board-title {
      font-size: 1.5rem;
      font-weight: 700;
      color: #222;
      letter-spacing: 1px;
      text-shadow: 0 2px 8px rgba(0, 0, 0, 0.13);
    }

    .hof-board-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 2.2rem 1.5rem;
      width: 100%;
      justify-items: center;
    }

    .hof-card {
      background: var(--hof-card-gradient, #fff);
      border-radius: 1.2rem;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
      border: none;
      width: 250px;
      display: flex;
      flex-direction: column;
      align-items: center;
      overflow: hidden;
      padding: 1.2rem 1rem 1.5rem 1rem;
      position: relative;
      min-height: 380px;
      transition: transform 0.18s;
    }

    .hof-card:hover {
      transform: translateY(-6px) scale(1.03);
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.13);
    }

    .hof-card-img-wrap {
      position: relative;
      width: 120px;
      height: 120px;
      margin: 0 auto 0.7rem auto;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      overflow: visible;
      background: none !important;
      border: none;
    }

    .hof-card-img {
      position: absolute;
      left: 50%;
      top: 45%;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      object-fit: cover;
      transform: translate(-50%, -50%);
      z-index: 2;
      background: #fff;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
    }

    .hof-card-label {
      font-weight: 800;
      font-size: 1rem;
      color: #222;
      margin-bottom: 0.2rem;
      text-align: center;
      letter-spacing: 0.5px;
      text-transform: capitalize;
    }

    .hof-card-title {
      font-size: .9rem;
      color: var(--hof-card-color, #007bff);
      margin-bottom: 0.5rem;
      font-weight: 600;
      text-align: center;
      letter-spacing: 0.2px;
    }

    .hof-card-category-badge {
      display: block;
      margin: 0.4rem auto;
      background: var(--hof-card-badge, #007bff);
      color: #fff;
      font-size: 0.7rem;
      font-style: italic;
      font-weight: 400;
      border-radius: 1rem;
      padding: 0.18rem 0.8rem;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
      text-transform: none;
      text-align: center;
      max-width: 100%;
      word-wrap: break-word;
      white-space: normal;
      overflow: visible;
      line-height: 1.3;
      min-height: auto;
    }



    .hof-card-description {
      font-size: 0.75rem;
      color: #555;
      text-align: center;
      margin: 0.5rem auto 0.7rem auto;
      line-height: 1.4;
      max-height: 3rem;
      overflow: hidden;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      font-style: italic;
      font-weight: 400;
      padding: 0 0.5rem;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 0.8rem;
      padding: 0.4rem 0.8rem;
      backdrop-filter: blur(5px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
      min-height: 2.2rem;
    }

    .month-badge {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(240, 248, 255, 0.9) 100%);
      color: #2c3e50;
      font-size: 0.6rem;
      font-weight: 700;
      padding: 0.2rem 0.5rem;
      border-radius: 1rem;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin: 0.15rem 0.1rem;
      border: 1.5px solid rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(10px);
      transition: all 0.2s ease;
      display: inline-block;
      text-align: center;
      min-width: 2.2rem;
    }

    .month-badge:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
      background: linear-gradient(135deg, rgba(255, 255, 255, 1) 0%, rgba(230, 240, 255, 1) 100%);
    }

    .hof-card-months {
      display: flex;
      flex-wrap: wrap;
      gap: 0.1rem;
      justify-content: center;
      margin-top: 0.6rem;
      max-width: 100%;
      padding: 0 0.3rem;
    }

    /* Hide the actual checkboxes */
    .month-checkbox {
      display: none;
    }

    /* Month selector styling for modals */
    .month-label {
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      border: 2px solid #dee2e6;
      color: #495057;
      padding: 0.5rem 1rem;
      border-radius: 1.2rem;
      cursor: pointer;
      font-size: 0.8rem;
      font-weight: 600;
      transition: all 0.3s ease;
      user-select: none;
      text-transform: capitalize;
      letter-spacing: 0.3px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
      position: relative;
      overflow: hidden;
      display: inline-block;
    }

    .month-label::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
      transition: left 0.5s;
    }

    .month-label:hover::before {
      left: 100%;
    }

    .month-label:hover {
      background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
      border-color: #6c757d;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .month-label.selected {
      background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
      border-color: #007bff;
      color: white;
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
    }

    .month-label.selected:hover {
      background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
      border-color: #0056b3;
      transform: scale(1.05) translateY(-2px);
      box-shadow: 0 6px 16px rgba(0, 123, 255, 0.4);
    }

    .months-selector {
      display: flex;
      flex-wrap: wrap;
      gap: 0.6rem;
      margin-top: 0.8rem;
      padding: 0.5rem;
      background: rgba(248, 249, 250, 0.3);
      border-radius: 1rem;
      border: 1px solid rgba(222, 226, 230, 0.5);
    }

    /* Preview description styling for modals */
    .description-preview {
      font-size: 0.75rem;
      color: #666;
      text-align: center;
      margin: 0.5rem auto 0.4rem auto;
      line-height: 1.4;
      max-width: 90%;
      font-style: italic;
      min-height: 2rem;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 0.8rem;
      padding: 0.4rem 0.8rem;
      backdrop-filter: blur(5px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* Preview months styling for modals */
    .preview-months {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 0.1rem;
      margin: 0.4rem auto;
      padding: 0 0.3rem;
    }

    .preview-month-badge {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(240, 248, 255, 0.9) 100%);
      color: #2c3e50;
      font-size: 0.55rem;
      font-weight: 700;
      padding: 0.15rem 0.4rem;
      border-radius: 0.8rem;
      border: 1.5px solid rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(10px);
      text-transform: uppercase;
      letter-spacing: 0.2px;
      box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
      min-width: 2rem;
      text-align: center;
    }

    /* Card hover effects */
    .hof-card:hover .month-badge {
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
      background: linear-gradient(135deg, rgba(255, 255, 255, 1) 0%, rgba(230, 240, 255, 1) 100%);
    }

    .hof-card:hover .hof-card-description {
      background: rgba(255, 255, 255, 0.15);
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    /* Responsive adjustments */
    @media (max-width: 600px) {
      .month-badge {
        font-size: 0.55rem;
        padding: 0.15rem 0.4rem;
      }

      .hof-card-description {
        font-size: 0.7rem;
        padding: 0.3rem 0.6rem;
      }

      .month-label {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
      }
    }

    /* Add some animation for month badges appearing */
    @keyframes monthBadgeAppear {
      from {
        opacity: 0;
        transform: scale(0.8) translateY(10px);
      }

      to {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }

    .month-badge {
      animation: monthBadgeAppear 0.3s ease-out;
    }

    /* Staggered animation for multiple badges */
    .month-badge:nth-child(1) {
      animation-delay: 0.1s;
    }

    .month-badge:nth-child(2) {
      animation-delay: 0.2s;
    }

    .month-badge:nth-child(3) {
      animation-delay: 0.3s;
    }

    .month-badge:nth-child(4) {
      animation-delay: 0.4s;
    }

    .month-badge:nth-child(5) {
      animation-delay: 0.5s;
    }

    .month-badge:nth-child(6) {
      animation-delay: 0.6s;
    }

    /* Description animation */
    @keyframes descriptionFadeIn {
      from {
        opacity: 0;
        transform: translateY(5px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .hof-card-description {
      animation: descriptionFadeIn 0.4s ease-out;
    }

    .month-checkbox:checked+.month-label {
      background: #007bff;
      border-color: #007bff;
      color: white;
    }

    .month-label:hover {
      background: #e9ecef;
      border-color: #adb5bd;
    }

    .month-checkbox:checked+.month-label:hover {
      background: #0056b3;
      border-color: #0056b3;
    }

    /* Rest of existing CSS... */
    .btn:disabled {
      opacity: 0.6;
      cursor: not-allowed !important;
    }

    .btn-secondary:disabled {
      background-color: #6c757d !important;
      border-color: #6c757d !important;
    }

    .hof-card.no-edit {
      cursor: default;
    }

    .hof-card.no-edit:hover {
      transform: none;
      box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
    }

    .autocomplete-suggestions {
      position: absolute;
      background: #fff;
      border: 1px solid #eee;
      z-index: 1000;
      width: 100%;
      max-height: 180px;
      overflow-y: auto;
      border-radius: 8px;
      box-shadow: 0 2px 8px #0001;
    }

    .autocomplete-suggestion {
      padding: 8px 12px;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .autocomplete-suggestion:hover {
      background: #f3e8ff;
    }

    .autocomplete-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
      border: 1px solid #eee;
      background: #eee;
    }

    @media (max-width: 900px) {
      .hof-main-board {
        flex-direction: column;
      }

      .hof-side-panel {
        border-radius: 2rem 2rem 0 0;
        min-width: 0;
        max-width: 100%;
        width: 100%;
        flex: none;
        margin-bottom: 2rem;
        padding: 2rem 1rem 1.5rem 1rem;
      }

      .hof-board-panel {
        padding: 1.5rem 0.5rem 2rem 0.5rem;
      }
    }

    @media (max-width: 600px) {
      .hof-board-grid {
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1.2rem 0.5rem;
      }
    }
  </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
  <?php include 'includes/sidenav.php'; ?>
  <?php include 'includes/floating_action_button.php'; ?>
  <?php include 'includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg" style="background:transparent;">
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid py-4">
      <div class="hof-main-board">
        <div class="hof-side-panel">
          <img src="../../media/assetlogo.jpg" class="company-logo" alt="AssetCorp Logo">
          <div class="side-title">ASSETCORP</div>
          <div class="side-sub">HALL OF FAME</div>
          <div class="side-desc">
            The AssetCorp Hall of Fame recognizes individuals who have made outstanding contributions to our company.
            Hall of Fame members are selected for their excellence, dedication, and positive impact on our organization
            and community.
          </div>
        </div>
        <div class="hof-board-panel">
          <div class="hof-board-title" style="text-align:center; margin-top:-2.5rem;">
            Hall of Fame
          </div>
          <div class="w-100 d-flex justify-content-end mb-4">
            <?php if ($current_user_permissions['update']): ?>
              <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addHofModal">
                <i class="fa fa-plus"></i> Add Hall of Fame Entry
              </button>
            <?php else: ?>
              <button class="btn btn-secondary" disabled title="No Permission to Add Entries"
                style="cursor: not-allowed;">
                <i class="fas fa-lock"></i> Add Hall of Fame Entry
              </button>
            <?php endif; ?>
          </div>
          <div class="hof-board-grid">
            <?php foreach ($hof_entries as $entry): ?>
              <div class="hof-card <?php echo !$current_user_permissions['update'] ? 'no-edit' : ''; ?>"
                style="--hof-card-gradient: <?= htmlspecialchars($entry['card_bg_color']) ?>; --hof-card-color: <?= htmlspecialchars($entry['badge_color']) ?>; --hof-card-badge: <?= htmlspecialchars($entry['badge_color']) ?>;"
                data-hof='<?= htmlspecialchars(json_encode($entry), ENT_QUOTES, 'UTF-8') ?>'
                data-hof-id="<?= $entry['id'] ?>" <?php if ($current_user_permissions['update']): ?>
                  onclick="openEditModal(this)" title="Click to edit" style="cursor: pointer;" <?php else: ?>
                  title="View only - No edit permission" style="cursor: default;" <?php endif; ?>>

                <div class="hof-card-img-wrap">
                  <?php if ($entry['avatar_border']): ?>
                    <img src="<?= htmlspecialchars(getAvatarBorderPath($entry['avatar_border'])) ?>" class="hof-card-avatar-border" alt="Border">
                  <?php endif; ?>
                  <img
                    src="<?= $entry['profile_photo'] ? '../../uploads/profile_photos/' . htmlspecialchars($entry['profile_photo']) : '../../media/assetlogo.jpg' ?>"
                    class="hof-card-img" alt="<?= htmlspecialchars($entry['name']) ?>">
                </div>
                <div class="hof-card-label"><?= htmlspecialchars($entry['name']) ?></div>
                <div class="hof-card-title"><?= htmlspecialchars($entry['department']) ?></div>
                <span class="hof-card-category-badge" style="background:<?= htmlspecialchars($entry['badge_color']) ?>">
                  "<?= htmlspecialchars($entry['badge_name']) ?>"
                </span>

                <?php if (!empty($entry['description'])): ?>
                  <div class="hof-card-description">
                    <?= htmlspecialchars($entry['description']) ?>
                  </div>
                <?php endif; ?>

                <?php if (!empty($entry['month_badges'])): ?>
                  <div class="hof-card-months">
                    <?php foreach ($entry['month_badges'] as $month): ?>
                      <span class="month-badge"><?= htmlspecialchars($month) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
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
              <script>document.write(new Date().getFullYear())</script> AssetCorp Hall Of Fame
            </div>
          </div>
        </div>
      </div>
    </footer>

    <!-- Edit Modal - only include if user has update permission -->
    <?php if ($current_user_permissions['update']): ?>
      <div class="modal fade" id="editHofModal" tabindex="-1" aria-labelledby="editHofModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
          <form method="post" enctype="multipart/form-data" class="modal-content" id="editHofForm"
            action="process/process_hof.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="hof_id" id="edit_hof_id">
            <div class="modal-header">
              <h5 class="modal-title" id="editHofModalLabel">Edit Hall of Fame Entry</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row">
              <div class="col-md-4">
                <label class="form-label">User</label>
                <div class="position-relative mb-2">
                  <input type="text" class="form-control" id="editHofUserSearchInput" placeholder="Search user..."
                    autocomplete="off">
                  <input type="hidden" name="user_id" id="editHofUserId" required>
                  <div id="editHofUserSuggestions" class="autocomplete-suggestions" style="display:none;"></div>
                </div>
                <label class="form-label mt-2">Badge Name</label>
                <input type="text" name="badge_name" class="form-control mb-2" id="edit_badge_name" required>

                <label class="form-label mt-2">Description</label>
                <textarea name="description" class="form-control mb-2" id="edit_description" rows="3"
                  placeholder="Brief description of achievements..."></textarea>

                <label class="form-label mt-2">Badge Color</label>
                <input type="color" name="badge_color" class="form-control form-control-color mb-2" id="edit_badge_color"
                  value="#007bff" style="width: 60px;">
              </div>
              <div class="col-md-4">
                <label class="form-label">Best Performance Months</label>
                <div class="months-selector" id="edit_months_selector">
                  <?php foreach ($months as $month): ?>
                    <input type="checkbox" class="month-checkbox" id="edit_month_<?= $month ?>" name="month_badges[]"
                      value="<?= $month ?>">
                    <label for="edit_month_<?= $month ?>" class="month-label"><?= $month ?></label>
                  <?php endforeach; ?>
                </div>

                <label class="form-label mt-3">Background Gradient</label>
                <div class="mb-2 d-flex flex-wrap" style="gap: 0.5rem;">
                  <?php foreach (array_slice($preset_gradients, 0, 8) as $g): ?>
                    <div style="display:inline-block;text-align:center;">
                      <span class="gradient-box edit-gradient-box" data-gradient="<?= htmlspecialchars($g['gradient']) ?>"
                        style="background:<?= $g['gradient'] ?>"></span>
                      <div style="font-size:0.65em;line-height:1.1;max-width:60px;word-break:break-word;">
                        <?= htmlspecialchars($g['name']) ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  <input type="text" name="bg_gradient" id="edit_bg_gradient" class="form-control mt-2"
                    placeholder="Or paste custom CSS gradient">
                </div>

                <label class="form-label mt-2">Avatar Border</label>
                <div class="mb-2">
                  <?php foreach (array_slice($avatar_borders, 0, 6) as $b): ?>
                    <img src="<?= htmlspecialchars($b['border_path']) ?>"
                      class="avatar-border-thumb edit-avatar-border-thumb"
                      data-border="<?= htmlspecialchars($b['border_path']) ?>"
                      title="<?= htmlspecialchars($b['border_name']) ?>">
                  <?php endforeach; ?>
                  <input type="hidden" name="avatar_border" id="edit_avatar_border">
                  <button type="button" class="btn btn-sm btn-outline-secondary mt-2 openUploadBorderModal">
                    <i class="fa fa-upload"></i> Upload New Border
                  </button>
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Live Preview</label>
                <div class="modal-preview-card" id="edit_preview_card">
                  <div class="modal-preview-avatar-wrap" style="position:relative; width:120px; height:120px;">
                    <img src="" class="modal-preview-avatar-border" id="edit_preview_border"
                      style="position:absolute; left:0; top:0; width:120px; height:120px; z-index:1; display:none;">
                    <img src="" class="modal-preview-avatar-img" id="edit_preview_avatar"
                      style="position:absolute; left:50%; top:50%; width:70px; height:70px; border-radius:50%; object-fit:cover; transform:translate(-50%, -50%); z-index:2; background:#fff;">
                  </div>
                  <div class="hof-card-label" id="edit_preview_name">Name</div>
                  <div class="hof-card-title" id="edit_preview_dept">Department</div>
                  <span class="badge-preview" id="edit_preview_badge" style="background:#007bff;">"<i>Badge</i>"</span>
                  <div class="hof-card-description" id="edit_preview_description"
                    style="font-size:0.75rem;color:#666;text-align:center;margin:0.5rem 0;line-height:1.4;">
                    Description will appear here...
                  </div>
                  <div class="hof-card-months" id="edit_preview_months"></div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Save Changes</button>
              <button type="button" class="btn btn-danger" id="deleteHofBtn">Delete</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
          </form>
          <form method="post" action="process/process_hof.php" id="deleteHofForm" style="display:none;">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="hof_id" id="delete_hof_id">
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Add Modal - only include if user has update permission -->
    <?php if ($current_user_permissions['update']): ?>
      <div class="modal fade" id="addHofModal" tabindex="-1" aria-labelledby="addHofModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
          <form method="post" enctype="multipart/form-data" class="modal-content" id="addHofForm"
            action="process/process_hof.php">
            <input type="hidden" name="action" value="add">
            <div class="modal-header">
              <h5 class="modal-title" id="addHofModalLabel">Add Hall of Fame Entry</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row">
              <div class="col-md-4">
                <label class="form-label">User</label>
                <div class="position-relative mb-2">
                  <input type="text" class="form-control" id="hofUserSearchInput" placeholder="Search user..."
                    autocomplete="off">
                  <input type="hidden" name="user_id" id="hofUserId" required>
                  <div id="hofUserSuggestions" class="autocomplete-suggestions" style="display:none;"></div>
                </div>
                <select name="user_id" class="form-select mb-2" id="add_user_id" required>
                  <option value="">Select User</option>
                  <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" data-name="<?= htmlspecialchars($u['name']) ?>"
                      data-dept="<?= htmlspecialchars($u['department']) ?>"
                      data-photo="<?= htmlspecialchars($u['profile_photo']) ?>">
                      <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['department']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
                <label class="form-label mt-2">Badge Name</label>
                <input type="text" name="badge_name" class="form-control mb-2" id="add_badge_name" required>

                <label class="form-label mt-2">Description</label>
                <textarea name="description" class="form-control mb-2" id="add_description" rows="3"
                  placeholder="Brief description of achievements..."></textarea>

                <label class="form-label mt-2">Badge Color</label>
                <input type="color" name="badge_color" class="form-control form-control-color mb-2" id="add_badge_color"
                  value="#007bff" style="width: 60px;">
              </div>
              <div class="col-md-4">
                <label class="form-label">Best Performance Months</label>
                <div class="months-selector" id="add_months_selector">
                  <?php foreach ($months as $month): ?>
                    <input type="checkbox" class="month-checkbox" id="add_month_<?= $month ?>" name="month_badges[]"
                      value="<?= $month ?>">
                    <label for="add_month_<?= $month ?>" class="month-label"><?= $month ?></label>
                  <?php endforeach; ?>
                </div>
                <label class="form-label mt-3">Background Gradient</label>
                <div class="mb-2 d-flex flex-wrap" style="gap: 0.5rem;">
                  <?php foreach (array_slice($preset_gradients, 0, 8) as $g): ?>
                    <div style="display:inline-block;text-align:center;">
                      <span class="gradient-box" data-gradient="<?= htmlspecialchars($g['gradient']) ?>"
                        style="background:<?= $g['gradient'] ?>"></span>
                      <div style="font-size:0.65em;line-height:1.1;max-width:60px;word-break:break-word;">
                        <?= htmlspecialchars($g['name']) ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                  <input type="text" name="bg_gradient" id="add_bg_gradient" class="form-control mt-2"
                    placeholder="Or paste custom CSS gradient"
                    value="<?= htmlspecialchars($preset_gradients[0]['gradient']) ?>">
                </div>

                <label class="form-label mt-2">Avatar Border</label>
                <div class="mb-2">
                  <?php foreach (array_slice($avatar_borders, 0, 6) as $b): ?>
                    <img src="<?= htmlspecialchars($b['border_path']) ?>" class="avatar-border-thumb"
                      data-border="<?= htmlspecialchars($b['border_path']) ?>"
                      title="<?= htmlspecialchars($b['border_name']) ?>">
                  <?php endforeach; ?>
                  <input type="hidden" name="avatar_border" id="add_avatar_border">
                  <button type="button" class="btn btn-sm btn-outline-secondary mt-2 openUploadBorderModal">
                    <i class="fa fa-upload"></i> Upload New Border
                  </button>
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Live Preview</label>
                <div class="modal-preview-card" id="add_preview_card"
                  style="background:<?= htmlspecialchars($preset_gradients[0]['gradient']) ?>">
                  <div class="modal-preview-avatar-wrap" style="position:relative; width:120px; height:120px;">
                    <img src="" class="modal-preview-avatar-border" id="add_preview_border"
                      style="position:absolute; left:0; top:0; width:120px; height:120px; z-index:1; display:none;">
                    <img src="" class="modal-preview-avatar-img" id="add_preview_avatar"
                      style="position:absolute; left:50%; top:50%; width:70px; height:70px; border-radius:50%; object-fit:cover; transform:translate(-50%, -50%); z-index:2; background:#fff;">
                  </div>
                  <div class="hof-card-label" id="add_preview_name">Name</div>
                  <div class="hof-card-title" id="add_preview_dept">Department</div>
                  <span class="badge-preview" id="add_preview_badge" style="background:#007bff;">"<i>Badge</i>"</span>
                  <div class="hof-card-description" id="add_preview_description"
                    style="font-size:0.75rem;color:#666;text-align:center;margin:0.5rem 0;line-height:1.4;">
                    Description will appear here...
                  </div>
                  <div class="hof-card-months" id="add_preview_months"></div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Add Entry</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Upload Border Modal - only include if user has update permission -->
    <?php if ($current_user_permissions['update']): ?>
      <div class="modal fade" id="uploadBorderModal" tabindex="-1" aria-labelledby="uploadBorderModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <form method="post" enctype="multipart/form-data" class="modal-content" action="process/process_hof.php">
            <input type="hidden" name="action" value="upload_border">
            <div class="modal-header">
              <h5 class="modal-title" id="uploadBorderModalLabel">Upload Avatar Border (PNG)</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <label class="form-label">Border Name</label>
              <input type="text" name="border_name" class="form-control mb-2">
              <label class="form-label">PNG Image</label>
              <input type="file" name="border_image" class="form-control" accept="image/png" required>
              <div class="form-text">Recommended: 70x70px PNG with transparent background.</div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Upload</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

  </main>

  <script>
    // Pass PHP permissions to JavaScript
    const currentUserPermissions = <?php echo json_encode($current_user_permissions); ?>;
    const months = <?php echo json_encode($months); ?>;

    // Helper function to handle avatar border paths in JavaScript
    function getAvatarBorderPathJS(borderPath) {
      if (!borderPath) return '';
      
      // If it's already a relative path starting with ../../media/, return as is
      if (borderPath.startsWith('../../media/')) {
        return borderPath;
      }
      
      // If it's a full path, extract the filename and create relative path
      if (borderPath.includes('media/avatar_borders/')) {
        const filename = borderPath.split('/').pop();
        return '../../media/avatar_borders/' + filename;
      }
      
      // If it's just a filename, assume it's in the avatar_borders directory
      if (!borderPath.includes('/')) {
        return '../../media/avatar_borders/' + borderPath;
      }
      
      // Default fallback
      return borderPath;
    }

    // Define updateEditPreview globally so it can be called from openEditModal
    let updateEditPreview = function () {
      // Default empty function if user doesn't have update permission
    };

    let updateAddPreview = function () {
      // Default empty function if user doesn't have update permission
    };

    // Only load update functionality if user has update permission
    <?php if ($current_user_permissions['update']): ?>
      document.addEventListener('DOMContentLoaded', function () {
        // --- User Autocomplete for Hall of Fame Add Modal ---
        const hofUsers = <?php echo json_encode($users); ?>;
        const hofUserInput = document.getElementById('hofUserSearchInput');
        const hofUserId = document.getElementById('hofUserId');
        const hofUserSuggestions = document.getElementById('hofUserSuggestions');
        const addUserSelect = document.getElementById('add_user_id');

        function renderHofUserSuggestions(val) {
          let html = '';
          let filtered = hofUsers.filter(u =>
            u.name.toLowerCase().includes(val.toLowerCase()) ||
            (u.department && u.department.toLowerCase().includes(val.toLowerCase()))
          );
          filtered.forEach(u => {
            html += `<div class="autocomplete-suggestion" data-id="${u.id}" data-name="${u.name}" data-dept="${u.department || ''}" data-photo="${u.profile_photo || ''}">
         <img src="${u.profile_photo ? '../../uploads/profile_photos/' + u.profile_photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)}" class="autocomplete-avatar">
          <span>${u.name} <small class="text-muted">${u.department || ''}</small></span>
        </div>`;
          });
          hofUserSuggestions.innerHTML = html || '<div class="autocomplete-suggestion">No user found.</div>';
          hofUserSuggestions.style.display = html ? 'block' : 'none';
        }

        hofUserInput.addEventListener('input', function () {
          const val = hofUserInput.value.trim();
          if (val.length === 0) {
            hofUserSuggestions.style.display = 'none';
            hofUserId.value = '';
            // Clear preview
            document.getElementById('add_preview_name').textContent = 'Name';
            document.getElementById('add_preview_dept').textContent = 'Department';
            document.getElementById('add_preview_avatar').src = '';
            // Reset select
            addUserSelect.selectedIndex = 0;
            return;
          }
          renderHofUserSuggestions(val);
        });

        hofUserSuggestions.addEventListener('mousedown', function (e) {
          const target = e.target.closest('.autocomplete-suggestion');
          if (target && target.dataset.id) {
            hofUserInput.value = target.dataset.name;
            hofUserId.value = target.dataset.id;
            // Update preview
            document.getElementById('add_preview_name').textContent = target.dataset.name;
            document.getElementById('add_preview_dept').textContent = target.dataset.dept;
            document.getElementById('add_preview_avatar').src = target.dataset.photo ? '../../uploads/profile_photos/' + target.dataset.photo : '';
            hofUserSuggestions.style.display = 'none';
            // Set select
            for (let i = 0; i < addUserSelect.options.length; i++) {
              if (addUserSelect.options[i].value == target.dataset.id) {
                addUserSelect.selectedIndex = i;
                break;
              }
            }
            // Trigger change event for select to update preview
            addUserSelect.dispatchEvent(new Event('change'));
          }
        });

        hofUserInput.addEventListener('blur', function () {
          setTimeout(() => { hofUserSuggestions.style.display = 'none'; }, 150);
        });

        // ADD PREVIEW UPDATE FUNCTION
        updateAddPreview = function () {
          let userSel = document.getElementById('add_user_id');
          let userOpt = userSel.options[userSel.selectedIndex];
          let name = userOpt ? userOpt.getAttribute('data-name') : '';
          let dept = userOpt ? userOpt.getAttribute('data-dept') : '';
          let photo = userOpt ? userOpt.getAttribute('data-photo') : '';
          let badge = document.getElementById('add_badge_name').value || 'Badge';
          let description = document.getElementById('add_description').value || 'Description will appear here...';
          let badgeColor = document.getElementById('add_badge_color').value;
          let bg = document.getElementById('add_bg_gradient').value;
          let border = document.getElementById('add_avatar_border').value;

          // Get selected months for ADD modal
          let selectedMonths = [];
          document.querySelectorAll('#add_months_selector input[type="checkbox"]:checked').forEach(checkbox => {
            selectedMonths.push(checkbox.value);
          });

          // Update basic preview elements
          document.getElementById('add_preview_name').textContent = name || 'Name';
          document.getElementById('add_preview_dept').textContent = dept || 'Department';
          document.getElementById('add_preview_avatar').src = photo ? '../../uploads/profile_photos/' + photo : '';
          document.getElementById('add_preview_badge').innerHTML = `"<i>${badge}</i>"`;
          document.getElementById('add_preview_badge').style.background = badgeColor;
          document.getElementById('add_preview_description').textContent = description;
          document.getElementById('add_preview_card').style.background = bg;

          // Update months preview for ADD modal
          let monthsHtml = '';
          selectedMonths.forEach(month => {
            monthsHtml += `<span class="month-badge">${month}</span>`;
          });
          document.getElementById('add_preview_months').innerHTML = monthsHtml;

          // Update border
          if (border) {
            document.getElementById('add_preview_border').src = getAvatarBorderPathJS(border);
            document.getElementById('add_preview_border').style.display = '';
          } else {
            document.getElementById('add_preview_border').style.display = 'none';
          }
        };

        // Add modal event listeners
        document.getElementById('add_user_id').addEventListener('change', updateAddPreview);
        document.getElementById('add_badge_name').addEventListener('input', updateAddPreview);
        document.getElementById('add_description').addEventListener('input', updateAddPreview);
        document.getElementById('add_badge_color').addEventListener('input', updateAddPreview);
        document.getElementById('add_bg_gradient').addEventListener('input', updateAddPreview);

        // Month checkboxes event listeners for ADD modal
        document.querySelectorAll('#add_months_selector input[type="checkbox"]').forEach(checkbox => {
          checkbox.addEventListener('change', updateAddPreview);
        });

        // Gradient selection for ADD modal
        document.querySelectorAll('#addHofModal .gradient-box').forEach(function (box) {
          box.addEventListener('click', function () {
            document.getElementById('add_bg_gradient').value = this.getAttribute('data-gradient');
            document.querySelectorAll('#addHofModal .gradient-box').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            updateAddPreview();
          });
        });

        // Avatar border selection for ADD modal
        document.querySelectorAll('#addHofModal .avatar-border-thumb').forEach(function (img) {
          img.addEventListener('click', function () {
            document.getElementById('add_avatar_border').value = this.getAttribute('data-border');
            document.querySelectorAll('#addHofModal .avatar-border-thumb').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            updateAddPreview();
          });
        });

        document.getElementById('add_avatar_border').addEventListener('input', updateAddPreview);
        updateAddPreview();

        // --- User Autocomplete for Edit Modal ---
        const editHofUsers = <?php echo json_encode($users); ?>;
        const editHofUserInput = document.getElementById('editHofUserSearchInput');
        const editHofUserId = document.getElementById('editHofUserId');
        const editHofUserSuggestions = document.getElementById('editHofUserSuggestions');

        function renderEditHofUserSuggestions(val) {
          let html = '';
          let filtered = editHofUsers.filter(u =>
            u.name.toLowerCase().includes(val.toLowerCase()) ||
            (u.department && u.department.toLowerCase().includes(val.toLowerCase()))
          );
          filtered.forEach(u => {
            html += `<div class="autocomplete-suggestion" data-id="${u.id}" data-name="${u.name}" data-dept="${u.department || ''}" data-photo="${u.profile_photo || ''}">
          <img src="${u.profile_photo ? '../../uploads/profile_photos/' + u.profile_photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)}" class="autocomplete-avatar">
          <span>${u.name} <small class="text-muted">${u.department || ''}</small></span>
        </div>`;
          });
          editHofUserSuggestions.innerHTML = html || '<div class="autocomplete-suggestion">No user found.</div>';
          editHofUserSuggestions.style.display = html ? 'block' : 'none';
        }

        editHofUserInput.addEventListener('input', function () {
          const val = editHofUserInput.value.trim();
          if (val.length === 0) {
            editHofUserSuggestions.style.display = 'none';
            editHofUserId.value = '';
            document.getElementById('edit_preview_name').textContent = 'Name';
            document.getElementById('edit_preview_dept').textContent = 'Department';
            document.getElementById('edit_preview_avatar').src = '';
            return;
          }
          renderEditHofUserSuggestions(val);
        });

        editHofUserSuggestions.addEventListener('mousedown', function (e) {
          const target = e.target.closest('.autocomplete-suggestion');
          if (target && target.dataset.id) {
            editHofUserInput.value = target.dataset.name;
            editHofUserId.value = target.dataset.id;
            // Update preview
            document.getElementById('edit_preview_name').textContent = target.dataset.name;
            document.getElementById('edit_preview_dept').textContent = target.dataset.dept;
            document.getElementById('edit_preview_avatar').src = target.dataset.photo ? '../../uploads/profile_photos/' + target.dataset.photo : '';
            editHofUserSuggestions.style.display = 'none';
            updateEditPreview();
          }
        });

        editHofUserInput.addEventListener('blur', function () {
          setTimeout(() => { editHofUserSuggestions.style.display = 'none'; }, 150);
        });

        // EDIT PREVIEW UPDATE FUNCTION
        updateEditPreview = function () {
          let name = editHofUserInput.value || '';
          let user = editHofUsers.find(u => u.name === name);
          let dept = user ? user.department : '';
          let photo = user ? user.profile_photo : '';
          let badge = document.getElementById('edit_badge_name').value || 'Badge';
          let description = document.getElementById('edit_description').value || 'Description will appear here...';
          let badgeColor = document.getElementById('edit_badge_color').value;
          let bg = document.getElementById('edit_bg_gradient').value;
          let border = document.getElementById('edit_avatar_border').value;

          // Get selected months for EDIT modal
          let selectedMonths = [];
          document.querySelectorAll('#edit_months_selector input[type="checkbox"]:checked').forEach(checkbox => {
            selectedMonths.push(checkbox.value);
          });

          // Update basic preview elements
          document.getElementById('edit_preview_name').textContent = name || 'Name';
          document.getElementById('edit_preview_dept').textContent = dept || 'Department';
          document.getElementById('edit_preview_avatar').src = photo ? '../../uploads/profile_photos/' + photo : '';
          document.getElementById('edit_preview_badge').innerHTML = `"<i>${badge}</i>"`;
          document.getElementById('edit_preview_badge').style.background = badgeColor;
          document.getElementById('edit_preview_description').textContent = description;
          document.getElementById('edit_preview_card').style.background = bg;

          // Update months preview for EDIT modal
          let monthsHtml = '';
          selectedMonths.forEach(month => {
            monthsHtml += `<span class="month-badge">${month}</span>`;
          });
          document.getElementById('edit_preview_months').innerHTML = monthsHtml;

          // Update border
          if (border) {
            document.getElementById('edit_preview_border').src = getAvatarBorderPathJS(border);
            document.getElementById('edit_preview_border').style.display = '';
          } else {
            document.getElementById('edit_preview_border').style.display = 'none';
          }
        };

        // Edit modal event listeners
        document.getElementById('edit_badge_name').addEventListener('input', updateEditPreview);
        document.getElementById('edit_description').addEventListener('input', updateEditPreview);
        document.getElementById('edit_badge_color').addEventListener('input', updateEditPreview);
        document.getElementById('edit_bg_gradient').addEventListener('input', updateEditPreview);
        document.getElementById('edit_avatar_border').addEventListener('input', updateEditPreview);

        // Month checkboxes event listeners for EDIT modal
        document.querySelectorAll('#edit_months_selector input[type="checkbox"]').forEach(checkbox => {
          checkbox.addEventListener('change', updateEditPreview);
        });

        // Gradient selection for EDIT modal
        document.querySelectorAll('.edit-gradient-box').forEach(function (box) {
          box.addEventListener('click', function () {
            document.getElementById('edit_bg_gradient').value = this.getAttribute('data-gradient');
            document.querySelectorAll('.edit-gradient-box').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            updateEditPreview();
          });
        });

        // Avatar border selection for EDIT modal
        document.querySelectorAll('.edit-avatar-border-thumb').forEach(function (img) {
          img.addEventListener('click', function () {
            document.getElementById('edit_avatar_border').value = this.getAttribute('data-border');
            document.querySelectorAll('.edit-avatar-border-thumb').forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            updateEditPreview();
          });
        });

        // Delete button
        document.getElementById('deleteHofBtn').addEventListener('click', function () {
          if (confirm('Are you sure you want to delete this Hall of Fame entry?')) {
            var hof_id = document.getElementById('edit_hof_id').value;
            var form = document.getElementById('deleteHofForm');
            document.getElementById('delete_hof_id').value = hof_id;
            form.submit();
          }
        });

        updateEditPreview();

        // Upload border modal
        document.querySelectorAll('.openUploadBorderModal').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var uploadModal = new bootstrap.Modal(document.getElementById('uploadBorderModal'));
            uploadModal.show();
          });
        });
      });
    <?php endif; ?>

    // Global function for opening edit modal (only works if user has update permission)
    function openEditModal(cardElement) {
      if (!currentUserPermissions.update) {
        alert('You do not have permission to edit Hall of Fame entries.');
        return;
      }

      var data = JSON.parse(cardElement.getAttribute('data-hof'));
      const editHofUsers = <?php echo json_encode($users); ?>;

      // Set modal fields
      document.getElementById('edit_hof_id').value = data.id;
      document.getElementById('edit_badge_name').value = data.badge_name || '';
      document.getElementById('edit_description').value = data.description || '';
      document.getElementById('edit_badge_color').value = data.badge_color || '#007bff';
      document.getElementById('edit_bg_gradient').value = data.card_bg_color || '';
      document.getElementById('edit_avatar_border').value = data.avatar_border || '';

      // Set user search input and hidden id
      let user = editHofUsers.find(u => u.id == data.user_id);
      if (user) {
        document.getElementById('editHofUserSearchInput').value = user.name;
        document.getElementById('editHofUserId').value = user.id;
      } else {
        document.getElementById('editHofUserSearchInput').value = '';
        document.getElementById('editHofUserId').value = '';
      }

      // Set month checkboxes - CLEAR ALL FIRST
      document.querySelectorAll('#edit_months_selector input[type="checkbox"]').forEach(checkbox => {
        checkbox.checked = false;
      });

      // Then set the selected months - handle full month names
      if (data.month_badges && Array.isArray(data.month_badges)) {
        data.month_badges.forEach(month => {
          // Try to find checkbox by exact month name
          let checkbox = document.querySelector(`#edit_month_${month}`);
          if (checkbox) {
            checkbox.checked = true;
          }
        });
      }

      // Highlight selected gradient
      document.querySelectorAll('.edit-gradient-box').forEach(b => {
        b.classList.remove('selected');
        if (b.getAttribute('data-gradient') == data.card_bg_color) {
          b.classList.add('selected');
        }
      });

      // Highlight selected border
      document.querySelectorAll('.edit-avatar-border-thumb').forEach(b => {
        b.classList.remove('selected');
        if (b.getAttribute('data-border') == data.avatar_border) {
          b.classList.add('selected');
        }
      });

      // Update preview with current data
      updateEditPreview();

      // Hide any open modals before showing edit modal
      document.querySelectorAll('.modal.show').forEach(function (modalEl) {
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
          modalInstance.hide();
        }
      });

      // Show edit modal
      var modal = new bootstrap.Modal(document.getElementById('editHofModal'));
      modal.show();
    }

    // Helper function to convert month name to abbreviation (if needed)
    function getMonthAbbreviation(monthName) {
      const monthMap = {
        'January': 'Jan', 'February': 'Feb', 'March': 'Mar', 'April': 'Apr',
        'May': 'May', 'June': 'Jun', 'July': 'Jul', 'August': 'Aug',
        'September': 'Sep', 'October': 'Oct', 'November': 'Nov', 'December': 'Dec'
      };
      return monthMap[monthName] || monthName;
    }

    // Success/Error message handling (if you have URL parameters)
    document.addEventListener('DOMContentLoaded', function () {
      const urlParams = new URLSearchParams(window.location.search);
      const success = urlParams.get('success');
      const error = urlParams.get('error');

      if (success) {
        let message = '';
        switch (success) {
          case 'added': message = 'Hall of Fame entry added successfully!'; break;
          case 'edited': message = 'Hall of Fame entry updated successfully!'; break;
          case 'deleted': message = 'Hall of Fame entry deleted successfully!'; break;
          case 'border_uploaded': message = 'Avatar border uploaded successfully!'; break;
          default: message = 'Operation completed successfully!';
        }
        // You can use your preferred notification system here
        console.log(message);
      }

      if (error) {
        let message = '';
        switch (error) {
          case 'upload_failed': message = 'Failed to upload border image.'; break;
          case 'invalid_file': message = 'Invalid file format. Please upload a PNG image.'; break;
          default: message = 'An error occurred.';
        }
        // You can use your preferred notification system here
        console.error(message);
      }
    });
  </script>
  </body>

</html>