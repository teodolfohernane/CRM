<?php
// pages/dispatch/insurance.php
require_once __DIR__ . '/../../config/db_connect.php';

// We can reuse the getStatusBadgeClass or create a new one for insurance statuses
function getStatusBadgeClass($status) {
    switch (strtolower($status)) {
        case 'active': return 'bg-success';
        case 'expired': return 'bg-secondary';
        case 'terminated': return 'bg-danger';
        default: return 'bg-light text-dark';
    }
}

// Fetch insurance policies from the insurance_policies table
$policies = [];
try {
    $stmt = $conn->query("SELECT * FROM insurance_policies ORDER BY start_date DESC");
    $policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $policies = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insurance Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }
        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35,41,70,0.08);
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
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }
        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }
        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }
        .page-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }
        .section-card {
            background: #fff;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 24px rgba(35,41,70,0.07);
        }
        .section-card h5 {
            font-weight: 600;
            color: #232946;
        }
        .list-group-item {
            border: none;
            padding: 0.8rem 1rem;
            font-size: 1.05rem;
        }
        .list-group-item i {
            width: 24px;
            text-align: center;
        }
        .nav-tabs .nav-link {
            color: #232946;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            color: #eebbc3;
            border-color: #eebbc3 #eebbc3 #fff;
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
            <div class="page-header mb-4">
                <i class="fas fa-shield-alt me-2"></i>Insurance Management
            </div>

            <div class="section-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="m-0">Insurance Policies</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Policy Number</th>
                                <th>Provider</th>
                                <th>Insured Party</th>
                                <th>Coverage Amount</th>
                                <th>Premium</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($policies)): ?>
                                <tr><td colspan="8" class="text-center text-muted">No insurance policies found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($policies as $policy): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($policy['policy_number']); ?></td>
                                        <td><?php echo htmlspecialchars($policy['provider']); ?></td>
                                        <td><?php echo htmlspecialchars($policy['insured_party']); ?></td>
                                        <td>$<?php echo number_format($policy['coverage_amount'], 2); ?></td>
                                        <td>$<?php echo number_format($policy['premium'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($policy['start_date']); ?></td>
                                        <td><?php echo htmlspecialchars($policy['end_date']); ?></td>
                                        <td><?php echo htmlspecialchars($policy['notes']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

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