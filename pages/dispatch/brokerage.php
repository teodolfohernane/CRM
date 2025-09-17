<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

// Blacklist modal handler: must be before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['blacklist_broker_id'], $_POST['blacklist_reason'])) {
    $broker_id = (int)$_POST['blacklist_broker_id'];
    $reason = trim($_POST['blacklist_reason']);
    $stmt = $conn->prepare("UPDATE tblbrokers SET is_blacklisted=1, reason=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$reason, $broker_id]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
// Edit broker handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_broker_id'])) {
    $id = (int)$_POST['edit_broker_id'];
    $broker_name = trim($_POST['edit_broker_name'] ?? '');
    $contact_person = trim($_POST['edit_contact_person'] ?? '');
    $phone = trim($_POST['edit_phone'] ?? '');
    $email = trim($_POST['edit_email'] ?? '');
    $mc_dot = trim($_POST['edit_mc_dot'] ?? '');
    $notes = trim($_POST['edit_notes'] ?? '');
    $assigned_dispatcher = trim($_POST['edit_assigned_dispatcher'] ?? '');
    $stmt = $conn->prepare("UPDATE tblbrokers SET broker_name=?, contact_person=?, phone=?, email=?, mc_dot=?, notes=?, assigned_dispatcher=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$broker_name, $contact_person, $phone, $email, $mc_dot, $notes, $assigned_dispatcher, $id]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
require_once __DIR__ . '/../../config/db_connect.php';

// --- Helper: Get current user info ---
$user_id = $_SESSION['user_id'] ?? 0;
$user_type = $_SESSION['user_type'] ?? '';

// --- Handle Add Broker ---
$add_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_broker'])) {
    $broker_name = trim($_POST['broker_name'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mc_dot = trim($_POST['mc_dot'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $approval_status = 'Not Approved';
    $tracking_status = 'Load Pickup';
    $point_of_action = 'Broker Approval Pending';
    $assigned_dispatcher = trim($_POST['assigned_dispatcher'] ?? '');
    $is_blacklisted = 0;
    if ($broker_name) {
        // Insert with all required columns in correct order (except id, which is auto-increment)
        $stmt = $conn->prepare("INSERT INTO tblbrokers (broker_name, contact_person, phone, email, mc_dot, notes, approval_status, tracking_status, point_of_action, created_by, created_by_type, created_at, updated_at, assigned_dispatcher, is_blacklisted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?, ?)");
        $stmt->execute([
            $broker_name, $contact_person, $phone, $email, $mc_dot, $notes,
            $approval_status, $tracking_status, $point_of_action,
            $user_id, $user_type,
            $assigned_dispatcher, $is_blacklisted
        ]);
        $add_msg = '<div class="alert alert-success">Broker added successfully.</div>';
    } else {
        $add_msg = '<div class="alert alert-danger">Broker Name is required.</div>';
    }
}

// --- Handle Approve, Edit, Blacklist, Restore, Delete (simplified for demo) ---
if (isset($_POST['action']) && isset($_POST['broker_id'])) {
    $broker_id = (int)$_POST['broker_id'];
    $stmt = $conn->prepare("SELECT approval_status, tracking_status, point_of_action FROM tblbrokers WHERE id=?");
    $stmt->execute([$broker_id]);
    $current_status = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt = $conn->prepare("SELECT notes FROM tblbrokers WHERE id=?");
    $stmt->execute([$broker_id]);
    $current_notes = $stmt->fetchColumn();
    // Use correct order and count for tblbroker_audit
    if ($_POST['action'] === 'approve') {
        $new_status = 'Approved';
        $stmt = $conn->prepare("INSERT INTO tblbroker_audit (broker_id, action, old_status, new_status, old_tracking, new_tracking, old_point, new_point, old_notes, new_notes, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $broker_id, 'Approve',
            $current_status['approval_status'], $new_status,
            $current_status['tracking_status'], $current_status['tracking_status'],
            $current_status['point_of_action'], $current_status['point_of_action'],
            $current_notes, $current_notes,
            $user_id, $user_type
        ]);
        $conn->prepare("UPDATE tblbrokers SET approval_status=?, updated_at=NOW() WHERE id=?")->execute([$new_status, $broker_id]);
        // notify_dispatcher($broker_id, 'approve', $user_id, $user_type); // TODO: Implement notification if needed
    } elseif ($_POST['action'] === 'blacklist') {
        $new_status = 'Blacklisted';
        $stmt = $conn->prepare("INSERT INTO tblbroker_audit (broker_id, action, old_status, new_status, old_tracking, new_tracking, old_point, new_point, old_notes, new_notes, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $broker_id, 'Blacklist',
            $current_status['approval_status'], $new_status,
            $current_status['tracking_status'], $current_status['tracking_status'],
            $current_status['point_of_action'], $current_status['point_of_action'],
            $current_notes, $current_notes,
            $user_id, $user_type
        ]);
        $conn->prepare("UPDATE tblbrokers SET is_blacklisted=1, updated_at=NOW() WHERE id=?")->execute([$broker_id]);
        // notify_dispatcher($broker_id, 'blacklist', $user_id, $user_type); // TODO: Implement notification if needed
    } elseif ($_POST['action'] === 'restore') {
        $new_status = 'Active';
        $stmt = $conn->prepare("INSERT INTO tblbroker_audit (broker_id, action, old_status, new_status, old_tracking, new_tracking, old_point, new_point, old_notes, new_notes, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $broker_id, 'Restore',
            $current_status['approval_status'], $new_status,
            $current_status['tracking_status'], $current_status['tracking_status'],
            $current_status['point_of_action'], $current_status['point_of_action'],
            $current_notes, $current_notes,
            $user_id, $user_type
        ]);
        $conn->prepare("UPDATE tblbrokers SET is_blacklisted=0, updated_at=NOW() WHERE id=?")->execute([$broker_id]);
        // notify_dispatcher($broker_id, 'restore', $user_id, $user_type); // TODO: Implement notification if needed
    } elseif ($_POST['action'] === 'delete') {
        $stmt = $conn->prepare("INSERT INTO tblbroker_audit (broker_id, action, old_status, new_status, old_tracking, new_tracking, old_point, new_point, old_notes, new_notes, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $broker_id, 'Delete',
            $current_status['approval_status'], $current_status['approval_status'],
            $current_status['tracking_status'], $current_status['tracking_status'],
            $current_status['point_of_action'], $current_status['point_of_action'],
            $current_notes, $current_notes,
            $user_id, $user_type
        ]);
        $conn->prepare("DELETE FROM tblbrokers WHERE id=?")->execute([$broker_id]);
        // notify_dispatcher($broker_id, 'delete', $user_id, $user_type); // TODO: Implement notification if needed
    } elseif ($_POST['action'] === 'edit' && isset($_POST['edit_notes'])) {
        $new_notes = $_POST['edit_notes'];
        $stmt = $conn->prepare("INSERT INTO tblbroker_audit (broker_id, action, old_status, new_status, old_tracking, new_tracking, old_point, new_point, old_notes, new_notes, created_by, created_by_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $broker_id, 'Edit Notes',
            $current_status['approval_status'], $current_status['approval_status'],
            $current_status['tracking_status'], $current_status['tracking_status'],
            $current_status['point_of_action'], $current_status['point_of_action'],
            $current_notes, $new_notes,
            $user_id, $user_type
        ]);
        $conn->prepare("UPDATE tblbrokers SET notes=?, updated_at=NOW() WHERE id=?")->execute([$new_notes, $broker_id]);
        // notify_dispatcher($broker_id, 'edit_notes', $user_id, $user_type); // TODO: Implement notification if needed
    }
}

// Handle delete from Active Brokers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_broker_id'])) {
    $broker_id = (int)$_POST['delete_broker_id'];
    $stmt = $conn->prepare("DELETE FROM tblbrokers WHERE id = ?");
    $stmt->execute([$broker_id]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// --- Filters ---
$filter_approval = $_GET['filter_approval'] ?? '';
$filter_tracking = $_GET['filter_tracking'] ?? '';
$filter_action = $_GET['filter_action'] ?? '';
$search = trim($_GET['search'] ?? '');
$where = ['is_blacklisted=0'];
$params = [];
if ($filter_approval !== '') { $where[] = 'approval_status=?'; $params[] = $filter_approval; }
if ($filter_tracking !== '') { $where[] = 'tracking_status=?'; $params[] = $filter_tracking; }
if ($filter_action !== '') { $where[] = 'point_of_action=?'; $params[] = $filter_action; }
if ($search !== '') {
    $where[] = '(broker_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?)';
    $params = array_merge($params, array_fill(0, 4, "%$search%"));
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// --- Fetch Brokers ---
$stmt = $conn->prepare("SELECT * FROM tblbrokers $where_sql ORDER BY created_at DESC");
error_log('SQL (fetch): ' . $stmt->queryString);
error_log('Params (fetch): ' . print_r($params, true));
$stmt->execute($params);
$brokers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Dashboard Summary ---
// These queries do not use placeholders, so no fix needed
$total_brokers = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE is_blacklisted=0")->fetchColumn();
$pending_approvals = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE approval_status='Not Approved' AND is_blacklisted=0")->fetchColumn();
$loads_pickup = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE tracking_status='Load Pickup' AND is_blacklisted=0")->fetchColumn();
$loads_enroute = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE tracking_status='Enroute' AND is_blacklisted=0")->fetchColumn();
$loads_delivered = $conn->query("SELECT COUNT(*) FROM tblbrokers WHERE tracking_status='Delivered' AND is_blacklisted=0")->fetchColumn();

// --- Fetch Blacklisted Brokers ---
$blacklisted = $conn->query("SELECT * FROM tblbrokers WHERE is_blacklisted=1 ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC); // No placeholders, so no fix needed
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Brokerage Management</title>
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
            padding: 2rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(8px);
            transition: transform 0.15s, box-shadow 0.15s;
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
        .editable-notes { min-width: 180px; }
        .add-broker-fixed-btn {
            position: fixed;
            top: 32px;
            right: 48px;
            z-index: 1050;
            box-shadow: 0 4px 16px rgba(44,62,80,0.12);
            border-radius: 2rem;
            padding: 0.75rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        /* Minimalist, responsive brokers table */
.brokers-table th, .brokers-table td {
    vertical-align: middle;
    padding: 0.65rem 0.5rem;
    font-size: 0.98rem;
    white-space: nowrap;
    text-overflow: ellipsis;
    overflow: hidden;
    max-width: 180px;
}
.brokers-table th {
    background: #f8fafc;
    font-weight: 600;
    color: #232946;
    border-bottom: 2px solid #e0e7ff;
}
.brokers-table td {
    background: #fff;
    border-bottom: 1px solid #f1f1f1;
    vertical-align: middle;
}
.brokers-table td.actions-cell {
    text-align: center;
    vertical-align: middle;
}
.brokers-table td.notes-cell,
.brokers-table td.assigned-dispatcher-cell,
.brokers-table td.created-by-cell,
.brokers-table td.created-at-cell {
    max-width: unset;
    white-space: normal;
    text-overflow: unset;
    overflow: visible;
}
.brokers-table .actions-cell {
    min-width: 180px;
    display: flex;
    gap: 0.5rem;
    align-items: center;
    flex-wrap: wrap;
    justify-content: center;
}
.brokers-table .actions-cell .btn {
    min-width: 80px;
    margin-bottom: 2px;
}
.brokers-table select, .brokers-table input[type='text'] {
    font-size: 0.97rem;
    padding: 0.2rem 0.5rem;
    border-radius: 0.4rem;
    border: 1px solid #e0e7ff;
    background: #f8fafc;
    min-width: 90px;
    max-width: 140px;
}
.brokers-table .btn {
    padding: 0.25rem 0.7rem;
    font-size: 0.97rem;
    border-radius: 0.4rem;
}
@media (max-width: 991px) {
    .brokers-table th, .brokers-table td {
        font-size: 0.93rem;
        max-width: 110px;
        padding: 0.5rem 0.3rem;
    }
    .brokers-table .actions-cell {
        flex-direction: column;
        gap: 0.2rem;
        min-width: 80px;
    }
}
@media (max-width: 767px) {
    .brokers-table, .brokers-table thead, .brokers-table tbody, .brokers-table tr, .brokers-table th, .brokers-table td {
        display: block;
        width: 100%;
    }
    .brokers-table thead {
        display: none;
    }
    .brokers-table tr {
        margin-bottom: 1.2rem;
        border-radius: 1rem;
        box-shadow: 0 2px 8px rgba(44,62,80,0.07);
        background: #fff;
        padding: 0.7rem 0.5rem;
    }
    .brokers-table td {
        border: none;
        padding: 0.4rem 0.7rem;
        position: relative;
        max-width: 100%;
        white-space: normal;
    }
    .brokers-table td:before {
        content: attr(data-label);
        font-weight: 600;
        color: #4f5d75;
        display: block;
        margin-bottom: 0.2rem;
        font-size: 0.93rem;
    }
}
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto px-md-4">
            <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <?php include 'includes/message_notification.php'; ?>
            <button class="btn btn-primary add-broker-fixed-btn" data-bs-toggle="modal" data-bs-target="#addBrokerModal">
                <i class="fas fa-plus me-2"></i>Add Broker
            </button>
            <div class="row g-3 mb-4 mt-4 justify-content-center align-items-stretch">
                <?php
                $summary = [
                    [
                        'label' => 'Total Brokers',
                        'value' => $total_brokers,
                        'icon' => 'fa-users',
                        'bg' => 'bg-primary',
                        'gradient' => 'linear-gradient(135deg, #3a86ff 0%, #4361ee 100%)',
                    ],
                    [
                        'label' => 'Pending Approvals',
                        'value' => $pending_approvals,
                        'icon' => 'fa-user-clock',
                        'bg' => 'bg-warning',
                        'gradient' => 'linear-gradient(135deg, #ffbe0b 0%, #ff9800 100%)',
                    ],
                    [
                        'label' => 'Load Pickup',
                        'value' => $loads_pickup,
                        'icon' => 'fa-truck-loading',
                        'bg' => 'bg-success',
                        'gradient' => 'linear-gradient(135deg, #43ea7f 0%, #2ecc40 100%)',
                    ],
                    [
                        'label' => 'Enroute',
                        'value' => $loads_enroute,
                        'icon' => 'fa-route',
                        'bg' => 'bg-info',
                        'gradient' => 'linear-gradient(135deg, #00c6fb 0%, #005bea 100%)',
                    ],
                    [
                        'label' => 'Delivered',
                        'value' => $loads_delivered,
                        'icon' => 'fa-flag-checkered',
                        'bg' => 'bg-dark',
                        'gradient' => 'linear-gradient(135deg, #232946 0%, #4f5d75 100%)',
                    ],
                ];
                foreach ($summary as $item): ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-2 d-flex align-items-stretch">
                    <div class="card shadow-sm w-100 h-100 border-0" style="border-radius: 1.25rem; background: <?php echo $item['gradient']; ?>; min-height: 120px;">
                        <div class="card-body d-flex flex-column justify-content-center align-items-center p-3">
                            <div class="d-flex align-items-center justify-content-center mb-2" style="width:48px;height:48px;background:rgba(255,255,255,0.18);border-radius:12px;">
                                <i class="fas <?php echo $item['icon']; ?>" style="font-size:1.7rem;color:#fff;"></i>
                            </div>
                            <div class="fw-bold text-white" style="font-size:1.1rem;letter-spacing:0.5px;"> <?php echo $item['label']; ?> </div>
                            <div class="fs-3 fw-bold text-white mt-1"> <?php echo $item['value']; ?> </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <ul class="nav nav-tabs mb-3" id="brokerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="active-tab" data-bs-toggle="tab" data-bs-target="#active" type="button" role="tab" aria-controls="active" aria-selected="true">Active Brokers</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="blacklist-tab" data-bs-toggle="tab" data-bs-target="#blacklist" type="button" role="tab" aria-controls="blacklist" aria-selected="false">Blacklisted Brokers</button>
                </li>
            </ul>
            <div class="tab-content" id="brokerTabsContent">
                <div class="tab-pane fade show active" id="active" role="tabpanel" aria-labelledby="active-tab">
                    <form class="row g-2 mb-3" method="get">
                        <div class="col-md-2">
                            <select name="filter_approval" class="form-select" onchange="this.form.submit()">
                                <option value="">All Approval Status</option>
                                <option value="Approved" <?php if($filter_approval=='Approved')echo'selected';?>>Approved</option>
                                <option value="Not Approved" <?php if($filter_approval=='Not Approved')echo'selected';?>>Not Approved</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="filter_tracking" class="form-select" onchange="this.form.submit()">
                                <option value="">All Tracking Status</option>
                                <option value="Load Pickup" <?php if($filter_tracking=='Load Pickup')echo'selected';?>>Load Pickup</option>
                                <option value="Enroute" <?php if($filter_tracking=='Enroute')echo'selected';?>>Enroute</option>
                                <option value="Delivered" <?php if($filter_tracking=='Delivered')echo'selected';?>>Delivered</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="filter_action" class="form-select" onchange="this.form.submit()">
                                <option value="">All Point of Action</option>
                                <option value="Broker Approval Pending" <?php if($filter_action=='Broker Approval Pending')echo'selected';?>>Broker Approval Pending</option>
                                <option value="Dispatcher Action Required" <?php if($filter_action=='Dispatcher Action Required')echo'selected';?>>Dispatcher Action Required</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="search" class="form-control" placeholder="Search Broker/Contact" value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-secondary w-100" type="submit"><i class="fas fa-search me-1"></i>Search</button>
                        </div>
                    </form>
                    <div class="table-responsive mb-4">
                        <table class="table brokers-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Broker Name</th>
                                    <th>Contact Info</th>
                                    <th>Approval Status</th>
                                    <th>Tracking Status</th>
                                    <th>Point of Action</th>
                                    <th>Notes</th>
                                    <th>Assigned Dispatcher</th>
                                    <th>Created By</th>
                                    <th>Created At</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($brokers as $broker): ?>
                                <tr>
                                    <td data-label="Broker Name"><?php echo htmlspecialchars($broker['broker_name']); ?></td>
                                    <td data-label="Contact Info">
                                        <div style="display:flex;flex-direction:column;gap:0.15rem;line-height:1.3;">
                                            <?php if ($broker['contact_person']): ?>
                                                <span style="font-weight:600;color:#232946;"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($broker['contact_person']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['phone']): ?>
                                                <span style="color:#3a86ff;"><i class="fas fa-phone-alt me-1"></i><?php echo htmlspecialchars($broker['phone']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['email']): ?>
                                                <span style="color:#764ba2;"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($broker['email']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['mc_dot']): ?>
                                                <span style="color:#4f5d75;"><i class="fas fa-id-card me-1"></i>MC/DOT: <?php echo htmlspecialchars($broker['mc_dot']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Approval Status"><?php echo htmlspecialchars($broker['approval_status']); ?></td>
                                    <td data-label="Tracking Status">
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <select name="tracking_status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option <?php if($broker['tracking_status']=='Load Pickup')echo'selected';?>>Load Pickup</option>
                                                <option <?php if($broker['tracking_status']=='Enroute')echo'selected';?>>Enroute</option>
                                                <option <?php if($broker['tracking_status']=='Delivered')echo'selected';?>>Delivered</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td data-label="Point of Action">
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <select name="point_of_action" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option <?php if($broker['point_of_action']=='Broker Approval Pending')echo'selected';?>>Broker Approval Pending</option>
                                                <option <?php if($broker['point_of_action']=='Dispatcher Action Required')echo'selected';?>>Dispatcher Action Required</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td data-label="Notes" class="notes-cell">
                                        <form method="post" class="d-flex align-items-center gap-2">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <input type="text" name="edit_notes" class="form-control form-control-sm" value="<?php echo htmlspecialchars($broker['notes']); ?>">
                                            <button type="submit" name="action" value="edit" class="btn btn-outline-primary btn-sm"><i class="fas fa-save"></i></button>
                                        </form>
                                    </td>
                                    <td data-label="Assigned Dispatcher" class="assigned-dispatcher-cell"><?php echo htmlspecialchars($broker['assigned_dispatcher']); ?></td>
                                    <td data-label="Created By" class="created-by-cell"><?php echo htmlspecialchars($broker['created_by_type']); ?> #<?php echo htmlspecialchars($broker['created_by']); ?></td>
                                    <td data-label="Created At" class="created-at-cell"><small><?php echo htmlspecialchars($broker['created_at']); ?></small></td>
                                    <td data-label="Action" class="actions-cell text-center">
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-success btn-sm" <?php if($broker['approval_status']=='Approved')echo'disabled';?> data-bs-toggle="tooltip" data-bs-placement="top" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <button
                                          type="button"
                                          class="btn btn-warning btn-sm"
                                          onclick="openEditBrokerModal(this)"
                                          data-broker='<?php echo htmlspecialchars(json_encode($broker), ENT_QUOTES, "UTF-8"); ?>'
                                          data-bs-toggle="tooltip" data-bs-placement="top" title="Edit"
                                        >
                                          <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="openBlacklistModal(<?php echo $broker['id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="Blacklist" <?php if($user_type !== 'Admin' && $user_type !== 'dispatch') echo 'disabled'; ?>>
                                            <i class="fas fa-ban"></i>
                                        </button>
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this broker?');">
                                            <input type="hidden" name="delete_broker_id" value="<?php echo $broker['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete" <?php if($user_type !== 'Admin' && $user_type !== 'dispatch') echo 'disabled'; ?>>
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="blacklist" role="tabpanel" aria-labelledby="blacklist-tab">
                    <div class="table-responsive mb-4">
                        <table class="table brokers-table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Broker Name</th>
                                    <th>Contact Info</th>
                                    <th>Date Blacklisted</th>
                                    <th class="text-center">Reason</th>
                                    <th class="notes-cell">Notes</th>
                                    <th class="assigned-dispatcher-cell">Assigned Dispatcher</th>
                                    <th class="created-by-cell">Created By</th>
                                    <th class="created-at-cell">Created At</th>
                                    <th class="actions-cell text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($blacklisted as $broker): ?>
                                <tr>
                                    <td data-label="Broker Name"><?php echo htmlspecialchars($broker['broker_name']); ?></td>
                                    <td data-label="Contact Info">
                                        <div style="display:flex;flex-direction:column;gap:0.15rem;line-height:1.3;">
                                            <?php if ($broker['contact_person']): ?>
                                                <span style="font-weight:600;color:#232946;"><i class="fas fa-user me-1"></i><?php echo htmlspecialchars($broker['contact_person']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['phone']): ?>
                                                <span style="color:#3a86ff;"><i class="fas fa-phone-alt me-1"></i><?php echo htmlspecialchars($broker['phone']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['email']): ?>
                                                <span style="color:#764ba2;"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($broker['email']); ?></span>
                                            <?php endif; ?>
                                            <?php if ($broker['mc_dot']): ?>
                                                <span style="color:#4f5d75;"><i class="fas fa-id-card me-1"></i>MC/DOT: <?php echo htmlspecialchars($broker['mc_dot']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Date Blacklisted"><small><?php echo htmlspecialchars($broker['updated_at']); ?></small></td>
                                    <td data-label="Reason" class="reason-cell text-center" style="font-style:italic; font-size:1rem; vertical-align:middle;">
                                        <?php echo htmlspecialchars($broker['reason']); ?>
                                    </td>
                                    <td data-label="Notes" class="notes-cell" style="vertical-align:middle;">
                                        <?php echo htmlspecialchars($broker['notes']); ?>
                                    </td>
                                    <td data-label="Assigned Dispatcher" class="assigned-dispatcher-cell"><?php echo htmlspecialchars($broker['assigned_dispatcher']); ?></td>
                                    <td data-label="Created By" class="created-by-cell"><?php echo htmlspecialchars($broker['created_by_type']); ?> #<?php echo htmlspecialchars($broker['created_by']); ?></td>
                                    <td data-label="Created At" class="created-at-cell"><small><?php echo htmlspecialchars($broker['created_at']); ?></small></td>
                                    <td data-label="Action" class="actions-cell text-center">
                                        <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to restore this broker?');">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <button type="submit" name="action" value="restore" class="btn btn-warning btn-sm" <?php if($user_type !== 'Admin' && $user_type !== 'dispatch') echo 'disabled'; ?> data-bs-toggle="tooltip" data-bs-placement="top" title="Restore">
                                                <i class="fas fa-reply"></i>
                                            </button>
                                        </form>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="broker_id" value="<?php echo $broker['id']; ?>">
                                            <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete this broker?');" <?php if($user_type !== 'Admin' && $user_type !== 'dispatch') echo 'disabled'; ?> data-bs-toggle="tooltip" data-bs-placement="top" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<!-- Add Broker Modal -->
<div class="modal fade" id="addBrokerModal" tabindex="-1" aria-labelledby="addBrokerModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title" id="addBrokerModalLabel">Add Broker</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Broker Name</label>
            <input type="text" name="broker_name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contact Person</label>
            <input type="text" name="contact_person" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">MC Number / DOT (Optional)</label>
            <input type="text" name="mc_dot" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Notes / Remarks</label>
            <textarea name="notes" class="form-control"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Assigned Dispatcher (Optional)</label>
            <input type="text" name="assigned_dispatcher" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_broker" class="btn btn-primary">Add Broker</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- Blacklist Reason Modal -->
<div class="modal fade" id="blacklistReasonModal" tabindex="-1" aria-labelledby="blacklistReasonModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="blacklistReasonForm">
        <div class="modal-header">
          <h5 class="modal-title" id="blacklistReasonModalLabel">Blacklist Broker</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="blacklist_broker_id" id="blacklist_broker_id">
          <div class="mb-3">
            <label for="blacklist_reason" class="form-label">Reason for Blacklisting</label>
            <textarea name="blacklist_reason" id="blacklist_reason" class="form-control" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Blacklist</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- Edit Broker Modal -->
<div class="modal fade" id="editBrokerModal" tabindex="-1" aria-labelledby="editBrokerModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="editBrokerForm">
        <div class="modal-header">
          <h5 class="modal-title" id="editBrokerModalLabel">Edit Broker</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="edit_broker_id" id="edit_broker_id">
          <div class="mb-3">
            <label class="form-label">Broker Name</label>
            <input type="text" name="edit_broker_name" id="edit_broker_name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contact Person</label>
            <input type="text" name="edit_contact_person" id="edit_contact_person" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="edit_phone" id="edit_phone" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="edit_email" id="edit_email" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">MC Number / DOT (Optional)</label>
            <input type="text" name="edit_mc_dot" id="edit_mc_dot" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Notes / Remarks</label>
            <textarea name="edit_notes" id="edit_notes" class="form-control"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Assigned Dispatcher (Optional)</label>
            <input type="text" name="edit_assigned_dispatcher" id="edit_assigned_dispatcher" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
// Open modal and set broker ID
function openBlacklistModal(brokerId) {
  document.getElementById('blacklist_broker_id').value = brokerId;
  document.getElementById('blacklist_reason').value = '';
  var modal = new bootstrap.Modal(document.getElementById('blacklistReasonModal'));
  modal.show();
}
// Submit modal form
function openEditBrokerModal(btn) {
  var broker = JSON.parse(btn.getAttribute('data-broker'));
  document.getElementById('edit_broker_id').value = broker.id || '';
  document.getElementById('edit_broker_name').value = broker.broker_name || '';
  document.getElementById('edit_contact_person').value = broker.contact_person || '';
  document.getElementById('edit_phone').value = broker.phone || '';
  document.getElementById('edit_email').value = broker.email || '';
  document.getElementById('edit_mc_dot').value = broker.mc_dot || '';
  document.getElementById('edit_notes').value = broker.notes || '';
  document.getElementById('edit_assigned_dispatcher').value = broker.assigned_dispatcher || '';
  var modal = new bootstrap.Modal(document.getElementById('editBrokerModal'));
  modal.show();
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  tooltipTriggerList.forEach(function (tooltipTriggerEl) {
    new bootstrap.Tooltip(tooltipTriggerEl);
  });
});
</script>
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
