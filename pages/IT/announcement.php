<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow IT and Admin users
$userType = strtolower($_SESSION['user_type'] ?? '');
if (!in_array($userType, ['it', 'admin'], true)) {
    header("Location: ../sign-in.php");
    exit();
}

// Resolve current user id
$user_id = null;
if ($userType === 'it') {
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
} elseif ($userType === 'admin') {
    $user_id = $_SESSION['admin_id'] ?? null;
}
if (!$user_id) {
    header("Location: ../sign-in.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Add comment
if (
    isset($_POST['add_comment'], $_POST['announcement_id'], $_POST['comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $announcement_id = intval($_POST['announcement_id']);
    $comment = trim($_POST['comment']);
    $comment = strip_tags($comment);
    $comment = mb_substr($comment, 0, 1000);
    if ($comment !== '') {
        $stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$announcement_id, $user_id, $comment]);
        $_SESSION['comment_alert'] = "Comment posted successfully!";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }
} else if (isset($_POST['add_comment'])) {
    $_SESSION['comment_alert'] = "Invalid CSRF token. Please try again.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Delete comment
if (
    isset($_POST['delete_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $stmt = $conn->prepare("DELETE FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $_SESSION['comment_alert'] = "Comment deleted.";
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Prepare edit state
$edit_comment_id = null;
$edit_comment_text = '';
if (
    isset($_POST['edit_comment'], $_POST['comment_id'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $stmt = $conn->prepare("SELECT comment FROM announcement_comments WHERE id = ? AND user_id = ?");
    $stmt->execute([$comment_id, $user_id]);
    $row = $stmt->fetch();
    if ($row) {
        $edit_comment_id = $comment_id;
        $edit_comment_text = $row['comment'];
    }
}

// Update comment
if (
    isset($_POST['update_comment'], $_POST['comment_id'], $_POST['new_comment'], $_POST['csrf_token']) &&
    hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $comment_id = intval($_POST['comment_id']);
    $new_comment = trim($_POST['new_comment']);
    $new_comment = strip_tags($new_comment);
    $new_comment = mb_substr($new_comment, 0, 1000);
    if ($new_comment !== '') {
        $stmt = $conn->prepare("UPDATE announcement_comments SET comment = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_comment, $comment_id, $user_id]);
        $_SESSION['comment_alert'] = "Comment updated successfully.";
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Fetch announcements and comments
$stmt = $conn->prepare("SELECT id, title, details, image, department, user_type, archived, created_at, updated_at, author, is_active FROM announcements WHERE is_active = 1 ORDER BY created_at DESC");
$stmt->execute();
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
$announcementIds = array_column($announcements, 'id');
$comments = [];
if ($announcementIds) {
    $in = str_repeat('?,', count($announcementIds) - 1) . '?';
    $stmt = $conn->prepare("SELECT c.*, u.name, u.user_type FROM announcement_comments c LEFT JOIN tbluser u ON c.user_id = u.id WHERE c.announcement_id IN ($in) ORDER BY c.created_at ASC");
    $stmt->execute($announcementIds);
    foreach ($stmt->fetchAll() as $comment) {
        $comments[$comment['announcement_id']][] = $comment;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpg">
    <title>IT Announcements</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {} } };
    </script>
    <style>
        :root { --bg: #f6f9fc; --surface: #ffffff; --text: #1f2937; --muted: #8a94a6; --accent: #43a047; }
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(100,116,139,.35); border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }
    </style>
    </head>
<body class="min-h-screen bg-[#f5f7fb] text-[#0f172a]">
    <div class="flex min-h-screen">
<?php include __DIR__ . '/includes/sidebar.php'; ?>
        <main class="flex-1 flex flex-col">
            <?php include __DIR__ . '/includes/topbar.php'; ?>
            <div class="max-w-7xl mx-auto w-full px-4 py-6">
                <!-- Quote of the Day 
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?> -->
                
                <?php
                    $hero_title = 'Announcements';
                    $hero_subtitle = 'Company updates and notices';
                    $hero_actions_html = '';
                    $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                    include __DIR__ . '/includes/hero_banner.php';
                ?>
            <?php if (empty($announcements)): ?>
                    <div class="bg-white rounded-2xl p-8 text-center shadow-sm border border-slate-200/60">
                        <div class="text-3xl mb-2">📣</div>
                        <h3 class="text-lg font-semibold text-slate-800">No Active Announcements</h3>
                        <p class="text-slate-500">There are currently no active announcements to display.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($announcements as $announcement): ?>
                        <div class="bg-white rounded-2xl p-6 mb-6 shadow-sm border border-slate-200/60">
                            <div class="mb-3">
                                <div class="flex items-start gap-3 mb-2">
                                    <div class="flex-1">
                                        <h2 class="text-xl font-semibold text-slate-900 mb-1"><?= htmlspecialchars($announcement['title']) ?></h2>
                                        <div class="text-slate-500 text-sm mb-2 flex items-center gap-2">
                                            <span>📅</span>
                                            <span><?= date('M d, Y', strtotime($announcement['created_at'])) ?></span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-3 py-1 text-sm font-semibold">ACTIVE</span>
                                </div>
                                <div class="text-slate-700 text-[15px] whitespace-pre-line mb-3">
                                    <?= nl2br(htmlspecialchars($announcement['details'])) ?>
                                </div>
                                <?php if (!empty($announcement['updated_at']) && $announcement['updated_at'] !== $announcement['created_at']): ?>
                                    <div class="text-slate-500 text-sm mb-2 flex items-center gap-2">
                                        <span>✏️</span>
                                        <span>Updated: <?= date('M d, Y', strtotime($announcement['updated_at'])) ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="flex flex-wrap items-center gap-4 text-sm text-slate-600">
                                    <span><span class="text-slate-400">By:</span> <?= htmlspecialchars($announcement['author'] ?: 'HR Department') ?></span>
                                    <span><span class="text-slate-400">Department:</span> <?= htmlspecialchars($announcement['department'] ?: 'HR') ?></span>
                                    <span><span class="text-slate-400">User Type:</span> <?= htmlspecialchars($announcement['user_type'] ?: 'all') ?></span>
                                </div>
                            </div>
                            <div class="my-4 border-t border-slate-200/60"></div>
                            <div class="mb-2 flex items-center gap-3">
                                <span class="font-semibold text-slate-900">💬 Comments (<?= isset($comments[$announcement['id']]) ? count($comments[$announcement['id']]) : 0 ?>)</span>
                                <span class="ml-auto flex items-center gap-2 text-xs text-slate-500">
                                    <span class="mr-1">Color coding:</span>
                                    <span class="px-2 py-0.5 rounded-full bg-green-600 text-white">DISPATCH</span>
                                    <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white">ADMIN</span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white">DRIVER</span>
                                    <span class="px-2 py-0.5 rounded-full bg-purple-600 text-white">OTHER</span>
                                </span>
                            </div>
                            <div class="mt-2 w-full">
                                <?php if (!empty($comments[$announcement['id']])): ?>
                                    <div>
                                        <?php foreach ($comments[$announcement['id']] as $comment): ?>
                                            <?php
                                            $containerClass = 'bg-white/60 rounded-xl p-4 mb-3 border border-slate-200 relative';
                                            $badgeColor = 'bg-purple-600';
                                            if (isset($comment['user_type'])) {
                                                switch (strtolower($comment['user_type'])) {
                                                    case 'dispatch':
                                                        $containerClass .= ' border-l-4 border-green-500 bg-green-50';
                                                        $badgeColor = 'bg-green-600';
                                                        break;
                                                    case 'admin':
                                                        $containerClass .= ' border-l-4 border-blue-500 bg-blue-50';
                                                        $badgeColor = 'bg-blue-600';
                                                        break;
                                                    case 'driver':
                                                        $containerClass .= ' border-l-4 border-amber-500 bg-amber-50';
                                                        $badgeColor = 'bg-amber-600';
                                                        break;
                                                    default:
                                                        $containerClass .= ' border-l-4 border-purple-500 bg-purple-50';
                                                        $badgeColor = 'bg-purple-600';
                                                }
                                            } else {
                                                $containerClass .= ' border-l-4 border-purple-500 bg-purple-50';
                                                $badgeColor = 'bg-purple-600';
                                            }
                                            ?>
                                            <div class="<?= $containerClass ?>">
                                                <div class="flex items-center justify-between mb-2">
                                                    <strong class="text-emerald-600 flex items-center gap-2">
                                                        <span><?= htmlspecialchars($comment['name'] ?? '', ENT_QUOTES, 'utf-8') ?></span>
                                                        <span class="text-[11px] px-2 py-0.5 rounded-full text-white <?= $badgeColor ?>"><?= isset($comment['user_type']) ? ucfirst(strtolower($comment['user_type'])) : 'Other' ?></span>
                                                    </strong>
                                                    <span class="text-slate-500 text-sm"><?= date('M d, Y H:i', strtotime($comment['created_at'])) ?></span>
                                                </div>
                                                <?php if ($edit_comment_id == $comment['id']): ?>
                                                    <form method="post" class="space-y-2">
                                                        <textarea name="new_comment" rows="3" class="w-full rounded-xl border border-slate-200 p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400/30" required><?= htmlspecialchars($edit_comment_text) ?></textarea>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" name="update_comment" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm">Save</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 text-sm" onclick="window.location.reload()">Cancel</button>
                                                        </div>
                                                        <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    </form>
                                                <?php else: ?>
                                                    <div class="text-slate-700 text-[15px] mb-2">
                                                        <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                                                    </div>
                                                    <?php if ($comment['user_id'] == $user_id): ?>
                                                        <div class="flex items-center gap-2">
                                                            <form method="post">
                                                                <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                                <button type="submit" name="edit_comment" class="px-3 py-1.5 rounded-lg border border-emerald-200 text-emerald-700 text-sm">Edit</button>
                                                            </form>
                                                            <form method="post">
                                                                <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                                <button type="submit" name="delete_comment" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 text-sm" onclick="return confirm('Delete this comment?')">Delete</button>
                                                            </form>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-center gap-2 p-3 text-slate-500">
                                        <span>💬</span>
                                        <span>No comments yet.</span>
                                    </div>
                                <?php endif; ?>
                                <form method="post" class="mt-3 p-4 bg-slate-50 rounded-xl shadow-sm border border-slate-200/60">
                                    <div class="mb-2">
                                        <textarea name="comment" rows="3" class="w-full rounded-xl border border-slate-200 p-3 focus:outline-none focus:ring-2 focus:ring-emerald-400/30" placeholder="Write a comment..." required></textarea>
                                    </div>
                                    <div class="mt-2 text-right">
                                        <button type="submit" name="add_comment" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">
                                            <span>Post Comment</span>
                                        </button>
                                    </div>
                                    <input type="hidden" name="announcement_id" value="<?= $announcement['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main> 
    </div>

    <!-- Message Notification System -->
    <audio id="notificationSound" preload="auto">
        <source src="tone/messenger.mp3" type="audio/mpeg">
    </audio>

    <script>
        // Audio context for Web Audio API
        let audioContext = null;
        let audioPermissionGranted = false;
        let lastMessageCount = 0;
        let messageNotificationInterval;

        // Request audio permission on user interaction
        function requestAudioPermission() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }
            
            audioPermissionGranted = true;
            console.log('✅ Audio permission granted');
        }

        // Add event listeners for audio permission
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('Attempting to play notification sound...');
            
            // Try HTML5 audio first (messenger.mp3)
            try {
                const notificationSound = document.getElementById('notificationSound');
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    notificationSound.volume = 0.5;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('✅ HTML5 audio notification played successfully');
                        }).catch(e => {
                            console.log('❌ HTML5 audio failed:', e);
                            // Fallback to Web Audio API
                            playWebAudioFallback();
                        });
                    }
                } else {
                    console.log('⚠️ No notification sound element found, using Web Audio fallback');
                    playWebAudioFallback();
                }
            } catch (e) {
                console.log('❌ Audio error, using Web Audio fallback:', e);
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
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

                    console.log('✅ Web Audio fallback played successfully');
                } catch (e) {
                    console.log('❌ Web Audio fallback failed:', e);
                    // Final fallback - create simple beep
                    createSimpleBeep();
                }
            } else {
                console.log('⚠️ Web Audio not available, using simple beep');
                createSimpleBeep();
            }
        }

        // Simple beep fallback
        function createSimpleBeep() {
            try {
                const tempAudio = new Audio('tone/messenger.mp3');
                tempAudio.volume = 0.5;
                tempAudio.play().then(() => {
                    console.log('✅ Simple beep fallback played successfully');
                }).catch(e => {
                    console.log('❌ Simple beep fallback failed:', e);
                    // Final fallback - browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message' });
                        console.log('✅ Browser notification sent');
                    }
                });
            } catch (e) {
                console.log('❌ All audio methods failed:', e);
            }
        }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'it'); ?>;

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

                    if (totalUnreadCount > lastMessageCount && lastMessageCount > 0) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;
                        console.log(`🎉 New messages detected: ${newMessagesCount}`);

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast if function exists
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

        // Test buttons (invisible, development only)
        const isDevelopment = window.location.hostname === 'localhost' || 
                            window.location.hostname === '127.0.0.1' || 
                            window.location.hostname.includes('test');
        
        if (isDevelopment) {
            // Add test sound button
            const testSoundBtn = document.createElement('button');
            testSoundBtn.innerHTML = '🔊';
            testSoundBtn.title = 'Test Sound (Ctrl+Shift+S)';
            testSoundBtn.style.cssText = `
                position: fixed; top: 10px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testSoundBtn.onmouseenter = () => testSoundBtn.style.opacity = '0.8';
            testSoundBtn.onmouseleave = () => testSoundBtn.style.opacity = '0.1';
            testSoundBtn.onclick = playNotificationSound;
            document.body.appendChild(testSoundBtn);

            // Add test message check button
            const testMsgBtn = document.createElement('button');
            testMsgBtn.innerHTML = '📨';
            testMsgBtn.title = 'Test Message Check (Ctrl+Shift+M)';
            testMsgBtn.style.cssText = `
                position: fixed; top: 30px; right: 10px; z-index: 9999;
                opacity: 0.1; color: transparent; background: transparent;
                border: none; font-size: 12px; cursor: pointer;
                transition: opacity 0.3s;
            `;
            testMsgBtn.onmouseenter = () => testMsgBtn.style.opacity = '0.8';
            testMsgBtn.onmouseleave = () => testMsgBtn.style.opacity = '0.1';
            testMsgBtn.onclick = checkForNewMessages;
            document.body.appendChild(testMsgBtn);

            // Keyboard shortcuts
            document.addEventListener('keydown', (e) => {
                if (e.ctrlKey && e.shiftKey && e.key === 'S') {
                    e.preventDefault();
                    playNotificationSound();
                }
                if (e.ctrlKey && e.shiftKey && e.key === 'M') {
                    e.preventDefault();
                    checkForNewMessages();
                }
            });
        }
    </script>
</body>
</html>


