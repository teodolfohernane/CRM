<?php

header('Content-Type: application/json');

session_start();
require_once '../config/db_connect.php';

function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'users management')
{
    try {
        $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
    } catch (Exception $e) {
        error_log("Error logging user action: " . $e->getMessage());
    }
}

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
if (!isset($_SESSION['admin_id'])) {
    if ($is_ajax) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
        exit();
    } else {
        header("Location: sign-in.php");
        exit();
    }
}

$is_super_admin = (isset($_SESSION['user_type'], $_SESSION['source']) && $_SESSION['user_type'] === 'super_admin' && $_SESSION['source'] === 'tbladmin');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $user_type = $_POST['user_type'] ?? '';
        $department = $_POST['department'] ?? null;
        $company = $_POST['company'] ?? null;
        $role_type = $_POST['role_type'] ?? null;
        $birthdate = $_POST['birthdate'] ?? null;

        // Set default values for admin users to avoid NULL constraint violations
        if ($user_type === 'admin' || $user_type === 'super_admin') {
            $department = 'N/A';
            $company = 'N/A';
        } elseif ($user_type === 'driver') {
            $department = 'N/A';
        } elseif ($user_type === 'it') {
            $department = 'IT';
            $company = 'N/A';
        }

        if ($user_type === 'super_admin' && !$is_super_admin) {
            $msg = "Only super admin can create a super admin.";
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit();
        }

        // Validate input - birthdate is now optional
        if (
            empty($name) ||
            empty($email) ||
            empty($password) ||
            empty($user_type) ||
            ($user_type !== 'admin' && $user_type !== 'driver' && $user_type !== 'super_admin' && $user_type !== 'it' && empty($department)) ||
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

        // If super_admin, also ensure not duplicated in tbladmin
        if ($user_type === 'super_admin') {
            $stmt = $conn->prepare("SELECT id FROM tbladmin WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Email already exists in admin users.']);
                exit();
            }
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, company, role_type, birthdate, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', '')");
            if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $company, $role_type, $birthdate])) {
                $new_user_id = $conn->lastInsertId();

                // If creating a super_admin, also insert into tbladmin with fixed password
                if ($user_type === 'super_admin') {
                    try {
                        $super_admin_password = password_hash('super_assetcorp123', PASSWORD_DEFAULT);
                        $stmt_admin = $conn->prepare("INSERT INTO tbladmin (name, email, password, user_type) VALUES (?, ?, ?, 'super_admin')");
                        $stmt_admin->execute([$name, $email, $super_admin_password]);
                    } catch (Exception $e) {
                        // If admin insert fails, we still keep tbluser entry but report
                        error_log("Error creating tbladmin entry: " . $e->getMessage());
                    }
                }

                // --- PERMISSIONS LOGIC ---
                $modules = $_POST['permissions']['modules'] ?? [];
                $sub_permissions = ['view', 'update'];

                // Only process permissions if modules are provided
                if (!empty($modules)) {
                    foreach ($modules as $module_key => $main_checked) {
                        // Only process main module keys (skip sub-permission keys)
                        if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                            continue;
                        }

                        try {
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
                        } catch (Exception $e) {
                            // Log permission error but continue
                            error_log("Error setting permissions for module {$module_key}: " . $e->getMessage());
                        }
                    }
                }

                // Assign notifications (unchanged)
                try {
                    $notif_stmt = $conn->prepare("SELECT id, type FROM tbl_notifications WHERE is_global = 1 OR type = 'announcement'");
                    $notif_stmt->execute();
                    $notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($notifications as $notif) {
                        $stmt_user_notif = $conn->prepare("INSERT INTO tbl_user_notifications (notification_id, user_id, user_type, is_read, delivered_at) VALUES (?, ?, ?, 0, NOW())");
                        $stmt_user_notif->execute([$notif['id'], $new_user_id, $user_type]);
                    }
                } catch (Exception $e) {
                    // Log notification error but continue
                    error_log("Error assigning notifications: " . $e->getMessage());
                }

                // --- LOGGING ---
                $admin_id = $_SESSION['admin_id'];
                $admin_type = $_SESSION['user_type'] ?? 'admin';
                $desc = "Added new user {$name} ({$user_type}).";
                log_user_action($conn, $admin_id, $admin_type, 'add', $desc);

                $msg = "User created successfully with permissions.";
                if ($is_ajax) {
                    echo json_encode(['status' => 'success', 'message' => $msg]);
                    exit();
                } else {
                    $_SESSION['user_message'] = $msg;
                }
            } else {
                throw new Exception("Failed to insert user into database");
            }
        } catch (Exception $e) {
            $msg = "Error creating user: " . $e->getMessage();
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }
        break;

    case 'update':
        $user_id = $_POST['user_id'];
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $user_type = $_POST['user_type'] ?? '';
        $department = $_POST['department'] ?? null;
        $company = $_POST['company'] ?? null;
        $role_type = $_POST['role_type'] ?? null;
        $password = $_POST['password'] ?? '';
        $birthdate = $_POST['birthdate'] ?? null;

        // Set default values for admin users to avoid NULL constraint violations
        if ($user_type === 'admin' || $user_type === 'super_admin') {
            $department = 'N/A';
            $company = 'N/A';
        } elseif ($user_type === 'driver') {
            $department = 'N/A';
        }

        if ($user_type === 'super_admin' && !$is_super_admin) {
            $msg = "Only super admin can assign super admin role.";
            if ($is_ajax) {
                echo json_encode(['status' => 'error', 'message' => $msg]);
                exit();
            } else {
                $_SESSION['user_message'] = $msg;
                header("Location: ../users.view.php");
                exit();
            }
        }

        // Validate input - birthdate is now optional
        if (
            empty($name) ||
            empty($email) ||
            empty($user_type) ||
            ($user_type !== 'admin' && $user_type !== 'driver' && $user_type !== 'super_admin' && empty($department)) ||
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

        // Get old user_type and name for logging
        $stmt_old = $conn->prepare("SELECT user_type, name, email, password FROM tbluser WHERE id = ?");
        $stmt_old->execute([$user_id]);
        $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);
        $old_user_type = $old_data['user_type'] ?? '';
        $old_name = $old_data['name'] ?? '';
        $old_email = $old_data['email'] ?? '';
        $old_password_hash = $old_data['password'] ?? '';

        // Compute password hash to use (for sync to tbladmin)
        $effective_password_hash = $old_password_hash;
        if (!empty($password)) {
            $effective_password_hash = password_hash($password, PASSWORD_DEFAULT);
        }

        // Update user (but keep original user_type in tbluser if promoting to super_admin)
        $effective_user_type = $user_type;
        if ($user_type === 'super_admin') {
            // Keep the original user_type in tbluser, don't change it
            $effective_user_type = $old_user_type;
        }
        
        // Update user normally (keep original password in tbluser)
        if (!empty($password)) {
            $hashed_password = $effective_password_hash;
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, password = ?, user_type = ?, department = ?, company = ?, role_type = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $hashed_password, $effective_user_type, $department, $company, $role_type, $birthdate, $user_id]);
        } else {
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, user_type = ?, department = ?, company = ?, role_type = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $effective_user_type, $department, $company, $role_type, $birthdate, $user_id]);
        }

        // If user_type changed, reset permissions
        if ($old_user_type !== $user_type) {
            // Remove old permissions
            $stmt = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $stmt = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
            $stmt->execute([$user_id]);
        }

        // If user is being promoted TO super_admin, create new account in tbladmin
        if ($user_type === 'super_admin' && $old_user_type !== 'super_admin') {
            try {
                // Check if user already exists in tbladmin
                $stmt_chk = $conn->prepare("SELECT id FROM tbladmin WHERE email = ?");
                $stmt_chk->execute([$email]);
                if ($stmt_chk->rowCount() === 0) {
                    // Create new entry in tbladmin with fixed password
                    $super_admin_password = password_hash('super_assetcorp123', PASSWORD_DEFAULT);
                    $stmt_admin_ins = $conn->prepare("INSERT INTO tbladmin (name, email, password, user_type) VALUES (?, ?, ?, 'super_admin')");
                    $stmt_admin_ins->execute([$name, $email, $super_admin_password]);
                }
            } catch (Exception $e) {
                // Log error but continue with the update
                error_log("Error creating tbladmin entry: " . $e->getMessage());
            }
        }
        
        // If user is already super_admin and being updated, sync name changes to tbladmin
        if ($old_user_type === 'super_admin') {
            try {
                $stmt_admin_upd = $conn->prepare("UPDATE tbladmin SET name = ? WHERE email = ?");
                $stmt_admin_upd->execute([$name, $email]);
            } catch (Exception $e) {
                // Log error but continue with the update
                error_log("Error updating tbladmin entry: " . $e->getMessage());
            }
        }

        $modules = $_POST['permissions']['modules'] ?? [];
        $sub_permissions = ['view', 'update'];

        if (empty($modules)) {
            $default_modules = [
                'admin' => [
                    'dashboard-admin',
                    'users-admin',
                    'activeusers-admin',
                    'userlogs-admin',
                    'dispatch-admin',
                    'safety-admin',
                    'accounting-admin',
                    'compliance-admin',
                    'brokerage-admin',
                    'driveroverview-admin',
                    'driverprofiles-admin',
                    'driverlogs-admin',
                    'announcement-admin',
                    'messages-admin',
                    'halloffame-admin',
                    'filemanager-admin',
                    'folder-admin',
                    'retrieval-admin',
                    'schedule-admin',
                    'reports-admin',
                    'accountsettings-admin',
                    'systemsettings-admin',
                    'systemlogs-admin',
                    'quicklinks-admin'
                ],
                'accounting' => [
                    'dashboard-accounting',
                    'loads-accounting',
                    'payroll-accounting',
                    'deptpayroll-accounting',
                    'loans-accounting',
                    'tolls-accounting',
                    'truckrentals-accounting',
                    'leasepurchase-accounting',
                    'lampugnano-accounting',
                    'fuel-accounting',
                    'ifta-accounting',
                    'drivers-accounting',
                    'notes-accounting',
                    'messages-accounting',
                    'dispatch-accounting',
                    'schedule-accounting',
                    'expenses-accounting',
                    'announcement-accounting',
                    'halloffame-accounting',
                    'insurance-accounting'
                ],
                'dispatch' => [
                    'dashboard-dispatch',
                    'notes-dispatch',
                    'management-dispatch',
                    'rateconfirmation-dispatch',
                    'driverequipment-dispatch',
                    'accountprofile-dispatch',
                    'dispatcherpay-dispatch',
                    'announcement-dispatch',
                    'schedule-dispatch',
                    'brokerage-dispatch',
                    'halloffame-dispatch',
                    'messages-dispatch',
                    'projectmanagement-dispatch'
                ],
                'driver' => [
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
                ],
                'safety' => [
                    'dashboard-safety',
                    'safetycompliance-safety',
                    'claim-safety',
                    'maintenance-safety',
                    'driverhiring-safety',
                    'driverprofile-safety',
                    'drivertracking-safety',
                    'halloffame-safety',
                    'announcement-safety',
                    'messages-safety',
                    'schedule-safety',
                    'notesreminder-safety',
                    'renewals-safety'
                ],
                'sales' => [
                    'dashboard-sales',
                    'safetycompliance-sales',
                    'notesreminder-sales',
                    'halloffame-sales',
                    'announcement-sales',
                    'messages-sales',
                    'schedule-sales'
                ],

            ];
            $modules = [];
            $user_type_modules = $default_modules[$user_type] ?? [];
            foreach ($user_type_modules as $mod) {
                $modules[$mod] = 1;
                $modules[$mod . '-view'] = 1;
                $modules[$mod . '-update'] = 1;
            }
        }

        // Remove all permissions for this user (if updating)
        $stmt = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stmt = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
        $stmt->execute([$user_id]);

        foreach ($modules as $module_key => $main_checked) {
            if (strpos($module_key, '-') !== false && preg_match('/-(view|update|create|delete)$/', $module_key)) {
                continue;
            }
            $stmt_access = $conn->prepare(
                "INSERT INTO tbl_user_module_access (user_id, module, granted)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE granted=1"
            );
            $stmt_access->execute([$user_id, $module_key]);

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

        // If set to super_admin, move user from tbluser to tbladmin
        if ($user_type === 'super_admin') {
            try {
                // First, insert/update the user in tbladmin
                $stmt_chk = $conn->prepare("SELECT id FROM tbladmin WHERE email = ?");
                $stmt_chk->execute([$email]);
                if ($stmt_chk->rowCount() === 0) {
                    $stmt_admin_ins = $conn->prepare("INSERT INTO tbladmin (name, email, password, user_type) VALUES (?, ?, ?, 'super_admin')");
                    $stmt_admin_ins->execute([$name, $email, $effective_password_hash]);
                } else {
                    $stmt_admin_upd = $conn->prepare("UPDATE tbladmin SET name = ?, password = ? WHERE email = ?");
                    $stmt_admin_upd->execute([$name, $effective_password_hash, $email]);
                }
                
                // Then, remove the user from tbluser completely
                $stmt_delete_user = $conn->prepare("DELETE FROM tbluser WHERE id = ?");
                $stmt_delete_user->execute([$user_id]);
                
                // Also remove their permissions and notifications from tbluser-related tables
                $stmt_delete_permissions = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
                $stmt_delete_permissions->execute([$user_id]);
                $stmt_delete_permissions = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
                $stmt_delete_permissions->execute([$user_id]);
                $stmt_delete_notifications = $conn->prepare("DELETE FROM tbl_user_notifications WHERE user_id = ?");
                $stmt_delete_notifications->execute([$user_id]);
                
                // Return success immediately since user is now in tbladmin
                $msg = "User promoted to Super Admin and moved to admin table.";
                if ($is_ajax) {
                    echo json_encode(['status' => 'success', 'message' => $msg]);
                    exit();
                } else {
                    $_SESSION['user_message'] = $msg;
                    header("Location: ../users.view.php");
                    exit();
                }
            } catch (Exception $e) {
                $msg = "Error promoting user to Super Admin: " . $e->getMessage();
                if ($is_ajax) {
                    echo json_encode(['status' => 'error', 'message' => $msg]);
                    exit();
                } else {
                    $_SESSION['user_message'] = $msg;
                    header("Location: ../users.view.php");
                    exit();
                }
            }
        }
        
        // If not promoting to super_admin, continue with normal update
        // Update user_type in all notifications for this user
        $stmt = $conn->prepare("UPDATE tbl_user_notifications SET user_type = ? WHERE user_id = ?");
        $stmt->execute([$user_type, $user_id]);

        // --- LOGGING ---
        $admin_id = $_SESSION['admin_id'];
        $admin_type = $_SESSION['user_type'] ?? 'admin';
        $desc = "Edited user {$name} ({$user_type}).";
        log_user_action($conn, $admin_id, $admin_type, 'edit', $desc);

        $msg = "User updated successfully.";
        if ($is_ajax) {
            echo json_encode(['status' => 'success', 'message' => $msg]);
            exit();
        } else {
            $_SESSION['user_message'] = $msg;
        }
        break;

    case 'delete':
        $user_id = $_POST['user_id'];

        // Get user info for logging
        $stmt = $conn->prepare("SELECT name, user_type FROM tbluser WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user_info) {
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

        // Delete user notifications first
        $stmt_user_notif = $conn->prepare("DELETE FROM tbl_user_notifications WHERE user_id = ?");
        $stmt_user_notif->execute([$user_id]);

        // Delete user permissions
        $stmt_perm = $conn->prepare("DELETE FROM tbl_user_module_access WHERE user_id = ?");
        $stmt_perm->execute([$user_id]);
        $stmt_perm = $conn->prepare("DELETE FROM tbl_user_module_permission WHERE user_id = ?");
        $stmt_perm->execute([$user_id]);

        // Delete user
        $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            // --- LOGGING ---
            $admin_id = $_SESSION['admin_id'];
            $admin_type = $_SESSION['user_type'] ?? 'admin';
            $desc = "Deleted user {$user_info['name']} ({$user_info['user_type']}).";
            log_user_action($conn, $admin_id, $admin_type, 'delete', $desc);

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