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

$fuel_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$fuel_id) {
    header("Location: accounting_overview.view.php");
    exit();
}

// Fetch fuel log details with driver information and created_by name from both tables
$stmt = $conn->prepare("
    SELECT f.*, 
        d.name as driver_name, 
        d.profile_photo as driver_photo, 
        d.email as driver_email,
        COALESCE(admin.name, user.name) as created_by_name,
        CASE 
            WHEN admin.name IS NOT NULL THEN 'admin'
            WHEN user.name IS NOT NULL THEN 'user'
            ELSE 'system'
        END as created_by_type
    FROM tblfuel_logs f
    LEFT JOIN tbluser d ON f.driver_id = d.id AND d.user_type = 'driver'
    LEFT JOIN tbladmin admin ON f.created_by = admin.id
    LEFT JOIN tbluser user ON f.created_by = user.id
    WHERE f.id = ?
    LIMIT 1
");
$stmt->execute([$fuel_id]);
$fuel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fuel) {
    $_SESSION['error_message'] = "Fuel Log not found.";
    header("Location: accounting_overview.view.php");
    exit();
}

// Calculate total cost
$total_cost = $fuel['gallons'] * $fuel['cost_per_gallon'];

// Profile photo logic
$profile_photo = '../../media/asset-corp.png';
if (!empty($fuel['driver_photo']) && file_exists(__DIR__ . '/../../uploads/profile_photos/' . $fuel['driver_photo'])) {
    $profile_photo = '../../uploads/profile_photos/' . $fuel['driver_photo'];
}

$receipt_exists = false;
$receipt_full_path = '';
if (!empty($fuel['receipt_path'])) {
    $receipt_full_path = __DIR__ . '/../../' . $fuel['receipt_path'];
    $receipt_exists = file_exists($receipt_full_path);
}


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Fuel Log Details - <?= htmlspecialchars($fuel['driver_name']) ?></title>
    <?php include '../../includes/header_includes.php'; ?>
    <style>
        .id-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(60, 72, 100, 0.15);
            padding: 2rem 1.5rem;
            text-align: center;
            margin-bottom: 2rem;
            color: white;
        }

        .id-card img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
            margin-bottom: 1rem;
        }

        .id-card .name {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .id-card .role {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .id-card .contact-info {
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.3rem;
        }

        .fuel-summary {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            border-radius: 15px;
            padding: 1.5rem;
            color: white;
            margin-bottom: 2rem;
            text-align: center;
        }

        .fuel-summary .amount {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .fuel-summary .label {
            font-size: 1rem;
            opacity: 0.9;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e3e6f0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f3f6;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #5e72e4;
            font-size: 0.9rem;
        }

        .info-value {
            font-weight: 500;
            color: #32325d;
        }

        .receipt-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            border: 2px dashed #dee2e6;
        }

        .receipt-icon {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 1rem;
        }

        .activity-item {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border-left: 4px solid #5e72e4;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .btn-download {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            color: white;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .user-badge {
            font-size: 0.75rem;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            margin-left: 0.5rem;
        }

        .admin-badge {
            background-color: #dc3545;
            color: white;
        }

        .user-badge-regular {
            background-color: #28a745;
            color: white;
        }

        .system-badge {
            background-color: #6c757d;
            color: white;
        }

        @media print {
            .d-print-none {
                display: none !important;
            }

            .info-card,
            .fuel-summary {
                background: white !important;
                color: black !important;
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }

            .id-card {
                background: white !important;
                color: black !important;
                border: 1px solid #ddd !important;
            }
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include '../../includes/sidenav.php'; ?>
    <?php include '../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <!-- Header Section -->
            <div class="row mb-4 d-print-none">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-0">Fuel Log Details</h2>
                        <p class="text-muted mb-0">Entry #<?= $fuel_id ?> -
                            <?= date('F d, Y', strtotime($fuel['fuel_date'])) ?>
                        </p>
                    </div>
                    <div>
                        <a href="accounting_overview.view.php" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left me-2"></i>Back to Overview
                        </a>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Driver Information -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="id-card">
                        <img src="<?= htmlspecialchars($profile_photo) ?>" alt="Driver Photo">
                        <div class="name"><?= htmlspecialchars($fuel['driver_name'] ?: 'Unknown Driver') ?></div>
                        <div class="role">Driver</div>
                        <?php if ($fuel['driver_email']): ?>
                            <div class="contact-info">
                                <i class="fas fa-envelope me-2"></i><?= htmlspecialchars($fuel['driver_email']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Fuel Summary -->
                    <div class="fuel-summary">
                        <div class="amount">$<?= number_format($total_cost, 2) ?></div>
                        <div class="label">Total Fuel Cost</div>
                        <hr style="border-color: rgba(255,255,255,0.3);">
                        <div class="row text-center">
                            <div class="col-6">
                                <div style="font-size: 1.2rem; font-weight: 600;"><?= $fuel['gallons'] ?></div>
                                <div style="font-size: 0.8rem; opacity: 0.8;">Gallons</div>
                            </div>
                            <div class="col-6">
                                <div style="font-size: 1.2rem; font-weight: 600;">
                                    $<?= number_format($fuel['cost_per_gallon'], 3) ?></div>
                                <div style="font-size: 0.8rem; opacity: 0.8;">Per Gallon</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fuel Log Details -->
                <div class="col-lg-8 col-md-6 mb-4">
                    <div class="info-card">
                        <h5 class="mb-3">
                            <i class="fas fa-gas-pump text-primary me-2"></i>Fuel Log Information
                        </h5>

                        <div class="info-row">
                            <span class="info-label">Fuel Date</span>
                            <span class="info-value"><?= date('F d, Y', strtotime($fuel['fuel_date'])) ?></span>
                        </div>

                        <?php if ($fuel['truck_id']): ?>
                            <div class="info-row">
                                <span class="info-label">Truck ID</span>
                                <span class="info-value">
                                    <span class="badge bg-secondary"><?= htmlspecialchars($fuel['truck_id']) ?></span>
                                </span>
                            </div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Gallons</span>
                            <span class="info-value">
                                <span class="badge bg-info"><?= $fuel['gallons'] ?> gal</span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Cost per Gallon</span>
                            <span
                                class="info-value text-success fw-bold">$<?= number_format($fuel['cost_per_gallon'], 3) ?></span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Total Cost</span>
                            <span class="info-value text-success fw-bold">$<?= number_format($total_cost, 2) ?></span>
                        </div>

                        <?php if ($fuel['odometer']): ?>
                            <div class="info-row">
                                <span class="info-label">Odometer Reading</span>
                                <span class="info-value">
                                    <span class="badge bg-warning text-dark"><?= number_format($fuel['odometer']) ?>
                                        miles</span>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if ($fuel['notes']): ?>
                            <div class="info-row">
                                <span class="info-label">Notes</span>
                                <span class="info-value"><?= htmlspecialchars($fuel['notes']) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Created By</span>
                            <span class="info-value">
                                <i class="fas fa-user-check text-success me-1"></i>
                                <?= htmlspecialchars($fuel['created_by_name'] ?: 'System') ?>
                                <?php if ($fuel['created_by_type'] && $fuel['created_by_name']): ?>
                                    <span
                                        class="user-badge <?= $fuel['created_by_type'] === 'admin' ? 'admin-badge' : 'user-badge-regular' ?>">
                                        <?= ucfirst($fuel['created_by_type']) ?>
                                    </span>
                                <?php elseif (!$fuel['created_by_name']): ?>
                                    <span class="user-badge system-badge">System</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Created At</span>
                            <span class="info-value"><?= date('F d, Y g:i A', strtotime($fuel['created_at'])) ?></span>
                        </div>
                    </div>

                    <!-- Receipt Section -->
                    <div class="info-card">
                        <h5 class="mb-3">
                            <i class="fas fa-receipt text-primary me-2"></i>Fuel Receipt
                        </h5>

                        <?php if ($receipt_exists): ?>
                            <div class="receipt-section bg-success bg-opacity-10 border-success">
                                <div class="receipt-icon text-success">
                                    <i class="fas fa-file-check"></i>
                                </div>
                                <h6 class="text-success mb-3">Receipt Available</h6>
                                <p class="text-muted mb-3">Receipt file has been uploaded and is ready for download.</p>
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="<?= '../../' . htmlspecialchars($fuel['receipt_path']) ?>" target="_blank"
                                        class="btn btn-outline">
                                        <i class="fas fa-eye me-2"></i>View Receipt
                                    </a>
                                    <a href="process/download_receipt.php?fuel_id=<?= $fuel_id ?>" class="btn btn-download">
                                        <i class="fas fa-download me-2"></i>Download Receipt
                                    </a>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    File: <?= basename($fuel['receipt_path']) ?>
                                </small>
                            </div>
                        <?php else: ?>
                            <div class="receipt-section">
                                <div class="receipt-icon">
                                    <i class="fas fa-file-times"></i>
                                </div>
                                <h6 class="text-muted mb-2">No Receipt Available</h6>
                                <p class="text-muted mb-0">No receipt file has been uploaded for this fuel entry.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </main>
</body>

</html>