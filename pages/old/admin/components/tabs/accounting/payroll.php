<div class="tab-pane fade" id="payroll" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Settlement Week</th>
                    <th>Driver</th>
                    <th>Gross</th>
                    <th>Additions</th>
                    <th>Deductions</th>
                    <th>Net Pay</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Finalized By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payroll)): ?>
                    <tr>
                        <td colspan="10" class="no-record">
                            <i class="fas fa-money-check-dollar"></i>
                            <h4>No Payroll Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payroll as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['settlement_week']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td>$<?= htmlspecialchars($row['contract_gross']) ?></td>
                            <td>$<?= htmlspecialchars($row['total_additions']) ?></td>
                            <td>$<?= htmlspecialchars($row['total_deductions']) ?></td>
                            <td>$<?= htmlspecialchars($row['net_pay']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['finalized_by'])) ?></td>
                            <td>
                                <a href="accounting_payroll.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>