<?php
require_once __DIR__ . '/../../config/session_config.php';
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../helper/user_module_access.php';
require_once __DIR__ . '/../../helper/theme.php';
require_once __DIR__ . '/../../includes/functions.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('accounting-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

$toll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch paid toll details
$stmt = $conn->prepare("
    SELECT t.*, 
        d.name as driver_name, 
        d.profile_photo as driver_photo, 
        d.email as driver_email
    FROM tbltolls_violations t
    LEFT JOIN tbluser d ON t.driver_id = d.id AND d.user_type = 'driver'
    WHERE t.id = ?
    LIMIT 1
");
$stmt->execute([$toll_id]);
$toll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$toll) {
    echo "<div class='alert alert-danger'>Paid Toll not found.</div>";
    exit();
}

// Profile photo logic
$profile_photo = '../../../media/asset-corp.png';
if (!empty($toll['driver_photo']) && file_exists(__DIR__ . '/../../uploads/profile_photos/' . $toll['driver_photo'])) {
    $profile_photo = '../../../uploads/profile_photos/' . $toll['driver_photo'];
}

// Paid By: driver name
$paid_by_name = '';
if (!empty($toll['paid_by'])) {
    $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'driver'");
    $user->execute([$toll['paid_by']]);
    $paid_by_name = $user->fetchColumn();
}

// Confirmed By: accounting name
$confirmed_by_name = '';
if (!empty($toll['confirmed_by'])) {
    $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
    $user->execute([$toll['confirmed_by']]);
    $confirmed_by_name = $user->fetchColumn();
}

// Created By: accounting name
$created_by_name = '';
if (!empty($toll['created_by'])) {
    $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
    $user->execute([$toll['created_by']]);
    $created_by_name = $user->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Paid Toll Details</title>
    <?php include '../../includes/header_includes.php'; ?>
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
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4 d-print-none">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <h2>Paid Toll Details: <?= htmlspecialchars($toll['invoice_number']) ?></h2>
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
                        <img src="<?= htmlspecialchars($profile_photo) ?>" alt="Profile Photo">
                        <div class="name"><?= htmlspecialchars($toll['driver_name']) ?></div>
                        <div class="role">Driver</div>
                        <div class="email"><?= htmlspecialchars($toll['driver_email']) ?></div>
                    </div>
                </div>
                <div class="col-md-8 col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="d-print-none">Paid Toll Information</h5>
                            <table class="table table-bordered table-sm" id="print-table">
                                <?php
                                $fields = [
                                    'invoice_number' => 'Invoice #',
                                    'due_date' => 'Due Date',
                                    'notice_date' => 'Notice Date',
                                    'is_deducted' => 'Is Deducted',
                                    'total_amount' => 'Total Amount',
                                    'late_penalty' => 'Late Penalty',
                                    'issued_by' => 'Issued By',
                                    'plate_number' => 'Plate Number',
                                    'description' => 'Description',
                                    'additional_amount' => 'Additional Amount',
                                    'additional_amount_date' => 'Additional Amount Date',
                                    'source' => 'Source',
                                    'status' => 'Status',
                                    'file_path' => 'File',
                                    'created_by' => 'Created By',
                                    'created_at' => 'Created At',
                                    'confirmed_at' => 'Confirmed At',
                                    'confirmed_by' => 'Confirmed By',
                                    'paid_at' => 'Paid At',
                                    'paid_by' => 'Paid By',
                                ];
                                foreach ($fields as $key => $label):
                                    if (!isset($toll[$key]) && !in_array($key, ['paid_by', 'confirmed_by', 'created_by']))
                                        continue;
                                    ?>
                                    <tr>
                                        <th><?= htmlspecialchars($label) ?></th>
                                        <td>
                                            <?php
                                            if ($key === 'paid_by') {
                                                echo htmlspecialchars($paid_by_name ?: $toll['paid_by']);
                                            } elseif ($key === 'confirmed_by') {
                                                echo htmlspecialchars($confirmed_by_name ?: $toll['confirmed_by']);
                                            } elseif ($key === 'created_by') {
                                                echo htmlspecialchars($created_by_name ?: $toll['created_by']);
                                            } elseif ($key === 'total_amount' || $key === 'late_penalty' || $key === 'additional_amount') {
                                                echo '$' . htmlspecialchars($toll[$key]);
                                            } elseif ($key === 'file_path' && !empty($toll[$key])) {
                                                echo '<a href="../../uploads/tolls/' . htmlspecialchars($toll[$key]) . '" target="_blank">View File</a>';
                                            } else {
                                                echo htmlspecialchars($toll[$key]);
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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