<?php
// config/db.php

$host = "localhost";       // your DB host
$dbname = "projectasset"; // replace with your DB name
$username = "charmel22";        // your DB username (default XAMPP = root)
$password = ",RqR&]v0]AF}";            // your DB password (default XAMPP = "")

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
