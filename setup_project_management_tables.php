<?php
require_once 'config/db_connect.php';

try {
    // Read SQL file
    $sql = file_get_contents('sql/project_management_tables.sql');
    
    // Execute SQL commands
    $conn->exec($sql);
    
    echo "Project management tables created successfully!";
} catch(PDOException $e) {
    echo "Error creating tables: " . $e->getMessage();
}
?> 