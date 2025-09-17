<?php
session_start();
require_once '../config/database.php';

// Debug: Display all session variables
echo "<h2>Session Variables Debug</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test the session variable logic
echo "<h2>Session Variable Logic Test</h2>";

$created_by = null;
$created_by_name = null;
$created_by_type = null;

if (isset($_SESSION['user_type'])) {
    $created_by_type = $_SESSION['user_type'];
    $created_by = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    
    // For safety users, try multiple session variables for the name
    if ($created_by_type === 'safety') {
        $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
    } else {
        $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
    }
    
    // If still unknown, try to fetch from database
    if ($created_by_name === 'Unknown' && $created_by) {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
            $stmt->execute([$created_by]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && $user['name']) {
                $created_by_name = $user['name'];
                echo "<p style='color: green;'>✓ Successfully fetched name from database: {$created_by_name}</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Failed to fetch user name from database: " . $e->getMessage() . "</p>";
        }
    }
}

echo "<h3>Final Values:</h3>";
echo "<p><strong>created_by:</strong> " . ($created_by ?? 'null') . "</p>";
echo "<p><strong>created_by_name:</strong> " . ($created_by_name ?? 'null') . "</p>";
echo "<p><strong>created_by_type:</strong> " . ($created_by_type ?? 'null') . "</p>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Test query to get user info
    if ($created_by) {
        $stmt = $conn->prepare("SELECT id, name, email, user_type FROM tbluser WHERE id = ?");
        $stmt->execute([$created_by]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            echo "<p style='color: green;'>✓ User found in database:</p>";
            echo "<pre>";
            print_r($user);
            echo "</pre>";
        } else {
            echo "<p style='color: red;'>✗ User not found in database for ID: $created_by</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
}
?> 