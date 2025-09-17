<?php
$fuel_logs = $conn->query("
    SELECT f.*, u.name as driver_name
    FROM tblfuel_logs f
    LEFT JOIN tbluser u ON f.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY f.fuel_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="fuel" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Driver</th>
                    <th>Gallons</th>
                    <th>Cost/Gallon</th>
                    <th>Odometer</th>
                    <th>Notes</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fuel_logs)): ?>
                    <tr>
                        <td colspan="7" class="no-record">
                            <i class="fas fa-gas-pump"></i>
                            <h4>No Fuel Logs Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fuel_logs as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['fuel_date']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['gallons']) ?></td>
                            <td>$<?= htmlspecialchars($row['cost_per_gallon']) ?></td>
                            <td><?= htmlspecialchars($row['odometer']) ?></td>
                            <td><?= htmlspecialchars($row['notes']) ?></td>
                            <td>
                                <a href="fuel_log_view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
