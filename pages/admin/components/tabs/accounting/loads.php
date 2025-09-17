<div class="tab-pane fade show active p-3" id="loads" role="tabpanel">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded border">
        <div>
            <h5 class="mb-1 text-primary">Load Management</h5>
            <small class="text-muted">Manage and track your transportation loads</small>
        </div>
        <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addLoadModal">
            <i class="fas fa-plus me-2"></i>Add New Load
        </button>
    </div>

    <!-- Pending Loads Section -->
    <div class="mb-5">
        <div class="d-flex align-items-center mb-3">
            <div class="bg-warning rounded-circle p-2 me-3">
                <i class="fas fa-clock text-white"></i>
            </div>
            <div>
                <h6 class="mb-0 text-warning fw-bold">Pending Loads</h6>
                <small class="text-muted">Loads awaiting confirmation</small>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Load Number</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Route</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Driver</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Status</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold text-center">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pending_loads = array_filter($loads, function ($load) {
                                return strtolower($load['status']) === 'pending';
                            });
                            ?>
                            <?php if (empty($pending_loads)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center text-muted">
                                            <i class="fas fa-truck mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                                            <h5 class="mb-2">No Pending Loads</h5>
                                            <p class="mb-0">All loads have been processed or none have been created yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pending_loads as $row): ?>
                                    <tr class="border-bottom">
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary rounded-circle p-2 me-3"
                                                    style="width: 40px; height: 40px;">
                                                    <i class="fas fa-hashtag text-white small"></i>
                                                </div>
                                                <strong class="text-dark"><?= htmlspecialchars($row['load_number']) ?></strong>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="route-info">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-map-marker-alt text-success me-2"></i>
                                                    <span
                                                        class="fw-bold text-success"><?= htmlspecialchars($row['origin']) ?></span>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                                    <span
                                                        class="fw-bold text-danger"><?= htmlspecialchars($row['destination']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-secondary rounded-circle p-2 me-3"
                                                    style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user text-white small"></i>
                                                </div>
                                                <span class="text-dark"><?= htmlspecialchars($row['driver_name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">
                                                <i class="fas fa-clock me-1"></i>
                                                <?= ucfirst($row['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="btn-group" role="group">
                                                <a href="accounting_loads.view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-secondary edit-load"
                                                    data-id="<?= $row['id'] ?>" title="Edit Load">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success confirm-load"
                                                    data-id="<?= $row['id'] ?>" title="Confirm Load">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger delete-load"
                                                    data-id="<?= $row['id'] ?>" title="Delete Load">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmed Loads Section -->
    <div class="mb-4">
        <div class="d-flex align-items-center mb-3">
            <div class="bg-info rounded-circle p-2 me-3">
                <i class="fas fa-check-circle text-white"></i>
            </div>
            <div>
                <h6 class="mb-0 text-info fw-bold">Confirmed Loads</h6>
                <small class="text-muted">Successfully confirmed and processed loads</small>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Load Number</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Route</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Driver</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Status</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Confirmed By</th>
                                <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold text-center">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $confirmed_loads = array_filter($loads, function ($load) {
                                return strtolower($load['status']) === 'confirmed';
                            });
                            ?>
                            <?php if (empty($confirmed_loads)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center text-muted">
                                            <i class="fas fa-check-circle mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                                            <h5 class="mb-2">No Confirmed Loads</h5>
                                            <p class="mb-0">No loads have been confirmed yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($confirmed_loads as $row): ?>
                                    <tr class="border-bottom">
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-info rounded-circle p-2 me-3" style="width: 40px; height: 40px;">
                                                    <i class="fas fa-hashtag text-white small"></i>
                                                </div>
                                                <strong class="text-dark"><?= htmlspecialchars($row['load_number']) ?></strong>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="route-info">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-map-marker-alt text-success me-2"></i>
                                                    <span
                                                        class="fw-bold text-success"><?= htmlspecialchars($row['origin']) ?></span>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                                    <span
                                                        class="fw-bold text-danger"><?= htmlspecialchars($row['destination']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-secondary rounded-circle p-2 me-3"
                                                    style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user text-white small"></i>
                                                </div>
                                                <span class="text-dark"><?= htmlspecialchars($row['driver_name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="badge bg-info text-white px-3 py-2 rounded-pill">
                                                <i class="fas fa-check-circle me-1"></i>
                                                <?= ucfirst($row['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-success rounded-circle p-1 me-2"
                                                    style="width: 25px; height: 25px;">
                                                    <i class="fas fa-user-check text-white" style="font-size: 10px;"></i>
                                                </div>
                                                <span
                                                    class="text-dark"><?= htmlspecialchars($row['confirmed_by_name'] ?? 'Unknown') ?></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="btn-group" role="group">
                                                <a href="accounting_loads.view.php?id=<?= urlencode($row['id']) ?>"
                                                    class="btn btn-sm btn-outline" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-success process-load"
                                                    data-id="<?= $row['id'] ?>" title="Process Load">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="text-center mt-4">
        <a href="processed_loads.view.php" class="btn btn-info btn-lg shadow-sm">
            <i class="fas fa-list-alt me-2"></i>View All Processed Loads
        </a>
    </div>
</div>

<div class="modal fade" id="addLoadModal" tabindex="-1" aria-labelledby="addLoadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addLoadModalLabel">Add New Load</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addLoadForm" method="POST" action="process/process_add_load.php">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="load_number" class="form-label">Load Number *</label>
                            <input type="text" class="form-control" id="load_number" name="load_number" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="work_order_number" class="form-label">Work Order Number</label>
                            <input type="text" class="form-control" id="work_order_number" name="work_order_number">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="carrier" class="form-label">Carrier *</label>
                            <input type="text" class="form-control" id="carrier" name="carrier" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="company" class="form-label">Company *</label>
                            <input type="text" class="form-control" id="company" name="company" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="customer" class="form-label">Customer</label>
                            <input type="text" class="form-control" id="customer" name="customer">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="dispatcher" class="form-label">Dispatcher</label>
                            <input type="text" class="form-control" id="dispatcher" name="dispatcher">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="origin" class="form-label">Origin *</label>
                            <input type="text" class="form-control" id="origin" name="origin" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="destination" class="form-label">Destination *</label>
                            <input type="text" class="form-control" id="destination" name="destination" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="load_date" class="form-label">Load Date *</label>
                            <input type="date" class="form-control" id="load_date" name="load_date" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ship_date" class="form-label">Ship Date</label>
                            <input type="date" class="form-control" id="ship_date" name="ship_date">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="delivery_date" class="form-label">Delivery Date</label>
                            <input type="date" class="form-control" id="delivery_date" name="delivery_date">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="pickup_time" class="form-label">Pickup Time</label>
                            <input type="datetime-local" class="form-control" id="pickup_time" name="pickup_time">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="dropoff_time" class="form-label">Drop-off Time</label>
                            <input type="datetime-local" class="form-control" id="dropoff_time" name="dropoff_time">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="truck_number" class="form-label">Truck Number</label>
                            <input type="text" class="form-control" id="truck_number" name="truck_number">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="trailer_number" class="form-label">Trailer Number</label>
                            <input type="text" class="form-control" id="trailer_number" name="trailer_number">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="driver_id" class="form-label">Driver *</label>
                            <select class="form-select" id="driver_id" name="driver_id" required>
                                <option value="">Select Driver</option>
                                <?php
                                $drivers_stmt = $conn->prepare("SELECT id, name FROM tbluser WHERE user_type = 'driver' ORDER BY name");
                                $drivers_stmt->execute();
                                $drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($drivers as $driver): ?>
                                    <option value="<?= $driver['id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="weight" class="form-label">Weight (lbs)</label>
                            <input type="number" class="form-control" id="weight" name="weight" step="0.01">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="loaded_miles" class="form-label">Loaded Miles</label>
                            <input type="number" class="form-control" id="loaded_miles" name="loaded_miles" step="0.01">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="deadhead_miles" class="form-label">Deadhead Miles</label>
                            <input type="number" class="form-control" id="deadhead_miles" name="deadhead_miles"
                                step="0.01">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="eta" class="form-label">ETA</label>
                            <input type="datetime-local" class="form-control" id="eta" name="eta">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="rate_amount" class="form-label">Rate Amount ($)</label>
                            <input type="number" class="form-control" id="rate_amount" name="rate_amount" step="0.01">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="rate_per_mile" class="form-label">Rate Per Mile ($)</label>
                            <input type="number" class="form-control" id="rate_per_mile" name="rate_per_mile"
                                step="0.01">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="factoring_company" class="form-label">Factoring Company</label>
                            <input type="text" class="form-control" id="factoring_company" name="factoring_company">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>

                    <!-- Hidden field to track who added the load -->
                    <input type="hidden" name="added_by" value="<?= $_SESSION['admin_id'] ?>">
                    <input type="hidden" name="added_by_type" value="admin">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Load</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editLoadModal" tabindex="-1" aria-labelledby="editLoadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editLoadModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Load
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editLoadForm">
                <input type="hidden" id="edit_load_id" name="load_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_load_number" class="form-label">Load Number <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_load_number" name="load_number" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_work_order_number" class="form-label">Work Order Number</label>
                            <input type="text" class="form-control" id="edit_work_order_number"
                                name="work_order_number">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_carrier" class="form-label">Carrier <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_carrier" name="carrier" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_company" class="form-label">Company <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_company" name="company" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_origin" class="form-label">Origin <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_origin" name="origin" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_destination" class="form-label">Destination <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_destination" name="destination" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_driver_id" class="form-label">Driver <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="edit_driver_id" name="driver_id" required>
                                <option value="">Select Driver</option>
                                <?php
                                if (isset($drivers) && !empty($drivers)) {
                                    foreach ($drivers as $driver) {
                                        echo "<option value='" . htmlspecialchars($driver['id']) . "'>" . htmlspecialchars($driver['name']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_load_date" class="form-label">Load Date <span
                                    class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_load_date" name="load_date" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_pickup_time" class="form-label">Pickup Time</label>
                            <input type="datetime-local" class="form-control" id="edit_pickup_time" name="pickup_time">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_dropoff_time" class="form-label">Dropoff Time</label>
                            <input type="datetime-local" class="form-control" id="edit_dropoff_time"
                                name="dropoff_time">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_ship_date" class="form-label">Ship Date</label>
                            <input type="date" class="form-control" id="edit_ship_date" name="ship_date">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_delivery_date" class="form-label">Delivery Date</label>
                            <input type="date" class="form-control" id="edit_delivery_date" name="delivery_date">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_truck_number" class="form-label">Truck Number</label>
                            <input type="text" class="form-control" id="edit_truck_number" name="truck_number">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_trailer_number" class="form-label">Trailer Number</label>
                            <input type="text" class="form-control" id="edit_trailer_number" name="trailer_number">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="edit_weight" class="form-label">Weight (lbs)</label>
                            <input type="number" class="form-control" id="edit_weight" name="weight" step="0.01">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_loaded_miles" class="form-label">Loaded Miles</label>
                            <input type="number" class="form-control" id="edit_loaded_miles" name="loaded_miles"
                                step="0.1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_deadhead_miles" class="form-label">Deadhead Miles</label>
                            <input type="number" class="form-control" id="edit_deadhead_miles" name="deadhead_miles"
                                step="0.1">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_rate_amount" class="form-label">Rate Amount ($)</label>
                            <input type="number" class="form-control" id="edit_rate_amount" name="rate_amount"
                                step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_rate_per_mile" class="form-label">Rate Per Mile ($)</label>
                            <input type="number" class="form-control" id="edit_rate_per_mile" name="rate_per_mile"
                                step="0.01">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_customer" class="form-label">Customer</label>
                            <input type="text" class="form-control" id="edit_customer" name="customer">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_dispatcher" class="form-label">Dispatcher</label>
                            <input type="text" class="form-control" id="edit_dispatcher" name="dispatcher">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_factoring_company" class="form-label">Factoring Company</label>
                            <input type="text" class="form-control" id="edit_factoring_company"
                                name="factoring_company">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_eta" class="form-label">ETA</label>
                            <input type="datetime-local" class="form-control" id="edit_eta" name="eta">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save me-2"></i>Update Load
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .route-info {
        line-height: 1.2;
    }

    .table th {
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        color: #6c757d;
    }

    .table td {
        vertical-align: middle;
        border-top: 1px solid #e9ecef;
    }

    .table tbody tr:hover {
        background-color: #f8f9fa;
    }

    .btn-group .btn {
        margin: 0 1px;
    }

    .badge {
        font-size: 0.75rem;
        font-weight: 500;
    }

    .card {
        border-radius: 10px;
    }

    .rounded-circle {
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {



        document.querySelectorAll('.edit-load').forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                const loadId = this.dataset.id;

                // Fetch load data
                fetch(`api/get_load.php?id=${loadId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const load = data.load;

                            // Populate form fields
                            document.getElementById('edit_load_id').value = load.id;
                            document.getElementById('edit_load_number').value = load.load_number || '';
                            document.getElementById('edit_work_order_number').value = load.work_order_number || '';
                            document.getElementById('edit_carrier').value = load.carrier || '';
                            document.getElementById('edit_company').value = load.company || '';
                            document.getElementById('edit_origin').value = load.origin || '';
                            document.getElementById('edit_destination').value = load.destination || '';
                            document.getElementById('edit_driver_id').value = load.driver_id || '';
                            document.getElementById('edit_load_date').value = load.load_date || '';
                            document.getElementById('edit_pickup_time').value = load.pickup_time || '';
                            document.getElementById('edit_dropoff_time').value = load.dropoff_time || '';
                            document.getElementById('edit_ship_date').value = load.ship_date || '';
                            document.getElementById('edit_delivery_date').value = load.delivery_date || '';
                            document.getElementById('edit_truck_number').value = load.truck_number || '';
                            document.getElementById('edit_trailer_number').value = load.trailer_number || '';
                            document.getElementById('edit_weight').value = load.weight || '';
                            document.getElementById('edit_loaded_miles').value = load.loaded_miles || '';
                            document.getElementById('edit_deadhead_miles').value = load.deadhead_miles || '';
                            document.getElementById('edit_rate_amount').value = load.rate_amount || '';
                            document.getElementById('edit_rate_per_mile').value = load.rate_per_mile || '';
                            document.getElementById('edit_customer').value = load.customer || '';
                            document.getElementById('edit_dispatcher').value = load.dispatcher || '';
                            document.getElementById('edit_factoring_company').value = load.factoring_company || '';
                            document.getElementById('edit_eta').value = load.eta || '';
                            document.getElementById('edit_notes').value = load.notes || '';

                            // Show modal
                            new bootstrap.Modal(document.getElementById('editLoadModal')).show();
                        } else {
                            showToast(data.message || "Failed to load data.", "error");
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('An error occurred while loading the data.', "error");
                    });
            });
        });

        // Edit Load Form Submission
        document.getElementById('editLoadForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('process/process_edit_load.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        bootstrap.Modal.getInstance(document.getElementById('editLoadModal')).hide();
                        showToast(data.message || "Load updated successfully!");
                        setTimeout(() => {
                            location.reload();
                        }, 1700);
                    } else {
                        showToast(data.message || "Failed to update load.", "error");
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while updating the load.', "error");
                });
        });
        // Add Load Form Submission
        document.getElementById('addLoadForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('process/process_add_load.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        bootstrap.Modal.getInstance(document.getElementById('addLoadModal')).hide();
                        this.reset();
                        showToast(data.message || "Load added successfully!");
                        setTimeout(() => {
                            location.reload();
                        }, 1700);
                    } else {
                        showToast(data.message || "Failed to add load.", "error");
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while adding the load.', "error");
                });
        });

        // Confirm Load
        document.querySelectorAll('.confirm-load').forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                const loadId = this.dataset.id;

                if (confirm('Are you sure you want to confirm this load?')) {
                    fetch('process/process_load_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'confirm',
                            load_id: loadId
                        })
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showToast(data.message || "Load confirmed successfully!");
                                setTimeout(() => {
                                    location.reload();
                                }, 1700);
                            } else {
                                showToast(data.message || "Failed to confirm load.", "error");
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showToast('An error occurred while confirming the load.', "error");
                        });
                }
            });
        });


        document.querySelectorAll('.process-load').forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                const loadId = this.dataset.id;

                if (confirm('Are you sure you want to process this load?')) {
                    fetch('process/process_load_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'process',
                            load_id: loadId
                        })
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showToast(data.message || "Load processed successfully!");
                                setTimeout(() => {
                                    location.reload();
                                }, 1700);
                            } else {
                                showToast(data.message || "Failed to process load.", "error");
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showToast('An error occurred while processing the load.', "error");
                        });
                }
            });
        });

        // Delete Load
        document.querySelectorAll('.delete-load').forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                const loadId = this.dataset.id;

                if (confirm('Are you sure you want to delete this load? This action cannot be undone.')) {
                    fetch('process/process_load_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            action: 'delete',
                            load_id: loadId
                        })
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showToast(data.message || "Load deleted successfully!");
                                setTimeout(() => {
                                    location.reload();
                                }, 1700);
                            } else {
                                showToast(data.message || "Failed to delete load.", "error");
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showToast('An error occurred while deleting the load.', "error");
                        });
                }
            });
        });
    });
</script>