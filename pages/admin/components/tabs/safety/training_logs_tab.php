<?php
$training_logs = $conn->query("SELECT * FROM training_logs ORDER BY training_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="training" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Material</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($training_logs as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['training_type']) ?></td>
                        <td><?= htmlspecialchars($row['training_date']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['material_file']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>