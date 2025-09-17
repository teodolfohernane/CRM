<div class="tab-pane fade" id="ifta" role="tabpanel">
    <div class="table-responsive">
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h6 class="mb-0">IFTA Reports</h6>
            <div class="d-flex gap-2">
                <a href="accounting_ifta.view.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-calculator me-1"></i>Generate IFTA Report
                </a>
                <button class="btn btn-success btn-sm" onclick="exportIFTAData()">
                    <i class="fas fa-file-excel me-1"></i>Export All
                </button>
            </div>
        </div>

        <div class="row mt-4 px-3 mb-5">
            <div class="col-md-3">
                <div class="card bg-gradient-primary text-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-white mb-0 text-sm opacity-8">Total Reports</p>
                                <h5 class="text-white mb-0"><?= count($ifta_reports) ?></h5>
                            </div>
                            <div class="icon icon-sm">
                                <i class="fas fa-file-alt"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-gradient-success text-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-white mb-0 text-sm opacity-8">Total Gallons</p>
                                <h5 class="text-white mb-0">
                                    <?= number_format(array_sum(array_column($ifta_reports, 'total_gallons')), 0) ?>
                                </h5>
                            </div>
                            <div class="icon icon-sm">
                                <i class="fas fa-gas-pump"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-gradient-warning text-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-white mb-0 text-sm opacity-8">Estimated Tax</p>
                                <h5 class="text-white mb-0">
                                    $<?= number_format(array_sum(array_column($ifta_reports, 'total_tax_due')), 2) ?>
                                </h5>
                            </div>
                            <div class="icon icon-sm">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-gradient-info text-white">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="text-white mb-0 text-sm opacity-8">Avg per Report</p>
                                <h5 class="text-white mb-0">
                                    $<?= count($ifta_reports) > 0 ? number_format(array_sum(array_column($ifta_reports, 'total_tax_due')) / count($ifta_reports), 2) : '0.00' ?>
                                </h5>
                            </div>
                            <div class="icon icon-sm">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($ifta_reports)): ?>
            <div class="no-record">
                <i class="fas fa-file-invoice"></i>
                <h6 class="mt-3 mb-2">No IFTA Reports Found</h6>
                <p class="text-muted mb-4">Generate your first IFTA report to track fuel tax obligations across
                    jurisdictions.</p>
                <a href="accounting_ifta.view.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Generate IFTA Report
                </a>
            </div>
        <?php else: ?>
            <table class="table table-flush">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Jurisdictions</th>
                        <th>Total Gallons</th>
                        <th>Estimated Tax Due</th>
                        <th>Date Range</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ifta_reports as $report): ?>
                        <tr>
                            <td>
                                <span class="badge bg-primary">
                                    <?= date('M Y', strtotime($report['start_date'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="text-primary fw-bold"><?= $report['jurisdiction_count'] ?></span>
                                <small class="text-muted">states</small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-gas-pump text-warning me-2"></i>
                                    <strong><?= number_format($report['total_gallons'], 1) ?></strong>
                                    <small class="text-muted ms-1">gal</small>
                                </div>
                            </td>
                            <td>
                                <span class="text-success fw-bold">$<?= number_format($report['total_tax_due'], 2) ?></span>
                            </td>
                            <td>
                                <div class="text-sm">
                                    <div><?= date('M d', strtotime($report['start_date'])) ?> -</div>
                                    <div><?= date('M d, Y', strtotime($report['end_date'])) ?></div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-secondary rounded-circle p-1 me-2" style="width: 25px; height: 25px;">
                                        <i class="fas fa-user text-white" style="font-size: 10px;"></i>
                                    </div>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(get_accounting_name($conn, $report['created_by'])) ?>
                                    </small>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="accounting_ifta.view.php?start=<?= $report['start_date'] ?>&end=<?= $report['end_date'] ?>"
                                        class="btn btn-outline-primary btn-sm" title="Generate Report">
                                        <i class="fas fa-calculator"></i>
                                    </a>
                                    <button
                                        onclick="exportIFTAData('<?= $report['start_date'] ?>', '<?= $report['end_date'] ?>')"
                                        class="btn btn-outline-success btn-sm" title="Export Data">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button
                                        onclick="viewIFTADetails('<?= $report['start_date'] ?>', '<?= $report['end_date'] ?>')"
                                        class="btn btn-outline-info btn-sm" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Summary Cards -->

        <?php endif; ?>
    </div>
</div>

<script>
    function exportIFTAData(start = '', end = '') {
        let url = 'process/export_ifta.php';
        if (start && end) {
            url += `?start=${start}&end=${end}`;
        }
        window.location.href = url;
    }

    function viewIFTADetails(start, end) {
        // Open IFTA report generator with pre-filled dates
        window.open(`accounting_ifta.view.php?start=${start}&end=${end}`, '_blank');
    }

    // Add some IFTA-specific styling
    document.addEventListener('DOMContentLoaded', function () {
        // Add hover effects to IFTA report rows
        const iftaRows = document.querySelectorAll('#ifta tbody tr');
        iftaRows.forEach(row => {
            row.addEventListener('mouseenter', function () {
                this.style.backgroundColor = '#f8f9ff';
                this.style.transform = 'translateX(2px)';
                this.style.transition = 'all 0.2s ease';
            });

            row.addEventListener('mouseleave', function () {
                this.style.backgroundColor = '';
                this.style.transform = '';
            });
        });

        // Add tooltip functionality
        const tooltips = document.querySelectorAll('[title]');
        tooltips.forEach(element => {
            element.setAttribute('data-bs-toggle', 'tooltip');
        });

        // Initialize Bootstrap tooltips if available
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const tooltipList = [...document.querySelectorAll('[data-bs-toggle="tooltip"]')].map(tooltipEl => new bootstrap.Tooltip(tooltipEl));
        }
    });
</script>