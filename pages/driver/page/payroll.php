<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/page-template.php';
require_once '../../../config/db_connect.php';

// Get driver ID from session
$driver_id = $_SESSION['driver_id'];

// Fetch finalized payroll entries for this driver
$stmt = $conn->prepare("
    SELECT p.*, 
           DATE_FORMAT(p.settlement_week, '%M %d, %Y') as period,
           DATE_FORMAT(p.finalized_at, '%M %d, %Y') as payment_date
    FROM tblpayroll p 
    WHERE p.driver_id = ? AND p.status = 'Finalized' 
    ORDER BY p.finalized_at DESC
");
$stmt->execute([$driver_id]);
$payroll_entries = $stmt->fetchAll();

// Calculate summary statistics
$total_entries = count($payroll_entries);
$total_gross = array_sum(array_column($payroll_entries, 'contract_gross'));
$total_deductions = array_sum(array_column($payroll_entries, 'total_deductions'));
$total_net = array_sum(array_column($payroll_entries, 'net_pay'));

// Get current week summary (most recent finalized entry)
$current_week_summary = null;
if (!empty($payroll_entries)) {
    $current_week_summary = $payroll_entries[0]; // Most recent entry
}

// Format data for table
$recentPayments = [];
foreach ($payroll_entries as $entry) {
    // Fetch live additions
    $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
    $additions->execute([$entry['id']]);
    $total_additions = 0;
    foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
        $total_additions += $add['amount'];
    }
    // Fetch live deductions
    $deductions = $conn->prepare("SELECT amount FROM tblpayroll_deductions WHERE payroll_id = ?");
    $deductions->execute([$entry['id']]);
    $total_deductions = 0;
    foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $ded) {
        $total_deductions += $ded['amount'];
    }
    // Loans
    $loans = $conn->prepare("SELECT payment_amount FROM tblloan_payments WHERE payroll_id = ?");
    $loans->execute([$entry['id']]);
    foreach ($loans->fetchAll(PDO::FETCH_ASSOC) as $loan) {
        $total_deductions += $loan['payment_amount'];
    }
    // Tolls
    $tolls = $conn->prepare("SELECT total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = ?");
    $tolls->execute([$entry['id']]);
    foreach ($tolls->fetchAll(PDO::FETCH_ASSOC) as $toll) {
        $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
    }
    // Rentals
    $rentals = $conn->prepare("SELECT amount FROM truck_rental_payments WHERE payroll_id = ?");
    $rentals->execute([$entry['id']]);
    foreach ($rentals->fetchAll(PDO::FETCH_ASSOC) as $rental) {
        $total_deductions += $rental['amount'];
    }
    // Leases
    $leases = $conn->prepare("SELECT amount FROM tbllease_purchase_payments WHERE payroll_id = ?");
    $leases->execute([$entry['id']]);
    foreach ($leases->fetchAll(PDO::FETCH_ASSOC) as $lease) {
        $total_deductions += $lease['amount'];
    }
    $contract_gross = $entry['contract_gross'];
    $net_pay = $contract_gross + $total_additions - $total_deductions;
    $recentPayments[] = [
        'id' => $entry['id'],
        'pay_period' => $entry['period'],
        'contract_gross' => '$' . number_format($contract_gross, 2),
        'additions' => '$' . number_format($total_additions, 2),
        'deductions' => '$' . number_format($total_deductions, 2),
        'net_pay' => '$' . number_format($net_pay, 2),
        'status' => 'Finalized',
        'date' => $entry['payment_date']
    ];
}

$headers = [
    'id' => 'ID',
    'pay_period' => 'Pay Period',
    'contract_gross' => 'Contract Gross',
    'additions' => 'Additions',
    'deductions' => 'Deductions',
    'net_pay' => 'Net Pay',
    'status' => 'Status',
    'date' => 'Finalized Date'
];
$actions = [
    [
        'text' => 'View Details',
        'icon' => 'fa-eye',
        'type' => 'primary',
        'href' => 'view_payroll.php?id=:id'
    ]
];

$quickActions = [
    [
        'title' => 'View Weekly Statement',
        'description' => 'Check your current week\'s earnings and deductions',
        'icon' => 'fa-calendar-week',
        'href' => '../../../pages/driver/page/weekly-statement.php',
        'color' => 'var(--neon-primary)'
    ],
    [
        'title' => 'Download Pay Stubs',
        'description' => 'Access your payment history and documents',
        'icon' => 'fa-file-download',
        'href' => '../../../pages/driver/page/pay-stub.php',
        'color' => 'var(--neon-secondary)'
    ]
];
?>
<?php include_once '../includes/quote_of_the_day.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management - Driver Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <div class="page-container">
        <?php renderPageHeader('Payroll Management', 'View and manage your earnings and payments'); ?>

        <!-- Quick Actions Grid -->
        <div class="quick-actions-grid">
            <?php foreach ($quickActions as $action): ?>
                <a href="<?php echo $action['href']; ?>" class="quick-action-card">
                    <div class="quick-action-icon" style="color: <?php echo $action['color']; ?>">
                        <i class="fas <?php echo $action['icon']; ?>"></i>
                    </div>
                    <div class="quick-action-content">
                        <h3><?php echo $action['title']; ?></h3>
                        <p><?php echo $action['description']; ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php
        // Current Week Summary
        if ($current_week_summary) {
            $weekSummaryContent = '
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-value">$' . number_format($current_week_summary['contract_gross'], 2) . '</div>
                        <div class="summary-label">Contract Gross</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$' . number_format($current_week_summary['total_additions'], 2) . '</div>
                        <div class="summary-label">Additions</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$' . number_format($current_week_summary['total_deductions'], 2) . '</div>
                        <div class="summary-label">Deductions</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$' . number_format($current_week_summary['net_pay'], 2) . '</div>
                        <div class="summary-label">Net Pay</div>
                    </div>
                </div>';
        } else {
            $weekSummaryContent = '
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-value">$0.00</div>
                        <div class="summary-label">Contract Gross</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$0.00</div>
                        <div class="summary-label">Additions</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$0.00</div>
                        <div class="summary-label">Deductions</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-value">$0.00</div>
                        <div class="summary-label">Net Pay</div>
                    </div>
                </div>';
        }

        renderCard('Latest Payroll Summary', $weekSummaryContent, 'fa-chart-line');
        ?>

        <?php
        // Total Payroll Summary (All Time)
        $totalSummaryContent = '
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-value">' . $total_entries . '</div>
                    <div class="summary-label">Total Entries</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">$' . number_format($total_gross, 2) . '</div>
                    <div class="summary-label">Total Gross</div>
                </div>
                <div class="summary-item">
                    <div class="summary-value">$' . number_format($total_deductions, 2) . '</div>
                    <div class="summary-label">Total Deductions</div>
                </div>
                <div class="summary-item total-net">
                    <div class="summary-value">$' . number_format($total_net, 2) . '</div>
                    <div class="summary-label">Total Net Pay</div>
                </div>
            </div>';

        renderCard('Total Payroll Summary (All Time)', $totalSummaryContent, 'fa-calculator');
        ?>

        <?php if (empty($recentPayments)): ?>
            <div class="card">
                <div class="no-data-message">
                    <i class="fas fa-info-circle"></i>
                    <h3>No Payroll Records Found</h3>
                    <p>You don't have any finalized payroll entries yet. Once your payroll is processed and finalized by the administrator, it will appear here.</p>
                </div>
            </div>
        <?php else: ?>
            <?php renderTable($headers, $recentPayments, $actions); ?>
        <?php endif; ?>
    </div>

    <style>
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .quick-action-card {
            display: flex;
            align-items: center;
            padding: 1.5rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
        }

        .quick-action-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            border-color: var(--neon-primary);
        }

        .quick-action-icon {
            font-size: 2rem;
            margin-right: 1.5rem;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
        }

        .quick-action-content h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.1rem;
            color: var(--text-primary);
        }

        .quick-action-content p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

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

        .summary-item.total-net {
            background: linear-gradient(135deg, var(--neon-primary), var(--neon-secondary));
            color: white;
        }

        .summary-item.total-net .summary-value {
            color: white;
        }

        .summary-item.total-net .summary-label {
            color: rgba(255, 255, 255, 0.9);
        }

        /* Action button styling */
        .action-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--neon-primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            margin-right: 0.5rem;
        }

        .action-button:hover {
            background: var(--neon-secondary);
            transform: translateY(-1px);
            color: white;
            text-decoration: none;
        }

        .action-button.secondary {
            background: var(--glass-bg);
            color: var(--text-primary);
            border: 1px solid var(--glass-border);
        }

        .action-button.secondary:hover {
            background: var(--neon-secondary);
            color: white;
            border-color: var(--neon-secondary);
        }

        /* No data message */
        .no-data-message {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-secondary);
        }

        .no-data-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .no-data-message h3 {
            margin: 0 0 1rem 0;
            color: var(--text-primary);
            font-size: 1.5rem;
        }

        .no-data-message p {
            margin: 0;
            font-size: 1rem;
            line-height: 1.6;
            max-width: 500px;
            margin: 0 auto;
        }
    </style>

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

</html>

