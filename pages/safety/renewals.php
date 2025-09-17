<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'safety') {
    header('Location: ../sign-in.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Renewals</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        .filter-bar { margin-bottom: 1.5rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; }
        .filter-bar label { margin-right: 0.5rem; font-weight: 500; }
        .filter-bar .form-select, .filter-bar .form-control { min-width: 150px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include_once __DIR__ . '/includes/sidebar.php'; ?>
            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Drivers Renewals Monitoring</h2>
                </div>
                <!-- Filter Bar -->
                <div class="filter-bar">
                    <div>
                        <label for="filterStatus">Renewal Status</label>
                        <select id="filterStatus" class="form-select">
                            <option value="all">All</option>
                            <option value="expiring">Expiring Soon</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                    <div>
                        <label for="filterType">Renewal Type</label>
                        <select id="filterType" class="form-select">
                            <option value="all">All</option>
                            <option value="license">License</option>
                            <option value="registration">Registration</option>
                            <option value="medical">Medical</option>
                            <option value="certification">Others (Cert)</option>
                        </select>
                    </div>
                    <div>
                        <label for="filterName">Driver Name</label>
                        <input type="text" id="filterName" class="form-control" placeholder="Search name...">
                    </div>
                    <div>
                        <label for="sortBy">Sort By</label>
                        <select id="sortBy" class="form-select">
                            <option value="soonest">Soonest Expiry</option>
                            <option value="name">Driver Name</option>
                        </select>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Driver Renewals Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="renewalsTable">
                                <thead>
                                    <tr>
                                        <th>Driver Name</th>
                                        <th>License Expiry</th>
                                        <th>Medical Expiry</th>
                                        <th>Registration Expiry</th>
                                        <th>Others (Cert) Expiry</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=projectasset", "charmel22", ",RqR&]v0]AF}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Show only hired drivers with their renewal data
    $stmt = $pdo->prepare("
        SELECT 
            da.first_name, 
            da.last_name, 
            da.cdl_expiry, 
            da.medical_expiry,
            dr.registration_type,
            dr.registration_expiry,
            dr.certification_type,
            dr.certification_expiry
        FROM driver_applications da
        LEFT JOIN driver_renewals dr ON da.first_name = dr.first_name AND da.last_name = dr.last_name
        WHERE da.status = 'Hired' 
        ORDER BY da.first_name, da.last_name
    ");
    $stmt->execute();
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($drivers as $driver) {
        $name = htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']);
        $license = htmlspecialchars($driver['cdl_expiry']);
        $medical = htmlspecialchars($driver['medical_expiry']);
        $registration = htmlspecialchars($driver['registration_expiry'] ?? '');
        $certification = htmlspecialchars($driver['certification_expiry'] ?? '');
        echo "<tr data-license=\"$license\" data-registration=\"$registration\" data-medical=\"$medical\" data-certification=\"$certification\" data-name=\"$name\">\n";
        echo "    <td>$name</td>\n";
        echo "    <td><span class=\"expiry-date\">$license</span><br><span class=\"expiry-status\"></span></td>\n";
        echo "    <td><span class=\"expiry-date\">$medical</span><br><span class=\"expiry-status\"></span></td>\n";
        echo "    <td><span class=\"expiry-date\">$registration</span><br><span class=\"expiry-status\"></span></td>\n"; // Registration Expiry
        echo "    <td><span class=\"expiry-date\">$certification</span><br><span class=\"expiry-status\"></span></td>\n"; // Others (Cert) Expiry
        echo "    <td>\n";
        echo "        <button class=\"btn btn-sm btn-primary\" onclick=\"viewDriverInfo('$name')\"><i class=\"bi bi-eye\"></i> View</button>\n";
        echo "        <button class=\"btn btn-sm btn-warning ms-1\" onclick=\"openUpdateModal('$name')\"><i class=\"bi bi-pencil-square\"></i> Update Status</button>\n";
        echo "    </td>\n";
        echo "</tr>\n";
    }
    
} catch(PDOException $e) {
    echo "<tr><td colspan='6' class='text-center text-danger'>Error connecting to database: " . $e->getMessage() . "</td></tr>";
}
?>
                                </tbody>
                            </table>
                        </div>
                        <!-- Total count display outside the table -->
                        <div class="text-center text mt-2">
                            <p>Total hired drivers: <?php echo count($drivers); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateStatusModalLabel">Update Driver Renewal Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="updateStatusForm">
                        <input type="hidden" id="updateDriverName" name="driver_name">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Registration Information</h6>
                                <div class="mb-3">
                                    <label for="registrationType" class="form-label">Registration Type</label>
                                    <input type="text" class="form-control" id="registrationType" name="registration_type" placeholder="e.g., Vehicle Registration, DOT Registration">
                                </div>
                                <div class="mb-3">
                                    <label for="registrationExpiry" class="form-label">Registration Expiry Date</label>
                                    <input type="date" class="form-control" id="registrationExpiry" name="registration_expiry">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6>Certification Information</h6>
                                <div class="mb-3">
                                    <label for="certificationType" class="form-label">Certification Type</label>
                                    <input type="text" class="form-control" id="certificationType" name="certification_type" placeholder="e.g., Hazmat, Tanker, Passenger">
                                </div>
                                <div class="mb-3">
                                    <label for="certificationExpiry" class="form-label">Certification Expiry Date</label>
                                    <input type="date" class="form-control" id="certificationExpiry" name="certification_expiry">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="updateNotes" class="form-label">Notes</label>
                            <textarea class="form-control" id="updateNotes" name="notes" rows="3" placeholder="Any additional notes about the renewal status..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveRenewalStatus()">Save Changes</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- View Driver Information Modal -->
    <div class="modal fade" id="viewDriverModal" tabindex="-1" aria-labelledby="viewDriverModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewDriverModalLabel">Driver Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Personal Information</h6>
                            <table class="table table-borderless">
                                <tr><td><strong>Name:</strong></td><td id="viewDriverName"></td></tr>
                                <tr><td><strong>Email:</strong></td><td id="viewDriverEmail"></td></tr>
                                <tr><td><strong>Phone:</strong></td><td id="viewDriverPhone"></td></tr>
                                <tr><td><strong>Date of Birth:</strong></td><td id="viewDriverDOB"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Driver Information</h6>
                            <table class="table table-borderless">
                                <tr><td><strong>CDL Number:</strong></td><td id="viewDriverCDL"></td></tr>
                                <tr><td><strong>CDL State:</strong></td><td id="viewDriverCDLState"></td></tr>
                                <tr><td><strong>CDL Class:</strong></td><td id="viewDriverCDLClass"></td></tr>
                                <tr><td><strong>Application Number:</strong></td><td id="viewDriverAppNumber"></td></tr>
                            </table>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6>Renewal Information</h6>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Document Type</th>
                                        <th>Expiry Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>License (CDL)</td>
                                        <td id="viewLicenseExpiry"></td>
                                        <td id="viewLicenseStatus"></td>
                                    </tr>
                                    <tr>
                                        <td>Medical Certificate</td>
                                        <td id="viewMedicalExpiry"></td>
                                        <td id="viewMedicalStatus"></td>
                                    </tr>
                                    <tr>
                                        <td id="viewRegistrationType">Registration</td>
                                        <td id="viewRegistrationExpiry"></td>
                                        <td id="viewRegistrationStatus"></td>
                                    </tr>
                                    <tr>
                                        <td id="viewCertificationType">Certification</td>
                                        <td id="viewCertificationExpiry"></td>
                                        <td id="viewCertificationStatus"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3"><strong>Notes:</strong> <span id="viewRenewalNotes"></span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Helper to get days until expiry
    function daysUntil(dateStr) {
        const today = new Date();
        const date = new Date(dateStr);
        return Math.ceil((date - today) / (1000 * 60 * 60 * 24));
    }
    function getStatus(row, type) {
        const dateStr = row.getAttribute('data-' + type);
        if (!dateStr) return 'ok';
        const days = daysUntil(dateStr);
        if (days < 0) return 'expired';
        if (days <= 30) return 'expiring';
        return 'ok';
    }
    function updateStatusBadges() {
        const rows = document.querySelectorAll('#renewalsTable tbody tr');
        rows.forEach(row => {
            // For each expiry type, update the badge below the date
            const types = ['license','medical','registration','certification'];
            types.forEach((type, idx) => {
                const dateStr = row.getAttribute('data-' + type);
                const cell = row.querySelector(`td:nth-child(${idx+2})`); // +2 because first column is name
                if (cell) {
                    const badgeSpan = cell.querySelector('.expiry-status');
                    if (badgeSpan) {
                        badgeSpan.className = 'expiry-status badge';
                        if (!dateStr) {
                            badgeSpan.textContent = '';
                            badgeSpan.classList.remove('bg-danger','bg-warning','text-dark','bg-success');
                        } else {
                            const days = daysUntil(dateStr);
                            if (days < 0) {
                                badgeSpan.classList.add('bg-danger');
                                badgeSpan.textContent = 'Expired';
                            } else if (days <= 30) {
                                badgeSpan.classList.add('bg-warning','text-dark');
                                badgeSpan.textContent = 'Expiring';
            } else {
                                badgeSpan.classList.add('bg-success');
                                badgeSpan.textContent = 'OK';
                            }
                        }
                    }
                }
            });
        });
    }
    function filterAndSortTable() {
        const status = document.getElementById('filterStatus').value;
        const type = document.getElementById('filterType').value;
        const name = document.getElementById('filterName').value.toLowerCase();
        const sortBy = document.getElementById('sortBy').value;
        const tbody = document.querySelector('#renewalsTable tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        // Filter
        rows.forEach(row => {
            let show = true;
            // Filter by name
            if (name && !row.getAttribute('data-name').toLowerCase().includes(name)) show = false;
            // Filter by type/status
            if (type !== 'all') {
                const rowStatus = getStatus(row, type);
                if (status !== 'all' && rowStatus !== status) show = false;
                else if (status === 'all' && rowStatus === 'ok') show = false;
            } else if (status !== 'all') {
                // If type is all, show if any type matches status
                const types = ['license','registration','medical','certification'];
                // Only show rows where at least one type matches the selected status, and none are worse
                // For 'expiring', do not show if any are 'expired'
                if (status === 'expiring') {
                    if (types.some(t => getStatus(row, t) === 'expired')) show = false;
                    else if (!types.some(t => getStatus(row, t) === 'expiring')) show = false;
                } else if (status === 'expired') {
                    if (!types.some(t => getStatus(row, t) === 'expired')) show = false;
                } else {
                    if (!types.some(t => getStatus(row, t) === status)) show = false;
                }
            }
            row.style.display = show ? '' : 'none';
        });
        // Sort
        let visibleRows = rows.filter(row => row.style.display !== 'none');
        if (sortBy === 'soonest') {
            visibleRows.sort((a, b) => {
                // Find soonest expiry among all types
                const types = ['license','registration','medical','certification'];
                
                // Get all valid dates for each row
                const aDates = types.map(t => {
                    const dateStr = a.getAttribute('data-' + t);
                    return dateStr ? daysUntil(dateStr) : Infinity;
                }).filter(days => days !== Infinity);
                
                const bDates = types.map(t => {
                    const dateStr = b.getAttribute('data-' + t);
                    return dateStr ? daysUntil(dateStr) : Infinity;
                }).filter(days => days !== Infinity);
                
                // If no valid dates, put at the end
                if (aDates.length === 0 && bDates.length === 0) return 0;
                if (aDates.length === 0) return 1;
                if (bDates.length === 0) return -1;
                
                // Compare the soonest expiry dates
                const aSoonest = Math.min(...aDates);
                const bSoonest = Math.min(...bDates);
                return aSoonest - bSoonest;
            });
        } else if (sortBy === 'name') {
            visibleRows.sort((a, b) => a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')));
        }
        visibleRows.forEach(row => tbody.appendChild(row));
        updateStatusBadges();
    }
    document.getElementById('filterStatus').addEventListener('change', filterAndSortTable);
    document.getElementById('filterType').addEventListener('change', filterAndSortTable);
    document.getElementById('filterName').addEventListener('input', filterAndSortTable);
    document.getElementById('sortBy').addEventListener('change', filterAndSortTable);
    // Initial sort
    filterAndSortTable();
    
    // Function to open update status modal
    function openUpdateModal(driverName) {
        document.getElementById('updateDriverName').value = driverName;
        document.getElementById('updateStatusModalLabel').textContent = 'Update Driver Renewal Status - ' + driverName;
        
        // Load existing data for this driver
        loadDriverData(driverName);
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
        modal.show();
    }
    
    // Function to load driver data for update modal
    function loadDriverData(driverName) {
        // Find the row with this driver
        const rows = document.querySelectorAll('#renewalsTable tbody tr');
        rows.forEach(row => {
            const nameCell = row.querySelector('td:first-child');
            if (nameCell && nameCell.textContent.trim() === driverName) {
                const registrationExpiry = row.getAttribute('data-registration');
                const certificationExpiry = row.getAttribute('data-certification');
                
                // Populate the form with existing data
                document.getElementById('registrationExpiry').value = registrationExpiry || '';
                document.getElementById('certificationExpiry').value = certificationExpiry || '';
                
                return;
            }
        });
    }
    
    // Function to view driver information
    function viewDriverInfo(driverName) {
        // Fetch driver data from database
        fetch('api/get_driver_info.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'driver_name=' + encodeURIComponent(driverName)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const driver = data.driver;
                
                // Populate personal information
                document.getElementById('viewDriverName').textContent = driver.first_name + ' ' + driver.last_name;
                document.getElementById('viewDriverEmail').textContent = driver.email || 'N/A';
                document.getElementById('viewDriverPhone').textContent = driver.phone || 'N/A';
                document.getElementById('viewDriverDOB').textContent = driver.date_of_birth ? new Date(driver.date_of_birth).toLocaleDateString() : 'N/A';
                
                // Populate driver information
                document.getElementById('viewDriverCDL').textContent = driver.cdl_number || 'N/A';
                document.getElementById('viewDriverCDLState').textContent = driver.cdl_state || 'N/A';
                document.getElementById('viewDriverCDLClass').textContent = driver.cdl_class || 'N/A';
                document.getElementById('viewDriverAppNumber').textContent = driver.application_number || 'N/A';
                
                // Populate renewal information
                document.getElementById('viewLicenseExpiry').textContent = driver.cdl_expiry ? new Date(driver.cdl_expiry).toLocaleDateString() : 'N/A';
                document.getElementById('viewMedicalExpiry').textContent = driver.medical_expiry ? new Date(driver.medical_expiry).toLocaleDateString() : 'N/A';
                document.getElementById('viewRegistrationExpiry').textContent = driver.registration_expiry ? new Date(driver.registration_expiry).toLocaleDateString() : 'N/A';
                document.getElementById('viewCertificationExpiry').textContent = driver.certification_expiry ? new Date(driver.certification_expiry).toLocaleDateString() : 'N/A';
                
                // Update registration and certification types
                document.getElementById('viewRegistrationType').textContent = driver.registration_type || 'Registration';
                document.getElementById('viewCertificationType').textContent = driver.certification_type || 'Certification';
                
                // Show notes
                document.getElementById('viewRenewalNotes').textContent = driver.renewal_notes || '';
                
                // Update status badges
                updateViewStatusBadges(driver);
                
                // Show the modal
                const modal = new bootstrap.Modal(document.getElementById('viewDriverModal'));
                modal.show();
            } else {
                alert('Error loading driver information: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading driver information');
        });
    }
    
    // Function to update status badges in view modal
    function updateViewStatusBadges(driver) {
        const statuses = [
            { element: 'viewLicenseStatus', date: driver.cdl_expiry },
            { element: 'viewMedicalStatus', date: driver.medical_expiry },
            { element: 'viewRegistrationStatus', date: driver.registration_expiry },
            { element: 'viewCertificationStatus', date: driver.certification_expiry }
        ];
        
        statuses.forEach(status => {
            const element = document.getElementById(status.element);
            if (element) {
                if (!status.date) {
                    element.innerHTML = '<span class="badge bg-secondary">Not Set</span>';
                } else {
                    const days = daysUntil(status.date);
                    if (days < 0) {
                        element.innerHTML = '<span class="badge bg-danger">Expired</span>';
                    } else if (days <= 30) {
                        element.innerHTML = '<span class="badge bg-warning text-dark">Expiring</span>';
                    } else {
                        element.innerHTML = '<span class="badge bg-success">OK</span>';
                    }
                }
            }
        });
    }
    
    // Function to save renewal status
    function saveRenewalStatus() {
        const formData = new FormData(document.getElementById('updateStatusForm'));
        const driverName = formData.get('driver_name');
        const registrationType = formData.get('registration_type');
        const registrationExpiry = formData.get('registration_expiry');
        const certificationType = formData.get('certification_type');
        const certificationExpiry = formData.get('certification_expiry');
        const notes = formData.get('notes');
        
        // Save to database
        fetch('api/update_renewal_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                driver_name: driverName,
                registration_type: registrationType,
                registration_expiry: registrationExpiry,
                certification_type: certificationType,
                certification_expiry: certificationExpiry,
                notes: notes
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the table row with new data
                const rows = document.querySelectorAll('#renewalsTable tbody tr');
                rows.forEach(row => {
                    const nameCell = row.querySelector('td:first-child');
                    if (nameCell && nameCell.textContent.trim() === driverName) {
                        // Update data attributes
                        row.setAttribute('data-registration', registrationExpiry || '');
                        row.setAttribute('data-certification', certificationExpiry || '');
                        
                        // Update table cells
                        const registrationCell = row.querySelector('td:nth-child(4) .expiry-date');
                        const certificationCell = row.querySelector('td:nth-child(5) .expiry-date');
                        
                        if (registrationCell) {
                            registrationCell.textContent = registrationExpiry || '';
                        }
                        if (certificationCell) {
                            certificationCell.textContent = certificationExpiry || '';
                        }
                        
                        // Update status badges
                        updateStatusBadges();
                        
                        // Show success message
                        alert('Renewal status updated successfully for ' + driverName);
                        
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('updateStatusModal'));
                        modal.hide();
                        return;
                    }
                });
            } else {
                alert('Error updating renewal status: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating renewal status');
        });
    }
    
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 