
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

// Fetch the most recent finalized payroll record (get ID too)
$stmt = $conn->prepare("SELECT id, net_pay, total_deductions, contract_gross, settlement_week FROM tblpayroll WHERE driver_id = ? AND status = 'Finalized' ORDER BY settlement_week DESC LIMIT 1");
$stmt->execute([$driver_id]);
$latest_payroll = $stmt->fetch(PDO::FETCH_ASSOC);

$payroll_id = $latest_payroll['id'] ?? null;
$contract_gross = $latest_payroll['contract_gross'] ?? 0;
$last_settlement_date = $latest_payroll ? date('M d, Y', strtotime($latest_payroll['settlement_week'])) : 'N/A';

// Calculate total additions for the latest payroll
$total_additions = 0;
if ($payroll_id) {
    $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
    $additions->execute([$payroll_id]);
    foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
        $total_additions += $add['amount'];
    }
}

// Calculate total deductions for the latest payroll (summary + non-duplicate auto/manual)
$total_deductions = 0;
$summary_descriptions = [];
if ($payroll_id) {
    // Loans
    $loan_deductions = $conn->query("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($loan_deductions as $loan) {
        $total_deductions += $loan['payment_amount'];
        $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
    }
    // Tolls
    $toll_deductions = $conn->query("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($toll_deductions as $toll) {
        $total = $toll['total_amount'] + $toll['late_penalty'];
        $total_deductions += $total;
        $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
    }
    // Rentals
    $rental_deductions = $conn->query("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rental_deductions as $rental) {
        $total_deductions += $rental['amount'];
        $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
    }
    // Leases
    $lease_deductions = $conn->query("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($lease_deductions as $lease) {
        $total_deductions += $lease['amount'];
        $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
    }
    // Other deductions (auto/manual, not in summary)
    $deductions = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
    $deductions->execute([$payroll_id]);
    foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $deduction) {
        if (!in_array($deduction['description'], $summary_descriptions)) {
            $total_deductions += $deduction['amount'];
        }
    }
}

// Net pay: contract_gross + total_additions - total_deductions
$net_pay = $contract_gross + $total_additions - $total_deductions;

// Fetch all finalized payrolls for this driver
$payroll_stmt = $conn->prepare("SELECT id, contract_gross FROM tblpayroll WHERE driver_id = ? AND status = 'Finalized'");
$payroll_stmt->execute([$driver_id]);
$payroll_entries = $payroll_stmt->fetchAll(PDO::FETCH_ASSOC);

$all_time_net_pay = 0;
foreach ($payroll_entries as $entry) {
    $payroll_id = $entry['id'];
    $contract_gross = $entry['contract_gross'];
    // Additions
    $total_additions = 0;
    $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
    $additions->execute([$payroll_id]);
    foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
        $total_additions += $add['amount'];
    }
    // Deductions (summary + non-duplicate auto/manual)
    $total_deductions = 0;
    $summary_descriptions = [];
    // Loans
    $loan_deductions = $conn->query("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($loan_deductions as $loan) {
        $total_deductions += $loan['payment_amount'];
        $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
    }
    // Tolls
    $toll_deductions = $conn->query("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($toll_deductions as $toll) {
        $total = $toll['total_amount'] + $toll['late_penalty'];
        $total_deductions += $total;
        $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
    }
    // Rentals
    $rental_deductions = $conn->query("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rental_deductions as $rental) {
        $total_deductions += $rental['amount'];
        $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
    }
    // Leases
    $lease_deductions = $conn->query("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = $payroll_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($lease_deductions as $lease) {
        $total_deductions += $lease['amount'];
        $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
    }
    // Other deductions (auto/manual, not in summary)
    $deductions = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
    $deductions->execute([$payroll_id]);
    foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $deduction) {
        if (!in_array($deduction['description'], $summary_descriptions)) {
            $total_deductions += $deduction['amount'];
        }
    }
    // Net pay for this payroll
    $net_pay = $contract_gross + $total_additions - $total_deductions;
    $all_time_net_pay += $net_pay;
}

?>
<?php include_once '../includes/quote_of_the_day.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Driver Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Theme variables for content */
        :root {
            <?php echo generateThemeCSS($current_content_theme, ''); ?>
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

        .stat-card .trend {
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

        .recent-activity {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: 16px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
        }

        .recent-activity h2 {
            color: #fff;
            margin-bottom: 1.5rem;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .recent-activity h2 i {
            color: var(--neon-blue);
        }

        .activity-list {
            list-style: none;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 1.2rem 0;
            border-bottom: 1px solid var(--glass-border);
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            transform: translateX(10px);
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            background: rgba(0, 243, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.2rem;
            color: var(--neon-blue);
            transition: all 0.3s ease;
        }

        .activity-item:hover .activity-icon {
            background: var(--neon-blue);
            color: var(--dark-bg);
            box-shadow: 0 0 15px var(--neon-blue);
        }

        .activity-details {
            flex: 1;
        }

        .activity-details h4 {
            color: #fff;
            margin-bottom: 0.3rem;
            font-size: 1.1rem;
        }

        .activity-details p {
            color: #a0aec0;
            font-size: 0.9rem;
        }

        .activity-time {
            color: #718096;
            font-size: 0.85rem;
            padding: 0.4rem 0.8rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
        }

        @media (max-width: 768px) {
            body {
                margin-left: 80px;
            }

            .dashboard-container {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .welcome-section h1 {
                font-size: 1.8rem;
            }

            .stat-card .value {
                font-size: 1.8rem;
            }
        }

        /* Animation for cards */
        @keyframes float {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
            }

            100% {
                transform: translateY(0px);
            }
        }

        .stat-card:nth-child(1) {
            animation: float 6s ease-in-out infinite;
        }

        .stat-card:nth-child(2) {
            animation: float 6s ease-in-out infinite 1s;
        }

        .stat-card:nth-child(3) {
            animation: float 6s ease-in-out infinite 2s;
        }

        .stat-card:nth-child(4) {
            animation: float 6s ease-in-out infinite 3s;
        }

        .stat-card:nth-child(5) {
            animation: float 6s ease-in-out infinite 4s;
        }

        /* Reminder card specific styles */
        .reminder-button {
            background: #00f3ff;
            color: #000000 !important;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
            display: inline-block;
            position: relative;
            z-index: 10;
            text-decoration: none;
            font-size: 0.9rem;
            box-shadow: 0 2px 8px rgba(0, 243, 255, 0.3);
        }

        .reminder-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 0 15px #00f3ff;
            background: rgba(0, 243, 255, 0.9);
            color: #000000 !important;
        }

        .reminder-button i {
            margin-right: 0.5rem;
            color: #000000 !important;
        }

        /* Make the reminders card more interactive */
        .stat-card[onclick] {
            cursor: pointer;
            position: relative;
        }

        .stat-card[onclick]:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 243, 255, 0.2);
        }

        .stat-card[onclick]:hover::before {
            opacity: 1;
        }

        /* Theme switcher styles */
        .content-theme-switcher {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            z-index: 100;
        }

        .content-theme-switcher h4 {
            color: #fff;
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
            color: #fff;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .content-theme-form select:hover {
            border-color: var(--neon-primary);
        }

        .content-theme-form select:focus {
            outline: none;
            border-color: var(--neon-primary);
            box-shadow: 0 0 0 2px rgba(0, 243, 255, 0.2);
        }

        .content-theme-form select option {
            background: var(--dark-bg);
            color: #fff;
            padding: 0.8rem;
        }

        @media (max-width: 768px) {
            .content-theme-switcher {
                top: 10px;
                right: 10px;
                padding: 0.8rem;
            }
        }

        /* Reminders Modal Styles */
        .reminders-modal {
            background: var(--card-bg);
            color: #fff;
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(10px);
            border-radius: 16px;
        }

        .reminders-modal .modal-header {
            border-bottom: 1px solid var(--glass-border);
            padding: 1.5rem;
        }

        .reminders-modal .modal-title {
            font-size: 1.4rem;
            background: linear-gradient(90deg, #fff, var(--neon-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .reminders-modal .modal-title i {
            color: var(--neon-blue);
            -webkit-text-fill-color: var(--neon-blue);
        }

        .reminders-modal .modal-body {
            padding: 1.5rem;
            max-height: 70vh;
            overflow-y: auto;
        }

        /* Filter Buttons Styles */
        .reminder-filters {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .reminder-filters .btn-group {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 0.3rem;
            border: 1px solid var(--glass-border);
        }

        .reminder-filters .btn {
            border: none;
            background: transparent;
            color: #a0aec0;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .reminder-filters .btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .reminder-filters .btn.active {
            background: var(--neon-blue);
            color: #000;
            box-shadow: 0 0 15px rgba(0, 243, 255, 0.3);
        }

        .reminder-filters .btn i {
            margin-right: 0.5rem;
        }

        .reminder-filters .badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .reminders-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.2rem;
            margin-bottom: 1rem;
        }

        .reminder-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1.2rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            min-height: 220px;
            display: flex;
            flex-direction: column;
        }

        .reminder-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--neon-blue);
            transition: all 0.3s ease;
        }

        .reminder-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 20px rgba(0, 243, 255, 0.1);
        }

        .reminder-item.critical::before {
            background: #dc3545;
        }

        .reminder-item.medium::before {
            background: #ffc107;
        }

        .reminder-item.low::before {
            background: #17a2b8;
        }

        .reminder-item.lowest::before {
            background: #6c757d;
        }

        .reminder-item.completed {
            opacity: 0.7;
            background: rgba(40, 167, 69, 0.1);
        }

        .reminder-item.completed::before {
            background: #28a745;
        }

        .reminder-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .reminder-content h6 {
            color: #fff;
            margin-bottom: 1rem;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-wrap: break-word;
            hyphens: auto;
        }

        .reminder-meta {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: auto;
        }

        .reminder-meta p {
            color: #a0aec0;
            font-size: 0.85rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .reminder-meta i {
            color: var(--neon-blue);
            width: 16px;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .reminder-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            justify-content: flex-end;
        }

        .reminder-actions .btn {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 6px;
            border: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .reminder-actions .btn-mark-done {
            background: rgba(40, 167, 69, 0.2);
            color: #6bcf7f;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        .reminder-actions .btn-mark-done:hover {
            background: rgba(40, 167, 69, 0.3);
            color: #fff;
            transform: translateY(-1px);
        }

        .reminder-actions .btn-completed {
            background: rgba(40, 167, 69, 0.3);
            color: #fff;
            border: 1px solid rgba(40, 167, 69, 0.5);
            cursor: default;
        }

        .priority-badge {
            position: absolute;
            top: 0.8rem;
            right: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .priority-badge.critical {
            background: rgba(220, 53, 69, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }

        .priority-badge.medium {
            background: rgba(255, 193, 7, 0.2);
            color: #ffd93d;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .priority-badge.low {
            background: rgba(23, 162, 184, 0.2);
            color: #6bcf7f;
            border: 1px solid rgba(23, 162, 184, 0.3);
        }

        .priority-badge.lowest {
            background: rgba(108, 117, 125, 0.2);
            color: #adb5bd;
            border: 1px solid rgba(108, 117, 125, 0.3);
        }

        .priority-badge.completed {
            background: rgba(40, 167, 69, 0.2);
            color: #6bcf7f;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }

        /* Responsive grid for wider modal */
        @media (min-width: 1400px) {
            .reminders-grid {
                grid-template-columns: repeat(5, 1fr);
            }
        }

        @media (max-width: 1399px) and (min-width: 1200px) {
            .reminders-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }

        @media (max-width: 1199px) and (min-width: 992px) {
            .reminders-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 991px) and (min-width: 768px) {
            .reminders-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 767px) {
            .reminders-grid {
                grid-template-columns: 1fr;
            }
        }

        .empty-reminders {
            text-align: center;
            padding: 3rem 1rem;
            color: #a0aec0;
        }

        .empty-reminders i {
            font-size: 3rem;
            color: var(--neon-blue);
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-reminders p {
            font-size: 1.1rem;
            margin: 0;
        }

        /* Modal backdrop */
        .modal-backdrop {
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }

        /* Close button styling */
        .btn-close-white {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        /* Scrollbar styling */
        .modal-body::-webkit-scrollbar {
            width: 6px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 3px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: var(--neon-blue);
            border-radius: 3px;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 243, 255, 0.8);
        }
    </style>
</head>

<body>
    <div class="content-theme-switcher">
        <h4>Content Theme</h4>
        <form method="POST" class="content-theme-form">
            <select name="content_theme" onchange="this.form.submit()">
                <?php foreach ($themes['content'] as $key => $theme): ?>
                    <option value="<?php echo $key; ?>" <?php echo $_SESSION['content_theme'] === $key ? 'selected' : ''; ?>>
                        <?php echo $theme['name']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="change_theme" value="1">
        </form>
    </div>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <div class="welcome-section">
                <h1>Welcome back, <?php echo htmlspecialchars($driver_name); ?>!</h1>
                <p>Your journey dashboard is ready</p>
            </div>
        </div>

        <div class="stats-grid">
            <!-- Net Pay -->
            <div class="stat-card">
                <h3><i class="fas fa-wallet"></i> Last Net Pay</h3>
                <div class="value">$<?php echo number_format($net_pay, 2); ?></div>
                <div class="trend">
                    As of <?php echo $last_settlement_date; ?>
                </div>
            </div>

            <!-- All-Time Net Pay -->
            <div class="stat-card">
                <h3><i class="fas fa-calendar-alt"></i> All-Time Net Pay</h3>
                <div class="value">$<?php echo number_format($all_time_net_pay, 2); ?></div>
                <div class="trend positive">
                    <i class="fas fa-arrow-up"></i>
                    <span>Lifetime Total</span>
                </div>
            </div>

            <!-- Last Gross -->
            <div class="stat-card">
                <h3><i class="fas fa-file-invoice-dollar"></i> Last Gross</h3>
                <div class="value">$<?php echo number_format($contract_gross, 2); ?></div>
                <div class="trend">
                    As of <?php echo $last_settlement_date; ?>
                </div>
            </div>

            <!-- Last Total Deductions -->
            <div class="stat-card">
                <h3><i class="fas fa-tags"></i> Last Total Deductions</h3>
                <div class="value">$<?php echo number_format($total_deductions, 2); ?></div>
                <div class="trend">
                    As of <?php echo $last_settlement_date; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7 mb-4 mb-lg-0">
                <div class="recent-activity">
                    <h2><i class="fas fa-history"></i> Recent Activity</h2>
                    <ul class="activity-list" id="activityList">
                        <!-- Activities will be loaded here -->
                        <li class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-spinner fa-spin"></i>
                            </div>
                            <div class="activity-details">
                                <h4>Loading...</h4>
                                <p>Fetching recent activities</p>
                            </div>
                            <div class="activity-time">Please wait</div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="stat-card" style="cursor: pointer;" onclick="showReminders()">
                    <h3><i class="fas fa-bell"></i> My Reminders</h3>
                    <div class="value" id="remindersCount">0</div>
                    <p style="color: #a0aec0; font-size: 0.9rem; margin-bottom: 1rem;">Reminders sent to you</p>
                    <button class="reminder-button" onclick="event.stopPropagation(); showReminders()">
                        <i class="fas fa-eye"></i> View Reminders
                    </button>
                </div>
            </div>
        </div>

        <!-- Reminders Modal -->
        <div class="modal fade" id="remindersModal" tabindex="-1" aria-labelledby="remindersModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content reminders-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="remindersModalLabel">
                            <i class="fas fa-bell"></i> My Reminders
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- Filter Buttons -->
                        <div class="reminder-filters mb-3">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-primary active" data-filter="pending" onclick="filterReminders('pending')">
                                    <i class="fas fa-clock"></i> Pending
                                    <span class="badge bg-primary ms-1" id="pendingCount">0</span>
                                </button>
                                <button type="button" class="btn btn-outline-success" data-filter="completed" onclick="filterReminders('completed')">
                                    <i class="fas fa-check-circle"></i> Completed
                                    <span class="badge bg-success ms-1" id="completedCount">0</span>
                                </button>
                                <button type="button" class="btn btn-outline-info" data-filter="all" onclick="filterReminders('all')">
                                    <i class="fas fa-list"></i> All
                                    <span class="badge bg-info ms-1" id="totalCount">0</span>
                                </button>
                            </div>
                        </div>
                        <div id="remindersContainer">
                            <!-- Reminders will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentFilter = 'pending';

        function showReminders() {
            loadDriverReminders(currentFilter);
            const modal = new bootstrap.Modal(document.getElementById('remindersModal'));
            modal.show();
        }

        function filterReminders(filter) {
            currentFilter = filter;

            // Update active button
            document.querySelectorAll('.reminder-filters .btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`[data-filter="${filter}"]`).classList.add('active');

            loadDriverReminders(filter);
        }

        function loadDriverReminders(filter = 'pending') {
            fetch(`../../../config/get_driver_reminders.php?status=${filter}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const remindersContainer = document.getElementById('remindersContainer');
                        const remindersCount = document.getElementById('remindersCount');

                        // Update the counts
                        if (data.counts) {
                            document.getElementById('pendingCount').textContent = data.counts.pending_count || 0;
                            document.getElementById('completedCount').textContent = data.counts.completed_count || 0;
                            document.getElementById('totalCount').textContent = data.counts.total || 0;

                            // Update main dashboard count to show pending reminders
                            remindersCount.textContent = data.counts.pending_count || 0;
                        }

                        if (data.reminders.length === 0) {
                            const emptyMessage = filter === 'completed' ? 'No completed reminders found' :
                                filter === 'all' ? 'No reminders found' : 'No pending reminders found';
                            remindersContainer.innerHTML = `
                                    <div class="empty-reminders">
                                        <i class="fas fa-bell-slash"></i>
                                        <p>${emptyMessage}</p>
                                    </div>
                                `;
                            return;
                        }

                        let remindersHTML = '<div class="reminders-grid">';
                        data.reminders.forEach(reminder => {
                            const reminderDate = new Date(reminder.reminder_datetime);
                            const formattedDate = reminderDate.toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit'
                            });

                            const priorityClass = reminder.priority_level.toLowerCase();
                            const isCompleted = reminder.status === 'completed';
                            const itemClass = isCompleted ? `${priorityClass} completed` : priorityClass;
                            const badgeClass = isCompleted ? 'completed' : priorityClass;

                            let actionButton = '';
                            if (isCompleted) {
                                actionButton = `
                                        <div class="reminder-actions">
                                            <button class="btn btn-completed" disabled>
                                                <i class="fas fa-check"></i> Completed
                                            </button>
                                        </div>
                                    `;
                            } else {
                                actionButton = `
                                        <div class="reminder-actions">
                                            <button class="btn btn-mark-done" onclick="markReminderDone(${reminder.id})">
                                                <i class="fas fa-check"></i> Mark as Done
                                            </button>
                                        </div>
                                    `;
                            }

                            remindersHTML += `
                                    <div class="reminder-item ${itemClass}">
                                        <div class="reminder-content">
                                            <h6>${reminder.content}</h6>
                                            <div class="reminder-meta">
                                                <p>
                                                    <i class="fas fa-user"></i>
                                                    ${reminder.sender_name || 'Admin'}
                                                </p>
                                                <p>
                                                    <i class="fas fa-clock"></i>
                                                    ${formattedDate}
                                                </p>
                                                <p>
                                                    <i class="fas fa-calendar"></i>
                                                    ${new Date(reminder.created_at).toLocaleDateString('en-US', {
                                                        year: 'numeric',
                                                        month: 'short',
                                                        day: 'numeric'
                                                    })}
                                                </p>
                                            </div>
                                            ${actionButton}
                                        </div>
                                        <span class="priority-badge ${badgeClass}">
                                            ${isCompleted ? 'COMPLETED' : reminder.priority_level.toUpperCase()}
                                        </span>
                                    </div>
                                `;
                        });
                        remindersHTML += '</div>';

                        remindersContainer.innerHTML = remindersHTML;
                    } else {
                        document.getElementById('remindersContainer').innerHTML = `
                                <div class="empty-reminders">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <p>Error loading reminders: ${data.message}</p>
                                </div>
                            `;
                    }
                })
                .catch(error => {
                    console.error('Error loading reminders:', error);
                    document.getElementById('remindersContainer').innerHTML = `
                            <div class="empty-reminders">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>Error loading reminders. Please try again.</p>
                            </div>
                        `;
                });
        }

        function markReminderDone(reminderId) {
            const formData = new FormData();
            formData.append('reminder_id', reminderId);

            fetch('../../../ajax/mark_reminder_done.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Show success message
                        showNotification('Reminder marked as completed!', 'success');

                        // Reload reminders with current filter
                        loadDriverReminders(currentFilter);
                    } else {
                        showNotification('Error: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error marking reminder as done:', error);
                    showNotification('Error marking reminder as done. Please try again.', 'error');
                });
        }

        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;

            document.body.appendChild(notification);

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // Load reminders count on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadDriverReminders('pending');
            loadDriverActivities();
        });

        function loadDriverActivities() {
            fetch('../../../config/get_driver_activity.php')
                .then(response => response.json())
                .then(data => {
                    const activityList = document.getElementById('activityList');

                    if (data.status === 'success') {
                        if (data.activities.length === 0) {
                            activityList.innerHTML = `
                                    <li class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-info-circle"></i>
                                        </div>
                                        <div class="activity-details">
                                            <h4>No Recent Activity</h4>
                                            <p>No activities found for your account</p>
                                        </div>
                                        <div class="activity-time">-</div>
                                    </li>
                                `;
                            return;
                        }

                        let activitiesHTML = '';
                        data.activities.forEach(activity => {
                            const statusClass = activity.status === 'Paid' ? 'positive' :
                                activity.status === 'Confirmed' ? 'neutral' :
                                activity.status === 'Unconfirmed' ? 'warning' : 'neutral';

                            activitiesHTML += `
                                    <li class="activity-item">
                                        <div class="activity-icon">
                                            <i class="${activity.icon}"></i>
                                        </div>
                                        <div class="activity-details">
                                            <h4>${activity.title}</h4>
                                            <p>${activity.description}</p>
                                        </div>
                                        <div class="activity-time">${activity.time_ago}</div>
                                    </li>
                                `;
                        });

                        activityList.innerHTML = activitiesHTML;
                    } else {
                        activityList.innerHTML = `
                                <li class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div class="activity-details">
                                        <h4>Error Loading Activities</h4>
                                        <p>${data.message}</p>
                                    </div>
                                    <div class="activity-time">Error</div>
                                </li>
                            `;
                    }
                })
                .catch(error => {
                    console.error('Error loading activities:', error);
                    const activityList = document.getElementById('activityList');
                    activityList.innerHTML = `
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="activity-details">
                                    <h4>Error Loading Activities</h4>
                                    <p>Please try again later</p>
                                </div>
                                <div class="activity-time">Error</div>
                            </li>
                        `;
                });
        }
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
                    console.log('🔊 Creating fallback sound...');
                    const tempAudio = new Audio('../tone/messenger.mp3');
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
