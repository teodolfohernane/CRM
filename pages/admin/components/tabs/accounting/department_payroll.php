<div class="tab-pane fade" id="deptpayroll" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Settlement Week</th>
                    <th>User</th>
                    <th>Department</th>
                    <th>Pay</th>
                    <th>Reimbursement</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dept_payroll)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-users"></i>
                            <h4>No Department Payroll Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($dept_payroll as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['settlement_week']) ?></td>
                            <td><?= htmlspecialchars($row['user_name']) ?></td>
                            <td><?= htmlspecialchars($row['department']) ?></td>
                            <td>$<?= htmlspecialchars($row['pay']) ?></td>
                            <td>$<?= htmlspecialchars($row['reimbursement']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td>
                                <a href="accounting_dept_payroll.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>