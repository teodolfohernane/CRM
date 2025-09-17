<?php
require_once 'config/db_connect.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS todo_list (
        id INT AUTO_INCREMENT PRIMARY KEY,
        project_name VARCHAR(255) NOT NULL,
        task_name VARCHAR(255) NOT NULL,
        subtask_name VARCHAR(255),
        assigned_users JSON,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        is_completed TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        INDEX idx_created_by (created_by),
        INDEX idx_is_completed (is_completed),
        INDEX idx_dates (start_date, end_date)
    )";
    
    $conn->exec($sql);
    echo "Todo list table created successfully!\n";
    
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
?>





