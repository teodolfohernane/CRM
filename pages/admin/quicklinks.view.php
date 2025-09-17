<?php
require_once 'config/session_config.php';
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

// Check user access to quicklinks-admin module
if (!has_access('quicklinks-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

// Get permissions dynamically for this module
$current_user_permissions = get_module_permissions('quicklinks-admin');

$quicklinks = [];
try {
    $stmt = $conn->query("SELECT * FROM quicklinks ORDER BY id DESC");
    $quicklinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $quicklinks = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php include 'includes/header_includes.php'; ?>
    <title>QuickLinks</title>

    <style>
        .quicklinks-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .quicklinks-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 0 0.5rem;
        }

        .quicklinks-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .add-link-btn {
            background: var(--badge-success-bg);
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .add-link-btn:hover {
            background: var(--success-color);
        }

        .add-link-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .quicklinks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .quicklink-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: box-shadow 0.2s, transform 0.2s;
            position: relative;
            min-height: 200px;
            display: flex;
            flex-direction: column;
        }

        .quicklink-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .quicklink-card.no-edit {
            cursor: default;
        }

        .quicklink-card.no-edit:hover {
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transform: none;
        }

        .quicklink-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            z-index: 10;
        }

        .quicklink-actions .btn {
            background: transparent;
            border: none;
            color: #6b7280;
            padding: 0.25rem;
            font-size: 1.1rem;
            cursor: pointer;
            transition: color 0.2s;
        }

        .quicklink-actions .btn:hover {
            color: #374151;
        }

        .quicklink-content {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex: 1;
        }

        .quicklink-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--info-color);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 600;
            flex-shrink: 0;
        }

        .quicklink-icon img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .quicklink-text {
            flex: 1;
            min-width: 0;
        }

        .quicklink-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--secondary-color);
            margin: 0 0 0.25rem 0;
            line-height: 1.3;
        }

        .quicklink-description {
            font-size: 0.9rem;
            color: #6b7280;
            margin: 0;
            line-height: 1.4;
        }

        .quicklink-visit-btn {
            background: var(--light-bg);
            color: var(--secondary-color);
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background-color 0.2s;
            width: 100%;
            margin-top: auto;
        }

        .quicklink-visit-btn:hover {
            background: #e5e7eb;
        }

        .quicklink-visit-btn:disabled {
            background: #f3f4f6;
            color: #9ca3af;
            cursor: not-allowed;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }

        .empty-state h4 {
            color: #374151;
            margin-bottom: 0.5rem;
        }

        @media (max-width: 768px) {
            .quicklinks-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .quicklinks-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .quicklink-card {
                padding: 1.25rem;
            }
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
            <div class="quicklinks-header">
                <div class="row align-items-end mb-3">
                    <div class="col-12 col-lg-auto">
                        <nav aria-label="breadcrumb" class="asset-breadcrumb">
                            <ol class="breadcrumb mb-1">
                                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                <li class="breadcrumb-item"><a href="#">System</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Quicklinks</li>
                            </ol>
                        </nav>
                    </div>
                    <div class="col-12">
                        <h2 class="page-title">Quicklinks</h2>
                    </div>
                </div>
                <?php if ($current_user_permissions['update']): ?>
                    <button class="add-link-btn" data-bs-toggle="modal" data-bs-target="#addIntegrationModal">
                        <i class="fas fa-plus"></i> Add Link
                    </button>
                <?php else: ?>
                    <button class="add-link-btn" disabled title="No Permission to Add Quicklinks">
                        <i class="fas fa-lock"></i> Add Link
                    </button>
                <?php endif; ?>
            </div>

            <div class="quicklinks-grid">
                <?php if (count($quicklinks) > 0): ?>
                    <?php foreach ($quicklinks as $row): ?>
                        <div class="quicklink-card <?php echo !$current_user_permissions['update'] ? 'no-edit' : ''; ?>"
                            data-id="<?php echo $row['id']; ?>"
                            data-name="<?php echo htmlspecialchars($row['name']); ?>"
                            data-description="<?php echo htmlspecialchars($row['description']); ?>"
                            data-link="<?php echo htmlspecialchars($row['link']); ?>"
                            data-image="<?php echo htmlspecialchars($row['image']); ?>"
                            <?php if ($current_user_permissions['update']): ?>
                            style="cursor: pointer;"
                            title="Click to edit"
                            <?php else: ?>
                            style="cursor: default;"
                            title="View only - No edit permission"
                            <?php endif; ?>>

                            <!-- Action buttons for users with update permission -->
                            <?php if ($current_user_permissions['update']): ?>
                                <div class="quicklink-actions">
                                    <button class="btn edit-quicklink-btn"
                                        title="Edit Quicklink"
                                        data-id="<?php echo $row['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                        data-description="<?php echo htmlspecialchars($row['description']); ?>"
                                        data-link="<?php echo htmlspecialchars($row['link']); ?>"
                                        data-image="<?php echo htmlspecialchars($row['image']); ?>">
                                    </button>
                                </div>
                            <?php endif; ?>

                            <div class="quicklink-content">
                                <div class="quicklink-icon">
                                    <?php if (!empty($row['image']) && file_exists('../../uploads/quicklinks/' . $row['image'])): ?>
                                        <img src="../../uploads/quicklinks/<?php echo htmlspecialchars($row['image']); ?>"
                                            alt="<?php echo htmlspecialchars($row['name']); ?>">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="quicklink-text">
                                    <h3 class="quicklink-title"><?php echo htmlspecialchars($row['name']); ?></h3>
                                    <p class="quicklink-description"><?php echo htmlspecialchars($row['description'] ?: $row['name']); ?></p>
                                </div>
                            </div>

                            <!-- Visit button - available for all users with view permission -->
                            <?php if ($current_user_permissions['view']): ?>
                                <button class="quicklink-visit-btn" 
                                    data-link="<?php echo htmlspecialchars($row['link']); ?>"
                                    data-name="<?php echo htmlspecialchars($row['name']); ?>">
                                    Visit
                                </button>
                            <?php else: ?>
                                <button class="quicklink-visit-btn" disabled
                                    title="No Permission to Access Link">
                                    <i class="fas fa-lock"></i> Restricted
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-link"></i>
                        <h4>No Quicklinks Found</h4>
                        <p>No quicklinks have been created yet.</p>
                        <?php if ($current_user_permissions['update']): ?>
                            <button class="add-link-btn" data-bs-toggle="modal" data-bs-target="#addIntegrationModal">
                                <i class="fas fa-plus"></i> Create Your First Quicklink
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Visit Confirmation Modal -->
        <div class="modal fade" id="visitConfirmationModal" tabindex="-1" aria-labelledby="visitConfirmationModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="visitConfirmationModalLabel">
                            <i class="fas fa-external-link-alt me-2"></i>Visit External Link
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <i class="fas fa-external-link-alt fa-3x text-primary mb-3"></i>
                            <h6>You're about to visit an external link</h6>
                        </div>
                        <div class="alert alert-info">
                            <strong>Link:</strong> <span id="confirmationLinkName"></span><br>
                            <strong>URL:</strong> <span id="confirmationLinkUrl" class="text-break"></span>
                        </div>
                        <p class="text-muted small">
                            <i class="fas fa-info-circle me-1"></i>
                            This link will open in a new tab. Make sure you trust this destination before proceeding.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                        <a id="confirmVisitBtn" href="#" target="_blank" class="btn btn-primary">
                            <i class="fas fa-external-link-alt me-1"></i>Visit Link
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Include modals only if user has update permission -->
        <?php if ($current_user_permissions['update']): ?>
            <?php include_once 'components/modals/add_quicklinks_modal.php'; ?>
            <?php include_once 'components/modals/edit_quicklinks_modal.php'; ?>
            <?php include_once 'components/modals/delete_quicklink_modal.php'; ?>
        <?php endif; ?>

        <!-- View Modal for users with view permission only -->
        <?php if ($current_user_permissions['view'] && !$current_user_permissions['update']): ?>
            <div class="modal fade" id="viewQuicklinkModal" tabindex="-1" aria-labelledby="viewQuicklinkModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="viewQuicklinkModalLabel">View Quicklink</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-4 text-center">
                                    <img id="viewQuicklinkImage" src="" alt="Quicklink Image" class="img-fluid rounded mb-3" style="max-height: 120px;">
                                </div>
                                <div class="col-md-8">
                                    <h6>Name</h6>
                                    <p id="viewQuicklinkName" class="mb-3"></p>

                                    <h6>Description</h6>
                                    <p id="viewQuicklinkDescription" class="mb-3"></p>

                                    <h6>Link</h6>
                                    <p id="viewQuicklinkLink" class="mb-3"></p>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button id="viewQuicklinkVisitBtn" class="btn btn-primary" data-link="" data-name="">
                                <i class="fas fa-external-link-alt"></i> Visit Link
                            </button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </main>
    <?php include_once 'components/toast/toast.php'; ?>
    <script src="assets/js/TOAST.js"></script>
    <script>
        // Pass PHP permissions to JavaScript
        const currentUserPermissions = <?php echo json_encode($current_user_permissions); ?>;

        // Visit confirmation functionality
        function showVisitConfirmation(link, name) {
            document.getElementById('confirmationLinkName').textContent = name;
            document.getElementById('confirmationLinkUrl').textContent = link;
            document.getElementById('confirmVisitBtn').href = link;
            
            const modal = new bootstrap.Modal(document.getElementById('visitConfirmationModal'));
            modal.show();
        }

        // Only load update functionality if user has update permission
        <?php if ($current_user_permissions['update']): ?>
            document.querySelectorAll('.quicklink-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    // Don't trigger if clicking on action buttons or visit button
                    if (e.target.closest('.quicklink-actions') || e.target.closest('.quicklink-visit-btn')) {
                        return;
                    }

                    if (!currentUserPermissions.update) {
                        alert('You do not have permission to edit quicklinks.');
                        return;
                    }

                    document.getElementById('editQuicklinkId').value = this.dataset.id;
                    document.getElementById('editQuicklinkName').value = this.dataset.name;
                    document.getElementById('editQuicklinkDescription').value = this.dataset.description;
                    document.getElementById('editQuicklinkLink').value = this.dataset.link;
                    document.getElementById('editQuicklinkPreview').src = '../../uploads/quicklinks/' + this.dataset.image;
                    var modal = new bootstrap.Modal(document.getElementById('editQuicklinkModal'));
                    modal.show();
                });
            });

            // Edit button click handlers
            document.querySelectorAll('.edit-quicklink-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();

                    if (!currentUserPermissions.update) {
                        alert('You do not have permission to edit quicklinks.');
                        return;
                    }

                    document.getElementById('editQuicklinkId').value = this.dataset.id;
                    document.getElementById('editQuicklinkName').value = this.dataset.name;
                    document.getElementById('editQuicklinkDescription').value = this.dataset.description;
                    document.getElementById('editQuicklinkLink').value = this.dataset.link;
                    document.getElementById('editQuicklinkPreview').src = '../../uploads/quicklinks/' + this.dataset.image;
                    var modal = new bootstrap.Modal(document.getElementById('editQuicklinkModal'));
                    modal.show();
                });
            });

            // Delete button click handlers
            document.querySelectorAll('.delete-quicklink-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();

                    if (!currentUserPermissions.update) {
                        alert('You do not have permission to delete quicklinks.');
                        return;
                    }

                    document.getElementById('deleteQuicklinkId').value = this.dataset.id;
                    document.getElementById('deleteQuicklinkName').textContent = this.dataset.name;
                    var modal = new bootstrap.Modal(document.getElementById('deleteQuicklinkModal'));
                    modal.show();
                });
            });
        <?php endif; ?>

        // Visit button click handlers for all users with view permission
        <?php if ($current_user_permissions['view']): ?>
            document.querySelectorAll('.quicklink-visit-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    
                    const link = this.dataset.link;
                    const name = this.dataset.name;
                    
                    if (link) {
                        showVisitConfirmation(link, name);
                    }
                });
            });
        <?php endif; ?>

        // View functionality for users with view permission only
        <?php if ($current_user_permissions['view'] && !$current_user_permissions['update']): ?>
            document.querySelectorAll('.quicklink-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    // Don't trigger if clicking on the visit button
                    if (e.target.closest('.quicklink-visit-btn')) {
                        return;
                    }

                    document.getElementById('viewQuicklinkName').textContent = this.dataset.name;
                    document.getElementById('viewQuicklinkDescription').textContent = this.dataset.description;
                    document.getElementById('viewQuicklinkLink').textContent = this.dataset.link;
                    document.getElementById('viewQuicklinkImage').src = '../../uploads/quicklinks/' + this.dataset.image;
                    
                    // Set up the visit button in view modal
                    const viewVisitBtn = document.getElementById('viewQuicklinkVisitBtn');
                    viewVisitBtn.dataset.link = this.dataset.link;
                    viewVisitBtn.dataset.name = this.dataset.name;

                    var modal = new bootstrap.Modal(document.getElementById('viewQuicklinkModal'));
                    modal.show();
                });
            });

            // Visit button in view modal
            document.getElementById('viewQuicklinkVisitBtn').addEventListener('click', function() {
                const link = this.dataset.link;
                const name = this.dataset.name;
                
                if (link) {
                    // Close the view modal first
                    const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewQuicklinkModal'));
                    viewModal.hide();
                    
                    // Show confirmation modal
                    showVisitConfirmation(link, name);
                }
            });
        <?php endif; ?>
    </script>
    </body>

</html>