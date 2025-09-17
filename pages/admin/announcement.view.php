<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('announcement-admin')) {
    header("Location: forbidden.view.php");
    exit();
}


$current_user_permissions = get_module_permissions('announcement-admin');

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];


$departments = $conn->query("SELECT DISTINCT department FROM tbluser WHERE department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_ASSOC);
$user_types = ['Safety', 'Dispatch', 'Accounting', 'Driver', 'Admin'];

// Fetch announcements (active and archived)
$show_archived = isset($_GET['archived']) ? 1 : 0;
$query = "SELECT a.*, a.department as department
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
function e($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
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
    <?php include 'includes/header_includes.php'; ?>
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

        /* Disabled button styles */
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed !important;
        }

        .btn-secondary:disabled {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row align-items-end mb-3">
                <div class="col-12 col-lg-auto">
                    <nav aria-label="breadcrumb" class="asset-breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">Announcements</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Announcements</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-12">
                    <h2 class="page-title">Announcements</h2>
                </div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <div class="row mb-4">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <div>
                        <!-- Add New Announcement Button - requires create permission -->
                        <?php if ($current_user_permissions['create']): ?>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
                                <i class="fas fa-plus me-2"></i>Add New Announcement
                            </button>
                        <?php else: ?>
                            <button class="btn btn-secondary" disabled title="No Permission to Create"
                                style="cursor: not-allowed;">
                                <i class="fas fa-lock me-2"></i>Add New Announcement
                            </button>
                        <?php endif; ?>

                        <a href="announcement.view.php" class="btn btn-info ms-2<?php if (!$show_archived)
                            echo ' active'; ?>">
                            <i class="fas fa-bullhorn me-2"></i>Active Announcements
                        </a>
                        <a href="announcement.view.php?archived=1" class="btn btn-secondary ms-2<?php if ($show_archived)
                            echo ' active'; ?>">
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
                        <div class="table-responsive p-0">
                            <table class="table align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Image</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Title</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Details</th>
                                        <th
                                            class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                            Department</th>
                                        <th
                                            class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Date</th>
                                        <th
                                            class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                            Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($announcements)): ?>
                                        <tr id="noUserRow">
                                            <td colspan="6" class="text-center">
                                                <div class="no-users py-4">
                                                    <i class="fas fa-bullhorn fa-2x mb-2"></i>
                                                    <h4>No Announcements Found</h4>
                                                    <p>There are currently no announcements in the system.</p>
                                                </div>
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
                                                        <img src="../../media/asset-corp.png" class="announcement-img-thumb"
                                                            alt="Default Image">
                                                    <?php endif; ?>
                                                </td>
                                                <td
                                                    style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php
                                                    $title = htmlspecialchars($a['title']);
                                                    if (mb_strlen($a['title']) > 30) {
                                                        echo '<span title="' . $title . '">' . mb_substr($title, 0, 30) . '...</span> ';
                                                        echo '<a href="#" data-bs-toggle="modal" data-bs-target="#titleModal' . $a['id'] . '">See more</a>';
                                                        ?>
                                                        <!-- Title Modal -->
                                                        <div class="modal fade" id="titleModal<?php echo $a['id']; ?>" tabindex="-1"
                                                            aria-labelledby="titleModalLabel<?php echo $a['id']; ?>"
                                                            aria-hidden="true">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title"
                                                                            id="titleModalLabel<?php echo $a['id']; ?>">Full
                                                                            Title</h5>
                                                                        <button type="button" class="btn-close"
                                                                            data-bs-dismiss="modal" aria-label="Close"></button>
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
                                                <td
                                                    style="max-width:300px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php
                                                    $details = htmlspecialchars($a['details']);
                                                    if (mb_strlen($a['details']) > 80) {
                                                        $short = mb_substr($details, 0, 80) . '...';
                                                        echo '<span title="' . $details . '">' . $short . '</span><br>';
                                                        echo '<a href="#" class="read-more-link" data-bs-toggle="modal" data-bs-target="#detailsModal' . $a['id'] . '">Read more</a>';
                                                    } else {
                                                        echo '<span style="white-space: pre-wrap; word-break: break-word;">' . htmlspecialchars($a['details']) . '</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <span class="text-xs font-weight-bold">
                                                        <?php echo $a['department'] ? ucwords($a['department']) : 'N/A'; ?>
                                                    </span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <span
                                                        class="text-secondary text-xs font-weight-bold"><?php echo formatDate($a['created_at']); ?></span>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="btn-group">
                                                        <!-- View Button - requires view permission -->
                                                        <?php if ($current_user_permissions['view']): ?>
                                                            <a href="announcement_view.php?id=<?php echo $a['id']; ?>"
                                                                class="btn btn-sm btn-primary" title="View">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                style="cursor: not-allowed;">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <!-- Edit Button - requires update permission -->
                                                        <?php if ($current_user_permissions['update']): ?>
                                                            <button class="btn btn-sm btn-info" title="Edit" data-bs-toggle="modal"
                                                                data-bs-target="#editAnnouncementModal<?php echo $a['id']; ?>">
                                                                <i class="fas fa-pencil-alt"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                style="cursor: not-allowed;">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        <?php endif; ?>

                                                        <button class="btn btn-sm btn-danger" title="Delete"
                                                            data-bs-toggle="modal" data-bs-target="#deleteAnnouncementModal"
                                                            data-id="<?php echo $a['id']; ?>">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                        <?php if (!$show_archived): ?>
                                                            <!-- Archive Button - requires update permission -->
                                                            <?php if ($current_user_permissions['update']): ?>
                                                                <button class="btn btn-sm btn-secondary" title="Archive"
                                                                    data-bs-toggle="modal" data-bs-target="#archiveAnnouncementModal"
                                                                    data-id="<?php echo $a['id']; ?>">
                                                                    <i class="fas fa-archive"></i>
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                    style="cursor: not-allowed;">
                                                                    <i class="fas fa-lock"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <!-- Restore Button - requires update permission -->
                                                            <?php if ($current_user_permissions['update']): ?>
                                                                <button class="btn btn-sm btn-success" title="Restore"
                                                                    data-bs-toggle="modal" data-bs-target="#restoreAnnouncementModal"
                                                                    data-id="<?php echo $a['id']; ?>">
                                                                    <i class="fas fa-undo"></i>
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-secondary" title="No Access" disabled
                                                                    style="cursor: not-allowed;">
                                                                    <i class="fas fa-lock"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Render all "Read More" Details Modals OUTSIDE the table -->
            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $a): ?>
                    <?php if (mb_strlen($a['details']) > 80): ?>
                        <div class="modal fade" id="detailsModal<?php echo $a['id']; ?>" tabindex="-1"
                            aria-labelledby="detailsModalLabel<?php echo $a['id']; ?>" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="detailsModalLabel<?php echo $a['id']; ?>">
                                            Full Details
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body" style="white-space: pre-wrap; word-break: break-word;">
                                        <?php echo htmlspecialchars($a['details']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Render all Edit Announcement Modals OUTSIDE the table -->
            <?php if (!empty($announcements) && $current_user_permissions['update']): ?>
                <?php foreach ($announcements as $a): ?>
                    <div class="modal fade" id="editAnnouncementModal<?php echo $a['id']; ?>" tabindex="-1"
                        aria-labelledby="editAnnouncementModalLabel<?php echo $a['id']; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-lg-custom modal-dialog-centered">
                            <div class="modal-content">
                                <form action="process/process_announcement.php" method="POST" enctype="multipart/form-data"
                                    class="edit-announcement-form" data-announcement-id="<?php echo $a['id']; ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                                    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="editAnnouncementModalLabel<?php echo $a['id']; ?>">Edit
                                            Announcement</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Title <span class="text-muted">(max 30
                                                    chars)</span></label>
                                            <input type="text" name="title" class="form-control edit-title" required
                                                maxlength="30" id="edit-title-<?php echo $a['id']; ?>"
                                                value="<?php echo htmlspecialchars($a['title']); ?>">
                                            <div class="form-text">
                                                <span
                                                    id="edit-title-count-<?php echo $a['id']; ?>"><?php echo mb_strlen($a['title']); ?></span>/30
                                                characters
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Details <span class="text-muted">(max 1000
                                                    chars)</span></label>
                                            <textarea name="details" class="form-control edit-details" rows="3" required
                                                maxlength="1000"
                                                id="edit-details-<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['details']); ?></textarea>
                                            <div class="form-text">
                                                <span
                                                    id="edit-details-count-<?php echo $a['id']; ?>"><?php echo mb_strlen($a['details']); ?></span>/1000
                                                characters
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Image</label>
                                            <?php if (!empty($a['image'])): ?>
                                                <div class="mb-2">
                                                    <img src="../../uploads/announcements/<?php echo htmlspecialchars($a['image']); ?>"
                                                        class="announcement-img-thumb" alt="Current Image">
                                                </div>
                                            <?php endif; ?>
                                            <input type="file" name="image" class="form-control"
                                                accept="image/png, image/jpeg, image/jpg, image/gif, image/webp">
                                            <div class="form-text">Leave blank to keep current image.</div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Department</label>
                                            <select name="department" class="form-select">
                                                <option value="">-- All Departments --</option>
                                                <option value="safety" <?php if ($a['department'] == 'safety')
                                                    echo 'selected'; ?>>Safety</option>
                                                <option value="dispatch" <?php if ($a['department'] == 'dispatch')
                                                    echo 'selected'; ?>>Dispatch</option>
                                                <option value="accounting" <?php if ($a['department'] == 'accounting')
                                                    echo 'selected'; ?>>Accounting</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">User Role</label>
                                            <select name="user_type" class="form-select">
                                                <option value="">-- All Roles --</option>
                                                <option value="safety" <?php if (!empty($a['user_type']) && $a['user_type'] == 'safety')
                                                    echo 'selected'; ?>>Safety</option>
                                                <option value="dispatch" <?php if (!empty($a['user_type']) && $a['user_type'] == 'dispatch')
                                                    echo 'selected'; ?>>Dispatch</option>
                                                <option value="accounting" <?php if (!empty($a['user_type']) && $a['user_type'] == 'accounting')
                                                    echo 'selected'; ?>>Accounting</option>
                                                <option value="driver" <?php if (!empty($a['user_type']) && $a['user_type'] == 'driver')
                                                    echo 'selected'; ?>>Driver</option>
                                                <option value="admin" <?php if (!empty($a['user_type']) && $a['user_type'] == 'admin')
                                                    echo 'selected'; ?>>Admin</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Update Announcement</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Add Announcement Modal - only include if user has create permission -->
            <?php if ($current_user_permissions['create']): ?>
                <?php include_once 'components/modals/add_announcement_modal.php'; ?>
            <?php endif; ?>

            <!-- Other modals - only include if user has required permissions -->
            <?php if ($current_user_permissions['delete']): ?>
                <?php include_once 'components/modals/delete_announcement_modal.php'; ?>
            <?php endif; ?>

            <?php if ($current_user_permissions['update']): ?>
                <?php include_once 'components/modals/archive_announcement_modal.php'; ?>
                <?php include_once 'components/modals/restore_announcement_modal.php'; ?>
            <?php endif; ?>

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

    <?php include_once 'components/toast/toast.php'; ?>
    <script src="assets/js/TOAST.js"></script>

    <script>
        // Pass PHP permissions to JavaScript
        const currentUserPermissions = <?php echo json_encode($current_user_permissions); ?>;

        // Live character count and AJAX for edit modals
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.edit-announcement-form').forEach(function (form) {
                const id = form.getAttribute('data-announcement-id');
                const titleInput = document.getElementById('edit-title-' + id);
                const titleCount = document.getElementById('edit-title-count-' + id);
                const detailsInput = document.getElementById('edit-details-' + id);
                const detailsCount = document.getElementById('edit-details-count-' + id);

                if (titleInput && titleCount) {
                    titleInput.addEventListener('input', function () {
                        if (this.value.length > 30) this.value = this.value.slice(0, 30);
                        titleCount.textContent = this.value.length;
                        titleCount.style.color = this.value.length === 30 ? 'red' : '';
                    });
                }
                if (detailsInput && detailsCount) {
                    detailsInput.addEventListener('input', function () {
                        if (this.value.length > 1000) this.value = this.value.slice(0, 1000);
                        detailsCount.textContent = this.value.length;
                        detailsCount.style.color = this.value.length === 1000 ? 'red' : '';
                    });
                }

                // AJAX submit for edit
                form.addEventListener('submit', function (e) {
                    e.preventDefault();

                    // Check permission before submitting
                    if (!currentUserPermissions.update) {
                        showToast("You do not have permission to update announcements.", "error");
                        return;
                    }

                    const formData = new FormData(form);
                    fetch(form.getAttribute('action'), {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(async r => {
                            let data;
                            try {
                                data = await r.json();
                            } catch (err) {
                                const text = await r.text();
                                showToast("Server error: " + text, "error");
                                return;
                            }
                            if (data.success) {
                                const modal = bootstrap.Modal.getInstance(document.getElementById('editAnnouncementModal' + id));
                                if (modal) modal.hide();
                                showToast(data.message || "Announcement updated!");
                                setTimeout(() => { location.reload(); }, 1500);
                            } else {
                                showToast(data.message || "Failed to update announcement.", "error");
                            }
                        })
                        .catch(() => {
                            showToast("Something went wrong.", "error");
                        });
                });
            });

            let announcementIdToAct = null;

            document.querySelectorAll('[data-bs-target="#deleteAnnouncementModal"]').forEach(btn => {
                btn.addEventListener('click', function () {
                    announcementIdToAct = this.getAttribute('data-id');
                });
            });
            // Archive
            document.querySelectorAll('[data-bs-target="#archiveAnnouncementModal"]').forEach(btn => {
                btn.addEventListener('click', function () {
                    announcementIdToAct = this.getAttribute('data-id');
                });
            });
            // Restore
            document.querySelectorAll('[data-bs-target="#restoreAnnouncementModal"]').forEach(btn => {
                btn.addEventListener('click', function () {
                    announcementIdToAct = this.getAttribute('data-id');
                });
            });

            // Confirm Delete
            const deleteBtn = document.getElementById('confirmDeleteAnnouncementBtn');
            if (deleteBtn) {
                deleteBtn.addEventListener('click', function () {
                    if (!currentUserPermissions.delete) {
                        showToast("You do not have permission to delete announcements.", "error");
                        return;
                    }

                    if (!announcementIdToAct) return;
                    fetch('process/process_announcement.php?action=delete&id=' + announcementIdToAct, {
                        method: 'GET',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(async r => {
                            let data;
                            try { data = await r.json(); } catch { data = { success: false }; }
                            if (data.success) {
                                showToast(data.message || "Announcement deleted!");
                                setTimeout(() => { location.reload(); }, 1200);
                            } else {
                                showToast(data.message || "Failed to delete announcement.", "error");
                            }
                        });
                    const modal = document.getElementById('deleteAnnouncementModal');
                    if (modal) {
                        bootstrap.Modal.getInstance(modal).hide();
                    }
                });
            }

            // Confirm Archive
            const archiveBtn = document.getElementById('confirmArchiveAnnouncementBtn');
            if (archiveBtn) {
                archiveBtn.addEventListener('click', function () {
                    if (!currentUserPermissions.update) {
                        showToast("You do not have permission to archive announcements.", "error");
                        return;
                    }

                    if (!announcementIdToAct) return;
                    fetch('process/process_announcement.php?action=archive&id=' + announcementIdToAct, {
                        method: 'GET',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(async r => {
                            let data;
                            try { data = await r.json(); } catch { data = { success: false }; }
                            if (data.success) {
                                showToast(data.message || "Announcement archived!");
                                setTimeout(() => { location.reload(); }, 1200);
                            } else {
                                showToast(data.message || "Failed to archive announcement.", "error");
                            }
                        });
                    const modal = document.getElementById('archiveAnnouncementModal');
                    if (modal) {
                        bootstrap.Modal.getInstance(modal).hide();
                    }
                });
            }

            // Confirm Restore
            const restoreBtn = document.getElementById('confirmRestoreAnnouncementBtn');
            if (restoreBtn) {
                restoreBtn.addEventListener('click', function () {
                    if (!currentUserPermissions.update) {
                        showToast("You do not have permission to restore announcements.", "error");
                        return;
                    }

                    if (!announcementIdToAct) return;
                    fetch('process/process_announcement.php?action=unarchive&id=' + announcementIdToAct, {
                        method: 'GET',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                        .then(async r => {
                            let data;
                            try { data = await r.json(); } catch { data = { success: false }; }
                            if (data.success) {
                                showToast(data.message || "Announcement restored!");
                                setTimeout(() => { location.reload(); }, 1200);
                            } else {
                                showToast(data.message || "Failed to restore announcement.", "error");
                            }
                        });
                    const modal = document.getElementById('restoreAnnouncementModal');
                    if (modal) {
                        bootstrap.Modal.getInstance(modal).hide();
                    }
                });
            }
        });
    </script>
    </body>

</html>