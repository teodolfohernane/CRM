<?php
session_start();
require_once 'config/db_connect.php';

// Security: Only allow logged-in admin
if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['user_type']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: sign-in.php");
    exit();
}


$departments = $conn->query("SELECT DISTINCT department FROM tbluser WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_ASSOC);
$user_types = ['Safety', 'Dispatch', 'Accounting'];

// Fetch announcements (active and archived)
$show_archived = isset($_GET['archived']) ? 1 : 0;
$query = "SELECT a.*, a.department as department_name 
          FROM announcements a 
          WHERE a.archived = ?
          ORDER BY a.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$show_archived]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatDate($date)
{
    return date('M d, Y', strtotime($date));
}

// Error messages
$msg = $_GET['msg'] ?? '';
$error = '';
if ($msg === 'empty_fields')
    $error = "Title and Details cannot be empty or just spaces.";
if ($msg === 'title_too_long')
    $error = "Title cannot exceed 30 characters.";
if ($msg === 'details_too_long')
    $error = "Details cannot exceed 1000 characters.";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Announcement Management</title>
    <style>
        .btn-bday {
            background-color: #ec4899 !important;
            color: #fff !important;
            border: none !important;
        }

        .btn-bday:hover,
        .btn-bday:focus {
            background-color: #db2777 !important;
            color: #fff !important;
        }

        .announcement-img-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .modal-lg-custom {
            max-width: 600px;
        }

        .details-cell {
            max-width: 250px;
            white-space: pre-line;
            word-break: break-word;
        }

        .form-text {
            font-size: 0.9em;
            color: #888;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>Manage Announcements</h2>
                    <p class="mb-0">
                        Manage all announcements in your organization.
                    </p>
                </div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <div class="row mb-4">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
                            <i class="fas fa-plus me-2"></i>Add New Announcement
                        </button>
                        <a href="announcement.php" class="btn btn-info ms-2<?php if (!$show_archived) echo ' active'; ?>">
                            <i class="fas fa-bullhorn me-2"></i>Active Announcements
                        </a>
                        <a href="announcement.php?archived=1" class="btn btn-secondary ms-2<?php if ($show_archived) echo ' active'; ?>">
                            <i class="fas fa-archive me-2"></i>Archived Announcements
                        </a>
                    </div>
                    <div>
                        <a href="birthday.view.php" class="btn btn-bday">
                            <i class="fas fa-birthday-cake me-2"></i>Post A Birthday
                        </a>
                    </div>
                </div>
            </div>

            <!-- Announcements Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6><?php echo $show_archived ? 'Archived' : 'Active'; ?> Announcements</h6>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <div class="table-responsive p-0">
                                <table class="table align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Image</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Title</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Details</th>
                                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Department</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Date</th>
                                            <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($announcements)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center">
                                                    <p class="text-secondary text-xs font-weight-bold">No announcements found.</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($announcements as $a): ?>
                                                <tr>
                                                    <td>
                                                        <?php if (!empty($a['image'])): ?>
                                                            <img src="../../uploads/announcements/<?php echo htmlspecialchars($a['image']); ?>"
                                                                class="announcement-img-thumb" alt="Announcement Image">
                                                        <?php else: ?>
                                                            <img src="../../media/asset-corp.png"
                                                                class="announcement-img-thumb" alt="Default Image">
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                        <?php
                                                        $title = htmlspecialchars($a['title']);
                                                        if (mb_strlen($a['title']) > 30) {
                                                            echo '<span title="' . $title . '">' . mb_substr($title, 0, 30) . '...</span> ';
                                                            echo '<a href="#" data-bs-toggle="modal" data-bs-target="#titleModal' . $a['id'] . '">See more</a>';
                                                        ?>
                                                            <!-- Title Modal -->
                                                            <div class="modal fade" id="titleModal<?php echo $a['id']; ?>" tabindex="-1" aria-labelledby="titleModalLabel<?php echo $a['id']; ?>" aria-hidden="true">
                                                                <div class="modal-dialog">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h5 class="modal-title" id="titleModalLabel<?php echo $a['id']; ?>">Full Title</h5>
                                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                        </div>
                                                                        <div class="modal-body">
                                                                            <?php echo htmlspecialchars($a['title']); ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php
                                                        } else {
                                                            echo $title;
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="max-width:300px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                        <?php
                                                        $details = htmlspecialchars($a['details']);
                                                        if (mb_strlen($a['details']) > 80) {
                                                            $short = mb_substr($details, 0, 80) . '...';
                                                            echo '<span title="' . $details . '">' . $short . '</span><br>';
                                                            echo '<a href="#" class="read-more-link" data-bs-toggle="modal" data-bs-target="#detailsModal' . $a['id'] . '">Read more</a>';
                                                        ?>
                                                            <!-- Details Modal -->
                                                            <div class="modal fade" id="detailsModal<?php echo $a['id']; ?>" tabindex="-1" aria-labelledby="detailsModalLabel<?php echo $a['id']; ?>" aria-hidden="true">
                                                                <div class="modal-dialog">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header">
                                                                            <h5 class="modal-title" id="detailsModalLabel<?php echo $a['id']; ?>">Announcement Details</h5>
                                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                        </div>
                                                                        <div class="modal-body" style="white-space: pre-wrap; word-break: break-word;">
                                                                            <?php echo htmlspecialchars($a['details']); ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php
                                                        } else {
                                                            echo '<span style="white-space: pre-wrap; word-break: break-word;">' . htmlspecialchars($a['details']) . '</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-gradient-info">
                                                            <?php
                                                            if (!empty($a['department_name'])) {
                                                                echo htmlspecialchars($a['department_name']);
                                                            } else {
                                                                echo 'ALL';
                                                            }
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <span class="text-secondary text-xs font-weight-bold"><?php echo formatDate($a['created_at']); ?></span>
                                                    </td>
                                                    <td class="align-middle text-center">
                                                        <div class="btn-group">
                                                            <button class="btn btn-sm btn-info" title="Edit"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editAnnouncementModal<?php echo $a['id']; ?>">
                                                                <i class="fas fa-pencil-alt"></i>
                                                            </button>
                                                            <a href="process/process_announcement.php?action=delete&id=<?php echo $a['id']; ?>"
                                                                class="btn btn-sm btn-danger" title="Delete"
                                                                onclick="return confirm('Delete this announcement?');">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </a>
                                                            <?php if (!$show_archived): ?>
                                                                <a href="process/process_announcement.php?action=archive&id=<?php echo $a['id']; ?>"
                                                                    class="btn btn-sm btn-secondary" title="Archive"
                                                                    onclick="return confirm('Archive this announcement?');">
                                                                    <i class="fas fa-archive"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <a href="process/process_announcement.php?action=unarchive&id=<?php echo $a['id']; ?>"
                                                                    class="btn btn-sm btn-success" title="Restore"
                                                                    onclick="return confirm('Restore this announcement?');">
                                                                    <i class="fas fa-undo"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>

                                                <!-- Edit Announcement Modal -->
                                                <div class="modal fade" id="editAnnouncementModal<?php echo $a['id']; ?>"
                                                    tabindex="-1"
                                                    aria-labelledby="editAnnouncementModalLabel<?php echo $a['id']; ?>"
                                                    aria-hidden="true">
                                                    <div class="modal-dialog modal-lg modal-lg-custom">
                                                        <div class="modal-content">
                                                            <form action="process/process_announcement.php" method="POST"
                                                                enctype="multipart/form-data">
                                                                <input type="hidden" name="action" value="update">
                                                                <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                                                <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title"
                                                                        id="editAnnouncementModalLabel<?php echo $a['id']; ?>">
                                                                        Edit Announcement</h5>
                                                                    <button type="button" class="btn-close"
                                                                        data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Title <span class="text-muted">(max 30 chars)</span></label>
                                                                        <input type="text" name="title" class="form-control"
                                                                            value="<?php echo htmlspecialchars($a['title']); ?>"
                                                                            required maxlength="30" id="edit-title-<?php echo $a['id']; ?>">
                                                                        <div class="form-text">
                                                                            <span id="edit-title-count-<?php echo $a['id']; ?>">0</span>/30 characters
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Details <span class="text-muted">(max 1000 chars)</span></label>
                                                                        <textarea name="details" class="form-control" rows="3"
                                                                            required maxlength="1000" id="edit-details-<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['details']); ?></textarea>
                                                                        <div class="form-text">
                                                                            <span id="edit-details-count-<?php echo $a['id']; ?>">0</span>/1000 characters
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Image</label>
                                                                        <input type="file" name="image" class="form-control"
                                                                            accept="image/png, image/jpeg, image/jpg, image/gif, image/webp">
                                                                        <?php if (!empty($a['image'])): ?>
                                                                            <img src="../../uploads/announcements/<?php echo htmlspecialchars($a['image']); ?>"
                                                                                class="announcement-img-thumb mt-2"
                                                                                alt="Current Image">
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Department</label>
                                                                        <select name="department" class="form-select">
                                                                            <option value="">-- All Departments --</option>
                                                                            <?php foreach ($departments as $d): ?>
                                                                                <option
                                                                                    value="<?php echo htmlspecialchars($d['department']); ?>"
                                                                                    <?php if ($a['department_name'] == $d['department'])
                                                                                        echo 'selected'; ?>>
                                                                                    <?php echo htmlspecialchars($d['department']); ?>
                                                                                </option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>

                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary"
                                                                        data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit"
                                                                        class="btn btn-primary">Update</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Announcement Modal -->
            <div class="modal fade" id="addAnnouncementModal" tabindex="-1" aria-labelledby="addAnnouncementModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg modal-lg-custom">
                    <div class="modal-content">
                        <form action="process/process_announcement.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                            <div class="modal-header">
                                <h5 class="modal-title" id="addAnnouncementModalLabel">Add New Announcement</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Title <span class="text-muted">(max 30 chars)</span></label>
                                    <input type="text" name="title" class="form-control" required maxlength="30"
                                        id="add-title">
                                    <div class="form-text">
                                        <span id="add-title-count">0</span>/30 characters
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Details <span class="text-muted">(max 1000 chars)</span></label>
                                    <textarea name="details" class="form-control" rows="3" required maxlength="1000"
                                        id="add-details"></textarea>
                                    <div class="form-text">
                                        <span id="add-details-count">0</span>/1000 characters
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Image</label>
                                    <input type="file" name="image" class="form-control"
                                        accept="image/png, image/jpeg, image/jpg, image/gif, image/webp">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <select name="department" class="form-select">
                                        <option value="">-- All Departments --</option>
                                        <?php foreach ($departments as $d): ?>
                                            <option value="<?php echo htmlspecialchars($d['department']); ?>">
                                                <?php echo htmlspecialchars($d['department']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Add Announcement</button>
                            </div>
                        </form>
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
                                Announcement Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add Announcement Modal live count
            var titleInput = document.getElementById('add-title');
            var titleCount = document.getElementById('add-title-count');
            var detailsInput = document.getElementById('add-details');
            var detailsCount = document.getElementById('add-details-count');

            if (titleInput && titleCount) {
                titleInput.addEventListener('input', function() {
                    if (this.value.length > 30) {
                        this.value = this.value.slice(0, 30);
                    }
                    titleCount.textContent = this.value.length;
                    titleCount.style.color = this.value.length === 30 ? 'red' : '';
                });
                titleCount.textContent = titleInput.value.length;
            }
            if (detailsInput && detailsCount) {
                detailsInput.addEventListener('input', function() {
                    detailsCount.textContent = this.value.length;
                    detailsCount.style.color = this.value.length > 1000 ? 'red' : '';
                });
                detailsCount.textContent = detailsInput.value.length;
            }

            // Edit Announcement Modal live count (for all modals)
            <?php foreach ($announcements as $a): ?>
                    (function() {
                        var titleInput = document.getElementById('edit-title-<?php echo $a['id']; ?>');
                        var titleCount = document.getElementById('edit-title-count-<?php echo $a['id']; ?>');
                        var detailsInput = document.getElementById('edit-details-<?php echo $a['id']; ?>');
                        var detailsCount = document.getElementById('edit-details-count-<?php echo $a['id']; ?>');
                        if (titleInput && titleCount) {
                            titleInput.addEventListener('input', function() {
                                if (this.value.length > 30) {
                                    this.value = this.value.slice(0, 30);
                                }
                                titleCount.textContent = this.value.length;
                                titleCount.style.color = this.value.length === 30 ? 'red' : '';
                            });
                            titleCount.textContent = titleInput.value.length;
                        }
                        if (detailsInput && detailsCount) {
                            detailsInput.addEventListener('input', function() {
                                detailsCount.textContent = this.value.length;
                                detailsCount.style.color = this.value.length > 1000 ? 'red' : '';
                            });
                            detailsCount.textContent = detailsInput.value.length;
                        }
                    })();
            <?php endforeach; ?>
        });
    </script>
</body>

</html>