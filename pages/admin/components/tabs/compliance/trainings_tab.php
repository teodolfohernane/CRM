<?php
$trainings = $conn->query("
    SELECT *
    FROM training_logs
    ORDER BY training_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="trainings" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Training Type</th>
                    <th>Date</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($trainings)): ?>
                    <?php foreach ($trainings as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['training_type']) ?></td>
                            <td><?= date('M j, Y', strtotime($t['training_date'])) ?></td>
                            <td><?= htmlspecialchars($t['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted">No trainings found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
