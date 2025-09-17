<?php
session_start();
require_once '../../../config/db_connect.php';

// Authentication check
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'IT') {
    http_response_code(403);
    exit('Unauthorized');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['feedback_id'])) {
    http_response_code(400);
    exit('Invalid request');
}

$feedback_id = (int)$_POST['feedback_id'];
$user_id = $_SESSION['admin_id'];

// Get current user's name from database to ensure it's up to date
$user_name = 'IT User';
try {
    $stmt = $conn->prepare('SELECT name FROM tbluser WHERE id = ?');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result && !empty($result['name'])) {
        $user_name = $result['name'];
    }
} catch (Exception $e) {
    // Fallback to session name if database query fails
    $user_name = $_SESSION['it_name'] ?? $_SESSION['admin_name'] ?? 'IT User';
}

try {
    // Get feedback details
    $stmt = $conn->prepare("SELECT * FROM tbl_feedback WHERE id = ?");
    $stmt->execute([$feedback_id]);
    $feedback = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$feedback) {
        echo '<div class="text-center py-8"><p class="text-red-500">Feedback not found.</p></div>';
        exit;
    }

    // Get comments for this feedback
    $stmt = $conn->prepare("
        SELECT * FROM tbl_feedback_comments 
        WHERE feedback_id = ? 
        ORDER BY created_at ASC
    ");
    $stmt->execute([$feedback_id]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generate the HTML response
?>
    <div class="space-y-6">
        <!-- Feedback Details -->
        <div class="border-b border-slate-200 pb-4">
            <div class="flex justify-between items-start mb-3">
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        <?php
                        switch ($feedback['status']) {
                            case 'pending':
                                echo 'bg-yellow-100 text-yellow-800';
                                break;
                            case 'in_progress':
                                echo 'bg-blue-100 text-blue-800';
                                break;
                            case 'resolved':
                                echo 'bg-green-100 text-green-800';
                                break;
                            case 'closed':
                                echo 'bg-gray-100 text-gray-800';
                                break;
                        }
                        ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                        <?php
                        switch ($feedback['priority']) {
                            case 'low':
                                echo 'bg-gray-100 text-gray-800';
                                break;
                            case 'medium':
                                echo 'bg-blue-100 text-blue-800';
                                break;
                            case 'high':
                                echo 'bg-orange-100 text-orange-800';
                                break;
                            case 'urgent':
                                echo 'bg-red-100 text-red-800';
                                break;
                        }
                        ?>">
                        <?php echo ucfirst($feedback['priority']); ?>
                    </span>
                </div>
                <span class="text-sm text-slate-500">
                    <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                </span>
            </div>

            <div class="mb-3">
                <h3 class="text-lg font-semibold text-slate-800 mb-2"><?php echo htmlspecialchars($feedback['title']); ?></h3>
                <p class="text-sm text-slate-600 mb-2">
                    <strong>Reported by:</strong> <?php echo htmlspecialchars($feedback['user_name']); ?> (<?php echo htmlspecialchars($feedback['user_type']); ?>)
                </p>
                <p class="text-sm text-slate-600 mb-3"><?php echo htmlspecialchars($feedback['issue_type']); ?></p>
            </div>

            <div class="bg-slate-50 rounded-lg p-4">
                <p class="text-slate-700 whitespace-pre-wrap"><?php echo htmlspecialchars($feedback['description']); ?></p>
            </div>
        </div>

        <!-- Status Update Section -->
        <div class="border-b border-slate-200 pb-4">
            <h4 class="text-lg font-semibold text-slate-800 mb-4">
                <i class="fas fa-cog text-emerald-500 mr-2"></i>
                Update Status
            </h4>

            <form method="POST" action="feedback.php" class="flex items-center space-x-4">
                <input type="hidden" name="feedback_id" value="<?php echo $feedback_id; ?>">
                <select name="new_status" class="px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="pending" <?php echo $feedback['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="in_progress" <?php echo $feedback['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="resolved" <?php echo $feedback['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="closed" <?php echo $feedback['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
                <button type="submit" name="update_status"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2 rounded-md transition duration-200">
                    <i class="fas fa-save mr-1"></i>
                    Update Status
                </button>
            </form>
        </div>

        <!-- Comments Section -->
        <div>
            <h4 class="text-lg font-semibold text-slate-800 mb-4">
                <i class="fas fa-comments text-emerald-500 mr-2"></i>
                Comments (<?php echo count($comments); ?>)
            </h4>

            <?php if (empty($comments)): ?>
                <div class="text-center py-4">
                    <p class="text-slate-500">No comments yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4 mb-6">
                    <?php foreach ($comments as $comment): ?>
                        <div class="border border-slate-200 rounded-lg p-4 <?php echo $comment['is_it_comment'] ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50'; ?>">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex items-center">
                                    <span class="font-medium text-slate-800">
                                        <?php echo htmlspecialchars($comment['user_name']); ?>
                                    </span>
                                    <?php if ($comment['is_it_comment']): ?>
                                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">
                                            IT Support
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs text-slate-500">
                                    <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                </span>
                            </div>
                            <p class="text-slate-700 whitespace-pre-wrap"><?php echo htmlspecialchars($comment['comment']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Add IT Comment Form -->
            <form method="POST" action="feedback.php" class="border-t border-slate-200 pt-4">
                <input type="hidden" name="feedback_id" value="<?php echo $feedback_id; ?>">
                <div class="mb-3">
                    <label for="it_comment" class="block text-sm font-medium text-slate-700 mb-1">Add IT Comment</label>
                    <textarea name="it_comment" id="it_comment" rows="3" required
                        class="w-full px-3 py-2 border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        placeholder="Add your response or update here..."></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="submit_it_comment"
                        class="bg-emerald-500 hover:bg-emerald-600 text-white px-4 py-2 rounded-md transition duration-200">
                        <i class="fas fa-paper-plane mr-1"></i>
                        Add Comment
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php

} catch (Exception $e) {
    echo '<div class="text-center py-8"><p class="text-red-500">Error loading feedback details.</p></div>';
}
?>