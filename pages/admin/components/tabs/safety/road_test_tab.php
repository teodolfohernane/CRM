<?php
$road_test_evaluations = $conn->query("SELECT * FROM road_test_evaluations ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$road_test_scheduling = $conn->query("SELECT * FROM road_test_scheduling ORDER BY test_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="roadtests" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Test Date</th>
                    <th>Score</th>
                    <th>Result</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($road_test_evaluations as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['driver_name']) ?></td>
                        <td><?= htmlspecialchars($row['test_date']) ?></td>
                        <td><?= htmlspecialchars($row['total_score']) ?></td>
                        <td><?= htmlspecialchars($row['test_result']) ?></td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['evaluation_notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>