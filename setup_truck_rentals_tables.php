<?php
require_once 'config/db_connect.php';

try {
    $sql = file_get_contents(__DIR__ . '/sql/truck_rentals_tables.sql');
    $conn->exec($sql);
    echo "<h3>Truck Rentals tables created successfully.</h3>";
} catch (PDOException $e) {
    echo "<h3>Error creating tables: " . htmlspecialchars($e->getMessage()) . "</h3>";
} 