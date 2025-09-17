<div class="modal fade" id="accountingViewModal" tabindex="-1" aria-labelledby="accountingViewModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="accountingViewModalLabel">Choose View Mode</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-6">
                        <button class="btn btn-success w-100 square-btn"
                            onclick="window.location.href='accounting_overview.view.php'">
                            <i class="fas fa-eye me-2"></i>Overview
                        </button>
                    </div>
                    <div class="col-6">
                        <button class="btn btn-info w-100 square-btn"
                            onclick="window.location.href='accounting_user_overview.view.php'">
                            <i class="fas fa-users me-2"></i>User Records
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>