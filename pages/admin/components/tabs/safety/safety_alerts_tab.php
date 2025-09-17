<?php
$safety_alerts = $conn->query("SELECT sa.*, d.first_name, d.last_name FROM safety_alerts sa LEFT JOIN drivers d ON sa.driver_id = d.id ORDER BY sa.alert_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="alerts" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Type</th>
                    <th>Severity</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action Taken</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($safety_alerts as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['alert_type']) ?></td>
                        <td>
                            <span class="status-badge badge-severity-<?= strtolower($row['severity']) ?>">
                                <?= htmlspecialchars($row['severity']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status'])) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['alert_date']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['action_taken']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>