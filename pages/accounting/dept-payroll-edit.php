<?php
require_once __DIR__ . '/../../config/db_connect.php';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: dept-payroll.php');
    exit;
}
$payroll_id = (int)$_GET['id'];
// Fetch payroll
$stmt = $conn->prepare("SELECT * FROM dept_payroll WHERE id = ?");
$stmt->execute([$payroll_id]);
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$payroll) {
    echo '<div class="p-8 text-center text-red-600 font-bold">Payroll not found.</div>';
    exit;
}
// Fetch users for dropdown
$users_stmt = $conn->query("SELECT id, name, user_type, department FROM tbluser WHERE user_type IN ('accounting', 'dispatch', 'safety') ORDER BY name ASC");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch deductions
$deductions = $conn->prepare("SELECT * FROM dept_payroll_deductions WHERE payroll_id = ?");
$deductions->execute([$payroll_id]);
$deductions_list = $deductions->fetchAll(PDO::FETCH_ASSOC);
$total_deductions = 0;
foreach ($deductions_list as $ded) {
    $total_deductions += $ded['amount'];
}
$net_pay = $payroll['pay'] + $payroll['reimbursement'] - $total_deductions;
?>
<div class="main-content p-6">
    <a href="dept-payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Department Payroll
    </a>
    <div class="theme-card rounded-xl shadow-lg p-6 mb-8 max-w-3xl mx-auto">
        <h2 class="text-2xl font-bold theme-text mb-4">Edit Department Payroll</h2>
        <form id="edit-dept-payroll-form" class="space-y-6" enctype="multipart/form-data" method="POST" action="ajax/edit_dept_payroll.php">
            <input type="hidden" name="payroll_id" value="<?php echo $payroll_id; ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-b border-gray-200 pb-6">
                <div>
                    <label for="user_id" class="block text-sm font-medium text-gray-700">User</label>
                    <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" required>
                        <option value="">Select a User</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" data-department="<?php echo htmlspecialchars($user['department']); ?>" <?php if ($user['id'] == $payroll['user_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($user['name']) . ' - ' . ucfirst($user['user_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="settlement_week" class="block text-sm font-medium text-gray-700">Settlement Week</label>
                    <input type="date" id="settlement_week" name="settlement_week" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="<?php echo htmlspecialchars($payroll['settlement_week']); ?>" required>
                </div>
                <div class="md:col-span-2">
                    <label for="department" class="block text-sm font-medium text-gray-700">Department</label>
                    <input type="text" id="department" name="department" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="<?php echo htmlspecialchars($payroll['department']); ?>" required>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Manual Deductions</h3>
                        <div id="manual-deductions-container" class="space-y-2">
                            <?php foreach ($deductions_list as $i => $ded): ?>
                                <div class="flex items-center space-x-2 dynamic-row">
                                    <input type="hidden" name="deductions[<?php echo $i; ?>][id]" value="<?php echo $ded['id']; ?>">
                                    <input type="text" name="deductions[<?php echo $i; ?>][description]" class="block w-2/3 rounded-md border-gray-300 shadow-sm p-2" placeholder="Deduction Name" value="<?php echo htmlspecialchars($ded['description']); ?>" required>
                                    <input type="number" step="any" min="0" name="deductions[<?php echo $i; ?>][amount]" class="block w-1/3 rounded-md border-gray-300 shadow-sm p-2 deduction-amount" placeholder="Amount" value="<?php echo htmlspecialchars($ded['amount']); ?>" required>
                                    <button type="button" class="remove-row-btn text-red-500 hover:text-red-700">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" id="add-manual-deduction-btn" class="mt-2 text-sm theme-text hover:underline">+ Add Deduction</button>
                    </div>
                </div>
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Reimbursement (Addition)</h3>
                        <input type="number" step="any" min="0" name="reimbursement" id="reimbursement" class="block w-full rounded-md border-gray-300 shadow-sm p-2" placeholder="Enter reimbursement amount" value="<?php echo htmlspecialchars($payroll['reimbursement']); ?>">
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Pay</h3>
                        <input type="number" step="any" min="0" name="pay" id="pay" class="block w-full rounded-md border-gray-300 shadow-sm p-2" placeholder="Enter pay amount" value="<?php echo htmlspecialchars($payroll['pay']); ?>" required>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold theme-text mb-2">Upload Paystub</h3>
                        <?php if ($payroll['paystub']): ?>
                            <a href="../../<?php echo htmlspecialchars($payroll['paystub']); ?>" target="_blank" class="text-blue-600 underline block mb-2">Download Current Paystub</a>
                        <?php endif; ?>
                        <input type="file" name="paystub" id="paystub" accept="application/pdf,image/*" class="block w-full text-sm text-gray-700" style="padding: 0.5rem 0;">
                        <p class="text-xs text-gray-500 mt-1">Max file size: 10MB. PDF or image only. Leave blank to keep current.</p>
                    </div>
                </div>
            </div>
            <!-- Summary Section -->
            <div class="p-6 bg-gray-50 rounded-lg h-fit sticky top-8 mt-8 mb-4 max-w-lg mx-auto">
                <h3 class="text-xl font-semibold theme-text mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Contract Gross:</span>
                        <span id="summary-gross" class="font-bold theme-text">$<?php echo number_format($payroll['pay'], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Additions:</span>
                        <span id="summary-additions" class="font-bold text-green-600">$<?php echo number_format($payroll['reimbursement'], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center text-lg">
                        <span class="font-medium text-gray-600">Total Deductions:</span>
                        <span id="summary-deductions" class="font-bold text-red-600">$<?php echo number_format($total_deductions, 2); ?></span>
                    </div>
                    <hr class="my-3 border-t-2 border-dashed">
                    <div class="flex justify-between items-center text-2xl">
                        <span class="font-bold theme-text">Total Net Pay:</span>
                        <span id="summary-net" class="font-extrabold <?php echo $net_pay < 0 ? 'text-red-600' : 'theme-primary'; ?>">$<?php echo number_format($net_pay, 2); ?></span>
                    </div>
                </div>
            </div>
            <div class="flex justify-end pt-6 border-t border-gray-200">
                <button type="submit" class="theme-primary-bg text-white px-8 py-3 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2 text-lg font-bold">
                    <i class="fas fa-save"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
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
        row.querySelector('.deduction-amount').addEventListener('input', calculateSummary);
    }
    document.getElementById('add-manual-deduction-btn').addEventListener('click', addManualDeductionRow);
    // Remove deduction row
    Array.from(document.querySelectorAll('.remove-row-btn')).forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.dynamic-row').remove();
            calculateSummary();
        });
    });
    // --- Summary Calculation ---
    function calculateSummary() {
        const pay = parseFloat(document.getElementById('pay').value) || 0;
        const reimbursement = parseFloat(document.getElementById('reimbursement').value) || 0;
        let totalDeductions = 0;
        document.querySelectorAll('.deduction-amount').forEach(input => {
            totalDeductions += parseFloat(input.value) || 0;
        });
        const netPay = pay + reimbursement - totalDeductions;
        document.getElementById('summary-gross').textContent = '$' + pay.toFixed(2);
        document.getElementById('summary-additions').textContent = '$' + reimbursement.toFixed(2);
        document.getElementById('summary-deductions').textContent = '$' + totalDeductions.toFixed(2);
        document.getElementById('summary-net').textContent = '$' + netPay.toFixed(2);
    }
    document.getElementById('pay').addEventListener('input', calculateSummary);
    document.getElementById('reimbursement').addEventListener('input', calculateSummary);
    calculateSummary();

    // --- AJAX Form Submission for Edit ---
    const form = document.getElementById('edit-dept-payroll-form');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="animate-spin mr-2">⏳</span>Saving...';
        const formData = new FormData(form);
        fetch('ajax/edit_dept_payroll.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                let msgDiv = document.getElementById('dept-payroll-edit-msg');
                if (msgDiv) msgDiv.remove();
                msgDiv = document.createElement('div');
                msgDiv.id = 'dept-payroll-edit-msg';
                msgDiv.className = 'bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                if (data.success) {
                    msgDiv.textContent = 'Payroll updated successfully!';
                    calculateSummary();
                } else {
                    msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                    msgDiv.textContent = 'Error: ' + (data.message || 'Could not update payroll.');
                }
                form.parentElement.insertBefore(msgDiv, form);
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
                let msgDiv = document.getElementById('dept-payroll-edit-msg');
                if (msgDiv) msgDiv.remove();
                msgDiv = document.createElement('div');
                msgDiv.id = 'dept-payroll-edit-msg';
                msgDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-center font-semibold';
                msgDiv.textContent = 'Error: Could not update payroll. Please try again.';
                form.parentElement.insertBefore(msgDiv, form);
            });
    });
</script>