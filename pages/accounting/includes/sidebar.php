<?php
$current_page = basename($_SERVER['PHP_SELF']);
require_once __DIR__ . '/../../../config/db_connect.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user_id = $_SESSION['user_id'] ?? null;
$sidebar_profile_img = '../../media/assetlogo.jpg';
$sidebar_bg_img = '../../media/assetlogo-removebg-preview.png'; // Use assetlogo-removebg-preview.png in media as default
$user_name = 'Accounting User';
$user_email = 'accounting@company.com';

$pending_loan_count = 0;
try {
    $pending_stmt = $conn->prepare("SELECT COUNT(*) as count FROM tblloan_requests WHERE status != 'rejected' AND status != 'approved'");
    $pending_stmt->execute();
    $pending_result = $pending_stmt->fetch(PDO::FETCH_ASSOC);
    $pending_loan_count = intval($pending_result['count']);
} catch (PDOException $e) {
   
}

if ($user_id) {
    $stmt = $conn->prepare('SELECT name, email, user_type, sidebar_profile_img, sidebar_bg_img FROM tbluser WHERE id = ?');
    $stmt->execute([$user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $user_name = $row['name'] . ' - accounting';
        $user_email = $row['email'];
        if (!empty($row['sidebar_profile_img'])) {
            $sidebar_profile_img = '../../' . $row['sidebar_profile_img'];
        }
        if (!empty($row['sidebar_bg_img'])) {
            $sidebar_bg_img = '../../' . $row['sidebar_bg_img'];
        }
    }
}
?>
<div class="fixed left-0 top-0 h-screen w-64 bg-gradient-to-b from-gray-900 to-gray-800 text-white shadow-lg transition-all duration-300 z-50 flex flex-col overflow-hidden">
    <!-- Navigation Menu - Scrollable -->
    <nav class="flex-1 flex flex-col min-h-0">
        <div class="relative w-full h-32 bg-gray-700 flex-shrink-0 mb-4"> <!-- h-32 for bigger background -->
            <img id="sidebar-bg-img" src="<?php echo htmlspecialchars($sidebar_bg_img); ?>" alt="Profile Cover" class="absolute inset-0 w-full h-full object-cover rounded-t-xl">
            <button id="open-edit-modal-bg" class="absolute top-2 right-2 bg-black bg-opacity-50 rounded-full p-1 cursor-pointer hover:bg-opacity-80" title="Edit images" type="button">
                <i class="fas fa-camera text-white text-xs"></i>
            </button>
            <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-2.5rem] w-20 h-20 rounded-full border-4 border-white bg-white overflow-hidden shadow-lg"> <!-- w-20 h-20 for bigger profile -->
                <img id="sidebar-profile-img" src="<?php echo htmlspecialchars($sidebar_profile_img); ?>" alt="Profile Picture" class="w-full h-full object-cover">
                <!-- Removed profile edit icon/button -->
            </div>
        </div>
        <div class="pt-12 pb-1 flex flex-col items-center mb-1"> <!-- pt-12 for spacing after bigger profile -->
            <h2 class="text-base font-bold text-white leading-tight"><?php echo htmlspecialchars($user_name); ?></h2>
            <p class="text-xs text-gray-300 leading-tight"><?php echo htmlspecialchars($user_email); ?></p>
            <button id="open-account-settings" class="mt-2 text-gray-400 hover:text-white focus:outline-none" title="Edit Account Information">
                <i class="fas fa-cog fa-lg"></i>
            </button>
        </div>
        <div class="px-2 py-2 space-y-1 overflow-y-auto flex-1 sidebar-scroll">
            <?php
            $menu_items = [
                'dashboard.php' => ['Dashboard', 'fas fa-chart-line'],
                'loads.php' => ['Loads', 'fas fa-truck-loading'],
                'payroll.php' => ['Payroll', 'fas fa-money-check-alt'],
                'dept-payroll.php' => ['Dept Payroll', 'fas fa-users-cog'], // NEW TAB
                'loans.php' => ['Loan Management', 'fas fa-hand-holding-usd'],
                'loan_requests.php' => ['Loan Request', 'fas fa-hand-holding-usd'],
                'file_manager_section' => ['FILE_MANAGER_PLACEHOLDER', 'fas fa-folder'], // Special placeholder
                'tolls.php' => ['Tolls and Violations', 'fas fa-road'],
                'truck-rentals.php' => ['Truck Rentals', 'fas fa-truck'],
                'lease-purchase.php' => ['Lease and Purchase', 'fas fa-file-contract'],
                'lampugnano.php' => ['Lampugnano Payment Tracker', 'fas fa-map-marker-alt'],
                'fuel.php' => ['Fuel Management', 'fas fa-gas-pump'],
                'ifta.php' => ['IFTA', 'fas fa-file-invoice-dollar'],

                'drivers.php' => ['Driver\'s Profile', 'fas fa-user-tie'],
                'notes.php' => ['Notes and Reminders', 'fas fa-sticky-note'],
                'messages.php' => ['Messages', 'fas fa-envelope'],
                'dispatch.php' => ['Dispatch and Authority', 'fas fa-tasks'],
                'to.do.list.php' => ['To Do List', 'fas fa-list-check'],
                'complete_task.php' => ['Complete Task', 'fas fa-check-circle'],
                'schedule.php' => ['Schedule', 'fas fa-calendar-alt'],
                'expenses.php' => ['Expenses', 'fas fa-receipt'],
                'driver_expense.php' => ['Driver Expense', 'fas fa-user-tie'],
                'announcement.php' => ['Announcement', 'fas fa-bullhorn'],
                'hall_of_fame.php' => ['Hall of Fame', 'fas fa-award'],
                'insurance.php' => ['Insurance Profile', 'fas fa-shield-alt'],
                'feedback.php' => ['Feedback Center', 'fas fa-comment-dots'],


            ];

            // File Manager Section - Always visible and positioned after Loan Request
            $file_manager_active = in_array($current_page, ['file_manager.view.php', 'retrieval.view.php', 'folder.view.php']);
            $file_manager_expanded = $file_manager_active ? 'block' : 'none';
            $file_manager_arrow = $file_manager_active ? '▲' : '▼';
            

            
            foreach ($menu_items as $page => $item) {
                // Handle File Manager placeholder
                if ($page === 'file_manager_section') {
                    echo '<div class="mt-2">';
                    echo '<button onclick="toggleFileManager()" class="flex items-center justify-between w-full px-3 py-2 text-gray-300 rounded-lg transition-colors duration-200 hover:bg-gray-700 hover:bg-opacity-50">
                        <div class="flex items-center">
                            <i class="fas fa-folder w-5 h-5 mr-2"></i>
                            <span class="text-xs font-medium">File Manager</span>
                        </div>
                        <span id="fileManagerArrow" class="text-blue-400 text-xs">' . $file_manager_arrow . '</span>
                    </button>';
                    echo '<div id="fileManagerSubmenu" class="ml-4 mt-1 space-y-1" style="display: ' . $file_manager_expanded . ';">';
                    
                    // Files submenu item
                    $files_active = ($current_page === 'file_manager.view.php') ? 'bg-blue-600 bg-opacity-20 border-l-4 border-blue-500' : 'hover:bg-gray-700 hover:bg-opacity-50';
                    echo '<a href="file_manager.view.php" class="flex items-center px-3 py-2 text-gray-300 rounded-lg transition-colors duration-200 ' . $files_active . '">
                        <i class="fas fa-folder-open w-4 h-4 mr-2"></i>
                        <span class="text-xs font-medium">Files</span>
                    </a>';
                    
                    // Retrieval submenu item
                    $retrieval_active = ($current_page === 'retrieval.view.php') ? 'bg-blue-600 bg-opacity-20 border-l-4 border-blue-500' : 'hover:bg-gray-700 hover:bg-opacity-50';
                    echo '<a href="retrieval.view.php" class="flex items-center px-3 py-2 text-gray-300 rounded-lg transition-colors duration-200 ' . $retrieval_active . '">
                        <i class="fas fa-download w-4 h-4 mr-2"></i>
                        <span class="text-xs font-medium">Retrieval</span>
                    </a>';
                    
                    echo '</div>';
                    echo '</div>';
                    continue; // Skip normal processing for this item
                }
                
                $is_active = ($current_page === $page) ? 'bg-blue-600 bg-opacity-20 border-l-4 border-blue-500' : 'hover:bg-gray-700 hover:bg-opacity-50';
                
                $badge_html = '';
                if ($page === 'loan_requests.php' && $pending_loan_count > 0) {
                    $badge_html = '<span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full">' . $pending_loan_count . '</span>';
                }
                
                echo '<a href="' . $page . '" class="flex items-center px-3 py-2 text-gray-300 rounded-lg transition-colors duration-200 ' . $is_active . '">
                    <i class="' . $item[1] . ' w-5 h-5 mr-2"></i>
                    <span class="text-xs font-medium">' . $item[0] . '</span>
                     ' . $badge_html . '
                </a>';
                
                // Insert logout button right after Insurance Profile
                if ($page === 'insurance.php') {
                    echo '<a href="../../logout.php" class="flex items-center px-3 py-2 text-red-500 rounded-lg transition-colors duration-200 hover:bg-red-600 hover:text-white font-semibold mt-2">
                        <i class="fas fa-sign-out-alt w-5 h-5 mr-2"></i>
                        <span class="text-xs font-medium">Logout</span>
                    </a>';
                }
            }
            ?>
        </div>
    </nav>
</div>
<!-- Modal for editing profile and background images -->
<div id="sidebar-edit-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-xs p-6 relative flex flex-col items-center">
        <button id="close-sidebar-edit-modal" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700 text-2xl">&times;</button>
        <h2 class="text-lg font-bold theme-text mb-4">Edit Sidebar Images</h2>
        <div class="w-full flex flex-col items-center gap-4">
            <div class="relative w-full h-32 bg-gray-200 rounded-lg overflow-hidden flex items-center justify-center cursor-pointer group" id="modal-bg-pick"> <!-- h-32 for bigger bg preview -->
                <img id="modal-bg-preview" src="<?php echo htmlspecialchars($sidebar_bg_img); ?>" alt="Background Preview" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 flex items-center justify-center transition">
                    <i class="fas fa-camera text-white text-xl opacity-80"></i>
                </div>
                <input type="file" id="modal-bg-input" accept="image/*" class="hidden">
            </div>
            <button id="remove-bg-btn" class="mt-1 mb-2 px-3 py-1 rounded bg-red-100 text-red-700 text-xs font-semibold hover:bg-red-200">Remove Background</button>
            <div class="relative w-24 h-24 rounded-full border-4 border-gray-300 bg-white overflow-hidden flex items-center justify-center cursor-pointer group" id="modal-profile-pick"> <!-- w-24 h-24 for bigger profile preview -->
                <img id="modal-profile-preview" src="<?php echo htmlspecialchars($sidebar_profile_img); ?>" alt="Profile Preview" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 flex items-center justify-center transition rounded-full">
                    <i class="fas fa-camera text-white text-lg opacity-80"></i>
                </div>
                <input type="file" id="modal-profile-input" accept="image/*" class="hidden">
            </div>
            <button id="remove-profile-btn" class="mt-1 mb-2 px-3 py-1 rounded bg-red-100 text-red-700 text-xs font-semibold hover:bg-red-200">Remove Profile</button>
        </div>
        <div class="flex justify-end gap-2 mt-6 w-full">
            <button id="cancel-sidebar-edit" class="px-4 py-2 rounded bg-gray-200 text-gray-700 font-semibold hover:bg-gray-300">Cancel</button>
            <button id="save-sidebar-edit" class="px-4 py-2 rounded theme-primary-bg text-white font-semibold hover:opacity-90">Save</button>
        </div>
    </div>
</div>

<!-- Modal for editing account information -->
<div id="account-settings-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-sm p-6 relative flex flex-col items-center">
        <button id="close-account-settings-modal" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700 text-2xl">&times;</button>
        <h2 class="text-lg font-bold theme-text mb-4">Edit Account Information</h2>
        <form id="account-settings-form" class="w-full space-y-4">
            <div>
                <label for="edit-account-name" class="block text-sm font-medium text-gray-700">Name</label>
                <input type="text" id="edit-account-name" name="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="<?php echo htmlspecialchars(preg_replace('/\s*-\s*accounting$/i', '', $row['name'] ?? $user_name)); ?>">
            </div>
            <div>
                <label for="edit-account-email" class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" id="edit-account-email" name="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" value="<?php echo htmlspecialchars($user_email); ?>">
            </div>
            <div>
                <label for="edit-account-password" class="block text-sm font-medium text-gray-700">New Password</label>
                <input type="password" id="edit-account-password" name="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm p-2" placeholder="Leave blank to keep current password">
            </div>
            <div class="flex justify-end gap-2 mt-6 w-full">
                <button type="button" id="cancel-account-settings" class="px-4 py-2 rounded bg-gray-200 text-gray-700 font-semibold hover:bg-gray-300">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded theme-primary-bg text-white font-semibold hover:opacity-90">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Success Modal for Account Info Save -->
<div id="account-success-modal" class="account-success-modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-60 hidden">
    <div class="account-success-content bg-white border-2 border-green-400 rounded-2xl shadow-2xl p-10 flex flex-col items-center max-w-xs w-full relative">
        <div class="success-checkmark mb-5">
            <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" />
                <path class="checkmark-check" fill="none" d="M14 27l7 7 16-16" />
            </svg>
        </div>
        <h3 class="text-xl font-extrabold text-green-700 mb-2">Success!</h3>
        <p class="text-gray-800 text-center mb-2 font-medium">Account information saved successfully.</p>
    </div>
</div>

<!-- Mobile Menu Button -->
<button id="mobile-menu-button" class="fixed top-4 left-4 z-50 lg:hidden bg-gray-900 text-white p-2 rounded-lg">
    <i class="fas fa-bars"></i>
</button>

<!-- Overlay for mobile -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>

<style>
    /* Custom Scrollbar for Sidebar */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 3px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 3px;
        transition: all 0.3s ease;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    /* Hide scrollbar for Firefox */
    .custom-scrollbar {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.2) rgba(255, 255, 255, 0.1);
    }

    /* Ensure smooth scrolling */
    .custom-scrollbar {
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const sidebar = document.querySelector('.fixed.left-0');
        const overlay = document.getElementById('sidebar-overlay');

        mobileMenuButton.addEventListener('click', function() {
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        });

        overlay.addEventListener('click', function() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        });
    });
</script>

<script>
    // Toggle File Manager submenu - Global function
    function toggleFileManager() {
        const submenu = document.getElementById('fileManagerSubmenu');
        const arrow = document.getElementById('fileManagerArrow');
        
        if (submenu && arrow) {
            if (submenu.style.display === 'none' || submenu.style.display === '') {
                submenu.style.display = 'block';
                arrow.textContent = '▲';
            } else {
                submenu.style.display = 'none';
                arrow.textContent = '▼';
            }
        }
    }
</script>
<script>
    // Profile image upload preview
    const profileInput = document.getElementById('sidebar-profile-upload');
    const profileImg = document.getElementById('sidebar-profile-img');
    profileInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                profileImg.src = ev.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    // Background image upload preview
    const bgInput = document.getElementById('sidebar-bg-upload');
    const bgImg = document.getElementById('sidebar-bg-img');
    bgInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                bgImg.src = ev.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
</script>
<script>
    // Modal logic
    const sidebarEditModal = document.getElementById('sidebar-edit-modal');
    const openEditModalBg = document.getElementById('open-edit-modal-bg');
    // Removed openEditModalProfile since the button is gone
    const closeSidebarEditModal = document.getElementById('close-sidebar-edit-modal');
    const cancelSidebarEdit = document.getElementById('cancel-sidebar-edit');
    const saveSidebarEdit = document.getElementById('save-sidebar-edit');
    const modalBgPreview = document.getElementById('modal-bg-preview');
    const modalProfilePreview = document.getElementById('modal-profile-preview');
    const modalBgInput = document.getElementById('modal-bg-input');
    const modalProfileInput = document.getElementById('modal-profile-input');
    const modalBgPick = document.getElementById('modal-bg-pick');
    const modalProfilePick = document.getElementById('modal-profile-pick');
    const sidebarBgImg = document.getElementById('sidebar-bg-img');
    const sidebarProfileImg = document.getElementById('sidebar-profile-img');

    function openSidebarEditModal() {
        // Set previews to current images
        modalBgPreview.src = sidebarBgImg.src;
        modalProfilePreview.src = sidebarProfileImg.src;
        sidebarEditModal.classList.remove('hidden');
    }
    openEditModalBg.addEventListener('click', openSidebarEditModal);
    // Removed openEditModalProfile event listener
    closeSidebarEditModal.addEventListener('click', () => sidebarEditModal.classList.add('hidden'));
    cancelSidebarEdit.addEventListener('click', () => sidebarEditModal.classList.add('hidden'));

    // Click image or overlay to trigger file input
    modalBgPick.addEventListener('click', function(e) {
        // Only trigger if not clicking the file input itself
        if (e.target !== modalBgInput) {
            modalBgInput.click();
        }
    });
    modalProfilePick.addEventListener('click', function(e) {
        if (e.target !== modalProfileInput) {
            modalProfileInput.click();
        }
    });

    // Preview logic
    modalBgInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                modalBgPreview.src = ev.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    modalProfileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) {
                modalProfilePreview.src = ev.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Save logic (AJAX upload)
    const removeBgBtn = document.getElementById('remove-bg-btn');
    const removeProfileBtn = document.getElementById('remove-profile-btn');
    let removeBgFlag = false;
    let removeProfileFlag = false;
    removeBgBtn.addEventListener('click', function(e) {
        e.preventDefault();
        modalBgPreview.src = '../../background.jpg';
        modalBgInput.value = '';
        removeBgFlag = true;
    });
    removeProfileBtn.addEventListener('click', function(e) {
        e.preventDefault();
        modalProfilePreview.src = '../../media/assetlogo.jpg';
        modalProfileInput.value = '';
        removeProfileFlag = true;
    });
    saveSidebarEdit.addEventListener('click', function() {
        const formData = new FormData();
        if (modalProfileInput.files && modalProfileInput.files[0]) {
            formData.append('profile_img', modalProfileInput.files[0]);
            removeProfileFlag = false; // If uploading, don't remove
        }
        if (modalBgInput.files && modalBgInput.files[0]) {
            formData.append('bg_img', modalBgInput.files[0]);
            removeBgFlag = false; // If uploading, don't remove
        }
        if (removeProfileFlag) formData.append('remove_profile', '1');
        if (removeBgFlag) formData.append('remove_bg', '1');
        if (!formData.has('profile_img') && !formData.has('bg_img') && !removeProfileFlag && !removeBgFlag) {
            sidebarEditModal.classList.add('hidden');
            return;
        }
        saveSidebarEdit.disabled = true;
        fetch('../../ajax/save_sidebar_images.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                saveSidebarEdit.disabled = false;
                if (data.success) {
                    if (data.profile_img !== undefined) {
                        sidebarProfileImg.src = data.profile_img ? '../../' + data.profile_img : '../../media/assetlogo.jpg';
                        modalProfilePreview.src = data.profile_img ? '../../' + data.profile_img : '../../media/assetlogo.jpg';
                    }
                    if (data.bg_img !== undefined) {
                        sidebarBgImg.src = data.bg_img ? '../../' + data.bg_img : '../../background.jpg';
                        modalBgPreview.src = data.bg_img ? '../../' + data.bg_img : '../../background.jpg';
                    }
                    sidebarEditModal.classList.add('hidden');
                    removeProfileFlag = false;
                    removeBgFlag = false;
                } else {
                    alert(data.error || 'Upload failed');
                }
            })
            .catch(() => {
                saveSidebarEdit.disabled = false;
                alert('Upload failed');
            });
    });
</script>

<!-- Account settings modal logic -->
<script>
    // Account settings modal logic
    const accountSettingsModal = document.getElementById('account-settings-modal');
    const openAccountSettings = document.getElementById('open-account-settings');
    const closeAccountSettingsModal = document.getElementById('close-account-settings-modal');
    const cancelAccountSettings = document.getElementById('cancel-account-settings');
    const accountSettingsForm = document.getElementById('account-settings-form');
    const editAccountName = document.getElementById('edit-account-name');
    const editAccountEmail = document.getElementById('edit-account-email');
    const editAccountPassword = document.getElementById('edit-account-password');

    function openAccountSettingsModal() {
        editAccountName.value = '<?php echo htmlspecialchars(preg_replace('/\s*-\s*accounting$/i', '', $row['name'] ?? $user_name)); ?>';
        editAccountEmail.value = '<?php echo htmlspecialchars($user_email); ?>';
        editAccountPassword.value = ''; // Clear password field
        accountSettingsModal.classList.remove('hidden');
    }
    openAccountSettings.addEventListener('click', openAccountSettingsModal);
    closeAccountSettingsModal.addEventListener('click', function() {
        accountSettingsModal.classList.add('hidden');
    });
    cancelAccountSettings.addEventListener('click', function() {
        accountSettingsModal.classList.add('hidden');
    });

    accountSettingsForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('../../ajax/save_account_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Close the account settings modal first
                    accountSettingsModal.classList.add('hidden');
                    // Then show the custom success modal
                    const successModal = document.getElementById('account-success-modal');
                    setTimeout(() => {
                        successModal.classList.remove('hidden');
                        setTimeout(() => {
                            successModal.classList.add('hidden');
                            window.location.reload();
                        }, 1000); // 1 second after modal appears, refresh page
                    }, 200); // slight delay to ensure modal is closed
                    // Update user_name and user_email in PHP session
                    const userNameSpan = document.querySelector('.fixed.left-0 .pt-12 .text-base.font-bold.text-white.leading-tight');
                    const userEmailSpan = document.querySelector('.fixed.left-0 .pt-12 .text-xs.text-gray-300.leading-tight');
                    if (userNameSpan) {
                        userNameSpan.textContent = data.name + ' - accounting';
                    }
                    if (userEmailSpan) {
                        userEmailSpan.textContent = data.email;
                    }
                } else {
                    alert(data.error || 'Failed to update account information');
                }
            })
            .catch(() => {
                alert('Failed to update account information');
            });
    });
</script>

<style>
    @keyframes account-pop {
        0% {
            transform: scale(0.8);
            opacity: 0;
        }

        80% {
            transform: scale(1.08);
            opacity: 1;
        }

        100% {
            transform: scale(1);
            opacity: 1;
        }
    }

    .account-success-content {
        animation: account-pop 0.3s cubic-bezier(.68, -0.55, .27, 1.55);
        z-index: 9999;
    }

    .account-success-modal {
        z-index: 9998;
    }

    .success-checkmark {
        width: 72px;
        height: 72px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .checkmark {
        width: 72px;
        height: 72px;
        display: block;
        stroke-width: 2;
        stroke: #22c55e;
        stroke-miterlimit: 10;
        box-shadow: 0 0 0 2px #22c55e10;
        border-radius: 50%;
        background: #e6f9ef;
    }

    .checkmark-circle {
        stroke-dasharray: 166;
        stroke-dashoffset: 166;
        stroke-width: 2;
        stroke: #22c55e;
        fill: none;
        animation: strokeCircle 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
    }

    .checkmark-check {
        transform-origin: 50% 50%;
        stroke-dasharray: 48;
        stroke-dashoffset: 48;
        stroke-width: 3;
        stroke: #22c55e;
        animation: strokeCheck 0.4s 0.5s cubic-bezier(0.65, 0, 0.45, 1) forwards;
    }

    @keyframes strokeCircle {
        100% {
            stroke-dashoffset: 0;
        }
    }

    @keyframes strokeCheck {
        100% {
            stroke-dashoffset: 0;
        }
    }
</style>