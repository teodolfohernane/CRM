<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

// Fetch all users for dropdown
$stmt = $conn->query("SELECT id, name, email, user_type, department FROM tbluser ORDER BY name ASC");
$users = $stmt->fetchAll();

// User roles and departments
$user_roles = ['admin' => 'Admin', 'safety' => 'Safety', 'driver' => 'Driver', 'dispatch' => 'Dispatch', 'accounting' => 'Accounting'];
$departments = ['Admin', 'Accounting', 'Safety', 'Dispatch', 'IT', 'N/A'];

// Feedback message
$message = isset($_SESSION['user_message']) ? $_SESSION['user_message'] : '';
unset($_SESSION['user_message']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Users Management</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .card-action {
            min-height: 350px;
        }

        .form-password-toggle {
            position: relative;
        }

        .form-password-toggle .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Users Management</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search users...">
                        </div>
                    </div>
                    <ul class="navbar-nav justify-content-end">
                        <li class="nav-item d-flex align-items-center">
                            <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                                <i class="fa fa-user me-sm-1"></i>
                                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <!-- End Navbar -->
        <div class="container-fluid py-4">
            <!-- Header Card -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body d-flex align-items-center">
                            <i class="fas fa-users-cog fa-2x me-3"></i>
                            <h4 class="mb-0">Users Management</h4>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="row">
                <!-- New User Card -->
                <div class="col-md-6 mb-4">
                    <div class="card card-action">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>New User</h5>
                        </div>
                        <div class="card-body">
                            <form id="newUserForm" method="POST" action="process_user.php" autocomplete="off">
                                <input type="hidden" name="action" value="add">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="name" required>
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
                                    <label class="form-label">Department</label>
                                    <select class="form-select" name="department" required>
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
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
                                <div class="mb-3 form-password-toggle">
                                    <label class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" id="newUserPassword" required>
                                    <span class="toggle-password" onclick="togglePassword('newUserPassword', this)"><i class="fas fa-eye"></i></span>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Save New User Profile</button>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- Existing User Card -->
                <div class="col-md-6 mb-4">
                    <div class="card card-action">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Existing User</h5>
                        </div>
                        <div class="card-body">
                            <form id="existingUserForm" method="POST" action="process_user.php" autocomplete="off">
                                <input type="hidden" name="action" value="update">
                                <div class="mb-3">
                                    <label class="form-label">Select User</label>
                                    <select class="form-select" name="user_id" id="userSelect" required onchange="populateUserFields()">
                                        <option value="">Select User</option>
                                        <?php foreach ($users as $user): ?>
                                            <option value="<?php echo $user['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($user['name']); ?>"
                                                data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                data-user_type="<?php echo htmlspecialchars($user['user_type']); ?>"
                                                data-department="<?php echo htmlspecialchars($user['department']); ?>"
                                                data-birthdate="<?php echo isset($user['birthdate']) ? htmlspecialchars($user['birthdate']) : ''; ?>">
                                                <?php echo htmlspecialchars($user['name']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="name" id="editName">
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
                                    <label class="form-label">Department</label>
                                    <select class="form-select" name="department" id="editDepartment">
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept; ?>"><?php echo $dept; ?></option>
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
                                    <span class="toggle-password" onclick="togglePassword('editPassword', this)"><i class="fas fa-eye"></i></span>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success flex-fill">Save Changes</button>
                                    <button type="button" class="btn btn-danger flex-fill" onclick="deleteUser()">Delete</button>
                                </div>
                            </form>
                            <form id="deleteUserForm" method="POST" action="process_user.php" style="display:none;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" id="deleteUserId">
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                © <script>
                                    document.write(new Date().getFullYear())
                                </script> Users Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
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

        function populateUserFields() {
            const select = document.getElementById('userSelect');
            const name = select.options[select.selectedIndex].getAttribute('data-name');
            const email = select.options[select.selectedIndex].getAttribute('data-email');
            const user_type = select.options[select.selectedIndex].getAttribute('data-user_type');
            const department = select.options[select.selectedIndex].getAttribute('data-department');
            const birthdate = select.options[select.selectedIndex].getAttribute('data-birthdate');
            document.getElementById('editName').value = name || '';
            document.getElementById('editEmail').value = email || '';
            document.getElementById('editUserType').value = user_type || '';
            document.getElementById('editDepartment').value = department || '';
            document.getElementById('editBirthdate').value = birthdate || '';
            document.getElementById('editPassword').value = '';
        }

        function deleteUser() {
            const select = document.getElementById('userSelect');
            if (!select.value) return alert('Please select a user to delete.');
            if (confirm('Are you sure you want to permanently delete this user?')) {
                document.getElementById('deleteUserId').value = select.value;
                document.getElementById('deleteUserForm').submit();
            }
        }
    </script>
</body>

</html>