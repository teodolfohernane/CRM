<?php
$cookie_lifetime = 60 * 60 * 24 * 30;
session_set_cookie_params([
  'lifetime' => $cookie_lifetime,
  'path' => '/',
  'domain' => '', // or your domain
  'secure' => isset($_SERVER['HTTPS']),
  'httponly' => true,
  'samesite' => 'Lax'
]);
session_start();

require_once '../config/db_connect.php';
require_once 'session.php';

$error = null;

function sanitize_input($data)
{
  return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function log_user_action($conn, $user_id, $user_type, $log_action, $log_description, $log_module = 'dashboard')
{
  $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
  $stmt->execute([$user_id, $user_type, $log_action, $log_description, $log_module]);
}

if (!isset($conn) || !$conn) {
  $error = "Database connection error.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signin'])) {
  $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
  $password = $_POST['password'] ?? '';

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Invalid email format";
  } else {
    $stmt = $conn->prepare("SELECT * FROM tbladmin WHERE email = ? AND user_type = 'super_admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
      session_regenerate_id(true);
      $_SESSION['admin_id'] = $admin['id'];
      $_SESSION['admin_name'] = sanitize_input($admin['name']);
      $_SESSION['user_type'] = $admin['user_type'];
      $_SESSION['source'] = 'tbladmin';
      log_user_session($admin['id'], $admin['user_type'], 'active');
      log_session_history($_SESSION['session_row_id'], 'login', 'active');

      log_user_action($conn, $admin['id'], $admin['user_type'], 'login', 'User logged in to dashboard.');
      header("Location: admin/dashboard.view.php");
      exit();
    } else {
      $stmt = $conn->prepare("SELECT * FROM tbluser WHERE email = ? AND status = 'active'");
      $stmt->execute([$email]);
      $user = $stmt->fetch();

      if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $user_type = $user['user_type'];
        if ($user_type === 'driver') {
          $_SESSION['driver_id'] = $user['id'];
          $_SESSION['driver_name'] = sanitize_input($user['name']);
          $_SESSION['user_type'] = $user_type;
          $_SESSION['user_email'] = $user['email'];

          $log_stmt = $conn->prepare("INSERT INTO tbl_driver_logs (driver_id, action, status, timestamp) VALUES (?, '/dashboard/', 'active', NOW())");
          $log_stmt->execute([$user['id']]);
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: driver/page/dashboard.php");
          exit();
        } elseif ($user_type === 'accounting') {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['admin_name'] = sanitize_input($user['name']);
          $_SESSION['user_type'] = $user_type;
          $_SESSION['user_id'] = $user['id'];
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: accounting/dashboard.php");
          exit();
        } elseif ($user_type === 'dispatch') {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['admin_name'] = sanitize_input($user['name']);
          $_SESSION['user_type'] = $user_type;
          $_SESSION['user_id'] = $user['id'];
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: dispatch/dashboard.php");
          exit();
        } elseif ($user_type === 'safety') {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['user_id'] = $user['id'];
          $_SESSION['safety_name'] = sanitize_input($user['name']);
          $_SESSION['safety_email'] = sanitize_input($user['email']);
          $_SESSION['user_type'] = $user_type;
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: safety/index.php");
          exit();
        } elseif ($user_type === 'sales') {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['user_id'] = $user['id'];
          $_SESSION['sales_name'] = sanitize_input($user['name']);
          $_SESSION['sales_email'] = sanitize_input($user['email']);
          $_SESSION['user_type'] = $user_type;
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: sales/dashboard.php");
          exit();
        } elseif ($user_type === 'it') {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['user_id'] = $user['id'];
          $_SESSION['it_name'] = sanitize_input($user['name']);
          $_SESSION['it_email'] = sanitize_input($user['email']);
          $_SESSION['user_type'] = $user_type;
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: IT/dashboard.php");
          exit();
        } else {
          $_SESSION['admin_id'] = $user['id'];
          $_SESSION['admin_name'] = sanitize_input($user['name']);
          $_SESSION['user_type'] = $user_type;
          $_SESSION['admin_email'] = $user['email'];
          $_SESSION['profile_photo'] = $user['profile_photo'];
          $_SESSION['source'] = 'tbluser';
          log_user_session($user['id'], $user_type, 'active');
          log_session_history($_SESSION['session_row_id'], 'login', 'active');
          log_user_action($conn, $user['id'], $user_type, 'login', 'User logged in to dashboard.');
          header("Location: admin/dashboard.view.php");
          exit();
        }
      } else {
        $error = "Invalid email or password";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="projectasset/assets/img/corp.jpeg">
  <title>
    Login
  </title>
  <link rel="icon" type="image/png" href="../assets/img/corp.jpeg">
  <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
  <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link id="pagestyle" href="/projectasset/assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
</head>

<body class="">
  <div class="container position-sticky z-index-sticky top-0">
    <div class="row">
      <div class="col-12">
        <nav
          class="navbar navbar-expand-lg blur blur-rounded top-0 z-index-3 shadow position-absolute my-3 py-2 start-0 end-0 mx-4">
          <div class="container-fluid pe-0">
            <a class="navbar-brand font-weight-bolder ms-lg-0 ms-3 " href="/projectasset/pages/dashboard.php">
              Asset Transport Login
            </a>
          </div>
        </nav>
      </div>
    </div>
  </div>
  <main class="main-content  mt-0">
    <section>
      <div class="page-header min-vh-75">
        <div class="container">
          <div class="row d-flex flex-row justify-content-between align-items-center">
            <div class="col-xl-4 col-lg-5 col-md-6 d-flex flex-column">
              <div class="card card-plain mt-8">
                <div class="card-header pb-0 text-left bg-transparent">
                  <h3 class="font-weight-bolder text-info text-gradient">Welcome back</h3>
                  <p class="mb-0">Enter your email and password to sign in</p>
                </div>
                <div class="card-body">
                  <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                      <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                  <?php endif; ?>
                  <form role="form" method="POST" autocomplete="off">
                    <label>Email</label>
                    <div class="mb-3">
                      <input type="email" name="email" class="form-control" placeholder="Email" aria-label="Email"
                        aria-describedby="email-addon" required maxlength="255" autocomplete="username">
                    </div>
                    <label>Password</label>
                    <div class="mb-3">
                      <input type="password" name="password" class="form-control" placeholder="Password"
                        aria-label="Password" aria-describedby="password-addon" required minlength="6" maxlength="255"
                        autocomplete="current-password">
                    </div>
                    <div class="text-center">
                      <button type="submit" name="signin" class="btn bg-gradient-info w-100 mt-4 mb-0">Login</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <div class="col-md-6 d-flex align-items-center justify-content-end">
              <div class="oblique position-relative w-100">
                <div class="oblique-image d-flex align-items-center justify-content-end" style="background:none;">
                  <img src="/projectasset/media/assetlogo-removebg-preview.png" alt="Asset Transport Logo"
                    style="max-width: 800px; width: 100%; display: block; margin-right: 0; margin-top: 60px;">
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
  <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>