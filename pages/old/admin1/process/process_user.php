<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Get the action from the form
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        // Handle new user creation
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $user_type = $_POST['user_type'];
        $department = $_POST['department'];
        $birthdate = $_POST['birthdate'];

        // Validate input
        if (empty($name) || empty($email) || empty($password) || empty($user_type) || empty($department) || empty($birthdate)) {
            $_SESSION['user_message'] = "All fields are required.";
            header("Location: ../users.view.php");
            exit();
        }

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['user_message'] = "Email already exists.";
            header("Location: users.view.php");
            exit();
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $conn->prepare("INSERT INTO tbluser (name, email, password, user_type, department, birthdate, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        if ($stmt->execute([$name, $email, $hashed_password, $user_type, $department, $birthdate])) {
            $_SESSION['user_message'] = "User created successfully.";
        } else {
            $_SESSION['user_message'] = "Error creating user.";
        }
        break;

    case 'update':
        // Handle user update
        $user_id = $_POST['user_id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $user_type = $_POST['user_type'];
        $department = $_POST['department'];
        $password = $_POST['password'];
        $birthdate = $_POST['birthdate'];

        // Validate input
        if (empty($name) || empty($email) || empty($user_type) || empty($department) || empty($birthdate)) {
            $_SESSION['user_message'] = "All fields are required.";
            header("Location: ../users.view.php");
            exit();
        }

        // Check if email exists for other users
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['user_message'] = "Email already exists for another user.";
            header("Location: ../users.view.php");
            exit();
        }

        // Update user
        if (!empty($password)) {
            // Update with new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, password = ?, user_type = ?, department = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $hashed_password, $user_type, $department, $birthdate, $user_id]);
        } else {
            // Update without changing password
            $stmt = $conn->prepare("UPDATE tbluser SET name = ?, email = ?, user_type = ?, department = ?, birthdate = ? WHERE id = ?");
            $stmt->execute([$name, $email, $user_type, $department, $birthdate, $user_id]);
        }

        if ($stmt->rowCount() > 0) {
            $_SESSION['user_message'] = "User updated successfully.";
        } else {
            $_SESSION['user_message'] = "No changes were made.";
        }
        break;

    case 'delete':
        // Handle user deletion
        $user_id = $_POST['user_id'];

        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM tbluser WHERE id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->rowCount() === 0) {
            $_SESSION['user_message'] = "User not found.";
            header("Location: ../users.view.php");
            exit();
        }

        // Delete user
        $stmt = $conn->prepare("DELETE FROM tbluser WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $_SESSION['user_message'] = "User deleted successfully.";
        } else {
            $_SESSION['user_message'] = "Error deleting user.";
        }
        break;

    default:
        $_SESSION['user_message'] = "Invalid action.";
        break;
}

header("Location: ../users.view.php");
exit();
