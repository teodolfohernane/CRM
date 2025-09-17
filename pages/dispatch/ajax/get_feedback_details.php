<?php
session_start();
require_once '../../../config/db_connect.php';

// Authentication check
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'dispatch') {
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
$user_name = 'Dispatch User';
try {
    $stmt = $conn->prepare('SELECT name FROM tbluser WHERE id = ?');
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result && !empty($result['name'])) {
        $user_name = $result['name'];
    }
} catch (Exception $e) {
    // Fallback to session name if database query fails
    $user_name = $_SESSION['admin_name'] ?? 'Dispatch User';
}

try {
    // Get feedback details (only if user owns the feedback)
    $stmt = $conn->prepare("
        SELECT * FROM tbl_feedback 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$feedback_id, $user_id]);
    $feedback = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$feedback) {
        echo '<div class="text-center py-4"><p class="text-danger">Feedback not found or access denied.</p></div>';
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
    <div class="space-y-4">
        <!-- Feedback Details -->
        <div class="border-bottom pb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="d-flex gap-2">
                    <?php
                    $status_class = '';
                    switch ($feedback['status']) {
                        case 'pending':
                            $status_class = 'bg-warning text-dark';
                            break;
                        case 'in_progress':
                            $status_class = 'bg-info text-white';
                            break;
                        case 'resolved':
                            $status_class = 'bg-success text-white';
                            break;
                        case 'closed':
                            $status_class = 'bg-secondary text-white';
                            break;
                    }
                    ?>
                    <span class="badge <?php echo $status_class; ?> px-3 py-2 rounded-pill">
                        <?php echo ucfirst(str_replace('_', ' ', $feedback['status'])); ?>
                    </span>
                    <?php
                    $priority_class = '';
                    switch ($feedback['priority']) {
                        case 'low':
                            $priority_class = 'bg-secondary text-white';
                            break;
                        case 'medium':
                            $priority_class = 'bg-info text-white';
                            break;
                        case 'high':
                            $priority_class = 'bg-warning text-dark';
                            break;
                        case 'urgent':
                            $priority_class = 'bg-danger text-white';
                            break;
                    }
                    ?>
                    <span class="badge <?php echo $priority_class; ?> px-3 py-2 rounded-pill">
                        <?php echo ucfirst($feedback['priority']); ?>
                    </span>
                </div>
                <small class="text-muted">
                    <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                </small>
            </div>

            <h5 class="mb-2 fw-bold"><?php echo htmlspecialchars($feedback['title']); ?></h5>
            <p class="text-muted mb-3"><?php echo htmlspecialchars($feedback['issue_type']); ?></p>
            <div class="bg-light rounded p-3">
                <p class="mb-0"><?php echo nl2br(htmlspecialchars($feedback['description'])); ?></p>
            </div>
        </div>

        <!-- Comments Section -->
        <div>
            <h6 class="mb-3 fw-semibold">
                <i class="fas fa-comments text-primary me-2"></i>
                Comments (<?php echo count($comments); ?>)
            </h6>

            <?php if (empty($comments)): ?>
                <div class="text-center py-3">
                    <p class="text-muted">No comments yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3 mb-4">
                    <?php foreach ($comments as $comment): ?>
                        <div class="border rounded p-3 <?php echo $comment['is_it_comment'] ? 'bg-primary bg-opacity-10 border-primary' : 'bg-light'; ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center">
                                    <strong class="me-2"><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                                    <?php if ($comment['is_it_comment']): ?>
                                        <span class="badge bg-primary rounded-pill">IT Support</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                </small>
                            </div>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Add Comment Form -->
            <form method="POST" action="feedback.php" class="border-top pt-3">
                <input type="hidden" name="feedback_id" value="<?php echo $feedback_id; ?>">
                <div class="mb-3">
                    <label for="comment" class="form-label fw-semibold">Add a Comment</label>
                    <textarea name="comment" id="comment" rows="3" required
                        class="form-control" placeholder="Add your comment here..."></textarea>
                </div>
                <div class="text-end">
                    <button type="submit" name="submit_comment" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i>
                        Add Comment
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php

} catch (Exception $e) {
    echo '<div class="text-center py-4"><p class="text-danger">Error loading feedback details.</p></div>';
}
?>