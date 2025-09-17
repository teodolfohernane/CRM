<div class="tab-pane fade" id="assetexpenses" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Vendor</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Account #</th>
                    <th>Expense Name</th>
                    <th>Amount</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($asset_expenses)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-truck-moving"></i>
                            <h4>No Asset Transport Expenses Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($asset_expenses as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['vendor']) ?></td>
                            <td><?= htmlspecialchars($row['expense_date']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= htmlspecialchars($row['payment_account_number']) ?></td>
                            <td><?= htmlspecialchars($row['expense_name']) ?></td>
                            <td>$<?= htmlspecialchars($row['amount']) ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td>
                                <a href="accounting_asset_expense.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>