<?php
$post_incident_checklists = $conn->query("SELECT pic.*, c.id as claim_id FROM post_incident_checklists pic LEFT JOIN claims c ON pic.claim_id = c.id ORDER BY pic.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="checklists" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Claim ID</th>
                    <th>Created At</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($post_incident_checklists as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['claim_id']) ?></td>
                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                        <td>
                            <?php
                            $status = strtolower($row['status']);
                            $statusLabel = [
                                'pending' => 'Pending',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed'
                            ][$status] ?? ucfirst($status);

                            $statusClass = match ($status) {
                                'pending' => 'status-pending',
                                'in_progress' => 'status-active',
                                'completed' => 'status-completed',
                                default => 'status-badge'
                            };
                            ?>
                            <span class="status-badge <?= $statusClass ?>">
                                <?= htmlspecialchars($statusLabel) ?>
                            </span>
                        </td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>