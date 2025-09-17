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
                    <th>Created By</th>
                    <th>Confirmed By</th>
                    <th>Processed By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loads)): ?>
                    <tr>
                        <td colspan="11" class="no-record">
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
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['confirmed_by'])) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['processed_by'])) ?></td>
                            <td>
                                <a href="accounting_loads.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>