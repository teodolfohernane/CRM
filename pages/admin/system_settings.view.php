<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';


if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

// --- USER ACCESS CHECK ---
if (!has_access('systemsettings-admin')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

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
            <div class="row align-items-end">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">System</a></li>
                            <li class="breadcrumb-item active" aria-current="page">System Settings</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">System Settings</h2>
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
                                Settings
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