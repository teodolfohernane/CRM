<?php
session_start();
require_once __DIR__ . '/../../config/db_connect.php';
require_once __DIR__ . '/../../helper/theme.php';
require_once __DIR__ . '/../../helper/user_access.php';
require_once __DIR__ . '/../../includes/functions.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('safety')) {
    header("Location: forbidden.view.php");
    exit();
}


$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

$safety_users = $conn->query("
    SELECT 
        u.id, 
        u.name,
        u.email, 
        u.profile_photo,        -- Add this line
        u.created_at,
        u.last_login,
        u.status,
        COUNT(DISTINCT i.id) AS inspection_count
    FROM tbluser u
    LEFT JOIN inspections i ON i.inspector_id = u.id
    WHERE u.user_type = 'safety'
    GROUP BY u.id, u.name, u.email, u.profile_photo, u.created_at, u.last_login, u.status
    ORDER BY u.name
")->fetchAll(PDO::FETCH_ASSOC);

$total_safety_users = count($safety_users);
$active_users = array_filter($safety_users, function ($user) {
    return $user['status'] === 'active';
});
$total_active = count($active_users);
$total_inspections = array_sum(array_column($safety_users, 'inspection_count'));
$total_alerts = array_sum(array_column($safety_users, 'alert_count'));
$total_monitoring = array_sum(array_column($safety_users, 'monitoring_count'));

$photo_dir = '../../uploads/profile_photo/';
$default_photo = '../../media/asset-corp.png';
$profile_photo = $default_photo;
if (!empty($user['profile_photo']) && file_exists($photo_dir . $user['profile_photo'])) {
    $profile_photo = $photo_dir . $user['profile_photo'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Safety User Selection</title>
    <?php include __DIR__ . '/../../includes/header_includes.php'; ?>

</head>
<style>
    .user-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.5rem;
    }

    .user-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
        padding: 1.25rem 1rem;
        display: flex;
        align-items: center;
        min-height: 140px;
        height: 140px;
        box-sizing: border-box;
        position: relative;
    }

    .user-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        font-weight: 700;
        color: #fff;
        margin-right: 1rem;
        object-fit: cover;
        border: 2px solid #e2e8f0;
    }

    .user-avatar.initials {
        background: #4caf50;
    }

    .user-info {
        flex: 1;
    }

    .user-name {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.1rem;
    }

    .user-email {
        font-size: 0.85rem;
        color: #64748b;
        margin-bottom: 0.1rem;
    }

    .user-meta {
        font-size: 0.75rem;
        color: #888;
    }

    .user-status {
        font-size: 0.75rem;
        font-weight: 600;
        color: #fff;
        background: #4caf50;
        border-radius: 6px;
        padding: 2px 8px;
    }

    .user-status.inactive {
        background: #f44336;
    }
</style>
<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include __DIR__ . '/../../includes/sidenav.php'; ?>
    <?php include __DIR__ . '/../../includes/floating_action_button.php'; ?>
    <?php include __DIR__ . '/../../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include __DIR__ . '/../../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="../../dashboard.view.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="../../users.view.php">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Safety Users</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title"><i class="fas fa-users me-3"></i>Safety User Selection</h2>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-3">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSafetyUserModal">
                    <i class="fas fa-user-plus me-1"></i> Add Safety User
                </button>
            </div>
            <div class="user-card-grid mb-5">
                <?php if (empty($safety_users)): ?>
                    <div class="no-record col-12 text-center py-5">
                        <i class="fa-solid fa-users-slash" style="font-size:3rem; color:#bbb;"></i>
                        <h4 class="mt-3">No Safety Users Found</h4>
                        <p>There are currently no safety users in the system.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($safety_users as $user): ?>
                        <?php
                        $profileFilePath = __DIR__ . '/../../uploads/profile_photo/' . $user['profile_photo'];
                        $defaultWebPath = '/projectasset/media/asset-corp.png';
                        if (!empty($user['profile_photo']) && file_exists($profileFilePath)) {
                            $imgSrc = '/projectasset/uploads/profile_photo/' . $user['profile_photo'];
                        } else {
                            $imgSrc = $defaultWebPath;
                        }
                        ?>
                        <div class="user-card position-relative">
                            <!-- (Optional) Ellipsis Dropdown for actions -->
                            <div class="dropdown position-absolute" style="top: 12px; right: 16px;">
                                <button class="btn btn-link text-dark p-0" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="safety_user.view.php?id=<?= $user['id'] ?>">View</a>
                                    </li>
                                    <li>
                                        <button class="dropdown-item" data-bs-toggle="modal"
                                            data-bs-target="#editSafetyUserModal<?= $user['id'] ?>">Edit</button>
                                    </li>
                                    <li>
                                        <button class="dropdown-item text-danger" data-bs-toggle="modal"
                                            data-bs-target="#deleteSafetyUserModal<?= $user['id'] ?>">Delete</button>
                                    </li>
                                </ul>
                            </div>

                            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($user['name']) ?>"
                                class="user-avatar" />
                            <div class="user-info">
                                <div class="user-name"><?= ucwords(strtolower(htmlspecialchars($user['name']))) ?></div>
                                <div class="user-email"><?= strtolower(htmlspecialchars($user['email'])) ?></div>
                                <div class="user-meta">
                                    <span class="user-status <?= $user['status'] === 'active' ? '' : 'inactive' ?>">
                                        <?= ucfirst(strtolower($user['status'])) ?>
                                    </span>
                                    <span class="ms-2"><i class="fa fa-calendar-alt me-1"></i>Joined
                                        <?= date('M Y', strtotime($user['created_at'])) ?></span>
                                    <?php if (!empty($user['last_login'])): ?>
                                        <span class="ms-2"><i class="fa fa-clock me-1"></i>Last Login
                                            <?= date('M d, Y', strtotime($user['last_login'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php include __DIR__ . '/../../components/modals/edit_safety_modal.php'; ?>
            <?php include __DIR__ . '/../../components/modals/delete_safety_modal.php'; ?>
            <?php include __DIR__ . '/../../components/modals/add_safety_modal.php'; ?>
            <!-- Footer -->
            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Safety User Selection
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <?php include __DIR__ . '/../../components/toast/toast.php'; ?>
    <script src="/projectasset/pages/admin/assets/js/TOAST.js"></script>
    </body>

</html>