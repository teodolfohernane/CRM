<?php
require_once 'config/db_connect.php';

echo "Starting payroll finalization fix...\n";

try {
    // Check if finalized_by_type column exists
    $stmt = $conn->query("SHOW COLUMNS FROM tblpayroll LIKE 'finalized_by_type'");
    $column_exists = $stmt->fetch();

    if (!$column_exists) {
        echo "Adding finalized_by_type column...\n";
        $conn->exec("ALTER TABLE `tblpayroll` ADD COLUMN `finalized_by_type` ENUM('admin', 'accounting') DEFAULT NULL AFTER `finalized_by`");
        echo "✓ finalized_by_type column added\n";
    } else {
        echo "✓ finalized_by_type column already exists\n";
    }

    // Check if foreign key constraint exists
    $stmt = $conn->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                         WHERE TABLE_SCHEMA = DATABASE() 
                         AND TABLE_NAME = 'tblpayroll' 
                         AND CONSTRAINT_NAME = 'fk_payroll_finalized_by'");
    $fk_exists = $stmt->fetch();

    if ($fk_exists) {
        echo "Dropping existing foreign key constraint...\n";
        $conn->exec("ALTER TABLE `tblpayroll` DROP FOREIGN KEY `fk_payroll_finalized_by`");
        echo "✓ Foreign key constraint dropped\n";
    } else {
        echo "✓ Foreign key constraint already removed\n";
    }

    // Check if finalized_by index exists
    $stmt = $conn->query("SHOW INDEX FROM tblpayroll WHERE Key_name = 'finalized_by'");
    $index_exists = $stmt->fetch();

    if ($index_exists) {
        echo "Removing finalized_by index...\n";
        $conn->exec("ALTER TABLE `tblpayroll` DROP INDEX `finalized_by`");
        echo "✓ finalized_by index removed\n";
    } else {
        echo "✓ finalized_by index already removed\n";
    }

    // Check if new index exists
    $stmt = $conn->query("SHOW INDEX FROM tblpayroll WHERE Key_name = 'idx_finalized_by'");
    $new_index_exists = $stmt->fetch();

    if (!$new_index_exists) {
        echo "Adding new index...\n";
        $conn->exec("ALTER TABLE `tblpayroll` ADD INDEX `idx_finalized_by` (`finalized_by`, `finalized_by_type`)");
        echo "✓ New index added\n";
    } else {
        echo "✓ New index already exists\n";
    }

    // Update existing finalized payrolls
    echo "Updating existing finalized payrolls...\n";
    $stmt = $conn->prepare("UPDATE `tblpayroll` SET `finalized_by_type` = 'admin' WHERE `finalized_by` IS NOT NULL AND `finalized_by_type` IS NULL");
    $stmt->execute();
    $affected = $stmt->rowCount();
    echo "✓ Updated $affected existing finalized payrolls\n";

    echo "\nPayroll finalization fix completed successfully!\n";
    echo "Now both admin and accounting users can finalize payrolls.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
