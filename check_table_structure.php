<?php
require_once 'config/db_connect.php';

echo "Checking tblpaystub_notifications table structure...\n";

try {
    $stmt = $conn->query("DESCRIBE tblpaystub_notifications");
    echo "Table columns:\n";
    while ($row = $stmt->fetch()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
