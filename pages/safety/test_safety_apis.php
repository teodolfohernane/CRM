<?php
session_start();
require_once '../config/database.php';

// Debug: Display all session variables
echo "<h2>Safety Compliance API Test</h2>";
echo "<h3>Session Variables Debug</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test the session variable logic
echo "<h3>Session Variable Logic Test</h3>";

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

echo "<h4>Final Values:</h4>";
echo "<p><strong>created_by:</strong> " . ($created_by ?? 'null') . "</p>";
echo "<p><strong>created_by_name:</strong> " . ($created_by_name ?? 'null') . "</p>";
echo "<p><strong>created_by_type:</strong> " . ($created_by_type ?? 'null') . "</p>";

// Test database connection
echo "<h3>Database Connection Test</h3>";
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

// Test API endpoints
echo "<h3>API Endpoints Test</h3>";
echo "<p>This section will test if the APIs are accessible and working correctly.</p>";

$api_endpoints = [
    'safety_alerts.php' => 'Safety Alerts API',
    'daily_monitoring.php' => 'Daily Monitoring API',
    'safety_files.php' => 'Safety Files API',
    'training_logs.php' => 'Training Logs API',
    'inspections.php' => 'Inspections API',
    'followups.php' => 'Followups API',
    'post_incident.php' => 'Post Incident API',
    'maintenance_schedules.php' => 'Maintenance Schedules API',
    'maintenance.php' => 'Maintenance API',
    'final_resolutions.php' => 'Final Resolutions API',
    'claims.php' => 'Claims API',
    'driver_safety_files.php' => 'Driver Safety Files API',
    'driver_applications.php' => 'Driver Applications API',
    'hiring_management.php' => 'Hiring Management API'
];

foreach ($api_endpoints as $endpoint => $name) {
    $api_url = "api/$endpoint";
    echo "<h4>Testing $name ($endpoint)</h4>";
    
    // Test if file exists
    if (file_exists($api_url)) {
        echo "<p style='color: green;'>✓ API file exists</p>";
        
        // Test GET request
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => 'Content-Type: application/json'
            ]
        ]);
        
        $response = @file_get_contents($api_url, false, $context);
        if ($response !== false) {
            echo "<p style='color: green;'>✓ API responds to GET request</p>";
        } else {
            echo "<p style='color: orange;'>⚠ API may require POST or specific parameters</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ API file not found</p>";
    }
}

// Test session persistence
echo "<h3>Session Persistence Test</h3>";
echo "<p>Testing if session variables persist across requests...</p>";

if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
    echo "<p style='color: green;'>✓ Safety user session detected</p>";
    echo "<p><strong>User ID:</strong> " . ($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 'Not set') . "</p>";
    echo "<p><strong>User Name:</strong> " . ($_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Not set') . "</p>";
    echo "<p><strong>User Type:</strong> " . $_SESSION['user_type'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Safety user session not detected</p>";
    echo "<p>Please log in as a safety user to test the APIs properly.</p>";
}

echo "<h3>Recommendations</h3>";
echo "<ul>";
echo "<li>Make sure you are logged in as a safety user</li>";
echo "<li>Check that session variables are properly set during login</li>";
echo "<li>Verify that the database connection is working</li>";
echo "<li>Test creating new records in the safety compliance system</li>";
echo "<li>Check the created_by_name field in the database after creating records</li>";
echo "</ul>";

echo "<h3>Next Steps</h3>";
echo "<p>If all tests pass, try creating new records in the safety compliance system:</p>";
echo "<ul>";
echo "<li>Add a new safety alert</li>";
echo "<li>Create a training log</li>";
echo "<li>Add daily monitoring entry</li>";
echo "<li>Create a new claim</li>";
echo "<li>Add maintenance record</li>";
echo "<li>Upload driver safety files</li>";
echo "</ul>";
echo "<p>Then verify that the created_by_name field shows the correct user name instead of 'Unknown'.</p>";
?> 