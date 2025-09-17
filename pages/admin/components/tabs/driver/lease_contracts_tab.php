<?php
$lease_contracts = $conn->query("
    SELECT c.*, u.name as driver_name
    FROM tbllease_purchases c
    LEFT JOIN tbluser u ON c.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY c.contract_start_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="lease" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Contract #</th>
                    <th>Driver</th>
                    <th>Make</th>
                    <th>Model</th>
                    <th>VIN #</th>
                    <th>Start Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lease_contracts)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-file-contract"></i>
                            <h4>No Lease Contracts Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lease_contracts as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['contract_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['make']) ?></td>
                            <td><?= htmlspecialchars($row['model']) ?></td>
                            <td><?= htmlspecialchars($row['vin_number']) ?></td>
                            <td><?= htmlspecialchars($row['contract_start_date']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td>
                                <a href="lease_contract_view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
