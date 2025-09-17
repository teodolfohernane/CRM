<?php
require_once '../config/db_connect.php';
session_start();

$filter = $_GET['user_type'] ?? '';
$users = [];
header('Content-Type: application/json');

// Get current user info to exclude them
$current_user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
$current_user_type = isset($_SESSION['user_type']);

if ($filter === '' || $filter === 'all') {
    // Only super_admin from tbladmin (exclude current user if they are super_admin)
    $excludeAdminCondition = ($current_user_type === 'super_admin') ? "WHERE id != ?" : "";
    $stmt = $conn->prepare("SELECT id, name, profile_photo, 'super_admin' as user_type FROM tbladmin " . $excludeAdminCondition);
    if ($current_user_type === 'super_admin') {
        $stmt->execute([$current_user_id]);
    } else {
        $stmt->execute();
    }
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $profile_photo = trim($row['profile_photo']);
        if (!empty($profile_photo)) {
            if (!filter_var($profile_photo, FILTER_VALIDATE_URL)) {
                $row['profile_photo'] = '../../uploads/profile_photos/' . $profile_photo;
            }
        } else {
            $row['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($row['name']);
        }
        $users[] = $row;
    }


    $excludeUserCondition = ($current_user_type !== 'super_admin' && $current_user_id) ? "AND id != ?" : "";
    $stmt = $conn->prepare("SELECT id, name, profile_photo, user_type FROM tbluser WHERE status='active' " . $excludeUserCondition);
    if ($current_user_type !== 'super_admin' && $current_user_id) {
        $stmt->execute([$current_user_id]);
    } else {
        $stmt->execute();
    }
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $profile_photo = trim($row['profile_photo']);
        if (!empty($profile_photo)) {
            if (!filter_var($profile_photo, FILTER_VALIDATE_URL)) {
                $row['profile_photo'] = '../../uploads/profile_photos/' . $profile_photo;
            }
        } else {
            $row['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($row['name']);
        }
        $row['user_type'] = strtolower($row['user_type']);
        $users[] = $row;
    }
} else {
    if ($filter === 'super_admin') {

        $excludeCondition = ($current_user_type === 'super_admin') ? "WHERE id != ?" : "";
        $stmt = $conn->prepare("SELECT id, name, profile_photo, 'super_admin' as user_type FROM tbladmin " . $excludeCondition);
        if ($current_user_type === 'super_admin') {
            $stmt->execute([$current_user_id]);
        } else {
            $stmt->execute();
        }
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $profile_photo = trim($row['profile_photo']);
            if (!empty($profile_photo)) {
                if (!filter_var($profile_photo, FILTER_VALIDATE_URL)) {
                    $row['profile_photo'] = '../../uploads/profile_photos/' . $profile_photo;
                }
            } else {
                $row['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($row['name']);
            }
            $users[] = $row;
        }
    } else {
        // Only fetch active users of the selected type from tbluser (exclude current user if same type)
        $excludeCondition = ($current_user_type === strtolower($filter) && $current_user_id) ? "AND id != ?" : "";
        $stmt = $conn->prepare("SELECT id, name, profile_photo, user_type FROM tbluser WHERE user_type=? AND status='active' " . $excludeCondition);
        if ($current_user_type === strtolower($filter) && $current_user_id) {
            $stmt->execute([$filter, $current_user_id]);
        } else {
            $stmt->execute([$filter]);
        }
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $profile_photo = trim($row['profile_photo']);
            if (!empty($profile_photo)) {
                if (!filter_var($profile_photo, FILTER_VALIDATE_URL)) {
                    $row['profile_photo'] = '../../uploads/profile_photos/' . $profile_photo;
                }
            } else {
                $row['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($row['name']);
            }
            $row['user_type'] = strtolower($row['user_type']);
            $users[] = $row;
        }
    }
}

echo json_encode($users);