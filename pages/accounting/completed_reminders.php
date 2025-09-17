<?php
require_once __DIR__ . '/../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Fetch completed reminders sent by the user
$stmt = $conn->prepare(
    "SELECT r.content, r.updated_at, r.priority_level, u.name AS recipient_name
     FROM tblreminders r
     JOIN tbluser u ON r.recipient_id = u.id
     WHERE r.sender = ? AND r.sender_type = 'user' AND r.status = 'completed'
     ORDER BY r.updated_at DESC"
);
$stmt->execute([$current_user_id]);
$completed_reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary data
$total_completed = count($completed_reminders);
$critical_count = 0;
$medium_count = 0;
$low_count = 0;

foreach ($completed_reminders as $reminder) {
    if ($reminder['priority_level'] === 'critical') {
        $critical_count++;
    } elseif ($reminder['priority_level'] === 'medium') {
        $medium_count++;
    } else {
        $low_count++;
    }
}

include 'includes/header.php';
?>

<!-- Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Completed Sent Reminders</h1>
            <p class="text-gray-600">A history of all reminders you've sent that are now complete.</p>
        </div>
        <a href="notes.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Notes</span>
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Completed -->
    <div class="theme-card-secondary p-6 rounded-xl shadow-lg flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-500">Total Completed</h3>
            <p class="text-4xl font-bold theme-text-accent"><?php echo $total_completed; ?></p>
        </div>
        <i class="fas fa-check-double fa-3x text-gray-400"></i>
    </div>
    <!-- Critical Priority -->
    <div class="theme-card-secondary p-6 rounded-xl shadow-lg flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-500">Critical</h3>
            <p class="text-4xl font-bold text-red-500"><?php echo $critical_count; ?></p>
        </div>
        <i class="fas fa-exclamation-triangle fa-3x text-red-400"></i>
    </div>
    <!-- Medium Priority -->
    <div class="theme-card-secondary p-6 rounded-xl shadow-lg flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-500">Medium</h3>
            <p class="text-4xl font-bold text-yellow-500"><?php echo $medium_count; ?></p>
        </div>
        <i class="fas fa-exclamation-circle fa-3x text-yellow-400"></i>
    </div>
    <!-- Low Priority -->
    <div class="theme-card-secondary p-6 rounded-xl shadow-lg flex items-center justify-between">
        <div>
            <h3 class="text-lg font-semibold text-gray-500">Low</h3>
            <p class="text-4xl font-bold text-blue-500"><?php echo $low_count; ?></p>
        </div>
        <i class="fas fa-info-circle fa-3x text-blue-400"></i>
    </div>
</div>

<!-- Completed Reminders Table -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Recipient</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Message</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Priority</th>
                    <th class="text-left py-3 px-4 uppercase font-semibold text-sm">Date Completed</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php if (empty($completed_reminders)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-6 text-gray-500">No completed reminders found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($completed_reminders as $reminder): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="py-3 px-4"><?php echo htmlspecialchars($reminder['recipient_name']); ?></td>
                            <td class="py-3 px-4 max-w-sm truncate"><?php echo htmlspecialchars($reminder['content']); ?></td>
                            <td class="py-3 px-4">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php
                                    if ($reminder['priority_level'] === 'critical') echo 'bg-red-100 text-red-800';
                                    elseif ($reminder['priority_level'] === 'medium') echo 'bg-yellow-100 text-yellow-800';
                                    else echo 'bg-blue-100 text-blue-800';
                                    ?>">
                                    <?php echo ucfirst(htmlspecialchars($reminder['priority_level'])); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap"><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($reminder['updated_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>