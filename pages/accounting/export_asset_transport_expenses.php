<?php
// Include the database connection
require_once '../../config/db_connect.php';

// Fetch asset transport expenses for the current month
$current_year = date('Y');
$current_month = date('m');
$stmt = $conn->prepare(
    "SELECT * FROM tblasset_transport_expenses WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? ORDER BY expense_date DESC"
);
$stmt->execute([$current_year, $current_month]);
$asset_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers for CSV download
$filename = "asset_transport_expenses_" . date('Y-m') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, [
    'Date',
    'Vendor',
    'Expense Name',
    'Amount',
    'Status',
    'Unique ID',
    'Payment Account',
    'Description'
]);

// Loop through the expenses and output each row
foreach ($asset_expenses as $expense) {
    fputcsv($output, [
        date('m/d/Y', strtotime($expense['expense_date'])),
        $expense['vendor'],
        $expense['expense_name'],
        $expense['amount'],
        ucfirst($expense['status']),
        $expense['unique_id'],
        $expense['payment_account_number'],
        $expense['description']
    ]);
}

// Close the file pointer
fclose($output);
exit();
