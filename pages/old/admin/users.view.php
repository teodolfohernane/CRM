<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('users')) {
    header("Location: forbidden.view.php");
    exit();
}


if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

function e($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT id, name, email, user_type, role_type, department, company, birthdate, status FROM tbluser ORDER BY name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$user_roles = ['safety' => 'Safety', 'driver' => 'Driver', 'dispatch' => 'Dispatch', 'accounting' => 'Accounting', 'admin' => 'Admin'];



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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Users Management</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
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
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <div class="row">
                <div class="hero">
                    <h2>Manage Users</h2>
                    <p class="mb-0">
                        Manage all users in your organization.
                    </p>
                </div>
            </div>

            <div class="row mb-4">
                <!-- Total Users -->
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Users</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo $total_users; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fa-solid fa-users text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Active Users -->
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Active Users</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo $active_users; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fa-solid fa-user-check text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Inactive Users -->
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Inactive Users</p>
                                        <h5 class="font-weight-bolder mb-0"><?php echo $inactive_users; ?></h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                                        <i class="fa-solid fa-user-slash text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- User Types Breakdown -->
                <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="numbers">
                                <p class="text-sm mb-0 text-capitalize font-weight-bold">Users</p>
                                <?php
                                // Define icons and badge colors for each user type
                                $user_type_icons = [
                                    'safety' => ['icon' => 'fa-shield-halved', 'color' => 'bg-gradient-info'],
                                    'driver' => ['icon' => 'fa-truck', 'color' => 'bg-gradient-warning'],
                                    'dispatch' => ['icon' => 'fa-headset', 'color' => 'bg-gradient-primary'],
                                    'accounting' => ['icon' => 'fa-calculator', 'color' => 'bg-gradient-success'],
                                    'admin' => ['icon' => 'fa-user-shield', 'color' => 'bg-gradient-danger'],
                                ];
                                foreach ($user_roles as $key => $label):
                                    $icon = isset($user_type_icons[$key]) ? $user_type_icons[$key]['icon'] : 'fa-user';
                                    $color = isset($user_type_icons[$key]) ? $user_type_icons[$key]['color'] : 'bg-gradient-secondary';
                                    ?>
                                    <div class="d-flex align-items-center mb-1">
                                        <span class="badge <?php echo $color; ?> me-2 d-flex align-items-center"
                                            style="min-width:110px;">
                                            <i class="fa-solid <?php echo $icon; ?> me-1"></i>
                                            <?php echo $label; ?>
                                        </span>
                                        <span
                                            class="fw-bold"><?php echo isset($role_counts[$key]) ? $role_counts[$key] : 0; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>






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
                                    <i class="fas fa-users-cog me-2"></i>Set Permissions for Usertype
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
                            <h6>User List</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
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
                                        <?php if (!empty($users)): ?>
                                            <?php foreach ($users as $user): ?>
                                                <?php
                                                $role = $user['user_type'];
                                                $roleLabel = isset($user_roles[$role]) ? $user_roles[$role] : ucfirst($role);
                                                ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="../../media/asset-corp.png" class="user-img-thumb me-2"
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
                                                            <?php if (!has_access('view')): ?>
                                                                <button class="btn btn-sm btn-info" title="Permissions"
                                                                    onclick="openPermissionsModal(<?php echo (int) $user['id']; ?>, '<?php echo e(addslashes($user['name'])); ?>')">
                                                                    <i class="fas fa-key"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            <?php if (!has_access('update')): ?>
                                                                <button class="btn btn-sm btn-warning" title="Edit"
                                                                    onclick="openEditUserModal('<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>')">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <button class="btn btn-sm btn-danger" title="Delete"
                                                                    onclick="deleteUserDirect(<?php echo (int) $user['id']; ?>)">
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr id="noUsersRow">
                                                <td colspan="6" class="text-center">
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
            </div>
            <nav>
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

    <script>
        document.getElementById('addUserTypeSelect').addEventListener('change', function () {
            var roleTypeGroup = document.getElementById('roleTypeGroup');
            if (this.value === 'driver') {
                roleTypeGroup.style.display = '';
            } else {
                roleTypeGroup.style.display = 'none';
                document.getElementById('roleTypeSelect').value = '';
            }
        });

        document.getElementById('editUserType').addEventListener('change', function () {
            var group = document.getElementById('editRoleTypeGroup');
            if (this.value === 'driver') {
                group.style.display = '';
            } else {
                group.style.display = 'none';
                document.getElementById('editRoleTypeSelect').value = '';
            }
        });


        function togglePassword(fieldId, el) {
            const input = document.getElementById(fieldId);
            if (input.type === 'password') {
                input.type = 'text';
                el.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                input.type = 'password';
                el.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }
        document.getElementById('addUserTypeSelect').addEventListener('change', function () {
            var companyGroup = document.getElementById('addCompanyGroup');
            var departmentGroup = document.getElementById('addDepartmentGroup');
            if (this.value === 'driver') {
                companyGroup.style.display = '';
                departmentGroup.style.display = 'none';
                document.getElementById('addDepartmentSelect').value = '';
            } else if (this.value === 'admin') {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = 'none';
                document.getElementById('addCompany').value = '';
                document.getElementById('addDepartmentSelect').value = '';
            } else if (this.value) {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = '';
                document.getElementById('addCompany').value = '';
            } else {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = 'none';
                document.getElementById('addCompany').value = '';
                document.getElementById('addDepartmentSelect').value = '';
            }
        });

        document.getElementById('editUserType').addEventListener('change', function () {
            var companyGroup = document.getElementById('editCompanyGroup');
            var departmentGroup = document.getElementById('editDepartmentGroup');
            if (this.value === 'driver') {
                companyGroup.style.display = '';
                departmentGroup.style.display = 'none';
                document.getElementById('editDepartmentSelect').value = '';
            } else if (this.value === 'admin') {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = 'none';
                document.getElementById('editCompany').value = '';
                document.getElementById('editDepartmentSelect').value = '';
            } else if (this.value) {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = '';
                document.getElementById('editCompany').value = '';
            } else {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = 'none';
                document.getElementById('editCompany').value = '';
                document.getElementById('editDepartmentSelect').value = '';
            }
        });

        function openEditUserModal(userJson) {
            var user = JSON.parse(userJson);
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editName').value = user.name;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editUserType').value = user.user_type;
            document.getElementById('editBirthdate').value = user.birthdate || '';
            document.getElementById('editPassword').value = '';

            var companyGroup = document.getElementById('editCompanyGroup');
            var departmentGroup = document.getElementById('editDepartmentGroup');

            if (user.user_type === 'driver') {
                companyGroup.style.display = '';
                departmentGroup.style.display = 'none';
                document.getElementById('editCompany').value = user.company || '';
                document.getElementById('editDepartmentSelect').value = '';
            } else {
                companyGroup.style.display = 'none';
                departmentGroup.style.display = '';
                document.getElementById('editCompany').value = '';
                document.getElementById('editDepartmentSelect').value = user.department || '';
            }

            var roleTypeGroup = document.getElementById('editRoleTypeGroup');
            var roleTypeSelect = document.getElementById('editRoleTypeSelect');

            if (user.user_type === 'driver') {
                roleTypeGroup.style.display = '';
                let found = false;
                for (let i = 0; i < roleTypeSelect.options.length; i++) {
                    if (roleTypeSelect.options[i].value === user.role_type) {
                        found = true;
                        break;
                    }
                }
                if (!found && user.role_type) {
                    let opt = document.createElement('option');
                    opt.value = user.role_type;
                    opt.text = user.role_type.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
                    roleTypeSelect.appendChild(opt);
                }
                roleTypeSelect.value = user.role_type || '';
            } else {
                roleTypeGroup.style.display = 'none';
                roleTypeSelect.value = '';
            }
            var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
            modal.show();
        }

        let userIdToDelete = null;

        function deleteUserDirect(userId) {
            userIdToDelete = userId;
            var modal = new bootstrap.Modal(document.getElementById('deleteUserConfirmModal'));
            modal.show();
        }

        function deleteUser() {
            userIdToDelete = document.getElementById('editUserId').value;
            var modal = new bootstrap.Modal(document.getElementById('deleteUserConfirmModal'));
            modal.show();
        }

        document.getElementById('confirmDeleteUserBtn').addEventListener('click', function () {
            if (userIdToDelete) {
                document.getElementById('deleteUserId').value = userIdToDelete;
            }
        });

        function openPermissionsModal(userId, userName) {
            document.getElementById('permUserId').value = userId;
            document.getElementById('permUserName').textContent = userName;

            // Reset general permissions
            ['perm-general-update', 'perm-general-view', 'perm-general-edit'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.checked = false;
            });

            // Reset ALL module checkboxes (accounting, dispatch, driver)
            [
                // Accounting
                'perm-module-loans-accounting', 'perm-module-tolls-accounting', 'perm-module-truckrentals-accounting',
                'perm-module-leasepurchase-accounting', 'perm-module-lampugnano-accounting', 'perm-module-fuel-accounting',
                'perm-module-driverprofile-accounting', 'perm-module-notes-accounting', 'perm-module-messages-accounting',
                // Dispatch
                'perm-module-dispatch-dispatch', 'perm-module-rateconfirmation-dispatch', 'perm-module-driverequipment-dispatch',
                'perm-module-accountprofile-dispatch', 'perm-module-dispatcherpay-dispatch', 'perm-module-announcements-dispatch',
                'perm-module-schedule-dispatch', 'perm-module-eld-dispatch', 'perm-module-brokerage-dispatch',
                'perm-module-loadboard-dispatch', 'perm-module-projectmanagement-dispatch', 'perm-module-notes-dispatch',
                'perm-module-messages-dispatch',
                // Driver
                'perm-module-tolls-driver', 'perm-module-fuel-driver', 'perm-module-payroll-driver', 'perm-module-loads-driver',
                'perm-module-loans-driver', 'perm-module-leasepurchase-driver', 'perm-module-announcement-driver',
                'perm-module-halloffame-driver', 'perm-module-violation-driver', 'perm-module-driverprofile-driver',
                'perm-module-maintenance-driver', 'perm-module-messages-driver', 'perm-module-birthday-driver',
                'perm-module-schedule-driver',

                // Admin
                'perm-module-dashboard-admin', 'perm-module-users-admin', 'perm-module-activeusers-admin',
                'perm-module-userlogs-admin', 'perm-module-dispatch-admin', 'perm-module-safety-admin',
                'perm-module-accounting-admin', 'perm-module-driveroverview-admin', 'perm-module-driverprofiles-admin',
                'perm-module-driverlogs-admin', 'perm-module-filemanager-admin', 'perm-module-folder-admin',
                'perm-module-retrieval-admin', 'perm-module-reports-admin', 'perm-module-accountsettings-admin',
                'perm-module-systemsettings-admin', 'perm-module-systemlogs-admin', 'perm-module-quicklinks-admin',
                'perm-module-compliance-admin', 'perm-module-brokerage-admin',


            ].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.checked = false;
            });

            document.getElementById('moduleAccessSection').style.display = 'none';

            fetch('./api/get_user_permission.php?user_id=' + userId)
                .then(res => res.json())
                .then(data => {
                    console.log('API permissions:', data)
                    if (data && data.permissions) {
                        if (data.permissions.general_view) document.getElementById('perm-general-view').checked = true;
                        if (data.permissions.general_update) document.getElementById('perm-general-update').checked = true;
                    }

                    if (data && data.user_type) {
                        const userType = data.user_type.trim().toLowerCase();
                        document.getElementById('moduleAccessSection').style.display = '';
                        document.getElementById('accountingModules').style.display = (userType === 'accounting') ? '' : 'none';
                        document.getElementById('dispatchModules').style.display = (userType === 'dispatch') ? '' : 'none';
                        document.getElementById('driverModules').style.display = (userType === 'driver') ? '' : 'none';
                        document.getElementById('adminModules').style.display = (userType === 'admin') ? '' : 'none';
                        document.getElementById('safetyModules').style.display = (userType === 'safety') ? '' : 'none';
                    } else {
                        document.getElementById('moduleAccessSection').style.display = 'none';
                    }

                    // Set module permissions if visible
                    if (document.getElementById('accountingModules').style.display === '' && data.permissions && data.permissions.modules) {
                        if (data.permissions.modules.loans) document.getElementById('perm-module-loans-accounting').checked = true;
                        if (data.permissions.modules.tolls) document.getElementById('perm-module-tolls-accounting').checked = true;
                        if (data.permissions.modules.truck_rentals) document.getElementById('perm-module-truckrentals-accounting').checked = true;
                        if (data.permissions.modules.lease_purchase) document.getElementById('perm-module-leasepurchase-accounting').checked = true;
                        if (data.permissions.modules.lampugnano) document.getElementById('perm-module-lampugnano-accounting').checked = true;
                        if (data.permissions.modules.fuel) document.getElementById('perm-module-fuel-accounting').checked = true;
                        if (data.permissions.modules.driver_profile) document.getElementById('perm-module-driverprofile-accounting').checked = true;
                        if (data.permissions.modules.notes) document.getElementById('perm-module-notes-accounting').checked = true;
                        if (data.permissions.modules.messages) document.getElementById('perm-module-messages-accounting').checked = true;
                    } else if (document.getElementById('dispatchModules').style.display === '' && data.permissions && data.permissions.modules) {
                        if (data.permissions.modules.notes) document.getElementById('perm-module-notes').checked = true;
                        if (data.permissions.modules.dispatch_management) document.getElementById('perm-module-dispatch-dispatch').checked = true;
                        if (data.permissions.modules.rate_confirmation) document.getElementById('perm-module-rateconfirmation-dispatch').checked = true;
                        if (data.permissions.modules.driver_equipment) document.getElementById('perm-module-driverequipment-dispatch').checked = true;
                        if (data.permissions.modules.account_profile) document.getElementById('perm-module-accountprofile-dispatch').checked = true;
                        if (data.permissions.modules.dispatcher_pay) document.getElementById('perm-module-dispatcherpay-dispatch').checked = true;
                        if (data.permissions.modules.announcements) document.getElementById('perm-module-announcements-dispatch').checked = true;
                        if (data.permissions.modules.schedule) document.getElementById('perm-module-schedule-dispatch').checked = true;
                        if (data.permissions.modules.eld) document.getElementById('perm-module-eld-dispatch').checked = true;
                        if (data.permissions.modules.brokerage) document.getElementById('perm-module-brokerage-dispatch').checked = true;
                        if (data.permissions.modules.load_board) document.getElementById('perm-module-loadboard-dispatch').checked = true;
                        if (data.permissions.modules.project_management) document.getElementById('perm-module-projectmanagement-dispatch').checked = true;
                        if (data.permissions.modules.messages) document.getElementById('perm-module-messages-dispatch').checked = true;
                    } else if (document.getElementById('driverModules').style.display === '' && data.permissions && data.permissions.modules) {
                        if (data.permissions.modules.tolls) document.getElementById('perm-module-tolls-driver').checked = true;
                        if (data.permissions.modules.fuel) document.getElementById('perm-module-fuel-driver').checked = true;
                        if (data.permissions.modules.payroll) document.getElementById('perm-module-payroll-driver').checked = true;
                        if (data.permissions.modules.loads) document.getElementById('perm-module-loads-driver').checked = true;
                        if (data.permissions.modules.loans) document.getElementById('perm-module-loans-driver').checked = true;
                        if (data.permissions.modules.lease_purchase) document.getElementById('perm-module-leasepurchase-driver').checked = true;
                        if (data.permissions.modules.announcement) document.getElementById('perm-module-announcement-driver').checked = true;
                        if (data.permissions.modules.hall_of_fame) document.getElementById('perm-module-halloffame-driver').checked = true;
                        if (data.permissions.modules.violation) document.getElementById('perm-module-violation-driver').checked = true;
                        if (data.permissions.modules.driver_profile) document.getElementById('perm-module-driverprofile-driver').checked = true;
                        if (data.permissions.modules.maintenance) document.getElementById('perm-module-maintenance-driver').checked = true;
                        if (data.permissions.modules.messages) document.getElementById('perm-module-messages-driver').checked = true;
                        if (data.permissions.modules.birthday_notification) document.getElementById('perm-module-birthday-driver').checked = true;
                        if (data.permissions.modules.schedule) document.getElementById('perm-module-schedule-driver').checked = true;
                    } else if (document.getElementById('adminModules').style.display === '' && data.permissions && data.permissions.modules) {
                        if (data.permissions.modules.dashboard) document.getElementById('perm-module-dashboard-admin').checked = true;
                        if (data.permissions.modules.users) document.getElementById('perm-module-users-admin').checked = true;
                        if (data.permissions.modules.active_users) document.getElementById('perm-module-activeusers-admin').checked = true;
                        if (data.permissions.modules.user_logs) document.getElementById('perm-module-userlogs-admin').checked = true;
                        if (data.permissions.modules.dispatch) document.getElementById('perm-module-dispatch-admin').checked = true;
                        if (data.permissions.modules.safety) document.getElementById('perm-module-safety-admin').checked = true;
                        if (data.permissions.modules.accounting) document.getElementById('perm-module-accounting-admin').checked = true;
                        if (data.permissions.modules.driver_overview) document.getElementById('perm-module-driveroverview-admin').checked = true;
                        if (data.permissions.modules.driver_profiles) document.getElementById('perm-module-driverprofiles-admin').checked = true;
                        if (data.permissions.modules.compliance) document.getElementById('perm-module-compliance-admin').checked = true;
                        if (data.permissions.modules.brokerage) document.getElementById('perm-module-brokerage-admin').checked = true;
                        // Add these if you have them in your HTML:
                        if (data.permissions.modules.driver_logs) document.getElementById('perm-module-driverlogs-admin').checked = true;
                        if (data.permissions.modules.announcement) document.getElementById('perm-module-announcement-admin').checked = true;
                        if (data.permissions.modules.hall_of_fame) document.getElementById('perm-module-halloffame-admin').checked = true;
                        if (data.permissions.modules.file_manager) document.getElementById('perm-module-filemanager-admin').checked = true;
                        if (data.permissions.modules.folder) document.getElementById('perm-module-folder-admin').checked = true;
                        if (data.permissions.modules.retrieval) document.getElementById('perm-module-retrieval-admin').checked = true;
                        if (data.permissions.modules.schedule) document.getElementById('perm-module-schedule-admin').checked = true;
                        if (data.permissions.modules.reports) document.getElementById('perm-module-reports-admin').checked = true;
                        if (data.permissions.modules.account_settings) document.getElementById('perm-module-accountsettings-admin').checked = true;
                        if (data.permissions.modules.system_settings) document.getElementById('perm-module-systemsettings-admin').checked = true;
                        if (data.permissions.modules.system_logs) document.getElementById('perm-module-systemlogs-admin').checked = true;
                        if (data.permissions.modules.quicklinks) document.getElementById('perm-module-quicklinks-admin').checked = true;
                    } else if (document.getElementById('safetyModules').style.display === '' && data.permissions && data.permissions.modules) {
                        if (data.permissions.modules.dashboard) document.getElementById('perm-module-dashboard-safety').checked = true;
                        if (data.permissions.modules.safety_compliance) document.getElementById('perm-module-safetycompliance-safety').checked = true;
                        if (data.permissions.modules.claims) document.getElementById('perm-module-claims-safety').checked = true;
                        if (data.permissions.modules.maintenance) document.getElementById('perm-module-maintenance-safety').checked = true;
                        if (data.permissions.modules.announcement) document.getElementById('perm-module-announcement-safety').checked = true;
                        if (data.permissions.modules.messages) document.getElementById('perm-module-messages-safety').checked = true;
                        if (data.permissions.modules.project_management) document.getElementById('perm-module-projectmanagement-safety').checked = true;
                        if (data.permissions.modules.schedule) document.getElementById('perm-module-schedule-safety').checked = true;
                        if (data.permissions.modules.notes_reminders) document.getElementById('perm-module-notesreminders-safety').checked = true;
                        if (data.permissions.modules.renewals) document.getElementById('perm-module-renewals-safety').checked = true;
                    }
                });

            var modal = new bootstrap.Modal(document.getElementById('permissionsModal'));
            modal.show();
        }

        const bulkPermissionBtn = document.querySelector('[data-bs-target="#bulkPermissionModal"]');
        if (bulkPermissionBtn) {
            bulkPermissionBtn.addEventListener('click', function () {
                console.log('Bulk Permission button clicked');
            });
        }

        // Existing bulk permission logic
        const bulkUserType = document.getElementById('bulkUserType');
        if (bulkUserType) {
            bulkUserType.addEventListener('change', toggleBulkModuleAccess);
        }

        function toggleBulkModuleAccess() {
            const role = bulkUserType.value.toLowerCase();

            // Hide all by default
            document.getElementById('bulkModuleAccessSection').style.display = 'none';
            document.getElementById('bulkAccountingModules').style.display = 'none';
            document.getElementById('bulkDispatchModules').style.display = 'none';
            document.getElementById('bulkDriverModules').style.display = 'none';
            document.getElementById('bulkAdminModules').style.display = 'none';
            document.getElementById('bulkSafetyModules').style.display = 'none'; // <-- ADD THIS

            // Show the correct section
            if (role === 'accounting') {
                document.getElementById('bulkModuleAccessSection').style.display = '';
                document.getElementById('bulkAccountingModules').style.display = '';
            } else if (role === 'dispatch') {
                document.getElementById('bulkModuleAccessSection').style.display = '';
                document.getElementById('bulkDispatchModules').style.display = '';
            } else if (role === 'driver') {
                document.getElementById('bulkModuleAccessSection').style.display = '';
                document.getElementById('bulkDriverModules').style.display = '';
            } else if (role === 'admin') {
                document.getElementById('bulkModuleAccessSection').style.display = '';
                document.getElementById('bulkAdminModules').style.display = '';
            } else if (role === 'safety') { // <-- ADD THIS
                document.getElementById('bulkModuleAccessSection').style.display = '';
                document.getElementById('bulkSafetyModules').style.display = '';
            }
        }
        function toggleSelectAllModule(module) {
            let sectionId = '';
            if (module === 'accounting') sectionId = 'accountingModules';
            if (module === 'dispatch') sectionId = 'dispatchModules';
            if (module === 'driver') sectionId = 'driverModules';
            if (module === 'admin') sectionId = 'adminModules';
            if (module === 'safety') sectionId = 'safetyModules'; // <-- ADD THIS

            const section = document.getElementById(sectionId);
            if (!section) return;

            const selectAll = document.getElementById('select-all-' + module);
            const checkboxes = section.querySelectorAll('input[type="checkbox"].form-check-input:not([id^="select-all-"])');

            checkboxes.forEach(cb => {
                if (!cb.disabled) cb.checked = selectAll.checked;
            });
        }

        function updateSelectAllCheckbox(module) {
            let sectionId = '';
            if (module === 'accounting') sectionId = 'accountingModules';
            if (module === 'dispatch') sectionId = 'dispatchModules';
            if (module === 'driver') sectionId = 'driverModules';
            if (module === 'admin') sectionId = 'adminModules';
            if (module === 'safety') sectionId = 'safetyModules'; // <-- ADD THIS

            const section = document.getElementById(sectionId);
            if (!section) return;

            const selectAll = document.getElementById('select-all-' + module);
            const checkboxes = section.querySelectorAll('input[type="checkbox"].form-check-input:not([id^="select-all-"])');
            selectAll.checked = Array.from(checkboxes).every(cb => cb.checked);
        }


        function toggleBulkSelectAllModule(module) {
            let sectionId = '';
            if (module === 'accounting') sectionId = 'bulkAccountingModules';
            if (module === 'dispatch') sectionId = 'bulkDispatchModules';
            if (module === 'driver') sectionId = 'bulkDriverModules';
            if (module === 'admin') sectionId = 'bulkAdminModules';
            if (module === 'safety') sectionId = 'bulkSafetyModules'; // <-- ADD THIS

            const section = document.getElementById(sectionId);
            if (!section) return;

            const selectAll = document.getElementById('bulk-select-all-' + module);
            const checkboxes = section.querySelectorAll('input[type="checkbox"].form-check-input:not([id^="bulk-select-all-"])');

            checkboxes.forEach(cb => {
                if (!cb.disabled) cb.checked = selectAll.checked;
            });
        }

        function updateBulkSelectAllCheckbox(module) {
            let sectionId = '';
            if (module === 'accounting') sectionId = 'bulkAccountingModules';
            if (module === 'dispatch') sectionId = 'bulkDispatchModules';
            if (module === 'driver') sectionId = 'bulkDriverModules';
            if (module === 'admin') sectionId = 'bulkAdminModules';
            if (module === 'safety') sectionId = 'bulkSafetyModules'; // <-- ADD THIS

            const section = document.getElementById(sectionId);
            if (!section) return;

            const selectAll = document.getElementById('bulk-select-all-' + module);
            const checkboxes = section.querySelectorAll('input[type="checkbox"].form-check-input:not([id^="bulk-select-all-"])');
            selectAll.checked = Array.from(checkboxes).every(cb => cb.checked);
        }
    </script>
    <script>
        let currentPage = 1;
        const pageSize = 10;

        function paginate(array, page_size, page_number) {
            return array.slice((page_number - 1) * page_size, page_number * page_size);
        }

        function renderPagination(totalItems, pageSize, currentPage, onPageChange) {
            const totalPages = Math.ceil(totalItems / pageSize);
            const pagination = document.getElementById('tablePagination');
            let html = '';



            html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
        <a class="page-link custom-page-link arrow" href="#" tabindex="-1" onclick="changePage(${currentPage - 1});return false;">
            &#8249;
        </a>
    </li>`;
            let start = 1;
            let end = totalPages;
            if (totalPages > 5) {
                if (currentPage <= 3) {
                    start = 1;
                    end = 5;
                } else if (currentPage >= totalPages - 2) {
                    start = totalPages - 4;
                    end = totalPages;
                } else {
                    start = currentPage - 2;
                    end = currentPage + 2;
                }
            }

            for (let i = start; i <= end; i++) {
                html += `<li class="page-item${i === currentPage ? ' active' : ''}">
            <a class="page-link custom-page-link" href="#" onclick="changePage(${i});return false;">${i}</a>
        </li>`;
            }

            // Next arrow
            html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
        <a class="page-link custom-page-link arrow" href="#" onclick="changePage(${currentPage + 1});return false;">
            &#8250;
        </a>
    </li>`;

            pagination.innerHTML = html;
        }

        function changePage(page) {
            if (page < 1) page = 1;
            const totalPages = Math.ceil(filteredUsers.length / pageSize);
            if (page > totalPages) page = totalPages;
            currentPage = page;
            renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
            renderPagination(filteredUsers.length, pageSize, currentPage, changePage);
        }

        // --- Integrate with Search ---
        let allUsers = <?php echo json_encode($users); ?>;
        let filteredUsers = allUsers;

        function renderUsersTable(users) {
            const tbody = document.querySelector('table tbody');
            if (!users.length) {
                tbody.innerHTML = `<tr id="noUsersRow">
                    <td colspan = "7" class="text-center">
                        <div class="no-users py-4">
                            <i class="fas fa-user-slash fa-2x mb-2"></i>
                            <h4>No Users Found</h4>
                            <p>There are currently no users in the system.</p>
                        </div>
                </td >
            </tr > `;
                document.getElementById('tablePagination').innerHTML = '';
                return;
            }
            tbody.innerHTML = users.map(user => {
                const role = user.user_type;
                const roleLabel = <?php echo json_encode($user_roles); ?>[role] || (role.charAt(0).toUpperCase() + role.slice(1));
                return `
                <td>
                    <div class="d-flex align-items-center">
                        <img src="../../media/asset-corp.png" class="user-img-thumb me-2" alt="User">
                        <span class="text-xs fw-bold">${user.name}</span>
                    </div>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.email}</span>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.department
                        ? user.department.replace(/\b\w/g, l => l.toUpperCase())
                        : 'N/A'
                    }</span>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.company
                        ? user.company.replace(/\b\w/g, l => l.toUpperCase())
                        : 'N/A'
                    }</span>
                </td>
                <td>
                    <div class="d-flex flex-column">
                        <span class="text-xs font-weight-bold">${roleLabel}</span>
                        ${role === 'driver' && user.role_type ? `<span class="text-muted text-xs">${user.role_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</span>` : ''}
                    </div>
                </td>
                <td>
                    <span class="status-badge badge ${user.status === 'active' ? 'bg-success' : 'bg-danger'}">
                        ${user.status ? user.status.charAt(0).toUpperCase() + user.status.slice(1) : 'Inactive'}
                    </span>
                </td>
                <td class="align-middle text-center">
                    <div class="btn-group">
                        <button class="btn btn-sm btn-info" title="Permissions"
                            onclick="openPermissionsModal(${parseInt(user.id)}, '${user.name.replace(/'/g, "\\'")}')">
                            <i class="fas fa-key"></i>
                        </button>
                        <button class="btn btn-sm btn-warning" title="Edit"
                            onclick="openEditUserModal('${htmlspecialchars(JSON.stringify(user))}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" title="Delete"
                            onclick="deleteUserDirect(${parseInt(user.id)})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </td >
            </tr >
        `;
            }).join('');
        }

        // Fuse.js search integration
        const fuseOptions = {
            keys: ['name', 'email', 'department', 'company', 'user_type', 'role_type'],
            threshold: 0.4
        };

        document.addEventListener('DOMContentLoaded', function () {
            renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
            renderPagination(filteredUsers.length, pageSize, currentPage, changePage);

            document.getElementById('userSearch').addEventListener('input', function () {
                const search = this.value.trim();
                if (!search) {
                    filteredUsers = allUsers;
                } else {
                    const fuse = new Fuse(allUsers, fuseOptions);
                    const result = fuse.search(search);
                    filteredUsers = result.map(r => r.item);
                }
                currentPage = 1;
                renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
                renderPagination(filteredUsers.length, pageSize, currentPage, changePage);
            });
        });

        // Helper for escaping HTML in JS
        function htmlspecialchars(str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }
    </script>
    <form id="deleteUserForm" method="POST" action="process/process_user.php" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="user_id" id="deleteUserId">
    </form>
    </body>

</html>