<?php
function has_access($feature)
{
    $user_type = $_SESSION['user_type'] ?? null;
    $user_source = $_SESSION['source'] ?? null;
    $user_id = $_SESSION['admin_id'] ?? null;

    // Exempt tbladmin: always allow
    if ($user_source === 'tbladmin')
        return true;
    // tbluser non-admin: always allow
    if ($user_type !== 'admin')
        return true;

    // For tbluser admin, check allowed features
    if (!isset($GLOBALS['allowed_features'])) {
        // Fetch allowed features if not already set
        global $conn;
        $allowed_features = [];
        if ($user_id) {
            $stmt = $conn->prepare("SELECT permission FROM user_permissions WHERE user_id = ? AND granted = 1");
            $stmt->execute([$user_id]);
            $allowed_features = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        $GLOBALS['allowed_features'] = $allowed_features;
    }
    return in_array($feature, $GLOBALS['allowed_features']);
}