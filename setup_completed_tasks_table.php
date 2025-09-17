<?php
require_once 'config/db_connect.php';

try {
    // Create the completed_tasks table
    $sql = "CREATE TABLE IF NOT EXISTS completed_tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        original_task_id INT,
        project_name VARCHAR(255) NOT NULL,
        task_name VARCHAR(255) NOT NULL,
        subtask_name VARCHAR(255),
        assigned_users JSON,
        start_date DATE,
        end_date DATE,
        created_by INT,
        created_by_name VARCHAR(255),
        created_at DATETIME,
        completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        completion_notes TEXT,
        INDEX (original_task_id),
        INDEX (completed_at),
        INDEX (project_name)
    )";
    
    $conn->exec($sql);
    echo "✅ completed_tasks table created successfully!<br>";
    
    // Check if table exists and show structure
    $result = $conn->query("DESCRIBE completed_tasks");
    echo "<h3>Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "❌ Error creating table: " . $e->getMessage();
}
?>
