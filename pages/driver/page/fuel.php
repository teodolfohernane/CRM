<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/page-template.php';
require_once '../../../config/db_connect.php';

$driver_id = $_SESSION['driver_id'] ?? null;
if (!$driver_id) {
    echo '<div class="p-6 text-center text-red-600">Not logged in as driver.</div>';
    exit;
}

// Fetch real fuel logs for this driver
$stmt = $conn->prepare("SELECT * FROM tblfuel_logs WHERE driver_id = ? ORDER BY fuel_date DESC, id DESC");
$stmt->execute([$driver_id]);
$fuel_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Table headers
$headers = ['ID', 'Date', 'Gallons', 'Price/Gal', 'Total', 'Odometer', 'Notes'];

// Actions for each entry
$actions = [
    [
        'text' => 'View',
        'icon' => 'eye',
        'href' => 'view_fuel_log.php?id=:id'
    ]
];

// Calculate summary data
$total_gallons = 0;
$total_spent = 0;
$avg_price = 0;
$mileage = 0;
if ($fuel_entries) {
    $total_gallons = array_sum(array_column($fuel_entries, 'gallons'));
    foreach ($fuel_entries as $entry) {
        $total_spent += floatval($entry['gallons']) * floatval($entry['cost_per_gallon']);
    }
    $avg_price = $total_gallons > 0 ? $total_spent / $total_gallons : 0;
    $mileage = (count($fuel_entries) > 1 && $total_gallons > 0)
        ? (reset($fuel_entries)['odometer'] - end($fuel_entries)['odometer']) / $total_gallons
        : 0;
}

function formatCurrency($amount)
{
    return '$' . number_format($amount, 2);
}

// Summary items
$summary_items = [
    [
        'label' => 'Total Gallons',
        'value' => number_format($total_gallons, 1) . ' gal',
        'trend' => null
    ],
    [
        'label' => 'Total Spent',
        'value' => formatCurrency($total_spent),
        'trend' => null
    ],
    [
        'label' => 'Average Price/Gallon',
        'value' => formatCurrency($avg_price),
        'trend' => null
    ]
];
?>
<?php include_once '../includes/quote_of_the_day.php'; ?>
<div class="page-container">
    <?php renderPageHeader('Fuel Management', 'Track and manage your fuel expenses'); ?>

    <!-- Summary Cards -->
    <?php renderSummaryGrid($summary_items); ?>

    <!-- Filters -->
    <!-- <?php renderFilterBar($filters); ?> -->

    <!-- Fuel Entries Table -->
    <div class="card">
        <h2><i class="fas fa-list-ul"></i> My Fuel Logs</h2>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <?php foreach ($headers as $header): ?>
                            <th><?php echo htmlspecialchars($header); ?></th>
                        <?php endforeach; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fuel_entries)): ?>
                        <tr>
                            <td colspan="<?php echo count($headers) + 1; ?>" style="text-align: center;">
                                No fuel logs found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fuel_entries as $entry): ?>
                            <tr>
                                <td><?php echo $entry['id']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($entry['fuel_date'])); ?></td>
                                <td><?php echo htmlspecialchars($entry['gallons']); ?></td>
                                <td><?php echo formatCurrency($entry['cost_per_gallon']); ?></td>
                                <td><?php echo formatCurrency($entry['gallons'] * $entry['cost_per_gallon']); ?></td>
                                <td><?php echo htmlspecialchars($entry['odometer']); ?></td>
                                <td><?php echo htmlspecialchars($entry['notes']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($entry['receipt_path']): ?>
                                            <a href="../../../<?php echo htmlspecialchars($entry['receipt_path']); ?>" target="_blank" class="action-button info">
                                                <i class="fas fa-file-alt"></i> View File
                                            </a>
                                        <?php endif; ?>
                                        <a href="view_fuel_log.php?id=<?php echo $entry['id']; ?>" class="action-button">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function downloadFuelReport() {
        // Implement fuel report download functionality
        alert('Downloading fuel report...');
    }
</script>
<style>
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .action-buttons .action-button {
        padding: 0.4rem 0.8rem;
        font-size: 0.85rem;
        position: relative;
        z-index: 2;
    }

    .action-buttons .action-button.info {
        background-color: var(--neon-secondary);
        color: white;
    }
</style>

<!-- Message Notification System -->
<div id="messageNotification" class="message-notification" style="display: none;">
    <div class="notification-content">
        <i class="fas fa-envelope"></i>
        <span id="notificationText">You have <span id="unreadCount">0</span> new message(s)</span>
        <div class="notification-actions">
            <button onclick="viewMessages()" class="btn-view">View Messages</button>
            <button onclick="dismissNotification()" class="btn-dismiss">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>

<style>
.message-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 20px;
    border-radius: 10px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    z-index: 9999;
    max-width: 350px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    animation: slideInRight 0.5s ease-out;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 12px;
}

.notification-content i {
    font-size: 1.2rem;
    color: #fff;
}

.notification-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
}

.btn-view {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-view:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-1px);
}

.btn-dismiss {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    padding: 6px 8px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-dismiss:hover {
    background: rgba(255, 255, 255, 0.2);
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

.message-notification.hide {
    animation: slideOutRight 0.5s ease-in forwards;
}
</style>

    </script>

    <!-- Audio element for notification sound -->
    <audio id="message-notification-sound" preload="auto">
        <source src="../tone/messenger.mp3" type="audio/mpeg">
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
                console.log('Attempting to play notification sound...');
                
                // Try HTML5 audio first (messenger.mp3)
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

                        console.log('✅ Web Audio notification played successfully');
                        return;
                    } catch (e) {
                        console.log('❌ Web Audio failed, trying HTML5 audio:', e);
                    }
                } else {
                    console.log('⚠️ Web Audio not available or permission not granted');
                }

                // Fallback to HTML5 audio
                try {
                    if (notificationSound) {
                        notificationSound.currentTime = 0;
                        notificationSound.volume = 0.5;
                        const playPromise = notificationSound.play();

                        if (playPromise !== undefined) {
                            playPromise.then(() => {
                                console.log('✅ HTML5 audio notification played successfully');
                            }).catch(e => {
                                console.log('❌ HTML5 audio failed:', e);
                                // Final fallback - create simple beep
                                createSimpleBeep();
                            });
                        }
                    } else {
                        console.log('⚠️ No notification sound element found, using simple beep');
                        createSimpleBeep();
                    }
                } catch (e) {
                    console.log('❌ Audio error, using simple beep:', e);
                    createSimpleBeep();
                }
            }

            // Simple beep fallback
            function createSimpleBeep() {
                try {
                    console.log('🔊 Creating fallback sound...');
                    const tempAudio = new Audio('tone/messenger.mp3');
                    tempAudio.volume = 0.5;
                    tempAudio.play().then(() => {
                        console.log('✅ Fallback sound played successfully');
                    }).catch(e => {
                        console.log('❌ Fallback sound failed:', e);
                        // Last resort - try browser notification
                        if ('Notification' in window && Notification.permission === 'granted') {
                            new Notification('New Message', { body: 'You have a new message' });
                        }
                    });
                } catch (e) {
                    console.log('❌ All audio methods failed:', e);
                }
            }

            // Function to check for new messages
            function checkForNewMessages() {
                const currentUserId = <?php echo json_encode($_SESSION['driver_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'driver'); ?>;

                if (!currentUserId) {
                    console.log('⚠️ No current user ID found');
                    return;
                }
                
                console.log(`🔍 Checking for new messages for user ${currentUserId} (${currentUserType})...`);

                // Fetch both direct and group unread message counts
                Promise.all([
                        // Direct messages
                        fetch('../../../ajax/messages_handler.php', {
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
                        fetch('../../../ajax/messages_handler.php', {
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

                        if (totalUnreadCount > lastMessageCount) {
                            // New messages received
                            const newMessagesCount = totalUnreadCount - lastMessageCount;
                            console.log(`🎉 New messages detected: ${newMessagesCount}`);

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
                        console.log('❌ Error checking for new messages:', error);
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

