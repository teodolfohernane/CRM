<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
file_put_contents(__DIR__ . 'session_debug.txt', date('Y-m-d H:i:s') . "\n", FILE_APPEND);
echo '<!-- Debug: schedule.php loaded at ' . date('Y-m-d H:i:s') . ' -->';
// pages/dispatch/management.php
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

function getStatusBadgeClass($status)
{
    $status = strtolower($status);
    switch ($status) {
        case 'open':
            return 'bg-primary';
        case 'covered':
        case 'dispatched':
            return 'bg-success';
        case 'loading':
        case 'unloading':
        case 'on route':
            return 'bg-warning text-dark';
        case 'inyard':
            return 'bg-secondary';
        case 'delivered':
            return 'bg-info';
        case 'completed':
            return 'bg-dark';
        case 'pending':
            return 'bg-warning text-dark';
        case 'refused':
            return 'bg-danger';
        default:
            return 'bg-light text-dark';
    }
}

// Fetch Open Loads with driver from tbluser
$open_loads_query = "SELECT t.*, u.name as driver_name FROM tbldispatch t LEFT JOIN tbluser u ON t.driver_id = u.id AND u.user_type = 'driver' WHERE t.load_status NOT IN ('Delivered', 'Completed') AND t.is_deleted = 0 AND t.created_by = 'dispatch' ORDER BY t.shipper_date DESC";
$open_loads_stmt = $conn->query($open_loads_query);

// Fetch Delivered/Completed Loads
$delivered_loads_query = "SELECT t.*, d.name as driver_name FROM tbldispatch t LEFT JOIN tbluser d ON t.driver_id = d.id WHERE t.load_status IN ('Delivered', 'Completed') AND t.is_deleted = 0 AND t.created_by = 'dispatch' ORDER BY t.consignee_date DESC";
$delivered_loads_stmt = $conn->query($delivered_loads_query);

// Fetch drivers from tbluser
$drivers_query = "SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name";
$drivers_stmt = $conn->query($drivers_query);
$drivers_list = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dispatchers from tbluser
$dispatchers_query = "SELECT id, name FROM tbluser WHERE user_type = 'dispatch' ORDER BY name";
$dispatchers_stmt = $conn->query($dispatchers_query);
$dispatchers_list = $dispatchers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Add after dispatcher query
$customs_brokers_query = "SELECT id, broker_name FROM tblbrokers WHERE approval_status='Approved' AND is_blacklisted=0 ORDER BY broker_name";
$customs_brokers_stmt = $conn->query($customs_brokers_query);
$customs_brokers_list = $customs_brokers_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dispatch Management</title>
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

        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }

        .management-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }

        .management-actions {
            margin-bottom: 2rem;
        }

        .table-dispatch th,
        .table-dispatch td {
            padding: 1rem;
            font-size: 1rem;
            vertical-align: middle;
        }

        .table-dispatch thead th {
            font-weight: 600;
            color: #4f5d75;
        }

        .table-dispatch .badge {
            font-size: 0.9rem;
            padding: 0.5em 0.8em;
            font-weight: 600;
        }

        .table-dispatch .btn {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
        }

        .actions-cell .dropdown-menu {
            max-height: 280px;
            overflow-y: auto;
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
                <div class="management-header mb-4">
                    <i class="fas fa-tasks me-2"></i>Dispatch Management
                </div>
                <div class="management-actions d-flex flex-wrap gap-3 mb-4">
                    <button type="button" class="btn btn-primary btn-lg px-4" style="border-radius: 12px; font-weight: 600;" data-bs-toggle="modal" data-bs-target="#loadModal" onclick="setLoadModalTitle('New Active Load')">
                        <i class="fas fa-plus-circle me-2"></i>New Active Load
                    </button>
                </div>

                <!-- Tab Navigation -->
                <ul class="nav nav-tabs mb-4" id="dispatchTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="open-loads-tab" data-bs-toggle="tab" data-bs-target="#open-loads" type="button" role="tab" aria-controls="open-loads" aria-selected="true">Open Loads</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="delivered-tab" data-bs-toggle="tab" data-bs-target="#delivered" type="button" role="tab" aria-controls="delivered" aria-selected="false">Delivered | Completed</button>
                    </li>

                </ul>
                <div class="tab-content" id="dispatchTabsContent">
                    <!-- Open Loads Tab -->
                    <div class="tab-pane fade show active" id="open-loads" role="tabpanel" aria-labelledby="open-loads-tab">
                        <!-- Search and Filter Bar -->
                        <div class="card mb-4">
                            <div class="card-body">
                                <form id="search-form-open">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="text" class="form-control" id="search-load-number-open" placeholder="Search by Load #...">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control" id="search-date-from-open" placeholder="Start Date">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control" id="search-date-to-open" placeholder="End Date">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-primary w-100" style="background: linear-gradient(90deg, #ffbe0b 0%, #ff9800 100%); border: none;">Search</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="card mb-4">
                            <div class="card-header bg-white fw-bold">Open Loads</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0 table-dispatch">
                                        <thead>
                                            <tr>
                                                <th>Load #</th>
                                                <th>W/O #</th>
                                                <th>Bill To</th>
                                                <th>Dispatcher</th>
                                                <th>Sales Rep</th>
                                                <th>Load Status</th>
                                                <th>Type</th>
                                                <th>Rate</th>
                                                <th>Rate (USD)</th>
                                                <th>Created At</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="open-loads-body">
                                            <?php if ($open_loads_stmt && $open_loads_stmt->rowCount() > 0): ?>
                                                <?php while ($row = $open_loads_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                                    <tr data-load-id="<?= htmlspecialchars($row['id']) ?>">
                                                        <td><?= htmlspecialchars($row['load_number']) ?></td>
                                                        <td><?= htmlspecialchars($row['work_order_number']) ?></td>
                                                        <td><?= htmlspecialchars($row['bill_to']) ?></td>
                                                        <td><?= htmlspecialchars($row['dispatcher']) ?></td>
                                                        <td><?= htmlspecialchars($row['sales_rep']) ?></td>
                                                        <td><span class="badge load-status-badge <?= getStatusBadgeClass($row['load_status']) ?>"><?= htmlspecialchars(ucfirst($row['load_status'])) ?></span></td>
                                                        <td><?= htmlspecialchars($row['load_type']) ?></td>
                                                        <td>$<?= number_format($row['rate'] ?? 0, 2) ?></td>
                                                        <td>$<?= number_format($row['rate_usd'] ?? 0, 2) ?></td>
                                                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                                                        <td class="actions-cell">
                                                            <div class="d-flex">
                                                                <select class="form-select status-select-dropdown me-2">
                                                                    <?php
                                                                    $statuses = ['Open', 'Covered', 'Dispatched', 'Loading', 'On Route', 'Unloading', 'In Yard', 'Delivered', 'Completed'];
                                                                    foreach ($statuses as $status) {
                                                                        $selected = (ucfirst($row['load_status']) === $status) ? 'selected' : '';
                                                                        echo "<option value=\"$status\" $selected>$status</option>";
                                                                    }
                                                                    ?>
                                                                    <option value="Deleted" class="text-danger">Delete Load</option>
                                                                </select>
                                                                <button class="btn btn-outline-secondary btn-edit"><i class="fas fa-edit"></i></button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="11" class="text-center">No open loads found.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Delivered | Completed Tab -->
                    <div class="tab-pane fade" id="delivered" role="tabpanel" aria-labelledby="delivered-tab">
                        <!-- Search and Filter Bar -->
                        <div class="card mb-4">
                            <div class="card-body">
                                <form id="search-form-delivered">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-3">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                <input type="text" class="form-control" id="search-keyword-delivered" placeholder="Search...">
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <select class="form-select" id="search-field-delivered">
                                                <option value="all" selected>All</option>
                                                <option value="customer">By Customer</option>
                                                <option value="driver">By Driver</option>
                                                <option value="load_number">By Load #</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control" id="search-date-from-delivered" placeholder="Start Date">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" class="form-control" id="search-date-to-delivered" placeholder="End Date">
                                        </div>
                                        <div class="col-md-1">
                                            <button type="submit" class="btn btn-primary w-100" style="background: linear-gradient(90deg, #ffbe0b 0%, #ff9800 100%); border: none;">Search</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="card mb-4">
                            <div class="card-header bg-white fw-bold">Delivered | Completed Loads</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0 table-dispatch">
                                        <thead>
                                            <tr>
                                                <th>Load #</th>
                                                <th>W/O #</th>
                                                <th>Driver/Carrier</th>
                                                <th>Ship Date</th>
                                                <th>Del Date</th>
                                                <th>Customer</th>
                                                <th>Origin</th>
                                                <th>Destination</th>
                                                <th>Rate (USD)</th>
                                                <th>Load Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="delivered-loads-body">
                                            <?php if ($delivered_loads_stmt && $delivered_loads_stmt->rowCount() > 0): ?>
                                                <?php while ($row = $delivered_loads_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                                    <tr data-load-id="<?= htmlspecialchars($row['id']) ?>">
                                                        <td><?= htmlspecialchars($row['load_number']) ?></td>
                                                        <td><?= htmlspecialchars($row['work_order_number']) ?></td>
                                                        <td><?= htmlspecialchars($row['driver_name'] ?? 'N/A') ?></td>
                                                        <td><?= htmlspecialchars($row['carrier_driver_type'] ?? 'N/A') ?></td>
                                                        <td><?= htmlspecialchars($row['shipper_date']) ?></td>
                                                        <td><?= htmlspecialchars($row['consignee_date']) ?></td>
                                                        <td><?= htmlspecialchars($row['bill_to']) ?></td>
                                                        <td><?= htmlspecialchars($row['shipper_location']) ?></td>
                                                        <td><?= htmlspecialchars($row['consignee_location']) ?></td>
                                                        <td>$<?= number_format($row['rate_usd'] ?? 0, 2) ?></td>
                                                        <td><span class="badge load-status-badge <?= getStatusBadgeClass($row['load_status']) ?>"><?= htmlspecialchars(ucfirst($row['load_status'])) ?></span></td>
                                                        <td class="actions-cell">
                                                            <div class="d-flex">
                                                                <select class="form-select status-select-dropdown me-2">
                                                                    <?php
                                                                    $statuses = ['Delivered', 'Completed'];
                                                                    foreach ($statuses as $status) {
                                                                        $selected = (ucfirst($row['load_status']) === $status) ? 'selected' : '';
                                                                        echo "<option value=\"$status\" $selected>$status</option>";
                                                                    }
                                                                    ?>
                                                                </select>
                                                                <button class="btn btn-outline-info btn-view me-2"><i class="fas fa-eye"></i></button>
                                                                <button class="btn btn-outline-warning btn-reopen" title="Reopen Load"><i class="fas fa-undo"></i></button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="11" class="text-center">No delivered or completed loads found.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Reports Tab -->
                    <div class="tab-pane fade" id="reports" role="tabpanel" aria-labelledby="reports-tab">
                        <div class="card mb-4">
                            <div class="card-header bg-white fw-bold">Reports</div>
                            <div class="card-body">
                                <p class="mb-0">Generate and view dispatch reports here. (Placeholder for future reporting features.)</p>
                                <button class="btn btn-outline-primary mt-3"><i class="fas fa-file-alt me-2"></i>View Reports</button>
                            </div>
                        </div>
                    </div>
                    <!-- Calendar Tab -->
                    <div class="tab-pane fade" id="calendar" role="tabpanel" aria-labelledby="calendar-tab">
                        <div class="card mb-4">
                            <div class="card-header bg-white fw-bold">Calendar & Schedule</div>
                            <div class="card-body">
                                <p class="mb-3">View and manage your dispatch schedule. (Calendar integration placeholder.)</p>
                                <div class="d-flex gap-2 mb-2">
                                    <button class="btn btn-primary"><i class="fas fa-calendar-plus me-2"></i>Schedule</button>
                                    <button class="btn btn-outline-secondary"><i class="fas fa-edit me-2"></i>Edit</button>
                                    <button class="btn btn-outline-primary"><i class="fas fa-eye me-2"></i>View</button>
                                </div>
                                <div class="bg-light rounded p-5 text-center text-muted" style="min-height:200px;">
                                    <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                                    <div>Calendar view coming soon...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Load Modal -->
                <div class="modal fade" id="loadModal" tabindex="-1" aria-labelledby="loadModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content" style="border-radius: 20px;">
                            <div class="modal-header" style="background: #f4f6fa; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                                <h5 class="modal-title fw-bold" id="loadModalLabel">New Active Load</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form id="new-load-form">
                                <input type="hidden" id="edit-load-id" name="load_id">
                                <div class="modal-body" style="background: rgba(255,255,255,0.95);">
                                    <!-- Customer Section -->
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-user me-2"></i>Customer</h6>
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-6">
                                                <label class="form-label">Customer <span class="text-danger">*</span></label>
                                                <input type="text" id="new-customer-name" class="form-control" placeholder="Customer Name" required>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <button type="button" class="btn btn-outline-primary ms-2"><i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Load Information Section -->
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>Load Information</h6>
                                        <div class="row g-3">
                                            <div class="col-md-2">
                                                <label class="form-label">Load # <span class="text-danger">*</span></label>
                                                <input type="text" id="new-load-number" class="form-control" name="load_number" placeholder="Enter Load Number" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">W/O # <span class="text-danger"></span></label>
                                                <input type="text" id="new-wo-number" class="form-control" placeholder="Work Order Number" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Bill To <span class="text-danger"></span></label>
                                                <input type="text" class="form-control" name="bill_to" placeholder="Bill To" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Dispatcher <span class="text-danger"></span></label>
                                                <select class="form-select" name="dispatcher" required>
                                                    <option value="">Select Dispatcher</option>
                                                    <?php foreach ($dispatchers_list as $dispatcher): ?>
                                                        <option value="<?= htmlspecialchars($dispatcher['id']) ?>"><?= htmlspecialchars($dispatcher['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Sales Rep <span class="text-danger"></span></label>
                                                <input type="text" class="form-control" name="sales_rep" placeholder="Sales Rep" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Status <span class="text-danger"></span></label>
                                                <select class="form-select" id="new-load-status">
                                                    <option value="">Select Status</option>
                                                    <option value="Open">Open</option>
                                                    <option value="Pending">Pending</option>
                                                    <option value="Covered">Covered</option>
                                                    <option value="Dispatched">Dispatched</option>
                                                    <option value="Loading">Loading</option>
                                                    <option value="On Route">On Route</option>
                                                    <option value="Unloading">Unloading</option>
                                                    <option value="In Yard">In Yard</option>
                                                    <option value="Delivered">Delivered</option>
                                                    <option value="Completed">Completed</option>
                                                </select>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-outline-warning"><i class="fas fa-pencil-alt"></i></button>
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-2">
                                                <label class="form-label">Type <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="load_type" placeholder="Type" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Rate <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" class="form-control" name="rate" placeholder="Rate" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">P/Ds</label>
                                                <input type="text" class="form-control" name="pd_s" placeholder="P/Ds">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">F.S.C.</label>
                                                <input type="text" class="form-control" name="fsc" placeholder="F.S.C.">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Rate %</label>
                                                <input type="number" step="0.01" class="form-control" name="rate_percent" placeholder="Rate %">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Other Charges</label>
                                                <input type="number" step="0.01" class="form-control" name="other_charges" placeholder="Other Charges">
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-2">
                                                <label class="form-label">Rate (USD $) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" class="form-control" name="rate_usd" placeholder="Rate (USD $)" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Carrier/Driver</label>
                                                <input type="text" class="form-control" name="carrier_driver_type" placeholder="Carrier/Driver">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Select Driver</label>
                                                <select class="form-select" id="new-driver">
                                                    <option value="">Select Driver</option>
                                                    <?php foreach ($drivers_list as $driver): ?>
                                                        <option value="<?= htmlspecialchars($driver['id']) ?>"><?= htmlspecialchars($driver['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Equipment Type</label>
                                                <input type="text" class="form-control" name="equipment_type" placeholder="Equipment Type">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Truck</label>
                                                <input type="text" class="form-control" name="truck" placeholder="Truck">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Trailer</label>
                                                <input type="text" class="form-control" name="trailer" placeholder="Trailer">
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-2">
                                                <label class="form-label">Flat Rate</label>
                                                <input type="number" step="0.01" class="form-control" name="flat_rate" placeholder="Flat Rate">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Shipper Section -->
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-ship me-2"></i>Shipper</h6>
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label">Shipper</label>
                                                <input type="text" class="form-control" name="shipper_name" placeholder="Shipper Name">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Location</label>
                                                <input type="text" id="new-shipper-location" class="form-control" placeholder="Location">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Date</label>
                                                <input type="date" id="new-shipper-date" class="form-control" placeholder="Date">
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-outline-primary"><i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-3">
                                                <label class="form-label">Description</label>
                                                <input type="text" class="form-control" name="shipper_desc" placeholder="Description">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Type</label>
                                                <input type="text" class="form-control" placeholder="TL, LTL, Pallets, etc." name="shipper_type" placeholder="Type">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Qty</label>
                                                <input type="number" class="form-control" name="shipper_qty" placeholder="Qty">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Weight (lbs)</label>
                                                <input type="number" step="0.01" class="form-control" name="shipper_weight" placeholder="Weight (lbs)">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Value ($)</label>
                                                <input type="number" step="0.01" class="form-control" name="shipper_value" placeholder="Value ($)">
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-4">
                                                <label class="form-label">Shipping Notes</label>
                                                <input type="text" class="form-control" name="shipping_notes" placeholder="Shipping Notes">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">P.O. Numbers</label>
                                                <input type="text" class="form-control" name="shipper_po" placeholder="P.O. Numbers">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Customs Broker</label>
                                                <input type="text" class="form-control" name="customs_broker" placeholder="Customs Broker">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Consignee Section -->
                                    <div class="mb-4">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-people-carry me-2"></i>Consignee</h6>
                                        <div class="row g-3 align-items-end">
                                            <div class="col-md-4">
                                                <label class="form-label">Consignee</label>
                                                <input type="text" class="form-control" name="consignee_name" placeholder="Consignee Name">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Location</label>
                                                <input type="text" id="new-consignee-location" class="form-control" placeholder="Location">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Date</label>
                                                <input type="date" id="new-consignee-date" class="form-control" placeholder="Date">
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-outline-primary"><i class="fas fa-plus"></i></button>
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-3">
                                                <label class="form-label">Description</label>
                                                <input type="text" class="form-control" name="consignee_desc" placeholder="Description">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Type</label>
                                                <input type="text" class="form-control" placeholder="TL, LTL, Pallets, etc." name="consignee_type" placeholder="Type">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Qty</label>
                                                <input type="number" class="form-control" name="consignee_qty" placeholder="Qty">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Weight (lbs)</label>
                                                <input type="number" step="0.01" class="form-control" name="consignee_weight" placeholder="Weight (lbs)">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Value ($)</label>
                                                <input type="number" step="0.01" class="form-control" name="consignee_value" placeholder="Value ($)">
                                            </div>
                                        </div>
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-6">
                                                <label class="form-label">Delivery Notes</label>
                                                <input type="text" class="form-control" name="delivery_notes" placeholder="Delivery Notes">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">P.O. Numbers</label>
                                                <input type="text" class="form-control" name="consignee_po" placeholder="P.O. Numbers">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Miles Section -->
                                    <div class="mb-3">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-road me-2"></i>Miles</h6>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label">ProMiles Miles</label>
                                                <input type="number" step="0.01" class="form-control" name="promiles_miles" placeholder="ProMiles Miles">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Driver Miles</label>
                                                <input type="number" step="0.01" class="form-control" name="driver_miles" placeholder="Driver Miles">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Empty</label>
                                                <input type="number" step="0.01" class="form-control" name="empty_miles" placeholder="Empty">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Hourly</label>
                                                <input type="number" step="0.01" class="form-control" name="hourly_rate" placeholder="Hourly">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer" style="background: #f4f6fa; border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- View Load Modal -->
                <div class="modal fade" id="viewLoadModal" tabindex="-1" aria-labelledby="viewLoadModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered">
                        <div class="modal-content" style="border-radius: 20px;">
                            <div class="modal-header" style="background: #f4f6fa; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                                <h5 class="modal-title fw-bold" id="viewLoadModalLabel">View Load Details</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body" id="viewLoadModalBody" style="background: rgba(255,255,255,0.95);">
                                <!-- Content will be dynamically populated by JavaScript -->
                            </div>
                            <div class="modal-footer" style="background: #f4f6fa; border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setLoadModalTitle(title) {
            document.getElementById('loadModalLabel').textContent = title;
        }

        // --- Load Status Update Logic ---
        function getStatusBadgeClass(status) {
            const statusLower = status.toLowerCase();
            switch (statusLower) {
                case 'active':
                case 'open':
                    return 'bg-primary';
                case 'covered':
                case 'dispatched':
                    return 'bg-success';
                case 'loading':
                case 'unloading':
                case 'on route':
                    return 'bg-warning text-dark';
                case 'in yard':
                    return 'bg-secondary';
                case 'delivered':
                    return 'bg-info';
                case 'completed':
                    return 'bg-dark';
                case 'pending':
                    return 'bg-warning text-dark';
                case 'refused':
                    return 'bg-danger';
                default:
                    return 'bg-light text-dark';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Handle tab navigation from dashboard
            const hash = window.location.hash;
            if (hash) {
                const tab = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (tab) {
                    const tabInstance = new bootstrap.Tab(tab);
                    tabInstance.show();
                }
            }

            const newLoadForm = document.getElementById('new-load-form');
            const loadModalEl = document.getElementById('loadModal');
            const loadModal = new bootstrap.Modal(loadModalEl);
            const loadModalLabel = document.getElementById('loadModalLabel');
            const submitButton = newLoadForm.querySelector('button[type="submit"]');
            const editLoadIdField = document.getElementById('edit-load-id');

            newLoadForm.addEventListener('submit', function(event) {
                event.preventDefault();

                const loadId = editLoadIdField.value;
                const isEditing = !!loadId;
                const url = isEditing ? '../../ajax/update_dispatch_load.php' : '../../ajax/create_dispatch_load.php';

                const formData = new FormData();

                // Customer section
                formData.append('bill_to', document.getElementById('new-customer-name').value);

                // Load Information section
                formData.append('load_number', document.getElementById('new-load-number').value);
                formData.append('work_order_number', document.getElementById('new-wo-number').value);
                formData.append('dispatcher', document.querySelector('#new-load-form [name="dispatcher"]').value);
                formData.append('sales_rep', document.querySelector('#new-load-form [name="sales_rep"]').value);
                let statusValue = document.getElementById('new-load-status').value;
                if (!statusValue) {
                    statusValue = 'Pending';
                }
                formData.append('load_status', statusValue);
                formData.append('load_type', document.querySelector('#new-load-form [name="load_type"]').value);
                formData.append('rate', document.querySelector('#new-load-form [name="rate"]').value);
                formData.append('pd_s', document.querySelector('#new-load-form [name="pd_s"]').value);
                formData.append('fsc', document.querySelector('#new-load-form [name="fsc"]').value);
                formData.append('rate_percent', document.querySelector('#new-load-form [name="rate_percent"]').value);
                formData.append('other_charges', document.querySelector('#new-load-form [name="other_charges"]').value);
                formData.append('rate_usd', document.querySelector('#new-load-form [name="rate_usd"]').value);
                formData.append('carrier_driver_type', document.querySelector('#new-load-form [name="carrier_driver_type"]').value);
                formData.append('driver_id', document.getElementById('new-driver').value);
                formData.append('equipment_type', document.querySelector('#new-load-form [name="equipment_type"]').value);
                formData.append('truck', document.querySelector('#new-load-form [name="truck"]').value);
                formData.append('trailer', document.querySelector('#new-load-form [name="trailer"]').value);
                formData.append('flat_rate', document.querySelector('#new-load-form [name="flat_rate"]').value);

                // Shipper section
                formData.append('shipper_name', document.querySelector('#new-load-form [name="shipper_name"]').value);
                formData.append('shipper_location', document.getElementById('new-shipper-location').value);
                formData.append('shipper_date', document.getElementById('new-shipper-date').value);
                formData.append('shipper_desc', document.querySelector('#new-load-form [name="shipper_desc"]').value);
                formData.append('shipper_type', document.querySelector('#new-load-form [name="shipper_type"]').value);
                formData.append('shipper_qty', document.querySelector('#new-load-form [name="shipper_qty"]').value);
                formData.append('shipper_weight', document.querySelector('#new-load-form [name="shipper_weight"]').value);
                formData.append('shipper_value', document.querySelector('#new-load-form [name="shipper_value"]').value);
                formData.append('shipping_notes', document.querySelector('#new-load-form [name="shipping_notes"]').value);
                formData.append('shipper_po', document.querySelector('#new-load-form [name="shipper_po"]').value);
                formData.append('customs_broker', document.querySelector('#new-load-form [name="customs_broker"]').value);

                // Consignee section
                formData.append('consignee_name', document.querySelector('#new-load-form [name="consignee_name"]').value);
                formData.append('consignee_location', document.getElementById('new-consignee-location').value);
                formData.append('consignee_date', document.getElementById('new-consignee-date').value);
                formData.append('consignee_desc', document.querySelector('#new-load-form [name="consignee_desc"]').value);
                formData.append('consignee_type', document.querySelector('#new-load-form [name="consignee_type"]').value);
                formData.append('consignee_qty', document.querySelector('#new-load-form [name="consignee_qty"]').value);
                formData.append('consignee_weight', document.querySelector('#new-load-form [name="consignee_weight"]').value);
                formData.append('consignee_value', document.querySelector('#new-load-form [name="consignee_value"]').value);
                formData.append('delivery_notes', document.querySelector('#new-load-form [name="delivery_notes"]').value);
                formData.append('consignee_po', document.querySelector('#new-load-form [name="consignee_po"]').value);

                // Miles section
                formData.append('promiles_miles', document.querySelector('#new-load-form [name="promiles_miles"]').value);
                formData.append('driver_miles', document.querySelector('#new-load-form [name="driver_miles"]').value);
                formData.append('empty_miles', document.querySelector('#new-load-form [name="empty_miles"]').value);
                formData.append('hourly_rate', document.querySelector('#new-load-form [name="hourly_rate"]').value);

                if (isEditing) {
                    formData.append('load_id', loadId);
                }

                fetch(url, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            if (isEditing) {
                                // Update existing row
                                const updatedLoad = result.load;
                                const row = document.querySelector(`tr[data-load-id="${updatedLoad.id}"]`);
                                if (row) {
                                    row.querySelector('td:nth-child(2)').textContent = updatedLoad.work_order_number;
                                    row.querySelector('td:nth-child(3)').textContent = updatedLoad.bill_to;
                                    row.querySelector('td:nth-child(4)').textContent = updatedLoad.dispatcher;
                                    row.querySelector('td:nth-child(5)').textContent = updatedLoad.sales_rep;
                                    const statusBadge = row.querySelector('.load-status-badge');
                                    statusBadge.textContent = updatedLoad.load_status;
                                    statusBadge.className = 'badge load-status-badge ' + getStatusBadgeClass(updatedLoad.load_status);
                                    row.querySelector('td:nth-child(7)').textContent = updatedLoad.load_type;
                                    row.querySelector('td:nth-child(8)').textContent = '$' + parseFloat(updatedLoad.rate || 0).toFixed(2);
                                    row.querySelector('td:nth-child(9)').textContent = '$' + parseFloat(updatedLoad.rate_usd || 0).toFixed(2);
                                    row.querySelector('.status-select-dropdown').value = updatedLoad.load_status;
                                }
                            } else {
                                // Add new row (existing logic)
                                const newLoad = result.load;
                                const newRow = `
                        <tr data-load-id="${newLoad.id}">
                            <td>${newLoad.load_number}</td>
                            <td>${newLoad.work_order_number}</td>
                            <td>${newLoad.bill_to}</td>
                            <td>${newLoad.dispatcher}</td>
                            <td>${newLoad.sales_rep}</td>
                            <td><span class="badge load-status-badge ${getStatusBadgeClass(newLoad.load_status)}">${newLoad.load_status}</span></td>
                            <td>${newLoad.load_type}</td>
                            <td>$${parseFloat(newLoad.rate || 0).toFixed(2)}</td>
                            <td>$${parseFloat(newLoad.rate_usd || 0).toFixed(2)}</td>
                            <td>${newLoad.created_at}</td>
                            <td class="actions-cell">
                                <div class="d-flex">
                                    <select class="form-select status-select-dropdown me-2">
                                        <option value="Open" ${newLoad.load_status === 'Open' ? 'selected' : ''}>Open</option>
                                        <option value="Covered" ${newLoad.load_status === 'Covered' ? 'selected' : ''}>Covered</option>
                                        <option value="Dispatched" ${newLoad.load_status === 'Dispatched' ? 'selected' : ''}>Dispatched</option>
                                        <option value="Loading" ${newLoad.load_status === 'Loading' ? 'selected' : ''}>Loading</option>
                                        <option value="On Route" ${newLoad.load_status === 'On Route' ? 'selected' : ''}>On Route</option>
                                        <option value="Unloading" ${newLoad.load_status === 'Unloading' ? 'selected' : ''}>Unloading</option>
                                        <option value="In Yard" ${newLoad.load_status === 'In Yard' ? 'selected' : ''}>In Yard</option>
                                        <option value="Delivered" ${newLoad.load_status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                                        <option value="Completed" ${newLoad.load_status === 'Completed' ? 'selected' : ''}>Completed</option>
                                        <option value="Deleted" class="text-danger">Delete Load</option>
                                    </select>
                                    <button class="btn btn-outline-secondary btn-edit"><i class="fas fa-edit"></i></button>
                                </div>
                            </td>
                        </tr>
                    `;
                                openLoadsBody.insertAdjacentHTML('afterbegin', newRow);
                            }

                            loadModal.hide();
                            newLoadForm.reset();
                            editLoadIdField.value = '';
                        } else {
                            alert('Error: ' + result.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An unexpected error occurred. Please try again.');
                    });
            });

            // --- Modal Reset ---
            loadModalEl.addEventListener('hidden.bs.modal', function() {
                loadModalLabel.textContent = 'New Active Load';
                newLoadForm.reset();
                editLoadIdField.value = '';

                // Set default status to 'Pending' for new loads
                document.getElementById('new-load-status').value = 'Pending';

                // Re-enable form elements and show submit button
                const formElements = newLoadForm.querySelectorAll('input, select');
                formElements.forEach(el => el.disabled = false);
                const submitButton = newLoadForm.querySelector('button[type="submit"]');
                submitButton.style.display = 'block';
                submitButton.textContent = 'Save';
            });

            // --- Combined Edit/View Button Logic ---
            document.body.addEventListener('click', function(event) {
                const triggerButton = event.target.closest('.btn-edit, .btn-view, .btn-reopen');
                if (!triggerButton) return;

                const isViewOnly = triggerButton.classList.contains('btn-view');
                const isReopen = triggerButton.classList.contains('btn-reopen');
                const row = triggerButton.closest('tr');
                const loadId = row.dataset.loadId;

                if (isReopen) {
                    // Handle reopen action
                    if (confirm('Are you sure you want to reopen this load? It will be moved back to Open status.')) {
                        stopPolling(); // Pause polling during manual update

                        fetch('../../ajax/update_load_status.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    load_id: loadId,
                                    status: 'Open'
                                })
                            })
                            .then(response => response.json())
                            .then(result => {
                                if (result.success) {
                                    // Update the UI to move the row to open loads
                                    updateLoadRowUI(row, 'Open');
                                } else {
                                    alert('Error reopening load: ' + result.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('An unexpected error occurred while reopening load.');
                            })
                            .finally(() => {
                                startPolling(); // Resume polling after update is complete
                            });
                    }
                    return;
                }

                const formElements = newLoadForm.querySelectorAll('input, select');
                const submitButton = newLoadForm.querySelector('button[type="submit"]');

                fetch(`../../ajax/get_load_details.php?id=${loadId}`)
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            const loadData = result.data;

                            if (isViewOnly) {
                                populateViewModal(loadData);
                                const viewModal = new bootstrap.Modal(document.getElementById('viewLoadModal'));
                                viewModal.show();
                            } else {
                                // This is an EDIT action
                                const formElements = newLoadForm.querySelectorAll('input, select');
                                const submitButton = newLoadForm.querySelector('button[type="submit"]');

                                // Populate form
                                document.getElementById('edit-load-id').value = loadData.id;
                                document.getElementById('new-load-number').value = loadData.load_number;
                                document.getElementById('new-customer-name').value = loadData.bill_to;
                                document.getElementById('new-wo-number').value = loadData.work_order_number;
                                document.querySelector('#new-load-form [name="bill_to"]').value = loadData.bill_to;
                                document.querySelector('#new-load-form [name="dispatcher"]').value = loadData.dispatcher;
                                document.querySelector('#new-load-form [name="sales_rep"]').value = loadData.sales_rep;
                                document.getElementById('new-load-status').value = loadData.load_status;
                                document.querySelector('#new-load-form [name="load_type"]').value = loadData.load_type;
                                document.querySelector('#new-load-form [name="rate"]').value = loadData.rate;
                                document.querySelector('#new-load-form [name="pd_s"]').value = loadData.pd_s;
                                document.querySelector('#new-load-form [name="fsc"]').value = loadData.fsc;
                                document.querySelector('#new-load-form [name="rate_percent"]').value = loadData.rate_percent;
                                document.querySelector('#new-load-form [name="other_charges"]').value = loadData.other_charges;
                                document.querySelector('#new-load-form [name="rate_usd"]').value = loadData.rate_usd;
                                document.querySelector('#new-load-form [name="carrier_driver_type"]').value = loadData.carrier_driver_type;
                                document.getElementById('new-driver').value = loadData.driver_id;
                                document.querySelector('#new-load-form [name="equipment_type"]').value = loadData.equipment_type;
                                document.querySelector('#new-load-form [name="truck"]').value = loadData.truck;
                                document.querySelector('#new-load-form [name="trailer"]').value = loadData.trailer;
                                document.querySelector('#new-load-form [name="flat_rate"]').value = loadData.flat_rate;
                                document.querySelector('#new-load-form [name="shipper_name"]').value = loadData.shipper_name;
                                document.getElementById('new-shipper-location').value = loadData.shipper_location;
                                document.getElementById('new-shipper-date').value = loadData.shipper_date;
                                document.querySelector('#new-load-form [name="shipper_desc"]').value = loadData.shipper_desc;
                                document.querySelector('#new-load-form [name="shipper_type"]').value = loadData.shipper_type;
                                document.querySelector('#new-load-form [name="shipper_qty"]').value = loadData.shipper_qty;
                                document.querySelector('#new-load-form [name="shipper_weight"]').value = loadData.shipper_weight;
                                document.querySelector('#new-load-form [name="shipper_value"]').value = loadData.shipper_value;
                                document.querySelector('#new-load-form [name="shipping_notes"]').value = loadData.shipping_notes;
                                document.querySelector('#new-load-form [name="shipper_po"]').value = loadData.shipper_po;
                                document.querySelector('#new-load-form [name="customs_broker"]').value = loadData.customs_broker;
                                document.querySelector('#new-load-form [name="consignee_name"]').value = loadData.consignee_name;
                                document.getElementById('new-consignee-location').value = loadData.consignee_location;
                                document.getElementById('new-consignee-date').value = loadData.consignee_date;
                                document.querySelector('#new-load-form [name="consignee_desc"]').value = loadData.consignee_desc;
                                document.querySelector('#new-load-form [name="consignee_type"]').value = loadData.consignee_type;
                                document.querySelector('#new-load-form [name="consignee_qty"]').value = loadData.consignee_qty;
                                document.querySelector('#new-load-form [name="consignee_weight"]').value = loadData.consignee_weight;
                                document.querySelector('#new-load-form [name="consignee_value"]').value = loadData.consignee_value;
                                document.querySelector('#new-load-form [name="delivery_notes"]').value = loadData.delivery_notes;
                                document.querySelector('#new-load-form [name="consignee_po"]').value = loadData.consignee_po;
                                document.querySelector('#new-load-form [name="promiles_miles"]').value = loadData.promiles_miles;
                                document.querySelector('#new-load-form [name="driver_miles"]').value = loadData.driver_miles;
                                document.querySelector('#new-load-form [name="empty_miles"]').value = loadData.empty_miles;
                                document.querySelector('#new-load-form [name="hourly_rate"]').value = loadData.hourly_rate;

                                // Handle UI state
                                loadModalLabel.textContent = 'Edit Load';
                                formElements.forEach(el => el.disabled = false);
                                submitButton.style.display = 'block';
                                submitButton.textContent = 'Update';

                                loadModal.show();
                            }
                        } else {
                            alert('Error fetching load details: ' + result.message);
                        }
                    })
                    .catch(error => {
                        console.error('Fetch Error:', error);
                        alert('Could not fetch load details.');
                    });
            });

            const openLoadsBody = document.getElementById('open-loads-body');
            const deliveredLoadsBody = document.getElementById('delivered-loads-body');

            function updateLoadRowUI(row, newStatus) {
                if (!row || !newStatus) return;

                if (newStatus === 'Deleted') {
                    row.remove();
                    return;
                }

                const isOpenStatus = !['Delivered', 'Completed'].includes(newStatus);
                const isInOpenTable = row.parentElement.id === 'open-loads-body';

                // Move row if it's in the wrong table
                if (isOpenStatus && !isInOpenTable) {
                    // Move from Delivered -> Open
                    const actionsCell = row.querySelector('.actions-cell');
                    if (actionsCell) {
                        actionsCell.innerHTML = `
                    <div class="d-flex">
                        <select class="form-select status-select-dropdown me-2">
                            <option value="Open">Open</option>
                            <option value="Covered">Covered</option>
                            <option value="Dispatched">Dispatched</option>
                            <option value="Loading">Loading</option>
                            <option value="On Route">On Route</option>
                            <option value="Unloading">Unloading</option>
                            <option value="In Yard">In Yard</option>
                            <option value="Delivered">Delivered</option>
                            <option value="Completed">Completed</option>
                            <option value="Deleted" class="text-danger">Delete Load</option>
                        </select>
                        <button class="btn btn-outline-secondary btn-edit"><i class="fas fa-edit"></i></button>
                    </div>
                `;
                    }
                    openLoadsBody.prepend(row);
                } else if (!isOpenStatus && isInOpenTable) {
                    // Move from Open -> Delivered
                    const actionsCell = row.querySelector('.actions-cell');
                    if (actionsCell) {
                        actionsCell.innerHTML = `
                    <div class="d-flex">
                        <select class="form-select status-select-dropdown me-2">
                            <option value="Delivered">Delivered</option>
                            <option value="Completed">Completed</option>
                        </select>
                        <button class="btn btn-outline-info btn-view me-2"><i class="fas fa-eye"></i></button>
                        <button class="btn btn-outline-warning btn-reopen" title="Reopen Load"><i class="fas fa-undo"></i></button>
                    </div>
                `;
                    }
                    deliveredLoadsBody.prepend(row);
                }

                // Update status badge
                const statusCell = row.querySelector('.load-status-badge');
                if (statusCell) {
                    statusCell.textContent = newStatus;
                    statusCell.className = 'badge load-status-badge ' + getStatusBadgeClass(newStatus);
                }

                // Update dropdown value
                const selectDropdown = row.querySelector('.status-select-dropdown');
                if (selectDropdown) {
                    selectDropdown.value = newStatus;
                }
            }

            function populateViewModal(data) {
                const body = document.getElementById('viewLoadModalBody');
                const createRow = (label, value) => {
                    const val = value || '<span class="text-muted">N/A</span>';
                    return `
                <tr>
                    <td style="font-weight:bold;vertical-align:top;width:160px;">${label}:</td>
                    <td>${val}</td>
                </tr>
            `;
                };

                const createSection = (title, icon, contentRows) => `
            <h6 class="fw-bold mb-3 mt-4"><i class="fas ${icon} me-2"></i>${title}</h6>
            <div class="table-responsive"><table class="table table-sm mb-0">${contentRows}</table></div>
            <hr class="my-3">
        `;

                const customerContent = createRow('Customer', data.bill_to);

                const loadInfoContent1 =
                    createRow('Load #', data.load_number) +
                    createRow('W/O #', data.work_order_number) +
                    createRow('Bill To', data.bill_to) +
                    createRow('Dispatcher', data.dispatcher) +
                    createRow('Sales Rep', data.sales_rep) +
                    createRow('Status', `<span class="badge ${getStatusBadgeClass(data.load_status)}">${data.load_status}</span>`);
                const loadInfoContent2 =
                    createRow('Type', data.load_type) +
                    createRow('Rate', data.rate) +
                    createRow('P/Ds', data.pd_s) +
                    createRow('F.S.C.', data.fsc) +
                    createRow('Rate %', data.rate_percent) +
                    createRow('Other Charges', data.other_charges);
                const loadInfoContent3 =
                    createRow('Rate (USD $)', data.rate_usd) +
                    createRow('Carrier/Driver', data.carrier_driver_type) +
                    createRow('Select Driver', data.driver_name) +
                    createRow('Equipment Type', data.equipment_type) +
                    createRow('Truck', data.truck) +
                    createRow('Trailer', data.trailer) +
                    createRow('Flat Rate', data.flat_rate);

                const shipperContent =
                    createRow('Shipper', data.shipper_name) +
                    createRow('Location', data.shipper_location) +
                    createRow('Date', data.shipper_date) +
                    createRow('Description', data.shipper_desc) +
                    createRow('Type', data.shipper_type) +
                    createRow('Qty', data.shipper_qty) +
                    createRow('Weight (lbs)', data.shipper_weight) +
                    createRow('Value ($)', data.shipper_value) +
                    createRow('Shipping Notes', data.shipping_notes) +
                    createRow('P.O. Numbers', data.shipper_po) +
                    createRow('Customs Broker', data.customs_broker);

                const consigneeContent =
                    createRow('Consignee', data.consignee_name) +
                    createRow('Location', data.consignee_location) +
                    createRow('Date', data.consignee_date) +
                    createRow('Description', data.consignee_desc) +
                    createRow('Type', data.consignee_type) +
                    createRow('Qty', data.consignee_qty) +
                    createRow('Weight (lbs)', data.consignee_weight) +
                    createRow('Value ($)', data.consignee_value) +
                    createRow('Delivery Notes', data.delivery_notes) +
                    createRow('P.O. Numbers', data.consignee_po);

                const milesContent =
                    createRow('ProMiles Miles', data.promiles_miles) +
                    createRow('Driver Miles', data.driver_miles) +
                    createRow('Empty', data.empty_miles) +
                    createRow('Hourly', data.hourly_rate);

                body.innerHTML = `
            <div class="container-fluid">
                ${createSection('Customer', 'fa-user', customerContent)}
                <h6 class="fw-bold mb-3 mt-4"><i class="fas fa-info-circle me-2"></i>Load Information</h6>
                <div class="row">
                    <div class="col-md-4">${'<div class="table-responsive"><table class="table table-sm mb-0">' + loadInfoContent1 + '</table></div>'}</div>
                    <div class="col-md-4">${'<div class="table-responsive"><table class="table table-sm mb-0">' + loadInfoContent2 + '</table></div>'}</div>
                    <div class="col-md-4">${'<div class="table-responsive"><table class="table table-sm mb-0">' + loadInfoContent3 + '</table></div>'}</div>
                </div>
                <hr class="my-3">
                ${createSection('Shipper', 'fa-ship', shipperContent)}
                ${createSection('Consignee', 'fa-people-carry', consigneeContent)}
                ${createSection('Miles', 'fa-road', milesContent)}
            </div>
        `;
            }

            let pollingIntervalId = null;

            function stopPolling() {
                if (pollingIntervalId) {
                    clearInterval(pollingIntervalId);
                }
            }

            function startPolling() {
                stopPolling(); // Prevent multiple intervals
                pollingIntervalId = setInterval(function() {
                    const openRows = openLoadsBody.querySelectorAll('tr[data-load-id]');
                    const deliveredRows = deliveredLoadsBody.querySelectorAll('tr[data-load-id]');
                    const allRows = [...openRows, ...deliveredRows];
                    const loadIds = allRows.map(row => row.dataset.loadId);

                    if (loadIds.length === 0) return;

                    const queryParams = new URLSearchParams();
                    loadIds.forEach(id => queryParams.append('ids[]', id));

                    fetch(`../../ajax/get_load_statuses.php?${queryParams}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                for (const id in data.statuses) {
                                    const newStatus = data.statuses[id];
                                    const row = document.querySelector(`tr[data-load-id="${id}"]`);
                                    if (row) {
                                        const select = row.querySelector('.status-select-dropdown');
                                        if (select && select.value !== newStatus) {
                                            updateLoadRowUI(row, newStatus);
                                        }
                                    }
                                }
                            }
                        })
                        .catch(error => console.error('Polling error:', error));
                }, 1000); // Poll every 1 second
            }

            // Use event delegation to handle status changes
            function handleStatusChange(event) {
                const target = event.target;
                if (target.classList.contains('status-select-dropdown')) {
                    const row = target.closest('tr');
                    if (!row) return;

                    const loadId = row.dataset.loadId;
                    const newStatus = target.value;

                    stopPolling(); // Pause polling during manual update

                    fetch('../../ajax/update_load_status.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                load_id: loadId,
                                status: newStatus
                            })
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                // Update the UI based on the new status
                                updateLoadRowUI(row, newStatus);
                            } else {
                                // Silently revert dropdown on failure (no alert)
                                const oldStatus = row.querySelector('.load-status-badge').textContent.trim();
                                target.value = oldStatus;
                            }
                        })
                        .catch(error => {
                            // Silently revert dropdown on error (no alert)
                            const oldStatus = row.querySelector('.load-status-badge').textContent.trim();
                            target.value = oldStatus;
                        })
                        .finally(() => {
                            startPolling(); // Resume polling after update is complete
                        });
                }
            }

            openLoadsBody.addEventListener('change', handleStatusChange);
            deliveredLoadsBody.addEventListener('change', handleStatusChange);

            // --- Real-time Polling ---
            startPolling();

            // --- AJAX Search for Open Loads ---
            function renderLoadsTable(rows, type) {
                let html = '';
                if (rows.length === 0) {
                    html = `<tr><td colspan="11" class="text-center">No ${type === 'open' ? 'open' : 'delivered or completed'} loads found.</td></tr>`;
                } else {
                    for (const row of rows) {
                        html += `
                    <tr data-load-id="${row.id}">
                        <td>${row.load_number}</td>
                        <td>${row.work_order_number}</td>
                        <td>${row.bill_to}</td>
                        <td>${row.dispatcher}</td>
                        <td>${row.sales_rep}</td>
                        <td><span class="badge load-status-badge ${getStatusBadgeClass(row.load_status)}">${row.load_status}</span></td>
                        <td>${row.load_type}</td>
                        <td>$${parseFloat(row.rate || 0).toFixed(2)}</td>
                        <td>$${parseFloat(row.rate_usd || 0).toFixed(2)}</td>
                        <td>${row.created_at ?? ''}</td>
                        <td class="actions-cell">
                            <div class="d-flex">
                                <select class="form-select status-select-dropdown me-2">
                                    <option value="Open" ${row.load_status === 'Open' ? 'selected' : ''}>Open</option>
                                    <option value="Covered" ${row.load_status === 'Covered' ? 'selected' : ''}>Covered</option>
                                    <option value="Dispatched" ${row.load_status === 'Dispatched' ? 'selected' : ''}>Dispatched</option>
                                    <option value="Loading" ${row.load_status === 'Loading' ? 'selected' : ''}>Loading</option>
                                    <option value="On Route" ${row.load_status === 'On Route' ? 'selected' : ''}>On Route</option>
                                    <option value="Unloading" ${row.load_status === 'Unloading' ? 'selected' : ''}>Unloading</option>
                                    <option value="In Yard" ${row.load_status === 'In Yard' ? 'selected' : ''}>In Yard</option>
                                    <option value="Delivered" ${row.load_status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                                    <option value="Completed" ${row.load_status === 'Completed' ? 'selected' : ''}>Completed</option>
                                    <option value="Deleted" class="text-danger">Delete Load</option>
                                </select>
                                <button class="btn btn-outline-secondary btn-edit"><i class="fas fa-edit"></i></button>
                            </div>
                        </td>
                    </tr>
                `;
                    }
                }
                if (type === 'open') {
                    document.getElementById('open-loads-body').innerHTML = html;
                } else {
                    document.getElementById('delivered-loads-body').innerHTML = html;
                }
            }

            // --- AJAX Real-time Search for Load # Only ---
            const searchInput = document.getElementById('search-load-number-open');
            const dateFromInput = document.getElementById('search-date-from-open');
            const dateToInput = document.getElementById('search-date-to-open');

            function fetchAndRenderLoads() {
                const keyword = searchInput.value;
                const date_from = dateFromInput.value;
                const date_to = dateToInput.value;
                fetch(`../../ajax/get_dispatch_loads.php?type=open&keyword=${encodeURIComponent(keyword)}&field=load_number&date_from=${date_from}&date_to=${date_to}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) renderLoadsTable(data.data, 'open');
                    });
            }

            searchInput.addEventListener('input', function() {
                fetchAndRenderLoads();
            });
            dateFromInput.addEventListener('change', fetchAndRenderLoads);
            dateToInput.addEventListener('change', fetchAndRenderLoads);

            document.getElementById('search-form-open').addEventListener('submit', function(e) {
                e.preventDefault();
                fetchAndRenderLoads();
            });

            document.getElementById('search-form-delivered').addEventListener('submit', function(e) {
                e.preventDefault();
                const keyword = document.getElementById('search-keyword-delivered').value;
                const field = document.getElementById('search-field-delivered').value;
                const date_from = document.getElementById('search-date-from-delivered').value;
                const date_to = document.getElementById('search-date-to-delivered').value;
                fetch(`../../ajax/get_dispatch_loads.php?type=delivered&keyword=${encodeURIComponent(keyword)}&field=${field}&date_from=${date_from}&date_to=${date_to}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) renderLoadsTable(data.data, 'delivered');
                    });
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