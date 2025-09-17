<?php
/**
 * Helper functions for the lease management system
 */

if (!function_exists('getAdminInfo')):
/**
 * Get admin information from the database
 * 
 * @param PDO $conn Database connection
 * @param int $admin_id Admin ID
 * @return array|false Admin information or false if not found
 */
function getAdminInfo($conn, $admin_id) {
    $stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
    $stmt->execute([$admin_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
endif;

if (!function_exists('formatCurrency')):
/**
 * Format currency amount for display
 * 
 * @param float $amount Amount to format
 * @return string Formatted amount with currency symbol
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}
endif;

if (!function_exists('formatDate')):
/**
 * Format date for display
 * 
 * @param string $date Date string
 * @param string $format Output format (default: 'M d, Y')
 * @return string Formatted date
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}
endif;

if (!function_exists('generateContractNumber')):
/**
 * Generate a unique contract number
 * 
 * @param PDO $conn Database connection
 * @return string Unique contract number
 */
function generateContractNumber($conn) {
    $prefix = 'LP' . date('Ymd');
    $stmt = $conn->prepare("SELECT MAX(contract_number) as max_number 
                           FROM tbllease_purchases 
                           WHERE contract_number LIKE ?");
    $like_pattern = $prefix . '%';
    $stmt->execute([$like_pattern]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['max_number']) {
        $last_number = intval(substr($result['max_number'], -3));
        $new_number = $last_number + 1;
    } else {
        $new_number = 1;
    }
    
    return $prefix . str_pad($new_number, 3, '0', STR_PAD_LEFT);
}
endif;

if (!function_exists('validateVIN')):
/**
 * Validate VIN number
 * 
 * @param string $vin VIN number to validate
 * @return bool True if valid, false otherwise
 */
function validateVIN($vin) {
    // Remove any spaces and convert to uppercase
    $vin = strtoupper(str_replace(' ', '', $vin));
    
    // Check length
    if (strlen($vin) !== 17) {
        return false;
    }
    
    // Check for invalid characters (I, O, Q)
    if (preg_match('/[IOQ]/', $vin)) {
        return false;
    }
    
    return true;
}
endif;

if (!function_exists('getLeaseDetails')):
/**
 * Get lease contract details
 * 
 * @param PDO $conn Database connection
 * @param int $lease_id Lease ID
 * @return array|false Lease information or false if not found
 */
function getLeaseDetails($conn, $lease_id) {
    $stmt = $conn->prepare("SELECT lp.*, 
                           CONCAT(d.first_name, ' ', d.last_name) as driver_name,
                           d.status as driver_status
                           FROM tbllease_purchases lp
                           JOIN tbldrivers d ON lp.driver_id = d.id
                           WHERE lp.id = ?");
    $stmt->execute([$lease_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
endif;

if (!function_exists('getLeasePaymentSummary')):
/**
 * Get lease payment summary
 * 
 * @param PDO $conn Database connection
 * @param int $lease_id Lease ID
 * @return array Payment summary information
 */
function getLeasePaymentSummary($conn, $lease_id) {
    $stmt = $conn->prepare("SELECT 
                           COUNT(*) as total_payments,
                           SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_payments,
                           SUM(amount) as total_amount,
                           SUM(CASE WHEN status = 'Confirmed' THEN amount ELSE 0 END) as confirmed_amount
                           FROM tbllease_purchase_payments
                           WHERE lease_id = ?");
    $stmt->execute([$lease_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
endif;

if (!function_exists('logLeaseAction')):
/**
 * Log lease action in history
 * 
 * @param PDO $conn Database connection
 * @param int $lease_id Lease ID
 * @param string $action Action performed
 * @param int $admin_id Admin ID who performed the action
 * @param array|null $old_values Old values (optional)
 * @param array|null $new_values New values (optional)
 * @return bool True if logged successfully, false otherwise
 */
function logLeaseAction($conn, $lease_id, $action, $admin_id, $old_values = null, $new_values = null) {
    $stmt = $conn->prepare("INSERT INTO tbllease_purchase_history (
        lease_id, action, changed_by, old_values, new_values
    ) VALUES (?, ?, ?, ?, ?)");
    
    $old_json = $old_values ? json_encode($old_values) : null;
    $new_json = $new_values ? json_encode($new_values) : null;
    
    return $stmt->execute([$lease_id, $action, $admin_id, $old_json, $new_json]);
}
endif;

if (!function_exists('isDateWithinContractPeriod')):
/**
 * Check if a date is within contract period
 * 
 * @param string $date Date to check
 * @param string $start_date Contract start date
 * @param string $end_date Contract end date
 * @return bool True if date is within period, false otherwise
 */
function isDateWithinContractPeriod($date, $start_date, $end_date) {
    $check_date = strtotime($date);
    $start = strtotime($start_date);
    $end = strtotime($end_date);
    
    return ($check_date >= $start && $check_date <= $end);
}
endif;

if (!function_exists('getActiveDrivers')):
/**
 * Get active drivers for dropdown
 * 
 * @param PDO $conn Database connection
 * @return array List of active drivers
 */
function getActiveDrivers($conn) {
    $stmt = $conn->prepare("SELECT id, first_name, last_name 
                           FROM tbldrivers 
                           WHERE status = 'Active' 
                           ORDER BY first_name, last_name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
endif;

if (!function_exists('formatNumber')):
/**
 * Format number for display (e.g., 1.2K, 1.5M)
 * 
 * @param float $number Number to format
 * @return string Formatted number
 */
function formatNumber($number) {
    if ($number >= 1000000) {
        return number_format($number/1000000, 1) . 'M';
    } elseif ($number >= 1000) {
        return number_format($number/1000, 1) . 'K';
    }
    return number_format($number);
}
endif;
?> 