<?php
	// Include theme helper for dynamic theming
	include __DIR__ . '/theme_helper.php';
	
	$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
	function it_nav_active(string $target): string {
		global $currentPage;
		return $currentPage === $target
			? 'theme-primary-bg theme-primary-text border theme-primary-border'
			: 'theme-sidebar-item';
	}
	
	// Get company logo and name
	$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'it_logo_url' LIMIT 1");
	$stmt->execute();
	$logo = $stmt->fetchColumn();
	$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'company_name' LIMIT 1");
	$stmt->execute();
	$company_name = $stmt->fetchColumn();
	if (!$company_name) {
		$company_name = 'Asset Transport';
	}
	// Construct proper logo path
	$profile_bg = $logo ? '../../' . $logo : '../../media/assetlogo-removebg-preview.png';
?>
<aside class="w-64 hidden md:flex flex-col bg-white border-r border-slate-200/60 shadow-sm">
	<!-- Company Banner -->
	<div class="company-banner relative" style="background: url('<?php echo $profile_bg; ?>') center center/cover no-repeat; min-height: 160px; border-radius: 1.2rem 1.2rem 0 0;">
		<div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(30,40,50,0.55);border-radius:1.2rem 1.2rem 0 0;z-index:1;"></div>
	</div>

	<!-- Profile Photo Section - Separate from banner -->
	<div class="profile-section relative" style="margin-top: -50px; margin-bottom: 10px;">
		<div id="profile-photo-wrapper" style="background-image: url('<?php echo $profile_bg; ?>'); background-size: cover; background-position: center; background-repeat: no-repeat;"></div>
	</div>

	<!-- Profile Info -->
	<div id="profile-info-wrapper" class="text-center mb-8" style="width:100%;">
		<div id="profile-name" class="fw-bold">&nbsp;</div>
		<div id="profile-email">&nbsp;</div>
	</div>

	<!-- Nav groups -->
	<nav class="flex-1 overflow-y-auto px-4">
		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">System Management</div>
		<ul class="mb-4 space-y-1">
			<li><a href="dashboard.php" <?php echo $currentPage==='dashboard.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('dashboard.php'); ?>"><span class="text-[15px]">🏠</span><span>Dashboard</span></a></li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">Communication</div>
		<ul class="mb-4 space-y-1">
			<li><a href="announcement.php" <?php echo $currentPage==='announcement.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('announcement.php'); ?>"><span>📣</span><span>Announcement</span></a></li>
			<li><a href="messages.php" <?php echo $currentPage==='messages.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('messages.php'); ?>"><span>💬</span><span>Conversations</span></a></li>
			<li><a href="feedback.php" <?php echo $currentPage==='feedback.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('feedback.php'); ?>"><span>📝</span><span>Feedback</span></a></li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">Schedule</div>
		<ul class="mb-4 space-y-1">
			<li><a href="schedule.php" <?php echo $currentPage==='schedule.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('schedule.php'); ?>"><span>📅</span><span>Calendars</span></a></li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">Task Management</div>
		<ul class="mb-4 space-y-1">
			<li><a href="to.do.list.php" <?php echo $currentPage==='to.do.list.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('to.do.list.php'); ?>"><span>📋</span><span>To Do List</span></a></li>
			<li><a href="complete_task.php" <?php echo $currentPage==='complete_task.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('complete_task.php'); ?>"><span>✅</span><span>Complete Task</span></a></li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">File Manager</div>
		<ul class="mb-4 space-y-1">
			<li>
				<button class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition hover:bg-emerald-100/50" onclick="toggleFileManager()">
					<div class="flex items-center gap-2">
						<span>📁</span>
						<span>File Manager</span>
					</div>
					<span id="fileManagerArrow" class="text-emerald-600">▼</span>
				</button>
				<div id="fileManagerSubmenu" class="ml-4 mt-1 space-y-1" style="display: none;">
					<a href="file_manager.view.php" class="flex items-center gap-2 px-3 py-2 rounded-lg transition hover:bg-emerald-100/50">
						<span>📂</span>
						<span>Files</span>
					</a>
					<a href="retrieval.view.php" class="flex items-center gap-2 px-3 py-2 rounded-lg transition hover:bg-emerald-100/50">
						<span>⬇️</span>
						<span>Retrieval</span>
					</a>
				</div>
			</li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">Others</div>
		<ul class="mb-4 space-y-1">
			<li><a href="hall_of_fame.view.php" <?php echo $currentPage==='hall_of_fame.view.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('hall_of_fame.view.php'); ?>"><span>🏆</span><span>Hall of Fame</span></a></li>
			<li><a href="notes.php" <?php echo in_array($currentPage, ['notes.php'])?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo in_array($currentPage, ['notes.php','reminders.php']) ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : 'hover:bg-emerald-100/50'; ?>"><span>🗒️</span><span>Notes & Reminders</span></a></li>
		</ul>

		<div class="text-slate-400 text-[11px] uppercase tracking-wide px-2 mb-2">Account</div>
		<ul class="mb-4 space-y-1">
			<li><a href="account_settings.view.php" <?php echo $currentPage==='account_settings.view.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('account_settings.view.php'); ?>"><span>👤</span><span>My Profile</span></a></li>
			<li><a href="settings.php" <?php echo $currentPage==='settings.php'?'aria-current="page"':''; ?> class="flex items-center gap-2 px-3 py-2 rounded-lg transition <?php echo it_nav_active('settings.php'); ?>"><span>⚙️</span><span>Settings</span></a></li>
			<li><a href="../sign-in.php" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-emerald-100/50 transition"><span>🚪</span><span>Logout</span></a></li>
		</ul>


	</nav>

	<div class="pt-2 text-xs text-slate-400 px-4">© <?php echo date('Y'); ?> Asset Transport Group</div>
</aside>

<?php
// Get current IT user's profile information directly from database (same as account_settings.view.php)
$currentUserId = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
$currentUserType = strtolower($_SESSION['user_type'] ?? '');

function getCurrentAccountForSidebar(PDO $conn, int $id, string $userType): ?array {
    // First, try tbluser by id (no strict user_type filter to be tolerant)
    $stmt = $conn->prepare("SELECT id, name, email, profile_photo, LOWER(user_type) AS user_type, 'tbluser' AS source FROM tbluser WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) { return $row; }

    // Fallback to tbladmin (some IT users may be stored there depending on provisioning)
    $stmt = $conn->prepare("SELECT id, name, email, profile_photo, 'admin' AS user_type, 'tbladmin' AS source FROM tbladmin WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) { return $row; }

    return null;
}

$sidebarAccount = getCurrentAccountForSidebar($conn, $currentUserId, $currentUserType);
if (!$sidebarAccount) {
    $sidebarAccount = ['id' => $currentUserId, 'name' => 'IT User', 'email' => '', 'profile_photo' => '', 'source' => 'unknown'];
}

// Resolve profile image path
$sidebarProfileImg = '';
if (!empty($sidebarAccount['profile_photo'])) {
    $sidebarProfileImg = $sidebarAccount['profile_photo'];
} else if (!empty($sidebarAccount['name'])) {
   $sidebarProfileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($sidebarAccount['name']);
} else {
   $sidebarProfileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=IT';
}
?>

<script>
	// Load profile when page loads
	document.addEventListener('DOMContentLoaded', function() {
		const wrapper = document.getElementById('profile-photo-wrapper');
		const profileName = document.getElementById('profile-name');
		const profileEmail = document.getElementById('profile-email');
		
		// Set profile info from PHP (same data source as account_settings.view.php)
		const userName = '<?php echo addslashes($sidebarAccount['name'] ?? 'IT User'); ?>';
		const userEmail = '<?php echo addslashes($sidebarAccount['email'] ?? ''); ?>';
		const userPhoto = '<?php echo addslashes($sidebarAccount['profile_photo'] ?? ''); ?>';
		
		// Update profile info
		profileName.textContent = userName;
		profileEmail.textContent = userEmail;
		
		// Set profile photo with circular ring styling to match profile avatar
		const src = (userPhoto && userPhoto.includes('uploads/')) ? userPhoto : '<?php echo addslashes($sidebarProfileImg); ?>';
		wrapper.innerHTML = `
			<div class="ring-wrapper">
				<span class="ring ring-1"></span>
				<span class="ring ring-2"></span>
				<span class="ring ring-3"></span>
				<div class="profile-photo-background"></div>
				<img src="${src}" alt="Profile Photo" class="profile-photo-img"/>
			</div>
		`;
	});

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

<style>
	#profile-photo-wrapper {
		position: relative;
		left: 50%;
		transform: translateX(-50%);
		width: 100px;
		height: 100px;
		background: #fff;
		border-radius: 50%;
		border: 3px solid #fff;
		box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
		display: flex;
		align-items: center;
		justify-content: center;
		z-index: 10;
	}

	.profile-photo-img {
		width: 68px;
		height: 68px;
		object-fit: cover;
		border-radius: 50%;
		border: 3px solid #fff;
		display: block;
		position: relative;
		z-index: 3;
		opacity: 1;
		background: #fff;
	}

	.profile-photo-background {
		position: absolute;
		width: 68px;
		height: 68px;
		border-radius: 50%;
		background-image: url('<?php echo $profile_bg; ?>');
		background-size: cover;
		background-position: center;
		background-repeat: no-repeat;
		z-index: 1;
		top: 50%;
		left: 50%;
		transform: translate(-50%, -50%);
		border: 3px solid #fff;
	}

	/* Ring styling to emulate layered circular glow (matches screenshot) */
	.ring-wrapper { position: relative; width: 100px; height: 100px; display:flex; align-items:center; justify-content:center; }
	.ring { position: absolute; border-radius: 50%; pointer-events: none; border-style: solid; }
	.ring-1 { width: 100px; height: 100px; border-width: 6px; border-color: rgba(59,130,246,0.35); }
	.ring-2 { width: 86px; height: 86px; border-width: 6px; border-color: rgba(59,130,246,0.25); }
	.ring-3 { width: 72px; height: 72px; border-width: 6px; border-color: rgba(59,130,246,0.15); }

	.profile-photo-placeholder {
		width: 100px;
		height: 100px;
		border-radius: 50%;
		background: #f8f9fa;
		color: #6c757d;
	}



	#profile-info-wrapper {
		margin-bottom: 10px;
		margin-top: 5px;
		text-align: center;
		width: 100%;
		position: relative;
		z-index: 2;
		padding-top: 5px;
	}

	#profile-name {
		font-weight: bold;
		font-size: 1rem;
		color: #000;
		text-align: center;
		word-break: break-all;
	}

	#profile-email {
		font-size: 0.8rem;
		color: #575656FF;
		text-align: center;
		word-break: break-all;
	}

	.company-banner {
		position: relative;
		overflow: hidden;
	}
</style>


