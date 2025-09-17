<?php
require_once '../../config/db_connect.php';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../sign-in.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$view = isset($_GET['view']) && $_GET['view'] === 'completed' ? 'completed' : 'pending';

// Fetch reminders based on view
$stmt = $conn->prepare(
    "SELECT * FROM tblreminders WHERE recipient_id = ? AND status = ? ORDER BY reminder_datetime DESC"
);
$stmt->execute([$user_id, $view]);
$all_reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Header -->
<div class="mb-8">
    <div class="flex justify-between items-center flex-wrap gap-4">
        <div>
            <h1 class="text-3xl font-bold theme-text"><?php echo ucfirst($view); ?> Reminders</h1>
            <p class="text-gray-600">A list of your <?php echo $view; ?> reminders.</p>
        </div>
        <div class="flex items-center space-x-2">
            <?php if ($view === 'pending'): ?>
                <a href="all_reminders.php?view=completed" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors">View Completed</a>
            <?php else: ?>
                <a href="all_reminders.php?view=pending" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors">View Pending</a>
            <?php endif; ?>
            <a href="dashboard.php" class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
        </div>
    </div>
</div>

<!-- All Reminders List -->
<div class="theme-card rounded-xl shadow-lg p-6">
    <div class="space-y-4" id="reminders-list">
        <?php if (empty($all_reminders)): ?>
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-bell-slash fa-3x mb-3"></i>
                <p>No <?php echo $view; ?> reminders found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($all_reminders as $reminder): ?>
                <div class="flex items-start p-4 rounded-lg border 
                    <?php
                    if ($reminder['status'] === 'completed') echo 'bg-green-50 border-green-200';
                    elseif ($reminder['status'] === 'pending') echo 'bg-yellow-50 border-yellow-200';
                    else echo 'bg-gray-50 border-gray-200';
                    ?>" id="reminder-<?php echo $reminder['id']; ?>">
                    <div class="mr-4 pt-1">
                        <?php
                        // Icon and color based on priority
                        $priority_icon = 'fa-info-circle';
                        $priority_color = 'text-blue-500';
                        if ($reminder['priority_level'] === 'critical') {
                            $priority_icon = 'fa-exclamation-triangle';
                            $priority_color = 'text-red-500';
                        } elseif ($reminder['priority_level'] === 'medium') {
                            $priority_icon = 'fa-exclamation-circle';
                            $priority_color = 'text-yellow-500';
                        }

                        if ($reminder['status'] === 'completed') {
                            echo '<i class="fas fa-check-circle text-green-500 fa-lg"></i>';
                        } else {
                            echo '<i class="fas ' . $priority_icon . ' ' . $priority_color . ' fa-lg"></i>';
                        }
                        ?>
                    </div>
                    <div class="flex-grow">
                        <p class="text-sm theme-text"><?php echo htmlspecialchars($reminder['content']); ?></p>
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="far fa-clock"></i>
                            <?php if ($reminder['status'] === 'pending'): ?>
                                Due: <?php echo date('M d, Y h:i A', strtotime($reminder['reminder_datetime'])); ?>
                            <?php else: ?>
                                Completed: <?php echo date('M d, Y h:i A', strtotime($reminder['updated_at'])); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="text-right space-y-2 flex flex-col items-end">
                        <span class="text-xs font-semibold px-2 py-1 rounded-full 
                            <?php
                            if ($reminder['status'] === 'completed') echo 'bg-green-200 text-green-800';
                            elseif ($reminder['status'] === 'pending') echo 'bg-yellow-200 text-yellow-800';
                            else echo 'bg-gray-200 text-gray-800';
                            ?>">
                            <?php echo ucfirst($reminder['status']); ?>
                        </span>
                        <?php if ($reminder['status'] === 'pending'): ?>
                            <button data-id="<?php echo $reminder['id']; ?>" class="mark-done-btn mt-2 text-xs bg-green-500 text-white px-3 py-1 rounded-md hover:bg-green-600 transition-colors flex items-center space-x-1">
                                <i class="fas fa-check"></i>
                                <span>Mark as Done</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const remindersList = document.getElementById('reminders-list');
        if (remindersList) {
            remindersList.addEventListener('click', function(e) {
                const button = e.target.closest('.mark-done-btn');
                if (button) {
                    const reminderId = button.dataset.id;

                    if (!confirm('Are you sure you want to mark this reminder as done?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('reminder_id', reminderId);

                    fetch('../../ajax/mark_reminder_done.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                const reminderElement = document.getElementById('reminder-' + reminderId);
                                if (reminderElement) {
                                    reminderElement.style.transition = 'opacity 0.5s ease';
                                    reminderElement.style.opacity = '0';
                                    setTimeout(() => {
                                        reminderElement.remove();
                                        if (remindersList.children.length === 0) {
                                            remindersList.innerHTML = `<div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-check-circle fa-3x mb-3 text-green-500"></i>
                                        <p>All pending reminders are cleared!</p>
                                    </div>`;
                                        }
                                    }, 500);
                                }
                            } else {
                                alert('Error: ' + (data.message || 'Could not update reminder.'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An unexpected error occurred. Please try again.');
                        });
                }
            });
        }
    });
</script>