<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
file_put_contents(__DIR__ . 'session_debug.txt', date('Y-m-d H:i:s') . "\n", FILE_APPEND);
echo '<!-- Debug: schedule.php loaded at ' . date('Y-m-d H:i:s') . ' -->';
require_once __DIR__ . '/../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_type']) || 
    ($_SESSION['user_type'] !== 'dispatch' && $_SESSION['user_type'] !== 'admin')) {
    header("Location: ../sign-in.php");
    exit();
}
$user_id = null;
if ($_SESSION['user_type'] === 'dispatch') {
    $user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
} elseif ($_SESSION['user_type'] === 'admin') {
    $user_id = $_SESSION['admin_id'] ?? null;
}
if (!$user_id) {
    header("Location: ../sign-in.php");
    exit();
}

// Fetch all drivers from tbluser (user_type = 'driver')
$drivers = $conn->query("SELECT * FROM tbluser WHERE user_type = 'driver' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
// Fetch all equipment for all drivers
$equipment_stmt = $conn->query("SELECT * FROM driver_equipment");
$all_equipment = $equipment_stmt->fetchAll(PDO::FETCH_ASSOC);
// Group equipment by driver_id
$equipment_by_driver = [];
foreach ($all_equipment as $eq) {
    $equipment_by_driver[$eq['driver_id']][] = $eq;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Driver & Equipment | Dispatch</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }
        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }
        .hero-header {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.5rem;
        }
        .hero-welcome {
            font-size: 1.2rem;
            color: #4f5d75;
            font-weight: 500;
        }
        .driver-card {
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
            padding: 2rem 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
            min-height: 320px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .driver-card .profile-photo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #00f3ff33;
            margin-bottom: 1rem;
        }
        .driver-card .driver-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.3rem;
        }
        .driver-card .driver-label {
            font-weight: 600;
            color: #374151;
        }
        .driver-card .driver-value {
            color: #232946;
        }
        .driver-card .driver-section {
            margin-bottom: 1.1em;
        }
        .equipment-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.7rem;
        }
        .equipment-item {
            background: rgba(255,255,255,0.08);
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            display: flex;
            flex-direction: column;
            font-size: 0.98rem;
        }
        .equipment-title {
            font-weight: 600;
            color: #232946;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .equipment-meta {
            color: #4f5d75;
            font-size: 0.95rem;
            margin-bottom: 0.1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }
        .equipment-date {
            color: #718096;
            font-size: 0.85rem;
        }
        /* Sidebar styles copied from dashboard.php for consistency */
        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }
        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }
        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }
        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }
        @media (max-width: 900px) {
            .main-content { padding: 1rem; }
        }
    </style>
</head>
<body>
    <?php include 'includes/message_notification.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <div class="hero-header">
                <i class="fas fa-users fa-3x" style="color:#2563eb;"></i>
                <div>
                    <div class="hero-title">Driver & Equipment</div>
                    <div class="hero-welcome">View and manage all driver profiles and their equipment.</div>
                </div>
            </div>
            <div class="row g-4">
                <?php if ($drivers): foreach ($drivers as $driver): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="driver-card text-center">
                            <img src="<?php echo !empty($driver['profile_photo']) ? '../../' . htmlspecialchars($driver['profile_photo']) : '../../media/assetlogo.jpg'; ?>" alt="Profile Photo" class="profile-photo">
                            <div class="driver-title mb-1"><?php echo htmlspecialchars($driver['name']); ?></div>
                            <div class="driver-section mb-2">
                                <span class="driver-label"><i class="fas fa-envelope"></i> Email:</span>
                                <span class="driver-value ms-2"><?php echo htmlspecialchars($driver['email']); ?></span>
                            </div>
                            <!-- Equipment Button -->
                            <button class="btn btn-outline-primary btn-sm mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#equipmentCollapse<?php echo $driver['id']; ?>" aria-expanded="false" aria-controls="equipmentCollapse<?php echo $driver['id']; ?>">
                                <i class="fas fa-truck"></i> View Equipment
                            </button>
                            <!-- Equipment Section (collapsible) -->
                            <div class="collapse" id="equipmentCollapse<?php echo $driver['id']; ?>">
                                <div class="driver-section mb-2 mt-2">
                                    <span class="driver-label"><i class="fas fa-truck"></i> Equipment:</span>
                                    <?php $eqs = $equipment_by_driver[$driver['id']] ?? []; ?>
                                    <?php if ($eqs): ?>
                                        <div class="equipment-grid mt-2">
                                            <?php foreach ($eqs as $eq): ?>
                                                <div class="equipment-item">
                                                    <div class="equipment-title"><i class="fas fa-cogs"></i> <?php echo htmlspecialchars($eq['equipment_name']); ?></div>
                                                    <div class="equipment-meta"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($eq['equipment_type']); ?> <i class="fas fa-id-card"></i> Plate: <?php echo htmlspecialchars($eq['plate_number']); ?></div>
                                                    <div class="equipment-date"><i class="fas fa-calendar-alt"></i> Added: <?php echo htmlspecialchars($eq['created_at']); ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted ms-2">No equipment listed.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="col-12"><div class="alert alert-info">No driver profiles found.</div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<!-- Add Bootstrap JS for collapse -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Audio element for notification sound -->
<audio id="message-notification-sound" preload="auto">
    <source src="tone/messenger.mp3" type="audio/mpeg">
</audio>

<!-- Message Notification System -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const notificationSound = document.getElementById('message-notification-sound');
        let lastMessageCount = 0;
        let messageNotificationInterval;
        let audioContext = null;
        let audioPermissionGranted = false;

        // Function to request audio permission
        function requestAudioPermission() {
            try {
                if (!audioContext) {
                    audioContext = new(window.AudioContext || window.webkitAudioContext)();
                }
                audioPermissionGranted = true;
                console.log('Audio permission granted');
            } catch (e) {
                console.log('Audio permission denied:', e);
            }
        }

        // Request permission on any user interaction
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            // Try Web Audio API first (more reliable)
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

                    console.log('Web Audio notification played');
                    return;
                } catch (e) {
                    console.log('Web Audio failed, trying HTML5 audio:', e);
                }
            }

            // Fallback to HTML5 audio
            try {
                if (notificationSound) {
                    notificationSound.currentTime = 0;
                    const playPromise = notificationSound.play();

                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('HTML5 audio notification played');
                        }).catch(e => {
                            console.log('HTML5 audio failed:', e);
                            // Final fallback - create simple beep
                            createSimpleBeep();
                        });
                    }
                } else {
                    createSimpleBeep();
                }
            } catch (e) {
                console.log('Audio error, using simple beep:', e);
                createSimpleBeep();
            }
        }

                    // Simple beep fallback
            function createSimpleBeep() {
                try {
                    const tempAudio = new Audio('tone/messenger.mp3');
                    tempAudio.volume = 0.3;
                    tempAudio.play().catch(e => console.log('Fallback sound failed:', e));
                } catch (e) {
                    console.log('All audio methods failed:', e);
                }
            }

        // Function to check for new messages
        function checkForNewMessages() {
            const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
            const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

            if (!currentUserId) return;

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

                    // Calculate direct message count
                    if (directData.success && directData.counts) {
                        totalUnreadCount += Object.values(directData.counts).reduce((sum, count) => sum + count, 0);
                    }

                    // Calculate group message count
                    if (groupData.success && groupData.counts) {
                        totalUnreadCount += Object.values(groupData.counts).reduce((sum, count) => sum + count, 0);
                    }

                    if (totalUnreadCount > lastMessageCount) {
                        // New messages received
                        const newMessagesCount = totalUnreadCount - lastMessageCount;

                        // Play notification sound
                        playNotificationSound();

                        // Show notification toast
                        if (typeof showToast === 'function') {
                            showToast(`You have ${newMessagesCount} new message${newMessagesCount > 1 ? 's' : ''}`, 'info');
                        }

                        lastMessageCount = totalUnreadCount;
                    } else if (directData.success || groupData.success) {
                        lastMessageCount = totalUnreadCount;
                    }
                })
                .catch(error => {
                    console.log('Error checking for new messages:', error);
                });
        }

        // Start checking for new messages every 5 seconds
        messageNotificationInterval = setInterval(checkForNewMessages, 5000);

        // Also check once on page load
        setTimeout(checkForNewMessages, 1000);

                    // Add invisible test buttons (only in development/localhost)
            if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1' || window.location.hostname.includes('test')) {
                // Test sound button (invisible but clickable)
                const testButton = document.createElement('button');
                testButton.innerHTML = '🔊';
                testButton.style.cssText = 'position:fixed;top:5px;left:5px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                testButton.title = 'Test Sound (Debug)';
                testButton.onclick = function() {
                    console.log('🔊 Test sound button clicked');
                    requestAudioPermission();
                    playNotificationSound();
                };
                document.body.appendChild(testButton);

                // Simulate new message button (invisible but clickable)
                const simulateButton = document.createElement('button');
                simulateButton.innerHTML = '📨';
                simulateButton.style.cssText = 'position:fixed;top:5px;left:30px;z-index:9999;width:20px;height:20px;background:transparent;color:transparent;border:none;cursor:pointer;font-size:8px;opacity:0.1;';
                simulateButton.title = 'Simulate New Message (Debug)';
                simulateButton.onclick = function() {
                    console.log('📨 Simulating new message...');
                    // Temporarily set lastMessageCount to 0 to trigger notification
                    const originalCount = lastMessageCount;
                    lastMessageCount = 0;
                    checkForNewMessages();
                    // Restore original count after a short delay
                    setTimeout(() => {
                        lastMessageCount = originalCount;
                    }, 2000);
                };
                document.body.appendChild(simulateButton);

                // Add keyboard shortcuts for testing (Ctrl+Shift+S for sound, Ctrl+Shift+M for message)
                document.addEventListener('keydown', function(e) {
                    if (e.ctrlKey && e.shiftKey) {
                        if (e.key === 'S') {
                            e.preventDefault();
                            console.log('🔊 Keyboard shortcut: Test sound');
                            requestAudioPermission();
                            playNotificationSound();
                        } else if (e.key === 'M') {
                            e.preventDefault();
                            console.log('📨 Keyboard shortcut: Simulate message');
                            const originalCount = lastMessageCount;
                            lastMessageCount = 0;
                            checkForNewMessages();
                            setTimeout(() => {
                                lastMessageCount = originalCount;
                            }, 2000);
                        }
                    }
                });
            }
    });
</script>
</body>
</html>
