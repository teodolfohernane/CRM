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

// Get all active drivers for dropdown
$drivers_stmt = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'Active' ORDER BY name");
$drivers = $drivers_stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = $_POST['driver_id'];
    $purpose = $_POST['purpose'];
    $loan_amount = $_POST['loan_amount'];
    $interest_rate = $_POST['interest_rate'];
    $terms = $_POST['terms'];
    $first_payment_date = $_POST['first_payment_date'];
    $collateral = $_POST['collateral'] ?? null;
    $status = $_POST['status'];

    // Generate unique loan number
    $loan_number = 'LOAN-' . date('Ymd') . '-' . rand(1000, 9999);

    // Calculate derived values
    $interest_amount = ($loan_amount * $interest_rate / 100);
    $payback_amount = $loan_amount + $interest_amount;
    $weekly_payment = $payback_amount / $terms;
    $repayment_due_date = date('Y-m-d', strtotime($first_payment_date . " + " . ($terms * 7) . " days"));

    try {
        $stmt = $conn->prepare("INSERT INTO tblloans (
            loan_number, driver_id, purpose, loan_amount, interest_rate, 
            terms, first_payment_date, repayment_due_date, collateral,
            interest_amount, payback_amount, weekly_payment, remaining_balance, status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $loan_number,
            $driver_id,
            $purpose,
            $loan_amount,
            $interest_rate,
            $terms,
            $first_payment_date,
            $repayment_due_date,
            $collateral,
            $interest_amount,
            $payback_amount,
            $weekly_payment,
            $payback_amount,
            $status,
            $admin_id
        ]);

        $_SESSION['success_message'] = "Loan created successfully! Loan number: " . $loan_number;
        header("Location: loans.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Error creating loan: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>
        Create New Loan
    </title>
    <?php include '../includes/header_includes.php'; ?>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Create New Loan</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <a href="loans.php" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-arrow-left me-2"></i>Back to Loans
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="container-fluid py-4">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="" id="loanForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Driver Name</label>
                                        <select class="form-select" name="driver_id" required>
                                            <option value="">Select Driver</option>
                                            <?php foreach ($drivers as $driver): ?>
                                                <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Purpose</label>
                                        <input type="text" class="form-control" name="purpose" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Loan Amount</label>
                                        <div class="input-group">
                                            <span class="input-group-text">$</span>
                                            <input type="number" class="form-control" name="loan_amount" step="0.01" required min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Interest Rate (%)</label>
                                        <input type="number" class="form-control" name="interest_rate" step="0.01" required min="0" max="100">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Terms (weeks)</label>
                                        <input type="number" class="form-control" name="terms" required min="1">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">First Payment Date</label>
                                        <input type="date" class="form-control" name="first_payment_date" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Collateral (Optional)</label>
                                        <input type="text" class="form-control" name="collateral">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status</label>
                                        <select class="form-select" name="status" required>
                                            <option value="Processing">Processing</option>
                                            <option value="Approved">Approved</option>
                                            <option value="Active">Active</option>
                                            <option value="Denied">Denied</option>
                                            <option value="Completed">Completed</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Loan Summary -->
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h6 class="mb-3">Loan Summary</h6>
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <p class="mb-1">Interest Amount:</p>
                                                        <h6 id="interestAmount">$0.00</h6>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p class="mb-1">Total Payback:</p>
                                                        <h6 id="paybackAmount">$0.00</h6>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p class="mb-1">Weekly Payment:</p>
                                                        <h6 id="weeklyPayment">$0.00</h6>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <p class="mb-1">Due Date:</p>
                                                        <h6 id="dueDate">-</h6>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Create Loan</button>
                                        <a href="loans.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </div>
                            </form>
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
                            Loans Management System
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </main>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>

    <!-- Custom JavaScript -->
    <script>
        // Calculate loan summary
        function calculateLoanSummary() {
            const loanAmount = parseFloat(document.querySelector('input[name="loan_amount"]').value) || 0;
            const interestRate = parseFloat(document.querySelector('input[name="interest_rate"]').value) || 0;
            const terms = parseInt(document.querySelector('input[name="terms"]').value) || 0;
            const firstPaymentDate = document.querySelector('input[name="first_payment_date"]').value;

            const interestAmount = (loanAmount * interestRate / 100);
            const paybackAmount = loanAmount + interestAmount;
            const weeklyPayment = paybackAmount / terms;

            // Calculate due date
            let dueDate = '-';
            if (firstPaymentDate && terms) {
                const date = new Date(firstPaymentDate);
                date.setDate(date.getDate() + (terms * 7));
                dueDate = date.toLocaleDateString();
            }

            // Update summary
            document.getElementById('interestAmount').textContent = '$' + interestAmount.toFixed(2);
            document.getElementById('paybackAmount').textContent = '$' + paybackAmount.toFixed(2);
            document.getElementById('weeklyPayment').textContent = '$' + weeklyPayment.toFixed(2);
            document.getElementById('dueDate').textContent = dueDate;
        }

        // Add event listeners for calculation
        document.querySelectorAll('input[name="loan_amount"], input[name="interest_rate"], input[name="terms"], input[name="first_payment_date"]')
            .forEach(input => input.addEventListener('input', calculateLoanSummary));

        // Form validation
        document.getElementById('loanForm').addEventListener('submit', function(e) {
            const loanAmount = parseFloat(document.querySelector('input[name="loan_amount"]').value);
            const interestRate = parseFloat(document.querySelector('input[name="interest_rate"]').value);
            const terms = parseInt(document.querySelector('input[name="terms"]').value);
            const firstPaymentDate = document.querySelector('input[name="first_payment_date"]').value;

            if (loanAmount <= 0) {
                e.preventDefault();
                alert('Loan amount must be greater than 0');
                return;
            }

            if (interestRate < 0 || interestRate > 100) {
                e.preventDefault();
                alert('Interest rate must be between 0 and 100');
                return;
            }

            if (terms < 1) {
                e.preventDefault();
                alert('Terms must be at least 1 week');
                return;
            }

            if (!firstPaymentDate) {
                e.preventDefault();
                alert('Please select a first payment date');
                return;
            }
        });
    </script>
</body>

</html>