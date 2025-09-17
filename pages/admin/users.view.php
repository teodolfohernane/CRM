<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'helper/user_module_access.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}


if (!has_access('users-admin')) {
    header("Location: forbidden.view.php");
    exit();
}


function e($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$can_manage_super_admin = (isset($_SESSION['user_type'], $_SESSION['source']) && $_SESSION['user_type'] === 'super_admin' && $_SESSION['source'] === 'tbladmin');

$stmt = $conn->query("SELECT id, name, email, user_type, role_type, department, company, birthdate, status FROM tbluser ORDER BY name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Exclude super_admins from the main users table; they are managed in tbladmin
$users_for_table = array_values(array_filter($users, function ($u) {
    return ($u['user_type'] ?? '') !== 'super_admin';
}));

$user_roles = ['safety' => 'Safety', 'driver' => 'Driver', 'dispatch' => 'Dispatch', 'accounting' => 'Accounting', 'sales' => 'Sales', 'admin' => 'Admin', 'it' => 'IT'];

if ($can_manage_super_admin) {
    $user_roles = ['super_admin' => 'Super Admin'] + $user_roles;
}



$total_users = count($users);
$active_users = 0;
$inactive_users = 0;
$role_counts = [];
foreach ($users as $user) {
    if ($user['status'] === 'active')
        $active_users++;
    else
        $inactive_users++;
    $role = $user['user_type'];
    if (!isset($role_counts[$role]))
        $role_counts[$role] = 0;
    $role_counts[$role]++;
}
$all_roles_for_overview = [
    'admin' => 'Admin',
    'accounting' => 'Accounting',
    'sales' => 'Sales',
    'dispatch' => 'Dispatcher',
    'driver' => 'Driver',
    'safety' => 'Safety',
    'it' => 'IT',
];
$role_counts_for_overview = [];
foreach ($all_roles_for_overview as $key => $label) {
    $role_counts_for_overview[$key] = $role_counts[$key] ?? 0;
}
$current_user_permissions = get_module_permissions('users-admin');

$super_admins = [];
if ($can_manage_super_admin) {
    $stmt = $conn->prepare("SELECT id, name, email, user_type FROM tbladmin WHERE user_type = 'super_admin' ORDER BY name ASC");
    $stmt->execute();
    $super_admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Users Management</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        /* Theme-aware stat cards */
        .stat-card {
            border-radius: 1rem;
            border: 1px solid #e0e7ef;
            background: #fff;
            box-shadow: var(--card-shadow);
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .stat-label {
            color: var(--secondary-color);
            font-size: .85rem;
            font-weight: 600;
            margin: 0;
        }

        .stat-value {
            font-weight: 800;
            font-size: 1.5rem;
            margin: .15rem 0 0;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex-shrink: 0;
        }

        .stat-icon.primary {
            background: var(--primary-color);
        }

        .stat-icon.success {
            background: var(--success-color);
        }

        .stat-icon.danger {
            background: var(--danger-color);
        }

        .short-modal .modal-body {
            max-height: 350px;
            overflow-y: auto;
        }

        .card-action {
            min-height: 350px;
        }

        .form-password-toggle {
            position: relative;
        }

        .form-password-toggle .toggle-password {
            position: absolute;
            right: 10px;
            top: 38px;
            cursor: pointer;
            z-index: 2;
        }

        .user-img-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid #eee;
        }

        .table td,
        .table th {
            vertical-align: middle !important;
        }

        .badge-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Users</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Users Management</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Users</h2>
                </div>
            </div>



            <div class="row mb-4">
                <div class="col-lg-6 col-12 mb-3 mb-lg-0">
                    <div class="card p-3 h-100">
                        <div class="mt-3" style="height:300px;">
                            <canvas id="usersPieChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-12">
                    <div class="row g-3">
                        <?php foreach ($all_roles_for_overview as $key => $label): ?>
                            <div class="col-sm-6">
                                <div class="stat-card p-3 h-100">
                                    <div class="stat-header">
                                        <p class="stat-label mb-0">
                                            <?php
                                            // Map role to a CSS variable color token
                                            $roleColorVar = match ($key) {
                                                'admin' => 'var(--primary-color)',
                                                'super_admin' => 'var(--danger-color)',
                                                'accounting' => 'var(--badge-secondary-bg)',
                                                'sales' => 'var(--warning-color)',
                                                'dispatch' => 'var(--info-color)',
                                                'driver' => 'var(--secondary-color)',
                                                'safety' => 'var(--badge-dark-bg)',
                                                'it' => 'var(--success-color)',
                                                'user' => '#94a3b8',
                                                default => 'var(--primary-color)'
                                            }; ?>
                                            <span class="badge-dot me-2"
                                                style="background: <?php echo $roleColorVar; ?>;"></span>
                                            <?php echo e($label); ?>
                                        </p>
                                    </div>
                                    <div class="stat-value" id="role-count-<?php echo e($key); ?>">
                                        <?php echo (int) ($role_counts_for_overview[$key] ?? 0); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if ($can_manage_super_admin): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card mb-4">
                            <div class="card-header pb-0">
                                <h6>Super Administrators</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                Name
                                            </th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Email</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Role</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($super_admins)): ?>
                                            <?php foreach ($super_admins as $sa): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="/projectasset/media/assetlogo.jpg" class="user-img-thumb me-2"
                                                                alt="User">
                                                            <span class="text-xs fw-bold"><?php echo e($sa['name']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td><span class="text-xs font-weight-bold"><?php echo e($sa['email']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="text-xs font-weight-bold">Super Admin</span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted text-xs">No super admins found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>






            <div class="card mb-4 p-3">
                <form id="userSearchForm" onsubmit="return false;">
                    <div class="row align-items-center">
                        <div class="col-md-6 col-12 mb-2 mb-md-0">
                            <label for="userSearch" class="form-label">Search</label>
                            <input type="text" id="userSearch" class="form-control"
                                placeholder="Search users by name, email, company, role...">
                        </div>
                        <div class="col-md-6 col-12">
                            <div class="d-flex justify-content-end gap-2">
                                <button class="btn btn-primary" type="button" data-bs-toggle="modal"
                                    data-bs-target="#addUserModal" style="background:#ff7300;border:none;">
                                    <i class="fas fa-user-plus me-2"></i>Add User
                                </button>
                                <button class="btn btn-secondary" type="button" data-bs-toggle="modal"
                                    data-bs-target="#bulkPermissionModal" style="background:#6c6d74;border:none;">
                                    <i class="fas fa-users-cog me-2"></i>Set Permissions for User Type
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>



            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h6>Users</h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-items-center mb-0" id="regularUsersTable">
                                <thead>
                                    <tr>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Name</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Email</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Department
                                        </th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Company
                                        </th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Role</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Status</th>
                                        <th
                                            class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($users_for_table)): ?>
                                        <?php foreach ($users_for_table as $user): ?>
                                            <?php
                                            $role = $user['user_type'];
                                            $roleLabel = isset($user_roles[$role]) ? $user_roles[$role] : ucfirst($role);
                                            ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="/projectasset/media/assetlogo.jpg" class="user-img-thumb me-2"
                                                            alt="User">
                                                        <span class="text-xs fw-bold"><?php echo e($user['name']); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span
                                                        class="text-xs font-weight-bold"><?php echo e($user['email']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="text-xs font-weight-bold">
                                                        <?php echo e($user['department'] ? ucwords($user['department']) : 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="text-xs font-weight-bold">
                                                        <?php echo e($user['company'] ? ucwords($user['company']) : 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column">
                                                        <span
                                                            class="text-xs font-weight-bold"><?php echo e($roleLabel); ?></span>
                                                        <?php if ($role === 'driver' && !empty($user['role_type'])): ?>
                                                            <span class="text-muted text-xs">
                                                                <?php echo e(ucwords(str_replace('_', ' ', $user['role_type']))); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span
                                                        class="status-badge badge <?= $user['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                                        <?= ucfirst($user['status'] ?? 'inactive') ?>
                                                    </span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="btn-group">
                                                        <?php if (has_access('users-admin', 'view')): ?>
                                                            <button class="btn btn-sm btn-info permissions-btn" title="Permissions"
                                                                data-user-id="<?php echo (int) $user['id']; ?>"
                                                                data-user-name="<?php echo e($user['name']); ?>">
                                                                <i class="fas fa-key"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                style="cursor: not-allowed;">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <?php if (has_access('users-admin', 'update')): ?>
                                                            <button class="btn btn-sm btn-warning edit-btn" title="Edit"
                                                                data-user='<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>'>
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                style="cursor: not-allowed;">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <?php if (has_access('users-admin', 'update')): ?>
                                                            <button class="btn btn-sm btn-danger delete-btn" title="Delete"
                                                                data-user-id="<?php echo (int) $user['id']; ?>">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                style="cursor: not-allowed;">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr id="noUsersRow">
                                            <td colspan="7" class="text-center">
                                                <div class="no-users py-4">
                                                    <i class="fas fa-user-slash fa-2x mb-2"></i>
                                                    <h4>No Users Found</h4>
                                                    <p>There are currently no users in the system.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <nav class="mt-2">
                <ul class="pagination justify-content-start" id="tablePagination"></ul>
            </nav>
            <?php include_once 'components/modals/bulk_permission_modal.php'; ?>
            <?php include_once 'components/modals/add_user_modal.php'; ?>
            <?php include_once 'components/modals/delete_user_modal.php'; ?>
            <?php include_once 'components/modals/edit_user_modal.php'; ?>
            <?php include_once 'components/modals/permission_modal.php'; ?>
        </div>
    </main>

    <?php include_once 'components/toast/toast.php'; ?>
    <script src="assets/js/TOAST.js"></script>
    <script src="assets/js/users.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/users-scripts.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/users-pagination.js?v=<?php echo time(); ?>"></script>

    <script>
        initializePermissions(<?php echo json_encode($current_user_permissions); ?>);
        initializeUsersData(<?php echo json_encode($users); ?>);
        (function () {
            const roleLabels = <?php echo json_encode(array_values($all_roles_for_overview)); ?>;
            const roleKeys = <?php echo json_encode(array_keys($all_roles_for_overview)); ?>;
            const roleCounts = <?php echo json_encode(array_values($role_counts_for_overview)); ?>;

            function themeVar(name, fallback) {
                const v = getComputedStyle(document.body).getPropertyValue(name).trim();
                return v || fallback;
            }

            function roleColors() {
                const mapping = {
                    'admin': themeVar('--primary-color', '#1a76bf'),
                    'accounting': themeVar('--badge-secondary-bg', '#64748b'),
                    'sales': themeVar('--warning-color', '#f59e0b'),
                    'dispatch': themeVar('--info-color', '#3b82f6'),
                    'driver': themeVar('--secondary-color', '#212830'),
                    'safety': themeVar('--badge-dark-bg', '#1e293b'),
                    'it': themeVar('--success-color', '#10b981'),
                };
                return roleKeys.map(k => mapping[k] || themeVar('--primary-color', '#1a76bf'));
            }

            let usersChart;
            function renderChart() {
                const ctx = document.getElementById('usersPieChart');
                if (!ctx) return;
                const dataColors = roleColors();
                const labelColor = getComputedStyle(document.body).getPropertyValue('color') || '#222';
                if (usersChart) {
                    usersChart.destroy();
                }
                usersChart = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: roleLabels,
                        datasets: [{
                            data: roleCounts,
                            backgroundColor: dataColors,
                            borderWidth: 1,
                            borderColor: '#ffffff22'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { color: labelColor.trim() || '#222' }
                            }
                        }
                    }
                });
            }

            // Initial render
            renderChart();

            // Re-render when theme class on body changes
            const obs = new MutationObserver(() => setTimeout(renderChart, 0));
            obs.observe(document.body, { attributes: true, attributeFilter: ['class'] });
        })();
    </script>

    <form id="deleteUserForm" method="POST" action="process/process_user.php" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="user_id" id="deleteUserId">
    </form>
    </body>

</html>