<?php
session_start();
require_once __DIR__ . '/../../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../../sign-in.php");
    exit();
}

require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';

$driver_id = $_SESSION['driver_id'];
$driver_name = $_SESSION['driver_name'] ?? 'Driver';

// Get current week dates (Sunday to Saturday) based on EST
$timezone = new DateTimeZone('America/New_York'); // EST/EDT
$today = new DateTime('now', $timezone);
$current_week_start = clone $today;

// If today is Sunday, use today. Otherwise, go back to the most recent Sunday
if ($current_week_start->format('w') == 0) {
    // Today is Sunday, use today
} else {
    // Go back to the most recent Sunday
    $current_week_start->modify('last sunday');
}

$current_week_end = clone $current_week_start;
$current_week_end->modify('+6 days');

// Get driver's current week expenses
$current_expenses = [];
$total_expected = 0;

try {
    $stmt = $conn->prepare("
        SELECT de.*, dei.expense_name, dei.amount, dei.is_repeated
        FROM tbl_driver_expenses de
        JOIN tbl_driver_expense_items dei ON de.id = dei.driver_expense_id
        WHERE de.driver_id = ? 
        AND de.week_start_date = ? 
        AND de.status = 'active'
        ORDER BY dei.created_at ASC
    ");
    $stmt->execute([$driver_id, $current_week_start->format('Y-m-d')]);
    $current_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate total expected amount
    foreach ($current_expenses as $expense) {
        $total_expected += floatval($expense['amount']);
    }
} catch (Exception $e) {
    $error_message = "Error loading expenses: " . $e->getMessage();
}

// Get recent expense history (last 4 weeks)
$recent_expenses = [];
try {
    $stmt = $conn->prepare("
        SELECT de.*, 
               COUNT(dei.id) as item_count,
               SUM(dei.amount) as total_amount
        FROM tbl_driver_expenses de
        LEFT JOIN tbl_driver_expense_items dei ON de.id = dei.driver_expense_id
        WHERE de.driver_id = ? 
        AND de.week_start_date < ?
        GROUP BY de.id
        ORDER BY de.week_start_date DESC
        LIMIT 4
    ");
    $stmt->execute([$driver_id, $current_week_start->format('Y-m-d')]);
    $recent_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Silently handle error
}

// Get current theme
$current_content_theme = $_SESSION['content_theme'] ?? 'default';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Expense - Driver Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Theme variables for content - using default cyber theme */
        :root {
            --neon-primary: #00f3ff;
            --neon-secondary: #9d00ff;
            --dark-bg: #0a0a1f;
            --card-bg: rgba(16, 16, 40, 0.6);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
            --neon-blue: #00f3ff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            background: var(--dark-bg);
            margin-left: 280px;
            color: #fff;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 20%, rgba(0, 243, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(157, 0, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .dashboard-container {
            padding: 2rem;
            position: relative;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            position: relative;
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            color: #ffffff;
            margin-bottom: 0.5rem;
            position: relative;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.5);
        }

        .welcome-section h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, var(--neon-blue), transparent);
        }

        .welcome-section p {
            color: #a0aec0;
            font-size: 1.1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 1.8rem;
            border-radius: 16px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 243, 255, 0.1);
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card h3 {
            color: #a0aec0;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stat-card h3 i {
            color: var(--neon-blue);
        }

        .stat-card .value {
            font-size: 2.2rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 1rem;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
        }

        .expense-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .expense-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 243, 255, 0.1);
        }

        .expense-item:last-child {
            margin-bottom: 0;
        }

        .history-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 1.8rem;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .history-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 243, 255, 0.1);
        }

        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .status-active {
            background: rgba(72, 187, 120, 0.2);
            color: #48bb78;
            border: 1px solid rgba(72, 187, 120, 0.3);
        }

        .status-expired {
            background: rgba(245, 101, 101, 0.2);
            color: #f56565;
            border: 1px solid rgba(245, 101, 101, 0.3);
        }

        .status-repeated {
            background: rgba(66, 153, 225, 0.2);
            color: #4299e1;
            border: 1px solid rgba(66, 153, 225, 0.3);
        }

        .no-expenses {
            text-align: center;
            padding: 3rem 2rem;
            color: #a0aec0;
        }

        .no-expenses i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            opacity: 0.5;
            color: var(--neon-blue);
        }

        .table {
            color: #fff;
        }

        .table thead th {
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: #a0aec0;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 0.8rem;
        }

        .table tbody tr {
            background: rgba(255, 255, 255, 0.02);
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: scale(1.01);
        }

        .table tbody td {
            border: none;
            padding: 1rem 0.75rem;
            vertical-align: middle;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .info-item {
            background: rgba(255, 255, 255, 0.03);
            padding: 1.2rem;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .info-item h5 {
            color: var(--neon-blue);
            font-size: 1rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-item p {
            color: #a0aec0;
            font-size: 0.9rem;
            margin: 0;
        }

        .week-period {
            background: rgba(0, 243, 255, 0.1);
            border: 1px solid rgba(0, 243, 255, 0.2);
            border-radius: 8px;
            padding: 0.8rem 1rem;
            color: var(--neon-blue);
            font-weight: 500;
        }

        .trend {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            width: fit-content;
        }

        .trend.positive {
            color: #48bb78;
            background: rgba(72, 187, 120, 0.1);
        }

        .trend.negative {
            color: #f56565;
            background: rgba(245, 101, 101, 0.1);
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <div class="dashboard-header">
            <div class="welcome-section">
                <h1><i class="fas fa-receipt"></i> My Expense</h1>
                <p>View your expected expenses for this week</p>
            </div>
        </div>

        <!-- Current Week Expected Expenses -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><i class="fas fa-calendar-week"></i> This Week Expected Expenses</h3>
                <div class="value">$<?php echo number_format($total_expected, 2); ?></div>
                <div class="week-period">
                    <?php echo $current_week_start->format('M d, Y'); ?> - <?php echo $current_week_end->format('M d, Y'); ?>
                </div>
            </div>

            <div class="stat-card">
                <h3><i class="fas fa-list"></i> Total Items</h3>
                <div class="value"><?php echo count($current_expenses); ?></div>
                <div class="trend positive">
                    <i class="fas fa-chart-line"></i>
                    Current Week
                </div>
            </div>

            <div class="stat-card">
                <h3><i class="fas fa-history"></i> Recent History</h3>
                <div class="value"><?php echo count($recent_expenses); ?></div>
                <div class="trend">
                    <i class="fas fa-clock"></i>
                    Past 4 Weeks
                </div>
            </div>
        </div>

        <!-- Expense Items -->
        <div class="history-card">
            <h3><i class="fas fa-list-alt"></i> Current Week Expense Items</h3>

            <?php if (empty($current_expenses)): ?>
                <div class="no-expenses">
                    <i class="fas fa-inbox"></i>
                    <h4>No expenses set for this week</h4>
                    <p>Your accounting team hasn't set any expenses for you this week.</p>
                </div>
            <?php else: ?>
                <div class="expense-items">
                    <?php
                    $grouped_expenses = [];
                    foreach ($current_expenses as $expense) {
                        $grouped_expenses[$expense['expense_name']] = [
                            'amount' => $expense['amount'],
                            'is_repeated' => $expense['is_repeated']
                        ];
                    }

                    foreach ($grouped_expenses as $expense_name => $details):
                    ?>
                        <div class="expense-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($expense_name); ?></h5>
                                    <?php if ($details['is_repeated']): ?>
                                        <small class="text-info">
                                            <i class="fas fa-redo"></i> Repeats weekly
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="text-end">
                                    <div class="h5 mb-0 text-warning">$<?php echo number_format($details['amount'], 2); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Expense History -->
        <div class="history-card">
            <h3><i class="fas fa-history"></i> Recent Expense History</h3>

            <?php if (empty($recent_expenses)): ?>
                <div class="no-expenses">
                    <i class="fas fa-clock"></i>
                    <h4>No previous expenses</h4>
                    <p>This is your first week with expense tracking.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Week Period</th>
                                <th>Total Amount</th>
                                <th>Items</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_expenses as $expense): ?>
                                <tr>
                                    <td>
                                        <?php
                                        $start = new DateTime($expense['week_start_date']);
                                        $end = new DateTime($expense['week_end_date']);
                                        echo $start->format('M d') . ' - ' . $end->format('M d, Y');
                                        ?>
                                    </td>
                                    <td>
                                        <strong class="text-warning">$<?php echo number_format($expense['total_amount'], 2); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo $expense['item_count']; ?> items
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($expense['status']) {
                                            case 'active':
                                                $status_class = 'status-active';
                                                break;
                                            case 'expired':
                                                $status_class = 'status-expired';
                                                break;
                                            case 'repeated':
                                                $status_class = 'status-repeated';
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo ucfirst($expense['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Information Card -->
        <div class="history-card">
            <h3><i class="fas fa-info-circle"></i> How It Works</h3>

            <div class="info-grid">
                <div class="info-item">
                    <h5><i class="fas fa-calendar-week"></i> Weekly Reset</h5>
                    <p>Expenses reset every Sunday. Non-repeated expenses expire at the end of the week.</p>
                </div>
                <div class="info-item">
                    <h5><i class="fas fa-redo"></i> Repeated Expenses</h5>
                    <p>Expenses marked as "repeated" will automatically carry over to the next week.</p>
                </div>
                <div class="info-item">
                    <h5><i class="fas fa-eye"></i> View Only</h5>
                    <p>This is a read-only view. Contact accounting to modify your expenses.</p>
                </div>
                <div class="info-item">
                    <h5><i class="fas fa-clock"></i> Real-time Updates</h5>
                    <p>Expenses are updated in real-time by your accounting team.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Auto-refresh every 30 seconds to check for new expenses
        setInterval(function() {
            location.reload();
        }, 30000);

        // Add some interactive effects
        $(document).ready(function() {
            $('.expense-item').hover(
                function() {
                    $(this).css('transform', 'translateY(-2px)');
                    $(this).css('box-shadow', '0 8px 25px rgba(0, 243, 255, 0.2)');
                },
                function() {
                    $(this).css('transform', 'translateY(0)');
                    $(this).css('box-shadow', '0 5px 15px rgba(0, 243, 255, 0.1)');
                }
            );
        });
    </script>
</body>

</html>

