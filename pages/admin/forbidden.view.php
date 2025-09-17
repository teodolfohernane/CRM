<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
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
    <title>403 Forbidden</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .forbidden-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .forbidden-card {
            display: flex;
            background: #fff;
            border-radius: 28px;
            box-shadow: 0 12px 40px rgba(60, 60, 60, 0.13);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
            transition: box-shadow 0.2s;
        }

        .forbidden-card:hover {
            box-shadow: 0 18px 60px rgba(255, 152, 0, 0.18);
        }

        .forbidden-img-col {
            background: #E7E7E5FF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 36px;
        }

        .forbidden-img-col img {
            width: 400px;
            max-width: 100%;
            height: auto;
            filter: drop-shadow(0 6px 18px rgba(255, 152, 0, 0.12));
        }

        .forbidden-content-col {
            padding: 56px 48px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 340px;
        }

        .forbidden-title {
            font-size: 2.2rem;
            font-weight: 900;
            color: #000;
            margin-bottom: 12px;
            letter-spacing: 1.5px;
            text-shadow: 0 2px 8px #fff3e0;
        }

        .forbidden-code {
            font-size: 6rem;
            font-weight: 900;
            color: var(--danger-color);
            margin-bottom: 16px;
            line-height: 1;
            animation: shake 1.2s infinite alternate;
            text-shadow: 0 4px 16px #ffe0b2;
        }

        @keyframes shake {
            0% {
                transform: translateX(0);
            }

            20% {
                transform: translateX(-4px);
            }

            40% {
                transform: translateX(4px);
            }

            60% {
                transform: translateX(-2px);
            }

            80% {
                transform: translateX(2px);
            }

            100% {
                transform: translateX(0);
            }
        }

        .forbidden-desc {
            font-size: 1.18rem;
            color: #555;
            margin-bottom: 2.4rem;
            font-weight: 500;
            line-height: 1.6;
        }

        .forbidden-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 30px;
            padding: 18px 44px;
            font-size: 1.15rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 2px 12px rgba(255, 152, 0, 0.18);
        }

        .forbidden-btn:hover {
            background: linear-gradient(90deg, #ff5722 60%, #ff9800 100%);
            transform: translateY(-2px) scale(1.03);
        }

        @media (max-width: 767px) {
            .forbidden-card {
                flex-direction: column;
                max-width: 98vw;
            }

            .forbidden-content-col {
                padding: 32px 18px;
                min-width: unset;
            }

            .forbidden-img-col {
                padding: 24px 10px 10px 10px;
            }
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>"><body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row">
                <div class="forbidden-wrapper">
                    <div class="forbidden-card">
                        <div class="forbidden-img-col">
                            <img src="../../media/assetlogo-removebg-preview.png" alt="Wizard" />
                        </div>
                        <div class="forbidden-content-col">
                            <div class="forbidden-title">YOU SHALL NOT PASS!</div>
                            <div class="forbidden-code">403</div>
                            <div class="forbidden-desc">
                                We are sorry, but you do not have access to this page or resource.
                            </div>
                            <a href="/projectasset/pages/admin/dashboard.view.php" class="forbidden-btn">BACK TO HOME
                                PAGE</a>
                        </div>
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
                            Asset Transport
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </main>
</body>

</html>