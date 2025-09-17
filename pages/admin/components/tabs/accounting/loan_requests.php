<div class="tab-pane fade" id="loanrequests" role="tabpanel">
    <div class="table-responsive">
        <table class="table align-items-center mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Driver</th>
                    <th>Amount</th>
                    <th>Purpose</th>
                    <th>Date/Time</th>
                    <th>Status</th>
                    <th>Signatures</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loan_requests)): ?>
                    <tr>
                        <td colspan="8" class="no-record">
                            <i class="fas fa-hand-holding-usd"></i>
                            <h4>No Loan Requests Found</h4>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loan_requests as $req): ?>
                        <?php
                        $status = strtolower((string)($req['status'] ?? 'pending'));
                        $borrowerSig = trim((string)($req['borrower_signature'] ?? ''));
                        $guarantorSig = trim((string)($req['guarantor_signature'] ?? ''));
                        $canUpdate = function_exists('has_access') ? has_access('accounting-admin', 'update') : true;
                        ?>
                        <tr data-id="<?= (int)$req['id'] ?>">
                            <td><?= (int)$req['id'] ?></td>
                            <td><?= htmlspecialchars($req['driver_name'] ?: $req['full_name'] ?: ('Driver #' . $req['driver_id'])) ?></td>
                            <td>$<?= number_format((float)$req['loan_amount'], 2) ?></td>
                            <td><?= htmlspecialchars($req['loan_purpose']) ?></td>
                            <td><?= htmlspecialchars($req['created_at']) ?></td>
                            <td>
                                <?php
                                $statusClass = 'badge rounded-pill px-3 py-2 ';
                                if ($status === 'approved') {
                                    $statusClass .= 'bg-success text-white';
                                } elseif ($status === 'rejected') {
                                    $statusClass .= 'bg-danger text-white';
                                } elseif ($status === 'pending' || $status === '' || $status === null) {
                                    $statusClass .= 'bg-warning text-dark';
                                } else {
                                    $statusClass .= 'bg-secondary text-white';
                                }
                                ?>
                                <span class="<?= $statusClass ?>">
                                    <?= htmlspecialchars(ucfirst($status ?: 'pending')) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <div>
                                        <strong>Borrower:</strong>
                                        <?php if ($borrowerSig): ?>
                                            <a href="<?= htmlspecialchars($borrowerSig) ?>" target="_blank" class="text-success">View</a>
                                        <?php elseif ($canUpdate && $status !== 'rejected'): ?>
                                            <form class="sig-upload d-inline" enctype="multipart/form-data">
                                                <input type="hidden" name="id" value="<?= (int)$req['id'] ?>">
                                                <input type="hidden" name="role" value="borrower">
                                                <input type="file" name="signature" accept="image/*" class="form-control form-control-sm d-inline-block" style="width:200px" required>
                                                <button class="btn btn-sm btn-outline" type="submit">Upload</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">None</span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <strong>Guarantor:</strong>
                                        <?php if ($guarantorSig): ?>
                                            <a href="<?= htmlspecialchars($guarantorSig) ?>" target="_blank" class="text-success">View</a>
                                        <?php elseif ($canUpdate && $status !== 'rejected'): ?>
                                            <form class="sig-upload d-inline" enctype="multipart/form-data">
                                                <input type="hidden" name="id" value="<?= (int)$req['id'] ?>">
                                                <input type="hidden" name="role" value="guarantor">
                                                <input type="file" name="signature" accept="image/*" class="form-control form-control-sm d-inline-block" style="width:200px" required>
                                                <button class="btn btn-sm btn-outline" type="submit">Upload</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">None</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($canUpdate): ?>
                                    <?php if ($status === 'pending' || $status === ''): ?>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-success btn-approve">Approve</button>
                                            <button class="btn btn-sm btn-danger btn-reject">Reject</button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">No actions</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No permission</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        (function () {
            const container = document.currentScript.closest('.tab-pane');
            if (!container) return;

            // Status update handlers
            container.querySelectorAll('.btn-approve,.btn-reject').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    const row = e.target.closest('tr[data-id]');
                    const id = row?.getAttribute('data-id');
                    const status = e.target.classList.contains('btn-approve') ? 'approved' : 'rejected';
                    if (!id) return;
                    e.target.disabled = true;
                    try {
                        const resp = await fetch('process/update_loan_request_status.php', {
                            method: 'POST',
                            body: new URLSearchParams({ id, status })
                        });
                        const data = await resp.json();
                        if (data.success) {
                            // Simple approach: reload to reflect changes
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to update status');
                        }
                    } catch (err) {
                        alert('Network error');
                    } finally {
                        e.target.disabled = false;
                    }
                });
            });

            // Signature upload handlers
            container.querySelectorAll('form.sig-upload').forEach(form => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const fd = new FormData(form);
                    try {
                        const resp = await fetch('process/upload_loan_signature.php', { method: 'POST', body: fd });
                        const data = await resp.json();
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Upload failed');
                        }
                    } catch (err) {
                        alert('Network error');
                    }
                });
            });
        })();
    </script>
</div>


