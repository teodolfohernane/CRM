<?php
require_once '../config/db_connect.php';

$type = $_GET['type'] ?? 'csv';

// Fetch safety records
$stmt = $conn->query("
    SELECT c.claim_number, da.first_name, da.last_name, c.claim_type, c.incident_date, c.status
    FROM claims c
    LEFT JOIN driver_applications da ON c.driver_id = da.id
    ORDER BY c.incident_date DESC
");

if ($type === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=safety_records.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Record #', 'User Name', 'Incident Type', 'Date of Report', 'Status']);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['claim_number'],
            $row['first_name'] . ' ' . $row['last_name'],
            $row['claim_type'],
            $row['incident_date'],
            ucfirst($row['status'])
        ]);
    }
    fclose($output);
    exit;
}

// PDF export (requires FPDF library)
if ($type === 'pdf') {
    require('../vendor/fpdf/fpdf.php'); // Adjust path if needed
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'Safety Records', 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(30, 8, 'Record #', 1);
    $pdf->Cell(40, 8, 'User Name', 1);
    $pdf->Cell(35, 8, 'Incident Type', 1);
    $pdf->Cell(35, 8, 'Date of Report', 1);
    $pdf->Cell(25, 8, 'Status', 1);
    $pdf->Ln();
    $pdf->SetFont('Arial', '', 10);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdf->Cell(30, 8, $row['claim_number'], 1);
        $pdf->Cell(40, 8, $row['first_name'] . ' ' . $row['last_name'], 1);
        $pdf->Cell(35, 8, $row['claim_type'], 1);
        $pdf->Cell(35, 8, $row['incident_date'], 1);
        $pdf->Cell(25, 8, ucfirst($row['status']), 1);
        $pdf->Ln();
    }
    $pdf->Output('D', 'safety_records.pdf');
    exit;
}

// Default: redirect back
header('Location: safety_admin_overview.view.php');
exit;