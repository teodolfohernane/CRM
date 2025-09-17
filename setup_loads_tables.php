<?php
require_once 'config/db_connect.php';

try {
    // Read SQL file
    $sql = file_get_contents('sql/loads_tables.sql');
    
    // Execute SQL commands
    $conn->exec($sql);
    
    echo "Loads tables created successfully!";
} catch(PDOException $e) {
    echo "Error creating loads tables: " . $e->getMessage();
}
?> 