<?php
session_start();
require_once '../../../config/db_connect.php';
require_once '../includes/theme-config.php';
require_once '../includes/sidebar.php';

if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header('Location: ../../sign-in.php');
    exit();
}
$driver_id = $_SESSION['driver_id'];

// Fetch violations from safety module (now using safety_alerts table)
$stmt = $conn->prepare('SELECT alert_date, alert_type, description, severity, status, action_taken FROM safety_alerts WHERE driver_id = ? ORDER BY alert_date DESC');
$stmt->execute([$driver_id]);
$violations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Violations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root {
            <?php echo generateThemeCSS($current_content_theme, ''); ?>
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
        .violations-container {
            padding: 2rem;
            position: relative;
            color: var(--text-primary);
        }
        .violations-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .violations-header h1 {
            font-size: 2rem;
            color: var(--text-primary);
            margin: 0;
            text-shadow: 0 0 10px var(--neon-blue, #00f3ff33);
        }
        .violations-header i {
            color: var(--neon-blue);
            font-size: 2rem;
        }
        .violations-card {
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 2px 12px #0001;
            border: 1px solid var(--glass-border);
            padding: 2rem;
            color: var(--text-primary);
        }
        .violations-table {
            width: 100%;
            border-collapse: collapse;
            background: transparent;
            color: var(--text-primary);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 12px #0001;
        }
        .violations-table th, .violations-table td {
            padding: 0.8rem 1.1rem;
            border-bottom: 1px solid var(--glass-border);
            text-align: left;
            color: var(--text-primary);
        }
        .violations-table th {
            background: var(--glass-bg);
            color: var(--neon-blue);
            font-weight: 700;
            font-size: 1rem;
        }
        .violations-table tr:last-child td {
            border-bottom: none;
        }
        .violation-status {
            padding: 0.3em 0.8em;
            border-radius: 8px;
            font-size: 0.9em;
            font-weight: 600;
            background: #ffe066;
            color: #856404;
            display: inline-block;
        }
        .no-violations {
            text-align: center;
            color: var(--table-text);
            font-size: 1.1rem;
            padding: 2rem;
        }
        .content-theme-switcher h4 {
            color: var(--text-primary);
            font-size: 0.9rem;
            margin-bottom: 0.8rem;
            opacity: 0.8;
        }
        .content-theme-form select {
            width: 100%;
            padding: 0.8rem;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .content-theme-form select option {
            background: var(--dark-bg);
            color: var(--text-primary);
            padding: 0.8rem;
        }
        @media (max-width: 900px) {
            body { margin-left: 80px; }
            .violations-container { padding: 1rem; }
        }
    </style>
</head>
<body>
    <div class="violations-container">
        <div class="violations-header">
            <i class="fas fa-gavel"></i>
            <h1>My Violations</h1>
        </div>
        <div class="violations-card">
            <?php if (empty($violations)): ?>
                <div class="no-violations"><i class="fas fa-check-circle"></i> No violations found. Great job!</div>
            <?php else: ?>
                <table class="violations-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Action Taken</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($violations as $v): ?>
                        <tr>
                            <td><?= htmlspecialchars($v['alert_date']) ?></td>
                            <td><?= htmlspecialchars($v['alert_type']) ?></td>
                            <td><?= htmlspecialchars($v['description']) ?></td>
                            <td><?= htmlspecialchars($v['severity']) ?></td>
                            <td><span class="violation-status"><?= htmlspecialchars($v['status']) ?></span></td>
                            <td><?= htmlspecialchars($v['action_taken']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 

