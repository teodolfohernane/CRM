<?php
session_start();
require_once '../config/db_connect.php';

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['user_type']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: ./auth/sign-in.view.php?error=unauthorized");
    exit();
}




?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <?php include '../includes/header_includes.php'; ?>
    <title>Safety Overview</title>

</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/header_includes.php'; ?>
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>Manage Birthday</h2>
                    <p class="mb-0">
                        Manage all birthdays in your organization.
                    </p>
                </div>
            </div>




        </div>


</body>

</html>