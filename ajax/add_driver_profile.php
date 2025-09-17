<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$fields = [
    'full_name',
    'license_class',
    'license_state',
    'license_number',
    'license_expiration',
    'date_of_birth',
    'address1',
    'address2',
    'city',
    'state',
    'zipcode',
    'phone'
];
$data = [];
foreach ($fields as $field) {
    $data[$field] = isset($_POST[$field]) ? trim($_POST[$field]) : '';
}

// Basic validation
foreach (['full_name', 'license_class', 'license_state', 'license_number', 'license_expiration', 'date_of_birth', 'address1', 'city', 'state', 'zipcode', 'phone'] as $required) {
    if (empty($data[$required])) {
        echo json_encode(['success' => false, 'error' => 'Missing required field: ' . $required]);
        exit;
    }
}

try {
    $stmt = $conn->prepare("INSERT INTO driver_profile (full_name, license_class, license_state, license_number, license_expiration, date_of_birth, address1, address2, city, state, zipcode, phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['full_name'],
        $data['license_class'],
        $data['license_state'],
        $data['license_number'],
        $data['license_expiration'],
        $data['date_of_birth'],
        $data['address1'],
        $data['address2'],
        $data['city'],
        $data['state'],
        $data['zipcode'],
        $data['phone']
    ]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
