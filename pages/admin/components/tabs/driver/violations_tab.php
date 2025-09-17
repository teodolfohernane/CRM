<?php
$tolls = $conn->query("
    SELECT t.*, u.name as driver_name
    FROM tbltolls_violations t
    LEFT JOIN tbluser u ON t.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY t.due_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="tolls" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Driver</th>
                    <th>Due Date</th>
                    <th>Plate #</th>
                    <th>Description</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tolls)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-road-barrier"></i>
                            <h4>No Violations Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tolls as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['invoice_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['due_date']) ?></td>
                            <td><?= htmlspecialchars($row['plate_number']) ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td>$<?= htmlspecialchars($row['total_amount']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td>
                                <a href="violation_view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
