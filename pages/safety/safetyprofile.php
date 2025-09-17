<?php
session_start();
require_once '../../config/db_connect.php';

// Check if user is logged in and is safety user
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if ($_SESSION['user_type'] !== 'safety') {
    header("Location: ../sign-in.php");
    exit();
}

// Get user ID from session - safety users might have both admin_id and user_id set
$user_id = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;
$message = '';
$error = '';

// Debug: Check session variables
error_log("Safety Profile Debug - User ID: " . ($user_id ?? 'NOT SET'));
error_log("Safety Profile Debug - User Type: " . ($_SESSION['user_type'] ?? 'NOT SET'));

// Fetch current user data
$stmt = $conn->prepare("SELECT id, name, email, user_type, department, birthdate, profile_photo, status, password FROM tbluser WHERE id = ? AND user_type = 'safety'");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Debug: Check if user was found
error_log("Safety Profile Debug - User found: " . ($user ? 'YES' : 'NO'));
if ($user) {
    error_log("Safety Profile Debug - User data: " . json_encode($user));
}

if (!$user) {
    // Try without user_type restriction to see if user exists
    $stmt = $conn->prepare("SELECT id, name, email, user_type, department, birthdate, profile_photo, status, password FROM tbluser WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_check = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user_check) {
        error_log("Safety Profile Debug - User exists but wrong type: " . $user_check['user_type']);
        $error = "Access denied. This account is not a safety user.";
    } else {
        error_log("Safety Profile Debug - User not found in database");
        header("Location: ../sign-in.php");
        exit();
    }
}

// Handle form submission for profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $department = $_POST['department'];
    $birthdate = $_POST['birthdate'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate required fields
    if (empty($name) || empty($email) || empty($department) || empty($birthdate)) {
        $error = "All fields are required.";
    } else {
        // Check if email exists for other users
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already exists for another user.";
        } else {
            // Handle password change if provided
            if (!empty($current_password)) {
                // Verify current password
                if (!password_verify($current_password, $user['password'])) {
                    $error = "Current password is incorrect.";
                } elseif (empty($new_password)) {
                    $error = "New password is required when changing password.";
                } elseif ($new_password !== $confirm_password) {
                    $error = "New password and confirm password do not match.";
                } elseif (strlen($new_password) < 6) {
                    $error = "New password must be at least 6 characters long.";
                } else {
                    // Update with new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, department = ?, birthdate = ?, password = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $department, $birthdate, $hashed_password, $user_id]);
                    $message = "Profile updated successfully with new password.";
                }
            } else {
                // Update without changing password
                $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, department = ?, birthdate = ? WHERE id = ?");
                $stmt->execute([$name, $email, $department, $birthdate, $user_id]);
                $message = "Profile updated successfully.";
            }

            if (empty($error)) {
                // Refresh user data
                $stmt = $conn->prepare("SELECT id, name, email, user_type, department, birthdate, profile_photo, status, password FROM tbluser WHERE id = ? AND user_type = 'safety'");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
    }
}

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_photo'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowed_types)) {
            $error = "Only JPEG, PNG, and GIF images are allowed.";
        } elseif ($file['size'] > $max_size) {
            $error = "File size must be less than 5MB.";
        } else {
            $upload_dir = '../../uploads/profile_photos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'safety_' . $user_id . '_' . time() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Update database with new photo path
                $relative_path = 'uploads/profile_photos/' . $filename;
                $stmt = $conn->prepare("UPDATE tbluser SET profile_photo = ? WHERE id = ?");
                $stmt->execute([$relative_path, $user_id]);
                
                // Refresh user data
                $stmt = $conn->prepare("SELECT id, name, email, user_type, department, birthdate, profile_photo, status, password FROM tbluser WHERE id = ? AND user_type = 'safety'");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $message = "Profile photo updated successfully.";
            } else {
                $error = "Failed to upload file.";
            }
        }
    } else {
        $error = "Please select a valid image file.";
    }
}

// Set profile photo path
$profile_photo = isset($user['profile_photo']) ? $user['profile_photo'] : '';
if (!$profile_photo) {
    $profile_photo = 'https://ui-avatars.com/api/?name=' . urlencode(isset($user['name']) ? $user['name'] : 'User');
} else {
    if (strpos($profile_photo, 'uploads/') === 0) {
        $profile_photo = '../../' . $profile_photo;
    } elseif (strpos($profile_photo, 'http') !== 0) {
        $profile_photo = '../../media/assetlogo.jpg';
    }
}

$departments = ['Safety', 'Accounting', 'Dispatch', 'IT', 'N/A'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Safety Profile - Asset Transport</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-content {
            margin-left: 16.666667%;
            min-height: 100vh;
            padding: 2rem;
        }
        
        @media (max-width: 767.98px) {
            .main-content {
                margin-left: 0;
            }
        }
        
        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .profile-header {
            background: linear-gradient(135deg, #232946 0%, #2d3748 100%);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 2rem;
            text-align: center;
        }
        
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            object-fit: cover;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .section-title {
            color: #2d3748;
            font-weight: 700;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0.5rem;
        }
    </style>
</head>

<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="profile-card">
                        <!-- Profile Header -->
                        <div class="profile-header">
                            <div class="mb-4">
                                <img src="<?php echo htmlspecialchars($profile_photo); ?>" alt="Profile Photo" class="profile-photo">
                            </div>
                            <h2 class="mb-2"><?php echo htmlspecialchars(isset($user['name']) ? $user['name'] : ''); ?></h2>
                            <p class="mb-0 opacity-75">Safety Officer</p>
                        </div>
                        
                        <div class="p-4">
                            <!-- Debug Information (remove this after testing) -->
                            <?php if (isset($_GET['debug'])): ?>
                                <div class="alert alert-info">
                                    <strong>Debug Info:</strong><br>
                                    User ID: <?php echo $user_id; ?><br>
                                    Session User ID: <?php echo $_SESSION['user_id'] ?? 'NOT SET'; ?><br>
                                    Session Admin ID: <?php echo $_SESSION['admin_id'] ?? 'NOT SET'; ?><br>
                                    Session User Type: <?php echo $_SESSION['user_type'] ?? 'NOT SET'; ?><br>
                                    User Data: <?php echo $user ? json_encode($user) : 'NOT FOUND'; ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Messages -->
                            <?php if ($message): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Profile Photo Upload -->
                            <div class="mb-4">
                                <h4 class="section-title">
                                    <i class="bi bi-camera me-2"></i>Profile Photo
                                </h4>
                                <form method="POST" enctype="multipart/form-data" class="row g-3">
                                    <div class="col-md-8">
                                        <input type="file" class="form-control" name="profile_photo" accept="image/*" required>
                                        <div class="form-text">Upload a new profile photo (JPEG, PNG, GIF, max 5MB)</div>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" name="update_photo" class="btn btn-primary w-100">
                                            <i class="bi bi-upload me-2"></i>Upload Photo
                                        </button>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Profile Information -->
                            <div class="mb-4">
                                <h4 class="section-title">
                                    <i class="bi bi-person me-2"></i>Profile Information
                                </h4>
                                <form method="POST">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars(isset($user['name']) ? $user['name'] : ''); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="email" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars(isset($user['email']) ? $user['email'] : ''); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="department" class="form-label">Department</label>
                                            <select class="form-select" id="department" name="department" required>
                                                <?php foreach ($departments as $dept): ?>
                                                    <option value="<?php echo $dept; ?>" <?php echo (isset($user['department']) && $user['department'] === $dept) ? 'selected' : ''; ?>>
                                                        <?php echo $dept; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="birthdate" class="form-label">Birth Date</label>
                                            <input type="date" class="form-control" id="birthdate" name="birthdate" value="<?php echo isset($user['birthdate']) ? $user['birthdate'] : ''; ?>" required>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" name="update_profile" class="btn btn-primary">
                                                <i class="bi bi-check-circle me-2"></i>Update Profile
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Change Password -->
                            <div class="mb-4">
                                <h4 class="section-title">
                                    <i class="bi bi-lock me-2"></i>Change Password
                                </h4>
                                <form method="POST">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label for="current_password" class="form-label">Current Password</label>
                                            <input type="password" class="form-control" id="current_password" name="current_password">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="new_password" class="form-label">New Password</label>
                                            <input type="password" class="form-control" id="new_password" name="new_password">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" name="update_profile" class="btn btn-primary">
                                                <i class="bi bi-key me-2"></i>Change Password
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                                                    
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        document.getElementById('new_password').addEventListener('input', function() {
            const confirmPassword = document.getElementById('confirm_password');
            if (confirmPassword.value) {
                confirmPassword.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html> 