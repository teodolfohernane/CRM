<?php
session_start();
require_once '../config/db_connect.php';

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
        exit();
    } else {
        header("Location: ../sign-in.php");
        exit();
    }
}

// Permissions structure for drivers (copy from process_user.php)
$all_features = [
    'general' => ['update', 'view'],
    'modules' => [
        'tolls',
        'fuel',
        'payroll',
        'loads',
        'loans',
        'lease_purchase',
        'announcement',
        'hall_of_fame',
        'violation',
        'driver_profile',
        'maintenance',
        'messages',
        'schedule'
    ],
];

$driver_defaults = [
    'general' => ['view', 'update'],
    'modules' => [
        'tolls',
        'fuel',
        'payroll',
        'loads',
        'loans',
        'lease_purchase',
        'announcement',
        'hall_of_fame',
        'violation',
        'driver_profile',
        'maintenance',
        'messages',
        'schedule'
    ]
];

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $birthdate = $_POST['birthdate'];
    $user_type = 'driver';
    $department = 'drivers';
    $company = trim($_POST['company'] ?? '');
    $role_type = trim($_POST['role_type'] ?? '');

    if (
        empty($name) ||
        empty($email) ||
        empty($password) ||
        empty($birthdate) ||
        empty($company) ||
        empty($role_type)
    ) {
        $msg = "All fields are required.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../driver_overview.view.php");
            exit();
        }
    }

    $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $msg = "Email already exists.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../driver_overview.view.php");
            exit();
        }
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, company, role_type, birthdate, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', '')");
    if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $company, $role_type, $birthdate])) {
        $new_user_id = $conn->lastInsertId();

        // Assign default permissions for driver
        foreach ($all_features as $feature => $perms) {
            foreach ($perms as $perm) {
                if (in_array($perm, $driver_defaults[$feature])) {
                    $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, 1)");
                    $stmt_perm->execute([$new_user_id, $feature, $perm]);
                }
            }
        }

        $msg = "Driver created successfully with default permissions.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to create driver.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../driver_overview.view.php");
    exit();

} elseif ($action === 'update') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $company = trim($_POST['company'] ?? '');
    $role_type = trim($_POST['role_type'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        empty($user_id) ||
        empty($name) ||
        empty($email) ||
        empty($birthdate) ||
        empty($company) ||
        empty($role_type)
    ) {
        $msg = "All fields except password are required.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../driver_overview.view.php");
            exit();
        }
    }

    // Check for duplicate email (excluding current user)
    $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->rowCount() > 0) {
        $msg = "Email already exists.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../driver_overview.view.php");
            exit();
        }
    }

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ?, company = ?, role_type = ?, password = ? WHERE id = ? AND user_type = 'driver'");
        $success = $stmt->execute([$name, $email, $birthdate, $company, $role_type, $hashed_password, $user_id]);
    } else {
        $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ?, company = ?, role_type = ? WHERE id = ? AND user_type = 'driver'");
        $success = $stmt->execute([$name, $email, $birthdate, $company, $role_type, $user_id]);
    }

    if ($success) {
        $msg = "Driver updated successfully.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to update driver.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../driver_overview.view.php");
    exit();

} elseif ($action === 'delete') {
    $user_id = intval($_POST['user_id'] ?? 0);

    if (empty($user_id)) {
        $msg = "Invalid user.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../driver_overview.view.php");
            exit();
        }
    }

    // Delete permissions or related data here if needed
    $stmt_perm = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
    $stmt_perm->execute([$user_id]);

    $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ? AND user_type = 'driver'");
    $success = $stmt->execute([$user_id]);

    if ($success) {
        $msg = "Driver deleted successfully.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to delete driver.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../driver_overview.view.php");
    exit();

} else {
    $msg = "Invalid action.";
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => $msg]);
        exit();
    } else {
        $_SESSION['user_message'] = $msg;
        header("Location: ../driver_overview.view.php");
        exit();
    }
}