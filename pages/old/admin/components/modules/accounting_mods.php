 <div class="row">
    <div class="col-12 mb-2">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="select-all-accounting" onclick="toggleSelectAllModule('accounting')">
            <label class="form-check-label fw-bold" for="select-all-accounting">
                Select All
            </label>
        </div>
    </div>
     <div class="col-6">
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.loans]" id="perm-module-loans-accounting">
             <label class="form-check-label" for="perm-module-loans">
                 <i class="fas fa-hand-holding-usd me-1"></i> Loans
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.tolls]" id="perm-module-tolls-accounting">
             <label class="form-check-label" for="perm-module-tolls">
                 <i class="fas fa-road me-1"></i> Tolls and Violations
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.truck_rentals]" id="perm-module-truckrentals-accounting">
             <label class="form-check-label" for="perm-module-truckrentals">
                 <i class="fas fa-truck me-1"></i> Truck Rentals
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.lease_purchase]" id="perm-module-leasepurchase-accounting">
             <label class="form-check-label" for="perm-module-leasepurchase">
                 <i class="fas fa-file-contract me-1"></i> Lease and Purchase
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.lampugnano]" id="perm-module-lampugnano-accounting">
             <label class="form-check-label" for="perm-module-lampugnano">
                 <i class="fas fa-map-marker-alt me-1"></i> Lampugnano Payment
                 Tracker
             </label>
         </div>
     </div>
     <div class="col-6">
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox" name="permissions[modules.fuel]"
                 id="perm-module-fuel-accounting">
             <label class="form-check-label" for="perm-module-fuel">
                 <i class="fas fa-gas-pump me-1"></i> Fuel Management
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.driver_profile]" id="perm-module-driverprofile-accounting">
             <label class="form-check-label" for="perm-module-driverprofile">
                 <i class="fas fa-user me-1"></i> Driver's Profile
             </label>
         </div>
         <div class="form-check mb-2">
             <input class="form-check-input" type="checkbox"
                 name="permissions[modules.notes]" id="perm-module-notes-accounting">
             <label class="form-check-label" for="perm-module-notes">
                 <i class="fas fa-sticky-note me-1"></i> Notes and Reminders
             </label>
         </div>
         <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="permissions[modules.messages]" id="perm-module-messages-accounting">
             <label class="form-check-label" for="perm-module-messages">
                 <i class="fas fa-envelope me-1"></i> Messages
             </label>
         </div>
     </div>
 </div>