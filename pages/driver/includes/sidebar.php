<?php
require_once 'theme-config.php';
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch the logged-in driver's profile photo
$profile_photo = '../../../media/assetlogo.jpg'; // default
if (isset($_SESSION['driver_id'])) {
    require_once '../../../config/db_connect.php';
    $stmt = $conn->prepare('SELECT profile_photo FROM tbluser WHERE id = ?');
    $stmt->execute([$_SESSION['driver_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!empty($row['profile_photo'])) {
        $profile_photo = '../../../' . htmlspecialchars($row['profile_photo']);
    }
    // Get unread rate confirmation notifications count
    $notification_count = 0;
    try {
        $notif_stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM rate_confirmation_notifications 
            WHERE driver_id = ? AND is_read = 0
        ");
        $notif_stmt->execute([$_SESSION['driver_id']]);
        $notif_result = $notif_stmt->fetch(PDO::FETCH_ASSOC);
        $notification_count = intval($notif_result['count']);
    } catch (PDOException $e) {
        // Silently handle error, notification count will remain 0
    }
}
?>
<div class="sidebar" style="height: 100vh; max-height: 100vh; overflow-y: auto; position: fixed; top: 0; left: 0; z-index: 1000; font-size: 0.95rem;">
    <div class="sidebar-header">
        <div class="welcome-message">
            <div class="logo-circle profile-photo-wrapper">
                <img src="<?php echo $profile_photo; ?>" alt="Profile Photo" class="logo-img" id="profilePhotoDisplay" />
                <label for="profilePhotoInput" class="edit-photo-label" title="Change photo">
                    <i class="fas fa-pencil-alt"></i>
                </label>
                <form id="profilePhotoForm" enctype="multipart/form-data" method="POST" action="upload_profile_photo.php" style="display:none;">
                    <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" onchange="document.getElementById('profilePhotoForm').submit();">
                </form>
            </div>
            <div class="sidebar-logo-text">Asset Transport - Driver</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php">
                    <div class="icon-wrapper"><i class="fas fa-tachometer-alt"></i></div>
                    <span>Dashboard</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'tolls.php' ? 'active' : ''; ?>">
                <a href="tolls.php">
                    <div class="icon-wrapper"><i class="fas fa-road"></i></div>
                    <span>Tolls</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'fuel.php' ? 'active' : ''; ?>">
                <a href="fuel.php">
                    <div class="icon-wrapper">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <span>Fuel Management</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'payroll.php' ? 'active' : ''; ?>">
                <a href="payroll.php">
                    <div class="icon-wrapper"><i class="fas fa-money-bill-wave"></i></div>
                    <span>Payroll Management</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'rate_confirmation.php' ? 'active' : ''; ?>">
                <a href="rate_confirmation.php">
                    <div class="icon-wrapper">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <?php if ($notification_count > 0): ?>
                            <div class="notification-badge"><?php echo $notification_count; ?></div>
                        <?php endif; ?>
                    </div>
                    <span>Loads</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li>
                <a href="loan_request.php" class="<?php echo $current_page == 'loan_request.php' ? 'active' : ''; ?>">
                    <div class="icon-wrapper">
                        <i class="fas fa-hand-holding-usd"></i></div>
                    <span>Loans Request</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li>
                <a href="lease_purchase_payment.php" class="<?php echo $current_page == 'lease_purchase_payment.php' ? 'active' : ''; ?>">
                    <div class="icon-wrapper"><i class="fas fa-file-invoice-dollar"></i></div>
                    <span>Lease Purchase</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
                <li class="<?php echo $current_page == 'my_expense.php' ? 'active' : ''; ?>">
                <a href="my_expense.php">
                    <div class="icon-wrapper"><i class="fas fa-receipt"></i></div>
                    <span>My Expense</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'hall_of_fame.php' ? 'active' : ''; ?>">
                <a href="hall_of_fame.php">
                    <div class="icon-wrapper"><i class="fas fa-trophy"></i></div>
                    <span>Hall of Fame</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'profile.php' ?'active' : '';?>">
                
                <a href="profile.php">
                    <div class="icon-wrapper"><i class="fas fa-id-card"></i></div>
                    <span>Driver Profile</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li class="<?php echo $current_page == 'maintenance.php' ?'active' : '';?>">
            
                <a href="maintenance.php">
                    <div class="icon-wrapper"><i class="fas fa-gavel"></i></div>
                    <span>Maintenance</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
        
            <li class="<?php echo $current_page == 'violations.php' ?'active' : '';?>">
                      <a href="violations.php">
                    <div class="icon-wrapper"><i class="fas fa-tools"></i></div>
                    <span>Violation</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
       <li class="<?php echo $current_page == 'messages.php' ? 'active' : ''; ?>">
                <a href="messages.php">
                    <div class="icon-wrapper">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <span>Messages</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
            <li>
                <a href="../../../logout.php">
                    <div class="icon-wrapper"><i class="fas fa-sign-out-alt"></i></div>
                    <span>Logout</span>
                    <div class="hover-effect"></div>
                </a>
            </li>
        </ul>
    </nav>

    <div class="theme-switcher">
        <h4>Sidebar Theme</h4>
        <form method="POST" class="theme-form">
            <select name="sidebar_theme" onchange="this.form.submit()">
                <?php foreach (
                    $themes['sidebar'] as $key => $theme): ?>
                    <option value="<?php echo $key; ?>" <?php echo $_SESSION['sidebar_theme'] === $key ? 'selected' : ''; ?>>
                        <?php echo $theme['name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="change_theme" value="1">
        </form>
    </div>
    <!-- Bottom spacing for scroll -->
    <div style="height: 2rem;"></div>
</div>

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
            <div style="color: #666; font-size: 1rem; margin-bottom: 18px;">This is a placeholder while we’re hard at work building out all the core features from Admin, Accounting, Dispatch, Safety and more.</div>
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
</script>

<style>
    /* Theme variables for sidebar */
    .sidebar {
        <?php echo generateThemeCSS($current_sidebar_theme, ''); ?>
    }

    /* Rest of the existing sidebar styles */
    .sidebar {
        width: 280px;
        height: 100vh;
        background: linear-gradient(135deg, var(--dark-bg) 0%, #1a1a3a 100%);
        color: #fff;
        position: fixed;
        left: 0;
        top: 0;
        padding: 1.5rem;
        backdrop-filter: blur(10px);
        border-right: 1px solid var(--glass-border);
        box-shadow: 0 0 20px rgba(0, 243, 255, 0.1);
        transition: all 0.3s ease;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .sidebar::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--neon-blue), transparent);
    }

    /* Custom Scrollbar Styles */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 8px;
        margin: 8px 0;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.3s ease;
    }

    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.2);
        box-shadow: 0 0 8px rgba(255, 255, 255, 0.1);
    }

    .sidebar::-webkit-scrollbar-corner {
        background: transparent;
    }

    /* Firefox Scrollbar */
    .sidebar {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.1) rgba(255, 255, 255, 0.03);
    }

    .sidebar-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding-bottom: 2rem;
        border-bottom: 1px solid var(--glass-border);
        position: relative;
        justify-content: center;
    }

    .welcome-message h4 {
        font-size: 1.5rem;
        font-weight: 600;
        margin: 0;
        color: #fff;
    }

    .logo-container {
        position: relative;
        width: 45px;
        height: 45px;
    }

    .logo {
        width: 100%;
        height: 100%;
        object-fit: contain;
        position: relative;
        z-index: 2;
    }

    .logo-glow {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100%;
        height: 100%;
        background: var(--neon-blue);
        filter: blur(15px);
        opacity: 0.3;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }

    .sidebar-header h3 {
        font-size: 1.3rem;
        font-weight: 600;
        margin: 0;
        background: linear-gradient(90deg, #fff, var(--neon-blue));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .sidebar-nav ul {
        list-style: none;
        padding: 0;
        margin: 2rem 0;
    }

    .sidebar-nav li {
        margin-bottom: 0.8rem;
        position: relative;
    }

    .sidebar-nav a {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem 1.2rem;
        color: #e2e8f0;
        text-decoration: none;
        border-radius: 12px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
    }

    .icon-wrapper {
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .icon-wrapper i {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
        font-size: 1.2rem !important;
        color: #e2e8f0 !important;
        display: inline-block !important;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .icon-wrapper {
        position: relative;
    }

    .notification-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ff4757;
        color: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        font-weight: bold;
        animation: pulse-notification 2s infinite;
        z-index: 10;
    }

    @keyframes pulse-notification {
        0% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(255, 71, 87, 0.7);
        }
        70% {
            transform: scale(1.1);
            box-shadow: 0 0 0 10px rgba(255, 71, 87, 0);
        }
        100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(255, 71, 87, 0);
        }
    }

    .sidebar-nav a:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: translateX(5px);
    }

    .sidebar-nav a:hover .icon-wrapper {
        background: var(--neon-blue);
        color: var(--dark-bg);
        box-shadow: 0 0 15px var(--neon-blue);
    }

    .sidebar-nav li.active a {
        background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
        border-color: var(--neon-blue);
    }

    .sidebar-nav li.active .icon-wrapper {
        background: var(--neon-blue);
        color: var(--dark-bg);
        box-shadow: 0 0 15px var(--neon-blue);
    }

    .hover-effect {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transform: translateX(-100%);
        transition: transform 0.5s ease;
    }

    .sidebar-nav a:hover .hover-effect {
        transform: translateX(100%);
    }

    @keyframes pulse {
        0% {
            opacity: 0.3;
            transform: translate(-50%, -50%) scale(1);
        }

        50% {
            opacity: 0.5;
            transform: translate(-50%, -50%) scale(1.1);
        }

        100% {
            opacity: 0.3;
            transform: translate(-50%, -50%) scale(1);
        }
    }

    /* Notifications section styles */
    .notifications-section {
        margin: 1rem 0;
        padding: 1rem;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 12px;
        border: 1px solid var(--glass-border);
    }

    .notifications-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .notifications-header h4 {
        color: #fff;
        font-size: 0.9rem;
        margin: 0;
        opacity: 0.8;
    }

    .refresh-notifications {
        background: none;
        border: none;
        color: var(--neon-blue);
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 50%;
        transition: all 0.3s ease;
    }

    .refresh-notifications:hover {
        background: rgba(0, 243, 255, 0.1);
        transform: rotate(180deg);
    }

    .notifications-container {
        max-height: 200px;
        overflow-y: auto;
    }

    /* Custom Scrollbar for Notifications Container */
    .notifications-container::-webkit-scrollbar {
        width: 4px;
    }

    .notifications-container::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.02);
        border-radius: 6px;
        margin: 4px 0;
    }

    .notifications-container::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.08);
        border-radius: 6px;
        border: 1px solid rgba(255, 255, 255, 0.03);
        transition: all 0.3s ease;
    }

    .notifications-container::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.15);
        box-shadow: 0 0 6px rgba(255, 255, 255, 0.08);
    }

    .notifications-container::-webkit-scrollbar-corner {
        background: transparent;
    }

    /* Firefox Scrollbar for Notifications */
    .notifications-container {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.08) rgba(255, 255, 255, 0.02);
    }

    .notification-item {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 8px;
        padding: 0.8rem;
        margin-bottom: 0.5rem;
        border-left: 3px solid var(--neon-blue);
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .notification-item:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: translateX(5px);
    }

    .notification-item.read {
        opacity: 0.6;
        border-left-color: #666;
    }

    .notification-title {
        color: #fff;
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 0.3rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .notification-message {
        color: #a0aec0;
        font-size: 0.75rem;
        margin-bottom: 0.3rem;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .notification-meta {
        color: #a0aec0;
        font-size: 0.7rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .notification-time {
        color: var(--neon-blue);
    }

    .no-notifications {
        text-align: center;
        color: #a0aec0;
        font-size: 0.8rem;
        padding: 1rem;
    }

    /* Theme switcher styles */
    .theme-switcher {
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px solid var(--glass-border);
    }

    .theme-switcher h4 {
        color: #fff;
        font-size: 0.9rem;
        margin-bottom: 0.8rem;
        opacity: 0.8;
    }

    .theme-form select {
        width: 100%;
        padding: 0.8rem;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 8px;
        color: #fff;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .theme-form select:hover {
        border-color: var(--neon-primary);
    }

    .theme-form select:focus {
        outline: none;
        border-color: var(--neon-primary);
        box-shadow: 0 0 0 2px rgba(0, 243, 255, 0.2);
    }

    .theme-form select option {
        background: var(--dark-bg);
        color: #fff;
        padding: 0.8rem;
    }

    @media (max-width: 768px) {
        .sidebar {
            width: 80px;
            padding: 1rem 0.5rem;
            overflow-y: auto;
        }

        .sidebar-header h3,
        .sidebar-nav span {
            display: none;
        }

        .sidebar-nav a {
            justify-content: center;
            padding: 1rem;
        }

        .icon-wrapper {
            margin: 0;
        }

        .sidebar-nav a:hover {
            transform: translateY(-5px);
        }

        .theme-switcher {
            display: none;
        }

        .notifications-section {
            display: none;
        }

        /* Mobile scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 3px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.02);
            border-radius: 4px;
            margin: 4px 0;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.03);
        }
    }

    .logo-circle {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        box-shadow: 0 0 8px rgba(0, 0, 0, 0.10);
        margin: 0 auto;
    }

    .logo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .sidebar.d-flex-center {
        justify-content: center;
    }

    .sidebar-logo-text {
        text-align: center;
        margin-top: 1rem;
        font-size: 1.1rem;
        font-weight: 600;
        color: #fff;
        letter-spacing: 0.5px;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.12);
    }

    .profile-photo-wrapper {
        position: relative;
    }

    .edit-photo-label {
        position: absolute;
        bottom: 8px;
        right: 8px;
        background: rgba(0, 0, 0, 0.7);
        color: #fff;
        border-radius: 50%;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transition: opacity 0.2s;
        z-index: 3;
        font-size: 1.1rem;
    }

    .profile-photo-wrapper:hover .edit-photo-label {
        opacity: 1;
    }

    #profilePhotoInput {
        display: none;
    }

    .sidebar-branding {
        margin-top: auto;
        text-align: center;
        padding: 1.5rem 0 0.5rem 0;
    }

    .sidebar-assetlogo {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        opacity: 0.85;
        transition: opacity 0.2s;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .sidebar-assetlogo:hover {
        opacity: 1;
    }

    .sidebar.d-flex-center {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow-y: auto !important;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1000;
        font-size: 0.95rem;
    }
    .sidebar .sidebar-header, .sidebar .sidebar-logo-text {
        font-size: 1rem;
        padding: 0.5rem 0;
    }
    .sidebar .sidebar-nav ul li a {
        padding: 0.4rem 0.7rem;
        font-size: 0.95rem;
    }
    .sidebar .icon-wrapper i {
        font-size: 1rem;
    }
    .sidebar .sidebar-branding img {
        max-width: 80px;
        height: auto;
    }
</style>