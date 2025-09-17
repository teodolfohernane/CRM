<?php
require_once 'config/db_connect.php';

echo "<h2>Fixing Lease Foreign Key Constraint</h2>";

try {
    // Drop the existing foreign key constraint
    $conn->exec("ALTER TABLE `tbllease_purchases` DROP FOREIGN KEY `tbllease_purchases_ibfk_1`");
    echo "<p style='color: green;'>✓ Dropped existing foreign key constraint successfully.</p>";

    // Add the correct foreign key constraint
    $conn->exec("ALTER TABLE `tbllease_purchases` 
                 ADD CONSTRAINT `tbllease_purchases_ibfk_1` 
                 FOREIGN KEY (`driver_id`) REFERENCES `tbluser`(`id`) ON DELETE RESTRICT");
    echo "<p style='color: green;'>✓ Added new foreign key constraint successfully.</p>";

    echo "<p style='color: green; font-weight: bold;'>🎉 Foreign key constraint fixed successfully!</p>";
    echo "<p>You can now add lease contracts without errors.</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
