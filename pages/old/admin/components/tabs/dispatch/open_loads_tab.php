<div class="tab-pane fade show active" id="open-loads" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Load #</th>
                    <th>W/O #</th>
                    <th>Driver</th>
                    <th>Carrier/Driver</th>
                    <th>Ship Date</th>
                    <th>Del Date</th>
                    <th>Customer</th>
                    <th>Origin</th>
                    <th>Destination</th>
                    <th>Rate (USD)</th>
                    <th>Load Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($open_loads)): ?>
                    <tr>
                        <td colspan="11" class="no-record">
                            <i class="fas fa-truck"></i>
                            <h4>No Open Loads Found</h4>
                            <p>There are currently no open loads in the system.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($open_loads as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['load_number']) ?></td>
                            <td><?= htmlspecialchars($row['work_order_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['carrier_driver_type']) ?></td>
                            <td><?= htmlspecialchars($row['shipper_date']) ?></td>
                            <td><?= htmlspecialchars($row['consignee_name']) ?></td>
                            <td><?= htmlspecialchars($row['customs_broker']) ?></td>
                            <td><?= htmlspecialchars($row['bill_to']) ?></td>
                            <td><?= htmlspecialchars($row['consignee_location']) ?></td>
                            <td><?= htmlspecialchars($row['rate_usd']) ?></td>
                            <td><?= htmlspecialchars($row['load_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>