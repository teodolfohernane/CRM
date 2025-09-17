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
// Handle filters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-4 weeks'));
$end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('+1 week'));
$user_filter = $_GET['user_id'] ?? '';
$department_filter = $_GET['department'] ?? '';
// Get all department users for filter dropdown
$users_stmt = $conn->query("SELECT id, name FROM tbluser WHERE user_type IN ('accounting', 'dispatch', 'safety') ORDER BY name ASC");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
// Build the query with optional filters
$query = "SELECT dp.*, u.name as user_name FROM dept_payroll dp JOIN tbluser u ON dp.user_id = u.id WHERE dp.status = 'finalized' AND dp.settlement_week BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if (!empty($user_filter)) {
    $query .= " AND dp.user_id = ?";
    $params[] = $user_filter;
}
if (!empty($department_filter)) {
    $query .= " AND dp.department = ?";
    $params[] = $department_filter;
}
$query .= " ORDER BY dp.settlement_week DESC, dp.id DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Summary cards
$total = count($rows);
$total_gross = 0;
$total_deductions = 0;
$total_net = 0;
foreach ($rows as $row) {
    $pay = floatval($row['pay']);
    $reimbursement = floatval($row['reimbursement']);
    // Fetch total deductions from dept_payroll_deductions table for this payroll
    $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
    $ded_stmt->execute([$row['id']]);
    $deductions = $ded_stmt->fetchColumn() ?: 0;
    $total_gross += $pay;
    $total_deductions += $deductions;
    $total_net += $pay + $reimbursement - $deductions;
}
include 'includes/header.php';
?>
<div class="mb-8">
    <a href="dept-payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Dept Payroll
    </a>
    <h1 class="text-3xl font-bold theme-text">All Finalized Payroll</h1>
</div>
<!-- Filter Form -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Filter Options</h2>
    <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
            <input type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
        </div>
        <div>
            <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
            <input type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
        </div>
        <div>
            <label for="user_id" class="block text-sm font-medium text-gray-700">Department User</label>
            <select class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" id="user_id" name="user_id">
                <option value="">All Users</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?php echo $user['id']; ?>" <?php echo $user['id'] == $user_filter ? 'selected' : ''; ?>><?php echo htmlspecialchars($user['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="department" class="block text-sm font-medium text-gray-700">Department</label>
            <input type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" id="department" name="department" value="<?php echo htmlspecialchars($department_filter); ?>">
        </div>
        <div>
            <button type="submit" class="w-full theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
        </div>
    </form>
    <div class="mt-3 text-sm text-gray-600">
        <?php
        $filter_text = "Showing finalized payrolls between " . date('M d, Y', strtotime($start_date)) . " and " . date('M d, Y', strtotime($end_date));
        if (!empty($user_filter)) {
            $selected_user = array_filter($users, function ($u) use ($user_filter) {
                return $u['id'] == $user_filter;
            });
            $user_name = !empty($selected_user) ? reset($selected_user)['name'] : 'Unknown';
            $filter_text .= " for user: " . htmlspecialchars($user_name);
        }
        if (!empty($department_filter)) {
            $filter_text .= " in department: " . htmlspecialchars($department_filter);
        }
        echo $filter_text;
        ?>
    </div>
</div>
<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="theme-card rounded-xl shadow-lg p-6 bg-blue-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-blue-600 uppercase">Finalized Entries</p>
                <p class="text-2xl font-bold text-blue-700"><?php echo $total; ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-blue-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 bg-yellow-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-yellow-600 uppercase">Total Gross</p>
                <p class="text-2xl font-bold text-yellow-700">$<?php echo number_format($total_gross, 2); ?></p>
            </div>
            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-coins text-yellow-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 bg-red-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-red-600 uppercase">Total Deductions</p>
                <p class="text-2xl font-bold text-red-700">$<?php echo number_format($total_deductions, 2); ?></p>
            </div>
            <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-minus-circle text-red-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 bg-green-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-green-600 uppercase">Total Net Pay</p>
                <p class="text-2xl font-bold text-green-700">$<?php echo number_format($total_net, 2); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-hand-holding-usd text-green-600 text-xl"></i>
            </div>
        </div>
    </div>
</div>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Finalized Payroll</h2>
    <table class="min-w-full divide-y divide-gray-200">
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
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="9" class="px-6 py-4 text-center text-gray-400">No finalized payroll records found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $row):
                    // Calculate total deductions for this payroll
                    $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
                    $ded_stmt->execute([$row['id']]);
                    $total_deductions = $ded_stmt->fetchColumn() ?: 0;
                    $net_pay = $row['pay'] + $row['reimbursement'] - $total_deductions;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['user_name']); ?></td>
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
<?php include 'includes/footer.php'; ?>

<!-- Payroll Details Modal -->
<div id="payrollDetailsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl p-8 relative">
        <button id="closePayrollModal" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-2xl">&times;</button>
        <h2 class="text-2xl font-bold theme-text mb-4">Department Payroll Details</h2>
        <div id="payrollDetailsContent" class="space-y-4">
            <!-- Populated by JS -->
        </div>
    </div>
</div>
<script>
    function formatCurrency(n) {
        return '$' + Number(n).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function renderPayrollDetails(row) {
        let additions = [];
        try {
            additions = JSON.parse(row.additions || '[]');
        } catch (e) {}
        let auto = {};
        try {
            auto = JSON.parse(row.auto_deductions || '{}');
        } catch (e) {}
        let manual = [];
        try {
            manual = JSON.parse(row.manual_deductions || '[]');
        } catch (e) {}
        let paystubs = [];
        try {
            paystubs = JSON.parse(row.paystub_files || '[]');
        } catch (e) {}
        let addTotal = additions.reduce((sum, a) => sum + Number(a.amount || 0), 0) + Number(row.reimbursement || 0);
        let autoTotal = Object.values(auto).reduce((sum, v) => sum + Number(v || 0), 0);
        let manualTotal = manual.reduce((sum, d) => sum + Number(d.amount || 0), 0);
        let deductionsTotal = autoTotal + manualTotal;
        let netPay = Number(row.pay) + addTotal - deductionsTotal;
        let html = `
<div class="mb-6 flex flex-col items-center justify-center">
  <div class="bg-green-100 border-2 border-green-400 rounded-xl px-8 py-4 shadow text-center">
    <div class="text-lg font-semibold text-green-700 mb-1">Total Net Pay</div>
    <div class="text-3xl font-extrabold text-green-900">${formatCurrency(netPay)}</div>
  </div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><span class="font-semibold text-gray-600">Department User:</span> <span class="theme-text">${row.user_name}</span></div>
  <div><span class="font-semibold text-gray-600">Department:</span> <span>${row.department}</span></div>
  <div><span class="font-semibold text-gray-600">Settlement Week:</span> <span>${row.settlement_week}</span></div>
  <div><span class="font-semibold text-gray-600">Status:</span> <span>${row.status}</span></div>
</div>
<hr class="my-3">
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div><span class="font-semibold text-gray-600">Pay:</span> <span>${formatCurrency(row.pay)}</span></div>
  <div><span class="font-semibold text-gray-600">Reimbursement:</span> <span>${formatCurrency(row.reimbursement)}</span></div>
  <div><span class="font-semibold text-gray-600">Total Additions:</span> <span>${formatCurrency(addTotal)}</span></div>
  <div><span class="font-semibold text-gray-600">Total Deductions:</span> <span>${formatCurrency(deductionsTotal)}</span></div>
</div>
<hr class="my-3">
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div>
    <span class="font-semibold text-gray-600">Additions:</span>
    <ul class="list-disc ml-6 mt-1">
      ${additions.length ? additions.map(a => `<li>${a.description}: <span class='text-green-700'>${formatCurrency(a.amount)}</span></li>`).join('') : '<li class="text-gray-400">None</li>'}
      <li>Reimbursement: <span class='text-green-700'>${formatCurrency(row.reimbursement)}</span></li>
    </ul>
  </div>
  <div>
    <span class="font-semibold text-gray-600">Auto Deductions:</span>
    <ul class="list-disc ml-6 mt-1">
      ${Object.keys(auto).length ? Object.entries(auto).map(([k,v]) => `<li>${k.replace(/_/g,' ').replace(/\b\w/g, l => l.toUpperCase())}: <span class='text-red-700'>${formatCurrency(v)}</span></li>`).join('') : '<li class="text-gray-400">None</li>'}
    </ul>
    <span class="font-semibold text-gray-600 block mt-2">Manual Deductions:</span>
    <ul class="list-disc ml-6 mt-1">
      ${manual.length ? manual.map(d => `<li>${d.description}: <span class='text-red-700'>${formatCurrency(d.amount)}</span></li>`).join('') : '<li class="text-gray-400">None</li>'}
    </ul>
  </div>
</div>
<hr class="my-3">
<div>
  <span class="font-semibold text-gray-600">Paystub(s):</span>
  <div class="flex flex-wrap gap-2 mt-1">
    ${paystubs.length ? paystubs.map(f => `<a href='../../${f}' target='_blank' class='theme-primary-bg text-white px-3 py-1 rounded hover:opacity-90'>View PDF</a>`).join('') : '<span class="text-gray-400">None</span>'}
  </div>
</div>
`;
        return html;
    }
    const modal = document.getElementById('payrollDetailsModal');
    const modalContent = document.getElementById('payrollDetailsContent');
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('view-payroll-btn')) {
            const row = JSON.parse(e.target.getAttribute('data-row'));
            modalContent.innerHTML = renderPayrollDetails(row);
            modal.classList.remove('hidden');
        }
        if (e.target.id === 'closePayrollModal' || (e.target === modal)) {
            modal.classList.add('hidden');
            modalContent.innerHTML = '';
        }
    });
</script>