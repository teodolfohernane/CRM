<?php

session_start();
require_once '../config/db_connect.php';
require_once '../helper/user_module_access.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

if (!has_access('accounting-admin')) {
    header("Location: ../forbidden.view.php");
    exit();
}

// Get the report data from POST
$report_data = json_decode($_POST['report_data'] ?? '{}', true);

if (empty($report_data)) {
    die('No report data provided');
}

// Set headers for HTML download that can be printed as PDF
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>

<head>
    <title>IFTA Report</title>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #4285f4;
            padding-bottom: 20px;
        }

        .header h1 {
            color: #4285f4;
            margin-bottom: 10px;
        }

        .filters {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px 8px;
            text-align: left;
        }

        th {
            background-color: #4285f4;
            color: white;
            font-weight: bold;
        }

        .total-row {
            font-weight: bold;
            background-color: #e3f2fd;
        }

        .text-right {
            text-align: right;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }

        @media print {
            body {
                margin: 0;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>IFTA Report</h1>
        <p>Generated on: <?= date('F j, Y \a\t g:i A') ?></p>
    </div>

    <?php if (isset($report_data['filters'])): ?>
        <div class="filters">
            <strong>Report Filters:</strong>
            <?php
            $filters = [];
            if ($report_data['filters']['truck'] !== 'all') {
                $filters[] = "Truck: " . htmlspecialchars($report_data['filters']['truck']);
            }
            if ($report_data['filters']['start_date']) {
                $filters[] = "From: " . htmlspecialchars($report_data['filters']['start_date']);
            }
            if ($report_data['filters']['end_date']) {
                $filters[] = "To: " . htmlspecialchars($report_data['filters']['end_date']);
            }
            if ($report_data['filters']['quarter']) {
                $filters[] = "Quarter: " . htmlspecialchars($report_data['filters']['quarter']) . " " . ($report_data['filters']['year'] ?? date('Y'));
            }
            echo implode(' | ', $filters);
            ?>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Jurisdiction</th>
                <th class="text-right">Miles</th>
                <th class="text-right">Gallons</th>
                <th class="text-right">MPG</th>
                <th class="text-right">Tax Rate</th>
                <th class="text-right">Tax Due</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($report_data['summary'])): ?>
                <?php foreach ($report_data['summary'] as $row): ?>
                    <tr class="<?= ($row['is_total'] ?? false) ? 'total-row' : '' ?>">
                        <td><?= htmlspecialchars($row['jurisdiction']) ?></td>
                        <td class="text-right"><?= htmlspecialchars($row['miles']) ?></td>
                        <td class="text-right"><?= htmlspecialchars($row['gallons']) ?></td>
                        <td class="text-right"><?= htmlspecialchars($row['mpg']) ?></td>
                        <td class="text-right">
                            <?= is_numeric($row['tax_rate']) ? '$' . number_format($row['tax_rate'], 4) : htmlspecialchars($row['tax_rate']) ?>
                        </td>
                        <td class="text-right">$<?= htmlspecialchars($row['tax_due']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #666;">No data available</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>This report was generated from fuel log data. Please verify tax rates before filing with tax authorities.</p>
        <p>Generated by: <?= htmlspecialchars($_SESSION['name'] ?? 'System User') ?> | Date: <?= date('Y-m-d H:i:s') ?>
        </p>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()"
            style="background: #4285f4; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">
            Print Report
        </button>
        <button onclick="window.close()"
            style="background: #666; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>

    <script>
        // Auto-print on load
        window.onload = function () {
            setTimeout(function () {
                window.print();
            }, 500);
        };
    </script>
</body>

</html>