<?php
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.cookie_lifetime', 28800);
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['admin_id'])) {
    $_SESSION['last_activity'] = time();
}
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    session_destroy();
    header("Location: ../sign-in.php");
    exit();
}
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 28800)) {
    session_destroy();
    header("Location: ../sign-in.php?timeout=1");
    exit();
}

require_once '../../config/db_connect.php';

$success_message = '';
$error_message = '';

// Handle form submission for creating new driver expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_expense') {
        $driver_id = $_POST['driver_id'] ?? '';
        $expense_items = $_POST['expense_items'] ?? [];

        if (empty($driver_id) || empty($expense_items)) {
            $error_message = "Please select a driver and add at least one expense item.";
        } else {
            try {
                // Get driver name
                $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'driver'");
                $stmt->execute([$driver_id]);
                $driver = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$driver) {
                    $error_message = "Invalid driver selected.";
                } else {
                    $conn->beginTransaction();

                    // Calculate week dates (Sunday to Saturday) based on EST
                    $timezone = new DateTimeZone('America/New_York'); // EST/EDT
                    $today = new DateTime('now', $timezone);
                    $week_start = clone $today;

                    // If today is Sunday, use today. Otherwise, go back to the most recent Sunday
                    if ($week_start->format('w') == 0) {
                        // Today is Sunday, use today
                    } else {
                        // Go back to the most recent Sunday
                        $week_start->modify('last sunday');
                    }

                    $week_end = clone $week_start;
                    $week_end->modify('+6 days');

                    // Calculate total amount
                    $total_amount = 0;
                    foreach ($expense_items as $item) {
                        if (!empty($item['name']) && !empty($item['amount'])) {
                            $total_amount += floatval($item['amount']);
                        }
                    }

                    // Insert driver expense record
                    $stmt = $conn->prepare("
                        INSERT INTO tbl_driver_expenses (driver_id, driver_name, week_start_date, week_end_date, total_amount, created_by)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $driver_id,
                        $driver['name'],
                        $week_start->format('Y-m-d'),
                        $week_end->format('Y-m-d'),
                        $total_amount,
                        $_SESSION['admin_id']
                    ]);

                    $expense_id = $conn->lastInsertId();

                    // Insert expense items
                    $stmt = $conn->prepare("
                        INSERT INTO tbl_driver_expense_items (driver_expense_id, expense_name, amount, is_repeated)
                        VALUES (?, ?, ?, ?)
                    ");

                    foreach ($expense_items as $item) {
                        if (!empty($item['name']) && !empty($item['amount'])) {
                            $stmt->execute([
                                $expense_id,
                                $item['name'],
                                $item['amount'],
                                isset($item['repeated']) ? 1 : 0
                            ]);
                        }
                    }

                    $conn->commit();
                    $success_message = "Driver expense created successfully!";
                }
            } catch (Exception $e) {
                $conn->rollBack();
                $error_message = "Error creating driver expense: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'repeat_expense') {
        $expense_id = $_POST['expense_id'] ?? '';

        if (empty($expense_id)) {
            $error_message = "Invalid expense ID.";
        } else {
            try {
                $conn->beginTransaction();

                // Get the original expense with repeated items
                $stmt = $conn->prepare("
                    SELECT de.*, dei.expense_name, dei.amount, dei.is_repeated
                    FROM tbl_driver_expenses de
                    JOIN tbl_driver_expense_items dei ON de.id = dei.driver_expense_id
                    WHERE de.id = ?
                ");
                $stmt->execute([$expense_id]);
                $original_expense = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($original_expense)) {
                    $error_message = "Expense not found.";
                } else {
                    $first_item = $original_expense[0];

                    // Calculate new week dates
                    $week_start = new DateTime($first_item['week_start_date']);
                    $week_start->modify('+1 week');
                    $week_end = clone $week_start;
                    $week_end->modify('+6 days');

                    // Calculate total amount for repeated items only
                    $total_amount = 0;
                    $repeated_items = [];
                    foreach ($original_expense as $item) {
                        if ($item['is_repeated']) {
                            $total_amount += floatval($item['amount']);
                            $repeated_items[] = $item;
                        }
                    }

                    if (empty($repeated_items)) {
                        $error_message = "No repeated items found to repeat.";
                    } else {
                        // Insert new driver expense record
                        $stmt = $conn->prepare("
                            INSERT INTO tbl_driver_expenses (driver_id, driver_name, week_start_date, week_end_date, total_amount, status, created_by)
                            VALUES (?, ?, ?, ?, ?, 'active', ?)
                        ");
                        $stmt->execute([
                            $first_item['driver_id'],
                            $first_item['driver_name'],
                            $week_start->format('Y-m-d'),
                            $week_end->format('Y-m-d'),
                            $total_amount,
                            $_SESSION['admin_id']
                        ]);

                        $new_expense_id = $conn->lastInsertId();

                        // Insert repeated expense items
                        $stmt = $conn->prepare("
                            INSERT INTO tbl_driver_expense_items (driver_expense_id, expense_name, amount, is_repeated)
                            VALUES (?, ?, ?, ?)
                        ");

                        foreach ($repeated_items as $item) {
                            $stmt->execute([
                                $new_expense_id,
                                $item['expense_name'],
                                $item['amount'],
                                1
                            ]);
                        }

                        // Mark original expense as repeated
                        $stmt = $conn->prepare("UPDATE tbl_driver_expenses SET status = 'repeated' WHERE id = ?");
                        $stmt->execute([$expense_id]);

                        $conn->commit();
                        $success_message = "Expense repeated successfully for the new week!";
                    }
                }
            } catch (Exception $e) {
                $conn->rollBack();
                $error_message = "Error repeating expense: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'update_status') {
        $expense_id = $_POST['expense_id'] ?? '';
        $status = $_POST['status'] ?? '';

        if (empty($expense_id) || empty($status)) {
            $error_message = "Invalid parameters.";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE tbl_driver_expenses SET status = ? WHERE id = ?");
                $stmt->execute([$status, $expense_id]);
                $success_message = "Status updated successfully!";
            } catch (Exception $e) {
                $error_message = "Error updating status: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'edit_expense') {
        $expense_id = $_POST['expense_id'] ?? '';
        $expense_items = $_POST['expense_items'] ?? [];

        if (empty($expense_id) || empty($expense_items)) {
            $error_message = "Please provide expense ID and at least one expense item.";
        } else {
            try {
                $conn->beginTransaction();

                // Get existing expense details
                $stmt = $conn->prepare("SELECT * FROM tbl_driver_expenses WHERE id = ?");
                $stmt->execute([$expense_id]);
                $expense = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$expense) {
                    $error_message = "Expense not found.";
                } else {
                    // Calculate new total amount
                    $total_amount = 0;
                    foreach ($expense_items as $item) {
                        if (!empty($item['name']) && !empty($item['amount'])) {
                            $total_amount += floatval($item['amount']);
                        }
                    }

                    // Update main expense record
                    $stmt = $conn->prepare("UPDATE tbl_driver_expenses SET total_amount = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$total_amount, $expense_id]);

                    // Delete existing expense items
                    $stmt = $conn->prepare("DELETE FROM tbl_driver_expense_items WHERE driver_expense_id = ?");
                    $stmt->execute([$expense_id]);

                    // Insert updated expense items
                    $stmt = $conn->prepare("
                        INSERT INTO tbl_driver_expense_items (driver_expense_id, expense_name, amount, is_repeated)
                        VALUES (?, ?, ?, ?)
                    ");

                    foreach ($expense_items as $item) {
                        if (!empty($item['name']) && !empty($item['amount'])) {
                            $stmt->execute([
                                $expense_id,
                                $item['name'],
                                $item['amount'],
                                isset($item['repeated']) ? 1 : 0
                            ]);
                        }
                    }

                    $conn->commit();
                    $success_message = "Expense updated successfully!";
                }
            } catch (Exception $e) {
                $conn->rollBack();
                $error_message = "Error updating expense: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'delete_expense') {
        $expense_id = $_POST['expense_id'] ?? '';

        if (empty($expense_id)) {
            $error_message = "Invalid expense ID.";
        } else {
            try {
                $conn->beginTransaction();

                // Delete expense items first (due to foreign key constraint)
                $stmt = $conn->prepare("DELETE FROM tbl_driver_expense_items WHERE driver_expense_id = ?");
                $stmt->execute([$expense_id]);

                // Delete main expense record
                $stmt = $conn->prepare("DELETE FROM tbl_driver_expenses WHERE id = ?");
                $stmt->execute([$expense_id]);

                $conn->commit();
                $success_message = "Expense deleted successfully!";
            } catch (Exception $e) {
                $conn->rollBack();
                $error_message = "Error deleting expense: " . $e->getMessage();
            }
        }
    }
}

// Function to automatically create repeated expenses for the current week
function createRepeatedExpensesForCurrentWeek($conn)
{
    $timezone = new DateTimeZone('America/New_York'); // EST/EDT
    $today = new DateTime('now', $timezone);
    $current_week_start = clone $today;

    // If today is Sunday, use today. Otherwise, go back to the most recent Sunday
    if ($current_week_start->format('w') == 0) {
        // Today is Sunday, use today
    } else {
        // Go back to the most recent Sunday
        $current_week_start->modify('last sunday');
    }

    $current_week_end = clone $current_week_start;
    $current_week_end->modify('+6 days');

    try {
        // Check if we already processed repeated expenses for this week
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM tbl_driver_expenses 
            WHERE week_start_date = ? AND status = 'active' AND is_repeated_expense = 1
        ");
        $stmt->execute([$current_week_start->format('Y-m-d')]);
        $existing_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($existing_count > 0) {
            return; // Already processed this week
        }

        // Get all repeated expense items from previous weeks
        $stmt = $conn->prepare("
            SELECT 
                dei.driver_expense_id,
                dei.expense_name,
                dei.amount,
                dei.is_repeated,
                de.driver_id,
                de.week_start_date
            FROM tbl_driver_expense_items dei
            JOIN tbl_driver_expenses de ON dei.driver_expense_id = de.id
            WHERE dei.is_repeated = 1 
            AND de.week_start_date < ?
            AND de.status = 'active'
        ");
        $stmt->execute([$current_week_start->format('Y-m-d')]);
        $repeated_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($repeated_items)) {
            return; // No repeated items to process
        }

        // Group repeated items by driver
        $driver_expenses = [];
        foreach ($repeated_items as $item) {
            $driver_id = $item['driver_id'];
            if (!isset($driver_expenses[$driver_id])) {
                $driver_expenses[$driver_id] = [];
            }
            $driver_expenses[$driver_id][] = $item;
        }

        // Create new expenses for each driver with repeated items
        foreach ($driver_expenses as $driver_id => $items) {
            $conn->beginTransaction();

            try {
                // Calculate total amount for this driver's repeated items
                $total_amount = 0;
                foreach ($items as $item) {
                    $total_amount += floatval($item['amount']);
                }

                // Create new expense record
                $stmt = $conn->prepare("
                    INSERT INTO tbl_driver_expenses (
                        driver_id, week_start_date, week_end_date, total_amount, 
                        status, created_at, updated_at, is_repeated_expense
                    ) VALUES (?, ?, ?, ?, 'active', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, 1)
                ");
                $stmt->execute([
                    $driver_id,
                    $current_week_start->format('Y-m-d'),
                    $current_week_end->format('Y-m-d'),
                    $total_amount
                ]);

                $new_expense_id = $conn->lastInsertId();

                // Create expense items
                $stmt = $conn->prepare("
                    INSERT INTO tbl_driver_expense_items (
                        driver_expense_id, expense_name, amount, is_repeated, created_at
                    ) VALUES (?, ?, ?, 1, CURRENT_TIMESTAMP)
                ");

                foreach ($items as $item) {
                    $stmt->execute([
                        $new_expense_id,
                        $item['expense_name'],
                        $item['amount']
                    ]);
                }

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
                error_log("Error creating repeated expense for driver $driver_id: " . $e->getMessage());
            }
        }
    } catch (Exception $e) {
        error_log("Error in createRepeatedExpensesForCurrentWeek: " . $e->getMessage());
    }
}

// Call the function to create repeated expenses for current week
createRepeatedExpensesForCurrentWeek($conn);

// Get all drivers
$drivers = [];
try {
    $stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name");
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading drivers: " . $e->getMessage();
}

// Get all driver expenses
$driver_expenses = [];
try {
    $stmt = $conn->prepare("
        SELECT de.*, 
               COUNT(dei.id) as item_count,
               SUM(CASE WHEN dei.is_repeated = 1 THEN 1 ELSE 0 END) as repeated_count
        FROM tbl_driver_expenses de
        LEFT JOIN tbl_driver_expense_items dei ON de.id = dei.driver_expense_id
        GROUP BY de.id
        ORDER BY 
            CASE de.status
                WHEN 'active' THEN 1
                WHEN 'expired' THEN 2
                WHEN 'repeated' THEN 3
            END,
            de.week_start_date DESC
    ");
    $stmt->execute();
    $driver_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Error loading driver expenses: " . $e->getMessage();
}

// Check for expired expenses (Sunday reset) based on EST
$timezone = new DateTimeZone('America/New_York'); // EST/EDT
$today = new DateTime('now', $timezone);
$current_week_start = clone $today;

// If today is Sunday, use today. Otherwise, go back to the most recent Sunday
if ($current_week_start->format('w') == 0) {
    // Today is Sunday, use today
} else {
    // Go back to the most recent Sunday
    $current_week_start->modify('last sunday');
}

try {
    $stmt = $conn->prepare("
        UPDATE tbl_driver_expenses 
        SET status = 'expired' 
        WHERE status = 'active' 
        AND week_end_date < ?
    ");
    $stmt->execute([$today->format('Y-m-d')]);
} catch (Exception $e) {
    // Silently handle error
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Expense Management - Accounting</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="bg-slate-50">
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-1 ml-64 p-6">
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-slate-800 mb-2">Driver Expense Management</h1>
                <p class="text-slate-600">Create and manage driver expenses with weekly reset functionality.</p>
            </div>

            <?php if (!empty($success_message)): ?>
                <div class="bg-emerald-100 border border-emerald-400 text-emerald-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <!-- Create New Driver Expense Form -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-semibold text-slate-800 mb-4">Create New Driver Expense</h2>

                <form id="expenseForm" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="create_expense">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Select Driver</label>
                            <select name="driver_id" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Choose a driver...</option>
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Week Period</label>
                            <div class="text-sm text-slate-600 bg-slate-100 px-3 py-2 rounded-md">
                                <?php
                                $timezone = new DateTimeZone('America/New_York'); // EST/EDT
                                $display_today = new DateTime('now', $timezone);
                                $week_start = clone $display_today;

                                // If today is Sunday, use today. Otherwise, go back to the most recent Sunday
                                if ($week_start->format('w') == 0) {
                                    // Today is Sunday, use today
                                } else {
                                    // Go back to the most recent Sunday
                                    $week_start->modify('last sunday');
                                }

                                $week_end = clone $week_start;
                                $week_end->modify('+6 days');
                                echo $week_start->format('M d, Y') . ' - ' . $week_end->format('M d, Y');
                                ?>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Expense Items</label>
                        <div id="expenseItems" class="space-y-3">
                            <div class="expense-item flex gap-3 items-end">
                                <div class="flex-1">
                                    <input type="text" name="expense_items[0][name]" placeholder="Expense name" required
                                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="w-32">
                                    <input type="number" name="expense_items[0][amount]" placeholder="Amount" step="0.01" required
                                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div class="flex items-center">
                                    <input type="checkbox" name="expense_items[0][repeated]" id="repeated_0" class="mr-2">
                                    <label for="repeated_0" class="text-sm text-slate-700">Repeated</label>
                                </div>
                                <button type="button" class="remove-item bg-red-500 text-white px-3 py-2 rounded-md hover:bg-red-600" style="display: none;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>

                        <button type="button" id="addExpenseItem" class="mt-3 bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
                            <i class="fas fa-plus mr-2"></i>Add Expense Item
                        </button>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-emerald-500 text-white px-6 py-2 rounded-md hover:bg-emerald-600">
                            <i class="fas fa-save mr-2"></i>Create Expense
                        </button>
                    </div>
                </form>
            </div>

            <!-- Driver Expenses List -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-slate-800 mb-4">Driver Expenses</h2>

                <?php if (empty($driver_expenses)): ?>
                    <div class="text-center py-8 text-slate-500">
                        <i class="fas fa-inbox text-4xl mb-4"></i>
                        <p>No driver expenses found.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full table-auto">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Driver</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Week Period</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Total Amount</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Items</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Status</th>
                                    <th class="px-4 py-3 text-left text-sm font-medium text-slate-700">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($driver_expenses as $expense): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 text-sm text-slate-900">
                                            <?php echo htmlspecialchars($expense['driver_name']); ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <?php
                                            $start = new DateTime($expense['week_start_date']);
                                            $end = new DateTime($expense['week_end_date']);
                                            echo $start->format('M d') . ' - ' . $end->format('M d, Y');
                                            ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium text-slate-900">
                                            $<?php echo number_format($expense['total_amount'], 2); ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-slate-700">
                                            <?php echo $expense['item_count']; ?> items
                                            <?php if ($expense['repeated_count'] > 0): ?>
                                                <span class="text-blue-600">(<?php echo $expense['repeated_count']; ?> repeated)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <?php
                                            $status_colors = [
                                                'active' => 'bg-green-100 text-green-800',
                                                'expired' => 'bg-red-100 text-red-800',
                                                'repeated' => 'bg-blue-100 text-blue-800'
                                            ];
                                            $status_color = $status_colors[$expense['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $status_color; ?>">
                                                <?php echo ucfirst($expense['status']); ?>
                                            </span>
                                            <?php if ($expense['is_repeated_expense']): ?>
                                                <span class="ml-2 px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-800">
                                                    Auto-Repeated
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <div class="flex space-x-2">
                                                <button onclick="viewExpense(<?php echo $expense['id']; ?>)"
                                                    class="text-blue-600 hover:text-blue-800">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button onclick="editExpense(<?php echo $expense['id']; ?>)"
                                                    class="text-emerald-600 hover:text-emerald-800"
                                                    title="Edit expense">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="deleteExpense(<?php echo $expense['id']; ?>)"
                                                    class="text-red-600 hover:text-red-800"
                                                    title="Delete expense">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php if ($expense['status'] === 'expired' && $expense['repeated_count'] > 0): ?>
                                                    <button onclick="repeatExpense(<?php echo $expense['id']; ?>)"
                                                        class="text-purple-600 hover:text-purple-800"
                                                        title="Repeat repeated items for new week">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- View Expense Modal -->
    <div id="viewExpenseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-slate-800">Expense Details</h3>
                        <button onclick="closeViewModal()" class="text-slate-400 hover:text-slate-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div id="expenseDetails"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Expense Modal -->
    <div id="editExpenseModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-slate-800">Edit Expense</h3>
                        <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <form id="editExpenseForm" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="edit_expense">
                        <input type="hidden" name="expense_id" id="editExpenseId">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Driver</label>
                                <div id="editDriverName" class="w-full px-3 py-2 bg-slate-100 border border-slate-300 rounded-md text-slate-700"></div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-2">Week Period</label>
                                <div id="editWeekPeriod" class="w-full px-3 py-2 bg-slate-100 border border-slate-300 rounded-md text-slate-700"></div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Expense Items</label>
                            <div id="editExpenseItems" class="space-y-3">
                                <!-- Dynamic expense items will be loaded here -->
                            </div>

                            <button type="button" id="addEditExpenseItem" class="mt-3 bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                <i class="fas fa-plus mr-2"></i>Add Expense Item
                            </button>
                        </div>

                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeEditModal()" class="bg-slate-500 text-white px-6 py-2 rounded-md hover:bg-slate-600">
                                Cancel
                            </button>
                            <button type="submit" class="bg-emerald-500 text-white px-6 py-2 rounded-md hover:bg-emerald-600">
                                <i class="fas fa-save mr-2"></i>Update Expense
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let itemCount = 1;

            // Add expense item
            const addExpenseItemBtn = document.getElementById('addExpenseItem');
            if (addExpenseItemBtn) {
                addExpenseItemBtn.addEventListener('click', function() {
                    const container = document.getElementById('expenseItems');
                    const newItem = document.createElement('div');
                    newItem.className = 'expense-item flex gap-3 items-end';
                    newItem.innerHTML = `
                        <div class="flex-1">
                            <input type="text" name="expense_items[${itemCount}][name]" placeholder="Expense name" required 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="w-32">
                            <input type="number" name="expense_items[${itemCount}][amount]" placeholder="Amount" step="0.01" required 
                                   class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" name="expense_items[${itemCount}][repeated]" id="repeated_${itemCount}" class="mr-2">
                            <label for="repeated_${itemCount}" class="text-sm text-slate-700">Repeated</label>
                        </div>
                        <button type="button" class="remove-item bg-red-500 text-white px-3 py-2 rounded-md hover:bg-red-600">
                            <i class="fas fa-trash"></i>
                        </button>
                    `;
                    container.appendChild(newItem);
                    itemCount++;

                    // Show remove buttons for all items except the first
                    document.querySelectorAll('.remove-item').forEach(btn => {
                        btn.style.display = 'block';
                    });
                });
            }

            // Remove expense item
            document.addEventListener('click', function(e) {
                if (e.target.closest('.remove-item')) {
                    const item = e.target.closest('.expense-item');
                    item.remove();

                    // Hide remove button if only one item remains
                    if (document.querySelectorAll('.expense-item').length === 1) {
                        document.querySelector('.remove-item').style.display = 'none';
                    }
                }
            });

            // Auto-hide success/error messages
            setTimeout(function() {
                const messages = document.querySelectorAll('.bg-emerald-100, .bg-red-100');
                messages.forEach(msg => {
                    msg.style.display = 'none';
                });
            }, 5000);
        });

        // View expense details
        function viewExpense(expenseId) {
            fetch(`ajax/get_driver_expense_details.php?expense_id=${expenseId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('expenseDetails').innerHTML = data.html;
                        document.getElementById('viewExpenseModal').classList.remove('hidden');
                    } else {
                        alert('Error loading expense details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading expense details');
                });
        }

        // Close view modal
        function closeViewModal() {
            document.getElementById('viewExpenseModal').classList.add('hidden');
        }

        // Edit expense
        function editExpense(expenseId) {
            fetch(`ajax/get_driver_expense_details.php?expense_id=${expenseId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateEditModal(expenseId, data);
                        document.getElementById('editExpenseModal').classList.remove('hidden');
                    } else {
                        alert('Error loading expense details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading expense details');
                });
        }

        // Populate edit modal with expense data
        function populateEditModal(expenseId, data) {
            // Parse the HTML to extract data
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = data.html;

            // Set expense ID
            document.getElementById('editExpenseId').value = expenseId;

            // Extract driver name and week period from the HTML
            const driverElements = tempDiv.querySelectorAll('p.text-sm.text-slate-900');
            if (driverElements.length >= 2) {
                document.getElementById('editDriverName').textContent = driverElements[0].textContent;
                document.getElementById('editWeekPeriod').textContent = driverElements[1].textContent;
            }

            // Get expense items from the AJAX call
            fetch(`ajax/get_edit_expense_items.php?expense_id=${expenseId}`)
                .then(response => response.json())
                .then(itemsData => {
                    if (itemsData.success) {
                        loadEditExpenseItems(itemsData.items);
                    }
                });
        }

        // Load expense items into edit modal
        function loadEditExpenseItems(items) {
            const container = document.getElementById('editExpenseItems');
            container.innerHTML = '';
            editItemCount = 0;

            items.forEach((item, index) => {
                addEditExpenseItem(item.expense_name, item.amount, item.is_repeated);
            });

            // Add one empty item if no items exist
            if (items.length === 0) {
                addEditExpenseItem('', '', false);
            }
        }

        // Close edit modal
        function closeEditModal() {
            document.getElementById('editExpenseModal').classList.add('hidden');
        }

        // Repeat expense
        function repeatExpense(expenseId) {
            if (confirm('Are you sure you want to repeat the repeated items for the new week?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="repeat_expense">
                    <input type="hidden" name="expense_id" value="${expenseId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Delete expense
        function deleteExpense(expenseId) {
            if (confirm('Are you sure you want to delete this expense? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_expense">
                    <input type="hidden" name="expense_id" value="${expenseId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Variables for edit modal
        let editItemCount = 0;

        // Add expense item in edit modal
        function addEditExpenseItem(name = '', amount = '', repeated = false) {
            const container = document.getElementById('editExpenseItems');
            const newItem = document.createElement('div');
            newItem.className = 'expense-item flex gap-3 items-end';
            newItem.innerHTML = `
                <div class="flex-1">
                    <input type="text" name="expense_items[${editItemCount}][name]" placeholder="Expense name" required 
                           value="${name}" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="w-32">
                    <input type="number" name="expense_items[${editItemCount}][amount]" placeholder="Amount" step="0.01" required 
                           value="${amount}" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="expense_items[${editItemCount}][repeated]" id="edit_repeated_${editItemCount}" 
                           class="mr-2" ${repeated ? 'checked' : ''}>
                    <label for="edit_repeated_${editItemCount}" class="text-sm text-slate-700">Repeated</label>
                </div>
                <button type="button" class="remove-edit-item bg-red-500 text-white px-3 py-2 rounded-md hover:bg-red-600" 
                        ${editItemCount === 0 ? 'style="display: none;"' : ''}>
                    <i class="fas fa-trash"></i>
                </button>
            `;
            container.appendChild(newItem);
            editItemCount++;

            // Show remove buttons for all items except the first if there are multiple items
            if (editItemCount > 1) {
                document.querySelectorAll('.remove-edit-item').forEach(btn => {
                    btn.style.display = 'block';
                });
            }
        }

        // Handle edit modal events in the existing DOMContentLoaded
        // Add edit expense item button
        const addEditExpenseItemBtn = document.getElementById('addEditExpenseItem');
        if (addEditExpenseItemBtn) {
            addEditExpenseItemBtn.addEventListener('click', function() {
                addEditExpenseItem();
            });
        }

        // Remove edit expense item
        document.addEventListener('click', function(e) {
            if (e.target.closest('.remove-edit-item')) {
                const item = e.target.closest('.expense-item');
                item.remove();

                // Hide remove button if only one item remains
                if (document.querySelectorAll('#editExpenseItems .expense-item').length === 1) {
                    const remainingBtn = document.querySelector('.remove-edit-item');
                    if (remainingBtn) remainingBtn.style.display = 'none';
                }
            }
        });
    </script>
</body>

</html>