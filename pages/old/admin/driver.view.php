<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

if (!has_access('driver_profile')) {
    header("Location: forbidden.view.php");
    exit();
}
$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];
$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
    $pdo = $conn;
}

$driver_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$driver_id) {
    echo "Invalid driver.";
    exit();
}

// Fetch driver info
$stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'driver'");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$driver) {
    echo "<div style='padding:2rem;color:red;font-weight:bold;'>Driver not found.</div>";
    exit();
}


// Fetch Violations (group by violation_type)
$violationStmt = $conn->prepare("SELECT violation_type, COUNT(*) as count FROM safety_files WHERE driver_id = ? GROUP BY violation_type");
$violationStmt->execute([$driver_id]);
$violations = $violationStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Warnings (group by alert_type)
$warningStmt = $conn->prepare("SELECT alert_type, COUNT(*) as count FROM safety_alerts WHERE driver_id = ? GROUP BY alert_type");
$warningStmt->execute([$driver_id]);
$warnings = $warningStmt->fetchAll(PDO::FETCH_ASSOC);
// Dummy trips history for prototype
// Prepare data for JS
$violationLabels = [];
$violationCounts = [];
foreach ($violations as $v) {
    $violationLabels[] = $v['violation_type'];
    $violationCounts[] = (int) $v['count'];
}
$warningLabels = [];
$warningCounts = [];
foreach ($warnings as $w) {
    $warningLabels[] = $w['alert_type'];
    $warningCounts[] = (int) $w['count'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Driver Profile</title>
    <?php include 'includes/header_includes.php'; ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <style>
        .driver-avatar {
            width: 120px;
            height: 120px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            margin-bottom: 1rem;
        }

        .driver-info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .driver-info-list li {
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }

        .driver-info-label {
            font-weight: 600;
            color: #888;
            min-width: 120px;
            display: inline-block;
        }

        .driver-metrics {
            display: flex;
            gap: 2rem;
        }

        .driver-metric {
            /* background: #f8fafc; */
            border-radius: 10px;
            padding: 1rem 1.5rem;
            text-align: center;
            min-width: 90px;
        }

        .driver-metric .metric-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2196f3;
        }

        .driver-metric .metric-label {
            font-size: 0.9rem;
            color: #888;
        }

        .trips-table th,
        .trips-table td {
            vertical-align: middle;
            font-size: 0.97rem;
        }

        .trips-table th {
            background: #f8fafc;
        }

        #map {
            width: 100%;
            height: 320px;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .chart-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(60, 72, 100, 0.07);
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
        }
    </style>
</head>

<body class="<?php echo !empty($theme_color) ? htmlspecialchars($theme_color) . '-theme' : ''; ?>">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <a href="driver_profile.view.php" class="btn btn-outline-secondary mb-3">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <div class="row">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-start">
                            <div class="me-4 mb-3">
                                <img src="<?= !empty($driver['profile_photo']) ? '../../uploads/profile_photo/' . htmlspecialchars($driver['profile_photo']) : '../../media/asset-corp.png' ?>"
                                    class="user-img-thumb driver-avatar" alt="<?= htmlspecialchars($driver['name']) ?>"
                                    style="width:160px;height:160px;object-fit:cover;border-radius:16px;border:2.5px solid #e2e8f0;">
                            </div>
                            <div style="flex:1;">
                                <h2 class="mb-2"><?= htmlspecialchars($driver['name']) ?></h2>
                                <ul class="driver-info-list">
                                    <li><span class="driver-info-label">Date of Birth:</span>
                                        <?= date('d F, Y', strtotime($driver['birthdate'])) ?></li>
                                    <li><span class="driver-info-label">Email Address:</span>
                                        <?= htmlspecialchars($driver['email']) ?></li>
                                    <li><span class="driver-info-label">Company:</span>
                                        <?= htmlspecialchars($driver['company']) ?></li>
                                    <li><span class="driver-info-label">Role Type:</span>
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $driver['role_type']))) ?>
                                    </li>
                                    <li><span class="driver-info-label">Status:</span>
                                        <span
                                            class="badge <?= $driver['status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ucfirst($driver['status']) ?>
                                        </span>
                                    </li>
                                    <li><span class="driver-info-label">Join Date:</span>
                                        <?= date('d F, Y', strtotime($driver['created_at'])) ?></li>
                                    <li><span class="driver-info-label">Last Login:</span>
                                        <?= $driver['last_login'] ? date('d F, Y h:i A', strtotime($driver['last_login'])) : 'N/A' ?>
                                    </li>
                                </ul>
                            </div>
                            <div class="ms-4" style="min-width:320px;max-width:400px;">
                                <div style="position:relative;">
                                    <img src="../../media/driver_license.png" alt="Driver License"
                                        style="width:100%;max-width:360px;">
                                    <span style="
                            position:absolute;
                            top:10px;
                            left:10px;
                            background: #ff9800;
                            color: #fff;
                            font-weight: bold;
                            font-size: 0.95rem;
                            padding: 4px 12px;
                            border-radius: 8px;
                            box-shadow: 0 2px 8px rgba(60,72,100,0.10);
                            z-index:2;
                            letter-spacing:0.5px;
                        ">
                                        Prototype License
                                    </span>
                                </div>
                                <!-- <div class="driver-metrics mt-3">
                                    <div class="driver-metric">
                                        <div class="metric-value">150</div>
                                        <div class="metric-label">Trips</div>
                                    </div>
                                    <div class="driver-metric">
                                        <div class="metric-value text-danger">141</div>
                                        <div class="metric-label">Incidents</div>
                                    </div>
                                    <div class="driver-metric">
                                        <div class="metric-value text-success">66</div>
                                        <div class="metric-label">Safe Trips</div>
                                    </div>
                                </div> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analytics Charts -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3 fw-bold">Violations</div>
                            <canvas id="violationChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="mb-3 fw-bold">Warnings</div>
                            <canvas id="warningChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Geofence Map -->
            <div class="row">
                <div class="card col-12">
                    <div class="position-relative">
                        <div class="card-body">
                            <div class="mb-3 fw-bold d-flex align-items-center justify-content-between">
                                Driver Tracking
                                <span style="
                            margin-left: 1rem;
                            background: #ff9800;
                            color: #fff;
                            font-weight: bold;
                            font-size: 0.95rem;
                            padding: 4px 12px;
                            border-radius: 8px;
                            box-shadow: 0 2px 8px rgba(60,72,100,0.10);
                            letter-spacing:0.5px;
                        ">
                                    Upcoming Feature
                                </span>
                            </div>
                        </div>
                        <div class="p-3">
                            <div id="map"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script>
        // Pass PHP data to JS
        const violationLabels = <?= json_encode($violationLabels) ?>;
        const violationCounts = <?= json_encode($violationCounts) ?>;
        const warningLabels = <?= json_encode($warningLabels) ?>;
        const warningCounts = <?= json_encode($warningCounts) ?>;

        // Violation Chart
        new Chart(document.getElementById('violationChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: violationLabels,
                datasets: [{
                    label: 'Violations',
                    data: violationCounts,
                    backgroundColor: violationLabels.map((_, i) => [
                        '#2196f3', '#4caf50', '#f44336', '#ffeb3b', '#9c27b0', '#00bcd4', '#ff9800', '#8bc34a'
                    ][i % 8]) // Different color for each bar
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        // Warning Chart
        new Chart(document.getElementById('warningChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: warningLabels,
                datasets: [{
                    label: 'Warnings',
                    data: warningCounts,
                    backgroundColor: warningLabels.map((_, i) => [
                        '#ff9800', '#e91e63', '#00bcd4', '#8bc34a', '#ffc107', '#3f51b5', '#f44336', '#009688'
                    ][i % 8]) // Different color for each bar
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        // Leaflet Geofence Map (static polygon for prototype)
        var map = L.map('map').setView([52.4862, -1.8904], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);

        // Static geofence polygon (Birmingham, UK example)
        var polygon = L.polygon([
            [52.489471, -1.898575],
            [52.486243, -1.890401],
            [52.484463, -1.893784],
            [52.483060, -1.899302],
            [52.485000, -1.903000],
            [52.488000, -1.902000]
        ], {
            color: 'red',
            fillColor: '#f03',
            fillOpacity: 0.2
        }).addTo(map);
        polygon.bindPopup("Geofence Area");

    </script>
</body>

</html>