<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add debug logging at the start of the POST handler
    file_put_contents(__DIR__ . '/create_dispatch_debug.log', "\n==== New Request: " . date('Y-m-d H:i:s') . " ====\n" . print_r($_POST, true), FILE_APPEND);
    // Collect and sanitize POST data
    $fields = [
        'work_order_number', 'bill_to', 'dispatcher', 'sales_rep', 'load_status', 'load_type', 'rate', 'pd_s', 'fsc',
        'rate_percent', 'other_charges', 'rate_usd', 'carrier_driver_type', 'driver_id', 'equipment_type', 'truck',
        'trailer', 'flat_rate', 'shipper_name', 'shipper_location', 'shipper_date', 'shipper_desc', 'shipper_type',
        'shipper_qty', 'shipper_weight', 'shipper_value', 'shipping_notes', 'shipper_po', 'customs_broker',
        'consignee_name', 'consignee_location', 'consignee_date', 'consignee_desc', 'consignee_type', 'consignee_qty',
        'consignee_weight', 'consignee_value', 'delivery_notes', 'consignee_po', 'promiles_miles', 'driver_miles',
        'empty_miles', 'hourly_rate'
    ];
    $data = [];
    foreach ($fields as $field) {
        $data[$field] = isset($_POST[$field]) ? trim($_POST[$field]) : null;
    }

    // Required fields validation (add more as needed)
    $required = ['work_order_number', 'bill_to', 'dispatcher', 'sales_rep', 'load_status', 'load_type', 'rate', 'rate_usd'];
    foreach ($required as $req) {
        if (empty($data[$req])) {
            $debugMsg = "Missing required field: $req\n";
            file_put_contents(__DIR__ . '/create_dispatch_debug.log', $debugMsg, FILE_APPEND);
            echo json_encode(['success' => false, 'message' => 'Missing required field: ' . $req]);
            exit;
        }
    }

    file_put_contents(__DIR__ . '/create_dispatch_debug.log', "All required fields validated successfully\n", FILE_APPEND);

    // Generate load_number (e.g., LD-{timestamp})
    if (!empty($_POST['load_number'])) {
        $data['load_number'] = trim($_POST['load_number']);
    } else {
        $data['load_number'] = 'LD-' . time();
    }
    $data['created_by'] = 'dispatch';

    file_put_contents(__DIR__ . '/create_dispatch_debug.log', "Generated load_number: " . $data['load_number'] . "\n", FILE_APPEND);

    // Map modal fields to DB columns (note: form field 'pd_s' maps to DB column 'pd_s')
    $insert_fields = [
        'load_number', 'work_order_number', 'bill_to', 'dispatcher', 'sales_rep', 'load_status', 'load_type', 'rate',
        'pd_s', 'fsc', 'rate_percent', 'other_charges', 'rate_usd', 'carrier_driver_type', 'driver_id', 'equipment_type',
        'truck', 'trailer', 'flat_rate', 'shipper_name', 'shipper_location', 'shipper_date', 'shipper_desc',
        'shipper_type', 'shipper_qty', 'shipper_weight', 'shipper_value', 'shipping_notes', 'shipper_po', 'customs_broker',
        'consignee_name', 'consignee_location', 'consignee_date', 'consignee_desc', 'consignee_type',
        'consignee_qty', 'consignee_weight', 'consignee_value', 'delivery_notes', 'consignee_po', 'promiles_miles',
        'driver_miles', 'empty_miles', 'hourly_rate', 'is_deleted', 'created_by', 'created_at'
    ];

    // Prepare values for DB (map modal fields to DB columns)
    $values = [
        $data['load_number'],
        $data['work_order_number'],
        $data['bill_to'],
        $data['dispatcher'],
        $data['sales_rep'],
        $data['load_status'],
        $data['load_type'],
        $data['rate'],
        $data['pd_s'], // Form field 'pd_s' maps to DB column 'pd_s'
        $data['fsc'],
        $data['rate_percent'],
        $data['other_charges'],
        $data['rate_usd'],
        $data['carrier_driver_type'],
        $data['driver_id'],
        $data['equipment_type'],
        $data['truck'],
        $data['trailer'],
        $data['flat_rate'],
        $data['shipper_name'],
        $data['shipper_location'],
        $data['shipper_date'],
        $data['shipper_desc'], // shipper_desc
        $data['shipper_type'],
        $data['shipper_qty'],
        $data['shipper_weight'],
        $data['shipper_value'],
        $data['shipping_notes'], // shipping_notes
        $data['shipper_po'],
        $data['customs_broker'],
        $data['consignee_name'],
        $data['consignee_location'],
        $data['consignee_date'],
        $data['consignee_desc'], // consignee_desc
        $data['consignee_type'],
        $data['consignee_qty'],
        $data['consignee_weight'],
        $data['consignee_value'],
        $data['delivery_notes'],
        $data['consignee_po'],
        $data['promiles_miles'],
        $data['driver_miles'],
        $data['empty_miles'],
        $data['hourly_rate'],
        0, // is_deleted
        $data['created_by'],
        date('Y-m-d H:i:s') // created_at
    ];

    try {
        $placeholders = rtrim(str_repeat('?,', count($insert_fields)), ',');
        $sql = "INSERT INTO tbldispatch (" . implode(",", $insert_fields) . ") VALUES ($placeholders)";
        file_put_contents(__DIR__ . '/create_dispatch_debug.log', "SQL Query: " . $sql . "\n", FILE_APPEND);
        file_put_contents(__DIR__ . '/create_dispatch_debug.log', "Values: " . print_r($values, true) . "\n", FILE_APPEND);
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($values);
        $newId = $conn->lastInsertId();

        file_put_contents(__DIR__ . '/create_dispatch_debug.log', "Successfully inserted with ID: " . $newId . "\n", FILE_APPEND);

        // Fetch the new row (with driver name)
        $stmt = $conn->prepare("SELECT t.*, u.name as driver_name FROM tbldispatch t LEFT JOIN tbluser u ON t.driver_id = u.id WHERE t.id = ?");
        $stmt->execute([$newId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $response = ['success' => true, 'load' => $row];
        file_put_contents(__DIR__ . '/create_dispatch_debug.log', "Response: " . json_encode($response) . "\n", FILE_APPEND);
    } catch (PDOException $e) {
        $response = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        file_put_contents(__DIR__ . '/create_dispatch_debug.log', "DB ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}
echo json_encode($response); 