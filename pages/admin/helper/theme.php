<?php
$theme_color = 'green';
if (isset($_SESSION['admin_id'])) {
    $user_id = $_SESSION['admin_id'];
    $usertype = $_SESSION['user_type'] ?? 'admin';
    $stmt = $conn->prepare("SELECT theme_color FROM tbl_system_theme WHERE user_id = ? AND usertype = ? LIMIT 1");
    $stmt->execute([$user_id, $usertype]);
    $theme_row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($theme_row && in_array($theme_row['theme_color'], ['green', 'blue', 'light', 'dark'])) {
        $theme_color = $theme_row['theme_color'];
    }
}