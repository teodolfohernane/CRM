<?php
header('Content-Type: application/json');
error_reporting(0);
require_once '../config/db_connect.php';

$usertype = $_GET['usertype'] ?? '';
$report_type = $_GET['report_type'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$chart_type = $_GET['chart_type'] ?? 'bar';

// Additional filters that might be passed
$status = $_GET['status'] ?? '';
$location = $_GET['location'] ?? '';
$lead_id = $_GET['lead_id'] ?? '';
$viewed_status = $_GET['viewed_status'] ?? '';

$result = [];

try {
    // Route to appropriate API based on usertype and report_type
    $api_endpoint = '';
    
    switch ($usertype) {
        case 'sales':
            switch ($report_type) {
                case 'leads':
                    $api_endpoint = 'get_sales_leads_report.php';
                    break;
                case 'followups':
                    $api_endpoint = 'get_sales_followups_report.php';
                    break;
                default:
                    throw new Exception("Unknown sales report type: $report_type");
            }
            break;
            
        case 'driver':
            switch ($report_type) {
                case 'tolls_violations':
                    $api_endpoint = 'get_driver_tolls_violations_report.php';
                    break;
                case 'fuel_logs':
                    $api_endpoint = 'get_driver_fuel_logs_report.php';
                    break;
                case 'loads':
                    $api_endpoint = 'get_driver_loads_report.php';
                    break;
                case 'loan_requests':
                    $api_endpoint = 'get_driver_loan_requests_report.php';
                    break;
                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown driver report type: ' . $report_type]);
                    exit;
            }
            break;
            
        case 'safety':
            switch ($report_type) {
                case 'claims':
                    $api_endpoint = 'get_safety_claims_report.php';
                    break;
                case 'maintenance':
                    $api_endpoint = 'get_safety_maintenance_report.php';
                    break;
                default:
                    throw new Exception("Unknown safety report type: $report_type");
            }
            break;
            
        case 'accounting':
            switch ($report_type) {
                case 'expenses':
                    $api_endpoint = 'get_accounting_expenses_report.php';
                    break;
                case 'payroll':
                    $api_endpoint = 'get_accounting_payroll_report.php';
                    break;
                case 'loans':
                    $api_endpoint = 'get_accounting_loans_report.php';
                    break;
                case 'dept_payroll':
                    $api_endpoint = 'get_accounting_dept_payroll_report.php';
                    break;
                case 'lease_purchases':
                    $api_endpoint = 'get_accounting_lease_purchases_report.php';
                    break;
                case 'asset_transport_expenses':
                    $api_endpoint = 'get_accounting_asset_transport_expenses_report.php';
                    break;
                default:
                    throw new Exception("Unknown accounting report type: $report_type");
            }
            break;
            
        case 'dispatch':
            switch ($report_type) {
                case 'loads':
                    // Use the driver loads report builder which returns chart + summary
                    $api_endpoint = 'get_driver_loads_report.php';
                    break;
                case 'schedules':
                    // Route to schedules analytics endpoint (added below in this folder)
                    $api_endpoint = 'get_dispatch_schedules_report.php';
                    break;
                default:
                    throw new Exception("Unknown dispatch report type: $report_type");
            }
            break;
            
        default:
            throw new Exception("Unknown usertype: $usertype");
    }
    
    if (!$api_endpoint) {
        throw new Exception("No API endpoint found for usertype: $usertype, report_type: $report_type");
    }
    
    // Build the API URL with parameters
    $api_url = $api_endpoint . '?';
    $params = [];
    
    // Common parameters
    if ($user_id) $params[] = "user_id=" . urlencode($user_id);
    if ($date_from) $params[] = "date_from=" . urlencode($date_from);
    if ($date_to) $params[] = "date_to=" . urlencode($date_to);
    if ($chart_type) $params[] = "chart_type=" . urlencode($chart_type);
    
    // Specific parameters based on report type
    if ($usertype === 'sales') {
        if ($report_type === 'leads') {
            if ($status) $params[] = "status=" . urlencode($status);
            if ($location) $params[] = "location=" . urlencode($location);
        } elseif ($report_type === 'followups') {
            if ($lead_id) $params[] = "lead_id=" . urlencode($lead_id);
            if ($viewed_status !== '') $params[] = "viewed_status=" . urlencode($viewed_status);
        }
    }
    
    $api_url .= implode('&', $params);
    
    // Include the specific API file
    $api_file_path = __DIR__ . '/' . $api_endpoint;
    
    if (!file_exists($api_file_path)) {
        throw new Exception("API endpoint file not found: $api_endpoint");
    }
    
    // Set the GET parameters for the included file
    $_GET['user_id'] = $user_id;
    $_GET['date_from'] = $date_from;
    $_GET['date_to'] = $date_to;
    $_GET['chart_type'] = $chart_type;
    
    // Set specific parameters based on report type
    if ($usertype === 'sales') {
        if ($report_type === 'leads') {
            $_GET['status'] = $status;
            $_GET['location'] = $location;
        } elseif ($report_type === 'followups') {
            $_GET['lead_id'] = $lead_id;
            $_GET['viewed_status'] = $viewed_status;
        }
    }
    
    // Capture the output from the included file
    ob_start();
    include $api_file_path;
    $output = ob_get_clean();
    
    // Return the output from the specific API
    echo $output;
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
