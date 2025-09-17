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
$stmt = $conn->query("SELECT id, name FROM tbldrivers WHERE status = 'active' ORDER BY name");
$drivers = $stmt->fetchAll();

// Get insurance policies with payment information
$stmt = $conn->query("SELECT i.*, 
    d.name as driver_name,
    d.status as driver_status,
    (
      SELECT SUM(ded.amount)
      FROM tblpayroll_deductions ded
      JOIN tblpayroll p ON ded.payroll_id = p.id
      WHERE p.driver_id = i.driver_id
        AND ded.type = 'insurance'
        AND p.settlement_week BETWEEN i.start_date AND COALESCE(i.end_date, CURDATE())
    ) as total_paid
    FROM tblinsurance i
    JOIN tbldrivers d ON i.driver_id = d.id
    ORDER BY i.start_date DESC");
$policies = $stmt->fetchAll();

// Get insurance providers
$stmt = $conn->query("SELECT DISTINCT provider FROM tblinsurance ORDER BY provider");
$providers = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get policy types
$stmt = $conn->query("SELECT DISTINCT policy_type FROM tblinsurance ORDER BY policy_type");
$policy_types = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Format currency
function formatCurrency($amount)
{
    return '$' . number_format($amount, 2);
}

// Format date
function formatDate($date)
{
    return date('M d, Y', strtotime($date));
}

// Check if policy is expiring soon (within 30 days)
function isExpiringSoon($end_date)
{
    if (!$end_date) return false;
    $days_until_expiry = (strtotime($end_date) - time()) / (60 * 60 * 24);
    return $days_until_expiry <= 30 && $days_until_expiry > 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Insurance Management</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .policy-card {
            transition: transform 0.2s;
        }

        .policy-card:hover {
            transform: translateY(-5px);
        }

        .policy-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .status-active {
            background-color: #28a745;
        }

        .status-expired {
            background-color: #dc3545;
        }

        .status-terminated {
            background-color: #6c757d;
        }

        .expiring-soon {
            border-left: 4px solid #ffc107;
        }

        .document-preview {
            max-width: 100px;
            max-height: 100px;
            object-fit: contain;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Insurance Profile</h6>
                </nav>
                <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
                    <div class="ms-md-auto pe-md-3 d-flex align-items-center">
                        <div class="input-group">
                            <span class="input-group-text text-body"><i class="fas fa-search" aria-hidden="true"></i></span>
                            <input type="text" class="form-control" placeholder="Search policies...">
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
            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Quick Actions</h5>
                                <div>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newPolicyModal">
                                        <i class="fas fa-plus me-2"></i>New Policy
                                    </button>
                                    <button class="btn btn-sm btn-info" onclick="exportToPDF()">
                                        <i class="fas fa-file-pdf me-2"></i>Export PDF
                                    </button>
                                    <button class="btn btn-sm btn-success" onclick="exportToCSV()">
                                        <i class="fas fa-file-csv me-2"></i>Export CSV
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Insurance Policies Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Insurance Policies</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="policiesTable">
                                    <thead>
                                        <tr>
                                            <th>Driver Name</th>
                                            <th>Insurance Plan</th>
                                            <th>Policy Type</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Status</th>
                                            <th>Monthly Premium</th>
                                            <th>Total Paid</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($policies as $policy): ?>
                                            <tr class="<?php echo isExpiringSoon($policy['end_date']) ? 'expiring-soon' : ''; ?>">
                                                <td><?php echo htmlspecialchars($policy['driver_name']); ?></td>
                                                <td><?php echo htmlspecialchars($policy['provider']); ?></td>
                                                <td><?php echo htmlspecialchars($policy['policy_type']); ?></td>
                                                <td><?php echo formatDate($policy['start_date']); ?></td>
                                                <td><?php echo $policy['end_date'] ? formatDate($policy['end_date']) : 'N/A'; ?></td>
                                                <td>
                                                    <span class="policy-status status-<?php echo strtolower($policy['status']); ?>"></span>
                                                    <?php echo ucfirst($policy['status']); ?>
                                                </td>
                                                <td><?php echo formatCurrency($policy['premium_amount']); ?></td>
                                                <td><?php echo formatCurrency($policy['total_paid'] ?? 0); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" onclick="viewPayments(<?php echo $policy['id']; ?>)">
                                                        <i class="fas fa-money-bill"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-primary" onclick="editPolicy(<?php echo $policy['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deletePolicy(<?php echo $policy['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- New Policy Modal -->
    <div class="modal fade" id="newPolicyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Insurance Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newPolicyForm" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Driver Name</label>
                                <select class="form-select" name="driver_id" required>
                                    <option value="">Select Driver</option>
                                    <?php foreach ($drivers as $driver): ?>
                                        <option value="<?php echo $driver['id']; ?>">
                                            <?php echo htmlspecialchars($driver['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Insurance Provider</label>
                                <select class="form-select" name="provider" required>
                                    <option value="">Select Provider</option>
                                    <?php foreach ($providers as $provider): ?>
                                        <option value="<?php echo htmlspecialchars($provider); ?>">
                                            <?php echo htmlspecialchars($provider); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other (specify)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="other_provider" placeholder="Enter provider name">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Policy Type</label>
                                <select class="form-select" name="policy_type" required>
                                    <option value="">Select Type</option>
                                    <?php foreach ($policy_types as $type): ?>
                                        <option value="<?php echo htmlspecialchars($type); ?>">
                                            <?php echo htmlspecialchars($type); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other (specify)</option>
                                </select>
                                <input type="text" class="form-control mt-2 d-none" name="other_type" placeholder="Enter policy type">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Premium Amount (Monthly)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" name="premium_amount" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date (Optional)</label>
                                <input type="date" class="form-control" name="end_date">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes / Terms</label>
                            <textarea class="form-control" name="notes" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Policy Document</label>
                            <input type="file" class="form-control" name="policy_document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <small class="text-muted">Accepted formats: PDF, DOC, DOCX, JPG, PNG</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="newPolicyForm" class="btn btn-primary">Save Policy</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment History Modal -->
    <div class="modal fade" id="paymentHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payment History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table" id="paymentHistoryTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Payroll Period</th>
                                    <th>Amount</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Payment history will be loaded here via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

    <script>
        // Initialize scrollbar for Windows platform
        var win = navigator.platform.indexOf('Win') > -1;
        if (win && document.querySelector('#sidenav-scrollbar')) {
            var options = {
                damping: '0.5'
            }
            Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
        }

        // Initialize DataTable
        $(document).ready(function() {
            $('#policiesTable').DataTable({
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ],
                order: [
                    [3, 'desc']
                ], // Sort by start date by default
                pageLength: 25
            });

            // Handle provider selection
            $('select[name="provider"]').change(function() {
                var otherInput = $('input[name="other_provider"]');
                if ($(this).val() === 'other') {
                    otherInput.removeClass('d-none').prop('required', true);
                } else {
                    otherInput.addClass('d-none').prop('required', false);
                }
            });

            // Handle policy type selection
            $('select[name="policy_type"]').change(function() {
                var otherInput = $('input[name="other_type"]');
                if ($(this).val() === 'other') {
                    otherInput.removeClass('d-none').prop('required', true);
                } else {
                    otherInput.addClass('d-none').prop('required', false);
                }
            });

            // Handle form submission
            $('#newPolicyForm').submit(function(e) {
                e.preventDefault();
                // Add AJAX submission here
            });
        });

        // View payment history
        function viewPayments(policyId) {
            // Add AJAX call to load payment history
            $('#paymentHistoryModal').modal('show');
        }

        // Edit policy
        function editPolicy(policyId) {
            // Add AJAX call to load policy details
            // Show edit modal
        }

        // Delete policy
        function deletePolicy(policyId) {
            if (confirm('Are you sure you want to delete this policy?')) {
                // Add AJAX call to delete policy
            }
        }

        // Export to PDF
        function exportToPDF() {
            // Add PDF export functionality
        }

        // Export to CSV
        function exportToCSV() {
            // Add CSV export functionality
        }
    </script>
    <script src="../assets/js/soft-ui-dashboard.min.js?v=1.1.0"></script>
</body>

</html>