<?php
session_start();
require_once '../config/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

// Function to validate VIN number
function isValidVIN($vin)
{
    return preg_match('/^[A-Z0-9]{17}$/', $vin);
}

// Function to validate truck number
function isValidTruckNumber($number)
{
    return preg_match('/^[A-Za-z0-9-]+$/', $number);
}

// Handle different actions
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        // Validate required fields
        if (!isset(
            $_POST['driver_id'],
            $_POST['truck_number'],
            $_POST['vin_number'],
            $_POST['agreement_date'],
            $_POST['rental_amount']
        )) {
            $_SESSION['error'] = "All required fields must be filled out.";
            header("Location: add_rental.php");
            exit();
        }

        // Validate VIN and truck number
        if (!isValidVIN($_POST['vin_number'])) {
            $_SESSION['error'] = "Invalid VIN number format.";
            header("Location: add_rental.php");
            exit();
        }

        if (!isValidTruckNumber($_POST['truck_number'])) {
            $_SESSION['error'] = "Invalid truck number format.";
            header("Location: add_rental.php");
            exit();
        }

        try {
            // Check if this truck/VIN combination already exists
            $stmt = $conn->prepare("SELECT id FROM truck_rentals WHERE truck_number = ? AND vin_number = ?");
            $stmt->execute([$_POST['truck_number'], $_POST['vin_number']]);
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "This truck/VIN combination already exists.";
                header("Location: add_rental.php");
                exit();
            }

            // Insert new rental
            $stmt = $conn->prepare("INSERT INTO truck_rentals (driver_id, truck_number, vin_number, 
                                  agreement_date, rental_amount, notes, is_confirmed) 
                                  VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([
                $_POST['driver_id'],
                $_POST['truck_number'],
                $_POST['vin_number'],
                $_POST['agreement_date'],
                $_POST['rental_amount'],
                $_POST['notes'] ?? null
            ]);

            $_SESSION['success'] = "Truck rental added successfully.";
            header("Location: truck_rentals.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error adding rental: " . $e->getMessage();
            header("Location: add_rental.php");
            exit();
        }
        break;

    case 'edit':
        if (!isset(
            $_POST['id'],
            $_POST['driver_id'],
            $_POST['truck_number'],
            $_POST['vin_number'],
            $_POST['agreement_date'],
            $_POST['rental_amount']
        )) {
            $_SESSION['error'] = "All required fields must be filled out.";
            header("Location: edit_rental.php?id=" . $_POST['id']);
            exit();
        }

        // Validate VIN and truck number
        if (!isValidVIN($_POST['vin_number'])) {
            $_SESSION['error'] = "Invalid VIN number format.";
            header("Location: edit_rental.php?id=" . $_POST['id']);
            exit();
        }

        if (!isValidTruckNumber($_POST['truck_number'])) {
            $_SESSION['error'] = "Invalid truck number format.";
            header("Location: edit_rental.php?id=" . $_POST['id']);
            exit();
        }

        try {
            // Check if this truck/VIN combination already exists for a different rental
            $stmt = $conn->prepare("SELECT id FROM truck_rentals 
                                  WHERE truck_number = ? AND vin_number = ? AND id != ?");
            $stmt->execute([$_POST['truck_number'], $_POST['vin_number'], $_POST['id']]);
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "This truck/VIN combination already exists for another rental.";
                header("Location: edit_rental.php?id=" . $_POST['id']);
                exit();
            }

            // Update rental
            $stmt = $conn->prepare("UPDATE truck_rentals 
                                  SET driver_id = ?, truck_number = ?, vin_number = ?, 
                                      agreement_date = ?, rental_amount = ?, notes = ? 
                                  WHERE id = ?");
            $stmt->execute([
                $_POST['driver_id'],
                $_POST['truck_number'],
                $_POST['vin_number'],
                $_POST['agreement_date'],
                $_POST['rental_amount'],
                $_POST['notes'] ?? null,
                $_POST['id']
            ]);

            $_SESSION['success'] = "Truck rental updated successfully.";
            header("Location: truck_rentals.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating rental: " . $e->getMessage();
            header("Location: edit_rental.php?id=" . $_POST['id']);
            exit();
        }
        break;

    case 'confirm':
        if (!isset($_GET['id'])) {
            $_SESSION['error'] = "Invalid rental ID.";
            header("Location: truck_rentals.php");
            exit();
        }

        try {
            $stmt = $conn->prepare("UPDATE truck_rentals SET is_confirmed = TRUE WHERE id = ?");
            $stmt->execute([$_GET['id']]);

            $_SESSION['success'] = "Truck rental confirmed successfully.";
            header("Location: truck_rentals.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error confirming rental: " . $e->getMessage();
            header("Location: truck_rentals.php");
            exit();
        }
        break;

    case 'delete':
        if (!isset($_GET['id'])) {
            $_SESSION['error'] = "Invalid rental ID.";
            header("Location: truck_rentals.php");
            exit();
        }

        try {
            // Check if there are any payments made
            $stmt = $conn->prepare("SELECT COUNT(*) FROM truck_rental_payments WHERE rental_id = ?");
            $stmt->execute([$_GET['id']]);
            if ($stmt->fetchColumn() > 0) {
                $_SESSION['error'] = "Cannot delete rental with existing payments.";
                header("Location: truck_rentals.php");
                exit();
            }

            // Delete the rental
            $stmt = $conn->prepare("DELETE FROM truck_rentals WHERE id = ?");
            $stmt->execute([$_GET['id']]);

            $_SESSION['success'] = "Truck rental deleted successfully.";
            header("Location: truck_rentals.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting rental: " . $e->getMessage();
            header("Location: truck_rentals.php");
            exit();
        }
        break;

    default:
        $_SESSION['error'] = "Invalid action specified.";
        header("Location: truck_rentals.php");
        exit();
}
