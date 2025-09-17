<div id="bulkAccountingModules" style="display:none;">
    <div class="row">
        <div class="col-12 mb-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="bulk-select-all-accounting"
                    onclick="toggleBulkSelectAllModule('accounting')">
                <label class="form-check-label fw-bold" for="bulk-select-all-accounting">
                    Select All
                </label>
            </div>
        </div>
        <div class="col-6">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.loans]"
                    id="bulk-perm-module-loans-accounting">
                <label class="form-check-label" for="bulk-perm-module-loans">
                    <i class="fas fa-hand-holding-usd me-1"></i> Loans
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.tolls]"
                    id="bulk-perm-module-tolls-accounting">
                <label class="form-check-label" for="bulk-perm-module-tolls">
                    <i class="fas fa-road me-1"></i> Tolls and Violations
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.truck_rentals]"
                    id="bulk-perm-module-truckrentals-accounting">
                <label class="form-check-label" for="bulk-perm-module-truckrentals">
                    <i class="fas fa-truck me-1"></i> Truck Rentals
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.lease_purchase]"
                    id="bulk-perm-module-leasepurchase-accounting">
                <label class="form-check-label" for="bulk-perm-module-leasepurchase">
                    <i class="fas fa-file-contract me-1"></i> Lease and Purchase
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.lampugnano]"
                    id="bulk-perm-module-lampugnano-accounting">
                <label class="form-check-label" for="bulk-perm-module-lampugnano">
                    <i class="fas fa-map-marker-alt me-1"></i> Lampugnano Payment Tracker
                </label>
            </div>
        </div>
        <div class="col-6">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.fuel]"
                    id="bulk-perm-module-fuel-accounting">
                <label class="form-check-label" for="bulk-perm-module-fuel">
                    <i class="fas fa-gas-pump me-1"></i> Fuel Management
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.driver_profile]"
                    id="bulk-perm-module-driverprofile-accounting">
                <label class="form-check-label" for="bulk-perm-module-driverprofile">
                    <i class="fas fa-user me-1"></i> Driver's Profile
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.notes]"
                    id="bulk-perm-module-notes-accounting">
                <label class="form-check-label" for="bulk-perm-module-notes">
                    <i class="fas fa-sticky-note me-1"></i> Notes and Reminders
                </label>
            </div>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="permissions[modules.messages]"
                    id="bulk-perm-module-messages-accounting">
                <label class="form-check-label" for="bulk-perm-module-messages">
                    <i class="fas fa-envelope me-1"></i> Messages
                </label>
            </div>
        </div>
    </div>
</div>