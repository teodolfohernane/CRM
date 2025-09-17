<?php
// pages/dispatch/dashboard.php
// Modern, company-branded Dispatch Dashboard
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow access if user_type is 'dispatch' (tbladmin)
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'dispatch') {
    header("Location: ../sign-in.php");
    exit();
}

// Get the appropriate user ID based on user type
$user_id = $_SESSION['admin_id'] ?? null;

if (!$user_id) {
    header("Location: ../sign-in.php");
    exit();
}
// Add this at the very top of the file, before any usage of $filter_start or $filter_end
$filter_start = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$filter_end = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Add this at the very top of the file, before any usage of $tuesday or $monday
$tuesday = new DateTime('last tuesday');
$monday = clone $tuesday;
$monday->modify('+6 days');

// Fetch counts from database
try {
    // Count active loads (not delivered or completed)
    $active_loads_query = "SELECT COUNT(*) as count FROM tbldispatch WHERE load_status NOT IN ('Delivered', 'Completed') AND is_deleted = 0 AND created_by = 'dispatch'";
    $active_loads_stmt = $conn->query($active_loads_query);
    $active_loads_count = $active_loads_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count completed loads (delivered or completed)
    $completed_loads_query = "SELECT COUNT(*) as count FROM tbldispatch WHERE load_status IN ('Delivered', 'Completed') AND is_deleted = 0 AND created_by = 'dispatch'";
    $completed_loads_stmt = $conn->query($completed_loads_query);
    $completed_loads_count = $completed_loads_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count total drivers
    $drivers_query = "SELECT COUNT(*) as count FROM tbluser WHERE user_type = 'driver'";
    $drivers_stmt = $conn->query($drivers_query);
    $drivers_count = $drivers_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count total loads (both open and delivered/completed)
    $total_loads_query = "SELECT COUNT(*) as count FROM tbldispatch WHERE is_deleted = 0 AND created_by = 'dispatch'";
    $total_loads_stmt = $conn->query($total_loads_query);
    $total_loads_count = $total_loads_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count pending loads (status = 'Pending')
    $pending_loads_query = "SELECT COUNT(*) as count FROM tbldispatch WHERE load_status = 'Pending' AND is_deleted = 0 AND created_by = 'dispatch'";
    $pending_loads_stmt = $conn->query($pending_loads_query);
    $pending_loads_count = $pending_loads_stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Count loads by status for more detailed breakdown
    $status_breakdown_query = "SELECT load_status, COUNT(*) as count FROM tbldispatch WHERE is_deleted = 0 AND created_by = 'dispatch' GROUP BY load_status";
    $status_breakdown_stmt = $conn->query($status_breakdown_query);
    $status_breakdown = [];
    while ($row = $status_breakdown_stmt->fetch(PDO::FETCH_ASSOC)) {
        $status_breakdown[$row['load_status']] = $row['count'];
    }

    // Calculate current week (Tuesday to Monday)
    $today = new DateTime();
    $dow = (int)$today->format('w'); // 0 (Sun) - 6 (Sat)
    // Find most recent Tuesday
    $days_since_tuesday = ($dow >= 2) ? $dow - 2 : 6; // 2 = Tuesday
    $tuesday = clone $today;
    $tuesday->modify("-{$days_since_tuesday} days");
    $tuesday->setTime(0, 0, 0);
    // Find next Monday (end of week)
    $days_until_monday = ($dow <= 1) ? 1 - $dow : 8 - $dow; // 1 = Monday
    $monday = clone $tuesday;
    $monday->modify('+6 days');
    $monday->setTime(23, 59, 59);

    // Query for weekly income (rate_usd) for Delivered/Completed only
    $income_query = $conn->prepare("SELECT SUM(rate_usd) as weekly_income FROM tbldispatch WHERE is_deleted = 0 AND load_status IN ('Delivered', 'Completed') AND created_by = 'dispatch' AND created_at BETWEEN :start AND :end");
    $income_query->execute([
        ':start' => $tuesday->format('Y-m-d 00:00:00'),
        ':end' => $monday->format('Y-m-d 23:59:59'),
    ]);
    $weekly_income = $income_query->fetch(PDO::FETCH_ASSOC)['weekly_income'];
    if ($weekly_income === null || $weekly_income == 0) {
        // Fallback: show all-time income if this week is zero
        $alltime_query = $conn->query("SELECT SUM(rate_usd) as total_income FROM tbldispatch WHERE is_deleted = 0 AND load_status IN ('Delivered', 'Completed') AND created_by = 'dispatch'");
        $weekly_income = $alltime_query->fetch(PDO::FETCH_ASSOC)['total_income'] ?? 0;
        $income_note = "(All Time)";
    } else {
        $income_note = "(This Week)";
    }

    // Date filter logic
    $filtered_income = null;
    $filter_note = '';
    if ($filter_start && $filter_end) {
        try {
            $stmt = $conn->prepare("SELECT SUM(rate_usd) as filtered_income FROM tbldispatch WHERE is_deleted = 0 AND load_status IN ('Delivered', 'Completed') AND created_by = 'dispatch' AND created_at BETWEEN :start AND :end");
            $stmt->execute([
                ':start' => $filter_start . ' 00:00:00',
                ':end' => $filter_end . ' 23:59:59',
            ]);
            $filtered_income = $stmt->fetch(PDO::FETCH_ASSOC)['filtered_income'] ?? 0;
            $filter_note = "($filter_start to $filter_end)";
        } catch (Exception $e) {
            $filtered_income = 0;
            $filter_note = '(Invalid Range)';
        }
    }

    // Fetch latest quote of the day
    $latest_quote = [
        'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
        'author' => 'Albert Schweitzer',
        'image' => ''
    ];
    $stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
    if ($row = $stmt->fetch()) {
        $latest_quote = $row;
    }

    // Fetch dispatch user's name for personalized welcome
    $dispatch_name = '';
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $dispatch_name = $row['name'];
        }
    }

    // After fetching $dispatch_name, add fetch for personal notes
    $personal_notes = [];
    if (isset($_SESSION['user_id'])) {
        $current_user_id = $_SESSION['user_id'];
        $notes_stmt = $conn->prepare(
            "SELECT id, content, reminder_time, time_unit, created_at 
             FROM tblusernotes 
             WHERE user_id = ? AND status = 'active'
             ORDER BY created_at DESC LIMIT 3"
        );
        $notes_stmt->execute([$current_user_id]);
        $personal_notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // After fetching $dispatch_name, add fetch for personal notes count
    $personal_notes_count = 0;
    if (isset($_SESSION['user_id'])) {
        $current_user_id = $_SESSION['user_id'];
        $notes_stmt = $conn->prepare(
            "SELECT COUNT(*) as count FROM tblusernotes WHERE user_id = ? AND status = 'active'"
        );
        $notes_stmt->execute([$current_user_id]);
        $personal_notes_count = $notes_stmt->fetchColumn();
    }
} catch (Exception $e) {
    // Set default values if there's an error
    $active_loads_count = 0;
    $completed_loads_count = 0;
    $drivers_count = 0;
    $pending_loads_count = 0;
    $total_loads_count = 0;
    $status_breakdown = [];
    $weekly_income = 0;
    $filtered_income = null;
    $filter_note = '';
    $latest_quote = [
        'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
        'author' => 'Albert Schweitzer',
        'image' => ''
    ];
    $dispatch_name = ''; // Ensure dispatch_name is also reset on error
    $personal_notes = []; // Ensure personal_notes is also reset on error
    $personal_notes_count = 0; // Ensure personal_notes_count is also reset on error

    // Log the error for debugging (you can remove this in production)
    error_log("Dashboard database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dispatch Dashboard</title>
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

        .company-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 0.75rem;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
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

        .summary-card {
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.55);
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.2rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            min-width: 0;
            min-height: 180px;
            width: 100%;
            max-width: 480px;
            backdrop-filter: blur(8px);
            transition: transform 0.15s, box-shadow 0.15s;
        }
        @media (max-width: 767px) {
            .summary-card {
                padding: 1.2rem 0.7rem;
                max-width: 100%;
            }
        }
        .summary-card:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 40px rgba(44, 62, 80, 0.16);
        }

        .summary-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            color: #fff;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
        }

        .icon-blue {
            background: linear-gradient(135deg, #3a86ff 0%, #4361ee 100%);
        }

        .icon-green {
            background: linear-gradient(135deg, #43ea7f 0%, #2ecc40 100%);
        }

        .icon-orange {
            background: linear-gradient(135deg, #ffbe0b 0%, #ff9800 100%);
        }

        .icon-pink {
            background: linear-gradient(135deg, #ff006e 0%, #eebbc3 100%);
        }

        .icon-purple {
            background: linear-gradient(135deg, #a259ff 0%, #6a82fb 100%);
        }

        .summary-label {
            font-size: 1.05rem;
            color: #4f5d75;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
        }

        .quick-actions {
            display: flex;
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        .quick-action {
            flex: 1;
            background: rgba(255, 255, 255, 0.65);
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(44, 62, 80, 0.10);
            padding: 2rem 1.2rem;
            text-align: center;
            transition: transform 0.15s, box-shadow 0.15s;
            cursor: pointer;
            backdrop-filter: blur(6px);
        }

        .quick-action:hover {
            transform: translateY(-4px) scale(1.03);
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.16);
        }

        .quick-action i {
            font-size: 2.2rem;
            margin-bottom: 0.7rem;
            color: #3a86ff;
        }

        .quick-action .label {
            font-size: 1.1rem;
            font-weight: 600;
            color: #232946;
        }

        .status-card {
            transition: transform 0.15s, box-shadow 0.15s;
            border-radius: 12px;
        }

        .status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44, 62, 80, 0.12);
        }

        .summary-card.disabled {
            opacity: 0.7;
            pointer-events: none;
            cursor: not-allowed !important;
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
                padding: 1rem;
                border-radius: 0 0 24px 24px;
            }

            .hero-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .quick-actions {
                flex-direction: column;
                gap: 1.2rem;
            }
        }
        
        /* Message notification badge styles */
        .sidebar .nav-link {
            position: relative;
        }
        
        .sidebar .nav-link .badge {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.7rem;
            padding: 0.25em 0.5em;
            min-width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>

<body>
    <!-- Message Notification Bar -->
    <?php include 'includes/message_notification.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <!-- Hero Header -->
                <div class="hero-header mb-4 mt-4">
                    <img src="https://cdn-icons-png.flaticon.com/512/1048/1048314.png" alt="Company Logo" class="company-logo">
                    <div>
                        <div class="hero-title">Welcome, <?php echo htmlspecialchars($dispatch_name ?: 'Dispatch User'); ?></div>
                        <div class="hero-welcome">Manage Your Dashboard</div>
                    </div>
                </div>
                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-12 col-md-3">
                        <div class="summary-card" onclick="window.location.href='management.php#open-loads'" style="cursor: pointer;">
                            <div class="summary-icon icon-blue"><i class="fas fa-truck"></i></div>
                            <div>
                                <div class="summary-label">Active Loads</div>
                                <div class="summary-value"><?php echo $active_loads_count; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="summary-card" onclick="window.location.href='management.php#delivered'" style="cursor: pointer;">
                            <div class="summary-icon icon-green"><i class="fas fa-check-circle"></i></div>
                            <div>
                                <div class="summary-label">Complete Loads</div>
                                <div class="summary-value"><?php echo $completed_loads_count; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="summary-card" onclick="window.location.href='management.php'" style="cursor: pointer;">
                            <div class="summary-icon icon-orange"><i class="fas fa-truck-loading"></i></div>
                            <div>
                                <div class="summary-label">Driver/Carrier</div>
                                <div class="summary-value"><?php echo $total_loads_count; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="summary-card" onclick="window.location.href='management.php'" style="cursor: pointer;">
                            <div class="summary-icon icon-pink"><i class="fas fa-clock"></i></div>
                            <div>
                                <div class="summary-label">Pending Dispatches</div>
                                <div class="summary-value"><?php echo $pending_loads_count; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="summary-card" onclick="window.location.href='notes.php'" style="cursor: pointer;">
                            <div class="summary-icon icon-purple"><i class="fas fa-sticky-note"></i></div>
                            <div>
                                <div class="summary-label">My Notes</div>
                                <div class="summary-value"><?php echo $personal_notes_count; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Statistics Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card" style="border-radius: 20px; background: rgba(255,255,255,0.7); box-shadow: 0 8px 32px rgba(44,62,80,0.10);">
                            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-chart-bar me-2"></i>Load Status Breakdown</h5>
                                <div class="d-flex align-items-center gap-3">
                                    <small class="text-muted">Last updated: <?php echo date('M j, Y g:i A'); ?></small>
                                    <button class="btn btn-outline-primary btn-sm" onclick="location.reload()">
                                        <i class="fas fa-sync-alt me-1"></i>Refresh
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <div class="text-center p-3 rounded status-card" style="background: rgba(58, 134, 255, 0.1);">
                                            <div class="h4 mb-1 text-primary"><?php echo $total_loads_count; ?></div>
                                            <div class="text-muted small">Total Loads</div>
                                        </div>
                                    </div>
                                    <?php if (!empty($status_breakdown)): ?>
                                        <?php foreach ($status_breakdown as $status => $count): ?>
                                            <div class="col-md-3 mb-3">
                                                <div class="text-center p-3 rounded status-card" style="background: rgba(67, 234, 127, 0.1);">
                                                    <div class="h4 mb-1 text-success"><?php echo $count; ?></div>
                                                    <div class="text-muted small"><?php echo ucfirst($status); ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Income Filter Form -->
                <div class="row mb-4">
                    <div class="col-12 col-md-6 col-lg-5 col-xl-4">
                        <div class="summary-card<?php echo ($filter_start && $filter_end) ? ($filtered_income == 0 ? ' disabled' : '') : ($weekly_income == 0 ? ' disabled' : ''); ?>" style="<?php echo ($filter_start && $filter_end) ? ($filtered_income == 0 ? 'cursor: not-allowed;' : 'cursor: pointer;') : ($weekly_income == 0 ? 'cursor: not-allowed;' : 'cursor: pointer;'); ?> background: rgba(255,255,255,0.7); width:100%; max-width:480px; min-width:0; min-height:180px;" title="Total income (Rate USD) for this week (Tuesday-Monday) or filtered range">
                            <div class="summary-icon" style="background: linear-gradient(135deg, #6a82fb 0%, #fc5c7d 100%);"><i class="fas fa-dollar-sign"></i></div>
                            <div style="width:100%;">
                                <div class="summary-label">
                                    Income 
                                    <?php 
                                    if ($filter_start && $filter_end) {
                                        echo "($filter_start to $filter_end)";
                                    } else {
                                        echo isset($income_note) ? $income_note : '(This Week)';
                                    }
                                    ?>
                                </div>
                                <div class="summary-value">$
                                    <?php
                                    if ($filter_start && $filter_end) {
                                        echo number_format($filtered_income, 2);
                                    } else {
                                        echo number_format($weekly_income, 2);
                                    }
                                    ?>
                                </div>
                                <?php if (!$filter_start && !$filter_end): ?>
                                    <div class="text-muted small" style="font-size:0.95rem;">From <?php echo $tuesday->format('M d'); ?> to <?php echo $monday->format('M d'); ?></div>
                                <?php endif; ?>
                                <form method="get" class="mt-3 row g-2 align-items-end flex-md-nowrap flex-wrap" style="max-width: 100%;">
                                    <div class="col-12 col-md-auto">
                                        <label for="start_date" class="form-label mb-0">Start</label>
                                        <input type="date" id="start_date" name="start_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filter_start); ?>">
                                    </div>
                                    <div class="col-12 col-md-auto">
                                        <label for="end_date" class="form-label mb-0">End</label>
                                        <input type="date" id="end_date" name="end_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filter_end); ?>">
                                    </div>
                                    <div class="col-12 col-md-auto d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary btn-sm" style="min-width: 70px;">Filter</button>
                                    <?php if ($filter_start && $filter_end): ?>
                                            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm ms-2" style="min-width: 70px;">Reset</a>
                                    <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Debug Output for Income Filter -->
                <?php if ($filter_start && $filter_end): ?>
                    <div class="alert alert-info mt-2">
                        <strong>DEBUG:</strong> Filtering from <code><?php echo htmlspecialchars($filter_start); ?></code> to <code><?php echo htmlspecialchars($filter_end); ?></code><br>
                        Filtered income: <code><?php echo htmlspecialchars($filtered_income); ?></code>
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setLoadModalTitle(title) {
            document.getElementById('loadModalLabel').textContent = title;
        }

        // Auto-refresh dashboard data every 30 seconds
        let refreshInterval;

        function startAutoRefresh() {
            refreshInterval = setInterval(() => {
                // Only refresh if the page is visible
                if (!document.hidden) {
                    location.reload();
                }
            }, 30000); // 30 seconds
        }

        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        }

        // Start auto-refresh when page loads
        document.addEventListener('DOMContentLoaded', function() {
            startAutoRefresh();

            // Stop auto-refresh when page becomes hidden
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    stopAutoRefresh();
                } else {
                    startAutoRefresh();
                }
            });
        });

        // Add click animations to cards
        document.querySelectorAll('.summary-card').forEach(card => {
            card.addEventListener('click', function() {
                // Add a brief animation effect
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    </script>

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
                console.log('Attempting to play notification sound...');
                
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
                const currentUserId = <?php echo json_encode($_SESSION['admin_id'] ?? null); ?>;
                const currentUserType = <?php echo json_encode($_SESSION['user_type'] ?? 'dispatch'); ?>;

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