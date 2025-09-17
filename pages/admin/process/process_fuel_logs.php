<?php

require_once '../../config/db_connect.php';
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// --- LOG FUNCTION ---
function log_user_action($conn, $admin_id, $admin_type, $action, $description, $module = 'fuel management')
{
    $stmt = $conn->prepare("INSERT INTO tbl_user_logs (user_id, user_type, log_action, log_description, log_module, log_time) VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$admin_id, $admin_type, $action, $description, $module]);
}

$response = ['success' => false, 'message' => 'Unknown error occurred'];

$admin_id = $_SESSION['admin_id'] ?? null;
$admin_type = $_SESSION['user_type'] ?? 'admin';

try {
    // Handle JSON requests (delete)
    if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';

        if ($action === 'delete') {
            $fuel_id = $input['fuel_id'] ?? 0;

            if (!$fuel_id) {
                throw new Exception('Invalid fuel entry ID');
            }

            // Get fuel log details before deletion for logging
            $stmt = $conn->prepare("
                SELECT f.*, d.name as driver_name 
                FROM tblfuel_logs f
                LEFT JOIN tbluser d ON f.driver_id = d.id 
                WHERE f.id = ?
            ");
            $stmt->execute([$fuel_id]);
            $fuel_log = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fuel_log) {
                throw new Exception('Fuel entry not found');
            }

            // Delete old receipt file if exists
            if ($fuel_log['receipt_path'] && file_exists('../../../' . $fuel_log['receipt_path'])) {
                unlink('../../../' . $fuel_log['receipt_path']);
            }

            // Delete the fuel log
            $stmt = $conn->prepare("DELETE FROM tblfuel_logs WHERE id = ?");
            $stmt->execute([$fuel_id]);

            if ($stmt->rowCount() > 0) {
                // --- LOGGING ---
                if ($admin_id) {
                    $driver_name = $fuel_log['driver_name'] ?: 'Unknown Driver';
                    $fuel_date = date('M d, Y', strtotime($fuel_log['fuel_date']));
                    $gallons = $fuel_log['gallons'];
                    $total_cost = number_format($fuel_log['gallons'] * $fuel_log['cost_per_gallon'], 2);

                    $desc = "Deleted fuel entry for {$driver_name} on {$fuel_date}. "
                        . "Details: {$gallons} gallons, Total cost: \${$total_cost}. "
                        . ($fuel_log['truck_id'] ? "Truck ID: {$fuel_log['truck_id']}. " : "")
                        . ($fuel_log['receipt_path'] ? "Receipt file was also removed." : "");

                    log_user_action($conn, $admin_id, $admin_type, 'delete', $desc, 'fuel management');
                }

                $response = ['success' => true, 'message' => 'Fuel entry deleted successfully'];
            } else {
                throw new Exception('Fuel entry not found or could not be deleted');
            }
        }
    }
    // Handle form submissions (add/edit)
    else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            // Validate required fields
            $required_fields = ['driver_id', 'fuel_date', 'gallons', 'cost_per_gallon'];
            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Field '{$field}' is required");
                }
            }

            // Get driver name for logging
            $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
            $stmt->execute([$_POST['driver_id']]);
            $driver = $stmt->fetch(PDO::FETCH_ASSOC);
            $driver_name = $driver ? $driver['name'] : "Driver ID {$_POST['driver_id']}";

            // Handle file upload
            $receipt_path = null;
            if (isset($_FILES['fuel_receipt']) && $_FILES['fuel_receipt']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../../uploads/fuel_receipts/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_extension = strtolower(pathinfo($_FILES['fuel_receipt']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

                if (!in_array($file_extension, $allowed_extensions)) {
                    throw new Exception('Invalid file type. Only JPG, PNG, and PDF files are allowed.');
                }

                if ($_FILES['fuel_receipt']['size'] > 50 * 1024 * 1024) { // 50MB
                    throw new Exception('File size too large. Maximum 50MB allowed.');
                }

                $filename = 'fuel_receipt_' . time() . '_' . uniqid() . '.' . $file_extension;
                $receipt_path = $upload_dir . $filename;

                if (!move_uploaded_file($_FILES['fuel_receipt']['tmp_name'], $receipt_path)) {
                    throw new Exception('Failed to upload receipt file');
                }

                // Store relative path
                $receipt_path = 'uploads/fuel_receipts/' . $filename;
            }

            // Insert fuel log
            $stmt = $conn->prepare("
                INSERT INTO tblfuel_logs (
                    driver_id, truck_id, fuel_date, gallons, cost_per_gallon, odometer, 
                    notes, receipt_path, created_by, role, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $_POST['driver_id'],
                $_POST['truck_id'] ?: null,
                $_POST['fuel_date'],
                $_POST['gallons'],
                $_POST['cost_per_gallon'],
                $_POST['odometer'] ?: null,
                $_POST['notes'] ?: null,
                $receipt_path,
                $_POST['created_by'],
                'admin' // Set role as admin since this is from admin panel
            ]);

            $fuel_id = $conn->lastInsertId();

            // --- LOGGING ---
            if ($admin_id) {
                $fuel_date = date('M d, Y', strtotime($_POST['fuel_date']));
                $gallons = $_POST['gallons'];
                $cost_per_gallon = number_format($_POST['cost_per_gallon'], 3);
                $total_cost = number_format($_POST['gallons'] * $_POST['cost_per_gallon'], 2);

                $desc = "Added fuel entry for {$driver_name} on {$fuel_date}. "
                    . "Details: {$gallons} gallons at \${$cost_per_gallon}/gallon, Total cost: \${$total_cost}. "
                    . ($_POST['truck_id'] ? "Truck ID: {$_POST['truck_id']}. " : "")
                    . ($_POST['odometer'] ? "Odometer: " . number_format($_POST['odometer']) . " miles. " : "")
                    . ($receipt_path ? "Receipt uploaded. " : "")
                    . ($_POST['notes'] ? "Notes: {$_POST['notes']}" : "");

                log_user_action($conn, $admin_id, $admin_type, 'add', $desc, 'fuel management');
            }

            $response = ['success' => true, 'message' => 'Fuel entry added successfully'];

        } elseif ($action === 'edit') {
            $fuel_id = $_POST['fuel_id'] ?? 0;

            if (!$fuel_id) {
                throw new Exception('Invalid fuel entry ID');
            }

            // Get original data for logging
            $stmt = $conn->prepare("
                SELECT f.*, d.name as driver_name 
                FROM tblfuel_logs f
                LEFT JOIN tbluser d ON f.driver_id = d.id 
                WHERE f.id = ?
            ");
            $stmt->execute([$fuel_id]);
            $original_fuel = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$original_fuel) {
                throw new Exception('Fuel entry not found');
            }

            // Validate required fields
            $required_fields = ['driver_id', 'fuel_date', 'gallons', 'cost_per_gallon'];
            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Field '{$field}' is required");
                }
            }

            // Get new driver name for logging
            $stmt = $conn->prepare("SELECT name FROM tbluser WHERE id = ?");
            $stmt->execute([$_POST['driver_id']]);
            $driver = $stmt->fetch(PDO::FETCH_ASSOC);
            $driver_name = $driver ? $driver['name'] : "Driver ID {$_POST['driver_id']}";

            // Handle file upload if new file provided
            $receipt_path = null;
            $update_receipt = false;

            if (isset($_FILES['fuel_receipt']) && $_FILES['fuel_receipt']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../../uploads/fuel_receipts/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_extension = strtolower(pathinfo($_FILES['fuel_receipt']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];

                if (!in_array($file_extension, $allowed_extensions)) {
                    throw new Exception('Invalid file type. Only JPG, PNG, and PDF files are allowed.');
                }

                if ($_FILES['fuel_receipt']['size'] > 50 * 1024 * 1024) { // 50MB
                    throw new Exception('File size too large. Maximum 50MB allowed.');
                }

                // Get old receipt path to delete it
                $old_receipt = $original_fuel['receipt_path'];

                $filename = 'fuel_receipt_' . time() . '_' . uniqid() . '.' . $file_extension;
                $receipt_path = $upload_dir . $filename;

                if (!move_uploaded_file($_FILES['fuel_receipt']['tmp_name'], $receipt_path)) {
                    throw new Exception('Failed to upload receipt file');
                }

                // Delete old file
                if ($old_receipt && file_exists('../../../' . $old_receipt)) {
                    unlink('../../../' . $old_receipt);
                }

                // Store relative path
                $receipt_path = 'uploads/fuel_receipts/' . $filename;
                $update_receipt = true;
            }

            // Update fuel log
            if ($update_receipt) {
                $stmt = $conn->prepare("
                    UPDATE tblfuel_logs SET 
                        driver_id = ?, truck_id = ?, fuel_date = ?, gallons = ?, cost_per_gallon = ?, 
                        odometer = ?, notes = ?, receipt_path = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $_POST['driver_id'],
                    $_POST['truck_id'] ?: null,
                    $_POST['fuel_date'],
                    $_POST['gallons'],
                    $_POST['cost_per_gallon'],
                    $_POST['odometer'] ?: null,
                    $_POST['notes'] ?: null,
                    $receipt_path,
                    $fuel_id
                ]);
            } else {
                $stmt = $conn->prepare("
                    UPDATE tblfuel_logs SET 
                        driver_id = ?, truck_id = ?, fuel_date = ?, gallons = ?, cost_per_gallon = ?, 
                        odometer = ?, notes = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $_POST['driver_id'],
                    $_POST['truck_id'] ?: null,
                    $_POST['fuel_date'],
                    $_POST['gallons'],
                    $_POST['cost_per_gallon'],
                    $_POST['odometer'] ?: null,
                    $_POST['notes'] ?: null,
                    $fuel_id
                ]);
            }

            // --- LOGGING ---
            if ($admin_id) {
                $changes = [];

                // Check for changes
                if ($original_fuel['driver_id'] != $_POST['driver_id']) {
                    $changes[] = "Driver changed from {$original_fuel['driver_name']} to {$driver_name}";
                }
                if ($original_fuel['fuel_date'] != $_POST['fuel_date']) {
                    $old_date = date('M d, Y', strtotime($original_fuel['fuel_date']));
                    $new_date = date('M d, Y', strtotime($_POST['fuel_date']));
                    $changes[] = "Date changed from {$old_date} to {$new_date}";
                }
                if ($original_fuel['gallons'] != $_POST['gallons']) {
                    $changes[] = "Gallons changed from {$original_fuel['gallons']} to {$_POST['gallons']}";
                }
                if ($original_fuel['cost_per_gallon'] != $_POST['cost_per_gallon']) {
                    $old_cost = number_format($original_fuel['cost_per_gallon'], 3);
                    $new_cost = number_format($_POST['cost_per_gallon'], 3);
                    $changes[] = "Cost per gallon changed from \${$old_cost} to \${$new_cost}";
                }
                if ($original_fuel['truck_id'] != $_POST['truck_id']) {
                    $old_truck = $original_fuel['truck_id'] ?: 'N/A';
                    $new_truck = $_POST['truck_id'] ?: 'N/A';
                    $changes[] = "Truck ID changed from {$old_truck} to {$new_truck}";
                }
                if ($original_fuel['odometer'] != $_POST['odometer']) {
                    $old_odo = $original_fuel['odometer'] ? number_format($original_fuel['odometer']) : 'N/A';
                    $new_odo = $_POST['odometer'] ? number_format($_POST['odometer']) : 'N/A';
                    $changes[] = "Odometer changed from {$old_odo} to {$new_odo}";
                }
                if ($original_fuel['notes'] != $_POST['notes']) {
                    $changes[] = "Notes updated";
                }
                if ($update_receipt) {
                    $changes[] = "Receipt file updated";
                }

                $fuel_date = date('M d, Y', strtotime($_POST['fuel_date']));
                $total_cost = number_format($_POST['gallons'] * $_POST['cost_per_gallon'], 2);

                $desc = "Updated fuel entry for {$driver_name} on {$fuel_date}. "
                    . "Total cost: \${$total_cost}. ";

                if (!empty($changes)) {
                    $desc .= "Changes: " . implode(', ', $changes) . ".";
                } else {
                    $desc .= "No changes detected.";
                }

                log_user_action($conn, $admin_id, $admin_type, 'edit', $desc, 'fuel management');
            }

            $response = ['success' => true, 'message' => 'Fuel entry updated successfully'];
        }
    }

} catch (Exception $e) {
    // Log error if admin is available
    if ($admin_id) {
        $error_desc = "Error in fuel management: " . $e->getMessage();
        log_user_action($conn, $admin_id, $admin_type, 'error', $error_desc, 'fuel management');
    }

    $response = ['success' => false, 'message' => $e->getMessage()];
}

echo json_encode($response);
?>