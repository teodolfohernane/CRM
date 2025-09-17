<?php
$audits = $conn->query("
    SELECT a.*, b.broker_name
    FROM tblbroker_audit a
    LEFT JOIN tblbrokers b ON a.broker_id = b.id
    ORDER BY a.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="audits" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Broker Name</th>
                    <th>Action</th>
                    <th>Old Status</th>
                    <th>New Status</th>
                    <th>Old Tracking</th>
                    <th>New Tracking</th>
                    <th>Old Point</th>
                    <th>New Point</th>
                    <th>Old Notes</th>
                    <th>New Notes</th>
                    <th>By</th>
                    <th>At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($audits)): ?>
                    <?php foreach ($audits as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['broker_name']) ?></td>
                            <td><?= htmlspecialchars($a['action']) ?></td>
                            <td><?= htmlspecialchars($a['old_status']) ?></td>
                            <td><?= htmlspecialchars($a['new_status']) ?></td>
                            <td><?= htmlspecialchars($a['old_tracking']) ?></td>
                            <td><?= htmlspecialchars($a['new_tracking']) ?></td>
                            <td><?= htmlspecialchars($a['old_point']) ?></td>
                            <td><?= htmlspecialchars($a['new_point']) ?></td>
                            <td><?= htmlspecialchars($a['old_notes']) ?></td>
                            <td><?= htmlspecialchars($a['new_notes']) ?></td>
                            <td><?= htmlspecialchars($a['created_by_type']) ?>
                                #<?= htmlspecialchars($a['created_by']) ?></td>
                            <td><?= date('M j, Y H:i', strtotime($a['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted">No broker audits found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
