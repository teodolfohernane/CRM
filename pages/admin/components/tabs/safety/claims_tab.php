<?php
$claims = $conn->query("SELECT c.*, da.first_name, da.last_name FROM claims c LEFT JOIN driver_applications da ON c.driver_id = da.id ORDER BY c.incident_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="claims" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($claims as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate-custom">
                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['incident_date']) ?></td>
                        <td><?= htmlspecialchars($row['claim_type']) ?></td>
                        <td><?= htmlspecialchars($row['claim_amount']) ?></td>
                        <td>
                            <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $row['status'])) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td class="text-truncate-custom"><?= htmlspecialchars($row['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>