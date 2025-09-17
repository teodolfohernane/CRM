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

$expense_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch asset transport expense details
$stmt = $conn->prepare("
    SELECT *
    FROM tblasset_transport_expenses
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$expense_id]);
$expense = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$expense) {
    echo "<div class='alert alert-danger'>Asset Transport Expense not found.</div>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Asset Transport Expense Details</title>
    <?php include '../../includes/header_includes.php'; ?>
    <style>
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
                    <h2>Asset Transport Expense Details: <?= htmlspecialchars($expense['expense_name']) ?></h2>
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
                <div class="col-md-8 col-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="d-print-none">Asset Transport Expense Information</h5>
                            <table class="table table-bordered table-sm" id="print-table">
                                <?php
                                $fields = [
                                    'vendor' => 'Vendor',
                                    'expense_date' => 'Date',
                                    'status' => 'Status',
                                    'unique_id' => 'Unique ID',
                                    'payment_account_number' => 'Account #',
                                    'expense_name' => 'Expense Name',
                                    'amount' => 'Amount',
                                    'description' => 'Description',
                                    'created_at' => 'Created At',
                                ];
                                foreach ($fields as $key => $label):
                                    if (!isset($expense[$key]))
                                        continue;
                                    ?>
                                    <tr>
                                        <th><?= htmlspecialchars($label) ?></th>
                                        <td>
                                            <?php
                                            if ($key === 'amount') {
                                                echo '$' . htmlspecialchars($expense[$key]);
                                            } else {
                                                echo htmlspecialchars($expense[$key]);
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