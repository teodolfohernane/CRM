<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['driver_id']) || $_SESSION['user_type'] !== 'driver') {
    header("Location: ../sign-in.php");
    exit();
}
require_once '../../config/db_connect.php';

$driver_id = $_SESSION['driver_id'];
$toll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch the toll for this driver
$stmt = $conn->prepare("SELECT t.*, u.name as driver_name FROM tbltolls_violations t JOIN tbluser u ON t.driver_id = u.id WHERE t.id = ? AND t.driver_id = ?");
$stmt->execute([$toll_id, $driver_id]);
$toll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$toll) {
    http_response_code(404);
    echo '<h2 style="color: #dc3545; text-align:center; margin-top:3rem;">Toll/Violation not found or access denied.</h2>';
    exit();
}

function formatStatus($status)
{
    $map = [
        'Unpaid' => ['pending', 'Unpaid'],
        'Paid' => ['paid', 'Paid'],
        'Confirmed' => ['confirmed', 'Confirmed'],
        'Unconfirmed' => ['unconfirmed', 'Unconfirmed']
    ];
    $info = $map[$status] ?? ['pending', $status];
    return '<span class="status-badge ' . $info[0] . '">' . htmlspecialchars($info[1]) . '</span>';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Toll/Violation Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #181c24;
            color: #fff;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        .container {
            max-width: 600px;
            margin: 3rem auto;
            background: var(--card-bg, #232a36);
            border-radius: 16px;
            box-shadow: 0 4px 32px rgba(0, 0, 0, 0.15);
            padding: 2.5rem 2rem 2rem 2rem;
            border: 1px solid var(--glass-border, #2c3440);
        }

        .header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .header i {
            font-size: 2.2rem;
            color: var(--neon-blue, #00f3ff);
        }

        .header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #fff;
        }

        .section {
            margin-bottom: 1.5rem;
            padding-bottom: 1.2rem;
            border-bottom: 1px solid var(--glass-border, #2c3440);
        }

        .section:last-child {
            border-bottom: none;
        }

        .section-title {
            font-size: 1.1rem;
            color: var(--neon-blue, #00f3ff);
            margin-bottom: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .info-label {
            color: #a0aec0;
            font-size: 0.97rem;
        }

        .info-value {
            font-weight: 500;
            color: #fff;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            background: rgba(0, 243, 255, 0.08);
            color: var(--neon-blue, #00f3ff);
            border: 1px solid var(--neon-blue, #00f3ff);
        }

        .status-badge.paid {
            background: rgba(25, 135, 84, 0.2);
            color: #6bcf7f;
            border: 1px solid #198754;
        }

        .status-badge.pending {
            background: rgba(255, 193, 7, 0.2);
            color: #ffd93d;
            border: 1px solid #ffc107;
        }

        .status-badge.confirmed {
            background: rgba(13, 110, 253, 0.2);
            color: #0d6efd;
            border: 1px solid #0d6efd;
        }

        .status-badge.unconfirmed {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid #ffc107;
        }

        .desc-box {
            background: rgba(255, 255, 255, 0.04);
            border-radius: 10px;
            padding: 1rem;
            color: #fff;
            font-size: 1rem;
            margin-top: 0.5rem;
            word-break: break-word;
        }

        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: var(--neon-blue, #00f3ff);
            text-decoration: none;
            font-weight: 500;
            font-size: 1rem;
            transition: color 0.2s;
        }

        .back-link:hover {
            color: #fff;
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-receipt"></i>
            <h2>Toll/Violation Details</h2>
        </div>
        <div class="section">
            <div class="section-title">General Information</div>
            <div class="info-row"><span class="info-label">Invoice #</span><span class="info-value"><?php echo htmlspecialchars($toll['invoice_number']); ?></span></div>
            <div class="info-row"><span class="info-label">Driver</span><span class="info-value"><?php echo htmlspecialchars($toll['driver_name']); ?></span></div>
            <div class="info-row"><span class="info-label">Plate #</span><span class="info-value"><?php echo htmlspecialchars($toll['plate_number']); ?></span></div>
            <div class="info-row"><span class="info-label">Issued By</span><span class="info-value"><?php echo htmlspecialchars($toll['issued_by']); ?></span></div>
        </div>
        <div class="section">
            <div class="section-title">Dates</div>
            <div class="info-row"><span class="info-label">Due Date</span><span class="info-value"><?php echo date('M d, Y', strtotime($toll['due_date'])); ?></span></div>
            <div class="info-row"><span class="info-label">Notice Date</span><span class="info-value"><?php echo date('M d, Y', strtotime($toll['notice_date'])); ?></span></div>
            <div class="info-row"><span class="info-label">Created At</span><span class="info-value"><?php echo date('M d, Y', strtotime($toll['created_at'])); ?></span></div>
        </div>
        <div class="section">
            <div class="section-title">Amounts</div>
            <div class="info-row"><span class="info-label">Base Amount</span><span class="info-value">$<?php echo number_format($toll['total_amount'], 2); ?></span></div>
            <div class="info-row"><span class="info-label">Additional Amount</span><span class="info-value">$<?php echo number_format($toll['additional_amount'], 2); ?></span></div>
            <div class="info-row"><span class="info-label">Late Penalty</span><span class="info-value">$<?php echo number_format($toll['late_penalty'], 2); ?></span></div>
            <div class="info-row" style="font-weight:600;">
                <span class="info-label">Total Due</span>
                <span class="info-value" style="color:var(--neon-blue,#00f3ff); font-size:1.2rem;">$
                    <?php echo number_format($toll['total_amount'] + $toll['additional_amount'] + $toll['late_penalty'], 2); ?>
                </span>
            </div>
        </div>
        <div class="section">
            <div class="section-title">Status & Deduction</div>
            <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo formatStatus($toll['status']); ?></span></div>
            <div class="info-row"><span class="info-label">Deducted</span><span class="info-value"><?php echo htmlspecialchars($toll['is_deducted']); ?></span></div>
        </div>
        <div class="section">
            <div class="section-title">Description</div>
            <div class="desc-box"><?php echo nl2br(htmlspecialchars($toll['description'])); ?></div>
        </div>
        <a href="page/tolls.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Tolls</a>
    </div>
</body>

</html>