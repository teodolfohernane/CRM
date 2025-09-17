<div class="tab-pane fade" id="tolls" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Driver</th>
                    <th>Due Date</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Paid By</th>
                    <th>Confirmed By</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tolls)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-road-barrier"></i>
                            <h4>No Paid Tolls Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tolls as $row): ?>
                        <?php
                        // Paid By: driver name (user_type = 'driver')
                        $paid_by_name = '';
                        if (!empty($row['paid_by'])) {
                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'driver'");
                            $user->execute([$row['paid_by']]);
                            $paid_by_name = $user->fetchColumn();
                        }
                        // Confirmed By: accounting name
                        $confirmed_by_name = '';
                        if (!empty($row['confirmed_by'])) {
                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'accounting'");
                            $user->execute([$row['confirmed_by']]);
                            $confirmed_by_name = $user->fetchColumn();
                        }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['invoice_number']) ?></td>
                            <td><?= htmlspecialchars($row['driver_name']) ?></td>
                            <td><?= htmlspecialchars($row['due_date']) ?></td>
                            <td>$<?= htmlspecialchars($row['total_amount']) ?></td>
                            <td>
                                <?php
                                $status = strtolower((string)($row['status'] ?? ''));
                                $statusClass = 'badge rounded-pill px-3 py-2 ';
                                if ($status === 'paid') {
                                    $statusClass .= 'bg-success text-white';
                                } elseif ($status === 'pending' || $status === 'unpaid') {
                                    $statusClass .= 'bg-warning text-dark';
                                } else {
                                    $statusClass .= 'bg-secondary text-white';
                                }
                                ?>
                                <span class="<?= $statusClass ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                            </td>
                            <td><?= htmlspecialchars($paid_by_name) ?></td>
                            <td><?= htmlspecialchars($confirmed_by_name) ?></td>
                            <td>
                                <a href="accounting_paid_tolls.view.php?id=<?= urlencode($row['id']) ?>"
                                    class="btn btn-sm btn-outline">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>