<?php
// Theme configuration
$themes = [
    'default' => [
        'name' => 'Default Blue',
        'primary' => '#3B82F6',    // blue-500
        'secondary' => '#8B5CF6',  // purple-500
        'accent' => '#10B981',     // emerald-500
        'background' => '#F3F4F6', // gray-100
        'text' => '#1F2937',       // gray-800
        'card' => '#FFFFFF',       // white
    ],
    'ocean' => [
        'name' => 'Ocean',
        'primary' => '#0EA5E9',    // sky-500
        'secondary' => '#06B6D4',  // cyan-500
        'accent' => '#14B8A6',     // teal-500
        'background' => '#F0FDFA', // cyan-50
        'text' => '#164E63',       // cyan-900
        'card' => '#FFFFFF',       // white
    ],
    'sunset' => [
        'name' => 'Sunset',
        'primary' => '#F97316',    // orange-500
        'secondary' => '#EC4899',  // pink-500
        'accent' => '#F59E0B',     // amber-500
        'background' => '#FFF7ED', // orange-50
        'text' => '#7C2D12',       // orange-900
        'card' => '#FFFFFF',       // white
    ],
    'forest' => [
        'name' => 'Forest',
        'primary' => '#22C55E',    // green-500
        'secondary' => '#16A34A',  // green-600
        'accent' => '#84CC16',     // lime-500
        'background' => '#F0FDF4', // green-50
        'text' => '#14532D',       // green-900
        'card' => '#FFFFFF',       // white
    ],
    'midnight' => [
        'name' => 'Midnight',
        'primary' => '#6366F1',    // indigo-500
        'secondary' => '#4F46E5',  // indigo-600
        'accent' => '#A855F7',     // purple-500
        'background' => '#EEF2FF', // indigo-50
        'text' => '#312E81',       // indigo-900
        'card' => '#FFFFFF',       // white
    ],
    'lavender' => [
        'name' => 'Lavender',
        'primary' => '#A855F7',    // purple-500
        'secondary' => '#D946EF',  // fuchsia-500
        'accent' => '#EC4899',     // pink-500
        'background' => '#FAF5FF', // purple-50
        'text' => '#581C87',       // purple-900
        'card' => '#FFFFFF',       // white
    ],
    'coral' => [
        'name' => 'Coral',
        'primary' => '#F43F5E',    // rose-500
        'secondary' => '#FB7185',  // rose-400
        'accent' => '#F97316',     // orange-500
        'background' => '#FFF1F2', // rose-50
        'text' => '#881337',       // rose-900
        'card' => '#FFFFFF',       // white
    ],
    'mint' => [
        'name' => 'Mint',
        'primary' => '#10B981',    // emerald-500
        'secondary' => '#34D399',  // emerald-400
        'accent' => '#059669',     // emerald-600
        'background' => '#ECFDF5', // emerald-50
        'text' => '#064E3B',       // emerald-900
        'card' => '#FFFFFF',       // white
    ],
    'sapphire' => [
        'name' => 'Sapphire',
        'primary' => '#2563EB',    // blue-600
        'secondary' => '#3B82F6',  // blue-500
        'accent' => '#60A5FA',     // blue-400
        'background' => '#EFF6FF', // blue-50
        'text' => '#1E40AF',       // blue-900
        'card' => '#FFFFFF',       // white
    ],
    'amber' => [
        'name' => 'Amber',
        'primary' => '#F59E0B',    // amber-500
        'secondary' => '#FBBF24',  // amber-400
        'accent' => '#D97706',     // amber-600
        'background' => '#FFFBEB', // amber-50
        'text' => '#78350F',       // amber-900
        'card' => '#FFFFFF',       // white
    ],
    'ruby' => [
        'name' => 'Ruby',
        'primary' => '#DC2626',    // red-600
        'secondary' => '#EF4444',  // red-500
        'accent' => '#F87171',     // red-400
        'background' => '#FEF2F2', // red-50
        'text' => '#7F1D1D',       // red-900
        'card' => '#FFFFFF',       // white
    ],
    'jade' => [
        'name' => 'Jade',
        'primary' => '#059669',    // emerald-600
        'secondary' => '#10B981',  // emerald-500
        'accent' => '#34D399',     // emerald-400
        'background' => '#ECFDF5', // emerald-50
        'text' => '#064E3B',       // emerald-900
        'card' => '#FFFFFF',       // white
    ],
    'violet' => [
        'name' => 'Violet',
        'primary' => '#7C3AED',    // violet-600
        'secondary' => '#8B5CF6',  // violet-500
        'accent' => '#A78BFA',     // violet-400
        'background' => '#F5F3FF', // violet-50
        'text' => '#4C1D95',       // violet-900
        'card' => '#FFFFFF',       // white
    ],
    'teal' => [
        'name' => 'Teal',
        'primary' => '#0D9488',    // teal-600
        'secondary' => '#14B8A6',  // teal-500
        'accent' => '#2DD4BF',     // teal-400
        'background' => '#F0FDFA', // teal-50
        'text' => '#134E4A',       // teal-900
        'card' => '#FFFFFF',       // white
    ],
    'rose' => [
        'name' => 'Rose',
        'primary' => '#E11D48',    // rose-600
        'secondary' => '#F43F5E',  // rose-500
        'accent' => '#FB7185',     // rose-400
        'background' => '#FFF1F2', // rose-50
        'text' => '#881337',       // rose-900
        'card' => '#FFFFFF',       // white
    ],
    'indigo' => [
        'name' => 'Indigo',
        'primary' => '#4F46E5',    // indigo-600
        'secondary' => '#6366F1',  // indigo-500
        'accent' => '#818CF8',     // indigo-400
        'background' => '#EEF2FF', // indigo-50
        'text' => '#312E81',       // indigo-900
        'card' => '#FFFFFF',       // white
    ]
];

// Get current theme from session or set default
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = 'default';
}

// Handle theme change
if (isset($_POST['change_theme'])) {
    $_SESSION['theme'] = $_POST['change_theme'];
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

$current_theme = $themes[$_SESSION['theme']];
