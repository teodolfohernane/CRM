<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header("Location: sign-in.php");
  exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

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
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Dashboard</title>
  <?php include '../includes/header_includes.php'; ?>
  <style>
    .sticky-note {
      transform: rotate(-2deg);
      transition: transform 0.3s ease;
    }

    .sticky-note:hover {
      transform: rotate(0deg);
    }

    .reminder-item {
      border-left: 4px solid transparent;
    }

    .reminder-item.warning {
      border-left-color: #ffc107;
    }

    .reminder-item.danger {
      border-left-color: #dc3545;
    }

    /* Notes Display Styles */
    .notes-container {
      margin-top: 2rem;
    }

    .note-card {
      background: #fff9c4;
      padding: 1.5rem;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      height: 100%;
      position: relative;
      transition: all 0.3s ease;
    }

    .note-card:hover {
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    }

    .note-content {
      font-size: 0.9rem;
      margin-bottom: 1rem;
      word-break: break-word;
    }

    .note-meta {
      font-size: 0.8rem;
      color: #666;
      border-top: 1px solid rgba(0, 0, 0, 0.1);
      padding-top: 0.5rem;
    }

    .note-reminder {
      display: inline-block;
      background: rgba(0, 0, 0, 0.05);
      padding: 0.2rem 0.5rem;
      border-radius: 4px;
      margin-top: 0.5rem;
    }

    .note-date {
      position: absolute;
      bottom: 0.5rem;
      right: 1rem;
      font-size: 0.7rem;
      color: #666;
    }

    .note-actions {
      position: absolute;
      top: 0.5rem;
      right: 0.5rem;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .note-card:hover .note-actions {
      opacity: 1;
    }

    .note-actions button {
      background: none;
      border: none;
      padding: 0.2rem;
      cursor: pointer;
      color: #666;
    }

    .note-actions button:hover {
      color: #333;
    }
  </style>
</head>

<body class="g-sidenav-show bg-gray-100">
  <?php include '../includes/sidenav.php'; ?>
  <?php include '../includes/floating_action_button.php'; ?>
  <?php include '../includes/note_notification.php'; ?>

  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <!-- Navbar -->
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <h6 class="font-weight-bolder mb-0">Dashboard</h6>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
          <div class="ms-md-auto pe-md-3 d-flex align-items-center">
            <div class="input-group">
              <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
              <input type="text" class="form-control" placeholder="Type here...">
            </div>
          </div>
          <ul class="navbar-nav justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <a href="javascript:;" class="nav-link text-body font-weight-bold px-0">
                <i class="fa fa-user me-sm-1"></i>
                <span class="d-sm-inline d-none"><?php echo htmlspecialchars($admin['name']); ?></span>
              </a>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <!-- End Navbar -->

    <div class="container-fluid py-4">
      <!-- User Greeting Card -->
      <div class="row mb-4">
        <div class="col-12">
          <div class="card bg-light">
            <div class="card-body">
              <div class="d-flex align-items-center">
                <i class="fas fa-user-tie fa-2x me-3"></i>
                <h4 class="mb-0">Welcome, <?php echo htmlspecialchars($admin['name']); ?>!</h4>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Summary Sticky Notes -->
      <div class="row">
        <div class="col-xl-3 col-sm-6 mb-xl-0 mb-4">
          <div class="card sticky-note bg-warning-subtle shadow-sm">
            <div class="card-body p-3">
              <div class="row">
                <div class="col-8">
                  <div class="numbers">
                    <p class="text-sm mb-0 text-uppercase font-weight-bold">Total Monthly Loads</p>
                    <h5 class="font-weight-bolder"><?php echo formatNumber(1250); ?></h5>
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
                    <h5 class="font-weight-bolder"><?php echo formatNumber(980); ?></h5>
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
                    <h5 class="font-weight-bolder"><?php echo formatNumber(850); ?></h5>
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
                    <h5 class="font-weight-bolder">$<?php echo number_format(45678.90, 2); ?></h5>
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

      <!-- Reminders Panel -->
      <div class="row mt-4">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h5 class="mb-0">Admin Reminders</h5>
            </div>
            <div class="card-body">
              <div class="accordion" id="remindersAccordion">
                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#yourNotes">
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

                <!-- License Renewals -->
                <div class="accordion-item">
                  <h2 class="accordion-header">
                    <?php
                      $today = date('Y-m-d');
                      $threshold = date('Y-m-d', strtotime('+30 days'));
                      $stmt = $conn->prepare("SELECT COUNT(*) FROM driver_profile WHERE license_expiration BETWEEN ? AND ?");
                      $stmt->execute([$today, $threshold]);
                      $licenseRenewalCount = $stmt->fetchColumn();
                    ?>
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#licenseRenewals">
                      <i class="fas fa-id-card me-2"></i> License Renewals
                      <span class="badge bg-danger ms-2"><?php echo $licenseRenewalCount; ?></span>
                    </button>
                  </h2>
                  <div id="licenseRenewals" class="accordion-collapse collapse" data-bs-parent="#remindersAccordion">
                    <div class="accordion-body">
                      <?php
                        $today = date('Y-m-d');
                        $threshold = date('Y-m-d', strtotime('+30 days'));
                        $stmt = $conn->prepare("SELECT full_name, license_expiration FROM driver_profile WHERE license_expiration BETWEEN ? AND ? ORDER BY license_expiration ASC");
                        $stmt->execute([$today, $threshold]);
                        $renewals = $stmt->fetchAll(PDO::FETCH_ASSOC);
                      ?>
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
                            <?php echo htmlspecialchars($renewal['full_name']); ?> -
                            <?php echo htmlspecialchars($renewal['license_expiration']); ?> -
                            <span class="text-danger fw-bold"><?php echo $days_left; ?> days left</span>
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
                © <script>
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

  <!--   Core JS Files   -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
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
      fetch('../config/get_notes.php')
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
              button.addEventListener('click', function() {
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

    // Function to delete a note
    function deleteNote(noteId) {
      fetch('../config/delete_note.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'note_id=' + noteId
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
    document.addEventListener('DOMContentLoaded', function() {
      loadDashboardNotes();
    });
  </script>
  <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>