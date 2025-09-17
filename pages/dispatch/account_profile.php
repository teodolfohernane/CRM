<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

// Ensure only dispatch user can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'dispatch' LIMIT 1");
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    echo '<div class="alert alert-danger">Profile not found.</div>';
    exit();
}

// Profile update logic
$profile_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';

    if (empty($name) || empty($email)) {
        $profile_msg = '<div class="alert alert-danger">Name and Email are required.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profile_msg = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    } else {
        // Check if email already exists for another user
        $check_email = $conn->prepare("SELECT id FROM tbluser WHERE email = ? AND id != ?");
        $check_email->execute([$email, $user_id]);
        if ($check_email->fetch()) {
            $profile_msg = '<div class="alert alert-danger">Email address already exists.</div>';
        } else {
            $update = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ? WHERE id = ?");
            if ($update->execute([$name, $email, $birthdate, $user_id])) {
                $profile_msg = '<div class="alert alert-success">Profile updated successfully.</div>';
                // Update $profile for immediate display
                $profile['name'] = $name;
                $profile['email'] = $email;
                $profile['birthdate'] = $birthdate;
            } else {
                $profile_msg = '<div class="alert alert-danger">Failed to update profile. Please try again.</div>';
            }
        }
    }
}

// Password change logic
$change_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!password_verify($current_password, $profile['password'])) {
        $change_msg = '<div class="alert alert-danger">Current password is incorrect.</div>';
    } elseif ($new_password !== $confirm_password) {
        $change_msg = '<div class="alert alert-danger">New password and confirmation do not match.</div>';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE tbluser SET password = ? WHERE id = ?");
        if ($update->execute([$hashed, $user_id])) {
            $change_msg = '<div class="alert alert-success">Password changed successfully.</div>';
        } else {
            $change_msg = '<div class="alert alert-danger">Failed to update password. Please try again.</div>';
        }
    }
}

// Profile photo upload logic
$photo_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_photo']['tmp_name'];
        $fileName = $_FILES['profile_photo']['name'];
        $fileSize = $_FILES['profile_photo']['size'];
        $fileType = $_FILES['profile_photo']['type'];
        $fileNameCmps = explode('.', $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileExtension, $allowedfileExtensions)) {
            $newFileName = 'user_' . $user_id . '_' . time() . '.' . $fileExtension;
            $uploadFileDir = '../../uploads/profile_photos/';
            $dest_path = $uploadFileDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                // Update DB
                $update = $conn->prepare("UPDATE tbluser SET profile_photo = ? WHERE id = ?");
                if ($update->execute([$newFileName, $user_id])) {
                    $photo_msg = '<div class="alert alert-success">Profile photo updated successfully.</div>';
                    // Update $profile for immediate display
                    $profile['profile_photo'] = $newFileName;
                } else {
                    $photo_msg = '<div class="alert alert-danger">Failed to update profile photo in database.</div>';
                }
            } else {
                $photo_msg = '<div class="alert alert-danger">There was an error moving the uploaded file.</div>';
            }
        } else {
            $photo_msg = '<div class="alert alert-danger">Only JPG, JPEG, PNG, and GIF files are allowed.</div>';
        }
    } else {
        $photo_msg = '<div class="alert alert-danger">No file uploaded or upload error.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Dispatch Account Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }
        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }
        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }
        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }
        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }
        .company-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 0.75rem;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
        }
        .hero-header {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.5rem;
        }
        .hero-welcome {
            font-size: 1.2rem;
            color: #4f5d75;
            font-weight: 500;
        }
        .profile-card {
            max-width: 520px;
            margin: 2.5rem auto;
            background: rgba(255,255,255,0.18);
            border-radius: 32px;
            box-shadow: 0 12px 40px rgba(44,62,80,0.18), 0 1.5px 8px rgba(67, 234, 127, 0.04);
            padding: 0;
            overflow: visible;
            border: 1.5px solid #e3e3e7;
            backdrop-filter: blur(16px) saturate(1.2);
            position: relative;
        }
        .profile-card-banner {
            width: 100%;
            height: 110px;
            background: linear-gradient(120deg, #3a86ff 0%, #eebbc3 100%);
            position: relative;
            border-top-left-radius: 32px;
            border-top-right-radius: 32px;
            overflow: hidden;
            filter: blur(0.5px) brightness(0.98);
        }
        .profile-avatar {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.2rem;
            color: #3a86ff;
            box-shadow: 0 6px 32px rgba(44,62,80,0.18), 0 1.5px 8px rgba(67, 234, 127, 0.04);
            border: 5px solid #fff;
            position: absolute;
            left: 50%;
            top: 55px;
            transform: translateX(-50%);
            z-index: 2;
        }
        .profile-title {
            font-size: 1.7rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.1rem;
            letter-spacing: 0.5px;
        }
        .profile-role {
            font-size: 1.08rem;
            color: #3a86ff;
            font-weight: 600;
            margin-bottom: 0.7rem;
            letter-spacing: 0.2px;
        }
        .profile-card-body {
            padding: 3.5rem 2.2rem 2.2rem 2.2rem;
            text-align: center;
        }
        .profile-label {
            font-weight: 600;
            color: #888;
            margin-bottom: 0.1rem;
            font-size: 0.97rem;
            letter-spacing: 0.1px;
            text-align: left;
        }
        .profile-value {
            font-size: 1.09rem;
            margin-bottom: 1.15rem;
            color: #232946;
            font-weight: 500;
            letter-spacing: 0.1px;
            text-align: left;
        }
        .change-password-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #232946;
            margin-top: 2rem;
            margin-bottom: 1rem;
        }
        .edit-profile-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #232946;
            margin-top: 2rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/message_notification.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
            <div class="hero-header mb-4 mt-4">
                <img src="https://cdn-icons-png.flaticon.com/512/1048/1048314.png" alt="Company Logo" class="company-logo">
                <div>
                    <div class="hero-title">My Dispatch Profile</div>
                    <div class="hero-welcome">View your account details and contact information.</div>
                </div>
            </div>
            <div class="profile-card">
                <div class="profile-card-banner"></div>
                <div class="profile-avatar">
                    <?php if (!empty($profile['profile_photo'])): ?>
                        <img src="../../uploads/profile_photos/<?php echo htmlspecialchars($profile['profile_photo']); ?>" alt="Profile Photo" style="width:110px;height:110px;object-fit:cover;border-radius:50%;">
                    <?php else: ?>
                    <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="profile-card-body">
                    <div class="profile-title"><?php echo htmlspecialchars($profile['name']); ?></div>
                    <div class="profile-role">Dispatch User</div>
                    <div class="row g-2 mb-2 mt-3">
                        <div class="col-5 text-end">
                            <div class="profile-label">Email</div>
                        </div>
                        <div class="col-7 text-start">
                            <div class="profile-value"><?php echo htmlspecialchars($profile['email']); ?></div>
                        </div>
                        <div class="col-5 text-end">
                            <div class="profile-label">Department</div>
                        </div>
                        <div class="col-7 text-start">
                            <div class="profile-value"><?php echo htmlspecialchars($profile['department']); ?></div>
                        </div>
                        <div class="col-5 text-end">
                            <div class="profile-label">User Type</div>
                        </div>
                        <div class="col-7 text-start">
                            <div class="profile-value"><?php echo htmlspecialchars($profile['user_type']); ?></div>
                        </div>
                        <?php if (!empty($profile['birthdate'])): ?>
                        <div class="col-5 text-end">
                            <div class="profile-label">Birthdate</div>
                        </div>
                        <div class="col-7 text-start">
                            <div class="profile-value"><?php echo htmlspecialchars($profile['birthdate']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="col-5 text-end">
                            <div class="profile-label">Status</div>
                        </div>
                        <div class="col-7 text-start">
                            <div class="profile-value"><?php echo htmlspecialchars($profile['status']); ?></div>
                        </div>
                    </div>
                    
                    <?php if ($profile_msg) echo $profile_msg; ?>
                    <div class="edit-profile-title"><i class="fas fa-edit me-2"></i>Edit Profile</div>
                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($profile['name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($profile['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="birthdate" class="form-label">Birthdate</label>
                            <input type="date" class="form-control" id="birthdate" name="birthdate" value="<?php echo htmlspecialchars($profile['birthdate']); ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-success w-100">Update Profile</button>
                    </form>
                    
                    <?php if ($change_msg) echo $change_msg; ?>
                    <div class="change-password-title"><i class="fas fa-key me-2"></i>Change Password</div>
                    <form method="post" autocomplete="off">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required autocomplete="off">
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary w-100">Change Password</button>
                    </form>
                    <?php if ($photo_msg) echo $photo_msg; ?>
                    <form method="post" enctype="multipart/form-data" class="mb-3">
                        <div class="mb-2">
                            <label for="profile_photo" class="form-label">Change Profile Photo</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/*" required>
                        </div>
                        <button type="submit" name="upload_photo" class="btn btn-info w-100">Upload Photo</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
