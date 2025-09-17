<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
// require_once '../../includes/functions.php';
// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id'])
    )
)) {
    header("Location: ../sign-in.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Driver Tracking - Fleet Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="assets/styles.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <div class="col-md-10 main-content">
                <?php include_once __DIR__ . '/includes/quote_of_the_day.php'; ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Driver Tracking</h2>
                    <div>
                        <button type="button" class="btn btn-primary" id="refreshMap">
                            <i class="bi bi-arrow-clockwise"></i> Refresh Map
                        </button>
                    </div>
                </div>

                <!-- Map Container -->
                <div class="card">
                    <div class="card-body p-0">
                        <div id="map"></div>
                        <div class="driver-info">
                            <h5>Active Drivers</h5>
                            <div id="activeDriversList">
                                <div class="driver-item">
                                    <strong>John Smith</strong><br>
                                    Speed: 65 mph<br>
                                    Status: Active
                                </div>
                                <div class="driver-item">
                                    <strong>Jane Doe</strong><br>
                                    Speed: 58 mph<br>
                                    Status: Active
                                </div>
                                <div class="driver-item">
                                    <strong>Mike Johnson</strong><br>
                                    Speed: 72 mph<br>
                                    Status: Active
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Driver Status Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Driver Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>Current Location</th>
                                        <th>Speed</th>
                                        <th>Heading</th>
                                        <th>Status</th>
                                        <th>Last Update</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>John Smith</td>
                                        <td>New York, NY</td>
                                        <td>65 mph</td>
                                        <td>North</td>
                                        <td><span class="badge bg-success">Active</span></td>
                                        <td>2 minutes ago</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Jane Doe</td>
                                        <td>Los Angeles, CA</td>
                                        <td>58 mph</td>
                                        <td>West</td>
                                        <td><span class="badge bg-success">Active</span></td>
                                        <td>1 minute ago</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Mike Johnson</td>
                                        <td>Chicago, IL</td>
                                        <td>72 mph</td>
                                        <td>South</td>
                                        <td><span class="badge bg-warning">Speeding</span></td>
                                        <td>30 seconds ago</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Initialize map
        var map = L.map('map').setView([39.8283, -98.5795], 4);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Sample driver data
        const drivers = [{
                id: 1,
                name: 'John Smith',
                latitude: 40.7128,
                longitude: -74.0060,
                speed: 65,
                status: 'Active',
                location: 'New York, NY'
            },
            {
                id: 2,
                name: 'Jane Doe',
                latitude: 34.0522,
                longitude: -118.2437,
                speed: 58,
                status: 'Active',
                location: 'Los Angeles, CA'
            },
            {
                id: 3,
                name: 'Mike Johnson',
                latitude: 41.8781,
                longitude: -87.6298,
                speed: 72,
                status: 'Speeding',
                location: 'Chicago, IL'
            }
        ];

        var driverMarkers = {};

        // Add markers for each driver
        drivers.forEach(driver => {
            const marker = L.marker([driver.latitude, driver.longitude])
                .bindPopup(`
                    <strong>${driver.name}</strong><br>
                    Speed: ${driver.speed} mph<br>
                    Status: ${driver.status}<br>
                    Location: ${driver.location}
                `)
                .addTo(map);

            driverMarkers[driver.id] = marker;
        });

        // Simulate driver movement
        function updateDriverLocations() {
            drivers.forEach(driver => {
                // Add small random movement
                const latChange = (Math.random() - 0.5) * 0.01;
                const lngChange = (Math.random() - 0.5) * 0.01;

                driver.latitude += latChange;
                driver.longitude += lngChange;
                driver.speed = Math.floor(Math.random() * 20) + 55; // Random speed between 55-75 mph

                // Update marker position
                if (driverMarkers[driver.id]) {
                    driverMarkers[driver.id].setLatLng([driver.latitude, driver.longitude]);
                    driverMarkers[driver.id].getPopup().setContent(`
                        <strong>${driver.name}</strong><br>
                        Speed: ${driver.speed} mph<br>
                        Status: ${driver.status}<br>
                        Location: ${driver.location}
                    `);
                }
            });

            // Update the driver info panel
            updateDriverInfo();
        }

        function updateDriverInfo() {
            let activeDriversHtml = '';
            drivers.forEach(driver => {
                const statusClass = driver.status === 'Speeding' ? 'text-warning' : 'text-success';
                activeDriversHtml += `
                    <div class="driver-item">
                        <strong>${driver.name}</strong><br>
                        Speed: ${driver.speed} mph<br>
                        Status: <span class="${statusClass}">${driver.status}</span>
                    </div>
                `;
            });
            document.getElementById('activeDriversList').innerHTML = activeDriversHtml;
        }

        // Update locations every 30 seconds
        setInterval(updateDriverLocations, 30000);

        // Refresh button functionality
        document.getElementById('refreshMap').addEventListener('click', function() {
            updateDriverLocations();
        });

        // Fetch notes count and update badge
        function updateNotesCountBadge() {
            fetch('../../config/get_notes.php')
                .then(res => res.json())
                .then(data => {
                    const badge = document.getElementById('notesCountBadge');
                    if (data.status === 'success' && data.total_count > 0) {
                        badge.textContent = data.total_count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                });
        }
        updateNotesCountBadge();
    </script>
</body>

</html>