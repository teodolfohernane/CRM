<?php
$safety_files = $conn->query("SELECT sf.*, d.first_name, d.last_name FROM safety_files sf LEFT JOIN drivers d ON sf.driver_id = d.id ORDER BY sf.violation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="files" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Violation Type</th>
                    <th>Date</th>
                    <th>Action Taken</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($safety_files as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['violation_type']) ?></td>
                        <td><?= htmlspecialchars($row['violation_date']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['action_taken']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
