<?php
$payrolls = $conn->query("
    SELECT * FROM dept_payroll 
    WHERE status = 'finalized' 
      AND user_id IN (SELECT id FROM tbluser WHERE user_type = 'dispatch')
    ORDER BY settlement_week DESC 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade" id="payroll" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Settlement Week</th>
                    <th>Pay</th>
                    <th>Reimbursement</th>
                    <th>Status</th>
                    <th>Created By</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payrolls)): ?>
                    <tr>
                        <td colspan="10" class="no-record">
                            <i class="fas fa-money-check-dollar"></i>
                            <h4>No finalized payroll records found.</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrolls as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars(get_dispatch_name($conn, user_id: $row['user_id'])) ?></td>
                            <td><?= htmlspecialchars($row['settlement_week']) ?></td>
                            <td>$<?= htmlspecialchars($row['pay']) ?></td>
                            <td>$<?= htmlspecialchars($row['reimbursement']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
