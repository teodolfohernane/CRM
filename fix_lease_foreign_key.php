<?php
require_once 'config/db_connect.php';

try {
    // Drop the existing foreign key constraint
    $conn->exec("ALTER TABLE `tbllease_purchases` DROP FOREIGN KEY `tbllease_purchases_ibfk_1`");
    echo "Dropped existing foreign key constraint successfully.<br>";

    // Add the correct foreign key constraint
    $conn->exec("ALTER TABLE `tbllease_purchases` 
                 ADD CONSTRAINT `tbllease_purchases_ibfk_1` 
                 FOREIGN KEY (`driver_id`) REFERENCES `tbluser`(`id`) ON DELETE RESTRICT");
    echo "Added new foreign key constraint successfully.<br>";

    echo "<strong>Foreign key constraint fixed successfully!</strong><br>";
    echo "You can now add lease contracts without errors.<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
