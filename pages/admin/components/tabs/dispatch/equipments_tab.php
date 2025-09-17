<?php
$equipments = $conn->query("
    SELECT * FROM driver_equipment WHERE 1 ORDER BY created_at DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="equipments" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Equipment Name</th>
                    <th>Type</th>
                    <th>Plate #</th>
                    <th>Driver</th>
                    <th>Created By</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($equipments)): ?>
                    <tr>
                        <td colspan="7" class="no-record">
                            <i class="fas fa-trailer"></i>
                            <h4>No Equipments Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($equipments as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['equipment_name']) ?></td>
                            <td><?= htmlspecialchars($row['equipment_type']) ?></td>
                            <td><?= htmlspecialchars($row['plate_number']) ?></td>
                            <td><?= htmlspecialchars(get_driver_name($conn, $row['driver_id'])) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
