<?php
session_start();
require_once '../../../config/db_connect.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'accounting') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$expense_id = $_GET['expense_id'] ?? '';

if (empty($expense_id)) {
    echo json_encode(['success' => false, 'message' => 'Expense ID required']);
    exit();
}

try {
    // Get expense details
    $stmt = $conn->prepare("
        SELECT de.*, u.name as driver_name
        FROM tbl_driver_expenses de
        JOIN tbluser u ON de.driver_id = u.id
        WHERE de.id = ?
    ");
    $stmt->execute([$expense_id]);
    $expense = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$expense) {
        echo json_encode(['success' => false, 'message' => 'Expense not found']);
        exit();
    }

    // Get expense items
    $stmt = $conn->prepare("
        SELECT * FROM tbl_driver_expense_items 
        WHERE driver_expense_id = ? 
        ORDER BY created_at ASC
    ");
    $stmt->execute([$expense_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generate HTML
    $html = '
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700">Driver</label>
                <p class="text-sm text-slate-900">' . htmlspecialchars($expense['driver_name']) . '</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Status</label>
                <span class="px-2 py-1 text-xs font-medium rounded-full ';

    switch ($expense['status']) {
        case 'active':
            $html .= 'bg-green-100 text-green-800';
            break;
        case 'expired':
            $html .= 'bg-red-100 text-red-800';
            break;
        case 'repeated':
            $html .= 'bg-blue-100 text-blue-800';
            break;
        default:
            $html .= 'bg-gray-100 text-gray-800';
    }

    $html .= '">' . ucfirst($expense['status']) . '</span>
            </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700">Week Period</label>
                <p class="text-sm text-slate-900">' . date('M d, Y', strtotime($expense['week_start_date'])) . ' - ' . date('M d, Y', strtotime($expense['week_end_date'])) . '</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Total Amount</label>
                <p class="text-sm font-medium text-slate-900">$' . number_format($expense['total_amount'], 2) . '</p>
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Expense Items</label>
            <div class="bg-slate-50 rounded-lg p-4">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left text-sm font-medium text-slate-700 pb-2">Item</th>
                            <th class="text-left text-sm font-medium text-slate-700 pb-2">Amount</th>
                            <th class="text-left text-sm font-medium text-slate-700 pb-2">Repeated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">';

    foreach ($items as $item) {
        $html .= '
                        <tr>
                            <td class="py-2 text-sm text-slate-900">' . htmlspecialchars($item['expense_name']) . '</td>
                            <td class="py-2 text-sm text-slate-900">$' . number_format($item['amount'], 2) . '</td>
                            <td class="py-2 text-sm text-slate-900">' . ($item['is_repeated'] ? '<span class="text-blue-600"><i class="fas fa-check"></i></span>' : '<span class="text-slate-400"><i class="fas fa-times"></i></span>') . '</td>
                        </tr>';
    }

    $html .= '
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700">Created</label>
                <p class="text-sm text-slate-900">' . date('M d, Y g:i A', strtotime($expense['created_at'])) . '</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Last Updated</label>
                <p class="text-sm text-slate-900">' . date('M d, Y g:i A', strtotime($expense['updated_at'])) . '</p>
            </div>
        </div>
    </div>';

    echo json_encode(['success' => true, 'html' => $html]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error loading expense details: ' . $e->getMessage()]);
}
