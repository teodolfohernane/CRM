<?php include 'includes/header.php'; ?>

<!-- Project Management Header -->
<div class="mb-8">
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold theme-text">Project Management</h1>
            <p class="text-gray-600">Manage projects, tasks, and team collaboration efficiently.</p>
        </div>
        <button class="theme-primary-bg text-white px-6 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
            <i class="fas fa-plus"></i>
            <span>Create New Project</span>
        </button>
    </div>
</div>

<!-- Main Grid Layout -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column - Projects and To-Dos -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Active Projects Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold theme-text">Active Projects</h2>
                <div class="flex space-x-2">
                    <button class="theme-secondary-bg text-white px-4 py-1 rounded-lg hover:opacity-90 transition-colors duration-200 text-sm">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <button class="theme-secondary-bg text-white px-4 py-1 rounded-lg hover:opacity-90 transition-colors duration-200 text-sm">
                        <i class="fas fa-sort"></i> Sort
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Project Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 theme-text">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">Website Redesign</td>
                            <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span></td>
                            <td class="px-6 py-4 whitespace-nowrap">2024-04-15</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: 45%"></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button class="text-blue-600 hover:text-blue-900 mr-3"><i class="fas fa-edit"></i></button>
                                <button class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- To-Do List Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold theme-text">To-Do List</h2>
                <button class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Add Task</span>
                </button>
            </div>
            <div class="space-y-4">
                <!-- Task Item -->
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                    <div class="flex items-center space-x-4">
                        <input type="checkbox" class="w-4 h-4 text-blue-600 rounded focus:ring-blue-500">
                        <div>
                            <h3 class="font-medium theme-text">Design Homepage Layout</h3>
                            <p class="text-sm text-gray-600">Due: 2024-03-30</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button class="text-gray-600 hover:text-blue-600"><i class="fas fa-comment"></i></button>
                        <button class="text-gray-600 hover:text-blue-600"><i class="fas fa-paperclip"></i></button>
                        <button class="text-gray-600 hover:text-blue-600"><i class="fas fa-ellipsis-v"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Message Board Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold theme-text">Message Board</h2>
                <button class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>New Post</span>
                </button>
            </div>
            <div class="space-y-4">
                <!-- Post Item -->
                <div class="p-4 bg-gray-50 rounded-lg">
                    <div class="flex items-center space-x-3 mb-2">
                        <img src="https://ui-avatars.com/api/?name=John+Doe" alt="User" class="w-8 h-8 rounded-full">
                        <div>
                            <h3 class="font-medium theme-text">John Doe</h3>
                            <p class="text-sm text-gray-600">2 hours ago</p>
                        </div>
                    </div>
                    <p class="text-gray-700 mb-3">Important update regarding the website redesign project timeline.</p>
                    <div class="flex items-center space-x-4 text-sm text-gray-600">
                        <button class="flex items-center space-x-1"><i class="far fa-comment"></i> <span>3 Comments</span></button>
                        <button class="flex items-center space-x-1"><i class="far fa-heart"></i> <span>5 Likes</span></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - Calendar, Files, and Personal Dashboard -->
    <div class="space-y-6">
        <!-- Calendar Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-semibold theme-text mb-4">Schedule</h2>
            <div class="bg-white rounded-lg p-4">
                <!-- Calendar Widget Placeholder -->
                <div class="aspect-w-16 aspect-h-9 bg-gray-100 rounded-lg flex items-center justify-center">
                    <p class="text-gray-500">Calendar Widget</p>
                </div>
                <div class="mt-4 space-y-2">
                    <div class="flex items-center space-x-2 text-sm">
                        <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                        <span>Meetings</span>
                    </div>
                    <div class="flex items-center space-x-2 text-sm">
                        <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        <span>Deadlines</span>
                    </div>
                    <div class="flex items-center space-x-2 text-sm">
                        <div class="w-3 h-3 rounded-full bg-purple-500"></div>
                        <span>Milestones</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Files Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold theme-text">Files & Documents</h2>
                <button class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center space-x-2">
                    <i class="fas fa-upload"></i>
                    <span>Upload</span>
                </button>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-file-pdf text-red-500 text-xl"></i>
                        <span class="theme-text">Project_Proposal.pdf</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button class="text-gray-600 hover:text-blue-600"><i class="fas fa-download"></i></button>
                        <button class="text-gray-600 hover:text-blue-600"><i class="fas fa-edit"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Stuff Dashboard -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-semibold theme-text mb-4">My Dashboard</h2>
            <div class="space-y-4">
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-medium theme-text mb-2">Assigned Tasks</h3>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-sm">Website Redesign</span>
                            <span class="text-sm text-red-600">Due Today</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm">Content Update</span>
                            <span class="text-sm text-yellow-600">Due in 2 days</span>
                        </div>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-medium theme-text mb-2">Recent Activity</h3>
                    <div class="space-y-2 text-sm">
                        <p>Updated project timeline</p>
                        <p>Commented on "Design Review"</p>
                        <p>Uploaded new assets</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reports Section -->
        <div class="theme-card rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-semibold theme-text mb-4">Reports</h2>
            <div class="space-y-4">
                <div class="p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-medium theme-text mb-2">Task Overview</h3>
                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-sm">Overdue Tasks</span>
                            <span class="text-sm text-red-600">3</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm">Completed Tasks</span>
                            <span class="text-sm text-green-600">12</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm">In Progress</span>
                            <span class="text-sm text-blue-600">8</span>
                        </div>
                    </div>
                </div>
                <button class="w-full theme-secondary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200 flex items-center justify-center space-x-2">
                    <i class="fas fa-chart-bar"></i>
                    <span>View Detailed Reports</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Automatic Check-ins Modal (Hidden by default) -->
<div id="checkInModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Daily Check-in</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-500">How's your progress on current tasks?</p>
                <textarea class="mt-3 w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" rows="3"></textarea>
            </div>
            <div class="items-center px-4 py-3">
                <button class="theme-primary-bg text-white px-4 py-2 rounded-lg hover:opacity-90 transition-colors duration-200">
                    Submit Update
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Add JavaScript for interactive features -->
<script>
// Toggle check-in modal
function toggleCheckInModal() {
    const modal = document.getElementById('checkInModal');
    modal.classList.toggle('hidden');
}

// Add event listeners for task checkboxes
document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        // Add your task completion logic here
    });
});

// Initialize any calendar widgets or other interactive components
document.addEventListener('DOMContentLoaded', function() {
    // Add your initialization code here
});
</script> 