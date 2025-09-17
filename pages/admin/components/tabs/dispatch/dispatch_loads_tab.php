<?php
$dispatch_loads = $conn->query("
    SELECT * FROM tbldispatch WHERE 1 ORDER BY created_at DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="tab-pane fade show active" id="loads" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>Load #</th>
                    <th>Work Order #</th>
                    <th>Bill To</th>
                    <th>Dispatcher</th>
                    <th>Sales Rep</th>
                    <th>Status</th>
                    <th>Driver</th>
                    <th>Created By</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dispatch_loads)): ?>
                    <tr>
                        <td colspan="10" class="no-record">
                            <i class="fas fa-truck"></i>
                            <h4>No Dispatch Loads Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($dispatch_loads as $row): ?>
                        <?php
                        $dispatcher_name = '';
                        if (!empty($row['dispatcher'])) {
                            $user = $conn->prepare("SELECT name FROM tbluser WHERE id = ? AND user_type = 'dispatch'");
                            $user->execute([$row['dispatcher']]);
                            $dispatcher_name = $user->fetchColumn();
                        }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['load_number']) ?></td>
                            <td><?= htmlspecialchars($row['work_order_number']) ?></td>
                            <td><?= htmlspecialchars($row['bill_to']) ?></td>
                            <td><?= htmlspecialchars($dispatcher_name) ?></td>
                            <td><?= htmlspecialchars($row['sales_rep']) ?></td>
                            <td><?= htmlspecialchars($row['load_status']) ?></td>
                            <td><?= htmlspecialchars(get_driver_name($conn, $row['driver_id'])) ?></td>
                            <td><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></td>
                            <td><?= htmlspecialchars($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
