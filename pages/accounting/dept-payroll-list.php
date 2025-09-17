<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

require_once __DIR__ . '/../../config/db_connect.php';
include 'includes/header.php';
// Fetch all department payrolls with user info
$payrolls = $conn->query("SELECT p.*, u.name as user_name, u.user_type FROM dept_payroll p JOIN tbluser u ON p.user_id = u.id WHERE p.status = 'pending' ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
// Summary cards
$total = count($payrolls);
$total_pending = 0;
$total_net = 0;
foreach ($payrolls as $row) {
    if ($row['status'] === 'pending') $total_pending++;
    $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
    $ded_stmt->execute([$row['id']]);
    $total_deductions = $ded_stmt->fetchColumn() ?: 0;
    $total_net += $row['pay'] + $row['reimbursement'] - $total_deductions;
}
?>
<div class="mb-8">
    <a href="dept-payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Department Payroll
    </a>
    <h1 class="text-3xl font-bold theme-text">All Department Payrolls</h1>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="bg-blue-50 p-6 rounded-lg shadow flex flex-col items-center">
        <div class="text-2xl font-bold theme-text mb-1"><?php echo $total; ?></div>
        <div class="text-gray-600">Total Payrolls</div>
    </div>
    <div class="bg-green-50 p-6 rounded-lg shadow flex flex-col items-center">
        <div class="text-2xl font-bold text-green-700 mb-1">$<?php echo number_format($total_net, 2); ?></div>
        <div class="text-gray-600">Total Net Pay</div>
    </div>
    <div class="bg-yellow-50 p-6 rounded-lg shadow flex flex-col items-center">
        <div class="text-2xl font-bold text-yellow-700 mb-1"><?php echo $total_pending; ?></div>
        <div class="text-gray-600">Total Pending</div>
    </div>
</div>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-full mx-auto">
    <h2 class="text-xl font-semibold theme-text mb-4">All Department Payroll Records</h2>
    <div class="overflow-x-auto">
        <table class="min-w-[1100px] w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th>User</th>
                    <th>Department</th>
                    <th>Settlement Week</th>
                    <th>Pay</th>
                    <th>Reimbursement</th>
                    <th>Total Deductions</th>
                    <th>Total Net Pay</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($payrolls)): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-gray-400">No department payroll records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrolls as $row):
                        $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
                        $ded_stmt->execute([$row['id']]);
                        $total_deductions = $ded_stmt->fetchColumn() ?: 0;
                        $net_pay = $row['pay'] + $row['reimbursement'] - $total_deductions;
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['user_name']) . ' - ' . ucfirst($row['user_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['department']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['settlement_week'])); ?></td>
                            <td>$<?php echo number_format($row['pay'], 2); ?></td>
                            <td>$<?php echo number_format($row['reimbursement'], 2); ?></td>
                            <td>$<?php echo number_format($total_deductions, 2); ?></td>
                            <td class="font-bold <?php echo $net_pay < 0 ? 'text-red-600' : 'text-green-700'; ?>">$<?php echo number_format($net_pay, 2); ?></td>
                            <td><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php
                                                                                                            echo $row['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($row['status'] === 'archived' ? 'bg-gray-100 text-gray-600' : ($row['status'] === 'finalized' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-500'));
                                                                                                            ?>"><?php echo ucfirst($row['status']); ?></span></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="dept-payroll-view.php?id=<?php echo $row['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="dept-payroll-edit.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <?php if ($row['status'] === 'pending'): ?>
                                    <a href="#" class="text-green-600 hover:text-green-900 confirm-dept-payroll-btn" data-id="<?php echo $row['id']; ?>">Confirm</a>
                                    <a href="#" class="text-orange-600 hover:text-orange-900 archive-dept-payroll-btn" data-id="<?php echo $row['id']; ?>">Archive</a>
                                <?php elseif ($row['status'] === 'archived'): ?>
                                    <a href="#" class="text-blue-600 hover:text-blue-900 unarchive-dept-payroll-btn" data-id="<?php echo $row['id']; ?>">Unarchive</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    // Reuse the same JS for confirm/archive/unarchive as in dept-payroll.php
    function confirmDeptPayroll(id) {
        if (confirm('Are you sure you want to finalize this department payroll entry?')) {
            fetch('../../ajax/confirm_dept_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not finalize payroll.'));
                    }
                });
        }
    }

    function archiveDeptPayroll(id) {
        if (confirm('Are you sure you want to archive this department payroll entry?')) {
            fetch('../../ajax/archive_dept_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not archive payroll.'));
                    }
                });
        }
    }

    function unarchiveDeptPayroll(id) {
        if (confirm('Are you sure you want to unarchive this department payroll entry?')) {
            fetch('../../ajax/unarchive_dept_payroll.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Could not unarchive payroll.'));
                    }
                });
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.confirm-dept-payroll-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                confirmDeptPayroll(id);
            });
        });
        document.querySelectorAll('.archive-dept-payroll-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                archiveDeptPayroll(id);
            });
        });
        document.querySelectorAll('.unarchive-dept-payroll-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                unarchiveDeptPayroll(id);
            });
        });
    });
</script>
<?php include 'includes/footer.php'; ?>