<?php
$current_page = basename($_SERVER['SCRIPT_NAME']);

// Fetch current dispatch user info
$user_name = '';
$user_email = '';
$profile_photo = '';
$profile_bg = '../../media/assetlogo-removebg-preview.png';

// Try to get user info from session
$user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;

if ($user_id) {
    // Use $conn from global scope if available
    if (!isset($conn)) {
        require_once __DIR__ . '/../../../config/db_connect.php';
    }
    
    // Try to get user from tbladmin first (for dispatch users)
    $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbladmin WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If not found in tbladmin, try tbluser
    if (!$user) {
        $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbluser WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    if ($user) {
        $user_name = $user['name'];
        $user_email = $user['email'];
        $profile_photo = $user['profile_photo'];
    }
}
if (!$profile_photo) {
    $profile_photo = 'https://ui-avatars.com/api/?name=' . urlencode($user_name ?: 'User');
} else {
    $profile_photo = '../../uploads/profile_photos/' . $profile_photo;
}
// Remove quote rendering from sidebar, but keep user/profile logic
// Move quote-fetching logic to a new include file
?>
<nav class="col-md-2 d-none d-md-block sidebar">
    <div style="position:relative; background: url('<?php echo $profile_bg; ?>') center center/cover no-repeat; min-height: 140px; border-radius: 1.2rem 1.2rem 0 0; margin-bottom: 2.5rem;">
        <div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(30,40,50,0.55);border-radius:1.2rem 1.2rem 0 0;z-index:1;"></div>
        <div style="position:absolute;left:50%;bottom:-40px;transform:translateX(-50%);width:80px;height:80px;background:#fff;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.10);display:flex;align-items:center;justify-content:center;z-index:2;">
            <img src="<?php echo $profile_photo; ?>" alt="Profile Photo" style="width:80px;height:80px;object-fit:cover;border-radius:50%;display:block;">
        </div>
    </div>
    <div class="text-center mb-4" style="margin-top:48px;">
        <div class="fw-bold" style="font-size:1rem;color:#FFFFFF;"> <?php echo htmlspecialchars($user_name); ?> </div>
        <div style="font-size:0.8rem;color:#FFFFFF;"> <?php echo htmlspecialchars($user_email); ?> </div>
    </div>
    <div class="sidebar-title mb-4"><i class="fas fa-truck-moving me-2"></i>Asset Corp</div>
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "dashboard.php") echo " active"; ?>" href="dashboard.php"><i class="fas fa-chart-line me-2"></i>Dashboard</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "notes.php") echo " active"; ?>" href="notes.php"><i class="fas fa-sticky-note me-2"></i>Notes and Reminders</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "to.do.list.php") echo " active"; ?>" href="to.do.list.php"><i class="fas fa-list-check me-2"></i>To Do List</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "complete_task.php") echo " active"; ?>" href="complete_task.php"><i class="fas fa-check-circle me-2"></i>Complete Task</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "management.php") echo " active"; ?>" href="management.php"><i class="fas fa-tasks me-2"></i>Dispatch Management</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "rate_confirmation.php") echo " active"; ?>" href="rate_confirmation.php"><i class="fas fa-file-invoice-dollar me-2"></i>Rate Confirmation</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "driver_equipment.php") echo " active"; ?>" href="driver_equipment.php"><i class="fas fa-users me-2"></i>Driver | Equipment</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "account_profile.php") echo " active"; ?>" href="account_profile.php"><i class="fas fa-user-cog me-2"></i>Account Profile Setting</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "dispatcher_pay.php") echo " active"; ?>" href="dispatcher_pay.php"><i class="fas fa-money-bill-wave me-2"></i>Dispatcher Pay</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "announcement.php") echo " active"; ?>" href="announcement.php"><i class="fas fa-bullhorn me-2"></i>Announcements</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "schedule.php") echo " active"; ?>" href="schedule.php"><i class="fas fa-calendar-alt me-2"></i>My Schedule</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "brokerage.php") echo " active"; ?>" href="brokerage.php"><i class="fas fa-handshake me-2"></i>Brokerage</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="showUnderConstruction()"><i class="fas fa-tablet-alt me-2"></i>ELD</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="showUnderConstruction()"><i class="fas fa-truck me-2"></i>Load Board</a></li>
        <li class="nav-item"><a class="nav-link<?php if ($current_page == "hall_of_fame.view.php") echo " active"; ?>" href="hall_of_fame.view.php"><i class="fas fa-trophy me-2"></i>Hall of Fame</a></li>
        
        <!-- File Manager Section -->
        <li class="nav-item">
            <button class="nav-link w-100 text-start border-0 bg-transparent d-flex align-items-center justify-content-between" onclick="toggleFileManager()">
                <div class="d-flex align-items-center">
                    <i class="fas fa-folder me-2"></i>
                    <span>File Manager</span>
                </div>
                <span id="fileManagerArrow" class="text-primary"><?php echo (in_array($current_page, ['file_manager.view.php', 'retrieval.view.php', 'folder.view.php'])) ? '▲' : '▼'; ?></span>
            </button>
            <div id="fileManagerSubmenu" class="ms-3 mt-1" style="display: <?php echo (in_array($current_page, ['file_manager.view.php', 'retrieval.view.php', 'folder.view.php'])) ? 'block' : 'none'; ?>;">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link py-1<?php if ($current_page == "file_manager.view.php") echo " active"; ?>" href="file_manager.view.php">
                            <i class="fas fa-folder-open me-2"></i>Files
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1<?php if ($current_page == "retrieval.view.php") echo " active"; ?>" href="retrieval.view.php">
                            <i class="fas fa-download me-2"></i>Retrieval
                        </a>
                    </li>
                </ul>
            </div>
        </li>
        
        <li class="nav-item">
            <a class="nav-link<?php if ($current_page == "messages.php") echo " active"; ?>" href="messages.php">
                <i class="fas fa-envelope me-2"></i>Messages
                <?php
                // Get unread message count for badge
                if (isset($_SESSION['admin_id'])) {
                    $current_user_id = $_SESSION['admin_id'];
                    $current_user_type = $_SESSION['user_type'] ?? 'dispatch';
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM tblmessages WHERE receiver_id = ? AND receiver_type = ? AND seen = 0");
                    $stmt->execute([$current_user_id, $current_user_type]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    $unread_count = $result['count'];
                    if ($unread_count > 0) {
                        echo '<span class="badge bg-danger ms-auto">' . $unread_count . '</span>';
                    }
                }
                ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?php if ($current_page == "feedback.php") echo " active"; ?>" href="feedback.php">
                <i class="fas fa-comment-dots me-2"></i>Feedback Center
            </a>
            </li>
        <li class="nav-item"><a class="nav-link text-danger" href="../sign-in.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
    </ul>
</nav>

<script>
    function showUnderConstruction() {
        // Create and show the under construction modal
        const modal = document.createElement('div');
        modal.id = 'underConstructionModal';
        modal.style.cssText = 'display: flex; align-items: center; justify-content: center; position: fixed; z-index: 9999; left: 0; top: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.15);';

        modal.innerHTML = `
        <div style="background: #fff; border-radius: 18px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); padding: 36px 32px 24px 32px; max-width: 520px; width: 90vw; text-align: center; position: relative;">
            <span style="font-size: 2.5rem; display: block; margin-bottom: 10px;">🚧</span>
            <span style="font-size: 2.2rem; font-weight: 700; color: #2152ff;">Asset Transport System</span>
            <div style="margin: 18px 0 8px 0; font-size: 1.2rem; color: #444;">Hi, Asset!<span style="font-size: 1.3rem;">👋</span></div>
            <div style="color: #666; font-size: 1rem; margin-bottom: 18px;">This is a placeholder while we're hard at work building out all the core features from Admin, Accounting, Dispatch, Safety and more.</div>
            <div style="color: #b71c1c; font-weight: 600; margin-bottom: 18px;">System is under construction — This Feature & its data will appear here when modules are ready.</div>
            <button onclick="closeUnderConstruction()" style="margin-top: 10px; padding: 8px 28px; background: #2152ff; color: #fff; border: none; border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer;">OK</button>
            <div style="margin-top: 18px; color: #888; font-size: 0.95rem;">© 2025 Asset Transport</div>
        </div>
    `;

        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
    }

    function closeUnderConstruction() {
        const modal = document.getElementById('underConstructionModal');
        if (modal) {
            modal.remove();
            document.body.style.overflow = '';
        }
    }

    // Toggle File Manager submenu
    function toggleFileManager() {
        const submenu = document.getElementById('fileManagerSubmenu');
        const arrow = document.getElementById('fileManagerArrow');
        
        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
            arrow.textContent = '▲';
        } else {
            submenu.style.display = 'none';
            arrow.textContent = '▼';
        }
    }
</script>