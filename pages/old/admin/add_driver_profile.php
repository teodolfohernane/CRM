<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../signin.php');
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin = getAdminInfo($conn, $admin_id);

$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $license_class = trim($_POST['license_class'] ?? '');
    $license_state = trim($_POST['license_state'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $license_expiration = trim($_POST['license_expiration'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $address1 = trim($_POST['address1'] ?? '');
    $address2 = trim($_POST['address2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zipcode = trim($_POST['zipcode'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$full_name || !$license_class || !$license_state || !$license_number || !$license_expiration || !$dob || !$address1 || !$city || !$state || !$zipcode || !$phone) {
        $error = 'Please fill in all required fields.';
    } else {
        $stmt = $conn->prepare("INSERT INTO driver_profile (full_name, license_class, license_state, license_number, license_expiration, date_of_birth, address1, address2, city, state, zipcode, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')");
        $stmt->execute([$full_name, $license_class, $license_state, $license_number, $license_expiration, $dob, $address1, $address2, $city, $state, $zipcode, $phone]);
        $success = true;
    }
}

// Fetch all drivers
$drivers = $conn->query("SELECT * FROM driver_profile ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$total_drivers = count($drivers);
$active_drivers = 0;
$inactive_drivers = 0;
foreach ($drivers as $d) {
    if ($d['status'] === 'Active')
        $active_drivers++;
    else
        $inactive_drivers++;
}


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add Driver Profile</title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include '../includes/header.php'; ?>

        <div class="container-fluid py-4">

            <!-- Summary Cards Row -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 bg-gradient-primary text-white h-100">
                        <div class="card-body text-center">
                            <div class="mb-1"><i class="fas fa-users fa-2x"></i></div>
                            <div class="h4 mb-0 fw-bold"><?php echo $total_drivers; ?></div>
                            <div class="small">Total Drivers</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 bg-gradient-success text-white h-100">
                        <div class="card-body text-center">
                            <div class="mb-1"><i class="fas fa-user-check fa-2x"></i></div>
                            <div class="h4 mb-0 fw-bold"><?php echo $active_drivers; ?></div>
                            <div class="small">Active Drivers</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 bg-gradient-secondary text-white h-100">
                        <div class="card-body text-center">
                            <div class="mb-1"><i class="fas fa-user-times fa-2x"></i></div>
                            <div class="h4 mb-0 fw-bold"><?php echo $inactive_drivers; ?></div>
                            <div class="small">Inactive Drivers</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content: Form and Driver List -->
            <div class="row g-4">
                <!-- Add Driver Form -->
                <div class="col-lg-5">
                    <div class="card mb-4">
                        <div class="card-header pb-0 bg-gradient-primary text-white">
                            <h4 class="mb-0">Add Driver Profile</h4>
                        </div>
                        <div class="card-body">
                            <?php if ($success): ?>
                                <div class="alert alert-success">Driver profile added successfully!</div>
                            <?php elseif ($error): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            <form method="POST" autocomplete="off">
                                <div class="row g-3">
                                    <div class="col-md-12">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">License Class</label>
                                        <input type="text" name="license_class" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">License State</label>
                                        <input type="text" name="license_state" class="form-control" required>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">License Number</label>
                                        <input type="text" name="license_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">License Expiration</label>
                                        <input type="date" name="license_expiration" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" required>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="phone" class="form-control" required>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Address 1</label>
                                        <input type="text" name="address1" class="form-control" required>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Address 2</label>
                                        <input type="text" name="address2" class="form-control">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">City</label>
                                        <input type="text" name="city" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">State</label>
                                        <input type="text" name="state" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Zip Code</label>
                                        <input type="text" name="zipcode" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mt-4 text-end">
                                    <button type="submit" class="btn btn-primary">Add Driver</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Driver List & Search -->
                <div class="col-lg-7">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">All Drivers</h4>
                        <div style="max-width:250px;">
                            <input type="text" id="driver-search" class="form-control" placeholder="Search drivers...">
                        </div>
                    </div>
                    <div class="row" id="driver-cards-container">
                        <?php if (empty($drivers)): ?>
                            <div class="col-12">
                                <div class="alert alert-info">No drivers found.</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($drivers as $i => $driver): ?>
                                <div class="col-xl-6 col-lg-12 col-md-12 mb-4 driver-card" data-search="<?php echo strtolower(
                                    $driver['full_name'] . ' ' .
                                    $driver['license_class'] . ' ' .
                                    $driver['license_state'] . ' ' .
                                    $driver['license_number'] . ' ' .
                                    $driver['license_expiration'] . ' ' .
                                    $driver['date_of_birth'] . ' ' .
                                    $driver['address1'] . ' ' .
                                    $driver['address2'] . ' ' .
                                    $driver['city'] . ' ' .
                                    $driver['state'] . ' ' .
                                    $driver['zipcode'] . ' ' .
                                    $driver['phone'] . ' ' .
                                    $driver['status']
                                ); ?>">
                                    <div class="card h-100 shadow border-0 rounded-4">
                                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="flex-grow-1">
                                                        <h5 class="card-title mb-0 text-primary fw-bold"
                                                            style="font-size:1.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                            <i
                                                                class="fas fa-user me-2 text-secondary"></i><?php echo htmlspecialchars($driver['full_name']); ?>
                                                        </h5>
                                                    </div>
                                                    <span
                                                        class="badge rounded-pill bg-<?php echo $driver['status'] === 'Active' ? 'success' : 'secondary'; ?> ms-2"
                                                        style="font-size:0.85em;">
                                                        <?php echo htmlspecialchars($driver['status']); ?> </span>
                                                </div>
                                                <div class="mb-2 small text-muted">
                                                    <i class="fas fa-id-card me-1"></i>
                                                    <?php echo htmlspecialchars($driver['license_class']); ?>
                                                    (<?php echo htmlspecialchars($driver['license_state']); ?>)
                                                </div>
                                                <div class="mb-2 small"><i class="fas fa-hashtag me-1"></i> <span
                                                        class="fw-semibold">License #:</span>
                                                    <?php echo htmlspecialchars($driver['license_number']); ?></div>
                                                <div class="mb-2 small"><i class="fas fa-calendar-alt me-1"></i> <span
                                                        class="fw-semibold">Expires:</span>
                                                    <?php echo htmlspecialchars($driver['license_expiration']); ?></div>
                                                <div class="mb-2 small"><i class="fas fa-birthday-cake me-1"></i> <span
                                                        class="fw-semibold">DOB:</span>
                                                    <?php echo htmlspecialchars($driver['date_of_birth']); ?></div>
                                                <div class="mb-2 small"><i class="fas fa-phone me-1"></i> <span
                                                        class="fw-semibold">Phone:</span> <a
                                                        href="tel:<?php echo htmlspecialchars($driver['phone']); ?>"
                                                        class="text-decoration-none text-dark"><?php echo htmlspecialchars($driver['phone']); ?></a>
                                                </div>
                                                <div class="mb-2 small"><i class="fas fa-map-marker-alt me-1"></i> <span
                                                        class="fw-semibold">Address:</span>
                                                    <?php echo htmlspecialchars($driver['address1']); ?>
                                                    <?php if ($driver['address2'])
                                                        echo ', ' . htmlspecialchars($driver['address2']); ?>,
                                                    <?php echo htmlspecialchars($driver['city']); ?>,
                                                    <?php echo htmlspecialchars($driver['state']); ?>
                                                    <?php echo htmlspecialchars($driver['zipcode']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </main>
    <!--   Core JS Files   -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <script>
        document.getElementById('driver-search').addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.driver-card').forEach(card => {
                card.style.display = card.getAttribute('data-search').includes(q) ? '' : 'none';
            });
        });
    </script>
</body>

</html>