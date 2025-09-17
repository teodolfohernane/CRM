<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>System Settings</title>
    <?php include 'includes/header_includes.php'; ?>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="hero">
                        <div class="row align-items-center">
                            <div class="col-lg-8">
                                <h2 class="mb-2">Manage System Settings</h2>
                                <p class="mb-0 opacity-8">
                                    Configure your account, preferences, and system-wide settings for your organization.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <ul class="nav nav-tabs mt-4" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="account-tab" data-bs-toggle="tab"
                                data-bs-target="#account" type="button" role="tab" aria-controls="account"
                                aria-selected="true">
                                Account
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="preference-tab" data-bs-toggle="tab"
                                data-bs-target="#preference" type="button" role="tab" aria-controls="preference"
                                aria-selected="false">
                                Preference
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system"
                                type="button" role="tab" aria-controls="system" aria-selected="false">
                                System
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content pt-4" id="settingsTabsContent">
                        <div class="tab-pane fade show active" id="account" role="tabpanel"
                            aria-labelledby="account-tab">
                            <?php include 'components/settings_account.php'; ?>
                        </div>
                        <div class="tab-pane fade" id="preference" role="tabpanel" aria-labelledby="preference-tab">
                            <?php include 'components/settings_preference.php'; ?>
                        </div>
                        <div class="tab-pane fade" id="system" role="tabpanel" aria-labelledby="system-tab">
                            <?php include 'components/settings_system.php'; ?>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Availability
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>
    <?php include_once 'components/toast/toast.php'; ?>
    <script src="assets/js/TOAST.js"></script>
    </body>

</html>