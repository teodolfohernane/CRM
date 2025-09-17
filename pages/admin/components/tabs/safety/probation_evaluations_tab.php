<?php
$probation_evaluations = $conn->query("SELECT pe.*, d.first_name, d.last_name FROM probation_evaluations pe LEFT JOIN drivers d ON pe.driver_id = d.id ORDER BY pe.evaluation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="evaluations" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Date</th>
                    <th>Evaluator</th>
                    <th>Score</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($probation_evaluations as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['evaluation_date']) ?></td>
                        <td><?= htmlspecialchars($row['evaluator']) ?></td>
                        <td><?= htmlspecialchars($row['overall_rating']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['evaluation_comments']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>