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
include 'includes/quote_of_the_day.php';
// Fetch users for department payroll (accounting, dispatch, safety)
$users_stmt = $conn->query("SELECT id, name, user_type, department FROM tbluser WHERE user_type IN ('accounting', 'dispatch', 'safety') ORDER BY name ASC");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- Department Payroll Main Content -->
<div class="main-content p-6">
    <div class="mb-8">
        <h1 class="text-3xl font-bold theme-text">Department Payroll Setup</h1>
        <p class="text-gray-600">Set up a new payroll for a department user.</p>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-3xl mx-auto">
        <h2 class="text-xl font-semibold theme-text mb-4">Add New Department Payroll</h2>
        <form id="dept-payroll-form" class="space-y-6" enctype="multipart/form-data" method="POST" action="ajax/add_dept_payroll.php">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-b border-gray-200 pb-6">
                <div>
                    <label for="user_id" class="block text-sm font-medium text-gray-700">User</label>
                    <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                        <option value="">Select a User</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" data-department="<?php echo htmlspecialchars($user['department']); ?>">
                                <?php echo htmlspecialchars($user['name']) . ' - ' . ucfirst($user['user_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="settlement_week" class="block text-sm font-medium text-gray-700">Settlement Week</label>
                    <input type="date" id="settlement_week" name="settlement_week" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
                <div class="md:col-span-2">
                    <label for="department" class="block text-sm font-medium text-gray-700">Department</label>
                    <input type="text" id="department" name="department" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Manual Deductions</h3>
                        <div id="manual-deductions-container" class="space-y-2"></div>
                        <button type="button" id="add-manual-deduction-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Deduction</button>
                    </div>
                </div>
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Reimbursement (Addition)</h3>
                        <input type="number" step="any" min="0" name="reimbursement" id="reimbursement" class="block w-full rounded-md border-gray-300 shadow-sm p-2" placeholder="Enter reimbursement amount">
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Pay</h3>
                        <input type="number" step="any" min="0" name="pay" id="pay" class="block w-full rounded-md border-gray-300 shadow-sm p-2" placeholder="Enter pay amount" required>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Upload Paystub</h3>
                        <input type="file" name="paystub" id="paystub" accept="application/pdf,image/*" class="block w-full text-sm text-gray-700" style="padding: 0.5rem 0;" required>
                        <p class="text-xs text-gray-500 mt-1">Max file size: 10MB. PDF or image only.</p>
                    </div>
                </div>
            </div>
            <!-- Summary Section -->
            <div class="p-6 bg-gray-50 rounded-lg h-fit sticky top-8 mt-8 mb-4 max-w-lg mx-auto">
                <h3 class="text-xl font-semibold theme-text mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Contract Gross:</span>
                        <span id="summary-gross" class="font-bold theme-text">$0.00</span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Additions:</span>
                        <span id="summary-additions" class="font-bold text-green-600">$0.00</span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Deductions:</span>
                        <span id="summary-deductions" class="font-bold text-red-600">$7.00</span>
                    </div>
                    <hr class="my-3 border-t-2 border-dashed">
                    <div class="flex justify-between items-center text-2xl">
                        <span class="font-bold theme-text">Total Net Pay:</span>
                        <span id="summary-net" class="font-extrabold theme-primary">$-7.00</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-end pt-6 border-t border-gray-200">
                <button type="submit" class="theme-primary-bg text-white px-8 py-3 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2 text-lg font-bold">
                    <i class="fas fa-calculator"></i>
                    <span>Generate Payroll</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php
// Fetch up to 5 most recent pending department payrolls with user info
$payrolls = $conn->query("SELECT p.*, u.name as user_name, u.user_type FROM dept_payroll p JOIN tbluser u ON p.user_id = u.id WHERE p.status = 'pending' ORDER BY p.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-full mx-auto">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text mb-4">Department Payroll Records</h2>
        <div>
            <a href="dept-payroll-archive.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 mr-2">View All Archived</a>
            <a href="dept-payroll-list.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">View All Department Payroll</a>
        </div>
    </div>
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
                        // Calculate total deductions for this payroll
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
                                                                                                            echo $row['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($row['status'] === 'archived' ? 'bg-gray-100 text-gray-600' : 'bg-green-100 text-green-800');
                                                                                                            ?>"><?php echo ucfirst($row['status']); ?></span></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="dept-payroll-view.php?id=<?php echo $row['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                                <a href="dept-payroll-edit.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-900">Edit</a>
                                <a href="#" class="text-green-600 hover:text-green-900 confirm-dept-payroll-btn" data-id="<?php echo $row['id']; ?>">Confirm</a>
                                <a href="#" class="text-orange-600 hover:text-orange-900 archive-dept-payroll-btn" data-id="<?php echo $row['id']; ?>">Archive</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
// Fetch all finalized department payrolls with user info
$finalized_payrolls = $conn->query("SELECT p.*, u.name as user_name, u.user_type FROM dept_payroll p JOIN tbluser u ON p.user_id = u.id WHERE p.status = 'finalized' ORDER BY p.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-full mx-auto">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text mb-4">Finalized Payroll</h2>
        <a href="dept-payroll-finalized.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-list mr-2"></i> View All Finalized Payroll
        </a>
    </div>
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
                <?php if (empty($finalized_payrolls)): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-gray-400">No finalized payroll records found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($finalized_payrolls as $row):
                        // Calculate total deductions for this payroll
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
                            <td><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800"><?php echo ucfirst($row['status']); ?></span></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                <a href="dept-payroll-view.php?id=<?php echo $row['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
    // Autofill department when user is selected
    const userSelect = document.getElementById('user_id');
    const deptInput = document.getElementById('department');
    userSelect.addEventListener('change', function() {
        const selected = userSelect.options[userSelect.selectedIndex];
        const dept = selected.getAttribute('data-department') || '';
        deptInput.value = dept;
    });
    // Manual Deductions dynamic rows
    function addManualDeductionRow() {
        const container = document.getElementById('manual-deductions-container');
        const index = container.querySelectorAll('.dynamic-row').length;
        const row = document.createElement('div');
        row.className = 'flex items-center space-x-2 dynamic-row';
        row.innerHTML = `
        <input type="text" name="deductions[${index}][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Deduction Name" required>
        <input type="number" step="any" min="0" name="deductions[${index}][amount]" class="block w-1/3 rounded-md border-gray-300 shadow-sm p-2 deduction-amount" placeholder="Amount" required>
        <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
    `;
        container.appendChild(row);
        row.querySelector('.remove-row-btn').addEventListener('click', () => {
            row.remove();
            calculateSummary();
        });
        // Update summary when deduction amount changes
        row.querySelector('.deduction-amount').addEventListener('input', calculateSummary);
    }
    document.getElementById('add-manual-deduction-btn').addEventListener('click', addManualDeductionRow);

    // --- Summary Calculation ---
    function calculateSummary() {
        // Contract Gross = Pay
        const pay = parseFloat(document.getElementById('pay').value) || 0;
        // Total Additions = Reimbursement
        const reimbursement = parseFloat(document.getElementById('reimbursement').value) || 0;
        // Total Deductions = sum of manual deductions
        let totalDeductions = 0;
        document.querySelectorAll('.deduction-amount').forEach(input => {
            totalDeductions += parseFloat(input.value) || 0;
        });
        // Net Pay = Pay + Reimbursement - Deductions
        const netPay = pay + reimbursement - totalDeductions;
        // Update summary display
        document.getElementById('summary-gross').textContent = '$' + pay.toFixed(2);
        document.getElementById('summary-additions').textContent = '$' + reimbursement.toFixed(2);
        document.getElementById('summary-deductions').textContent = '$' + totalDeductions.toFixed(2);
        document.getElementById('summary-net').textContent = '$' + netPay.toFixed(2);
    }
    // Attach event listeners to update summary
    document.getElementById('pay').addEventListener('input', calculateSummary);
    document.getElementById('reimbursement').addEventListener('input', calculateSummary);
    // Initial calculation
    calculateSummary();

    // --- AJAX Form Submission ---
    const form = document.getElementById('dept-payroll-form');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="animate-spin mr-2">⏳</span>Saving...';
        const formData = new FormData(form);
        fetch('ajax/add_dept_payroll.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                let msgDiv = document.getElementById('dept-payroll-msg');
                if (msgDiv) msgDiv.remove();
                msgDiv = document.createElement('div');
                msgDiv.id = 'dept-payroll-msg';
                msgDiv.className = 'bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                if (data.success) {
                    msgDiv.textContent = 'Payroll saved successfully!';
                    form.reset();
                    calculateSummary();
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                    msgDiv.textContent = 'Error: ' + (data.message || 'Could not save payroll.');
                }
                form.parentElement.insertBefore(msgDiv, form);
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                let msgDiv = document.getElementById('dept-payroll-msg');
                if (msgDiv) msgDiv.remove();
                msgDiv = document.createElement('div');
                msgDiv.id = 'dept-payroll-msg';
                msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                msgDiv.textContent = 'Error: Could not save payroll. Please try again.';
                form.parentElement.insertBefore(msgDiv, form);
            });
    });

    // Archive Department Payroll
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
    // Attach event listener to Archive buttons
    // Use event delegation in case of dynamic rows

    // Confirm Department Payroll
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
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.archive-dept-payroll-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                archiveDeptPayroll(id);
            });
        });
        document.querySelectorAll('.confirm-dept-payroll-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                confirmDeptPayroll(id);
            });
        });
    });
</script>