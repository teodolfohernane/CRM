<?php
// Theme configuration
$themes = [
    'sidebar' => [
        'default' => [
            'name' => 'Neon Blue',
            'colors' => [
                '--neon-primary' => '#00f3ff',
                '--neon-secondary' => '#9d00ff',
                '--dark-bg' => '#0a0a1f',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'purple' => [
            'name' => 'Neon Purple',
            'colors' => [
                '--neon-primary' => '#ff00ff',
                '--neon-secondary' => '#9d00ff',
                '--dark-bg' => '#1a0a1f',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'green' => [
            'name' => 'Neon Green',
            'colors' => [
                '--neon-primary' => '#00ff9d',
                '--neon-secondary' => '#00ff00',
                '--dark-bg' => '#0a1f0a',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'cyberpunk' => [
            'name' => 'Cyberpunk',
            'colors' => [
                '--neon-primary' => '#ff2a6d',
                '--neon-secondary' => '#05d9e8',
                '--dark-bg' => '#1a1b26',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'synthwave' => [
            'name' => 'Synthwave',
            'colors' => [
                '--neon-primary' => '#ff00ff',
                '--neon-secondary' => '#00ffff',
                '--dark-bg' => '#2b213a',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'matrix' => [
            'name' => 'Matrix',
            'colors' => [
                '--neon-primary' => '#00ff41',
                '--neon-secondary' => '#003b00',
                '--dark-bg' => '#0a0a0a',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'sunset' => [
            'name' => 'Sunset',
            'colors' => [
                '--neon-primary' => '#ff6b6b',
                '--neon-secondary' => '#ffd93d',
                '--dark-bg' => '#1a0f0f',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'nordic' => [
            'name' => 'Nordic',
            'colors' => [
                '--neon-primary' => '#88c0d0',
                '--neon-secondary' => '#81a1c1',
                '--dark-bg' => '#2e3440',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ]
    ],
    'content' => [
        'default' => [
            'name' => 'Cyber Blue',
            'colors' => [
                '--neon-primary' => '#00f3ff',
                '--neon-secondary' => '#9d00ff',
                '--dark-bg' => '#0a0a1f',
                '--card-bg' => 'rgba(16, 16, 40, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'sunset' => [
            'name' => 'Sunset Orange',
            'colors' => [
                '--neon-primary' => '#ff6b00',
                '--neon-secondary' => '#ff00ff',
                '--dark-bg' => '#1f0a0a',
                '--card-bg' => 'rgba(40, 16, 16, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'ocean' => [
            'name' => 'Ocean Blue',
            'colors' => [
                '--neon-primary' => '#00bfff',
                '--neon-secondary' => '#0066ff',
                '--dark-bg' => '#0a1a2f',
                '--card-bg' => 'rgba(16, 24, 40, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'neon' => [
            'name' => 'Neon Dreams',
            'colors' => [
                '--neon-primary' => '#ff00ff',
                '--neon-secondary' => '#00ffff',
                '--dark-bg' => '#0a0a1a',
                '--card-bg' => 'rgba(20, 20, 40, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'forest' => [
            'name' => 'Forest Night',
            'colors' => [
                '--neon-primary' => '#39ff14',
                '--neon-secondary' => '#228b22',
                '--dark-bg' => '#0a1f0a',
                '--card-bg' => 'rgba(16, 40, 16, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'lavender' => [
            'name' => 'Lavender Mist',
            'colors' => [
                '--neon-primary' => '#e6e6fa',
                '--neon-secondary' => '#9370db',
                '--dark-bg' => '#1a1a2e',
                '--card-bg' => 'rgba(40, 32, 64, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'crimson' => [
            'name' => 'Crimson Night',
            'colors' => [
                '--neon-primary' => '#dc143c',
                '--neon-secondary' => '#8b0000',
                '--dark-bg' => '#1a0a0a',
                '--card-bg' => 'rgba(40, 16, 16, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'aurora' => [
            'name' => 'Aurora Borealis',
            'colors' => [
                '--neon-primary' => '#00ff9d',
                '--neon-secondary' => '#00bfff',
                '--dark-bg' => '#0a1a2f',
                '--card-bg' => 'rgba(16, 32, 48, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ],
        'midnight' => [
            'name' => 'Midnight City',
            'colors' => [
                '--neon-primary' => '#ff1493',
                '--neon-secondary' => '#4b0082',
                '--dark-bg' => '#0a0a1a',
                '--card-bg' => 'rgba(20, 16, 32, 0.6)',
                '--glass-bg' => 'rgba(255, 255, 255, 0.05)',
                '--glass-border' => 'rgba(255, 255, 255, 0.1)'
            ]
        ]
    ]
];

// Get current themes from session or set defaults
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['sidebar_theme'])) {
    $_SESSION['sidebar_theme'] = 'default';
}
if (!isset($_SESSION['content_theme'])) {
    $_SESSION['content_theme'] = 'default';
}

// Handle theme changes
if (isset($_POST['change_theme'])) {
    if (isset($_POST['sidebar_theme']) && array_key_exists($_POST['sidebar_theme'], $themes['sidebar'])) {
        $_SESSION['sidebar_theme'] = $_POST['sidebar_theme'];
    }
    if (isset($_POST['content_theme']) && array_key_exists($_POST['content_theme'], $themes['content'])) {
        $_SESSION['content_theme'] = $_POST['content_theme'];
    }
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Get current theme colors
$current_sidebar_theme = $themes['sidebar'][$_SESSION['sidebar_theme']];
$current_content_theme = $themes['content'][$_SESSION['content_theme']];

// Function to generate CSS variables
function generateThemeCSS($theme, $prefix)
{
    $css = '';
    foreach ($theme['colors'] as $var => $value) {
        $css .= ltrim("$prefix $var: $value;\n");
    }
    return $css;
}
