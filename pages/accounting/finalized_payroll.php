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

// Get accounting user information
$user_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbluser WHERE id = ? AND user_type = 'accounting'");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: ../sign-in.php");
    exit();
}

// Handle date filtering
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-4 weeks'));
$end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('+1 week'));
$driver_filter = $_GET['driver_id'] ?? '';

// Get all drivers for filter dropdown
$drivers_stmt = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name ASC");
$drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build the query with optional driver filter
$query = "SELECT p.*, u.name as driver_name,
          CASE 
              WHEN p.finalized_by_type = 'admin' THEN a.name
              WHEN p.finalized_by_type = 'accounting' THEN u2.name
              ELSE 'Unknown'
          END as finalized_by_name
          FROM tblpayroll p 
          JOIN tbluser u ON p.driver_id = u.id 
          LEFT JOIN tbladmin a ON p.finalized_by = a.id AND p.finalized_by_type = 'admin'
          LEFT JOIN tbluser u2 ON p.finalized_by = u2.id AND p.finalized_by_type = 'accounting'
          WHERE p.status = 'Finalized' 
          AND p.finalized_at BETWEEN ? AND ?";

$params = [$start_date, $end_date];

// Add driver filter if selected
if (!empty($driver_filter)) {
    $query .= " AND p.driver_id = ?";
    $params[] = $driver_filter;
}

$query .= " ORDER BY p.finalized_at DESC";

// Get finalized payroll entries with filtering
$payroll_entries = $conn->prepare($query);
$payroll_entries->execute($params);
$payroll_entries = $payroll_entries->fetchAll();

// Calculate statistics
// Exclude Benjamin Dehne and Johnnie Jones from Total Gross and Total Net Pay, but include them in Total Deductions
$excluded_names = ['benjamin dehne', 'johnnie jones'];
$filtered_entries = array_filter($payroll_entries, function ($entry) use ($excluded_names) {
    $driver_name = strtolower(trim($entry['driver_name']));
    return !in_array($driver_name, $excluded_names);
});
$total_finalized = count($payroll_entries); // keep original count for display
$total_gross = array_sum(array_column($filtered_entries, 'contract_gross'));
$total_deductions = array_sum(array_column($payroll_entries, 'total_deductions')); // count all
$total_net = array_sum(array_column($filtered_entries, 'net_pay'));

// Format numbers for display
function formatNumber($number)
{
    if ($number >= 1000000) {
        return number_format($number / 1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number / 1000, 1) . 'K';
    }
    return number_format($number, 2);
}

include 'includes/header.php';
?>

<!-- Finalized Payroll Page Header -->
<div class="mb-8">
    <a href="payroll.php" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg shadow hover:bg-gray-200 transition mb-4">
        <i class="fas fa-arrow-left mr-2"></i> Back to Payroll
    </a>
    <h1 class="text-3xl font-bold theme-text">Finalized Payroll Entries</h1>
    <p class="text-gray-600">View all finalized payroll entries for drivers.</p>
</div>

<!-- Date Range Filter -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Filter Options</h2>
    <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
            <input type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2"
                id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
        </div>
        <div>
            <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
            <input type="date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2"
                id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
        </div>
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Driver</label>
            <select class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2"
                id="driver_id" name="driver_id">
                <option value="">All Drivers</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>"
                        <?php echo $driver['id'] == $driver_filter ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($driver['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="w-full theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
        </div>
        <div>
            <a href="finalized_payroll.php" class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                <i class="fas fa-times mr-1"></i> Clear
            </a>
        </div>
    </form>
    <div class="mt-3 text-sm text-gray-600">
        <?php
        $filter_text = "Showing payrolls finalized between " . date('M d, Y', strtotime($start_date)) . " and " . date('M d, Y', strtotime($end_date));
        if (!empty($driver_filter)) {
            $selected_driver = array_filter($drivers, function ($d) use ($driver_filter) {
                return $d['id'] == $driver_filter;
            });
            $driver_name = !empty($selected_driver) ? reset($selected_driver)['name'] : 'Unknown';
            $filter_text .= " for driver: " . htmlspecialchars($driver_name);
        }
        echo $filter_text;
        ?>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="theme-card rounded-xl shadow-lg p-6 bg-green-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-green-600 uppercase">Finalized Entries</p>
                <p class="text-2xl font-bold text-green-700"><?php echo formatNumber($total_finalized); ?></p>
            </div>
            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-green-600 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="theme-card rounded-xl shadow-lg p-6 bg-blue-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-blue-600 uppercase">Total Gross</p>
                <p class="text-2xl font-bold text-blue-700">$<?php echo formatNumber($total_gross); ?></p>
            </div>
            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-dollar-sign text-blue-600 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="theme-card rounded-xl shadow-lg p-6 bg-red-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-red-600 uppercase">Total Deductions</p>
                <p class="text-2xl font-bold text-red-700">$<?php echo formatNumber($total_deductions); ?></p>
            </div>
            <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-minus-circle text-red-600 text-xl"></i>
            </div>
        </div>
    </div>

    <div class="theme-card rounded-xl shadow-lg p-6 bg-purple-50">
        <div class="flex items-center">
            <div class="flex-1">
                <p class="text-sm font-medium text-purple-600 uppercase">Total Net Pay</p>
                <p class="text-2xl font-bold text-purple-700">$<?php echo formatNumber($total_net); ?></p>
            </div>
            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-hand-holding-usd text-purple-600 text-xl"></i>
            </div>
        </div>
    </div>
</div>

<!-- Finalized Payroll Entries Table -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-semibold theme-text">Finalized Payroll Entries</h2>
        <div class="flex space-x-2">
            <a href="../export_payroll.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>"
                class="inline-flex items-center px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                <i class="fas fa-file-export mr-2"></i> Export
            </a>
        </div>
    </div>

    <?php if (empty($payroll_entries)): ?>
        <div class="text-center py-12">
            <i class="fas fa-info-circle text-4xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">No finalized payroll entries found for this period.</p>
            <p class="text-gray-400 text-sm mt-2">Try adjusting the date range or check if payrolls have been finalized.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Driver</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contract Gross</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Additions</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deductions</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Net Pay</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Finalized Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Finalized By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($payroll_entries as $entry): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($entry['driver_name']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">$<?php echo number_format($entry['contract_gross'], 2); ?></div>
                            </td>
                            <?php
                            // Fetch live additions
                            $additions = $conn->prepare("SELECT amount FROM tblpayroll_additions WHERE payroll_id = ?");
                            $additions->execute([$entry['id']]);
                            $total_additions = 0;
                            foreach ($additions->fetchAll(PDO::FETCH_ASSOC) as $add) {
                                $total_additions += $add['amount'];
                            }
                            // Fetch summary deductions
                            $loan_rows = $conn->prepare("SELECT id, payment_amount FROM tblloan_payments WHERE payroll_id = ?");
                            $loan_rows->execute([$entry['id']]);
                            $loan_rows = $loan_rows->fetchAll(PDO::FETCH_ASSOC);
                            $toll_rows = $conn->prepare("SELECT id, total_amount, late_penalty FROM tbltolls_violations WHERE payroll_id = ?");
                            $toll_rows->execute([$entry['id']]);
                            $toll_rows = $toll_rows->fetchAll(PDO::FETCH_ASSOC);
                            $rental_rows = $conn->prepare("SELECT id, amount FROM truck_rental_payments WHERE payroll_id = ?");
                            $rental_rows->execute([$entry['id']]);
                            $rental_rows = $rental_rows->fetchAll(PDO::FETCH_ASSOC);
                            $lease_rows = $conn->prepare("SELECT id, amount FROM tbllease_purchase_payments WHERE payroll_id = ?");
                            $lease_rows->execute([$entry['id']]);
                            $lease_rows = $lease_rows->fetchAll(PDO::FETCH_ASSOC);
                            $total_deductions = 0;
                            foreach ($loan_rows as $loan) {
                                $total_deductions += $loan['payment_amount'];
                            }
                            foreach ($toll_rows as $toll) {
                                $total_deductions += $toll['total_amount'] + $toll['late_penalty'];
                            }
                            foreach ($rental_rows as $rental) {
                                $total_deductions += $rental['amount'];
                            }
                            foreach ($lease_rows as $lease) {
                                $total_deductions += $lease['amount'];
                            }
                            // Build list of summary descriptions
                            $summary_descriptions = [];
                            foreach ($loan_rows as $loan) {
                                $summary_descriptions[] = 'Loan Payment - ID: ' . $loan['id'];
                            }
                            foreach ($toll_rows as $toll) {
                                $summary_descriptions[] = 'Toll Payment - ID: ' . $toll['id'];
                            }
                            foreach ($rental_rows as $rental) {
                                $summary_descriptions[] = 'Rental Payment - ID: ' . $rental['id'];
                            }
                            foreach ($lease_rows as $lease) {
                                $summary_descriptions[] = 'Lease Payment - ID: ' . $lease['id'];
                            }
                            // Only add deductions from tblpayroll_deductions that are not summary items
                            $deductions = $conn->prepare("SELECT description, amount FROM tblpayroll_deductions WHERE payroll_id = ?");
                            $deductions->execute([$entry['id']]);
                            foreach ($deductions->fetchAll(PDO::FETCH_ASSOC) as $ded) {
                                if (!in_array($ded['description'], $summary_descriptions)) {
                                    $total_deductions += $ded['amount'];
                                }
                            }
                            $contract_gross = $entry['contract_gross'];
                            $net_pay = $contract_gross + $total_additions - $total_deductions;
                            ?>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-green-600">$<?php echo number_format($total_additions, 2); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-red-600">$<?php echo number_format($total_deductions, 2); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold <?php echo $net_pay >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                    $<?php echo number_format($net_pay, 2); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo date('M d, Y', strtotime($entry['finalized_at'])); ?></div>
                                <div class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($entry['finalized_at'])); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($entry['finalized_by_name']); ?></div>
                                <div class="text-xs text-gray-500">
                                    <?php echo ucfirst($entry['finalized_by_type'] ?? 'Unknown'); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <a href="view_payroll.php?id=<?php echo $entry['id']; ?>"
                                        class="text-indigo-600 hover:text-indigo-900">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </a>
                                    <button type="button" onclick="openSendPayStubModal(<?php echo $entry['id']; ?>)" class="text-green-600 hover:text-green-900 send-paystub-btn" data-payroll-id="<?php echo $entry['id']; ?>">
                                        <i class="fas fa-paper-plane mr-1"></i> Send
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal for uploading attachment -->
<div id="sendPayStubModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40 hidden">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md relative">
        <button onclick="closeSendPayStubModal()" class="absolute top-2 right-2 text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        <h3 class="text-lg font-semibold mb-4">Send Pay Stub & Upload Attachment</h3>
        <form id="sendPayStubForm" enctype="multipart/form-data">
            <input type="hidden" name="payroll_id" id="modalPayrollId" />
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Attachment (optional)</label>
                <input type="file" name="payroll_attachment" accept="application/pdf,image/*" class="block w-full text-sm text-gray-700" />
                <small class="text-gray-400">PDF, JPG, PNG, etc. Max 10MB.</small>
            </div>
            <div class="flex justify-end space-x-2 mt-6">
                <button type="button" onclick="closeSendPayStubModal()" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Send</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    // Send pay stub to driver
    function sendPayStub(payrollId) {
        if (!confirm('Are you sure you want to send this pay stub to the driver?')) {
            return;
        }

        // Disable the button to prevent double-clicking
        const button = document.querySelector(`[data-payroll-id="${payrollId}"]`);
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Sending...';
        button.disabled = true;

        fetch('../../ajax/send_paystub.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `payroll_id=${payrollId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Change button to show sent status
                    button.innerHTML = '<i class="fas fa-check mr-1"></i> Sent';
                    button.className = 'text-gray-500 cursor-not-allowed';
                    button.disabled = true;

                    // Show success message
                    alert(data.message);
                } else {
                    // Re-enable button on error
                    button.innerHTML = originalText;
                    button.disabled = false;
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Re-enable button on error
                button.innerHTML = originalText;
                button.disabled = false;
                alert('Error sending pay stub. Please try again.');
            });
    }

    // Check if pay stubs are already sent on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Get all payroll IDs from the table
        const payrollIds = Array.from(document.querySelectorAll('[data-payroll-id]'))
            .map(btn => btn.getAttribute('data-payroll-id'));

        if (payrollIds.length > 0) {
            // Check sent status for all payrolls
            fetch('../../ajax/check_paystub_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `payroll_ids=${JSON.stringify(payrollIds)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        data.sent_payrolls.forEach(payrollId => {
                            const button = document.querySelector(`[data-payroll-id="${payrollId}"]`);
                            if (button) {
                                button.innerHTML = '<i class="fas fa-check mr-1"></i> Sent';
                                button.className = 'text-gray-500 cursor-not-allowed';
                                button.disabled = true;
                            }
                        });
                    }
                })
                .catch(error => {
                    console.error('Error checking pay stub status:', error);
                });
        }
    });

    // Modal logic
    function openSendPayStubModal(payrollId) {
        document.getElementById('modalPayrollId').value = payrollId;
        document.getElementById('sendPayStubModal').classList.remove('hidden');
    }

    function closeSendPayStubModal() {
        document.getElementById('sendPayStubModal').classList.add('hidden');
    }

    // Intercept Send button
    const sendButtons = document.querySelectorAll('.send-paystub-btn');
    sendButtons.forEach(btn => {
        btn.onclick = function() {
            const payrollId = this.getAttribute('data-payroll-id');
            openSendPayStubModal(payrollId);
        };
    });

    // Handle form submit
    const sendPayStubForm = document.getElementById('sendPayStubForm');
    sendPayStubForm.onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(sendPayStubForm);
        const payrollId = formData.get('payroll_id');
        const sendBtn = document.querySelector(`[data-payroll-id="${payrollId}"]`);
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Sending...';
        sendBtn.disabled = true;
        fetch('../../ajax/send_paystub.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    sendBtn.innerHTML = '<i class="fas fa-check mr-1"></i> Sent';
                    sendBtn.className = 'text-gray-500 cursor-not-allowed';
                    sendBtn.disabled = true;
                    closeSendPayStubModal();
                    alert(data.message);
                } else {
                    sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Send';
                    sendBtn.disabled = false;
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Send';
                sendBtn.disabled = false;
                alert('Error sending pay stub. Please try again.');
            });
    };
</script>