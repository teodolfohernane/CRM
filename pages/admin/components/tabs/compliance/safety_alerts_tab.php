<?php
$alerts = $conn->query("
    SELECT sa.*, u.name as driver_name
    FROM safety_alerts sa
    LEFT JOIN tbluser u ON sa.driver_id = u.id
    ORDER BY sa.alert_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="alerts" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Driver</th>
                    <th>Alert Type</th>
                    <th>Severity</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($alerts)): ?>
                    <?php foreach ($alerts as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['driver_name'] ?? 'Unknown') ?></td>
                            <td><?= htmlspecialchars($a['alert_type']) ?></td>
                            <td><?= htmlspecialchars($a['severity']) ?></td>
                            <td><?= htmlspecialchars($a['description']) ?></td>
                            <td><?= date('M j, Y', strtotime($a['alert_date'])) ?></td>
                            <td><?= htmlspecialchars($a['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No safety alerts found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
