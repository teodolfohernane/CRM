<div class="tab-pane fade" id="insurance" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Policy #</th>
                    <th>Insured Party</th>
                    <th>Provider</th>
                    <th>Coverage Amount</th>
                    <th>Remaining Coverage</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($insurance)): ?>
                    <tr>
                        <td colspan="10" class="no-record">
                            <i class="fas fa-shield-alt"></i>
                            <h4>No Insurance Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($insurance as $row): ?>
                        <?php
                        // Get insured party name (driver)
                        $insured_party = '';
                        if (!empty($row['insured_party'])) {
                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'driver'");
                            $user->execute([$row['insured_party']]);
                            $insured_party = $user->fetchColumn();
                        }
                        // Get created_by name (accounting)
                        $created_by_name = '';
                        if (!empty($row['created_by'])) {
                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
                            $user->execute([$row['created_by']]);
                            $created_by_name = $user->fetchColumn();
                        }
                        $status = $row['status'];
                        $statusClass = $status === 'Active' ? 'bg-success text-white' : 'bg-danger text-white';
                        $remaining_coverage = $row['remaining_coverage'];
                        ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?= htmlspecialchars($row['policy_number']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($insured_party) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($row['provider']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                $<?= number_format($row['coverage_amount'], 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                $<?= number_format($remaining_coverage, 2) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($row['start_date']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($row['end_date']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><span
                                    class="px-2 py-1 text-xs rounded-full <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($created_by_name) ?>
                            </td>
                            <td>
                                <a href="insurance_view.php?id=<?= urlencode($row['deduction_id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>