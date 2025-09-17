<?php
$leads = $conn->query("
    SELECT *
    FROM leads
    ORDER BY updated_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="leads" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>CDL Exp</th>
                    <th>MVR Clean</th>
                    <th>Needs Trailer</th>
                    <th>Needs Tags</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Updated At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($leads)): ?>
                    <?php foreach ($leads as $l): ?>
                        <tr>
                            <td><?= htmlspecialchars($l['name']) ?></td>
                            <td><?= htmlspecialchars($l['contact']) ?></td>
                            <td><?= htmlspecialchars($l['email']) ?></td>
                            <td><?= htmlspecialchars($l['cdl_experience']) ?></td>
                            <td><?= $l['mvr_clean'] ? 'Yes' : 'No' ?></td>
                            <td><?= $l['need_trailer'] ? 'Yes' : 'No' ?></td>
                            <td><?= $l['need_tags'] ? 'Yes' : 'No' ?></td>
                            <td><?= htmlspecialchars($l['location']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($l['status'])) ?></td>
                            <td><?= date('M j, Y H:i', strtotime($l['created_at'])) ?></td>
                            <td><?= date('M j, Y H:i', strtotime($l['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted">No leads found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
