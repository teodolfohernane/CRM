<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../config/db_connect.php';
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
        exit();
    } else {
        header("Location: sign-in.php");
        exit();
    }
}

$all_features = [
    'general' => ['update', 'view'],
    'modules' => [
        // Accounting modules
        'loans',
        'tolls',
        'truck_rentals',
        'lease_purchase',
        'lampugnano',
        'fuel',
        'driver_profile',
        'notes',
        'messages',
        // Dispatch modules
        'dispatch_management',
        'rate_confirmation',
        'driver_equipment',
        'account_profile',
        'dispatcher_pay',
        'announcements',
        'schedule',
        'eld',
        'brokerage',
        'load_board',
        'project_management',
        // Driver modules
        'payroll',
        'loads',
        'announcement',
        'hall_of_fame',
        'violation',
        'maintenance',
        'birthday_notification',
        // Admin modules
        'dashboard',
        'users',
        'active_users',
        'user_logs',
        'dispatch',
        'safety',
        'accounting',
        'driver_overview',
        'driver_profiles',
        'driver_logs',
        'file_manager',
        'folder',
        'retrieval',
        'reports',
        'account_settings',
        'system_settings',
        'system_logs',
        'quicklinks',
        'compliance'
    ],
];

$user_type_defaults = [
    'admin' => [
        'general' => ['view', 'update'],
        'modules' => [
            'dashboard',
            'users',
            'active_users',
            'user_logs',
            'dispatch',
            'safety',
            'accounting',
            'driver_overview',
            'driver_profiles',
            'driver_logs',
            'announcement',
            'hall_of_fame',
            'file_manager',
            'files',
            'retrieval',
            'brokerage',
            'compliance',
            'schedule',
            'reports',
            'account_settings',
            'system_settings',
            'system_logs',
            'quicklinks',
            'messages'
        ]
    ],
    'accounting' => [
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
    ],
    'dispatch' => [
        'general' => ['view', 'update'],
        'modules' => [
            'dispatch_management',
            'rate_confirmation',
            'driver_equipment',
            'dispatcher_pay',
            'announcements',
            'schedule',
            'eld',
            'brokerage',
            'load_board',
            'messages',
            'project_management'
        ]
    ],
    'driver' => [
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
    ],
    'safety' => [
        'general' => ['view', 'update'],
        'modules' => [
            // Add safety modules here if needed
        ]
    ]
];

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':

        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $user_type = $_POST['user_type'];
        $department = $_POST['department'] ?? null;
        $company = $_POST['company'] ?? null;
        $role_type = $_POST['role_type'] ?? null;
        $birthdate = $_POST['birthdate'];

        if ($user_type === 'admin') {
            $department = '';
            $company = '';
        } elseif ($user_type === 'driver') {
            $department = '';
        }

        // Validate input
        if (
            empty($name) ||
            empty($email) ||
            empty($password) ||
            empty($user_type) ||
            empty($birthdate) ||
            ($user_type !== 'admin' && $user_type !== 'driver' && empty($department)) ||
            ($user_type === 'driver' && empty($company))
        ) {
            $msg = "All fields are required.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $msg = "Email already exists.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, company, role_type, birthdate, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', '')");
        if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $company, $role_type, $birthdate])) {
            $new_user_id = $conn->lastInsertId();

            $defaults = $user_type_defaults[$user_type] ?? ['general' => ['view'], 'modules' => []];

            // Only assign permissions that exist in $all_features
            foreach ($all_features as $feature => $perms) {
                if (!isset($defaults[$feature]))
                    continue;
                foreach ($perms as $perm) {
                    if (in_array($perm, $defaults[$feature])) {
                        $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, 1)");
                        $stmt_perm->execute([$new_user_id, $feature, $perm]);
                    }
                }
            }

            $msg = "User created successfully with default permissions.";
            if ($is_ajax) {
                echo json_encode(['status' => 'success', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        } else {
            $msg = "Error creating user.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        }
        break;

    case 'update':

        $user_id = $_POST['user_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $user_type = $_POST['user_type'];
        $department = $_POST['department'] ?? null;
        $company = $_POST['company'] ?? null;
        $role_type = $_POST['role_type'] ?? null;
        $password = $_POST['password'];
        $birthdate = $_POST['birthdate'];

        if ($user_type === 'admin') {
            $department = '';
            $company = '';
        } elseif ($user_type === 'driver') {
            $department = '';
        }

        if (
            empty($name) ||
            empty($email) ||
            empty($user_type) ||
            empty($birthdate) ||
            ($user_type !== 'admin' && $user_type !== 'driver' && empty($department)) ||
            ($user_type === 'driver' && empty($company))
        ) {
            $msg = "All fields are required.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }
        $stmt = $conn->prepare("SELECT id, user_type FROM tbluser WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $msg = "Email already exists for another user.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }

        // Get old user_type
        $stmt_old = $conn->prepare("SELECT user_type FROM tbluser WHERE id = ?");
        $stmt_old->execute([$user_id]);
        $old_user_type = $stmt_old->fetchColumn();

        // Update user
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, password = ?, user_type = ?, department = ?, company = ?, role_type = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $hashed_password, $user_type, $department, $company, $role_type, $birthdate, $user_id]);
        } else {
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, user_type = ?, department = ?, company = ?, role_type = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $user_type, $department, $company, $role_type, $birthdate, $user_id]);
        }

        // If user_type changed, reset permissions
        if ($old_user_type !== $user_type) {
            // Remove old permissions
            $stmt = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
            $stmt->execute([$user_id]);

            // Assign new default permissions
            $defaults = $user_type_defaults[$user_type] ?? ['general' => ['view'], 'modules' => []];
            foreach ($all_features as $feature => $perms) {
                if (!isset($defaults[$feature]))
                    continue;
                foreach ($perms as $perm) {
                    if (in_array($perm, $defaults[$feature])) {
                        $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, feature, permission, granted) VALUES (?, ?, ?, 1)");
                        $stmt_perm->execute([$user_id, $feature, $perm]);
                    }
                }
            }
        }

        if ($stmt->rowCount() > 0) {
            $msg = "User updated successfully.";
            if ($is_ajax) {
                echo json_encode(['status' => 'success', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        } else {
            $msg = "No changes were made.";
            if ($is_ajax) {
                echo json_encode(['status' => 'success', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        }
        break;

    case 'delete':
        // Handle user deletion
        $user_id = $_POST['user_id'];

        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->rowCount() === 0) {
            $msg = "User not found.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }

        // Delete user permissions first
        $stmt_perm = $conn->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt_perm->execute([$user_id]);

        // Delete user
        $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $msg = "User deleted successfully.";
            if ($is_ajax) {
                echo json_encode(['status' => 'success', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        } else {
            $msg = "Error deleting user.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        }
        break;

    default:
        $msg = "Invalid action.";
        if ($is_ajax) {
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
        break;
}

if (!$is_ajax) {
    header("Location: ../users.view.php");
    exit();
}