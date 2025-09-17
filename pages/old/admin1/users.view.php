<?php
session_start();
require_once 'config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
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

$stmt = $conn->query("SELECT id, name, email, user_type, department, birthdate FROM tbluser ORDER BY name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$user_roles = ['safety' => 'Safety', 'driver' => 'Driver', 'dispatch' => 'Dispatch', 'accounting' => 'Accounting'];
$departments = ['Accounting', 'Safety', 'Dispatch', 'N/A'];

$message = isset($_SESSION['user_message']) ? $_SESSION['user_message'] : '';
unset($_SESSION['user_message']);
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

<body class="g-sidenav-show bg-gray-100">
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
            <div class="d-flex justify-content-md-end justify-content-start mt-md-0 gap-3">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="fas fa-user-plus me-2"></i>Add User
                </button>
                <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#bulkPermissionModal">
                    <i class="fas fa-users-cog me-2"></i>Set Permissions for Department/Role
                </button>
            </div>
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo e($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6>User List</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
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
                                                Department</th>
                                            <th
                                                class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                                Role</th>
                                            <th
                                                class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($users)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center">
                                                    <p class="text-secondary text-xs font-weight-bold">No users found.</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="../../media/asset-corp.png" class="user-img-thumb me-2"
                                                                alt="User">
                                                            <span class="fw-bold"><?php echo e($user['name']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="text-xs font-weight-bold"><?php echo e($user['email']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-gradient-info"><?php echo e($user['department']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="badge bg-gradient-secondary"><?php echo e($user_roles[$user['user_type']] ?? $user['user_type']); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-info" title="Permissions"
                                                                onclick="openPermissionsModal(<?php echo (int) $user['id']; ?>, '<?php echo e(addslashes($user['name'])); ?>')">
                                                                <i class="fas fa-key"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-warning" title="Edit"
                                                                onclick="openEditUserModal('<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>')">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" title="Delete"
                                                                onclick="deleteUserDirect(<?php echo (int) $user['id']; ?>)">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="bulkPermissionModal" tabindex="-1" aria-labelledby="bulkPermissionModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <form id="bulkPermissionForm" method="POST" action="process/process_permission.php">
                        <input type="hidden" name="bulk" value="1">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="bulkPermissionModalLabel">Set Permissions for
                                    Department/Role</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select class="form-select" name="department" id="bulkDepartment">
                                        <option value="">-- Select Department --</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo e($dept); ?>"><?php echo e($dept); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">User Role</label>
                                    <select class="form-select" name="user_type" id="bulkUserType">
                                        <option value="">-- Select Role --</option>
                                        <?php foreach ($user_roles as $key => $role): ?>
                                            <option value="<?php echo e($key); ?>"><?php echo e($role); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">You can select either a department, a user role, or both.
                                    </div>
                                </div>
                                <div class="mb-2 fw-bold">Permissions to Apply:</div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.create]"
                                        id="bulk-perm-create">
                                    <label class="form-check-label" for="bulk-perm-create">Can Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.edit]"
                                        id="bulk-perm-edit">
                                    <label class="form-check-label" for="bulk-perm-edit">Can Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.delete]"
                                        id="bulk-perm-delete">
                                    <label class="form-check-label" for="bulk-perm-delete">Can Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.view]"
                                        id="bulk-perm-view">
                                    <label class="form-check-label" for="bulk-perm-view">Can View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.update]"
                                        id="bulk-perm-update">
                                    <label class="form-check-label" for="bulk-perm-update">Can Update</label>
                                </div>
                                <div class="text-muted small mt-2">All users in the selected department and/or role will
                                    have these permissions set.</div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Apply Permissions</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Add User Modal -->
            <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <form id="newUserForm" method="POST" action="process/process_user.php" autocomplete="off">
                        <input type="hidden" name="action" value="add">
                        <div class="modal-content short-modal">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title" id="addUserModalLabel"><i class="fas fa-user-plus me-2"></i>Add
                                    User</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select class="form-select" name="department" required>
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">User Role</label>
                                    <select class="form-select" name="user_type" required>
                                        <option value="">Select Role</option>
                                        <?php foreach ($user_roles as $key => $role): ?>
                                            <option value="<?php echo $key; ?>"><?php echo $role; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Birthdate</label>
                                    <input type="date" class="form-control" name="birthdate" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                                <div class="mb-3 form-password-toggle" style="position: relative;">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" id="newUserPassword"
                                        required>
                                    <span class="toggle-password" onclick="togglePassword('newUserPassword', this)"
                                        style="position: absolute; right: 10px; top: 38px; cursor: pointer;">
                                        <i class="fas fa-eye"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save New User</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit User Modal -->
            <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <form id="editUserForm" method="POST" action="process/process_permission.php" autocomplete="off">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="user_id" id="editUserId">
                        <div class="modal-content short-modal">
                            <div class="modal-header bg-secondary text-white">
                                <h5 class="modal-title" id="editUserModalLabel"><i
                                        class="fas fa-user-edit me-2"></i>Edit User</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="name" id="editName">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select class="form-select" name="department" id="editDepartment">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">User Role</label>
                                    <select class="form-select" name="user_type" id="editUserType">
                                        <option value="">Select Role</option>
                                        <?php foreach ($user_roles as $key => $role): ?>
                                            <option value="<?php echo $key; ?>"><?php echo $role; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Birthdate</label>
                                    <input type="date" class="form-control" name="birthdate" id="editBirthdate">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" name="email" id="editEmail">
                                </div>
                                <div class="mb-3 form-password-toggle">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" id="editPassword">
                                    <span class="toggle-password" onclick="togglePassword('editPassword', this)"><i
                                            class="fas fa-eye"></i></span>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-danger me-auto"
                                    onclick="deleteUser()">Delete</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-success">Save Changes</button>
                            </div>
                        </div>
                    </form>
                    <form id="deleteUserForm" method="POST" action="process/process_user.php" style="display:none;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" id="deleteUserId">
                    </form>
                </div>
            </div>


            <div class="modal fade" id="permissionsModal" tabindex="-1" aria-labelledby="permissionsModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <form id="permissionsForm" method="POST" action="process/process_permission.php">
                        <input type="hidden" name="user_id" id="permUserId">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="permissionsModalLabel">User Permissions</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div id="permUserName" class="fw-bold mb-3"></div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.create]"
                                        id="perm-general-create">
                                    <label class="form-check-label" for="perm-general-create">Can Create</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.edit]"
                                        id="perm-general-edit">
                                    <label class="form-check-label" for="perm-general-edit">Can Edit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.delete]"
                                        id="perm-general-delete">
                                    <label class="form-check-label" for="perm-general-delete">Can Delete</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.view]"
                                        id="perm-general-view">
                                    <label class="form-check-label" for="perm-general-view">Can View</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[general.update]"
                                        id="perm-general-update">
                                    <label class="form-check-label" for="perm-general-update">Can Update</label>
                                </div>
                                <div class="text-muted small mb-2">Other Permissions</div>
                                <div class="form-check disabled">
                                    <input class="form-check-input" type="checkbox" disabled>
                                    <label class="form-check-label">
                                        Coming Soon...
                                    </label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <script>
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

        function openEditUserModal(userJson) {
            var user = JSON.parse(userJson);
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editName').value = user.name;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editUserType').value = user.user_type;
            document.getElementById('editDepartment').value = user.department;
            document.getElementById('editBirthdate').value = user.birthdate || '';
            document.getElementById('editPassword').value = '';
            var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
            modal.show();
        }

        function deleteUser() {
            if (confirm('Are you sure you want to permanently delete this user?')) {
                document.getElementById('deleteUserId').value = document.getElementById('editUserId').value;
                document.getElementById('deleteUserForm').submit();
            }
        }

        function deleteUserDirect(userId) {
            if (confirm('Are you sure you want to permanently delete this user?')) {
                document.getElementById('deleteUserId').value = userId;
                document.getElementById('deleteUserForm').submit();
            }
        }

        function openPermissionsModal(userId, userName) {
            document.getElementById('permUserId').value = userId;
            document.getElementById('permUserName').textContent = userName;

            ['perm-general-create', 'perm-general-edit', 'perm-general-delete', 'perm-general-update', 'perm-general-view'].forEach(id => {
                document.getElementById(id).checked = false;
            });

            fetch('./api/get_user_permission.php?user_id=' + userId)
                .then(res => res.json())
                .then(data => {
                    if (data && data.permissions && data.permissions.general) {
                        if (data.permissions.general.create) document.getElementById('perm-general-create').checked = true;
                        if (data.permissions.general.edit) document.getElementById('perm-general-edit').checked = true;
                        if (data.permissions.general.view) document.getElementById('perm-general-view').checked = true;
                        if (data.permissions.general.delete) document.getElementById('perm-general-delete').checked = true;
                        if (data.permissions.general.update) document.getElementById('perm-general-update').checked = true;
                    }
                });
            var modal = new bootstrap.Modal(document.getElementById('permissionsModal'));
            modal.show();
        }
    </script>
    <form id="deleteUserForm" method="POST" action="process/process_user.php" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="user_id" id="deleteUserId">
    </form>
</body>

</html>