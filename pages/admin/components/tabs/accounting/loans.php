<div class="tab-pane fade" id="loans" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Loan #</th>
                    <th>Driver</th>
                    <th>Purpose</th>
                    <th>Loan Amount</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="7" class="no-record">
                            <i class="fas fa-money-check-dollar"></i>
                            <h4>No Loans Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['loan_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['purpose']) ?></td>
                            <td>$<?= htmlspecialchars($row['loan_amount']) ?></td>
                            <td>
                                <?php
                                $status = strtolower((string)($row['status'] ?? ''));
                                $statusClass = 'badge rounded-pill px-3 py-2 ';
                                if ($status === 'active' || $status === 'approved') {
                                    $statusClass .= 'bg-success text-white';
                                } elseif ($status === 'rejected' || $status === 'closed' || $status === 'paid') {
                                    $statusClass .= 'bg-secondary text-white';
                                } elseif ($status === 'pending') {
                                    $statusClass .= 'bg-warning text-dark';
                                } else {
                                    $statusClass .= 'bg-info text-white';
                                }
                                ?>
                                <span class="<?= $statusClass ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td>
                                <a href="accounting_loan.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>