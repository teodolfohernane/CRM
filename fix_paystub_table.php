<?php
require_once 'config/db_connect.php';

echo "Fixing tblpaystub_notifications table...\n";

try {
    // Check if sent_by_type column exists
    $stmt = $conn->query("SHOW COLUMNS FROM tblpaystub_notifications LIKE 'sent_by_type'");
    $column_exists = $stmt->fetch();
    if (!$column_exists) {
        echo "Adding sent_by_type column...\n";
        $conn->exec("ALTER TABLE tblpaystub_notifications ADD COLUMN sent_by_type ENUM('admin', 'accounting') NOT NULL DEFAULT 'accounting' AFTER sent_by");
        echo "✓ sent_by_type column added successfully\n";
    } else {
        echo "✓ sent_by_type column already exists\n";
    }

    // Check if read_at column exists
    $stmt = $conn->query("SHOW COLUMNS FROM tblpaystub_notifications LIKE 'read_at'");
    $column_exists = $stmt->fetch();
    if (!$column_exists) {
        echo "Adding read_at column...\n";
        $conn->exec("ALTER TABLE tblpaystub_notifications ADD COLUMN read_at DATETIME NULL AFTER is_read");
        echo "✓ read_at column added successfully\n";
    } else {
        echo "✓ read_at column already exists\n";
    }

    // Show current table structure
    echo "\nCurrent table structure:\n";
    $stmt = $conn->query("SHOW COLUMNS FROM tblpaystub_notifications");
    while ($row = $stmt->fetch()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
