<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('accounting-admin')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

// Get load ID from URL
$load_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch load details
$stmt = $conn->prepare("
    SELECT l.*, 
        u.name as driver_name,
        c.name as created_by_name,
        conf.name as confirmed_by_name,
        proc.name as processed_by_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id AND u.user_type = 'driver'
    LEFT JOIN tbluser c ON l.created_by = c.id
    LEFT JOIN tbluser conf ON l.confirmed_by = conf.id
    LEFT JOIN tbluser proc ON l.processed_by = proc.id
    WHERE l.id = ?
    LIMIT 1
");
$stmt->execute([$load_id]);
$load = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$load) {
    echo "<div class='alert alert-danger'>Load not found.</div>";
    exit();
}

// Fetch accounting user profile (who created the load)
$accounting_user = null;
function getUserOrAdminById($conn, $user_id)
{
    // Check tbluser
    $stmt = $conn->prepare("SELECT *, 'user' AS source FROM tbluser WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user)
        return $user;

    // If not found, check tbladmin
    $stmt = $conn->prepare("SELECT *, 'admin' AS source FROM tbladmin WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    return $admin ?: null;
}

// Fetch created_by user or admin
$accounting_user = $load['created_by'] ? getUserOrAdminById($conn, $load['created_by']) : null;

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Load Details</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .id-card {
            background: #f5f8fc;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            padding: 1.5rem 1rem 1rem 1rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        .id-card img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            border: 4px solid #fff;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.10);
            margin-bottom: 1rem;
        }

        .id-card .name {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .id-card .role {
            font-size: 1rem;
            color: #64748b;
            margin-bottom: 0.5rem;
        }

        .id-card .email {
            font-size: 0.95rem;
            color: #888;
        }

        .table-sm th,
        .table-sm td {
            padding: 0.45rem 0.75rem;
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4 d-print-none">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <h2>Load Details: <?= htmlspecialchars($load['load_number']) ?></h2>
                    <div>
                        <a href="accounting_overview.view.php" class="btn btn-secondary me-2">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fa fa-print"></i> Print
                        </button>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 d-print-none">
                    <div class="id-card">
                        <?php
                        $profile_photo = '../../media/asset-corp.png';
                        if (
                            $accounting_user &&
                            !empty($accounting_user['profile_photo']) &&
                            file_exists(__DIR__ . '/../../uploads/profile_photos/' . $accounting_user['profile_photo'])
                        ) {
                            $profile_photo = '../../uploads/profile_photos/' . $accounting_user['profile_photo'];
                        }
                        ?>
                        <img src="<?= htmlspecialchars($profile_photo) ?>" alt="Profile Photo">
                        <?php if ($accounting_user): ?>
                            <div class="name"><?= htmlspecialchars($accounting_user['name']) ?></div>
                            <div class="email"><?= htmlspecialchars($accounting_user['email']) ?></div>
                        <?php else: ?>
                            <div class="name">No user profile found.</div>
                        <?php endif; ?>

                    </div>
                </div>
                <div class="col-md-8 col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="d-print-none">Load Information</h5>
                            <table class="table table-bordered table-sm" id="print-table">
                                <?php
                                $fields = [
                                    'load_number' => 'Load #',
                                    'work_order_number' => 'Work Order #',
                                    'carrier' => 'Carrier',
                                    'company' => 'Company',
                                    'load_date' => 'Load Date',
                                    'origin' => 'Origin',
                                    'destination' => 'Destination',
                                    'dispatcher' => 'Dispatcher',
                                    'loaded_miles' => 'Loaded Miles',
                                    'deadhead_miles' => 'Deadhead Miles',
                                    'pickup_time' => 'Pickup Time',
                                    'dropoff_time' => 'Dropoff Time',
                                    'truck_number' => 'Truck #',
                                    'trailer_number' => 'Trailer #',
                                    'driver_name' => 'Driver Name',
                                    'ship_date' => 'Ship Date',
                                    'delivery_date' => 'Delivery Date',
                                    'actual_delivery_date' => 'Actual Delivery Date',
                                    'customer' => 'Customer',
                                    'weight' => 'Weight',
                                    'rate_amount' => 'Rate Amount',
                                    'rate_per_mile' => 'Rate Per Mile',
                                    'factoring_company' => 'Factoring Company',
                                    'status' => 'Status',
                                    'eta' => 'ETA',
                                    'notes' => 'Notes',
                                    'created_by_name' => 'Created By',
                                    'created_at' => 'Created At',
                                    'confirmed_by_name' => 'Confirmed By',
                                    'confirmed_date' => 'Confirmed Date',
                                    'updated_at' => 'Updated At',
                                    'processed_by_name' => 'Processed By',
                                    'processed_date' => 'Processed Date',
                                ];
                                foreach ($fields as $key => $label):
                                    if (isset($load[$key])): ?>
                                        <tr>
                                            <th><?= htmlspecialchars($label) ?></th>
                                            <td><?= htmlspecialchars($load[$key]) ?></td>
                                        </tr>
                                    <?php endif;
                                endforeach;
                                ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            #print-table,
            #print-table * {
                visibility: visible;
            }

            #print-table {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }

            .d-print-none {
                display: none !important;
            }
        }
    </style>
</body>

</html>