<?php
require_once 'config/db_connect.php';

echo "Setting up paystub notifications table...\n";

try {
    // Create the paystub notifications table
    $sql = "CREATE TABLE IF NOT EXISTS `tblpaystub_notifications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `payroll_id` INT NOT NULL,
        `driver_id` INT NOT NULL,
        `sent_by` INT NOT NULL,
        `sent_by_type` ENUM('admin', 'accounting') NOT NULL,
        `sent_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `is_read` TINYINT(1) DEFAULT 0,
        `read_at` DATETIME NULL,
        INDEX `idx_driver_id` (`driver_id`),
        INDEX `idx_payroll_id` (`payroll_id`),
        INDEX `idx_sent_at` (`sent_at`),
        FOREIGN KEY (`payroll_id`) REFERENCES `tblpayroll`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`driver_id`) REFERENCES `tbluser`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql);
    echo "✓ Paystub notifications table created successfully\n";

    echo "Setup completed successfully!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
