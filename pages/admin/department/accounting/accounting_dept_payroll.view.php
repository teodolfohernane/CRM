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
    header("Location: ../../forbidden.view.php");
    exit();
}

$dept_payroll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch department payroll details
$stmt = $conn->prepare("
    SELECT p.*, 
        u.name as user_name, 
        u.profile_photo as user_photo, 
        u.email as user_email
    FROM dept_payroll p
    LEFT JOIN tbluser u ON p.user_id = u.id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$dept_payroll_id]);
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payroll) {
    echo "<div class='alert alert-danger'>Department Payroll not found.</div>";
    exit();
}

// Profile photo logic
$profile_photo = '../../media/asset-corp.png';
if (!empty($payroll['user_photo']) && file_exists(__DIR__ . '/../../uploads/profile_photos/' . $payroll['user_photo'])) {
    $profile_photo = '../../uploads/profile_photos/' . $payroll['user_photo'];
}

// Fetch accounting user (created_by)
$created_by_name = '';
if (!empty($payroll['created_by'])) {
    $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
    $stmt->execute([$payroll['created_by']]);
    $created_by_name = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Department Payroll Details</title>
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
                    <h2>Department Payroll Details: <?= htmlspecialchars($payroll['settlement_week']) ?></h2>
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
                        <div class="name"><?= htmlspecialchars($payroll['user_name']) ?></div>
                        <div class="role"><?= htmlspecialchars($payroll['department']) ?></div>
                        <div class="email"><?= htmlspecialchars($payroll['user_email']) ?></div>
                    </div>
                </div>
                <div class="col-md-8 col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="d-print-none">Department Payroll Information</h5>
                            <table class="table table-bordered table-sm" id="print-table">
                                <?php
                                $fields = [
                                    'settlement_week' => 'Settlement Week',
                                    'department' => 'Department',
                                    'pay' => 'Pay',
                                    'reimbursement' => 'Reimbursement',
                                    'paystub' => 'Paystub',
                                    'status' => 'Status',
                                    'created_by' => 'Created By',
                                    'created_at' => 'Created At',
                                ];
                                foreach ($fields as $key => $label):
                                    if (!isset($payroll[$key]) && $key !== 'created_by')
                                        continue;
                                    ?>
                                    <tr>
                                        <th><?= htmlspecialchars($label) ?></th>
                                        <td>
                                            <?php
                                            if ($key === 'created_by') {
                                                echo htmlspecialchars($created_by_name ?: $payroll['created_by']);
                                            } elseif ($key === 'paystub' && !empty($payroll[$key])) {
                                                echo '<a href="../../uploads/paystubs/' . htmlspecialchars($payroll[$key]) . '" target="_blank">View Paystub</a>';
                                            } elseif ($key === 'pay' || $key === 'reimbursement') {
                                                echo '$' . htmlspecialchars($payroll[$key]);
                                            } else {
                                                echo htmlspecialchars($payroll[$key]);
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