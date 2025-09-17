<?php
require_once 'config/db_connect.php';

try {
    // Read SQL file
    $sql = file_get_contents('sql/payroll_tables.sql');
    
    // Execute SQL statements
    $conn->exec($sql);
    
    echo "Payroll tables created successfully!";
    
} catch(PDOException $e) {
    die("Error creating payroll tables: " . $e->getMessage());
}
?> 