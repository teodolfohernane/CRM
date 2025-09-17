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
// Fetch archived dept payrolls
$stmt = $conn->query("SELECT dp.*, u.name as user_name FROM dept_payroll dp JOIN tbluser u ON dp.user_id = u.id WHERE dp.status = 'archived' ORDER BY dp.settlement_week DESC, dp.id DESC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Summary cards
$total = count($rows);
$total_net = 0;
foreach ($rows as $row) {
    $pay = isset($row['pay']) ? floatval($row['pay']) : 0;
    $reimbursement = isset($row['reimbursement']) ? floatval($row['reimbursement']) : 0;
    // Fetch total deductions for this payroll
    $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
    $ded_stmt->execute([$row['id']]);
    $total_deductions = $ded_stmt->fetchColumn() ?: 0;
    $total_net += $pay + $reimbursement - $total_deductions;
}
include 'includes/header.php';
?>
<div class="mb-8">
    <a href="dept-payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Unconfirmed Payrolls
    </a>
    <h1 class="text-3xl font-bold theme-text">Archived Department Payrolls</h1>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="bg-blue-50 p-6 rounded-lg shadow flex flex-col items-center">
        <div class="text-2xl font-bold theme-text mb-1"><?php echo $total; ?></div>
        <div class="text-gray-600">Total Archived Payrolls</div>
    </div>
    <div class="bg-green-50 p-6 rounded-lg shadow flex flex-col items-center">
        <div class="text-2xl font-bold text-green-700 mb-1">$<?php echo number_format($total_net, 2); ?></div>
        <div class="text-gray-600">Total Net Pay</div>
    </div>
</div>
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Archived Payrolls</h2>
    <table class="min-w-full divide-y divide-gray-200">
        <thead>
            <tr>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Department User</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Settlement Week</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Pay</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Net Pay</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Paystub(s)</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($rows as $row): ?>
                <?php
                $pay = isset($row['pay']) ? floatval($row['pay']) : 0;
                $reimbursement = isset($row['reimbursement']) ? floatval($row['reimbursement']) : 0;
                // Fetch total deductions for this payroll
                $ded_stmt = $conn->prepare("SELECT SUM(amount) FROM dept_payroll_deductions WHERE payroll_id = ?");
                $ded_stmt->execute([$row['id']]);
                $total_deductions = $ded_stmt->fetchColumn() ?: 0;
                $net_pay = $pay + $reimbursement - $total_deductions;
                ?>
                <tr>
                    <td class="px-4 py-2 text-sm text-gray-700"><?php echo $row['id']; ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700"><?php echo htmlspecialchars($row['user_name']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700"><?php echo htmlspecialchars($row['department']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700"><?php echo htmlspecialchars($row['settlement_week']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700">$<?php echo number_format($pay, 2); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700 font-bold">$<?php echo number_format($net_pay, 2); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700"><?php echo htmlspecialchars($row['status']); ?></td>
                    <td class="px-4 py-2 text-sm text-gray-700">
                        <?php
                        $files = isset($row['paystub_files']) ? json_decode($row['paystub_files'], true) : [];
                        if ($files && is_array($files) && count($files) > 0) {
                            foreach ($files as $file) {
                                echo '<a href="../../' . htmlspecialchars($file) . '" target="_blank" class="text-blue-600 hover:underline">View</a><br>';
                            }
                        } elseif (!empty($row['paystub'])) {
                            echo '<a href="../../' . htmlspecialchars($row['paystub']) . '" target="_blank" class="text-blue-600 hover:underline">View</a>';
                        } else {
                            echo '<span class="text-gray-400">None</span>';
                        }
                        ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-700 whitespace-nowrap text-right font-medium space-x-2">
                        <a href="dept-payroll-view.php?id=<?php echo $row['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                        <a href="#" class="unarchive-payroll-btn text-blue-600 hover:text-blue-900" data-id="<?php echo $row['id']; ?>">Unarchive</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include 'includes/footer.php'; ?>
<script>
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('unarchive-payroll-btn')) {
            const id = e.target.getAttribute('data-id');
            if (confirm('Are you sure you want to unarchive this payroll?')) {
                fetch('../../ajax/unarchive_dept_payroll.php', {
                        method: 'POST',
                        headers: {},
                        body: new URLSearchParams({
                            id
                        })
                    })
                    .then(async response => {
                        const text = await response.text();
                        let data;
                        try {
                            data = JSON.parse(text);
                        } catch (e) {
                            alert('Server error: ' + text);
                            throw e;
                        }
                        if (data.success) {
                            alert('Payroll unarchived!');
                            window.location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch((err) => {
                        if (err && err.message) {
                            alert('An error occurred: ' + err.message);
                        } else {
                            alert('An unknown error occurred while unarchiving.');
                        }
                    });
            }
        }
    });
</script>