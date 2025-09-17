<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'theme-config.php';
require_once 'sidebar.php';

// Add Font Awesome CDN
echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>';

function renderPageHeader($title, $subtitle = '')
{
    echo '<div class="page-header">';
    echo '<div class="page-title">';
    echo '<h1>' . htmlspecialchars($title) . '</h1>';
    if ($subtitle) {
        echo '<p>' . htmlspecialchars($subtitle) . '</p>';
    }
    echo '</div>';
    echo '</div>';
}

function renderCard($title, $content, $icon = '')
{
    echo '<div class="card">';
    if ($icon) {
        echo '<h2><i class="fas fa-' . htmlspecialchars($icon) . '"></i> ' . htmlspecialchars($title) . '</h2>';
    } else {
        echo '<h2>' . htmlspecialchars($title) . '</h2>';
    }
    echo $content;
    echo '</div>';
}

function renderActionButton($text, $icon, $href = '#', $onclick = '')
{
    $onclickAttr = $onclick ? ' onclick="' . htmlspecialchars($onclick) . '"' : '';
    echo '<a href="' . htmlspecialchars($href) . '" class="action-button"' . $onclickAttr . '>';
    echo '<i class="fas fa-' . htmlspecialchars($icon) . '"></i>';
    echo htmlspecialchars($text);
    echo '</a>';
}

function renderFilterBar($filters)
{
    if (empty($filters)) return;

    echo '<div class="filter-bar">';
    foreach ($filters as $filter) {
        if (!isset($filter['type'])) continue;

        if ($filter['type'] === 'select' && isset($filter['options'])) {
            echo '<select name="' . htmlspecialchars($filter['name']) . '">';
            foreach ($filter['options'] as $value => $label) {
                $selected = isset($_GET[$filter['name']]) && $_GET[$filter['name']] === $value ? 'selected' : '';
                echo '<option value="' . htmlspecialchars($value) . '" ' . $selected . '>' . htmlspecialchars($label) . '</option>';
            }
            echo '</select>';
        } elseif ($filter['type'] === 'date') {
            echo '<input type="date" name="' . htmlspecialchars($filter['name']) . '" value="' . htmlspecialchars($_GET[$filter['name']] ?? '') . '">';
        }
    }
    echo '</div>';
}

function renderTable($headers, $data, $actions = [], $rawHtmlColumns = [])
{
    echo '<table class="data-table">';
    echo '<thead><tr>';
    foreach ($headers as $key => $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    if (!empty($actions)) {
        echo '<th>Actions</th>';
    }
    echo '</tr></thead>';
    echo '<tbody>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($headers as $key => $header) {
            if (in_array($key, $rawHtmlColumns)) {
                echo '<td>' . ($row[$key] ?? '') . '</td>';
            } else {
                echo '<td>' . htmlspecialchars($row[$key] ?? '') . '</td>';
            }
        }
        if (!empty($actions)) {
            echo '<td>';
            foreach ($actions as $action) {
                $href = str_replace(':id', $row['id'] ?? '', $action['href']);
                renderActionButton($action['text'], $action['icon'], $href, $action['onclick'] ?? '');
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}

function getStatusIcon($status)
{
    $icons = [
        'Pending' => 'clock',
        'Paid' => 'check-circle',
        'Unpaid' => 'times-circle',
        'Processing' => 'spinner',
        'Completed' => 'check-circle',
        'Finalized' => 'check-circle'
    ];
    return $icons[$status] ?? 'circle';
}

function renderSummaryGrid($items)
{
    echo '<div class="summary-grid">';
    foreach ($items as $item) {
        echo '<div class="summary-item">';
        echo '<h4>' . htmlspecialchars($item['label']) . '</h4>';
        echo '<div class="value">' . htmlspecialchars($item['value']) . '</div>';
        if (isset($item['trend'])) {
            $trendClass = $item['trend']['direction'] === 'up' ? 'positive' : 'negative';
            echo '<div class="trend ' . $trendClass . '">';
            echo '<i class="fas fa-arrow-' . $item['trend']['direction'] . '"></i>';
            echo htmlspecialchars($item['trend']['value']);
            echo '</div>';
        }
        echo '</div>';
    }
    echo '</div>';
}
?>

<style>
    /* Theme variables for content */
    :root {
        <?php echo generateThemeCSS($current_content_theme, ''); ?>
        /* Default dark theme text colors */
        --text-color: #fff;
        --text-muted: #a0aec0;
        --text-primary: #fff;
        --text-secondary: #a0aec0;
        --border-color: rgba(255, 255, 255, 0.1);
        --card-text: #fff;
        --card-text-muted: #a0aec0;
        --table-header: #a0aec0;
        --table-text: #fff;
        --status-text: #fff;
    }

    /* Light theme text colors with improved contrast */
    [data-theme="light"] {
        --text-color: #1a202c;
        --text-muted: #4a5568;
        --text-primary: #1a202c;
        --text-secondary: #4a5568;
        --border-color: rgba(0, 0, 0, 0.1);
        --card-text: #1a202c;
        --card-text-muted: #4a5568;
        --table-header: #2d3748;
        --table-text: #1a202c;
        --status-text: #1a202c;
        --glass-bg: rgba(0, 0, 0, 0.03);
        --glass-border: rgba(0, 0, 0, 0.1);
        --card-bg: rgba(255, 255, 255, 0.95);
    }

    [data-theme="light-warm"] {
        --text-color: #2d3748;
        --text-muted: #4a5568;
        --text-primary: #2d3748;
        --text-secondary: #4a5568;
        --border-color: rgba(0, 0, 0, 0.1);
        --card-text: #2d3748;
        --card-text-muted: #4a5568;
        --table-header: #2d3748;
        --table-text: #2d3748;
        --status-text: #2d3748;
        --glass-bg: rgba(0, 0, 0, 0.03);
        --glass-border: rgba(0, 0, 0, 0.1);
        --card-bg: rgba(255, 245, 245, 0.95);
    }

    [data-theme="light-cool"] {
        --text-color: #2d3748;
        --text-muted: #4a5568;
        --text-primary: #2d3748;
        --text-secondary: #4a5568;
        --border-color: rgba(0, 0, 0, 0.1);
        --card-text: #2d3748;
        --card-text-muted: #4a5568;
        --table-header: #2d3748;
        --table-text: #2d3748;
        --status-text: #2d3748;
        --glass-bg: rgba(0, 0, 0, 0.03);
        --glass-border: rgba(0, 0, 0, 0.1);
        --card-bg: rgba(245, 248, 255, 0.95);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }

    body {
        background: var(--dark-bg);
        margin-left: 280px;
        color: var(--text-color, #fff);
        min-height: 100vh;
        position: relative;
        overflow-x: hidden;
    }

    body::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background:
            radial-gradient(circle at 20% 20%, rgba(0, 243, 255, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(157, 0, 255, 0.1) 0%, transparent 50%);
        pointer-events: none;
        z-index: -1;
    }

    .page-container {
        padding: 2rem;
        position: relative;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2.5rem;
        position: relative;
    }

    .page-title h1 {
        font-size: 2.2rem;
        background: linear-gradient(90deg, var(--text-primary), var(--neon-primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
        position: relative;
    }

    .page-title h1::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 100px;
        height: 2px;
        background: linear-gradient(90deg, var(--neon-blue), transparent);
    }

    .page-title p {
        color: var(--text-muted);
        font-size: 1.1rem;
    }

    .card {
        background: var(--card-bg);
        padding: 1.8rem;
        border-radius: 16px;
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        margin-bottom: 1.5rem;
        color: var(--card-text);
    }

    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(0, 243, 255, 0.1), rgba(157, 0, 255, 0.1));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 243, 255, 0.1);
    }

    .card:hover::before {
        opacity: 1;
    }

    .card h2 {
        color: var(--card-text);
        margin-bottom: 1.5rem;
        font-size: 1.4rem;
        display: flex;
        align-items: center;
        gap: 0.8rem;
        font-weight: 600;
    }

    .card h2 i {
        color: var(--neon-blue);
    }

    .card h3 {
        color: var(--card-text-muted);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 600;
    }

    .card h3 i {
        color: var(--neon-blue);
    }

    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }

    .action-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.8rem 1.5rem;
        background: var(--neon-primary);
        color: var(--dark-bg);
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .action-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 0 15px var(--neon-primary);
        color: var(--dark-bg);
    }

    .action-button i {
        font-size: 1rem;
    }

    .filter-bar {
        display: flex;
        gap: 1rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }

    .filter-bar select,
    .filter-bar input {
        padding: 0.8rem;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 8px;
        color: var(--text-primary);
        font-size: 0.9rem;
        min-width: 200px;
    }

    .filter-bar select:focus,
    .filter-bar input:focus {
        outline: none;
        border-color: var(--neon-primary);
        box-shadow: 0 0 0 2px rgba(0, 243, 255, 0.2);
    }

    .filter-bar select option {
        background: var(--card-bg);
        color: var(--text-primary);
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
        color: var(--table-text);
    }

    .data-table th {
        background: var(--glass-bg);
        color: var(--table-header);
        font-weight: 600;
        text-align: left;
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .data-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        color: var(--table-text);
        font-size: 0.95rem;
    }

    .data-table tr:hover td {
        background: rgba(255, 255, 255, 0.05);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        background: var(--glass-bg);
        color: var(--status-text);
    }

    .status-badge.paid {
        background: rgba(72, 187, 120, 0.15);
        color: #2f855a;
        font-weight: 600;
    }

    .status-badge.pending {
        background: rgba(246, 173, 85, 0.15);
        color: #c05621;
        font-weight: 600;
    }

    .status-badge.unpaid {
        background: rgba(245, 101, 101, 0.1);
        color: #f56565;
    }

    .status-badge.processing {
        background: rgba(66, 153, 225, 0.1);
        color: #4299e1;
    }

    .status-badge.completed {
        background: rgba(72, 187, 120, 0.1);
        color: #48bb78;
    }

    .status-badge.finalized {
        background: rgba(72, 187, 120, 0.15);
        color: #48bb78;
        font-weight: 600;
    }

    .status-badge i {
        font-size: 0.8rem;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }

    .summary-item {
        background: var(--card-bg);
        padding: 1.8rem;
        border-radius: 16px;
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        color: var(--card-text);
    }

    .summary-item h4 {
        color: var(--card-text-muted);
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        margin-bottom: 1rem;
        font-weight: 600;
    }

    .summary-item .value {
        font-size: 2.2rem;
        font-weight: 600;
        color: var(--card-text);
        margin-bottom: 1rem;
    }

    .summary-item .trend {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
        background: var(--glass-bg);
        border-radius: 20px;
        width: fit-content;
        color: var(--card-text-muted);
        font-weight: 500;
    }

    .trend.positive {
        color: #2f855a;
        background: rgba(72, 187, 120, 0.15);
    }

    .trend.negative {
        color: #c53030;
        background: rgba(245, 101, 101, 0.15);
    }

    @media (max-width: 768px) {
        body {
            margin-left: 80px;
        }

        .page-container {
            padding: 1rem;
        }

        .grid {
            grid-template-columns: 1fr;
        }

        .page-title h1 {
            font-size: 1.8rem;
        }

        .filter-bar {
            flex-direction: column;
        }

        .filter-bar select,
        .filter-bar input {
            width: 100%;
            min-width: unset;
        }

        .data-table {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }
    }

    /* Animation for cards */
    @keyframes float {
        0% {
            transform: translateY(0px);
        }

        50% {
            transform: translateY(-10px);
        }

        100% {
            transform: translateY(0px);
        }
    }

    .card:nth-child(1) {
        animation: float 6s ease-in-out infinite;
    }

    .card:nth-child(2) {
        animation: float 6s ease-in-out infinite 1s;
    }

    .card:nth-child(3) {
        animation: float 6s ease-in-out infinite 2s;
    }

    .card:nth-child(4) {
        animation: float 6s ease-in-out infinite 3s;
    }
</style>

<script>
    function updateThemeClass() {
        const themeSelect = document.querySelector("select[name='content_theme']");
        if (themeSelect) {
            const contentTheme = themeSelect.value;
            document.body.dataset.theme = contentTheme;
        } else {
            // Fallback to default theme if no selector is present
            document.body.dataset.theme = 'default';
        }
    }
    
    document.addEventListener("DOMContentLoaded", function() {
        updateThemeClass();
        
        const themeSelect = document.querySelector("select[name='content_theme']");
        if (themeSelect) {
            themeSelect.addEventListener("change", updateThemeClass);
        }
    });
</script>

<!-- Message Notification System -->
<div id="messageNotification" class="message-notification" style="display: none;">
    <div class="notification-content">
        <i class="fas fa-envelope"></i>
        <span id="notificationText">You have <span id="unreadCount">0</span> new message(s)</span>
        <div class="notification-actions">
            <button onclick="viewMessages()" class="btn-view">View Messages</button>
            <button onclick="dismissNotification()" class="btn-dismiss">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>

<style>
.message-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px 20px;
    border-radius: 10px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    z-index: 9999;
    max-width: 350px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    animation: slideInRight 0.5s ease-out;
}

.notification-content {
    display: flex;
    align-items: center;
    gap: 12px;
}

.notification-content i {
    font-size: 1.2rem;
    color: #fff;
}

.notification-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
}

.btn-view {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: white;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-view:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-1px);
}

.btn-dismiss {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: white;
    padding: 6px 8px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-dismiss:hover {
    background: rgba(255, 255, 255, 0.2);
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

.message-notification.hide {
    animation: slideOutRight 0.5s ease-in forwards;
}
</style>

<script>
let notificationTimeout;
let checkInterval;

function checkNewMessages() {
    // Check if we're on a page that supports message notifications
    const notification = document.getElementById('messageNotification');
    if (!notification) {
        return; // Don't make the request if notification element doesn't exist
    }
    
    fetch('../ajax/check_new_messages.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=check_unread_count'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.unread_count > 0) {
            showNotification(data.unread_count);
        }
    })
    .catch(error => {
        console.error('Error checking messages:', error);
    });
}

function showNotification(count) {
    const notification = document.getElementById('messageNotification');
    const unreadCount = document.getElementById('unreadCount');
    const notificationText = document.getElementById('notificationText');
    
    if (!notification || !unreadCount || !notificationText) {
        console.warn('Message notification elements not found');
        return;
    }
    
    unreadCount.textContent = count;
    notificationText.textContent = `You have ${count} new message${count > 1 ? 's' : ''}`;
    
    notification.style.display = 'block';
    notification.classList.remove('hide');
    
    // Auto-hide after 10 seconds
    clearTimeout(notificationTimeout);
    notificationTimeout = setTimeout(() => {
        dismissNotification();
    }, 10000);
}

function dismissNotification() {
    const notification = document.getElementById('messageNotification');
    if (!notification) {
        console.warn('Message notification element not found');
        return;
    }
    notification.classList.add('hide');
    setTimeout(() => {
        notification.style.display = 'none';
        notification.classList.remove('hide');
    }, 500);
}

function viewMessages() {
    window.location.href = 'messages.php';
}

// Start checking for new messages every 30 seconds
document.addEventListener('DOMContentLoaded', function() {
    // Only start message checking if we're on a page that supports it
    if (typeof checkNewMessages === 'function') {
        checkNewMessages();
        checkInterval = setInterval(checkNewMessages, 30000);
    }
});

// Clean up interval when page unloads
window.addEventListener('beforeunload', function() {
    if (checkInterval) {
        clearInterval(checkInterval);
    }
});
</script>