<?php
session_start();

require_once __DIR__ . '/../../config/db_connect.php';
// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
if ($user_id) {
    $stmt = $conn->prepare("SELECT * FROM driverequipment_profile WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $driver_profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


$fields_driver = ['Medical Card', 'ID', 'COI', 'Registrations', 'DOT Medical Card'];
$fields_equipment = ['Truck', 'VIN', 'Model', 'Make', 'Plate #'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_profile'])) {
    $stmt = $conn->prepare("INSERT INTO driverequipment_profile 
        (user_id, driver_name, created_by, medical_card, id_card, coi, registrations, dot_medical_card, truck, vin, model, make, plate_num) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $user_id,
        $_POST['driver_name'] ?? '',
        $user_id, // created_by
        $_POST['medical_card'] ?? '',
        $_POST['id'] ?? '',
        $_POST['coi'] ?? '',
        $_POST['registrations'] ?? '',
        $_POST['dot_medical_card'] ?? '',
        $_POST['truck'] ?? '',
        $_POST['vin'] ?? '',
        $_POST['model'] ?? '',
        $_POST['make'] ?? '',
        $_POST['plate_num'] ?? ''
    ]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if (isset($_POST['delete_profile']) && isset($_POST['profile_idx'])) {
    $profile_id = (int)$_POST['profile_idx'];
    $stmt = $conn->prepare("DELETE FROM driverequipment_profile WHERE id = ? AND user_id = ?");
    $stmt->execute([$profile_id, $user_id]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if (isset($_POST['edit_profile']) && isset($_POST['edit_profile_idx'])) {
    $profile_id = (int)$_POST['edit_profile_idx'];
    $stmt = $conn->prepare("UPDATE driverequipment_profile SET 
        medical_card = ?, id_card = ?, coi = ?, registrations = ?, dot_medical_card = ?, 
        truck = ?, vin = ?, model = ?, make = ?, plate_num = ?
        WHERE id = ? AND user_id = ?");
    $stmt->execute([
        $_POST['edit_medical_card'] ?? '',
        $_POST['edit_id'] ?? '',
        $_POST['edit_coi'] ?? '',
        $_POST['edit_registrations'] ?? '',
        $_POST['edit_dot_medical_card'] ?? '',
        $_POST['edit_truck'] ?? '',
        $_POST['edit_vin'] ?? '',
        $_POST['edit_model'] ?? '',
        $_POST['edit_make'] ?? '',
        $_POST['edit_plate_num'] ?? '',
        $profile_id,
        $user_id
    ]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Profile</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }
        .driver-card {
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
            padding: 2rem 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
            min-height: 320px;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            max-width: 420px;
            margin-left: auto;
            margin-right: auto;
        }
        @media (max-width: 767.98px) {
            .driver-card {
                padding: 1.2rem 0.5rem;
                min-height: unset;
                max-width: 100%;
            }
            .driver-title {
                font-size: 1.1rem;
            }
            .equipment-grid {
                grid-template-columns: 1fr;
            }
        }
        .profile-photo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #00f3ff33;
            margin-bottom: 1rem;
        }
        .driver-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.3rem;
        }
        .driver-label {
            font-weight: 600;
            color: #374151;
            word-break: break-word;
            font-size: 0.9rem;
        }
        .driver-value {
            color: #232946;
            word-break: break-word;
            font-size: 0.9rem;
        }
        .driver-section {
            margin-bottom: 1.1em;
        }
        .equipment-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.7rem;
        }
        .equipment-item {
            background: rgba(255,255,255,0.08);
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            display: flex;
            flex-direction: column;
            font-size: 0.9rem;
        }
        .equipment-title {
            font-weight: 600;
            color: #232946;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        .equipment-meta {
            color: #4f5d75;
            font-size: 0.85rem;
            margin-bottom: 0.1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            flex-wrap: wrap;
        }
        .equipment-date {
            color: #718096;
            font-size: 0.8rem;
        }
        .fab {
            position: fixed;
            bottom: 32px;
            right: 32px;
            z-index: 1050;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            box-shadow: 0 4px 16px rgba(80,80,120,0.18);
            font-size: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        @media (max-width: 575.98px) {
            .fab {
                width: 48px;
                height: 48px;
                font-size: 1.3rem;
                bottom: 16px;
                right: 16px;
            }
        }
        .badge {
            font-size: 0.8rem !important;
        }
        .btn-sm {
            font-size: 0.8rem;
        }
        .card-header .driver-title {
            font-size: 1.1rem;
        }
        .text-white-50 {
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
        <div class="col-md-10 main-content">
            <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1">Driver Profile</h2>
                    <p class="text-muted mb-0">Add and view driver and equipment details</p>
                </div>
            </div>
            <div class="row g-4 justify-content-center">
                <?php if (!empty($driver_profiles)): ?>
                    <?php foreach ($driver_profiles as $idx => $profile): ?>
                        <div class="col-12 col-md-6 col-lg-4 d-flex justify-content-center">
                            <div class="card shadow driver-card text-center p-0" style="max-width: 420px; width: 100%; border-radius: 1.5rem; overflow: hidden;">
                                <div class="card-header bg-gradient-primary text-white" style="border-radius: 1.5rem 1.5rem 0 0;">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="driver-title mb-1" style="font-size:1.2rem;font-weight:700;">
                                            <i class="fa-solid fa-id-badge me-2"></i> <?= htmlspecialchars($profile['driver_name']) ?>
                                        </div>
                                        <div class="text-white-50" style="font-size:0.95rem;">Driver Profile #<?= count($driver_profiles) - $idx ?></div>
                                    </div>
                                </div>
                                <div class="card-body py-3 px-4">
                                    <div class="d-flex justify-content-center gap-2 mb-3">
                                        <form method="post">
                                            <input type="hidden" name="profile_idx" value="<?= $profile['id'] ?>">
                                            <button type="submit" name="delete_profile" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this profile?');">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </button>
                                        </form>
                                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editProfileModal<?= $idx ?>" data-bs-profile-id="<?= $profile['id'] ?>">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                    </div>
                                    <div class="mb-3">
                                        <span class="badge bg-info text-dark mb-2" style="font-size:1rem;">Driver Info</span>
                                        <div class="row g-2 text-start justify-content-center align-items-center">
                                            <div class="col-6 driver-label"><i class="fa-solid fa-id-card me-2"></i>Medical Card:</div>
                                            <div class="col-6 driver-value"> <?= htmlspecialchars($profile['medical_card']) ?></div>
                                            <div class="col-6 driver-label"><i class="fa-solid fa-user me-2"></i>ID:</div>
                                            <div class="col-6 driver-value"> <?= htmlspecialchars($profile['id_card']) ?></div>
                                            <div class="col-6 driver-label"><i class="fa-solid fa-file-medical me-2"></i>COI:</div>
                                            <div class="col-6 driver-value"> <?= htmlspecialchars($profile['coi']) ?></div>
                                            <div class="col-6 driver-label"><i class="fa-solid fa-clipboard-list me-2"></i>Registrations:</div>
                                            <div class="col-6 driver-value"> <?= htmlspecialchars($profile['registrations']) ?></div>
                                            <div class="col-6 driver-label"><i class="fa-solid fa-notes-medical me-2"></i>DOT Medical Card:</div>
                                            <div class="col-6 driver-value"> <?= htmlspecialchars($profile['dot_medical_card']) ?></div>
                                        </div>
                                    </div>
                                    <hr class="my-2">
                                    <div class="mb-2">
                                        <button class="btn btn-outline-secondary w-100 mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#equipmentCollapse<?= $idx ?>" aria-expanded="false" aria-controls="equipmentCollapse<?= $idx ?>">
                                            <span class="badge bg-secondary me-2" style="font-size:1rem;">Equipment Info</span>
                                            <i class="fa-solid fa-chevron-down"></i>
                                        </button>
                                        <div class="collapse" id="equipmentCollapse<?= $idx ?>">
                                            <div class="equipment-grid mt-2">
                                                <div class="equipment-item p-2" style="background: #f8fafc; border-radius: 0.7rem;">
                                                    <div class="equipment-title mb-1"><i class="fa-solid fa-truck"></i> <?= htmlspecialchars($profile['truck']) ?></div>
                                                    <div class="equipment-meta mb-1"><i class="fa-solid fa-barcode"></i> VIN: <?= htmlspecialchars($profile['vin']) ?></div>
                                                    <div class="equipment-meta mb-1"><i class="fa-solid fa-car"></i> Model: <?= htmlspecialchars($profile['model']) ?></div>
                                                    <div class="equipment-meta mb-1"><i class="fa-solid fa-industry"></i> Make: <?= htmlspecialchars($profile['make']) ?></div>
                                                    <div class="equipment-meta"><i class="fa-solid fa-id-card"></i> Plate #: <?= htmlspecialchars($profile['plate_num']) ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Edit Modal -->
                            <div class="modal fade" id="editProfileModal<?= $idx ?>" tabindex="-1" aria-labelledby="editProfileModalLabel<?= $idx ?>" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="editProfileModalLabel<?= $idx ?>">Edit Driver Profile</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form method="post">
                                            <input type="hidden" name="edit_profile_idx" value="<?= $profile['id'] ?>">
                                            <input type="hidden" name="edit_selected_driver_name" value="<?= htmlspecialchars($profile['driver_name']) ?>">
                                            <div class="modal-body">
                                                <h6 class="mb-3">Driver</h6>
                                                <?php foreach ($fields_driver as $field): 
                                                    $key = str_replace(' ', '_', strtolower($field)); ?>
                                                    <div class="mb-3">
                                                        <label for="edit_modal_<?= $key ?>_<?= $idx ?>" class="form-label"><?= $field ?></label>
                                                        <input type="text" class="form-control" name="edit_<?= $key ?>" id="edit_modal_<?= $key ?>_<?= $idx ?>" value="<?= htmlspecialchars($profile[$key]) ?>">
                                                    </div>
                                                <?php endforeach; ?>
                                                <h6 class="mb-3 mt-4">Equipment</h6>
                                                <?php foreach ($fields_equipment as $field): 
                                                    $key = str_replace([' ', '#'], ['_', 'num'], strtolower($field)); ?>
                                                    <div class="mb-3">
                                                        <label for="edit_modal_<?= $key ?>_<?= $idx ?>" class="form-label"><?= $field ?></label>
                                                        <input type="text" class="form-control" name="edit_<?= $key ?>" id="edit_modal_<?= $key ?>_<?= $idx ?>" value="<?= htmlspecialchars($profile[$key]) ?>">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="edit_profile" class="btn btn-primary">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-info">No driver profiles yet. Click the + button to add one.</div></div>
                <?php endif; ?>
            </div>
            <!-- Floating Add Button -->
            <button class="btn btn-primary fab" data-bs-toggle="modal" data-bs-target="#addProfileModal" title="Add Driver Profile">
                <i class="fa-solid fa-plus"></i>
            </button>
            <!-- Modal Form -->
            <div class="modal fade" id="addProfileModal" tabindex="-1" aria-labelledby="addProfileModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="addProfileModalLabel">Add Driver Profile</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post">
                            <div class="modal-body">
                                <h6 class="mb-3">Driver</h6>
                                <div class="mb-3">
                                    <label for="modal_driver_name" class="form-label">Driver Name</label>
                                    <input type="text" class="form-control" name="driver_name" id="modal_driver_name" value="<?= htmlspecialchars($driver_name) ?>" required>
                                </div>
                                <?php foreach ($fields_driver as $field): 
                                    $key = str_replace(' ', '_', strtolower($field)); ?>
                                    <div class="mb-3">
                                        <label for="modal_<?= $key ?>" class="form-label"><?= $field ?></label>
                                        <input type="text" class="form-control" name="<?= $key ?>" id="modal_<?= $key ?>">
                                    </div>
                                <?php endforeach; ?>
                                <h6 class="mb-3 mt-4">Equipment</h6>
                                <?php foreach ($fields_equipment as $field): 
                                    $key = str_replace([' ', '#'], ['_', 'num'], strtolower($field)); ?>
                                    <div class="mb-3">
                                        <label for="modal_<?= $key ?>" class="form-label"><?= $field ?></label>
                                        <input type="text" class="form-control" name="<?= $key ?>" id="modal_<?= $key ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="add_profile" class="btn btn-primary">Save Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
