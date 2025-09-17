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

// Get active drivers for dropdown
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Start transaction
        $conn->beginTransaction();

        // Validate required fields
        if (
            empty($_POST['driver_id']) || empty($_POST['invoice_number']) ||
            empty($_POST['due_date']) || empty($_POST['notice_date']) || empty($_POST['is_deducted']) ||
            empty($_POST['total_amount']) || empty($_POST['issued_by']) || empty($_POST['plate_number']) ||
            empty($_POST['description'])
        ) {
            throw new Exception("All required fields must be filled out.");
        }

        // Handle file upload
        $file_path = null;
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/png'];
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($_FILES['file']['type'], $allowed_types)) {
                throw new Exception("Invalid file type. Only PDF, DOC, DOCX, JPG, and PNG files are allowed.");
            }

            if ($_FILES['file']['size'] > $max_size) {
                throw new Exception("File size exceeds the 5MB limit.");
            }

            $upload_dir = '../uploads/tolls/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '_' . time() . '.' . $file_extension;
            $file_path = 'uploads/tolls/' . $file_name;

            if (!move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $file_name)) {
                throw new Exception("Error uploading file.");
            }
        }

        // Insert toll/violation record
        $stmt = $conn->prepare("INSERT INTO tbltolls_violations (
            driver_id, invoice_number, due_date, notice_date, is_deducted,
            total_amount, late_penalty, issued_by, plate_number, description,
            additional_amount, additional_amount_date, file_path, created_by, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $_POST['driver_id'],
            $_POST['invoice_number'],
            $_POST['due_date'],
            $_POST['notice_date'],
            $_POST['is_deducted'],
            $_POST['total_amount'],
            $_POST['late_penalty'] ?? 0.00,
            $_POST['issued_by'],
            $_POST['plate_number'],
            $_POST['description'],
            $_POST['additional_amount'] ?? 0.00,
            !empty($_POST['additional_amount_date']) ? $_POST['additional_amount_date'] : null,
            $file_path,
            $admin_id,
            'Unpaid'
        ]);

        $toll_id = $conn->lastInsertId();

        // Log the action
        $stmt = $conn->prepare("INSERT INTO tbltolls_violations_history (
            toll_id, action, changed_by, new_values
        ) VALUES (?, 'created', ?, ?)");

        $stmt->execute([
            $toll_id,
            $admin_id,
            json_encode([
                'driver_id' => $_POST['driver_id'],
                'invoice_number' => $_POST['invoice_number'],
                'due_date' => $_POST['due_date'],
                'notice_date' => $_POST['notice_date'],
                'is_deducted' => $_POST['is_deducted'],
                'total_amount' => $_POST['total_amount'],
                'late_penalty' => $_POST['late_penalty'] ?? 0.00,
                'issued_by' => $_POST['issued_by'],
                'plate_number' => $_POST['plate_number'],
                'description' => $_POST['description'],
                'additional_amount' => $_POST['additional_amount'] ?? 0.00,
                'additional_amount_date' => !empty($_POST['additional_amount_date']) ? $_POST['additional_amount_date'] : null,
                'file_path' => $file_path,
                'status' => 'Unpaid'
            ])
        ]);

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = "Toll/violation added successfully.";
        header("Location: tolls.php");
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Add New Toll/Violation</title>
    <!-- Fonts and icons -->
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,800" rel="stylesheet" />
    <!-- Nucleo Icons -->
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-icons.css" rel="stylesheet" />
    <link href="https://demos.creative-tim.com/soft-ui-dashboard/assets/css/nucleo-svg.css" rel="stylesheet" />
    <!-- Font Awesome Icons -->
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="../assets/css/soft-ui-dashboard.css?v=1.1.0" rel="stylesheet" />
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Add New Toll/Violation</h6>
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
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Add New Toll/Violation</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Driver</label>
                                            <select name="driver_id" class="form-select" required>
                                                <option value="">Select Driver</option>
                                                <?php foreach ($drivers as $driver): ?>
                                                    <option value="<?php echo $driver['id']; ?>">
                                                        <?php echo htmlspecialchars($driver['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Invoice Number</label>
                                            <input type="text" name="invoice_number" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Due Date</label>
                                            <input type="date" name="due_date" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Notice Date</label>
                                            <input type="date" name="notice_date" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Deducted</label>
                                            <select name="is_deducted" class="form-select" required>
                                                <option value="Not Yet">Not Yet</option>
                                                <option value="Yes">Yes</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Total Amount (USD)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">$</span>
                                                <input type="number" name="total_amount" class="form-control" required step="0.01" min="0" placeholder="0.00">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Late Penalty Charges ($)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">$</span>
                                                <input type="number" name="late_penalty" class="form-control" step="0.01" min="0" placeholder="0.00" value="0.00">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Issued By</label>
                                            <input type="text" name="issued_by" class="form-control" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Plate Number</label>
                                            <input type="text" name="plate_number" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Additional Invoiced Amount ($)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">$</span>
                                                <input type="number" name="additional_amount" class="form-control" step="0.01" min="0" placeholder="0.00" value="0.00">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Additional Amount Date</label>
                                            <input type="date" name="additional_amount_date" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Description</label>
                                            <textarea name="description" class="form-control" rows="3" required placeholder="Enter toll/violation description"></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="form-label">Upload File (Optional)</label>
                                            <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                            <small class="text-muted">Allowed file types: PDF, DOC, DOCX, JPG, PNG (Max size: 5MB)</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Add Toll/Violation</button>
                                        <a href="tolls.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </div>
                            </form>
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
                                Tolls and Violations Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <!--   Core JS Files   -->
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
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>