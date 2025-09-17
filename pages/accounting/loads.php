<?php
// Set session timeout to a longer duration (8 hours) - MUST be before session_start()
ini_set('session.gc_maxlifetime', 28800);
ini_set('session.cookie_lifetime', 28800);

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Extend session lifetime on each request
if (isset($_SESSION['admin_id'])) {
    $_SESSION['last_activity'] = time();
}

// Authentication check - must be before any output
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    // Clear any existing session data
    session_destroy();
    header("Location: ../sign-in.php");
    exit();
}

// Check for session timeout (8 hours)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 28800)) {
    session_destroy();
    header("Location: ../sign-in.php?timeout=1");
    exit();
}

require_once '../../config/db_connect.php';
$drivers = $conn->query("SELECT id, name FROM tbluser WHERE user_type = 'driver' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch unconfirmed loads (status = 'Pending')
$unconfirmed_stmt = $conn->prepare("SELECT l.*, u.name as driver_name FROM tblloads l LEFT JOIN tbluser u ON l.driver_id = u.id WHERE l.status = 'Pending' ORDER BY l.load_date DESC");
$unconfirmed_stmt->execute();
$unconfirmed_loads = $unconfirmed_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch confirmed loads (status = 'Confirmed'), join for confirmed_by name
$confirmed_stmt = $conn->prepare("
    SELECT l.*, u.name as driver_name, 
           COALESCE(a.name, acc.name) as confirmed_by_name
    FROM tblloads l
    LEFT JOIN tbluser u ON l.driver_id = u.id
    LEFT JOIN tbladmin a ON l.confirmed_by = a.id
    LEFT JOIN tbluser acc ON l.confirmed_by = acc.id
    WHERE l.status = 'Confirmed'
    ORDER BY l.load_date DESC
    LIMIT 5
");
$confirmed_stmt->execute();
$confirmed_loads = $confirmed_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include 'includes/header.php'; ?>
<?php include 'includes/quote_of_the_day.php'; ?>
<?php if (isset($_SESSION['load_message'])): ?>
    <div id="flash-message" class="mb-4 p-3 rounded bg-green-100 text-green-800 font-semibold">
        <?php echo htmlspecialchars($_SESSION['load_message']);
        unset($_SESSION['load_message']); ?>
    </div>
<?php endif; ?>

<!-- Loads Page Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold theme-text">Loads Management</h1>
    <p class="text-gray-600">Manage all your transportation loads efficiently.</p>
</div>

<!-- Add New Load Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Add New Load</h2>
    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" method="POST" action="process_load.php">
        <div>
            <label for="carrier" class="block text-sm font-medium text-gray-700">Carrier</label>
            <input type="text" id="carrier" name="carrier" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="company" class="block text-sm font-medium text-gray-700">Company</label>
            <input type="text" id="company" name="company" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="load_date" class="block text-sm font-medium text-gray-700">Date</label>
            <input type="date" id="load_date" name="load_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="load_number" class="block text-sm font-medium text-gray-700">Load #</label>
            <input type="text" id="load_number" name="load_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
        </div>
        <div>
            <label for="origin" class="block text-sm font-medium text-gray-700">Shipper (Origin)</label>
            <input type="text" id="origin" name="origin" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="destination" class="block text-sm font-medium text-gray-700">Receiver (Destination)</label>
            <input type="text" id="destination" name="destination" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="loaded_miles" class="block text-sm font-medium text-gray-700">Loaded Miles</label>
            <input type="text" step="0.01" id="loaded_miles" name="loaded_miles" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="deadhead_miles" class="block text-sm font-medium text-gray-700">Deadhead Miles</label>
            <input type="text" step="0.01" id="deadhead_miles" name="deadhead_miles" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="pickup_time" class="block text-sm font-medium text-gray-700">Pickup Time</label>
            <input type="text" id="pickup_time" name="pickup_time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="dropoff_time" class="block text-sm font-medium text-gray-700">Drop Off Time</label>
            <input type="text" id="dropoff_time" name="dropoff_time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="truck_number" class="block text-sm font-medium text-gray-700">Truck #</label>
            <input type="text" id="truck_number" name="truck_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="trailer_number" class="block text-sm font-medium text-gray-700">Trailer #</label>
            <input type="text" id="trailer_number" name="trailer_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="driver_id" class="block text-sm font-medium text-gray-700">Select a Driver</label>
            <select id="driver_id" name="driver_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text" required>
                <option value="">Select Driver</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="weight" class="block text-sm font-medium text-gray-700">Weight</label>
            <input type="number" step="0.01" id="weight" name="weight" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="rate_amount" class="block text-sm font-medium text-gray-700">Rate Amount</label>
            <input type="number" step="0.01" id="rate_amount" name="rate_amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="rate_per_mile" class="block text-sm font-medium text-gray-700">Rate Per Mile</label>
            <input type="number" step="0.01" id="rate_per_mile" name="rate_per_mile" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div>
            <label for="factoring_company" class="block text-sm font-medium text-gray-700">Factoring Company</label>
            <input type="text" id="factoring_company" name="factoring_company" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text">
        </div>
        <div class="md:col-span-2">
            <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm p-2 bg-gray-50 theme-text"></textarea>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                <i class="fas fa-save"></i>
                <span>Save Load</span>
            </button>
        </div>
    </form>
</div>

<!-- Unconfirmed Loads Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <h2 class="text-xl font-semibold theme-text mb-4">Payment Confirmation</h2>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Load #</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Origin</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Driver</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Rate Amount</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                    <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-40">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($unconfirmed_loads)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-gray-400">No unconfirmed loads found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($unconfirmed_loads as $load): ?>
                        <tr>
                            <td class="px-3 py-4 text-sm"><?php echo htmlspecialchars($load['load_number']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-32" title="<?php echo htmlspecialchars($load['origin']); ?>"><?php echo htmlspecialchars($load['origin']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($load['driver_name']); ?>"><?php echo htmlspecialchars($load['driver_name']); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($load['rate_amount'] ?? 0, 2); ?></td>
                            <td class="px-3 py-4 text-sm"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Unconfirmed</span></td>
                            <td class="px-3 py-4 text-sm text-center">
                                <div class="flex flex-wrap justify-center gap-1">
                                    <a href="view_load.php?id=<?php echo $load['id']; ?>" class="text-blue-600 hover:text-blue-900 text-xs px-2 py-1 rounded hover:bg-blue-50">View</a>
                                    <a href="edit_load.php?id=<?php echo $load['id']; ?>" class="text-yellow-600 hover:text-yellow-900 text-xs px-2 py-1 rounded hover:bg-yellow-50">Edit</a>
                                    <a href="confirm_load.php?id=<?php echo $load['id']; ?>" class="text-green-600 hover:text-green-900 text-xs px-2 py-1 rounded hover:bg-green-50">Confirm</a>
                                    <a href="delete_load.php?id=<?php echo $load['id']; ?>" class="text-red-600 hover:text-red-900 text-xs px-2 py-1 rounded hover:bg-red-50" onclick="return confirm('Are you sure you want to delete this load?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Confirmed Loads Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold theme-text">Confirmed Loads</h2>
        <a href="all_confirmed_loads.php" class="theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">View All Loads</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Load #</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Origin</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Destination</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Driver</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Rate Amount</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Status</th>
                    <th scope="col" class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Confirmed By</th>
                    <th scope="col" class="px-3 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 theme-text">
                <?php if (empty($confirmed_loads)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-gray-400">No confirmed loads found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($confirmed_loads as $load): ?>
                        <tr>
                            <td class="px-3 py-4 text-sm"><?php echo htmlspecialchars($load['load_number']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-28" title="<?php echo htmlspecialchars($load['origin']); ?>"><?php echo htmlspecialchars($load['origin']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-28" title="<?php echo htmlspecialchars($load['destination']); ?>"><?php echo htmlspecialchars($load['destination']); ?></td>
                            <td class="px-3 py-4 text-sm truncate max-w-20" title="<?php echo htmlspecialchars($load['driver_name']); ?>"><?php echo htmlspecialchars($load['driver_name']); ?></td>
                            <td class="px-3 py-4 text-sm font-medium">$<?php echo number_format($load['rate_amount'] ?? 0, 2); ?></td>
                            <td class="px-3 py-4 text-sm"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Confirmed</span></td>
                            <td class="px-3 py-4 text-sm truncate max-w-24" title="<?php echo htmlspecialchars($load['confirmed_by_name'] ?: 'N/A'); ?>"><?php echo htmlspecialchars($load['confirmed_by_name'] ?: 'N/A'); ?></td>
                            <td class="px-3 py-4 text-sm text-center">
                                <div class="flex flex-wrap justify-center gap-1">
                                    <a href="view_load.php?id=<?php echo $load['id']; ?>" class="text-blue-600 hover:text-blue-900 text-xs px-2 py-1 rounded hover:bg-blue-50">View</a>
                                    <button class="text-purple-600 hover:text-purple-900 process-load-btn text-xs px-2 py-1 rounded hover:bg-purple-50" data-id="<?php echo $load['id']; ?>">Process</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View Processed Loads Section -->
<div class="theme-card rounded-xl shadow-lg p-6 mb-8 text-center">
    <a href="processed_loads.php" class="theme-secondary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center justify-center space-x-2 mx-auto" style="max-width: 300px;">
        <i class="fas fa-history"></i>
        <span>View Processed Loads</span>
    </a>
</div>

<script>
    // Session keep-alive functionality
    let sessionCheckInterval;
    let lastActivity = Date.now();

    // Update last activity on user interaction
    function updateActivity() {
        lastActivity = Date.now();
    }

    // Check session status every 5 minutes
    function checkSession() {
        fetch('check_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=check_session'
            })
            .then(response => response.json())
            .then(data => {
                if (!data.valid) {
                    // Session expired, redirect to login
                    alert('Your session has expired. Please log in again.');
                    window.location.href = '../sign-in.php';
                } else if (data.warning) {
                    // Show session warning
                    showSessionWarning(data.timeLeft);
                }
            })
            .catch(error => {
                console.log('Session check failed:', error);
            });
    }

    // Show session warning
    function showSessionWarning(minutesLeft) {
        if (!document.getElementById('sessionWarning')) {
            const warning = document.createElement('div');
            warning.id = 'sessionWarning';
            warning.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 12px;
                box-shadow: 0 8px 32px rgba(255, 107, 107, 0.25);
                z-index: 9999;
                max-width: 350px;
                animation: slideInRight 0.5s ease-out;
            `;
            warning.innerHTML = `
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="font-size: 1.5rem;"><i class="fas fa-clock"></i></div>
                    <div style="flex: 1;">
                        <div style="font-weight: bold; margin-bottom: 4px;">Session Warning</div>
                        <div style="font-size: 0.9rem;">Your session will expire in ${minutesLeft} minutes. Click to extend.</div>
                    </div>
                    <button onclick="extendSession()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 8px 12px; border-radius: 6px; cursor: pointer;">Extend</button>
                    <button onclick="dismissWarning()" style="background: none; border: none; color: white; font-size: 1.2rem; cursor: pointer; padding: 0;">&times;</button>
                </div>
            `;
            document.body.appendChild(warning);
        }
    }

    // Extend session
    function extendSession() {
        fetch('check_session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=extend_session'
            })
            .then(response => response.json())
            .then(data => {
                if (data.valid) {
                    dismissWarning();
                    alert('Session extended successfully!');
                }
            })
            .catch(error => {
                console.log('Session extension failed:', error);
            });
    }

    // Dismiss warning
    function dismissWarning() {
        const warning = document.getElementById('sessionWarning');
        if (warning) {
            warning.style.animation = 'slideOutRight 0.5s ease-in forwards';
            setTimeout(() => warning.remove(), 500);
        }
    }

    // Initialize session monitoring
    document.addEventListener('DOMContentLoaded', function() {
        // Set up activity listeners
        ['click', 'keypress', 'scroll', 'mousemove'].forEach(event => {
            document.addEventListener(event, updateActivity, true);
        });

        // Check session every 5 minutes
        sessionCheckInterval = setInterval(checkSession, 300000);

        // Check session immediately on page load
        checkSession();

        // Add form submission validation
        const loadForm = document.querySelector('form[action="process_load.php"]');
        if (loadForm) {
            loadForm.addEventListener('submit', function(e) {
                // Check session before form submission
                fetch('check_session.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'action=check_session'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.valid) {
                            e.preventDefault();
                            alert('Your session has expired. Please log in again.');
                            window.location.href = '../sign-in.php';
                            return false;
                        }
                        // Session is valid, allow form submission
                        return true;
                    })
                    .catch(error => {
                        console.log('Session check failed:', error);
                        // Allow form submission if session check fails
                        return true;
                    });
            });
        }

        // Add AJAX handler for Process button
        document.querySelectorAll('.process-load-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (confirm('Are you sure you want to process this load?')) {
                    var id = this.getAttribute('data-id');
                    fetch('process_load.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: 'action=process&id=' + encodeURIComponent(id)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(() => alert('An error occurred while processing the load.'));
                }
            });
        });
    });

    // Clean up interval when page unloads
    window.addEventListener('beforeunload', function() {
        if (sessionCheckInterval) {
            clearInterval(sessionCheckInterval);
        }
    });

    // Optionally fade out the flash message after a few seconds
    setTimeout(function() {
        var msg = document.getElementById('flash-message');
        if (msg) msg.style.display = 'none';
    }, 3500);
</script>

<?php include 'includes/footer.php'; ?>