<?php
require_once 'config/db_connect.php';

try {
    // Read SQL file
    $sql = file_get_contents('sql/dispatch_authority_tables.sql');
    
    // Execute SQL statements
    $conn->exec($sql);
    
    echo "Dispatch and Authority tables created successfully!";
    
} catch(PDOException $e) {
    die("Error creating dispatch and authority tables: " . $e->getMessage());
}
?> 