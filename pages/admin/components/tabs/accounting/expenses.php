<div class="tab-pane fade" id="expenses" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Expense Name</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Type</th>
                    <th>Payment</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr>
                        <td colspan="7" class="no-record">
                            <i class="fas fa-receipt"></i>
                            <h4>No Expenses Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($expenses as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['expense_name']) ?></td>
                            <td><?= htmlspecialchars($row['expense_date']) ?></td>
                            <td>$<?= htmlspecialchars($row['amount']) ?></td>
                            <td><?= htmlspecialchars($row['expense_type']) ?></td>
                            <td><?= htmlspecialchars($row['payment']) ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td>
                                <a href="accounting_expense.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>