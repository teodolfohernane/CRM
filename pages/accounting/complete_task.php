<?php include 'includes/header.php'; ?>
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

$name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : '';
require_once '../../config/db_connect.php';

$current_user_id = $_SESSION['admin_id'] ?? $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id, name FROM tbluser ORDER BY name");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$search_query = $_GET['search'] ?? '';

$where_conditions = [];
$params = [];

if (!empty($search_query)) {
    $where_conditions[] = "(ct.task_name LIKE ? OR ct.project_name LIKE ? OR ct.subtask_name LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

try {
    // Check if completed_tasks table exists, if not create it
    $check_table = $conn->query("SHOW TABLES LIKE 'completed_tasks'");
    if ($check_table->rowCount() == 0) {
        // Create the table if it doesn't exist
        $create_table = "
            CREATE TABLE completed_tasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                original_task_id INT,
                project_name VARCHAR(255) NOT NULL,
                task_name VARCHAR(255) NOT NULL,
                subtask_name VARCHAR(255),
                assigned_users JSON,
                start_date DATE,
                end_date DATE,
                created_by INT,
                created_by_name VARCHAR(255),
                created_at DATETIME,
                completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                completion_notes TEXT,
                INDEX (original_task_id),
                INDEX (completed_at),
                INDEX (project_name)
            )
        ";
        $conn->exec($create_table);
    }
    
    // Get total count from completed_tasks table
    $count_stmt = $conn->query("SELECT COUNT(*) as total FROM completed_tasks");
    $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
    $total_completed = $count_result['total'] ?? 0;
    
    // Main query to get completed tasks
    $main_query = "
        SELECT ct.*, 
               CASE 
                   WHEN ct.created_by IN (SELECT id FROM tbladmin) THEN (SELECT name FROM tbladmin WHERE id = ct.created_by)
                   WHEN ct.created_by IN (SELECT id FROM tbluser) THEN (SELECT name FROM tbluser WHERE id = ct.created_by)
                   ELSE ct.created_by_name
               END as creator_name,
               'Unknown' as completed_by_name
        FROM completed_tasks ct 
        $where_clause
        ORDER BY ct.completed_at DESC, ct.created_at DESC
    ";
    
    $stmt = $conn->prepare($main_query);
    $stmt->execute($params);
    $todo_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $completed_tasks = count($todo_items);
    $total_tasks = $total_completed;
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    $todo_items = [];
    $completed_tasks = 0;
    $total_tasks = 0;
}
?>

<div class="flex h-screen bg-gray-100">
    <!-- Sidebar is included via header.php -->
    
    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Navigation Bar -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="flex items-center justify-between px-6 py-4">
                <div class="flex items-center">
                    <button id="mobile-menu-button" class="lg:hidden mr-4 text-gray-600 hover:text-gray-900" onclick="toggleSidebar()">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <h1 class="text-2xl font-bold text-gray-900">Completed Tasks</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="to.do.list.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-gray-700 transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        <span>Back to Tasks</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100">
            <div class="container mx-auto px-6 py-8">
                <!-- Status Messages -->
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i><?php echo $_SESSION['error_message']; ?>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Page Header -->
                <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-lg p-6 mb-6 text-white">
                    <div class="flex justify-between items-center">
                        <div>
                            <h2 class="text-2xl font-bold mb-2">Completed Tasks</h2>
                            <p class="opacity-90">View and manage your completed projects and tasks</p>
                        </div>
                        <div class="text-right">
                            <div class="text-3xl font-bold"><?php echo $completed_tasks; ?></div>
                            <div class="text-sm opacity-75">Total Completed</div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow-md p-6 text-center hover:shadow-lg transition-shadow">
                        <div class="text-2xl font-bold text-green-600"><?php echo $completed_tasks; ?></div>
                        <div class="text-gray-600 text-sm">Completed Tasks</div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 text-center hover:shadow-lg transition-shadow">
                        <div class="text-2xl font-bold text-blue-600"><?php echo $completed_tasks > 0 ? date('M Y', strtotime($todo_items[0]['completed_at'] ?? 'now')) : 'N/A'; ?></div>
                        <div class="text-gray-600 text-sm">Latest Completion</div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 text-center hover:shadow-lg transition-shadow">
                        <div class="text-2xl font-bold text-purple-600"><?php echo $completed_tasks > 0 ? date('j', strtotime($todo_items[0]['completed_at'] ?? 'now')) : '0'; ?></div>
                        <div class="text-gray-600 text-sm">This Month</div>
                    </div>
                    <div class="bg-white rounded-lg shadow-md p-6 text-center hover:shadow-lg transition-shadow">
                        <div class="text-2xl font-bold text-orange-600"><?php echo $completed_tasks > 0 ? round(array_sum(array_map(function($item) { return strtotime($item['completed_at']) - strtotime($item['created_at']); }, $todo_items)) / (24 * 60 * 60 * $completed_tasks), 1) : '0'; ?></div>
                        <div class="text-gray-600 text-sm">Avg Days</div>
                    </div>
                </div>

                <!-- Search Filter -->
                <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                    <form method="GET" class="flex gap-4">
                        <div class="flex-1">
                            <input type="text" name="search" placeholder="Search completed tasks..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>"
                                   class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700 transition-colors">
                            <i class="fas fa-search mr-2"></i>Search
                        </button>
                    </form>
                </div>

                <!-- Tasks Table -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <?php if (empty($todo_items)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-check-circle text-6xl text-gray-300 mb-4"></i>
                            <h5 class="text-xl font-semibold text-gray-600 mb-2">No tasks found</h5>
                            <p class="text-gray-500">Complete some tasks to see them here</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Task</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Project</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned To</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Completed Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($todo_items as $item): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="font-medium text-gray-900"><?php echo htmlspecialchars($item['task_name']); ?></div>
                                                    <?php if (!empty($item['subtask_name'])): ?>
                                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($item['subtask_name']); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full"><?php echo htmlspecialchars($item['project_name']); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php if (!empty($item['assigned_users'])): ?>
                                                    <?php 
                                                    $assigned = json_decode($item['assigned_users'], true);
                                                    $assigned_names = [];
                                                    if ($assigned) {
                                                        foreach ($assigned as $user_id) {
                                                            foreach ($users as $user) {
                                                                if ($user['id'] == $user_id) {
                                                                    $assigned_names[] = $user['name'];
                                                                    break;
                                                                }
                                                            }
                                                        }
                                                    }
                                                    echo implode(', ', array_slice($assigned_names, 0, 2));
                                                    if (count($assigned_names) > 2) {
                                                        echo ' +' . (count($assigned_names) - 2);
                                                    }
                                                    ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">Unassigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <div class="flex items-center">
                                                    <i class="fas fa-calendar mr-2 text-gray-400"></i>
                                                    <?php echo date('M j, Y', strtotime($item['end_date'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-medium">
                                                <div class="flex items-center">
                                                    <i class="fas fa-check-circle mr-2"></i>
                                                    <?php echo date('M j, Y', strtotime($item['completed_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full font-medium">
                                                    Completed
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button type="button" class="text-blue-600 hover:text-blue-900" onclick="viewTask(<?php echo $item['id']; ?>)">
                                                    <i class="fas fa-eye mr-1"></i>View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Mobile Sidebar Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<!-- Task View Modal -->
<div id="taskViewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-2/3 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="bg-gradient-to-r from-green-500 to-green-600 text-white p-4 rounded-t-md flex justify-between items-center">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-2xl mr-3"></i>
                    <div>
                        <h3 class="text-lg font-medium">Task Details</h3>
                        <p class="text-sm opacity-75">View completed task information</p>
                    </div>
                </div>
                <button onclick="closeTaskModal()" class="text-white hover:text-gray-200">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="p-6" id="taskViewModalBody">
                <!-- Task details will be loaded here -->
            </div>
            
            <div class="flex justify-end p-4 border-t">
                <button onclick="closeTaskModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                    <i class="fas fa-times mr-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function viewTask(taskId) {
    // Show loading in modal
    document.getElementById('taskViewModalBody').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x text-green-500"></i><p class="mt-2">Loading task details...</p></div>';
    
    // Show modal
    document.getElementById('taskViewModal').classList.remove('hidden');
    
    // Fetch task details via AJAX
    fetch(`get_completed_task_details.php?id=${taskId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const task = data.task;
                document.getElementById('taskViewModalBody').innerHTML = `
                    <div class="space-y-6">
                        <!-- Task Header -->
                        <div class="border-b pb-4">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <h4 class="text-xl font-semibold text-gray-900 mb-2">
                                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                        ${task.task_name}
                                    </h4>
                                    ${task.subtask_name ? `
                                    <p class="text-gray-600">
                                        <i class="fas fa-list-ul mr-2"></i>${task.subtask_name}
                                    </p>
                                    ` : ''}
                                </div>
                                <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium">${task.project_name}</span>
                            </div>
                        </div>

                        <!-- Main Content Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Left Column -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h6 class="font-semibold text-gray-900 mb-4 flex items-center">
                                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>Task Information
                                </h6>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Created By</span>
                                        <span class="font-medium">${task.creator_name || 'Unknown'}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Completed By</span>
                                        <span class="font-medium">
                                            <i class="fas fa-user-check mr-1"></i>${task.completed_by_name || 'Unknown'}
                                        </span>
                                    </div>
                                    ${task.completion_notes ? `
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Completion Notes</span>
                                        <span class="font-medium">${task.completion_notes}</span>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h6 class="font-semibold text-gray-900 mb-4 flex items-center">
                                    <i class="fas fa-calendar-alt text-green-500 mr-2"></i>Timeline
                                </h6>
                                <div class="space-y-4">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-play text-white text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm text-gray-600">Start Date</div>
                                            <div class="font-medium">${task.start_date ? new Date(task.start_date).toLocaleDateString() : 'Not set'}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-clock text-white text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm text-gray-600">Due Date</div>
                                            <div class="font-medium">${task.end_date ? new Date(task.end_date).toLocaleDateString() : 'Not set'}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-plus text-white text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm text-gray-600">Created</div>
                                            <div class="font-medium">${new Date(task.created_at).toLocaleDateString()}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-check text-white text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm text-gray-600">Completed</div>
                                            <div class="font-medium text-green-600">${new Date(task.completed_at).toLocaleDateString()}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Assignment Section -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h6 class="font-semibold text-gray-900 mb-4 flex items-center">
                                <i class="fas fa-users text-blue-500 mr-2"></i>Team Assignment
                            </h6>
                            <div class="flex flex-wrap gap-2">
                                ${task.assigned_users_names && task.assigned_users_names !== 'Unassigned' ? 
                                    task.assigned_users_names.split(', ').map(user => 
                                        `<span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">${user}</span>`
                                    ).join('') : 
                                    '<span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">Unassigned</span>'
                                }
                            </div>
                        </div>
                    </div>
                `;
            } else {
                document.getElementById('taskViewModalBody').innerHTML = `
                    <div class="bg-red-50 border border-red-200 rounded-md p-4">
                        <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
                        Error loading task details: ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('taskViewModalBody').innerHTML = `
                <div class="bg-red-50 border border-red-200 rounded-md p-4">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
                    Error loading task details. Please try again.
                </div>
            `;
            console.error('Error:', error);
        });
}

function closeTaskModal() {
    document.getElementById('taskViewModal').classList.add('hidden');
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.id === 'taskViewModal') {
        closeTaskModal();
    }
});
</script>
