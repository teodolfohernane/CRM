<?php
$brokers = $conn->query("
    SELECT *
    FROM tblbrokers
    ORDER BY updated_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="brokers" role="tabpanel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Broker Name</th>
                    <th>Contact Person</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>MC/DOT</th>
                    <th>Status</th>
                    <th>Tracking</th>
                    <th>Point of Action</th>
                    <th>Assigned Dispatcher</th>
                    <th>Blacklisted</th>
                    <th>Updated At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($brokers)): ?>
                    <?php foreach ($brokers as $b): ?>
                        <tr>
                            <td><?= htmlspecialchars($b['broker_name']) ?></td>
                            <td><?= htmlspecialchars($b['contact_person']) ?></td>
                            <td><?= htmlspecialchars($b['phone']) ?></td>
                            <td><?= htmlspecialchars($b['email']) ?></td>
                            <td><?= htmlspecialchars($b['mc_dot']) ?></td>
                            <td><?= htmlspecialchars($b['approval_status']) ?></td>
                            <td><?= htmlspecialchars($b['tracking_status']) ?></td>
                            <td><?= htmlspecialchars($b['point_of_action']) ?></td>
                            <td><?= htmlspecialchars($b['assigned_dispatcher']) ?></td>
                            <td>
                                <?php if ($b['is_blacklisted']): ?>
                                    <span class="badge bg-danger">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-success">No</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('M j, Y H:i', strtotime($b['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted">No brokers found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
