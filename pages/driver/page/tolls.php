
<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/page-template.php';
require_once '../../../config/db_connect.php';


// Get driver ID from session
$driver_id = $_SESSION['driver_id'];

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_range = $_GET['date_range'] ?? '';

// Build query conditions
$conditions = ["t.driver_id = ?"];
$params = [$driver_id];

if ($status_filter && $status_filter !== 'all') {
    $conditions[] = "t.status = ?";
    $params[] = ucfirst($status_filter);
}

if ($date_range && $date_range !== 'all') {
    switch ($date_range) {
        case 'week':
            $conditions[] = "t.due_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
            break;
        case 'month':
            $conditions[] = "t.due_date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
            break;
        case 'quarter':
            $conditions[] = "t.due_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";
            break;
    }
}

$where_clause = "WHERE " . implode(" AND ", $conditions);

// Get tolls for this driver
$query = "SELECT t.*, u.name as driver_name 
          FROM tbltolls_violations t 
          JOIN tbluser u ON t.driver_id = u.id 
          $where_clause 
          ORDER BY t.due_date DESC, t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$tolls = $stmt->fetchAll();

// Calculate statistics
$total_pending = 0;
$total_paid = 0;
$pending_count = 0;

foreach ($tolls as $toll) {
    $toll_total = $toll['total_amount'] + $toll['additional_amount'] + $toll['late_penalty'];
    if ($toll['status'] === 'Unpaid' && $toll['is_deducted'] === 'Not Yet') {
        $total_pending += $toll_total;
        $pending_count++;
    } elseif ($toll['status'] === 'Paid') {
        $total_paid += $toll_total;
    }
}

$headers = ['Invoice #', 'Due Date', 'Notice Date', 'Plate #', 'Total Due', 'Status'];
$actions = [
    [
        'text' => 'Mark as Paid',
        'icon' => 'fa-dollar-sign',
        'type' => 'success',
        'onclick' => 'markAsPaid({id})',
        'condition' => 'status === "Unpaid" && is_deducted === "Not Yet"'
    ],
    [
        'text' => 'View Details',
        'icon' => 'fa-eye',
        'type' => 'info',
        'href' => 'view_toll.php?id={id}'
    ]
];

$filters = [
    [
        'label' => 'Status',
        'name' => 'status',
        'type' => 'select',
        'options' => [
            'all' => 'All Status',
            'unpaid' => 'Unpaid',
            'paid' => 'Paid'
        ]
    ],
    [
        'label' => 'Date Range',
        'name' => 'date_range',
        'type' => 'select',
        'options' => [
            'all' => 'All Time',
            'week' => 'This Week',
            'month' => 'This Month',
            'quarter' => 'Last 3 Months'
        ]
    ]
];

?>
<?php include_once '../includes/quote_of_the_day.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tolls and Violations - Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="page-container">
        <?php renderPageHeader('Tolls and Violations', 'Manage your toll payments and violations'); ?>

        <?php renderFilterBar($filters); ?>

        <?php
        // Summary Card
        $summaryContent = '
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-value">$' . number_format($total_pending, 2) . '</div>
                    <div class="summary-label">Total Pending</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">$' . number_format($total_paid, 2) . '</div>
                    <div class="summary-label">Total Paid</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">' . $pending_count . '</div>
                    <div class="summary-label">Pending Items</div>
                </div>
            </div>';

        renderCard('Payment Summary', $summaryContent, 'fa-money-bill-wave');
        ?>

        <!-- Tolls Table -->
        <div class="card">
            <h2><i class="fas fa-list"></i> My Tolls and Violations</h2>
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
                        <?php if (empty($tolls)): ?>
                            <tr>
                                <td colspan="<?php echo count($headers) + 1; ?>" class="text-center">
                                    No tolls or violations found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tolls as $toll): ?>
                                <?php $toll_total = $toll['total_amount'] + $toll['additional_amount'] + $toll['late_penalty']; ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($toll['invoice_number']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($toll['due_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($toll['notice_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($toll['plate_number']); ?></td>
                                    <td>$<?php echo number_format($toll_total, 2); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo strtolower($toll['status']); ?>">
                                            <i class="fas fa-<?php echo getStatusIcon($toll['status']); ?>"></i>
                                            <?php echo htmlspecialchars($toll['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($toll['status'] === 'Unpaid' && $toll['is_deducted'] === 'Not Yet'): ?>
                                                <button type="button" onclick="markAsPaid(<?php echo $toll['id']; ?>)" class="action-button success">
                                                    <i class="fas fa-dollar-sign"></i>
                                                    Mark as Paid
                                                </button>
                                            <?php endif; ?>
                                            <a href="../../driver/view_toll.php?id=<?php echo $toll['id']; ?>" class="action-button info">
                                                <i class="fas fa-eye"></i>
                                                View Details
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

    <style>
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .summary-item {
            text-align: center;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid var(--glass-border);
        }

        .summary-value {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--neon-primary);
            margin-bottom: 0.5rem;
        }

        .summary-label {
            color: #a0aec0;
            font-size: 0.9rem;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 1rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--glass-bg);
            border-radius: 12px;
            overflow: hidden;
        }

        .data-table th {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--table-header);
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--table-text);
        }

        .data-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-badge.unconfirmed {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .status-badge.confirmed {
            background: rgba(13, 110, 253, 0.2);
            color: #0d6efd;
            border: 1px solid rgba(13, 110, 253, 0.3);
        }

        .status-badge.paid {
            background: rgba(25, 135, 84, 0.2);
            color: #198754;
            border: 1px solid rgba(25, 135, 84, 0.3);
        }

        .status-badge.pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            min-width: fit-content;
            z-index: 10;
            position: relative;
        }

        .action-button:focus {
            outline: 2px solid var(--neon-primary);
            outline-offset: 2px;
        }

        .action-button.success {
            background: rgba(25, 135, 84, 0.2);
            color: #198754;
            border: 1px solid rgba(25, 135, 84, 0.3);
        }

        .action-button.success:hover {
            background: rgba(25, 135, 84, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.2);
        }

        .action-button.success:active {
            transform: translateY(0);
        }

        .action-button.info {
            background: rgba(13, 202, 240, 0.2);
            color: #0dcaf0;
            border: 1px solid rgba(13, 202, 240, 0.3);
        }

        .action-button.info:hover {
            background: rgba(13, 202, 240, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(13, 202, 240, 0.2);
        }

        .action-button.info:active {
            transform: translateY(0);
        }

        .text-center {
            text-align: center;
        }
    </style>

    <script>
        function markAsPaid(tollId) {
            if (confirm('Are you sure you want to mark this toll as paid?')) {
                fetch('../process_toll.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=pay&id=${tollId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Toll marked as paid successfully!');
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error processing request');
                    });
            }
        }

        // Auto-submit form when filters change
        document.addEventListener('DOMContentLoaded', function() {
            const filterSelects = document.querySelectorAll('.filter-bar select');
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    const form = document.createElement('form');
                    form.method = 'GET';
                    form.action = window.location.pathname;

                    const currentParams = new URLSearchParams(window.location.search);
                    currentParams.set(this.name, this.value);

                    for (const [key, value] of currentParams) {
                        if (value) {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = key;
                            input.value = value;
                            form.appendChild(input);
                        }
                    }

                    document.body.appendChild(form);
                    form.submit();
                });
            });
        });

        // Message Notification System
        const notificationSound = document.createElement('audio');
        notificationSound.id = 'message-notification-sound';
        notificationSound.preload = 'auto';
        notificationSound.innerHTML = '<source src="../tone/messenger.mp3" type="audio/mpeg">';
        document.body.appendChild(notificationSound);

        let lastMessageCount = 0;
        let messageNotificationInterval;
        let audioContext = null;
        let audioPermissionGranted = false;

        // Function to request audio permission
        function requestAudioPermission() {
            if (audioPermissionGranted) return;
            
            try {
                if (typeof AudioContext !== 'undefined' || typeof webkitAudioContext !== 'undefined') {
                    audioContext = new (AudioContext || webkitAudioContext)();
                    console.log('🔊 Audio context created successfully');
                    audioPermissionGranted = true;
                }
            } catch (error) {
                console.log('⚠️ Could not create audio context:', error);
            }
        }

        // Request permission on any user interaction
        document.addEventListener('click', requestAudioPermission, { once: true });
        document.addEventListener('keydown', requestAudioPermission, { once: true });
        document.addEventListener('touchstart', requestAudioPermission, { once: true });

        // Function to play notification sound
        function playNotificationSound() {
            console.log('🔊 Attempting to play notification sound...');
            
            // Try HTML5 Audio first (messenger.mp3)
            if (notificationSound) {
                try {
                    notificationSound.volume = 0.5;
                    notificationSound.currentTime = 0;
                    const playPromise = notificationSound.play();
                    
                    if (playPromise !== undefined) {
                        playPromise.then(() => {
                            console.log('🔊 HTML5 Audio sound played successfully');
                        }).catch(error => {
                            console.log('⚠️ HTML5 Audio failed:', error);
                            playWebAudioFallback();
                        });
                    }
                } catch (error) {
                    console.log('⚠️ HTML5 Audio error:', error);
                    playWebAudioFallback();
                }
            } else {
                console.log('⚠️ No audio element found, using Web Audio fallback');
                playWebAudioFallback();
            }
        }

        // Web Audio API fallback
        function playWebAudioFallback() {
            if (audioContext && audioContext.state === 'running') {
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
                    
                    console.log('🔊 Web Audio fallback played successfully');
                } catch (error) {
                    console.log('⚠️ Web Audio fallback failed:', error);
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
                    console.log('🔊 Fallback beep played successfully');
                }).catch(error => {
                    console.log('⚠️ Fallback beep failed:', error);
                    // Final fallback: browser notification
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('New Message', { body: 'You have a new message!' });
                    }
                });
            } catch (error) {
                console.log('⚠️ All audio methods failed:', error);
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
    </script>
</body>

</html>

