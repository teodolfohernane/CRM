<?php
$maintenance_schedules = $conn->query("SELECT ms.*, d.first_name, d.last_name FROM maintenance_schedules ms LEFT JOIN drivers d ON ms.driver_id = d.id ORDER BY ms.next_service_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="schedules" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Vehicle</th>
                    <th>Driver</th>
                    <th>Type</th>
                    <th>Next Service Date</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($maintenance_schedules as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['vehicle_id']) ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                        <td><?= htmlspecialchars($row['next_service_date']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>