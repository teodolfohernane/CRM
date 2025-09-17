<?php
$loads = $conn->query("
    SELECT l.*, u.name as driver_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    WHERE u.user_type = 'driver'
    ORDER BY l.load_date DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="loads" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Load #</th>
                    <th>Driver</th>
                    <th>Carrier</th>
                    <th>Origin</th>
                    <th>Destination</th>
                    <th>Load Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loads)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-truck"></i>
                            <h4>No Loads Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loads as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['load_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['carrier']) ?></td>
                            <td><?= htmlspecialchars($row['origin']) ?></td>
                            <td><?= htmlspecialchars($row['destination']) ?></td>
                            <td><?= htmlspecialchars($row['load_date']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td>
                                <a href="load_view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
