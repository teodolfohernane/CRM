<?php
$daily_monitoring = $conn->query("SELECT dm.*, d.first_name, d.last_name FROM daily_monitoring dm LEFT JOIN drivers d ON dm.driver_id = d.id ORDER BY dm.review_date DESC, dm.review_time DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="monitoring" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Shift</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>ELD</th>
                    <th>Dashcam</th>
                    <th>Alerts</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daily_monitoring as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['shift']) ?></td>
                        <td><?= htmlspecialchars($row['review_date']) ?></td>
                        <td><?= htmlspecialchars($row['review_time']) ?></td>
                        <td><span class="<?= $row['eld_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['eld_reviewed'] ? '✓' : '✗' ?></span></td>
                        <td><span class="<?= $row['dashcam_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['dashcam_reviewed'] ? '✓' : '✗' ?></span></td>
                        <td><span class="<?= $row['alerts_reviewed'] ? 'check-mark' : 'x-mark' ?>"><?= $row['alerts_reviewed'] ? '✓' : '✗' ?></span></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>