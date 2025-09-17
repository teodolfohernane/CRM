<?php
$violations = $conn->query("
    SELECT sf.*, u.name as driver_name
    FROM safety_files sf
    LEFT JOIN tbluser u ON sf.driver_id = u.id
    ORDER BY sf.violation_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="violations" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Violation Type</th>
                    <th>Date</th>
                    <th>Action Taken</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($violations)): ?>
                    <?php foreach ($violations as $v): ?>
                        <tr>
                            <td><?= htmlspecialchars($v['driver_name'] ?? 'Unknown') ?></td>
                            <td><?= htmlspecialchars($v['violation_type']) ?></td>
                            <td><?= date('M j, Y', strtotime($v['violation_date'])) ?></td>
                            <td><?= htmlspecialchars($v['action_taken']) ?></td>
                            <td><?= htmlspecialchars($v['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">No violations found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
