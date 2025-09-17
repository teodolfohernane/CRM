<?php
// Include the database connection
require_once '../../config/db_connect.php';

// Fetch expenses for the current month
$current_year = date('Y');
$current_month = date('m');
$stmt = $conn->prepare(
    "SELECT * FROM tblexpenses WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? ORDER BY expense_date DESC"
);
$stmt->execute([$current_year, $current_month]);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set headers for CSV download
$filename = "expenses_" . date('Y-m') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, [
    'Date',
    'Expense Name',
    'Category',
    'Amount',
    'Unique ID',
    'Payment Account',
    'Description'
]);

// Loop through the expenses and output each row
foreach ($expenses as $expense) {
    fputcsv($output, [
        date('m/d/Y', strtotime($expense['expense_date'])),
        $expense['expense_name'],
        ucfirst($expense['expense_type']),
        $expense['amount'],
        $expense['unique_id'],
        $expense['payment'],
        $expense['description']
    ]);
}

// Close the file pointer
fclose($output);
exit();
