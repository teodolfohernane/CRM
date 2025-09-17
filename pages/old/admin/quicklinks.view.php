<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'includes/functions.php';
require_once 'helper/theme.php';
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();

}


if (!has_access('quicklinks')) {
    header("Location: forbidden.view.php");
    exit();
}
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
    <title>QuickLinks</title>

    <style>
        .integration-hero {
            background: linear-gradient(135deg, rgba(255, 183, 77, 0.85) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 1rem;
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .integration-hero::before {
            content: "";
            position: absolute;
            top: -40px;
            right: -40px;
            width: 160px;
            height: 160px;
            background: #e0e7ef;
            border-radius: 50%;
            z-index: 0;
        }

        .integration-hero h2 {
            font-weight: 700;
            z-index: 1;
            position: relative;
        }

        .integration-hero p {
            color: #6c757d;
            z-index: 1;
            position: relative;
        }

        .integration-card {
            background: linear-gradient(135deg, rgba(255, 183, 77, 0.85) 0%, rgba(255, 94, 98, 0.85) 100%);
            border-radius: 1.25rem;
            box-shadow: 0 2px 16px 0 rgba(255, 94, 98, 0.10), 0 2px 8px rgba(60, 72, 100, 0.07);
            padding: 1.5rem 1rem 1rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 320px;
            position: relative;
            transition: box-shadow 0.2s;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .integration-card:hover {
            box-shadow: 0 4px 16px rgba(60, 72, 100, 0.13);
        }

        .integration-icon-bg {
            background: #fff;
            border-radius: 50%;
            width: 100px;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
            margin-top: 0.5rem;
        }

        .integration-icon-bg img {
            width: 100px;
            height: 100px;
            max-width: 100%;
            max-height: 100%;
            border-radius: 50%;
            object-fit: contain;
        }

        .integration-title {
            font-weight: 600;
            font-size: 1.1rem;
            color: #222;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4em;
        }

        .integration-title .fa-info-circle {
            color: #b0b0b0;
            font-size: 1em;
            cursor: pointer;
        }

        .integration-desc {
            color: #FFFFFFFF;
            font-size: 0.7em;
            min-height: 40px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .integration-connect-btn {
            margin-top: auto;
            width: 100%;
            background: #fff;
            color: #000000FF;
            border: none;
            border-radius: 0.75rem;
            font-weight: 600;
            padding: 0.6rem 0;
            box-shadow: 0 1px 2px rgba(60, 72, 100, 0.07);
            transition: background 0.2s, color 0.2s;
        }

        .integration-connect-btn:hover {
            background: #e0e7ef;
            color: var(--bs-primary);
        }

        .search-bar {
            max-width: 320px;
        }

        .integration-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 2rem;
        }

        @media (max-width: 575.98px) {
            .integration-hero {
                padding: 1.5rem 1rem 1rem 1rem;
            }

            .integration-hero::before {
                width: 100px;
                height: 100px;
                top: -20px;
                right: -20px;
            }

            .integration-grid {
                gap: 1rem;
            }
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">

            <div class="hero mb-4">
                <h2>Quicklinks</h2>
                <p class="mb-0">Easily access and manage your favorite tools.</p>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
                <div class="mb-2 mb-md-0">
                    <h5 class="mb-1">Quicklinks List</h5>
                    <small class="text-muted">Manage and connect your CRM with essential tools</small>
                </div>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <button class="btn btn-primary ms-2 px-4" type="button" style="white-space: nowrap;"
                        data-bs-toggle="modal" data-bs-target="#addIntegrationModal">
                        <i class="fas fa-plus"></i> New Quicklink
                    </button>
                </div>
            </div>


            <div class="integration-grid">
                <?php if (count($quicklinks) > 0): ?>
                    <?php foreach ($quicklinks as $row): ?>
                        <div class="integration-card text-center quicklink-card" data-id="<?php echo $row['id']; ?>"
                            data-name="<?php echo htmlspecialchars($row['name']); ?>"
                            data-description="<?php echo htmlspecialchars($row['description']); ?>"
                            data-link="<?php echo htmlspecialchars($row['link']); ?>"
                            data-image="<?php echo htmlspecialchars($row['image']); ?>">
                            <div class="integration-icon-bg">
                                <img src="../../uploads/quicklinks/<?php echo htmlspecialchars($row['image']); ?>"
                                    alt="<?php echo htmlspecialchars($row['name']); ?>">
                            </div>
                            <div class="integration-title mb-1">
                                <?php echo htmlspecialchars($row['name']); ?>
                                <?php if (!empty($row['description'])): ?>
                                    <i class="fa fa-info-circle" title="<?php echo htmlspecialchars($row['description']); ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div class="integration-desc mb-2">
                                <?php echo htmlspecialchars($row['description']); ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($row['link']); ?>" target="_blank"
                                class="integration-connect-btn">Visit</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div>No integrations found.</div>
                <?php endif; ?>
            </div>

            <footer class="footer pt-3 mt-5">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Hyperlinks
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>


        <?php include_once 'components/modals/add_quicklinks_modal.php'; ?>
        <?php include_once 'components/modals/edit_quicklinks_modal.php'; ?>
        <?php include_once 'components/modals/delete_quicklink_modal.php'; ?>

    </main>
    <?php include_once 'components/toast/toast.php'; ?>
    <script src="assets/js/TOAST.js"></script>
    <script>
        document.querySelectorAll('.quicklink-card').forEach(card => {
            card.addEventListener('click', function () {
                document.getElementById('editQuicklinkId').value = this.dataset.id;
                document.getElementById('editQuicklinkName').value = this.dataset.name;
                document.getElementById('editQuicklinkDescription').value = this.dataset.description;
                document.getElementById('editQuicklinkLink').value = this.dataset.link;
                document.getElementById('editQuicklinkPreview').src = '../../uploads/quicklinks/' + this.dataset.image;
                var modal = new bootstrap.Modal(document.getElementById('editQuicklinkModal'));
                modal.show();
            });
        });

    </script>
    </body>

</html>