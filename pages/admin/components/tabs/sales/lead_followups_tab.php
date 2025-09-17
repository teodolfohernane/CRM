<?php
$followups = $conn->query("
    SELECT f.*, l.name as lead_name
    FROM lead_followups f
    LEFT JOIN leads l ON f.lead_id = l.id
    ORDER BY f.created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="followups" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Lead Name</th>
                    <th>Contact</th>
                    <th>Follow-up Date</th>
                    <th>Viewed</th>
                    <th>Viewed At</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($followups)): ?>
                    <?php foreach ($followups as $f): ?>
                        <tr>
                            <td><?= htmlspecialchars($f['lead_name']) ?></td>
                            <td><?= htmlspecialchars($f['contact']) ?></td>
                            <td><?= $f['followup_date'] ? date('M j, Y H:i', strtotime($f['followup_date'])) : '-' ?></td>
                            <td>
                                <?php if ($f['viewed']): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $f['viewed_at'] ? date('M j, Y H:i', strtotime($f['viewed_at'])) : '-' ?></td>
                            <td><?= date('M j, Y H:i', strtotime($f['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No follow-ups found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
