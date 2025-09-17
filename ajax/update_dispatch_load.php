<?php
require_once '../config/db_connect.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Accept both 'id' and 'load_id' for compatibility
    if (empty($_POST['id']) && !empty($_POST['load_id'])) {
        $_POST['id'] = $_POST['load_id'];
    }
    // Collect and sanitize POST data
    $fields = [
        'id',
        'load_number',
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

    // Required fields validation (same as create)
    $required = ['id', 'work_order_number', 'bill_to', 'dispatcher', 'sales_rep', 'load_status', 'load_type', 'rate', 'rate_usd'];
    foreach ($required as $req) {
        if (empty($data[$req])) {
            echo json_encode(['success' => false, 'message' => 'Missing required field: ' . $req]);
            exit;
        }
    }

    $update_fields = [
        'load_number',
        'work_order_number', 'bill_to', 'dispatcher', 'sales_rep', 'load_status', 'load_type', 'rate',
        'pd_s', 'fsc', 'rate_percent', 'other_charges', 'rate_usd', 'carrier_driver_type', 'driver_id', 'equipment_type',
        'truck', 'trailer', 'flat_rate', 'shipper_name', 'shipper_location', 'shipper_date', 'shipper_desc',
        'shipper_type', 'shipper_qty', 'shipper_weight', 'shipper_value', 'shipping_notes', 'shipper_po', 'customs_broker',
        'consignee_name', 'consignee_location', 'consignee_date', 'consignee_desc', 'consignee_type',
        'consignee_qty', 'consignee_weight', 'consignee_value', 'delivery_notes', 'consignee_po', 'promiles_miles',
        'driver_miles', 'empty_miles', 'hourly_rate'
    ];
    $set_clause = implode(', ', array_map(function($f) { return "$f = ?"; }, $update_fields));
    $values = array_map(function($f) use ($data) { return $data[$f]; }, $update_fields);
    $values[] = $data['id'];

    try {
        $sql = "UPDATE tbldispatch SET $set_clause WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute($values);

        // Fetch the updated row (with driver name)
        $stmt = $conn->prepare("SELECT t.*, u.name as driver_name FROM tbldispatch t LEFT JOIN tbluser u ON t.driver_id = u.id WHERE t.id = ?");
        $stmt->execute([$data['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $response = ['success' => true, 'load' => $row];
    } catch (PDOException $e) {
        $response = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}
echo json_encode($response); 