<div class="tab-pane fade" id="lampugnano" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Share Type</th>
                    <th>Driver</th>
                    <th>Contract #</th>
                    <th>Principal</th>
                    <th>Interest</th>
                    <th>Joe's Share</th>
                    <th>Total Payable</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lampugnano_shares)): ?>
                    <tr>
                        <td colspan="10" class="no-record">
                            <i class="fas fa-hand-holding-usd"></i>
                            <h4>No Lampugnano Shares Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($lampugnano_shares as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['share_type']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['contract_number']) ?></td>
                            <td>$<?= htmlspecialchars($row['principal']) ?></td>
                            <td>$<?= htmlspecialchars($row['interest']) ?></td>
                            <td>$<?= htmlspecialchars($row['joes_share']) ?></td>
                            <td>$<?= htmlspecialchars($row['total_payable']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td>
                                <a href="accounting_lampugnano_share.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>