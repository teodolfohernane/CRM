<?php
// IT shared topbar. Expects session to be started. Optionally uses $conn if available.
if (session_status() === PHP_SESSION_NONE) { @session_start(); }

$__itDisplayName = isset($_SESSION['admin_name']) ? (string)$_SESSION['admin_name'] : 'User';
$__itProfileImg = '';

try {
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
    if ($uid > 0 && isset($conn) && $conn instanceof PDO) {
        $s = $conn->prepare('SELECT name, profile_photo FROM tbluser WHERE id = ?');
        $s->execute([$uid]);
        if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['name'])) { $__itDisplayName = (string)$r['name']; }
            $photo = (string)($r['profile_photo'] ?? '');
            if ($photo !== '') {
                $__itProfileImg = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
            }
        }
    }
} catch (Throwable $e) { /* ignore */ }

if ($__itProfileImg === '') {
    $__itProfileImg = 'https://ui-avatars.com/api/?background=E2F7E1&color=2E7D32&name=' . urlencode($__itDisplayName);
}
$__itNotificationCount = 3; // adjust or populate from DB if available
?>
<header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b border-slate-200/60">
	<div class="max-w-7xl mx-auto px-4 py-3 flex items-center">
		<button id="sidebarToggle" class="md:hidden inline-flex items-center justify-center h-10 w-10 rounded-lg bg-emerald-500/10 text-emerald-600">≡</button>
		<div class="relative flex-1 max-w-xl ml-2">
			<input type="text" placeholder="Search..." class="w-full pl-10 pr-3 py-2 rounded-xl bg-white border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-400/30" />
			<svg class="w-5 h-5 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10 18a8 8 0 100-16 8 8 0 000 16z"></path></svg>
		</div>
		<div class="ml-auto flex items-center gap-3">
			<button class="h-10 w-10 rounded-full bg-white border border-slate-200 flex items-center justify-center text-yellow-500 shadow-sm">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 006 14h12a1 1 0 00.707-1.707L18 11.586V8a6 6 0 00-6-6zm0 20a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
			</button>
			<div class="relative flex items-center justify-center" style="width:46px;height:46px;">
				<span class="absolute inline-block rounded-full" style="width:46px;height:46px;border:3px solid rgba(59,130,246,0.35);"></span>
				<span class="absolute inline-block rounded-full" style="width:40px;height:40px;border:3px solid rgba(59,130,246,0.25);"></span>
				<span class="absolute inline-block rounded-full" style="width:34px;height:34px;border:3px solid rgba(59,130,246,0.15);"></span>
				<img src="<?php echo htmlspecialchars($__itProfileImg); ?>" alt="<?php echo htmlspecialchars($__itDisplayName); ?>" class="relative rounded-full object-cover" style="width:28px;height:28px;border:3px solid #fff;"/>
			</div>
		</div>
	</div>
</header>


