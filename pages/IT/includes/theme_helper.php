<?php
// Theme Helper - Apply dynamic theme to IT pages
// Include this file in other IT pages to apply the selected theme

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db_connect.php';

// Get current theme from database
$currentTheme = 'blue'; // default
try {
    $stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'theme' LIMIT 1");
    $stmt->execute();
    $themeResult = $stmt->fetchColumn();
    if ($themeResult) {
        $currentTheme = $themeResult;
    }
} catch (Exception $e) {
    // Use default theme if database error
}

// Generate theme CSS based on selected theme
if (!function_exists('getThemeCSS')) {
function getThemeCSS($theme) {
    switch($theme) {
        case 'green':
            return '
            :root {
                --primary-color: #5BC05F;
                --primary-hover: #43B049;
                --primary-light: #7BC87F;
                --primary-bg: #F0F9F0;
                --primary-border: #C8E6C9;
                --primary-text: #2E5A30;
                --bg-main: #F0F9F0;
                --bg-card: #ffffff;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --border-color: #C8E6C9;
            }
            body { background-color: var(--bg-main) !important; }
            .bg-gray-50 { background-color: var(--bg-main) !important; }
            .bg-white { background-color: var(--bg-card) !important; }
            .text-gray-900 { color: var(--text-primary) !important; }
            .text-gray-600 { color: var(--text-secondary) !important; }
            .border-gray-200 { border-color: var(--border-color) !important; }
            .theme-primary { background-color: var(--primary-color) !important; }
            .theme-primary-hover:hover { background-color: var(--primary-hover) !important; }
            .theme-primary-bg { background-color: var(--primary-bg) !important; }
            .theme-primary-border { border-color: var(--primary-border) !important; }
            .theme-primary-text { color: var(--primary-color) !important; }
            .theme-primary-ring { --tw-ring-color: var(--primary-color) !important; }
            .theme-sidebar { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .hero-banner { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .theme-sidebar-item:hover { background-color: rgba(255,255,255,0.1) !important; }
            .theme-sidebar-item.active { background-color: rgba(255,255,255,0.2) !important; }
            
            /* Comprehensive Highlight Colors */
            .hover\\:bg-emerald-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-emerald-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100:hover { background-color: var(--primary-bg) !important; }
            .bg-emerald-100 { background-color: var(--primary-bg) !important; }
            .bg-emerald-50 { background-color: var(--primary-bg) !important; }
            .bg-blue-100 { background-color: var(--primary-bg) !important; }
            .bg-blue-50 { background-color: var(--primary-bg) !important; }
            .text-emerald-700 { color: var(--primary-text) !important; }
            .text-emerald-600 { color: var(--primary-color) !important; }
            .text-blue-700 { color: var(--primary-text) !important; }
            .text-blue-600 { color: var(--primary-color) !important; }
            .border-emerald-200 { border-color: var(--primary-border) !important; }
            .border-emerald-500 { border-color: var(--primary-color) !important; }
            .border-blue-200 { border-color: var(--primary-border) !important; }
            .border-blue-500 { border-color: var(--primary-color) !important; }
            .ring-emerald-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-emerald-500 { --tw-ring-color: var(--primary-color) !important; }
            .ring-blue-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-blue-500 { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-emerald-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-blue-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:border-emerald-500:focus { border-color: var(--primary-color) !important; }
            .focus\\:border-blue-500:focus { border-color: var(--primary-color) !important; }
            ';
            
        case 'blue':
            return '
            :root {
                --primary-color: #0046FF;
                --primary-hover: #0039CC;
                --primary-light: #3366FF;
                --primary-bg: #E6F0FF;
                --primary-border: #B3D1FF;
                --primary-text: #001A66;
                --bg-main: #E6F0FF;
                --bg-card: #ffffff;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --border-color: #B3D1FF;
            }
            body { background-color: var(--bg-main) !important; }
            .bg-gray-50 { background-color: var(--bg-main) !important; }
            .bg-white { background-color: var(--bg-card) !important; }
            .text-gray-900 { color: var(--text-primary) !important; }
            .text-gray-600 { color: var(--text-secondary) !important; }
            .border-gray-200 { border-color: var(--border-color) !important; }
            .theme-primary { background-color: var(--primary-color) !important; }
            .theme-primary-hover:hover { background-color: var(--primary-hover) !important; }
            .theme-primary-bg { background-color: var(--primary-bg) !important; }
            .theme-primary-border { border-color: var(--primary-border) !important; }
            .theme-primary-text { color: var(--primary-color) !important; }
            .theme-primary-ring { --tw-ring-color: var(--primary-color) !important; }
            .theme-sidebar { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .hero-banner { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .theme-sidebar-item:hover { background-color: rgba(255,255,255,0.1) !important; }
            .theme-sidebar-item.active { background-color: rgba(255,255,255,0.2) !important; }
            
            /* Comprehensive Highlight Colors */
            .hover\\:bg-emerald-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-emerald-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100:hover { background-color: var(--primary-bg) !important; }
            .bg-emerald-100 { background-color: var(--primary-bg) !important; }
            .bg-emerald-50 { background-color: var(--primary-bg) !important; }
            .bg-blue-100 { background-color: var(--primary-bg) !important; }
            .bg-blue-50 { background-color: var(--primary-bg) !important; }
            .text-emerald-700 { color: var(--primary-text) !important; }
            .text-emerald-600 { color: var(--primary-color) !important; }
            .text-blue-700 { color: var(--primary-text) !important; }
            .text-blue-600 { color: var(--primary-color) !important; }
            .border-emerald-200 { border-color: var(--primary-border) !important; }
            .border-emerald-500 { border-color: var(--primary-color) !important; }
            .border-blue-200 { border-color: var(--primary-border) !important; }
            .border-blue-500 { border-color: var(--primary-color) !important; }
            .ring-emerald-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-emerald-500 { --tw-ring-color: var(--primary-color) !important; }
            .ring-blue-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-blue-500 { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-emerald-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-blue-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:border-emerald-500:focus { border-color: var(--primary-color) !important; }
            .focus\\:border-blue-500:focus { border-color: var(--primary-color) !important; }
            ';
            
        case 'aesthetic_brown':
            return '
            :root {
                --primary-color: #4F200D;
                --primary-hover: #3D1A0A;
                --primary-light: #6B2A11;
                --primary-bg: #FDF6F0;
                --primary-border: #F4E4D6;
                --primary-text: #2D1207;
                --bg-main: #FDF6F0;
                --bg-card: #ffffff;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --border-color: #F4E4D6;
            }
            body { background-color: var(--bg-main) !important; }
            .bg-gray-50 { background-color: var(--bg-main) !important; }
            .bg-white { background-color: var(--bg-card) !important; }
            .text-gray-900 { color: var(--text-primary) !important; }
            .text-gray-600 { color: var(--text-secondary) !important; }
            .border-gray-200 { border-color: var(--border-color) !important; }
            .theme-primary { background-color: var(--primary-color) !important; }
            .theme-primary-hover:hover { background-color: var(--primary-hover) !important; }
            .theme-primary-bg { background-color: var(--primary-bg) !important; }
            .theme-primary-border { border-color: var(--primary-border) !important; }
            .theme-primary-text { color: var(--primary-color) !important; }
            .theme-primary-ring { --tw-ring-color: var(--primary-color) !important; }
            .theme-sidebar { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .hero-banner { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .theme-sidebar-item:hover { background-color: rgba(255,255,255,0.1) !important; }
            .theme-sidebar-item.active { background-color: rgba(255,255,255,0.2) !important; }
            
            /* Comprehensive Highlight Colors */
            .hover\\:bg-emerald-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-emerald-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100:hover { background-color: var(--primary-bg) !important; }
            .bg-emerald-100 { background-color: var(--primary-bg) !important; }
            .bg-emerald-50 { background-color: var(--primary-bg) !important; }
            .bg-blue-100 { background-color: var(--primary-bg) !important; }
            .bg-blue-50 { background-color: var(--primary-bg) !important; }
            .text-emerald-700 { color: var(--primary-text) !important; }
            .text-emerald-600 { color: var(--primary-color) !important; }
            .text-blue-700 { color: var(--primary-text) !important; }
            .text-blue-600 { color: var(--primary-color) !important; }
            .border-emerald-200 { border-color: var(--primary-border) !important; }
            .border-emerald-500 { border-color: var(--primary-color) !important; }
            .border-blue-200 { border-color: var(--primary-border) !important; }
            .border-blue-500 { border-color: var(--primary-color) !important; }
            .ring-emerald-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-emerald-500 { --tw-ring-color: var(--primary-color) !important; }
            .ring-blue-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-blue-500 { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-emerald-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-blue-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:border-emerald-500:focus { border-color: var(--primary-color) !important; }
            .focus\\:border-blue-500:focus { border-color: var(--primary-color) !important; }
            ';
            
        case 'purple':
            return '
            :root {
                --primary-color: #7F55B1;
                --primary-hover: #6B4A96;
                --primary-light: #9B7BC7;
                --primary-bg: #F3F0F7;
                --primary-border: #D1C4E9;
                --primary-text: #4A2C6B;
                --bg-main: #F3F0F7;
                --bg-card: #ffffff;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --border-color: #D1C4E9;
            }
            body { background-color: var(--bg-main) !important; }
            .bg-gray-50 { background-color: var(--bg-main) !important; }
            .bg-white { background-color: var(--bg-card) !important; }
            .text-gray-900 { color: var(--text-primary) !important; }
            .text-gray-600 { color: var(--text-secondary) !important; }
            .border-gray-200 { border-color: var(--border-color) !important; }
            .theme-primary { background-color: var(--primary-color) !important; }
            .theme-primary-hover:hover { background-color: var(--primary-hover) !important; }
            .theme-primary-bg { background-color: var(--primary-bg) !important; }
            .theme-primary-border { border-color: var(--primary-border) !important; }
            .theme-primary-text { color: var(--primary-color) !important; }
            .theme-primary-ring { --tw-ring-color: var(--primary-color) !important; }
            .theme-sidebar { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .hero-banner { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .theme-sidebar-item:hover { background-color: rgba(255,255,255,0.1) !important; }
            .theme-sidebar-item.active { background-color: rgba(255,255,255,0.2) !important; }
            
            /* Comprehensive Highlight Colors */
            .hover\\:bg-emerald-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-emerald-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100:hover { background-color: var(--primary-bg) !important; }
            .bg-emerald-100 { background-color: var(--primary-bg) !important; }
            .bg-emerald-50 { background-color: var(--primary-bg) !important; }
            .bg-blue-100 { background-color: var(--primary-bg) !important; }
            .bg-blue-50 { background-color: var(--primary-bg) !important; }
            .text-emerald-700 { color: var(--primary-text) !important; }
            .text-emerald-600 { color: var(--primary-color) !important; }
            .text-blue-700 { color: var(--primary-text) !important; }
            .text-blue-600 { color: var(--primary-color) !important; }
            .border-emerald-200 { border-color: var(--primary-border) !important; }
            .border-emerald-500 { border-color: var(--primary-color) !important; }
            .border-blue-200 { border-color: var(--primary-border) !important; }
            .border-blue-500 { border-color: var(--primary-color) !important; }
            .ring-emerald-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-emerald-500 { --tw-ring-color: var(--primary-color) !important; }
            .ring-blue-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-blue-500 { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-emerald-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-blue-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:border-emerald-500:focus { border-color: var(--primary-color) !important; }
            .focus\\:border-blue-500:focus { border-color: var(--primary-color) !important; }
            ';
            
        case 'pink':
            return '
            :root {
                --primary-color: #F7418F;
                --primary-hover: #E53888;
                --primary-light: #F9A8D4;
                --primary-bg: #FDF2F8;
                --primary-border: #F9A8D4;
                --primary-text: #831843;
                --bg-main: #FDF2F8;
                --bg-card: #ffffff;
                --text-primary: #1f2937;
                --text-secondary: #6b7280;
                --border-color: #F9A8D4;
            }
            body { background-color: var(--bg-main) !important; }
            .bg-gray-50 { background-color: var(--bg-main) !important; }
            .bg-white { background-color: var(--bg-card) !important; }
            .text-gray-900 { color: var(--text-primary) !important; }
            .text-gray-600 { color: var(--text-secondary) !important; }
            .border-gray-200 { border-color: var(--border-color) !important; }
            .theme-primary { background-color: var(--primary-color) !important; }
            .theme-primary-hover:hover { background-color: var(--primary-hover) !important; }
            .theme-primary-bg { background-color: var(--primary-bg) !important; }
            .theme-primary-border { border-color: var(--primary-border) !important; }
            .theme-primary-text { color: var(--primary-color) !important; }
            .theme-primary-ring { --tw-ring-color: var(--primary-color) !important; }
            .theme-sidebar { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .hero-banner { background: linear-gradient(135deg, var(--primary-color), var(--primary-hover)) !important; }
            .theme-sidebar-item:hover { background-color: rgba(255,255,255,0.1) !important; }
            .theme-sidebar-item.active { background-color: rgba(255,255,255,0.2) !important; }
            /* Comprehensive Highlight Colors */
            .hover\\:bg-emerald-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-emerald-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-blue-100:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100\\/50:hover { background-color: var(--primary-bg) !important; }
            .hover\\:bg-gray-100:hover { background-color: var(--primary-bg) !important; }
            .bg-emerald-100 { background-color: var(--primary-bg) !important; }
            .bg-emerald-50 { background-color: var(--primary-bg) !important; }
            .bg-blue-100 { background-color: var(--primary-bg) !important; }
            .bg-blue-50 { background-color: var(--primary-bg) !important; }
            .text-emerald-700 { color: var(--primary-text) !important; }
            .text-emerald-600 { color: var(--primary-color) !important; }
            .text-blue-700 { color: var(--primary-text) !important; }
            .text-blue-600 { color: var(--primary-color) !important; }
            .border-emerald-200 { border-color: var(--primary-border) !important; }
            .border-emerald-500 { border-color: var(--primary-color) !important; }
            .border-blue-200 { border-color: var(--primary-border) !important; }
            .border-blue-500 { border-color: var(--primary-color) !important; }
            .ring-emerald-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-emerald-500 { --tw-ring-color: var(--primary-color) !important; }
            .ring-blue-200 { --tw-ring-color: var(--primary-border) !important; }
            .ring-blue-500 { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-emerald-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:ring-blue-500:focus { --tw-ring-color: var(--primary-color) !important; }
            .focus\\:border-emerald-500:focus { border-color: var(--primary-color) !important; }
            .focus\\:border-blue-500:focus { border-color: var(--primary-color) !important; }
            ';
            
        default:
            return '';
    }
}
}

// Output the theme CSS
echo '<style>' . getThemeCSS($currentTheme) . '</style>';
?>