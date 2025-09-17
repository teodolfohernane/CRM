<?php include '../includes/header_includes.php'; ?>

<body class="g-sidenav-show bg-gray-100">
    <?php include '../includes/sidenav.php'; ?>
    <?php include '../includes/floating_action_button.php'; ?>
    <?php include '../includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ms-md-5">
        <!-- Navbar -->
        <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" navbar-scroll="true">
            <div class="container-fluid py-1 px-3">
                <nav aria-label="breadcrumb">
                    <h6 class="font-weight-bolder mb-0">Dispatch Management</h6>
                </nav>
            </div>
        </nav>
        <div class="container-fluid py-4">
            <h4 class="mb-4 fw-bold">Dispatch Management</h4>
            <!-- Action Buttons -->
            <div class="d-flex align-items-center mb-3">
                <button class="btn btn-primary me-2"><i class="fas fa-plus"></i> New Active Load</button>
                <button class="btn btn-secondary"><i class="fas fa-clock"></i> New Pending Load</button>
            </div>
            <!-- Tab Navigation -->
            <ul class="nav nav-tabs mb-4" id="dispatchTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="open-loads-tab" data-bs-toggle="tab" data-bs-target="#open-loads" type="button" role="tab" aria-controls="open-loads" aria-selected="true">Open Loads</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="delivered-tab" data-bs-toggle="tab" data-bs-target="#delivered" type="button" role="tab" aria-controls="delivered" aria-selected="false">Delivered | Completed</button>
                </li>
            </ul>
            <div class="tab-content mb-4" id="dispatchTabsContent">
                <div class="tab-pane fade show active" id="open-loads" role="tabpanel" aria-labelledby="open-loads-tab">
                    <!-- No content for now -->
                </div>
                <div class="tab-pane fade" id="delivered" role="tabpanel" aria-labelledby="delivered-tab">
                    <!-- No content for now -->
                </div>
            </div>
            <!-- Reports Section -->
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Reports</div>
                <div class="card-body">
                    <button class="btn btn-outline-primary"><i class="fas fa-file-alt me-2"></i>View</button>
                </div>
            </div>
            <!-- Calendar Section -->
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Calendar</div>
                <div class="card-body">
                    <div class="d-flex gap-2 mb-2">
                        <button class="btn btn-primary"><i class="fas fa-calendar-plus me-2"></i>Schedule</button>
                        <button class="btn btn-outline-secondary"><i class="fas fa-edit me-2"></i>Edit</button>
                        <button class="btn btn-outline-primary"><i class="fas fa-eye me-2"></i>View</button>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <!-- New Active Load Modal -->
    <div class="modal fade" id="newActiveLoadModal" tabindex="-1" aria-labelledby="newActiveLoadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="newActiveLoadModalLabel">New Active Load</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <!-- Customer Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Customer</h6>
                            <div class="row g-3 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label">Customer <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" placeholder="Customer Name" required>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>
                        </div>
                        <!-- Load Information Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Load Information</h6>
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label">Load #</label>
                                    <input type="text" class="form-control" placeholder="Auto" disabled>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">W/O # <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" placeholder="Work Order Number" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Bill To <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Dispatcher <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Dispatcher</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Sales Rep <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Rep</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-2">
                                    <label class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Status</option>
                                    </select>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-warning"><i class="fas fa-pencil-alt"></i></button>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-2">
                                    <label class="form-label">Type <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Type</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Rate <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">P/Ds <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">F.S.C. <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Rate % <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Other Charges <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-2">
                                    <label class="form-label">Rate (USD $) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Carrier/Driver <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Type</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Select Driver <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Driver</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Equipment Type <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Equipment</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Truck <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Truck</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Trailer <span class="text-danger">*</span></label>
                                    <select class="form-select" required>
                                        <option value="">Select Trailer</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-2">
                                    <label class="form-label">Flat Rate <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <!-- Shipper Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Shipper</h6>
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label">Shipper <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Location <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" required>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-3">
                                    <label class="form-label">Description <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Type <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" placeholder="TL, LTL, Pallets, etc." required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Qty <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Weight (lbs) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Value ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-4">
                                    <label class="form-label">Shipping Notes <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">P.O. Numbers <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Customs Broker <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <!-- Consignee Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Consignee</h6>
                            <div class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label">Consignee <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Location <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" required>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary"><i class="fas fa-plus"></i></button>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-3">
                                    <label class="form-label">Description <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Type <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" placeholder="TL, LTL, Pallets, etc." required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Qty <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Weight (lbs) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Value ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                            </div>
                            <div class="row g-3 mt-2">
                                <div class="col-md-6">
                                    <label class="form-label">Delivery Notes <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">P.O. Numbers <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <!-- Miles Section -->
                        <div class="mb-3">
                            <h6 class="fw-bold mb-3">Miles</h6>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">ProMiles Miles <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Driver Miles <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Empty <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Hourly <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" required>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </div>
    </div>
</body>

</html>