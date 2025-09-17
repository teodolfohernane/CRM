<?php
$orientation_tracking = $conn->query("SELECT ot.*, d.first_name, d.last_name FROM orientation_tracking ot LEFT JOIN drivers d ON ot.driver_id = d.id ORDER BY ot.orientation_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="orientation" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Orientation Date</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orientation_tracking as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['orientation_date']) ?></td>
                        <td>
                            <?php
                            $status = strtolower(str_replace(' ', '_', trim($row['status'])));
                            $statusLabel = [
                                'pending' => 'Pending',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed'
                            ][$status] ?? ucfirst($row['status']);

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