<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/db_connect.php';
require_once 'helper/theme.php';
require_once 'helper/user_access.php';


// --- USER ACCESS CHECK ---
if (!has_access('dashboard')) {
  header("Location: forbidden.view.php");
  exit();
}


// Security: Only allow admin access
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: sign-in.php");
  exit();
}

$today = date('Y-m-d');
$week_end = date('Y-m-d', strtotime('+7 days'));
$recent_announcements_stmt = $conn->prepare("SELECT id, title, details, image, DATE_FORMAT(created_at, '%M %d, %Y') as date, DATE_FORMAT(created_at, '%h:%i %p') as time, created_at FROM announcements WHERE archived=0 ORDER BY created_at DESC LIMIT 10");
$recent_announcements_stmt->execute();
$recent_announcements = $recent_announcements_stmt->fetchAll(PDO::FETCH_ASSOC);
// $birthdays_stmt = $conn->prepare("
//     SELECT b.*, u.name as user_name, t.title as template_title, t.image as template_image
//     FROM birthdays b
//     LEFT JOIN tbluser u ON b.user_id = u.id
//     LEFT JOIN birthday_templates t ON b.template_id = t.id
//     WHERE DATE(b.scheduled_at) BETWEEN ? AND ?
//     ORDER BY b.scheduled_at ASC
// ");
// $birthdays_stmt->execute([$today, $week_end]);
// $birthdays = $birthdays_stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$birthdays_stmt = $conn->prepare("
    SELECT 
        b.id, 
        b.user_id, 
        b.greeting, 
        b.image AS birthday_image, 
        b.template_id, 
        b.destination, 
        b.scheduled_at, 
        b.status, 
        b.created_at, 
        u.name AS user_name, 
        t.title AS template_title, 
        t.image AS template_image
    FROM birthdays b
    LEFT JOIN tbluser u ON b.user_id = u.id
    LEFT JOIN birthday_templates t ON b.template_id = t.id
    WHERE b.scheduled_at >= ?
    ORDER BY b.scheduled_at ASC
");
$birthdays_stmt->execute([$today]);
$birthdays = $birthdays_stmt->fetchAll(PDO::FETCH_ASSOC);

$carousel_items = array_merge(
  array_map(function ($a) {
    $a['type'] = 'announcement';
    return $a;
  }, $recent_announcements),
  array_map(function ($b) {
    $b['type'] = 'birthday';
    return $b;
  }, $birthdays)
);

usort($carousel_items, function ($a, $b) {
  $dateA = isset($a['created_at']) ? strtotime($a['created_at']) : strtotime($a['scheduled_at']);
  $dateB = isset($b['created_at']) ? strtotime($b['created_at']) : strtotime($b['scheduled_at']);
  return $dateB <=> $dateA;
});
function formatNumber($number)
{
  if ($number >= 1000000) {
    return number_format($number / 1000000, 1) . 'M';
  } elseif ($number >= 1000) {
    return number_format($number / 1000, 1) . 'K';
  }
  return number_format($number);
}

$month = date('m');
$year = date('Y');

try {
  $total_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE MONTH(load_date) = ? AND YEAR(load_date) = ?");
  $total_loads_stmt->execute([$month, $year]);
  $total_monthly_loads = $total_loads_stmt->fetchColumn();

  $confirmed_loads_stmt = $conn->prepare("SELECT COUNT(*) FROM tblloads WHERE status = 'Confirmed' AND MONTH(load_date) = ? AND YEAR(load_date) = ?");
  $confirmed_loads_stmt->execute([$month, $year]);
  $monthly_confirmed_loads = $confirmed_loads_stmt->fetchColumn();

  $dispatch_stmt = $conn->prepare("SELECT COUNT(*) FROM tbldispatch WHERE is_deleted = 0 AND MONTH(created_at) = ? AND YEAR(created_at) = ?");
  $dispatch_stmt->execute([$month, $year]);
  $monthly_dispatch_count = $dispatch_stmt->fetchColumn();

  $expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblexpenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
  $expenses_stmt->execute([$month, $year]);
  $expenses_total = $expenses_stmt->fetchColumn() ?: 0;

  $asset_expenses_stmt = $conn->prepare("SELECT SUM(amount) FROM tblasset_transport_expenses WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
  $asset_expenses_stmt->execute([$month, $year]);
  $asset_expenses_total = $asset_expenses_stmt->fetchColumn() ?: 0;

  $monthly_expenses = $expenses_total + $asset_expenses_total;

  $recent_announcements_stmt = $conn->prepare("SELECT id, title, details, image, DATE_FORMAT(created_at, '%M %d, %Y') as date, DATE_FORMAT(created_at, '%h:%i %p') as time FROM announcements WHERE archived=0 ORDER BY created_at DESC LIMIT 10");
  $recent_announcements_stmt->execute();
  $recent_announcements = $recent_announcements_stmt->fetchAll(PDO::FETCH_ASSOC);

  $today = date('Y-m-d');
  $threshold = date('Y-m-d', strtotime('+30 days'));
  $license_count_stmt = $conn->prepare("SELECT COUNT(*) FROM driver_profile WHERE license_expiration BETWEEN ? AND ?");
  $license_count_stmt->execute([$today, $threshold]);
  $licenseRenewalCount = $license_count_stmt->fetchColumn();

  $renewals_stmt = $conn->prepare("SELECT full_name, license_expiration FROM driver_profile WHERE license_expiration BETWEEN ? AND ? ORDER BY license_expiration ASC");
  $renewals_stmt->execute([$today, $threshold]);
  $renewals = $renewals_stmt->fetchAll(PDO::FETCH_ASSOC);




} catch (PDOException $e) {
  die("Database error: " . $e->getMessage());
}

function e($str)
{
  return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Dashboard</title>
  <?php include 'includes/header_includes.php'; ?>
  <link rel="stylesheet" href="/projectasset/assets/css/dashboard.css">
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
            <div class="row">
              <div class="col-lg-8">
                <h2 class="mb-2">
                  Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>
                </h2>
                <p class="mb-0 opacity-8">
                  Manage Your Dashboard
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row mb-4">
        <div class="col-12">
          <div class="card border-0 shadow-none bg-transparent">
            <div class="card-body px-0">
              <h4 class="mb-1 p-2" style="font-weight:600;">
                <span style="border-left:4px solid var(--profile-border-color); padding-left:10px;">Recent <span
                    style="font-weight:700;">Announcements</span></span>
              </h4>
              <p class="text-muted mb-4" style="margin-left:14px;">Check out the latest events and announcements here.
              </p>
              <div id="announcementCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                  <?php foreach ($carousel_items as $idx => $item): ?>
                    <?php if ($item['type'] === 'announcement'): ?>
                      <a href="../admin/announcement_view.php?id=<?= urlencode($item['id']); ?>"
                        class="announcement-link-card carousel-item <?= $idx === 0 ? 'active' : '' ?>"
                        style="text-decoration:none;">
                        <div class="announcement-featured-card mx-auto"
                          style="max-width: 1200px; border-radius: 1.5rem; overflow: hidden; position: relative; min-height: 350px;">
                          <?php if (!empty($item['image'])): ?>
                            <img src="/projectasset/uploads/announcements/<?= e($item['image']); ?>" class="w-100 h-100"
                              style="min-height: 350px; object-fit: contain; aspect-ratio: 16/7;">
                          <?php else: ?>
                            <img src="/projectasset/media/asset-corp.png" class="w-100 h-100"
                              style="min-height: 350px; object-fit: contain; aspect-ratio: 16/7;"
                              alt="Default Announcement Image">
                          <?php endif; ?>
                          <div class="announcement-overlay"
                            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;
                            background: linear-gradient(180deg, rgba(0,0,0,0.35) 60%, rgba(0,0,0,0.85) 100%); z-index: 1;">
                          </div>
                          <span class="badge dashboard-badge text-light position-absolute"
                            style="top: 24px; left: 24px; z-index: 2; font-size: 1.15rem; padding: 0.7em 1.2em; border-radius: 0.9em;">
                            <?= date('M d', strtotime($item['date'] ?? $item['created_at'])); ?>
                          </span>
                          <div class="announcement-content position-absolute w-100"
                            style="bottom: 0; left: 0; z-index: 2; color: #fff; background: none; padding: 2.5rem 2.5rem 2rem 2.5rem;">
                            <h5 class="fw-bold mb-2"
                              style="font-size: 2rem; color: white; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                              <?= e($item['title']); ?>
                            </h5>
                            <div class="mb-3" style="font-size: 1.25rem; text-shadow: 0 1px 6px rgba(0,0,0,0.2);">
                              <?php
                              $short = mb_substr($item['details'], 0, 90);
                              echo e($short) . (mb_strlen($item['details']) > 90 ? '...' : '');
                              ?>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                              <span style="font-size: 1.1rem;">
                                <i class="far fa-clock me-1"></i><?= e($item['time']); ?>
                              </span>
                              <?php if (mb_strlen($item['details']) > 90): ?>
                                <span class="btn btn-light btn-sm fw-bold px-3"
                                  style="border-radius: 1.5em; pointer-events:none;">
                                  See More
                                </span>
                              <?php endif; ?>
                            </div>
                          </div>
                        </div>
                      </a>
                    <?php elseif ($item['type'] === 'birthday'): ?>
                      <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                        <div class="announcement-featured-card mx-auto"
                          style="max-width: 1200px; border-radius: 1.5rem; overflow: hidden; position: relative; min-height: 350px;">

                          <!-- Template background image -->
                          <?php if (!empty($item['template_image'])): ?>
                            <img src="/projectasset/uploads/birthday_templates/<?= e($item['template_image']); ?>"
                              class="w-100 h-100" style="min-height: 350px; object-fit: cover; aspect-ratio: 16/7;">
                          <?php else: ?>
                            <img src="/projectasset/media/bday-default.jpg" class="w-100 h-100"
                              style="min-height: 350px; object-fit: cover; aspect-ratio: 16/7;" alt="Birthday Default Image">
                          <?php endif; ?>


                          <div class="announcement-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        background: linear-gradient(180deg, rgba(0,0,0,0.35) 60%, rgba(0,0,0,0.85) 100%); z-index: 1;">
                          </div>
                          <span class="badge dashboard-badge bg-success text-light position-absolute"
                            style="top: 24px; left: 24px; z-index: 2; font-size: 1.15rem; padding: 0.7em 1.2em; border-radius: 0.9em;">
                            🎂 Birthday
                          </span>
                          <div class="announcement-content position-absolute w-100"
                            style="bottom: 0; left: 0; z-index: 2; color: #fff; background: none; padding: 2.5rem 2.5rem 2rem 2.5rem;">
                            <?php if (!empty($item['birthday_image'])): ?>
                              <img src="/projectasset/uploads/birthdays/<?= e($item['birthday_image']); ?>"
                                alt="<?= e($item['user_name']) ?>"
                                style="display: block; margin-bottom: 1rem; width: 200px; height: 200px; object-fit: cover; border-radius: 14px; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.15); background: #fff;">
                            <?php endif; ?>
                            <h5 class="fw-bold "
                              style="font-size: 2rem; color: white; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                              <?= e($item['user_name'] ?? 'User'); ?>'s Birthday!
                            </h5>
                            <div class="mb-3" style="font-size: 1.25rem; text-shadow: 0 1px 6px rgba(0,0,0,0.2);">
                              <?= e($item['greeting'] ?? 'Happy Birthday!'); ?>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                              <span style="font-size: 1.1rem;">
                                <i class="far fa-calendar-alt me-1"></i>
                                <?= date('M d, Y', strtotime($item['scheduled_at'])); ?>
                              </span>
                            </div>
                          </div>
                        </div>
                      </div>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#announcementCarousel"
                  data-bs-slide="prev" style="width: 5%;">
                  <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                  <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#announcementCarousel"
                  data-bs-slide="next" style="width: 5%;">
                  <span class="carousel-control-next-icon" aria-hidden="true"
                    style="filter: drop-shadow(0 2px 6px #000);"></span>
                  <span class="visually-hidden">Next</span>
                </button>
              </div>
              <div class="text-center mt-3">
                <a href="../admin/all_announcements.php" class="btn btn-primary px-4">View All Announcements</a>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
          <div class="card sticky-note bg-warning-subtle shadow-sm">
            <div class="card-body p-3">
              <div class="row">
                <div class="col-8">
                  <div class="numbers">
                    <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Monthly Loads</p>
                    <h5 class="font-weight-bolder">
                      <?php echo formatNumber($total_monthly_loads); ?>
                    </h5>
                  </div>
                </div>
                <div class="col-4 text-end">
                  <div class="icon icon-shape bg-warning shadow text-center rounded-circle">
                    <i class="fas fa-boxes text-lg opacity-10"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
          <div class="card sticky-note bg-info-subtle shadow-sm">
            <div class="card-body p-3">
              <div class="row">
                <div class="col-8">
                  <div class="numbers">
                    <p class="text-sm mb-0 text-uppercase font-weight-bold">Monthly Confirmed Loads</p>
                    <h5 class="font-weight-bolder">
                      <?php echo formatNumber($monthly_confirmed_loads); ?>
                    </h5>
                  </div>
                </div>
                <div class="col-4 text-end">
                  <div class="icon icon-shape bg-info shadow text-center rounded-circle">
                    <i class="fas fa-check-circle text-lg opacity-10"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
          <div class="card sticky-note bg-success-subtle shadow-sm">
            <div class="card-body p-3">
              <div class="row">
                <div class="col-8">
                  <div class="numbers">
                    <p class="text-sm mb-0 text-uppercase font-weight-bold">Monthly Dispatch Count</p>
                    <h5 class="font-weight-bolder">
                      <?php echo formatNumber($monthly_dispatch_count); ?>
                    </h5>
                  </div>
                </div>
                <div class="col-4 text-end">
                  <div class="icon icon-shape bg-success shadow text-center rounded-circle">
                    <i class="fas fa-truck text-lg opacity-10"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
          <div class="card sticky-note bg-primary-subtle shadow-sm">
            <div class="card-body p-3">
              <div class="row">
                <div class="col-8">
                  <div class="numbers">
                    <p class="text-sm mb-0 text-uppercase font-weight-bold">Monthly Expenses</p>
                    <h5 class="font-weight-bolder">$
                      <?php echo number_format($monthly_expenses, 2); ?>
                    </h5>
                  </div>
                </div>
                <div class="col-4 text-end">
                  <div class="icon icon-shape bg-primary shadow text-center rounded-circle">
                    <i class="fas fa-dollar-sign text-lg opacity-10"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row mt-4">
        <div class="col-12">
          <div class="card">
            <div class="px-3 pt-3">
              <h5 class="" style="border-left:4px solid var(--profile-border-color); padding-left:10px;">Reminders</h5>
            </div>
            <div class="card-body">
              <div class="accordion" id="remindersAccordion">
                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                      data-bs-target="#yourNotes">
                      <i class="fas fa-sticky-note me-2"></i> Your Notes
                      <span class="badge bg-primary ms-2" id="notesCount">0</span>
                    </button>
                  </h2>
                  <div id="yourNotes" class="accordion-collapse collapse show" data-bs-parent="#remindersAccordion">
                    <div class="accordion-body">
                      <div class="notes-container">
                        <div class="row" id="notesContainer">
                          <!-- Notes will be loaded here dynamically -->
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                      data-bs-target="#licenseRenewals">
                      <i class="fas fa-id-card me-2"></i> License Renewals
                      <span class="badge bg-danger ms-2">
                        <?php echo (int) $licenseRenewalCount; ?>
                      </span>
                    </button>
                  </h2>
                  <div id="licenseRenewals" class="accordion-collapse collapse" data-bs-parent="#remindersAccordion">
                    <div class="accordion-body">
                      <?php if (empty($renewals)): ?>
                        <div class="reminder-item p-2 text-muted">
                          <i class="fas fa-check-circle me-2"></i>
                          No licenses expiring soon.
                        </div>
                      <?php else: ?>
                        <?php foreach ($renewals as $renewal):
                          $exp = new DateTime($renewal['license_expiration']);
                          $now = new DateTime();
                          $days_left = $now->diff($exp)->days;
                          ?>
                          <div class="reminder-item warning p-2 mb-2">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo e($renewal['full_name']); ?> -
                            <?php echo e($renewal['license_expiration']); ?> -
                            <span class="text-danger fw-bold">
                              <?php echo $days_left; ?> days left
                            </span>
                          </div>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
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
                Admin Dashboard
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </main>
  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }

    // Function to load notes for dashboard display
    function loadDashboardNotes() {
      fetch('config/get_notes.php')
        .then(response => response.json())
        .then(data => {
          if (data.status === 'success') {
            const notesContainer = document.getElementById('notesContainer');
            const notesCount = document.getElementById('notesCount');

            // Update the notes count
            notesCount.textContent = data.total_count;

            notesContainer.innerHTML = '';

            data.notes.forEach(note => {
              const noteDate = new Date(note.created_at);
              const formattedDate = noteDate.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
              });

              const noteElement = document.createElement('div');
              noteElement.className = 'col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4';
              noteElement.innerHTML = `
                <div class="note-card">
                  <div class="note-actions">
                    <button class="delete-note" data-note-id="${note.id}">
                      <i class="fas fa-times"></i>
                    </button>
                  </div>
                  <div class="note-content">${note.content}</div>
                  <div class="note-meta">
                    <div class="note-reminder">
                      <i class="fas fa-clock me-1"></i>
                      ${note.reminder_time} ${note.time_unit}
                    </div>
                    <div class="note-date">${formattedDate}</div>
                  </div>
                </div>
              `;
              notesContainer.appendChild(noteElement);
            });

            // Add event listeners for delete buttons
            document.querySelectorAll('.delete-note').forEach(button => {
              button.addEventListener('click', function () {
                const noteId = this.dataset.noteId;
                if (confirm('Are you sure you want to delete this note?')) {
                  deleteNote(noteId);
                }
              });
            });
          }
        })
        .catch(error => {
          console.error('Error loading notes:', error);
        });
    }

    function deleteNote(noteId) {
      fetch('config/delete_note.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ noteId: noteId })
      })
        .then(response => response.json())
        .then(data => {
          if (data.status === 'success') {
            loadDashboardNotes(); // Reload notes after deletion
          } else {
            alert('Error deleting note: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Error deleting note');
        });
    }

    // Load dashboard notes when the page loads
    document.addEventListener('DOMContentLoaded', function () {
      loadDashboardNotes();
    });
  </script>

  </body>

</html>