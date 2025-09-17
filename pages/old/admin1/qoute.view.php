<?php
session_start();
require_once '../config/db_connect.php';

// Format numbers for display
function formatNumber($number)
{
  if ($number >= 1000000) {
    return number_format($number / 1000000, 1) . 'M';
  } elseif ($number >= 1000) {
    return number_format($number / 1000, 1) . 'K';
  }
  return number_format($number);
}




// Get current month and year
$month = date('m');
$year = date('Y');

// 1. Total Monthly Loads
$total_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE MONTH(load_date) = ? AND YEAR(load_date) = ?");
$total_loads_stmt->execute([$month, $year]);
$total_monthly_loads = $total_loads_stmt->fetchColumn();

// 2. Monthly Confirmed Loads
$confirmed_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE status = 'Confirmed' AND MONTH(load_date) = ? AND YEAR(load_date) = ?");
$confirmed_loads_stmt->execute([$month, $year]);
$monthly_confirmed_loads = $confirmed_loads_stmt->fetchColumn();

// 3. Monthly Dispatch Count (tbldispatch, not deleted, by created_at)
$dispatch_stmt = $conn->prepare("SELECT COUNT(*) FROM tbldispatch WHERE is_deleted = 0 AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
$dispatch_stmt->execute([$month, $year]);
$monthly_dispatch_count = $dispatch_stmt->fetchColumn();

// 4. Monthly Expenses (tblexpenses + tblasset_transport_expenses)
$expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$expenses_stmt->execute([$month, $year]);
$expenses_total = $expenses_stmt->fetchColumn() ?: 0;
$asset_expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblasset_transport_expenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$asset_expenses_stmt->execute([$month, $year]);
$asset_expenses_total = $asset_expenses_stmt->fetchColumn() ?: 0;
$monthly_expenses = $expenses_total + $asset_expenses_total;
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Qoute Of The Day</title>
  <link rel="stylesheet" href="../assets/css/soft-ui-dashboard.css?v=1.1.0">
  <link rel="stylesheet" href="./assets/css/dashboard.css">

</head>

<body class="g-sidenav-show bg-gray-100">
  <?php include '../includes/header_includes.php'; ?>
  <?php include '../includes/sidenav.php'; ?>
  <?php include '../includes/floating_action_button.php'; ?>
  <?php include '../includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <?php include '../includes/header.php'; ?>

    <?php include './coming_soon.php'; ?>
    <div class="container-fluid py-4">


      <footer class="footer pt-3">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                ©
                <script>
                  document.write(new Date().getFullYear())
                </script>
                Qoute Of The Day
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </main>


  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
  <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
  <script src="./assets/js/dashboard.js"></script>

</body>

</html>