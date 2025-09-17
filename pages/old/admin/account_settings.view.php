<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';

// --- USER ACCESS CHECK ---
if (!has_access('account_settings')) {
    header("Location: forbidden.view.php");
    exit();
}

// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

function getCurrentAdmin($conn, $admin_id)
{

    $stmt = $conn->prepare("SELECT id, name, email, profile_photo, password, 'tbladmin' AS source FROM tbladmin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$admin) {
        $stmt = $conn->prepare("SELECT id, name, email, profile_photo, password, 'tbluser' AS source FROM tbluser WHERE id = ? AND user_type = 'admin'");
        $stmt->execute([$admin_id]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return $admin;
}

$admin_id = $_SESSION['admin_id'];
$admin = getCurrentAdmin($conn, $admin_id);

if (!$admin) {
    session_destroy();
    header("Location: sign-in.php?error=account_not_found");
    exit();
}

$_SESSION['admin_email'] = isset($admin['email']) ? $admin['email'] : '';

$profile_message = '';
$password_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Update Profile Info
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $profile_photo = isset($admin['profile_photo']) ? $admin['profile_photo'] : null;

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profile_message = "Invalid email address.";
        } else {
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../uploads/profile_photos/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_tmp = $_FILES['profile_photo']['tmp_name'];
                $file_name = basename($_FILES['profile_photo']['name']);
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($file_ext, $allowed_ext)) {
                    $new_name = ($admin['source'] === 'tbladmin' ? 'admin_' : 'user_') . $admin['id'] . '_' . time() . '.' . $file_ext;
                    $target_path = $upload_dir . $new_name;
                    if (move_uploaded_file($file_tmp, $target_path)) {
                        $profile_photo = $target_path;
                    }
                }
            }

            // Update the correct table
            if ($admin['source'] === 'tbladmin') {
                $stmt = $conn->prepare("UPDATE tbladmin SET name = ?, email = ?, profile_photo = ? WHERE id = ?");
                $stmt->execute([$name, $email, $profile_photo, $admin['id']]);
            } else {
                $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, profile_photo = ? WHERE id = ? AND user_type = 'admin'");
                $stmt->execute([$name, $email, $profile_photo, $admin['id']]);
            }
            header("Location: account_settings.view.php?success=1");
            exit();
        }
    }

    // Change Password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Check current password
        if (isset($admin['password']) && password_verify($current_password, $admin['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    if ($admin['source'] === 'tbladmin') {
                        $stmt = $conn->prepare("UPDATE tbladmin SET password = ? WHERE id = ?");
                        $stmt->execute([$hashed, $admin_id]);
                    } else {
                        $stmt = $conn->prepare("UPDATE tbluser SET password = ? WHERE id = ? AND user_type = 'admin'");
                        $stmt->execute([$hashed, $admin_id]);
                    }
                    header("Location: account_settings.view.php?password_changed=1");
                    exit();
                } else {
                    $password_message = "New password must be at least 6 characters.";
                }
            } else {
                $password_message = "New passwords do not match.";
            }
        } else {
            $password_message = "Current password is incorrect.";
        }
    }
    // Refresh admin data after any update
    $admin = getCurrentAdmin($conn, $admin_id);
    $_SESSION['admin_email'] = isset($admin['email']) ? $admin['email'] : '';
}

function profilePhotoPreview($profile_photo)
{
    if ($profile_photo && file_exists($profile_photo)) {
        return '<img id="profile-photo-img" src="' . htmlspecialchars($profile_photo) . '" alt="Profile Photo" style="max-height:60px;border-radius:50%;">';
    }
    return '<span id="no-photo-text" class="text-muted">No photo uploaded</span>';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Account Settings</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .profile-photo-preview {
            display: flex;
            align-items: center;
            gap: 1rem;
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
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4 class="mb-3"><i class="fas fa-user-cog me-2"></i>Account Settings</h4>
                            <ul class="nav nav-tabs mb-3" id="accountTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="profile-tab" data-bs-toggle="tab"
                                        data-bs-target="#profile" type="button" role="tab" aria-controls="profile"
                                        aria-selected="true">
                                        Profile
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="password-tab" data-bs-toggle="tab"
                                        data-bs-target="#password" type="button" role="tab" aria-controls="password"
                                        aria-selected="false">
                                        Change Password
                                    </button>
                                </li>
                            </ul>
                            <div class="tab-content" id="accountTabContent">
                                <div class="tab-pane fade show active" id="profile" role="tabpanel"
                                    aria-labelledby="profile-tab">
                                    <?php if (isset($_GET['success'])): ?>
                                        <div class="alert alert-success">Profile updated successfully.</div>
                                    <?php endif; ?>
                                    <?php if ($profile_message): ?>
                                        <div class="alert alert-danger"><?php echo htmlspecialchars($profile_message); ?>
                                        </div>
                                    <?php endif; ?>
                                    <form method="POST" enctype="multipart/form-data" class="mb-4">
                                        <div class="mb-3">
                                            <label class="form-label">Name</label>
                                            <input type="text" name="name" class="form-control" id="profile-name-input"
                                                value="<?php echo isset($admin['name']) ? htmlspecialchars($admin['name']) : ''; ?>"
                                                required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" name="email" class="form-control"
                                                id="profile-email-input"
                                                value="<?php echo isset($admin['email']) ? htmlspecialchars($admin['email']) : ''; ?>"
                                                required>
                                        </div>
                                        <div class="mb-3 profile-photo-preview">
                                            <div>
                                                <label class="form-label">Profile Photo</label><br>
                                                <img id="profile-photo-img"
                                                    src="<?php echo isset($admin['profile_photo']) && file_exists($admin['profile_photo']) ? htmlspecialchars($admin['profile_photo']) : ''; ?>"
                                                    alt="Profile Photo"
                                                    style="max-height:60px;border-radius:50%;<?php echo (isset($admin['profile_photo']) && file_exists($admin['profile_photo'])) ? '' : 'display:none;'; ?>">
                                                <span id="no-photo-text" class="text-muted"
                                                    style="<?php echo (isset($admin['profile_photo']) && file_exists($admin['profile_photo'])) ? 'display:none;' : ''; ?>">No
                                                    photo uploaded</span>
                                            </div>
                                            <div>
                                                <input type="file" name="profile_photo"
                                                    accept=".jpg,.jpeg,.png,.gif,.webp" class="form-control mt-2">
                                                <small class="text-muted">Allowed: jpg, jpeg, png, gif, webp</small>
                                            </div>
                                        </div>
                                        <button type="submit" name="update_profile" class="btn btn-primary">Save
                                            Profile</button>
                                    </form>
                                </div>
                                <div class="tab-pane fade" id="password" role="tabpanel" aria-labelledby="password-tab">
                                    <?php if (isset($_GET['password_changed'])): ?>
                                        <div class="alert alert-success">Password changed successfully.</div>
                                    <?php endif; ?>
                                    <?php if ($password_message): ?>
                                        <div class="alert alert-info"><?php echo htmlspecialchars($password_message); ?>
                                        </div>
                                    <?php endif; ?>
                                    <form method="POST" class="mb-4">
                                        <div class="mb-3">
                                            <label class="form-label">Current Password</label>
                                            <input type="password" name="current_password" class="form-control"
                                                required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">New Password</label>
                                            <input type="password" name="new_password" class="form-control" required
                                                minlength="6">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Confirm New Password</label>
                                            <input type="password" name="confirm_password" class="form-control" required
                                                minlength="6">
                                        </div>
                                        <button type="submit" name="change_password" class="btn btn-primary">Change
                                            Password</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>document.write(new Date().getFullYear())</script> Account Settings
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <script>
        // Fetch and populate email and profile photo dynamically
        fetch('./api/session_info.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    // Set email and name
                    document.getElementById('profile-email-input').value = data.admin.email || '';
                    if (data.admin.name) {
                        document.getElementById('profile-name-input').value = data.admin.name;
                    }
                    // Set profile photo
                    const img = document.getElementById('profile-photo-img');
                    const noPhoto = document.getElementById('no-photo-text');
                    if (data.admin.profile_photo) {
                        img.src = data.admin.profile_photo.startsWith('../') ? data.admin.profile_photo : '../' + data.admin.profile_photo;
                        img.style.display = '';
                        if (noPhoto) noPhoto.style.display = 'none';
                    } else {
                        img.style.display = 'none';
                        if (noPhoto) noPhoto.style.display = '';
                    }
                }
            });
    </script>
</body>

</html>