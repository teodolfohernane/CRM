<?php
session_start();
require_once '../../includes/functions.php';

// Allow access if user_type is 'safety' (tbluser) or 'admin' (tbladmin)
if (!isset($_SESSION['user_type']) || (
    $_SESSION['user_type'] !== 'safety' &&
    (
        $_SESSION['user_type'] !== 'admin' || !isset($_SESSION['admin_id']) || !isAdmin($_SESSION['admin_id'])
    )
)) {
    header('Location: ../sign-in.php');
    exit();
}

echo "<h2>Fleet Safety Database Setup</h2>";

try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<p>✓ Connected to MySQL successfully</p>";

    $sql_file = 'config/setup_database.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);

        $statements = array_filter(array_map('trim', explode(';', $sql)));

        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                    echo "<p>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
                } catch (PDOException $e) {
                    echo "<p>⚠ Warning: " . $e->getMessage() . "</p>";
                }
            }
        }

        echo "<h3>✓ Database setup completed successfully!</h3>";
        echo "<p>The following tables have been created:</p>";
        echo "<ul>";
        echo "<li>drivers - Driver information</li>";
        echo "<li>safety_alerts - Safety violation alerts</li>";
        echo "<li>daily_monitoring - Daily monitoring records</li>";
        echo "<li>safety_files - Driver safety files</li>";
        echo "<li>training_logs - Training session logs</li>";
        echo "<li>training_attendance - Training attendance records</li>";
        echo "</ul>";

        echo "<p>Sample data has been inserted for testing.</p>";
        echo "<p><a href='safety_compliance.php'>Go to Safety Compliance Page</a></p>";
    } else {
        echo "<p>❌ Error: SQL setup file not found at: $sql_file</p>";
    }
} catch (PDOException $e) {
    echo "<p>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>Default credentials (root, no password) are correct</li>";
    echo "</ul>";
}
