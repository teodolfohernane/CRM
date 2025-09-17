<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$type = $_GET['type'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$department = $_GET['department'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$result = [];

try {
    if ($type === 'fuel') {
        $sql = "SELECT f.*, u.name AS driver_name
                FROM tblfuel_logs f
                LEFT JOIN tbluser u ON f.driver_id = u.id
                WHERE 1";
        $params = [];

        if ($user_id) {
            $sql .= " AND f.driver_id = ?";
            $params[] = $user_id;
        }
        if ($department) {
            $sql .= " AND u.department = ?";
            $params[] = $department;
        }
        if ($date_from) {
            $sql .= " AND f.fuel_date >= ?";
            $params[] = $date_from;
        }
        if ($date_to) {
            $sql .= " AND f.fuel_date <= ?";
            $params[] = $date_to;
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($type === 'claims') {
        $sql = "SELECT c.*, u.name AS driver_name
                FROM claims c
                LEFT JOIN tbluser u ON c.driver_id = u.id
                WHERE 1";
        $params = [];

        if ($user_id) {
            $sql .= " AND c.driver_id = ?";
            $params[] = $user_id;
        }
        if ($department) {
            $sql .= " AND u.department = ?";
            $params[] = $department;
        }
        if ($date_from) {
            $sql .= " AND c.incident_date >= ?";
            $params[] = $date_from;
        }
        if ($date_to) {
            $sql .= " AND c.incident_date <= ?";
            $params[] = $date_to;
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else if ($type == 'maintenance') {
        $sql = "SELECT m.*, u.name AS driver_name
                FROM maintenance m
                LEFT JOIN tbluser u ON m.driver_id = u.id
                WHERE 1";
        $params = [];

        if ($user_id) {
            $sql .= " AND m.driver_id = ?";
            $params[] = $user_id;
        }
        if ($department) {
            $sql .= " AND u.department = ?";
            $params[] = $department;
        }
        if ($date_from) {
            $sql .= " AND m.maintenance_date >= ?";
            $params[] = $date_from;
        }
        if ($date_to) {
            $sql .= " AND m.maintenance_date <= ?";
            $params[] = $date_to;
        }

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else if ($type == 'driver_logs') {
        $sql = "SELECT * FROM tbl_driver_logs WHERE 1";
        $params = [];
        if ($user_id) {
            $sql .= " AND driver_id = ?";
            $params[] = $user_id;
        }
        if ($department) {
            $sql .= " AND department = ?";
            $params[] = $department;
        }
        if ($date_from) {
            $sql .= " AND timestamp >= ?";
            $params[] = $date_from;
        }
        if ($date_to) {
            $sql .= " AND timestamp <= ?";
            $params[] = $date_to;
        }
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['success' => true, 'data' => $result]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}