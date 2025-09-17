
<?php
$host = "localhost";
$username = "charmel22";
$password = ",RqR&]v0]AF}";
$database = "projectasset";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    die();
}

// NOTE: If you have an existing database, make sure to run the following SQL to update tbluser:
// ALTER TABLE tbluser ADD COLUMN birthdate DATE NULL AFTER department;
// ALTER TABLE tbluser MODIFY user_type ENUM('admin','safety','driver','dispatch','accounting') NOT NULL;
