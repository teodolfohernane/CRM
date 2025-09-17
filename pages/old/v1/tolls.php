<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : 'Unconfirmed';
$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$driver_id = isset($_GET['driver_id']) ? $_GET['driver_id'] : '';

// Build query conditions
$conditions = [];
$params = [];

if ($status) {
    $conditions[] = "t.status = ?";
    $params[] = $status;
}

if ($month && $year) {
    $conditions[] = "MONTH(t.due_date) = ? AND YEAR(t.due_date) = ?";
    $params[] = $month;
    $params[] = $year;
}

if ($driver_id) {
    $conditions[] = "t.driver_id = ?";
    $params[] = $driver_id;
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get all tolls and violations with filters
$query = "SELECT t.*, u.name as driver_name,
          c.name as created_by_name,
          cf.name as confirmed_by_name,
          CASE 
              WHEN t.paid_by_type = 'admin' AND p.name IS NOT NULL THEN CONCAT(p.name, ' - Admin')
              WHEN t.paid_by_type = 'driver' AND du.name IS NOT NULL THEN CONCAT(du.name, ' - Driver')
              WHEN t.paid_by_type = 'admin' THEN CONCAT('Admin ID: ', t.paid_by, ' - Admin')
              WHEN t.paid_by_type = 'driver' THEN CONCAT('Driver ID: ', t.paid_by, ' - Driver')
              ELSE 'Unknown'
          END as paid_by_name
          FROM tbltolls_violations t 
          JOIN tbluser u ON t.driver_id = u.id 
          LEFT JOIN tbladmin c ON t.created_by = c.id
          LEFT JOIN tbladmin cf ON t.confirmed_by = cf.id
          LEFT JOIN tbladmin p ON t.paid_by = p.id AND t.paid_by_type = 'admin'
          LEFT JOIN tbluser du ON t.paid_by = du.id AND t.paid_by_type = 'driver'
          $where_clause 
          ORDER BY t.due_date DESC, t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$tolls = $stmt->fetchAll();

// Get all drivers for filter
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll();

// Calculate statistics
$total_tolls = count($tolls);
$total_amount = array_sum(array_column($tolls, 'amount'));

// Format numbers for display
function formatNumber($number)
{
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return number_format($number, 2);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Tolls and Violations Management</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
    <!-- Additional Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .toll-row {
            border-left: 4px solid transparent;
        }

        .toll-row.unconfirmed {
            border-left-color: #ffc107;
        }

        .toll-row.confirmed {
            border-left-color: #0d6efd;
        }

        .toll-row.paid {
            border-left-color: #198754;
        }

        .file-preview {
            max-width: 100px;
            max-height: 100px;
            object-fit: contain;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Tolls and Violations</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Type here...">
                        </div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <!-- End Navbar -->

        <div class="container-fluid py-4">
            <!-- User Greeting Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-road fa-2x me-3"></i>
                                    <div>
                                        <h4 class="mb-0">Tolls and Violations Management</h4>
                                        <p class="text-sm text-muted mb-0">Track and manage driver tolls and violations</p>
                                    </div>
                                </div>
                                <a href="add_toll.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Toll/Violation
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Search</label>
                                    <input type="text" name="search" class="form-control" placeholder="Search by driver, invoice, or plate" value="<?php echo htmlspecialchars($search ?? ''); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Month</label>
                                    <select name="month" class="form-select">
                                        <option value="">All Months</option>
                                        <?php
                                        $months = [
                                            '01' => 'January',
                                            '02' => 'February',
                                            '03' => 'March',
                                            '04' => 'April',
                                            '05' => 'May',
                                            '06' => 'June',
                                            '07' => 'July',
                                            '08' => 'August',
                                            '09' => 'September',
                                            '10' => 'October',
                                            '11' => 'November',
                                            '12' => 'December'
                                        ];
                                        foreach ($months as $value => $name) {
                                            $selected = (isset($_GET['month']) && $_GET['month'] == $value) ? 'selected' : '';
                                            echo "<option value='$value' $selected>$name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Year</label>
                                    <select name="year" class="form-select">
                                        <option value="">All Years</option>
                                        <?php
                                        $currentYear = date('Y');
                                        for ($year = $currentYear; $year >= $currentYear - 5; $year--) {
                                            $selected = (isset($_GET['year']) && $_GET['year'] == $year) ? 'selected' : '';
                                            echo "<option value='$year' $selected>$year</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="Unpaid" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Unpaid') ? 'selected' : ''; ?>>Unpaid</option>
                                        <option value="Confirmed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="Paid" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Paid') ? 'selected' : ''; ?>>Paid</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter me-2"></i>Apply Filters
                                        </button>
                                        <a href="tolls.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Clear
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Entries</p>
                                        <?php
                                        $stmt = $conn->query("SELECT COUNT(*) FROM tbltolls_violations");
                                        $total_entries = $stmt->fetchColumn();
                                        ?>
                                        <h5 class="font-weight-bolder mb-0">
                                            <?php echo $total_entries; ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fas fa-list-ol text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Amount (Confirmed)</p>
                                        <?php
                                        $stmt = $conn->query("SELECT SUM(total_amount) FROM tbltolls_violations WHERE status = 'Confirmed'");
                                        $total_amount = $stmt->fetchColumn() ?: 0;
                                        ?>
                                        <h5 class="font-weight-bolder mb-0">
                                            $<?php echo number_format($total_amount, 2); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-dollar-sign text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Late Penalties</p>
                                        <?php
                                        $stmt = $conn->query("SELECT SUM(late_penalty) FROM tbltolls_violations WHERE status = 'Confirmed'");
                                        $total_penalties = $stmt->fetchColumn() ?: 0;
                                        ?>
                                        <h5 class="font-weight-bolder mb-0">
                                            $<?php echo number_format($total_penalties, 2); ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-exclamation-circle text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Paid</p>
                                        <?php
                                        $stmt = $conn->query("SELECT COUNT(*) FROM tbltolls_violations WHERE status = 'Paid'");
                                        $total_paid = $stmt->fetchColumn();
                                        ?>
                                        <h5 class="font-weight-bolder mb-0">
                                            <?php echo $total_paid; ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fas fa-check-circle text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tolls and Violations List -->
            <div class="card mb-4">
                <div class="card-header pb-0">
                    <h6>Unpaid Tolls and Violations</h6>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Driver</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Invoice #</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Due Date</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Notice Date</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Plate #</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Amount</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Late Penalty</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Deducted</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get filter values
                                $search = $_GET['search'] ?? '';
                                $month = $_GET['month'] ?? '';
                                $year = $_GET['year'] ?? '';
                                $status = $_GET['status'] ?? '';

                                // Build the base query
                                $query = "SELECT t.*, u.name as driver_name,
                                         c.name as created_by_name,
                                         cf.name as confirmed_by_name,
                                         CASE 
                                             WHEN t.paid_by_type = 'admin' AND p.name IS NOT NULL THEN CONCAT(p.name, ' - Admin')
                                             WHEN t.paid_by_type = 'driver' AND du.name IS NOT NULL THEN CONCAT(du.name, ' - Driver')
                                             WHEN t.paid_by_type = 'admin' THEN CONCAT('Admin ID: ', t.paid_by, ' - Admin')
                                             WHEN t.paid_by_type = 'driver' THEN CONCAT('Driver ID: ', t.paid_by, ' - Driver')
                                             ELSE 'Unknown'
                                         END as paid_by_name
                                         FROM tbltolls_violations t 
                                         JOIN tbluser u ON t.driver_id = u.id 
                                         LEFT JOIN tbladmin c ON t.created_by = c.id
                                         LEFT JOIN tbladmin cf ON t.confirmed_by = cf.id
                                         LEFT JOIN tbladmin p ON t.paid_by = p.id
                                         LEFT JOIN tbluser du ON t.paid_by = du.id
                                         WHERE 1=1";

                                // Add search condition
                                if (!empty($search)) {
                                    $query .= " AND (u.name LIKE :search OR t.invoice_number LIKE :search OR t.plate_number LIKE :search)";
                                }

                                // Add month and year conditions
                                if (!empty($month) && !empty($year)) {
                                    $query .= " AND MONTH(t.due_date) = :month AND YEAR(t.due_date) = :year";
                                } elseif (!empty($month)) {
                                    $query .= " AND MONTH(t.due_date) = :month";
                                } elseif (!empty($year)) {
                                    $query .= " AND YEAR(t.due_date) = :year";
                                }

                                // Add status condition
                                if (!empty($status)) {
                                    $query .= " AND t.status = :status";
                                }

                                // Prepare and execute the query for unpaid tolls
                                $unpaid_query = $query . " AND t.status = 'Unpaid' ORDER BY t.due_date DESC";
                                $stmt = $conn->prepare($unpaid_query);

                                if (!empty($search)) {
                                    $search_param = "%$search%";
                                    $stmt->bindParam(':search', $search_param);
                                }
                                if (!empty($month)) {
                                    $stmt->bindParam(':month', $month);
                                }
                                if (!empty($year)) {
                                    $stmt->bindParam(':year', $year);
                                }
                                if (!empty($status)) {
                                    $stmt->bindParam(':status', $status);
                                }

                                $stmt->execute();
                                $tolls = $stmt->fetchAll();

                                // Prepare and execute the query for paid tolls
                                $paid_query = $query . " AND t.status = 'Paid' ORDER BY t.due_date DESC";
                                $stmt = $conn->prepare($paid_query);

                                if (!empty($search)) {
                                    $stmt->bindParam(':search', $search_param);
                                }
                                if (!empty($month)) {
                                    $stmt->bindParam(':month', $month);
                                }
                                if (!empty($year)) {
                                    $stmt->bindParam(':year', $year);
                                }
                                if (!empty($status)) {
                                    $stmt->bindParam(':status', $status);
                                }

                                $stmt->execute();
                                $paid_tolls = $stmt->fetchAll();

                                foreach ($tolls as $toll):
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex px-2 py-1">
                                                <div class="d-flex flex-column justify-content-center">
                                                    <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($toll['driver_name']); ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($toll['invoice_number']); ?></p>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo date('M d, Y', strtotime($toll['due_date'])); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo date('M d, Y', strtotime($toll['notice_date'])); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($toll['plate_number']); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($toll['total_amount'], 2); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($toll['late_penalty'], 2); ?></span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-sm bg-<?php echo $toll['is_deducted'] === 'Yes' ? 'success' : 'warning'; ?>">
                                                <?php echo $toll['is_deducted']; ?>
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-sm bg-<?php echo $toll['status'] === 'Unpaid' ? 'danger' : 'success'; ?>">
                                                <?php echo ucfirst($toll['status']); ?>
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="btn-group" role="group">
                                                <a href="view_toll.php?id=<?php echo $toll['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit_toll.php?id=<?php echo $toll['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button onclick="markAsPaid(<?php echo $toll['id']; ?>)" class="btn btn-sm btn-success">
                                                    <i class="fas fa-dollar-sign"></i>
                                                </button>
                                                <button onclick="deleteToll(<?php echo $toll['id']; ?>)" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Paid Tolls and Violations List -->
            <div class="card mt-4">
                <div class="card-header pb-0">
                    <h6>Paid Tolls and Violations</h6>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Driver</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Invoice #</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Due Date</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Notice Date</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Plate #</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Total Amount</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Late Penalty</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Deducted</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Paid By</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($paid_tolls as $toll):
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex px-2 py-1">
                                                <div class="d-flex flex-column justify-content-center">
                                                    <h6 class="mb-0 text-sm"><?php echo htmlspecialchars($toll['driver_name']); ?></h6>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0"><?php echo htmlspecialchars($toll['invoice_number']); ?></p>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo date('M d, Y', strtotime($toll['due_date'])); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo date('M d, Y', strtotime($toll['notice_date'])); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold"><?php echo htmlspecialchars($toll['plate_number']); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($toll['total_amount'], 2); ?></span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold">$<?php echo number_format($toll['late_penalty'], 2); ?></span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-sm bg-success">
                                                <?php echo $toll['is_deducted']; ?>
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <span class="badge badge-sm bg-success">
                                                Paid
                                            </span>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="text-secondary text-xs font-weight-bold">
                                                <?php
                                                if (!empty($toll['paid_by_name'])) {
                                                    echo htmlspecialchars($toll['paid_by_name']);
                                                } else {
                                                    echo '<span class="text-muted">Legacy Entry</span>';
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="btn-group" role="group">
                                                <a href="view_toll.php?id=<?php echo $toll['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                © <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Tolls and Violations Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <!-- View Toll Modal -->
    <div class="modal fade" id="viewTollModal" tabindex="-1" role="dialog" aria-labelledby="viewTollModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewTollModalLabel">Toll/Violation Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Driver:</strong> <span id="viewDriver"></span></p>
                            <p><strong>Invoice Number:</strong> <span id="viewInvoice"></span></p>
                            <p><strong>Due Date:</strong> <span id="viewDueDate"></span></p>
                            <p><strong>Notice Date:</strong> <span id="viewNoticeDate"></span></p>
                            <p><strong>Plate Number:</strong> <span id="viewPlate"></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Total Amount:</strong> <span id="viewTotalAmount"></span></p>
                            <p><strong>Late Penalty:</strong> <span id="viewLatePenalty"></span></p>
                            <p><strong>Deducted:</strong> <span id="viewDeducted"></span></p>
                            <p><strong>Status:</strong> <span id="viewStatus"></span></p>
                            <p><strong>Issued By:</strong> <span id="viewIssuedBy"></span></p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <p><strong>Description:</strong></p>
                            <p id="viewDescription"></p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p><strong>Additional Amount:</strong> <span id="viewAdditionalAmount"></span></p>
                            <p><strong>Additional Amount Date:</strong> <span id="viewAdditionalDate"></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>File:</strong> <span id="viewFile"></span></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>

    <script>
        // View Toll function
        function viewToll(id) {
            window.location.href = `view_toll.php?id=${id}`;
        }

        // Edit Toll function
        function editToll(id) {
            window.location.href = `edit_toll.php?id=${id}`;
        }

        // Confirm Toll function
        function confirmToll(id) {
            if (confirm('Are you sure you want to confirm this toll/violation?')) {
                fetch('process_toll.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=confirm&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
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

        // Delete Toll function
        function deleteToll(id) {
            if (confirm('Are you sure you want to delete this toll/violation?')) {
                fetch('process_toll.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=delete&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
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

        // Mark as Paid function
        function markAsPaid(id) {
            if (confirm('Are you sure you want to mark this toll/violation as paid?')) {
                fetch('process_toll.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=pay&id=${id}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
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
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>