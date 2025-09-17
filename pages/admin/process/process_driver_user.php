<?php
session_start();
require_once '../config/db_connect.php';

header('Content-Type: application/json');

function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'driver management')
{
    try {
        $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
    } catch (Exception $e) {
        // Silently handle logging errors
    }
}

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!isset($_SESSION['admin_id'])) {
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
        exit();
    } else {
        header("Location: ../sign-in.php");
        exit();
    }
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $birthdate = $_POST['birthdate'];
        $user_type = 'driver';
        $department = null;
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
                header("Location: ../driver_overview.view.php");
                exit();
            }
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new driver
        $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, company, role_type, birthdate, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', '')");
        if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $company, $role_type, $birthdate])) {
            $new_user_id = $conn->lastInsertId();

            // --- PERMISSIONS LOGIC ---
            $modules = $_POST['permissions']['modules'] ?? [];
            $sub_permissions = ['view', 'update'];

            // If no permissions provided, assign default driver permissions
            if (empty($modules)) {
                $default_driver_modules = [
                    'dashboard-driver',
                    'tolls-driver',
                    'fuel-driver',
                    'payroll-driver',
                    'loads-driver',
                    'loanrequest-driver',
                    'leasepurchase-driver',
                    'announcement-driver',
                    'halloffame-driver',
                    'profile-driver',
                    'maintenance-driver',
                    'violations-driver',
                    'messages-driver'
                ];

                $modules = [];
                foreach ($default_driver_modules as $mod) {
                    $modules[$mod] = 1;
                    $modules[$mod . '-view'] = 1;
                    $modules[$mod . '-update'] = 1;
                }
            }

            foreach ($modules as $module_key => $main_checked) {
                // Only process main module keys (skip sub-permission keys)
                if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                    continue;
                }

                // 1. Insert/Update module access
                $stmt_access = $conn->prepare(
                    "INSERT INTO tbl_user_module_access (user_id, module, granted)
                     VALUES (?, ?, 1)
                     ON DUPLICATE KEY UPDATE granted=1"
                );
                $stmt_access->execute([$new_user_id, $module_key]);

                // 2. Insert/Update sub-permissions
                foreach ($sub_permissions as $perm) {
                    $perm_key = $module_key . '-' . $perm;
                    $granted = !empty($modules[$perm_key]) ? 1 : 0;
                    $stmt_perm = $conn->prepare(
                        "INSERT INTO tbl_user_module_permission (user_id, module, permission, granted)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE granted=VALUES(granted)"
                    );
                    $stmt_perm->execute([$new_user_id, $module_key, $perm, $granted]);
                }
            }

            // --- ASSIGN NOTIFICATIONS ---
            $notif_stmt = $conn->prepare("SELECT id, type FROM tbl_notifications WHERE is_global = 1 OR type = 'announcement'");
            $notif_stmt->execute();
            $notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($notifications as $notif) {
                $stmt_user_notif = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
                $stmt_user_notif->execute([$notif['id'], $new_user_id, $user_type]);
            }

            // --- LOGGING ---
            $admin_id = $_SESSION['admin_id'];
            $admin_type = $_SESSION['user_type'] ?? 'admin';
            $desc = "Added new driver {$name} with company {$company} and role {$role_type}.";
            log_user_action($conn, $admin_id, $admin_type, 'add', $desc);

            $msg = "Driver created successfully with default permissions and notifications.";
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
        break;

    case 'update':
        $user_id = intval($_POST['user_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $birthdate = $_POST['birthdate'] ?? '';
        $company = trim($_POST['company'] ?? '');
        $role_type = trim($_POST['role_type'] ?? '');
        $password = $_POST['password'] ?? '';
        $user_type = 'driver';
        $department = null;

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
            $msg = "Email already exists for another user.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../driver_overview.view.php");
                exit();
            }
        }

        // Get old driver info for logging
        $stmt_old = $conn->prepare("SELECT name, company, role_type FROM tbluser WHERE id = ? AND user_type = 'driver'");
        $stmt_old->execute([$user_id]);
        $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);
        $old_name = $old_data['name'] ?? '';
        $old_company = $old_data['company'] ?? '';
        $old_role = $old_data['role_type'] ?? '';

        // Update driver
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ?, company = ?, role_type = ?, password = ? WHERE id = ? AND user_type = 'driver'");
            $success = $stmt->execute([$name, $email, $birthdate, $company, $role_type, $hashed_password, $user_id]);
        } else {
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, birthdate = ?, company = ?, role_type = ? WHERE id = ? AND user_type = 'driver'");
            $success = $stmt->execute([$name, $email, $birthdate, $company, $role_type, $user_id]);
        }

        if ($success) {
            // --- UPDATE PERMISSIONS ---
            $modules = $_POST['permissions']['modules'] ?? [];
            $sub_permissions = ['view', 'update'];

            // If no permissions provided, assign default driver permissions
            if (empty($modules)) {
                $default_driver_modules = [
                    'dashboard-driver',
                    'tolls-driver',
                    'fuel-driver',
                    'payroll-driver',
                    'loads-driver',
                    'loanrequest-driver',
                    'leasepurchase-driver',
                    'announcement-driver',
                    'halloffame-driver',
                    'profile-driver',
                    'maintenance-driver',
                    'violations-driver',
                    'messages-driver'
                ];

                $modules = [];
                foreach ($default_driver_modules as $mod) {
                    $modules[$mod] = 1;
                    $modules[$mod . '-view'] = 1;
                    $modules[$mod . '-update'] = 1;
                }
            }

            // Remove all permissions for this driver (if updating)
            $stmt = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $stmt = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
            $stmt->execute([$user_id]);

            foreach ($modules as $module_key => $main_checked) {
                // Only process main module keys (skip sub-permission keys)
                if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                    continue;
                }

                // 1. Insert/Update module access
                $stmt_access = $conn->prepare(
                    "INSERT INTO tbl_user_module_access (user_id, module, granted)
                     VALUES (?, ?, 1)
                     ON DUPLICATE KEY UPDATE granted=1"
                );
                $stmt_access->execute([$user_id, $module_key]);

                // 2. Insert/Update sub-permissions
                foreach ($sub_permissions as $perm) {
                    $perm_key = $module_key . '-' . $perm;
                    $granted = !empty($modules[$perm_key]) ? 1 : 0;
                    $stmt_perm = $conn->prepare(
                        "INSERT INTO tbl_user_module_permission (user_id, module, permission, granted)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE granted=VALUES(granted)"
                    );
                    $stmt_perm->execute([$user_id, $module_key, $perm, $granted]);
                }
            }

            // Update user_type in all notifications for this driver
            $stmt = $conn->prepare("UPDATE tbl_user_notifications SET user_type = ? WHERE user_id = ?");
            $stmt->execute([$user_type, $user_id]);

            // --- LOGGING ---
            $admin_id = $_SESSION['admin_id'];
            $admin_type = $_SESSION['user_type'] ?? 'admin';
            $changes = [];
            if ($old_name !== $name)
                $changes[] = "name: {$old_name} → {$name}";
            if ($old_company !== $company)
                $changes[] = "company: {$old_company} → {$company}";
            if ($old_role !== $role_type)
                $changes[] = "role: {$old_role} → {$role_type}";
            if (!empty($password))
                $changes[] = "password updated";

            $desc = "Updated driver {$name}" . (!empty($changes) ? " (" . implode(", ", $changes) . ")" : "");
            log_user_action($conn, $admin_id, $admin_type, 'edit', $desc);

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
        break;

    case 'delete':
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

        // Get driver info for logging
        $stmt = $conn->prepare("SELECT name, company, role_type FROM tbluser WHERE id = ? AND user_type = 'driver'");
        $stmt->execute([$user_id]);
        $driver_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$driver_info) {
            $msg = "Driver not found.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../driver_overview.view.php");
                exit();
            }
        }

        // Delete driver notifications first
        $stmt_user_notif = $conn->prepare("DELETE FROM tbl_user_notifications WHERE user_id = ?");
        $stmt_user_notif->execute([$user_id]);

        // Delete driver permissions
        $stmt_perm = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
        $stmt_perm->execute([$user_id]);
        $stmt_perm = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
        $stmt_perm->execute([$user_id]);

        // Delete driver
        $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ? AND user_type = 'driver'");
        $success = $stmt->execute([$user_id]);

        if ($success) {
            // --- LOGGING ---
            $admin_id = $_SESSION['admin_id'];
            $admin_type = $_SESSION['user_type'] ?? 'admin';
            $desc = "Deleted driver {$driver_info['name']} from {$driver_info['company']} ({$driver_info['role_type']}).";
            log_user_action($conn, $admin_id, $admin_type, 'delete', $desc);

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
        break;

    case 'toggle_status':
        $user_id = intval($_POST['user_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';

        if (empty($user_id) || !in_array($new_status, ['active', 'inactive'])) {
            $msg = "Invalid parameters.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../driver_overview.view.php");
                exit();
            }
        }

        // Get driver info for logging
        $stmt = $conn->prepare("SELECT name, status FROM tbluser WHERE id = ? AND user_type = 'driver'");
        $stmt->execute([$user_id]);
        $driver_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$driver_info) {
            $msg = "Driver not found.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../driver_overview.view.php");
                exit();
            }
        }

        // Update driver status
        $stmt = $conn->prepare("UPDATE tbluser SET status = ? WHERE id = ? AND user_type = 'driver'");
        $success = $stmt->execute([$new_status, $user_id]);

        if ($success) {
            // --- LOGGING ---
            $admin_id = $_SESSION['admin_id'];
            $admin_type = $_SESSION['user_type'] ?? 'admin';
            $desc = "Changed driver {$driver_info['name']} status from {$driver_info['status']} to {$new_status}.";
            log_user_action($conn, $admin_id, $admin_type, 'status_change', $desc);

            $msg = "Driver status updated successfully.";
            if ($is_ajax) {
                echo json_encode(['status' => 'success', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
            }
        } else {
            $msg = "Failed to update driver status.";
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
            header("Location: ../driver_overview.view.php");
            exit();
        }
}

if (!$is_ajax) {
    header("Location: ../driver_overview.view.php");
    exit();
}
?>