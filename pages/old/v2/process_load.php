<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$admin_id = $_SESSION['admin_id'];
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            // Validate required fields
            $required_fields = [
                'carrier',
                'company',
                'load_date',
                'origin',
                'destination',
                'loaded_miles',
                'deadhead_miles',
                'pickup_time',
                'dropoff_time',
                'truck_number',
                'trailer_number',
                'driver_id',
                'weight'
            ];

            foreach ($required_fields as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("$field is required");
                }
            }

            // Check for duplicate load number
            $stmt = $conn->prepare("SELECT id FROM tblloads WHERE load_number = ?");
            $stmt->execute([$_POST['load_number']]);
            if ($stmt->fetch()) {
                throw new Exception("Load number already exists");
            }

            // Calculate rate per mile if rate amount is provided
            $rate_per_mile = null;
            if (!empty($_POST['rate_amount']) && !empty($_POST['loaded_miles'])) {
                $rate_per_mile = $_POST['rate_amount'] / $_POST['loaded_miles'];
            }

            // Insert new load
            $stmt = $conn->prepare("INSERT INTO tblloads (
                load_number, carrier, company, load_date, origin, destination,
                loaded_miles, deadhead_miles, pickup_time, dropoff_time,
                truck_number, trailer_number, driver_id, weight,
                rate_amount, rate_per_mile, factoring_company, status, notes,
                created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([
                $_POST['load_number'],
                $_POST['carrier'],
                $_POST['company'],
                $_POST['load_date'],
                $_POST['origin'],
                $_POST['destination'],
                $_POST['loaded_miles'],
                $_POST['deadhead_miles'],
                $_POST['pickup_time'],
                $_POST['dropoff_time'],
                $_POST['truck_number'],
                $_POST['trailer_number'],
                $_POST['driver_id'],
                $_POST['weight'],
                $_POST['rate_amount'] ?: null,
                $rate_per_mile,
                $_POST['factoring_company'] ?: null,
                'Pending',
                $_POST['notes'] ?: null,
                $admin_id
            ]);

            $load_id = $conn->lastInsertId();

            // Log history
            $stmt = $conn->prepare("INSERT INTO tblload_history (load_id, action, changes, performed_by) 
                                  VALUES (?, 'Created', ?, ?)");
            $stmt->execute([$load_id, json_encode($_POST), $admin_id]);

            echo json_encode(['success' => true, 'message' => 'Load added successfully']);
            break;

        case 'edit':
            if (empty($_POST['id'])) {
                throw new Exception("Load ID is required");
            }

            // Get current load data
            $stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $current_load = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current_load) {
                throw new Exception("Load not found");
            }

            if ($current_load['status'] === 'Confirmed') {
                throw new Exception("Cannot edit confirmed load");
            }

            // Calculate rate per mile if rate amount is provided
            $rate_per_mile = null;
            if (!empty($_POST['rate_amount']) && !empty($_POST['loaded_miles'])) {
                $rate_per_mile = $_POST['rate_amount'] / $_POST['loaded_miles'];
            }

            // Update load
            $stmt = $conn->prepare("UPDATE tblloads SET 
                carrier = ?, company = ?, load_date = ?, origin = ?, destination = ?,
                loaded_miles = ?, deadhead_miles = ?, pickup_time = ?, dropoff_time = ?,
                truck_number = ?, trailer_number = ?, driver_id = ?, weight = ?,
                rate_amount = ?, rate_per_mile = ?, factoring_company = ?,
                notes = ?
                WHERE id = ?");

            $stmt->execute([
                $_POST['carrier'],
                $_POST['company'],
                $_POST['load_date'],
                $_POST['origin'],
                $_POST['destination'],
                $_POST['loaded_miles'],
                $_POST['deadhead_miles'],
                $_POST['pickup_time'],
                $_POST['dropoff_time'],
                $_POST['truck_number'],
                $_POST['trailer_number'],
                $_POST['driver_id'],
                $_POST['weight'],
                $_POST['rate_amount'] ?: null,
                $rate_per_mile,
                $_POST['factoring_company'] ?: null,
                $_POST['notes'] ?: null,
                $_POST['id']
            ]);

            // Log history
            $changes = array_diff_assoc($_POST, $current_load);
            if (!empty($changes)) {
                $stmt = $conn->prepare("INSERT INTO tblload_history (load_id, action, changes, performed_by) 
                                      VALUES (?, 'Updated', ?, ?)");
                $stmt->execute([$_POST['id'], json_encode($changes), $admin_id]);
            }

            echo json_encode(['success' => true, 'message' => 'Load updated successfully']);
            break;

        case 'confirm':
            if (empty($_POST['id'])) {
                throw new Exception("Load ID is required");
            }

            // Get current load data
            $stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $load = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$load) {
                throw new Exception("Load not found");
            }

            if ($load['status'] === 'Confirmed') {
                throw new Exception("Load is already confirmed");
            }

            // Determine user id and type for confirmation
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
                $confirmed_by = $_SESSION['admin_id'];
                $confirmed_by_type = 'admin';
            } else {
                $confirmed_by = $_SESSION['admin_id']; // This is user_id for accounting
                $confirmed_by_type = 'user';
            }

            // Start transaction
            $conn->beginTransaction();

            try {
                // Update load status
                $stmt = $conn->prepare("UPDATE tblloads SET 
                    status = 'Confirmed',
                    confirmed_date = CURRENT_TIMESTAMP,
                    confirmed_by = ?,
                    confirmed_by_type = ?
                    WHERE id = ?");
                $stmt->execute([$confirmed_by, $confirmed_by_type, $_POST['id']]);

                // Log history
                $history_performed_by = ($confirmed_by_type === 'admin') ? $confirmed_by : 1; // 1 = super admin
                $stmt = $conn->prepare("INSERT INTO tblload_history (load_id, action, changes, performed_by) 
                                      VALUES (?, 'Confirmed', ?, ?)");
                $stmt->execute([
                    $_POST['id'],
                    json_encode(new stdClass()),
                    $history_performed_by
                ]);

                // Commit transaction
                $conn->commit();

                echo json_encode(['success' => true, 'message' => 'Load confirmed successfully']);
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                throw $e;
            }
            break;

        case 'delete':
            if (empty($_POST['id'])) {
                throw new Exception("Load ID is required");
            }

            // Get current load data
            $stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $load = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$load) {
                throw new Exception("Load not found");
            }

            if ($load['status'] === 'Confirmed') {
                throw new Exception("Cannot delete confirmed load");
            }

            // Start transaction
            $conn->beginTransaction();

            try {
                // Delete load history first
                $stmt = $conn->prepare("DELETE FROM tblload_history WHERE load_id = ?");
                $stmt->execute([$_POST['id']]);

                // Then delete the load
                $stmt = $conn->prepare("DELETE FROM tblloads WHERE id = ?");
                $stmt->execute([$_POST['id']]);

                // Commit transaction
                $conn->commit();

                echo json_encode(['success' => true, 'message' => 'Load deleted successfully']);
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                throw $e;
            }
            break;

        case 'import':
            if (empty($_POST['loads'])) {
                throw new Exception("No loads selected for import");
            }

            $loads = json_decode($_POST['loads'], true);
            $imported = 0;

            foreach ($loads as $dispatch_load_id) {
                // Get dispatch load data
                $stmt = $conn->prepare("SELECT * FROM tbldispatch WHERE id = ?");
                $stmt->execute([$dispatch_load_id]);
                $dispatch_load = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$dispatch_load) {
                    continue;
                }

                // Check if load already exists
                $stmt = $conn->prepare("SELECT id FROM tblloads WHERE load_number = ?");
                $stmt->execute([$dispatch_load['load_number']]);
                if ($stmt->fetch()) {
                    continue;
                }

                // Insert new load
                $stmt = $conn->prepare("INSERT INTO tblloads (
                    load_number, carrier, company, load_date, origin, destination,
                    loaded_miles, deadhead_miles, pickup_time, dropoff_time,
                    truck_number, trailer_number, driver_id, weight,
                    rate_amount, rate_per_mile, factoring_company, status, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $stmt->execute([
                    $dispatch_load['load_number'],
                    $dispatch_load['carrier'],
                    $dispatch_load['company'],
                    $dispatch_load['load_date'],
                    $dispatch_load['origin'],
                    $dispatch_load['destination'],
                    $dispatch_load['loaded_miles'],
                    $dispatch_load['deadhead_miles'],
                    $dispatch_load['pickup_time'],
                    $dispatch_load['dropoff_time'],
                    $dispatch_load['truck_number'],
                    $dispatch_load['trailer_number'],
                    $dispatch_load['driver_id'],
                    $dispatch_load['weight'],
                    $dispatch_load['rate_amount'],
                    $dispatch_load['rate_per_mile'],
                    $dispatch_load['factoring_company'],
                    'Pending',
                    $dispatch_load['notes'],
                    $admin_id
                ]);

                $load_id = $conn->lastInsertId();

                // Log history
                $stmt = $conn->prepare("INSERT INTO tblload_history (load_id, action, changes, performed_by) 
                                      VALUES (?, 'Created', ?, ?)");
                $stmt->execute([$load_id, json_encode($dispatch_load), $admin_id]);

                $imported++;
            }

            echo json_encode([
                'success' => true,
                'message' => "Successfully imported $imported loads"
            ]);
            break;

        case 'process':
            if (empty($_POST['id'])) {
                throw new Exception("Load ID is required");
            }

            // Get current load data
            $stmt = $conn->prepare("SELECT * FROM tblloads WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $load = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$load) {
                throw new Exception("Load not found");
            }

            if ($load['status'] !== 'Confirmed') {
                throw new Exception("Only confirmed loads can be marked as processed");
            }

            // Start transaction
            $conn->beginTransaction();

            try {
                // Update load status
                $stmt = $conn->prepare("UPDATE tblloads SET 
                    status = 'Processed',
                    processed_date = CURRENT_TIMESTAMP,
                    processed_by = ?
                    WHERE id = ?");
                $stmt->execute([$admin_id, $_POST['id']]);

                // Log history
                $stmt = $conn->prepare("INSERT INTO tblload_history (load_id, action, changes, performed_by) 
                                      VALUES (?, 'Processed', ?, ?)");
                $stmt->execute([
                    $_POST['id'],
                    json_encode(['status' => 'Processed']),
                    $admin_id
                ]);

                // Commit transaction
                $conn->commit();

                echo json_encode(['success' => true, 'message' => 'Load marked as processed successfully']);
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollBack();
                throw $e;
            }
            break;

        default:
            throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
