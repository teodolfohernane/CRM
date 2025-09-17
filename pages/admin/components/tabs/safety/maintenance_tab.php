<?php
$maintenance = $conn->query("SELECT m.*, d.first_name, d.last_name FROM maintenance m LEFT JOIN drivers d ON m.driver_id = d.id ORDER BY m.maintenance_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="maintenance" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Vehicle</th>
                    <th>Driver</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($maintenance as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['vehicle_type']) ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['maintenance_date']) ?></td>
                        <td><?= htmlspecialchars($row['maintenance_type']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['cost']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>