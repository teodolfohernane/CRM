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

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $birthdate = $_POST['birthdate'] ?? '';
    $user_type = 'accounting';
    $department = 'accounting';

    if (empty($name) || empty($email) || empty($password) || empty($birthdate)) {
        $msg = "All fields are required.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../accounting_user_overview.view.php");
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
            header("Location: ../accounting_user_overview.view.php");
            exit();
        }
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, birthdate, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, 'active', '')");
    if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $birthdate])) {
        $new_user_id = $conn->lastInsertId();

        // Assign default permissions for accounting user
        $accounting_permissions = [
            'general' => ['view', 'update'],
            'modules' => [
                'loans',
                'tolls',
                'truck_rentals',
                'lease_purchase',
                'lampugnano',
                'fuel',
                'driver_profile',
                'notes',
                'messages'
            ]
        ];

        foreach ($accounting_permissions as $feature => $perms) {
            foreach ($perms as $perm) {
                $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, 1)");
                $stmt_perm->execute([$new_user_id, $feature, $perm]);
            }
        }

        $msg = "Accounting user created successfully with default permissions.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to create accounting user.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../accounting_user_overview.view.php");
    exit();

} elseif ($action === 'update') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birthdate = $_POST['birthdate'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($user_id) || empty($name) || empty($email) || empty($birthdate)) {
        $msg = "All fields except password are required.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
            header("Location: ../accounting_user_overview.view.php");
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
            header("Location: ../accounting_user_overview.view.php");
            exit();
        }
    }

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ?, password = ? WHERE id = ? AND user_type = 'accounting'");
        $success = $stmt->execute([$name, $email, $birthdate, $hashed_password, $user_id]);
    } else {
        $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ? WHERE id = ? AND user_type = 'accounting'");
        $success = $stmt->execute([$name, $email, $birthdate, $user_id]);
    }

    if ($success) {
        $msg = "Accounting user updated successfully.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to update accounting user.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../accounting_user_overview.view.php");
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
            header("Location: ../accounting_user_overview.view.php");
            exit();
        }
    }

    // Delete permissions first
    $stmt_perm = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
    $stmt_perm->execute([$user_id]);

    $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ? AND user_type = 'accounting'");
    $success = $stmt->execute([$user_id]);

    if ($success) {
        $msg = "Accounting user deleted successfully.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    } else {
        $msg = "Failed to delete accounting user.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
    }
    header("Location: ../accounting_user_overview.view.php");
    exit();

} else {
    $msg = "Invalid action.";
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => $msg]);
        exit();
    } else {
        $_SESSION['user_message'] = $msg;
        header("Location: ../accounting_user_overview.view.php");
        exit();
    }
}