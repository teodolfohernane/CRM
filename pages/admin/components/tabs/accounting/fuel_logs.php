
<div class="tab-pane fade p-3" id="fuel" role="tabpanel">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded border">
        <div>
            <h5 class="mb-1 text-primary">Fuel Log Management</h5>
            <small class="text-muted">Track and manage fuel consumption records</small>
        </div>
        <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addFuelLogModal">
            <i class="fas fa-plus me-2"></i>Add Fuel Entry
        </button>
    </div>

    <!-- Fuel Logs Table -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-items-center mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Date</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Driver</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Truck ID</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Gallons</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Cost/Gallon</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Total Cost</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Odometer</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Notes</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold">Created By</th>
                            <th class="border-0 px-4 py-3 text-uppercase text-xs font-weight-bold text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fuel_logs)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center text-muted">
                                        <i class="fas fa-gas-pump mb-3" style="font-size: 3rem; opacity: 0.3;"></i>
                                        <h5 class="mb-2">No Fuel Logs Found</h5>
                                        <p class="mb-0">Start by adding your first fuel entry.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($fuel_logs as $row): ?>
                                <tr class="border-bottom">
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary rounded-circle p-2 me-3" style="width: 35px; height: 35px;">
                                                <i class="fas fa-calendar text-white small"></i>
                                            </div>
                                            <span class="text-dark"><?= htmlspecialchars(date('M d, Y', strtotime($row['fuel_date']))) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-secondary rounded-circle p-2 me-3" style="width: 35px; height: 35px;">
                                                <i class="fas fa-user text-white small"></i>
                                            </div>
                                            <span class="text-dark"><?= htmlspecialchars($row['driver_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="badge bg-secondary text-white px-3 py-2">
                                            <i class="fas fa-truck me-1"></i>
                                            <?= htmlspecialchars($row['truck_id'] ?: 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="badge bg-info text-white px-3 py-2">
                                            <i class="fas fa-tint me-1"></i>
                                            <?= htmlspecialchars($row['gallons']) ?> gal
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-success fw-bold">$<?= htmlspecialchars(number_format($row['cost_per_gallon'], 2)) ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-success fw-bold">$<?= htmlspecialchars(number_format($row['gallons'] * $row['cost_per_gallon'], 2)) ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="badge bg-warning text-dark px-3 py-2">
                                            <i class="fas fa-tachometer-alt me-1"></i>
                                            <?= htmlspecialchars($row['odometer'] ? number_format($row['odometer']) . ' mi' : 'N/A') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-muted"><?= htmlspecialchars(substr($row['notes'], 0, 30)) ?><?= strlen($row['notes']) > 30 ? '...' : '' ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-success rounded-circle p-1 me-2" style="width: 25px; height: 25px;">
                                                <i class="fas fa-user-check text-white" style="font-size: 10px;"></i>
                                            </div>
                                            <span class="text-dark"><?= htmlspecialchars(get_accounting_name($conn, $row['created_by'])) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="btn-group" role="group">
                                            <a href="accounting_fuel_log.view.php?id=<?= urlencode($row['id']) ?>"
                                                class="btn btn-sm btn-outline" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-secondary edit-fuel-log"
                                                data-id="<?= $row['id'] ?>" title="Edit Entry">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger delete-fuel-log"
                                                data-id="<?= $row['id'] ?>" title="Delete Entry">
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

<!-- Add Fuel Log Modal -->
<div class="modal fade" id="addFuelLogModal" tabindex="-1" aria-labelledby="addFuelLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addFuelLogModalLabel">
                    <i class="fas fa-gas-pump me-2"></i>Add Fuel Entry
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addFuelLogForm" method="POST" action="process/process_fuel_logs.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="driver_id" class="form-label">Driver <span class="text-danger">*</span></label>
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
                        <div class="col-md-6 mb-3">
                            <label for="fuel_date" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="fuel_date" name="fuel_date" required value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="truck_id" class="form-label">Truck ID</label>
                            <input type="text" class="form-control" id="truck_id" name="truck_id">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="odometer" class="form-label">Odometer Reading</label>
                            <input type="number" class="form-control" id="odometer" name="odometer">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="gallons" class="form-label">Gallons <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="gallons" name="gallons" step="0.01" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="cost_per_gallon" class="form-label">Cost per Gallon ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="cost_per_gallon" name="cost_per_gallon" step="0.001" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="total_cost" class="form-label">Total Cost ($)</label>
                            <input type="number" class="form-control" id="total_cost" name="total_cost" step="0.01" readonly>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="fuel_receipt" class="form-label">Fuel Receipt (Max 50MB)</label>
                        <input type="file" class="form-control" id="fuel_receipt" name="fuel_receipt" accept="image/*,.pdf">
                        <small class="text-muted">Upload receipt image or PDF</small>
                    </div>

                    <!-- Hidden fields -->
                    <input type="hidden" name="created_by" value="<?= $_SESSION['admin_id'] ?>">
                    <input type="hidden" name="action" value="add">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Fuel Entry
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Fuel Log Modal -->
<div class="modal fade" id="editFuelLogModal" tabindex="-1" aria-labelledby="editFuelLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editFuelLogModalLabel">
                    <i class="fas fa-edit me-2"></i>Edit Fuel Entry
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFuelLogForm" enctype="multipart/form-data">
                <input type="hidden" id="edit_fuel_id" name="fuel_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_driver_id" class="form-label">Driver <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_driver_id" name="driver_id" required>
                                <option value="">Select Driver</option>
                                <?php foreach ($drivers as $driver): ?>
                                    <option value="<?= $driver['id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_fuel_date" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_fuel_date" name="fuel_date" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_truck_id" class="form-label">Truck ID</label>
                            <input type="text" class="form-control" id="edit_truck_id" name="truck_id">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_odometer" class="form-label">Odometer Reading</label>
                            <input type="number" class="form-control" id="edit_odometer" name="odometer">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="edit_gallons" class="form-label">Gallons <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="edit_gallons" name="gallons" step="0.01" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_cost_per_gallon" class="form-label">Cost per Gallon ($) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="edit_cost_per_gallon" name="cost_per_gallon" step="0.001" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="edit_total_cost" class="form-label">Total Cost ($)</label>
                            <input type="number" class="form-control" id="edit_total_cost" name="total_cost" step="0.01" readonly>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="edit_notes" name="notes" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="edit_fuel_receipt" class="form-label">Fuel Receipt (Max 50MB)</label>
                        <input type="file" class="form-control" id="edit_fuel_receipt" name="fuel_receipt" accept="image/*,.pdf">
                        <small class="text-muted">Upload new receipt to replace existing one</small>
                    </div>

                    <input type="hidden" name="action" value="edit">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save me-2"></i>Update Entry
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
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
document.addEventListener('DOMContentLoaded', function() {
    // Calculate total cost automatically
    function calculateTotalCost(gallonsInput, costInput, totalInput) {
        const gallons = parseFloat(gallonsInput.value) || 0;
        const costPerGallon = parseFloat(costInput.value) || 0;
        const total = gallons * costPerGallon;
        totalInput.value = total.toFixed(2);
    }

    // Add form calculations
    const gallonsInput = document.getElementById('gallons');
    const costInput = document.getElementById('cost_per_gallon');
    const totalInput = document.getElementById('total_cost');

    gallonsInput.addEventListener('input', () => calculateTotalCost(gallonsInput, costInput, totalInput));
    costInput.addEventListener('input', () => calculateTotalCost(gallonsInput, costInput, totalInput));

    // Edit form calculations
    const editGallonsInput = document.getElementById('edit_gallons');
    const editCostInput = document.getElementById('edit_cost_per_gallon');
    const editTotalInput = document.getElementById('edit_total_cost');

    editGallonsInput.addEventListener('input', () => calculateTotalCost(editGallonsInput, editCostInput, editTotalInput));
    editCostInput.addEventListener('input', () => calculateTotalCost(editGallonsInput, editCostInput, editTotalInput));

    // Add Fuel Log Form Submission
    document.getElementById('addFuelLogForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        fetch('process/process_fuel_logs.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('addFuelLogModal')).hide();
                this.reset();
                showToast(data.message || "Fuel entry added successfully!");
                setTimeout(() => {
                    location.reload();
                }, 1700);
            } else {
                showToast(data.message || "Failed to add fuel entry.", "error");
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred while adding the fuel entry.', "error");
        });
    });

    // Edit Fuel Log
    document.querySelectorAll('.edit-fuel-log').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const fuelId = this.dataset.id;

            fetch(`api/get_fuel_log.php?id=${fuelId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const fuel = data.fuel;

                        // Populate form fields
                        document.getElementById('edit_fuel_id').value = fuel.id;
                        document.getElementById('edit_driver_id').value = fuel.driver_id || '';
                        document.getElementById('edit_fuel_date').value = fuel.fuel_date || '';
                        document.getElementById('edit_gallons').value = fuel.gallons || '';
                        document.getElementById('edit_cost_per_gallon').value = fuel.cost_per_gallon || '';
                        document.getElementById('edit_odometer').value = fuel.odometer || '';
                        document.getElementById('edit_truck_id').value = fuel.truck_id || '';
                        document.getElementById('edit_notes').value = fuel.notes || '';

                        // Calculate total cost
                        calculateTotalCost(editGallonsInput, editCostInput, editTotalInput);

                        // Show modal
                        new bootstrap.Modal(document.getElementById('editFuelLogModal')).show();
                    } else {
                        showToast(data.message || "Failed to load fuel entry data.", "error");
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while loading the fuel entry data.', "error");
                });
        });
    });

    // Edit Fuel Log Form Submission
    document.getElementById('editFuelLogForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);

        fetch('process/process_fuel_logs.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('editFuelLogModal')).hide();
                showToast(data.message || "Fuel entry updated successfully!");
                setTimeout(() => {
                    location.reload();
                }, 1700);
            } else {
                showToast(data.message || "Failed to update fuel entry.", "error");
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred while updating the fuel entry.', "error");
        });
    });

    // Delete Fuel Log
    document.querySelectorAll('.delete-fuel-log').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const fuelId = this.dataset.id;

            if (confirm('Are you sure you want to delete this fuel entry? This action cannot be undone.')) {
                fetch('process/process_fuel_logs.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        fuel_id: fuelId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(data.message || "Fuel entry deleted successfully!");
                        setTimeout(() => {
                            location.reload();
                        }, 1700);
                    } else {
                        showToast(data.message || "Failed to delete fuel entry.", "error");
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while deleting the fuel entry.', "error");
                });
            }
        });
    });
});
</script>