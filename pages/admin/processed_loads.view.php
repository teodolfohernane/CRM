<?php

session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_module_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}
if (!has_access('accounting-admin')) {
    header("Location: forbidden.view.php");
    exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

// Fetch processed loads with related information
try {
    $stmt = $conn->prepare("
        SELECT l.*, 
               u.name as driver_name,
               u.profile_photo as driver_profile_photo,
               a.name as processed_by_name,
               ac.name as confirmed_by_name
        FROM tblloads l
        LEFT JOIN tbluser u ON l.driver_id = u.id
        LEFT JOIN tbladmin a ON l.processed_by = a.id
        LEFT JOIN tbladmin ac ON l.confirmed_by = ac.id
        WHERE l.status = 'processed'
        ORDER BY l.processed_date DESC, l.created_at DESC
    ");
    $stmt->execute();
    $processed_loads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $processed_loads = [];
    $error_message = "Error fetching processed loads: " . $e->getMessage();
} catch (Exception $e) {
    $processed_loads = [];
    $error_message = "Error fetching processed loads: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Processed Loads</title>

    <?php include 'includes/header_includes.php'; ?>

</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row">
                <div class="col-12">
                    <div class="hero">
                        <div class="row align-items-center">
                            <div class="col-lg-8">
                                <h2 class="mb-2">Processed Loads</h2>
                                <p class="mb-0 opacity-8">
                                    View all processed loads. These loads have been confirmed and successfully processed
                                    through the system.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Processed</p>
                                        <h5 class="font-weight-bolder mb-0 text-success">
                                            <?= count($processed_loads) ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                        <i class="fas fa-check-circle text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Today</p>
                                        <h5 class="font-weight-bolder mb-0 text-info">
                                            <?php
                                            $today_processed = array_filter($processed_loads, function ($load) {
                                                return date('Y-m-d', strtotime($load['processed_date'])) === date('Y-m-d');
                                            });
                                            echo count($today_processed);
                                            ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                        <i class="fas fa-calendar-day text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">This Week</p>
                                        <h5 class="font-weight-bolder mb-0 text-warning">
                                            <?php
                                            $week_start = date('Y-m-d', strtotime('monday this week'));
                                            $week_processed = array_filter($processed_loads, function ($load) use ($week_start) {
                                                return date('Y-m-d', strtotime($load['processed_date'])) >= $week_start;
                                            });
                                            echo count($week_processed);
                                            ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                                        <i class="fas fa-calendar-week text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-8">
                                    <div class="numbers">
                                        <p class="text-sm mb-0 text-capitalize font-weight-bold">Total Revenue</p>
                                        <h5 class="font-weight-bolder mb-0 text-primary">
                                            $<?php
                                            $total_revenue = array_sum(array_column($processed_loads, 'rate_amount'));
                                            echo number_format($total_revenue, 2);
                                            ?>
                                        </h5>
                                    </div>
                                </div>
                                <div class="col-4 text-end">
                                    <div
                                        class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                        <i class="fas fa-dollar-sign text-lg opacity-10" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="card mb-4 p-3">
                <div class="row align-items-center">
                    <div class="col-md-6 col-12 mb-2 mb-md-0">
                        <label for="loadSearch" class="form-label">Search</label>
                        <input type="text" id="loadSearch" class="form-control"
                            placeholder="Search loads by number, company, driver, origin, destination...">
                    </div>
                </div>
            </div>

            <!-- Processed Loads Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <div class="d-flex align-items-center">
                                <div class="bg-success rounded-circle p-2 me-3">
                                    <i class="fas fa-check-double text-white"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0 text-success fw-bold">All Processed Loads</h6>
                                    <small class="text-muted">Complete history of processed transportation loads</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-body px-0 pt-0 pb-2">
                            <?php if (isset($error_message)): ?>
                                <div class="alert alert-danger mx-4">
                                    <?= htmlspecialchars($error_message) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($processed_loads)): ?>
                                <div class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center text-muted">
                                        <i class="fas fa-truck mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                                        <h4 class="mb-2">No Processed Loads</h4>
                                        <p class="mb-0">No loads have been processed yet.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive p-0">
                                    <table class="table align-items-center mb-0" id="processedLoadsTable">
                                        <thead>
                                            <tr>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Load Details</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Route</th>
                                                <th
                                                    class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Driver</th>
                                                <th
                                                    class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Financial</th>
                                                <th
                                                    class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                                    Processing Info</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Table content will be populated by JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <nav>
                <ul class="pagination justify-content-start" id="tablePagination"></ul>
            </nav>

            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script>
                                Processed Loads Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/fuse.js@6.6.2"></script>
    <script>
        // Pagination and search functionality
        let currentPage = 1;
        const pageSize = 10;
        let allLoads = <?php echo json_encode($processed_loads); ?>;
        let filteredLoads = allLoads;

        function paginate(array, page_size, page_number) {
            return array.slice((page_number - 1) * page_size, page_number * page_size);
        }

        function renderLoadsTable(loads) {
            const tbody = document.querySelector('#processedLoadsTable tbody');
            if (!loads.length) {
                tbody.innerHTML = `<tr>
                    <td colspan="5" class="text-center">
                        <div class="no-loads py-4">
                            <i class="fas fa-truck fa-2x mb-2"></i>
                            <h4>No Loads Found</h4>
                            <p>No processed loads match your search criteria.</p>
                        </div>
                    </td>
                </tr>`;
                document.getElementById('tablePagination').innerHTML = '';
                return;
            }

            tbody.innerHTML = loads.map(load => `
                <tr>
                    <td>
                        <div class="d-flex px-2 py-1">
                            <div class="d-flex flex-column justify-content-center">
                                <h6 class="mb-0 text-sm">
                                    <span class="badge bg-success me-2">
                                        <i class="fas fa-hashtag"></i>
                                    </span>
                                    ${htmlspecialchars(load.load_number || '')}
                                </h6>
                                <p class="text-xs text-secondary mb-0">
                                    <i class="fas fa-building me-1"></i>
                                    ${htmlspecialchars(load.company || '')}
                                </p>
                                ${load.work_order_number ? `<p class="text-xs text-secondary mb-0">
                                    <i class="fas fa-file-alt me-1"></i>
                                    WO: ${htmlspecialchars(load.work_order_number)}
                                </p>` : ''}
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="route-info">
                            <div class="d-flex align-items-center mb-1">
                                <i class="fas fa-map-marker-alt text-success me-2"></i>
                                <span class="text-xs fw-bold text-success">
                                    ${htmlspecialchars(load.origin || '')}
                                </span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                <span class="text-xs fw-bold text-danger">
                                    ${htmlspecialchars(load.destination || '')}
                                </span>
                            </div>
                            ${load.loaded_miles ? `<p class="text-xs text-secondary mb-0 mt-1">
                                <i class="fas fa-road me-1"></i>
                                ${parseFloat(load.loaded_miles).toLocaleString(undefined, { minimumFractionDigits: 1, maximumFractionDigits: 1 })} miles
                            </p>` : ''}
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="me-2" style="width: 30px; height: 30px;">
                                <img src="${load.driver_profile_photo ? '../../upload/profile_photos/' + load.driver_profile_photo : '../../media/assetlogo.jpg'}" 
                                     alt="${htmlspecialchars(load.driver_name || 'Driver')}" 
                                     class="rounded-circle" 
                                     style="width: 30px; height: 30px; object-fit: cover;"
                                     onerror="this.src='../../media/asset-corp.png'">
                            </div>
                            <div>
                                <p class="text-xs font-weight-bold mb-0">
                                    ${htmlspecialchars(load.driver_name || 'N/A')}
                                </p>
                                ${load.truck_number ? `<p class="text-xs text-secondary mb-0">
                                    <i class="fas fa-truck me-1"></i>
                                    ${htmlspecialchars(load.truck_number)}
                                </p>` : ''}
                            </div>
                        </div>
                    </td>
                    <td class="align-middle text-center text-sm">
                        ${load.rate_amount ? `<span class="badge bg-gradient-success">
                            $${parseFloat(load.rate_amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </span>` : ''}
                        ${load.rate_per_mile ? `<p class="text-xs text-secondary mb-0 mt-1">
                            $${parseFloat(load.rate_per_mile).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}/mile
                        </p>` : ''}
                    </td>
                    <td class="align-middle text-center">
                        <div class="d-flex flex-column align-items-center">
                            <span class="badge bg-gradient-success mb-1">
                                <i class="fas fa-check-double me-1"></i>
                                Processed
                            </span>
                            <p class="text-xs text-secondary mb-0">
                                ${load.processed_date ? new Date(load.processed_date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) : ''}
                            </p>
                            <p class="text-xs text-secondary mb-0">
                                by ${htmlspecialchars(load.processed_by_name || 'Unknown')}
                            </p>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function renderPagination(totalItems, pageSize, currentPage, onPageChange) {
            const totalPages = Math.ceil(totalItems / pageSize);
            const pagination = document.getElementById('tablePagination');
            let html = '';

            html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
                <a class="page-link custom-page-link arrow" href="#" tabindex="-1" onclick="changePage(${currentPage - 1});return false;">
                    &#8249;
                </a>
            </li>`;

            let start = 1;
            let end = totalPages;
            if (totalPages > 5) {
                if (currentPage <= 3) {
                    start = 1;
                    end = 5;
                } else if (currentPage >= totalPages - 2) {
                    start = totalPages - 4;
                    end = totalPages;
                } else {
                    start = currentPage - 2;
                    end = currentPage + 2;
                }
            }

            for (let i = start; i <= end; i++) {
                html += `<li class="page-item${i === currentPage ? ' active' : ''}">
                    <a class="page-link custom-page-link" href="#" onclick="changePage(${i});return false;">${i}</a>
                </li>`;
            }

            html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
                <a class="page-link custom-page-link arrow" href="#" onclick="changePage(${currentPage + 1});return false;">
                    &#8250;
                </a>
            </li>`;

            pagination.innerHTML = html;
        }

        function changePage(page) {
            if (page < 1) page = 1;
            const totalPages = Math.ceil(filteredLoads.length / pageSize);
            if (page > totalPages) page = totalPages;
            currentPage = page;
            renderLoadsTable(paginate(filteredLoads, pageSize, currentPage));
            renderPagination(filteredLoads.length, pageSize, currentPage, changePage);
        }

        // Fuse.js search integration
        const fuseOptions = {
            keys: ['load_number', 'company', 'driver_name', 'origin', 'destination', 'work_order_number', 'truck_number'],
            threshold: 0.4
        };

        function htmlspecialchars(str) {
            if (!str) return '';
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(str).replace(/[&<>"']/g, function (m) { return map[m]; });
        }

        document.addEventListener('DOMContentLoaded', function () {
            renderLoadsTable(paginate(filteredLoads, pageSize, currentPage));
            renderPagination(filteredLoads.length, pageSize, currentPage, changePage);

            document.getElementById('loadSearch').addEventListener('input', function () {
                const search = this.value.trim();
                if (!search) {
                    filteredLoads = allLoads;
                } else {
                    const fuse = new Fuse(allLoads, fuseOptions);
                    const result = fuse.search(search);
                    filteredLoads = result.map(r => r.item);
                }
                currentPage = 1;
                renderLoadsTable(paginate(filteredLoads, pageSize, currentPage));
                renderPagination(filteredLoads.length, pageSize, currentPage, changePage);
            });
        });
    </script>

</body>

</html>