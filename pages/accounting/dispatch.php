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

require_once '../../config/db_connect.php';

include 'includes/header.php'; 
include 'includes/quote_of_the_day.php';
?>

<!-- Dispatch and Authority Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Dispatch and Authority</h1>
            <p class="text-gray-600">Monitor dispatch operations and authority status for the current month.</p>
        </div>
        <div class="flex items-center space-x-4">
            <select class="rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                <option value="<?php echo date('Y-m'); ?>"><?php echo date('F Y'); ?></option>
                <?php
                // Generate last 6 months options
                for ($i = 1; $i <= 6; $i++) {
                    $date = date('Y-m', strtotime("-$i months"));
                    echo "<option value='$date'>" . date('F Y', strtotime("-$i months")) . "</option>";
                }
                ?>
            </select>
            <button class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-download"></i>
                <span>Export Report</span>
            </button>
        </div>
    </div>
</div>

<!-- Summary metrics
<?php
// Summary metrics
$total_dispatches = $conn->query("SELECT COUNT(*) FROM tblpayroll WHERE status = 'Finalized'")->fetchColumn();
$total_authority = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions d JOIN tblpayroll p ON d.payroll_id = p.id WHERE d.description LIKE 'Authority%' AND p.status = 'Finalized'")->fetchColumn();
$total_dispatch = $conn->query("SELECT SUM(amount) FROM tblpayroll_deductions d JOIN tblpayroll p ON d.payroll_id = p.id WHERE d.description LIKE 'Dispatch%' AND p.status = 'Finalized'")->fetchColumn();
$unique_drivers = $conn->query("SELECT COUNT(DISTINCT driver_id) FROM tblpayroll WHERE status = 'Finalized'")->fetchColumn();
?>
-->

<!-- Monthly Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Finalized Dispatches Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Finalized Dispatches</h3>
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-truck text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2"><?= $total_dispatches ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>Finalized this year</span>
        </div>
    </div>
    <!-- Total Authority Deducted Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Authority Deducted</h3>
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-check-circle text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?= number_format($total_authority, 2) ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>All time</span>
        </div>
    </div>
    <!-- Total Dispatch Deducted Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Total Dispatch Deducted</h3>
            <div class="p-3 bg-yellow-100 rounded-full">
                <i class="fas fa-clock text-yellow-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2">$<?= number_format($total_dispatch, 2) ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>All time</span>
        </div>
    </div>
    <!-- Unique Drivers Paid Card -->
    <div class="theme-card rounded-xl shadow-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold theme-text">Unique Drivers Paid</h3>
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-user text-purple-600 text-xl"></i>
            </div>
        </div>
        <p class="text-3xl font-bold theme-text mb-2"><?= $unique_drivers ?></p>
        <div class="flex items-center text-sm text-green-600">
            <i class="fas fa-arrow-up mr-1"></i>
            <span>All time</span>
        </div>
    </div>
</div>

<!-- Dispatch and Authority Table -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Finalized Payroll Dispatch and Deductions</h2>
        <div class="flex space-x-2">
            <button class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-filter"></i>
                <span>Filter</span>
            </button>
            <button class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-sort"></i>
                <span>Sort</span>
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payroll ID</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Settlement Week</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract Gross</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Authority</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dispatch</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php
                $stmt = $conn->query("SELECT p.*, u.name as driver_name FROM tblpayroll p JOIN tbluser u ON p.driver_id = u.id WHERE p.status = 'Finalized' ORDER BY p.settlement_week DESC");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $authority_amount = 0;
                    $dispatch_amount = 0;

                    $deductions_stmt = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ? AND (description LIKE 'Authority%' OR description LIKE 'Dispatch%')");
                    $deductions_stmt->execute([$row['id']]);
                    $deductions_list = $deductions_stmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($deductions_list as $ded) {
                        if (strpos($ded['description'], 'Authority') !== false) {
                            $authority_amount = $ded['amount'];
                        }
                        if (strpos($ded['description'], 'Dispatch') !== false) {
                            $dispatch_amount = $ded['amount'];
                        }
                    }

                    echo '<tr>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['id']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['driver_name']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">' . htmlspecialchars($row['settlement_week']) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($row['contract_gross'], 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($authority_amount, 2) . '</td>';
                    echo '<td class="px-6 py-4 whitespace-nowrap">$' . number_format($dispatch_amount, 2) . '</td>';
                    echo '</tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- JavaScript for interactive features -->
<script>
    // Handle month selection
    document.querySelector('select').addEventListener('change', function(e) {
        // Add your month change logic here
        console.log('Selected month:', e.target.value);
    });

    // Handle table actions
    document.querySelectorAll('.table-actions button').forEach(button => {
        button.addEventListener('click', function(e) {
            // Add your action handling logic here
            e.preventDefault();
        });
    });

    // Initialize any additional interactive components
    document.addEventListener('DOMContentLoaded', function() {
        // Add your initialization code here
    });
</script>