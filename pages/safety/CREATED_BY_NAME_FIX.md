# Fix for created_by_name showing "Unknown" in Driver Hiring System

## Problem
When safety users add new records through the safety compliance system (including driver applications, safety alerts, training logs, etc.), the `created_by_name` field was being saved as "Unknown" instead of the actual user's name.

## Root Cause
The issue was in the API endpoints that handle driver application creation. The code was only looking for `$_SESSION['user_name']` but for safety users, the session variables are set differently during login:

- `$_SESSION['admin_id']` - User ID
- `$_SESSION['admin_name']` - User name  
- `$_SESSION['user_name']` - User name (for API compatibility)
- `$_SESSION['user_type']` - 'safety'

The API was falling back to "Unknown" if `$_SESSION['user_name']` wasn't found, but it should also check `$_SESSION['admin_name']` for safety users.

## Solution
Updated the session variable handling logic in the following API files:

1. **pages/safety/api/driver_applications.php**
2. **pages/safety/api/hiring_management.php**

### Changes Made:

1. **Enhanced Session Variable Logic**: 
   - For safety users, try multiple session variables: `$_SESSION['user_name']` → `$_SESSION['admin_name']` → 'Unknown'
   - For other user types, use the same fallback logic

2. **Database Fallback**: 
   - If the name is still "Unknown" and we have a user ID, fetch the name from the database
   - This provides an additional safety net

3. **Debug Logging**: 
   - Added error logging to help troubleshoot session issues
   - Logs session variables and final creator values

### Code Changes:

```php
// Before (problematic code):
$created_by_name = $_SESSION['user_name'] ?? 'Unknown';

// After (fixed code):
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'safety') {
    $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
} else {
    $created_by_name = $_SESSION['user_name'] ?? $_SESSION['admin_name'] ?? 'Unknown';
}

// If still unknown, try to fetch from database
if ($created_by_name === 'Unknown' && $created_by) {
    try {
        $stmt = $this->conn->prepare("SELECT name FROM tbluser WHERE id = ?");
        $stmt->execute([$created_by]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && $user['name']) {
            $created_by_name = $user['name'];
        }
    } catch (Exception $e) {
        error_log("Failed to fetch user name from database: " . $e->getMessage());
    }
}
```

## Files Modified:
- `pages/safety/api/driver_applications.php` - Main application submission API
- `pages/safety/api/hiring_management.php` - Road test, orientation, probation, and interview APIs
- `pages/safety/api/safety_alerts.php` - Safety alerts and violations API
- `pages/safety/api/daily_monitoring.php` - Daily monitoring and compliance tracking API
- `pages/safety/api/safety_files.php` - Safety files and documentation API
- `pages/safety/api/training_logs.php` - Training logs and attendance API
- `pages/safety/api/inspections.php` - Vehicle and equipment inspections API
- `pages/safety/api/followups.php` - Follow-up tasks and reminders API
- `pages/safety/api/post_incident.php` - Post-incident checklists API
- `pages/safety/api/maintenance_schedules.php` - Maintenance scheduling API
- `pages/safety/api/maintenance.php` - Maintenance records and logs API
- `pages/safety/api/final_resolutions.php` - Claim resolutions API
- `pages/safety/api/claims.php` - Claims management API
- `pages/safety/api/driver_safety_files.php` - Driver safety files API

## Testing:
1. Use the test script: `pages/safety/test_session.php` to verify session variables
2. Add new records as a safety user in any of the following areas:
   - Driver applications
   - Safety alerts
   - Training logs
   - Daily monitoring
   - Safety files
   - Inspections
   - Claims
   - Maintenance records
   - Driver safety files
3. Verify that the `created_by_name` field shows the correct user name instead of "Unknown"

## Prevention:
- The enhanced logic now handles multiple session variable patterns
- Database fallback ensures names are retrieved even if session variables are missing
- Debug logging helps identify session issues quickly 