<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

require_once '../../config/db_connect.php';

// Summary card variables
try {
    $total_drivers = $conn->query("SELECT COUNT(*) FROM driver_profile")->fetchColumn();
    $active_drivers = $conn->query("SELECT COUNT(*) FROM driver_profile WHERE status = 'Active'")->fetchColumn();
    $inactive_drivers = $conn->query("SELECT COUNT(*) FROM driver_profile WHERE status = 'Inactive'")->fetchColumn();
    $expiring_soon = $conn->query("SELECT COUNT(*) FROM driver_profile WHERE license_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
} catch (Exception $e) {
    $total_drivers = $active_drivers = $inactive_drivers = $expiring_soon = 0;
}

include 'includes/header.php'; 
include 'includes/quote_of_the_day.php';
?>


<!-- Driver's Profile Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Driver's Profile Management</h1>
            <p class="text-gray-600">Manage driver profiles, requirements, and documentation.</p>
        </div>
        <button onclick="toggleNewDriverModal()" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-user-plus"></i>
            <span>Add New Driver</span>
        </button>
    </div>
</div>

<!-- Success/Error Message -->
<div id="driverSuccessMessage" style="display:none;background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:20px;"></div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold theme-text mb-1"><?= $total_drivers ?></div>
        <div class="text-gray-500">Total Drivers</div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold text-green-700 mb-1"><?= $active_drivers ?></div>
        <div class="text-gray-500">Active Drivers</div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold text-red-700 mb-1"><?= $inactive_drivers ?></div>
        <div class="text-gray-500">Inactive Drivers</div>
    </div>
    <div class="theme-card rounded-xl shadow-lg p-6 flex flex-col items-center">
        <div class="text-2xl font-bold text-yellow-700 mb-1"><?= $expiring_soon ?></div>
        <div class="text-gray-500">Expiring Licenses (30d)</div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column - Driver List and Quick Actions -->
    <div class="lg:col-span-1 space-y-6">
        <!-- Driver Search and Filter -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <div class="mb-4">
                <input type="text" id="driverSearchInput" placeholder="Search drivers..." class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="space-y-2">
                <div class="relative">
                    <button id="filterStatusBtn" class="w-full text-left px-4 py-2 rounded-lg hover:bg-gray-100 flex items-center space-x-2" onclick="toggleStatusDropdown(event)">
                        <i class="fas fa-filter text-gray-500"></i>
                        <span id="filterStatusLabel">Filter by Status</span>
                        <i class="fas fa-chevron-down ml-auto"></i>
                    </button>
                    <div id="statusDropdown" class="hidden absolute left-0 mt-2 w-full bg-white border border-gray-200 rounded-lg shadow-lg z-10">
                        <button class="w-full text-left px-4 py-2 hover:bg-gray-100" onclick="setStatusFilter('All')">All</button>
                        <button class="w-full text-left px-4 py-2 hover:bg-gray-100" onclick="setStatusFilter('Active')">Active</button>
                        <button class="w-full text-left px-4 py-2 hover:bg-gray-100" onclick="setStatusFilter('Inactive')">Inactive</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Drivers List -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-semibold theme-text mb-4">Active Drivers</h2>
            <div class="space-y-4" id="driverList">
                <?php
                $activeDrivers = $conn->query("SELECT * FROM driver_profile WHERE status = 'Active' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($activeDrivers as $driver): ?>
                    <div class="p-4 bg-gray-50 rounded-lg cursor-pointer hover:bg-gray-100 transition-colors duration-200 flex items-center space-x-3 driver-item" data-status="<?= htmlspecialchars($driver['status']) ?>">
                        <div class="flex-shrink-0 h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-user text-blue-600 text-lg"></i>
                        </div>
                        <div>
                            <h3 class="font-medium theme-text mb-1"><?= htmlspecialchars($driver['full_name']) ?></h3>
                            <p class="text-sm text-gray-600 mb-1">ID: DRV-<?= str_pad($driver['id'], 3, '0', STR_PAD_LEFT) ?></p>
                            <span class="text-xs px-2 py-1 rounded-full bg-green-100 text-green-800">Active</span>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($activeDrivers)): ?>
                    <div class="text-gray-500">No active drivers found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column - Driver Details -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Driver Profile Section -->
        <h2 class="text-xl font-semibold theme-text mb-4">Driver Profiles</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="driverProfiles">
            <?php
            // Fetch all drivers from driver_profile
            $drivers = $conn->query("SELECT * FROM driver_profile ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            if ($drivers):
                foreach ($drivers as $driver): ?>
                    <div class="theme-card rounded-2xl shadow-lg p-6 flex flex-col justify-between bg-white border border-gray-200 hover:shadow-2xl transition-shadow duration-200 driver-profile-card" data-status="<?= htmlspecialchars($driver['status']) ?>">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center mr-4">
                                <i class="fas fa-id-card text-blue-600 text-2xl"></i>
                            </div>
                            <div>
                                <div class="text-xl font-bold theme-text mb-1"><?= htmlspecialchars($driver['full_name']) ?></div>
                                <div class="text-xs text-gray-500">Status: <span class="font-semibold <?= $driver['status'] === 'Active' ? 'text-green-600' : 'text-red-600' ?>"><?= htmlspecialchars($driver['status']) ?></span></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="font-semibold text-gray-700 mb-1 flex items-center"><i class="fas fa-birthday-cake mr-2"></i> Date of Birth:</div>
                            <div class="ml-6 text-gray-800 mb-2"><?= htmlspecialchars($driver['date_of_birth']) ?></div>
                            <div class="font-semibold text-gray-700 mb-1 flex items-center"><i class="fas fa-phone-alt mr-2"></i> Phone:</div>
                            <div class="ml-6 text-gray-800 mb-2"><?= htmlspecialchars($driver['phone']) ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="font-semibold text-gray-700 mb-1 flex items-center"><i class="fas fa-id-badge mr-2"></i> License Info:</div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Number:</span> <?= htmlspecialchars($driver['license_number']) ?></div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Class:</span> <?= htmlspecialchars($driver['license_class']) ?> | <span class="font-semibold">State:</span> <?= htmlspecialchars($driver['license_state']) ?></div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Expiration:</span> <?= htmlspecialchars($driver['license_expiration']) ?></div>
                        </div>
                        <div>
                            <div class="font-semibold text-gray-700 mb-1 flex items-center"><i class="fas fa-map-marker-alt mr-2"></i> Address:</div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Address 1:</span> <?= htmlspecialchars($driver['address1']) ?></div>
                            <?php if (!empty($driver['address2'])): ?>
                                <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Address 2:</span> <?= htmlspecialchars($driver['address2']) ?></div>
                            <?php endif; ?>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">City:</span> <?= htmlspecialchars($driver['city']) ?></div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">State:</span> <?= htmlspecialchars($driver['state']) ?></div>
                            <div class="ml-6 text-gray-800 mb-1"><span class="font-semibold">Zipcode:</span> <?= htmlspecialchars($driver['zipcode']) ?></div>
                        </div>
                        <div class="flex justify-end mt-4 space-x-2">
                            <button class="edit-driver-btn px-3 py-1 rounded bg-yellow-100 text-yellow-800 hover:bg-yellow-200" data-id="<?= $driver['id'] ?>" title="Edit">
                                <i class="fas fa-pencil-alt"></i>
                            </button>
                            <button class="delete-driver-btn px-3 py-1 rounded bg-red-100 text-red-800 hover:bg-red-200" data-id="<?= $driver['id'] ?>" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach;
            else: ?>
                <div class="text-gray-500">No driver profiles found.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- New Driver Modal -->
<div id="newDriverModal" class="hidden fixed inset-0 z-50 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-[600px] shadow-lg rounded-md bg-white z-60">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Add New Driver</h3>
            <form class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="full_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">License Class</label>
                    <input type="text" name="license_class" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">License State</label>
                    <input type="text" name="license_state" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">License Number</label>
                    <input type="text" name="license_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">License Expiration</label>
                    <input type="date" name="license_expiration" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Address 1</label>
                    <input type="text" name="address1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Address 2</label>
                    <input type="text" name="address2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">City</label>
                    <input type="text" name="city" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">State</label>
                    <input type="text" name="state" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Zipcode</label>
                    <input type="text" name="zipcode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Phone</label>
                    <input type="tel" name="phone" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="toggleNewDriverModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200">
                        Cancel
                    </button>
                    <button type="submit" class="theme-primary-bg text-white px-4 py-2 rounded-md hover:opacity-90">
                        Save Driver
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- JavaScript for interactive features -->
<script>
    function toggleNewDriverModal() {
        const modal = document.getElementById('newDriverModal');
        modal.classList.toggle('hidden');
    }

    // Delete driver
    function handleDeleteDriver() {
        document.querySelectorAll('.delete-driver-btn').forEach(btn => {
            btn.onclick = function() {
                const id = this.getAttribute('data-id');
                if (confirm('Are you sure you want to delete this driver?')) {
                    fetch('../../ajax/delete_driver_profile.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: 'id=' + encodeURIComponent(id)
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                this.closest('.theme-card').remove();
                            } else {
                                alert('Error: ' + (data.error || 'Could not delete driver.'));
                            }
                        })
                        .catch(() => alert('A network error occurred while deleting the driver.'));
                }
            };
        });
    }

    // Edit driver modal logic
    let editDriverId = null;

    function openEditDriverModal(driver) {
        const modal = document.getElementById('newDriverModal');
        modal.classList.remove('hidden');
        editDriverId = driver.id;
        // Fill form fields
        for (const key in driver) {
            const input = modal.querySelector(`[name="${key}"]`);
            if (input) input.value = driver[key];
        }
    }

    function handleEditDriver() {
        document.querySelectorAll('.edit-driver-btn').forEach(btn => {
            btn.onclick = function() {
                const id = this.getAttribute('data-id');
                // Fetch driver data (from DOM or via AJAX)
                fetch('../../ajax/get_driver_profile.php?id=' + encodeURIComponent(id))
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.driver) {
                            openEditDriverModal(data.driver);
                        } else {
                            alert('Error: ' + (data.error || 'Could not fetch driver info.'));
                        }
                    })
                    .catch(() => alert('A network error occurred while fetching driver info.'));
            };
        });
    }

    // On modal submit, if editDriverId is set, do update instead of add
    const newDriverForm = document.querySelector('#newDriverModal form');
    if (newDriverForm) {
        newDriverForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(newDriverForm);
            let url = '../../ajax/add_driver_profile.php';
            if (editDriverId) {
                formData.append('id', editDriverId);
                url = '../../ajax/edit_driver_profile.php';
            }
            fetch(url, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    console.log('Driver save response:', data);
                    if (data.success) {
                        toggleNewDriverModal();
                        const msg = document.getElementById('driverSuccessMessage');
                        msg.textContent = editDriverId ? 'Driver updated successfully!' : 'Driver added successfully!';
                        msg.style.display = 'block';
                        setTimeout(() => {
                            msg.style.display = 'none';
                            window.location.reload();
                        }, 2000);
                    } else {
                        alert('Error: ' + (data.error || 'Could not save driver.'));
                    }
                })
                .catch(() => {
                    alert('A network error occurred while saving the driver.');
                });
            editDriverId = null;
        });
    }

    function toggleStatusDropdown(e) {
        e.preventDefault();
        document.getElementById('statusDropdown').classList.toggle('hidden');
    }

    let currentStatusFilter = 'All';

    function setStatusFilter(status) {
        currentStatusFilter = status;
        document.getElementById('statusDropdown').classList.add('hidden');
        document.getElementById('filterStatusLabel').textContent = status === 'All' ? 'Filter by Status' : status + ' Drivers';
        filterDrivers();
    }

    function filterDrivers() {
        const search = document.getElementById('driverSearchInput').value.trim().toLowerCase();
        // Left driver list
        const items = document.querySelectorAll('.driver-item');
        let anyVisible = false;
        items.forEach(item => {
            const name = item.querySelector('h3').textContent.toLowerCase();
            const id = item.querySelector('p').textContent.toLowerCase();
            const status = item.getAttribute('data-status');
            const matchesStatus = (currentStatusFilter === 'All' || status === currentStatusFilter);
            const matchesSearch = (name.includes(search) || id.includes(search));
            if (matchesStatus && matchesSearch) {
                item.style.display = '';
                anyVisible = true;
            } else {
                item.style.display = 'none';
            }
        });
        // Show/hide 'No drivers found' message
        const noDriversMsg = document.querySelector('#driverList .text-gray-500');
        if (noDriversMsg) {
            noDriversMsg.style.display = anyVisible ? 'none' : '';
        }
        // Right driver profiles
        const profileCards = document.querySelectorAll('.driver-profile-card');
        let anyProfileVisible = false;
        profileCards.forEach(card => {
            const name = card.querySelector('.theme-text').textContent.toLowerCase();
            const id = card.querySelector('.text-gray-500').textContent.toLowerCase();
            const status = card.getAttribute('data-status');
            const matchesStatus = (currentStatusFilter === 'All' || status === currentStatusFilter);
            const matchesSearch = (name.includes(search) || id.includes(search));
            if (matchesStatus && matchesSearch) {
                card.style.display = '';
                anyProfileVisible = true;
            } else {
                card.style.display = 'none';
            }
        });
        // Show/hide 'No driver profiles found' message
        const noProfilesMsg = document.querySelector('#driverProfiles .text-gray-500');
        if (noProfilesMsg) {
            noProfilesMsg.style.display = anyProfileVisible ? 'none' : '';
        }
    }

    document.getElementById('driverSearchInput').addEventListener('input', filterDrivers);

    document.addEventListener('click', function(e) {
        if (!document.getElementById('filterStatusBtn').contains(e.target) && !document.getElementById('statusDropdown').contains(e.target)) {
            document.getElementById('statusDropdown').classList.add('hidden');
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        handleDeleteDriver();
        handleEditDriver();
    });
</script>