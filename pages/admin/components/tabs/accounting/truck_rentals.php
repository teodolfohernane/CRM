<div class="tab-pane fade" id="truckrentals" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Truck #</th>
                    <th>Driver</th>
                    <th>Agreement Date</th>
                    <th>Rental Amount</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($truck_rentals)): ?>
                    <tr>
                        <td colspan="7" class="no-record">
                            <i class="fas fa-truck"></i>
                            <h4>No Truck Rentals Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($truck_rentals as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['truck_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['agreement_date']) ?></td>
                            <td>$<?= htmlspecialchars($row['rental_amount']) ?></td>
                            <td><?= htmlspecialchars($row['is_confirmed']) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td>
                                <a href="accounting_truck_rental.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>