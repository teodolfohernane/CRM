<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

// Guard: Only IT users
$currentUserType = strtolower($_SESSION['user_type'] ?? '');
if ($currentUserType !== 'it') {
    header('Location: ../sign-in.php');
    exit();
}
$currentUserId = (int)($_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
if ($currentUserId <= 0) {
    header('Location: ../sign-in.php');
    exit();
}

// Get current settings
$settings = [];
try {
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM tblsystem_settings");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $settings = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_preferences') {
            $company_name = $_POST['company_name'] ?? '';
            $timezone = $_POST['timezone'] ?? '';
            $date_format = $_POST['date_format'] ?? '';
            $theme = $_POST['theme'] ?? '';
            
            try {
                $conn->beginTransaction();
                
                $stmt = $conn->prepare("INSERT INTO tblsystem_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute(['company_name', $company_name]);
                $stmt->execute(['timezone', $timezone]);
                $stmt->execute(['date_format', $date_format]);
                $stmt->execute(['theme', $theme]);
                
                $conn->commit();
                $success_message = "Preferences updated successfully! The theme has been applied to your interface.";
                
                // Apply theme immediately by redirecting to refresh the page with new theme
                header("Location: settings.php?theme_applied=1");
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                $error_message = "Failed to update preferences: " . $e->getMessage();
            }
        }
        
        if ($_POST['action'] === 'update_logo') {
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../media/';
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['logo']['type'], $allowed_types) && $_FILES['logo']['size'] <= $max_size) {
                    $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'company_logo.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                                                 try {
                             $stmt = $conn->prepare("INSERT INTO tblsystem_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                             $stmt->execute(['it_logo_url', 'media/' . $new_filename]);
                             $success_message = "IT Logo updated successfully! The sidebar background has been updated.";
                             
                             // Redirect to refresh the page with new logo
                             header("Location: settings.php?logo_updated=1");
                             exit();
                         } catch (Exception $e) {
                             $error_message = "Failed to save logo path: " . $e->getMessage();
                         }
                    } else {
                        $error_message = "Failed to upload logo file.";
                    }
                } else {
                    $error_message = "Invalid file type or size. Please upload a JPEG, PNG, or GIF file under 5MB.";
                }
            } else {
                $error_message = "No logo file selected or upload error.";
            }
        }
    }
}

// Refresh settings after update
if (isset($success_message) || isset($error_message)) {
    $settings = [];
    try {
        $stmt = $conn->prepare("SELECT setting_key, setting_value FROM tblsystem_settings");
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {
        $settings = [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - IT Department</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Dynamic Theme CSS -->
    <?php include 'includes/theme_helper.php'; ?>
</head>
<body class="bg-gray-50">
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 ml-52">
            <div class="p-2">
                <!-- Hero Banner -->
                <div class="mb-4">
                    <?php
                    $hero_title = 'Settings';
                    $hero_subtitle = 'Manage system preferences and company branding';
                    $hero_actions_html = '<a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white text-emerald-700 shadow-sm hover:shadow transition"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>';
                    $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                    include __DIR__ . '/includes/hero_banner.php';
                    ?>
                </div>

                <?php if (isset($success_message)): ?>
                    <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                        <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                                 <?php if (isset($_GET['theme_applied'])): ?>
                     <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                         <i class="fas fa-palette mr-2"></i>Theme has been successfully applied to your interface!
                     </div>
                 <?php endif; ?>

                 <?php if (isset($_GET['logo_updated'])): ?>
                     <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                         <i class="fas fa-image mr-2"></i>IT Logo has been successfully updated! The sidebar background has been refreshed.
                     </div>
                 <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                        <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Tab Navigation -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="border-b border-gray-200">
                        <nav class="flex space-x-8 px-6">
                            <button onclick="switchTab('preferences')" id="preferences-tab" class="tab-button py-4 px-1 border-b-2 border-emerald-500 text-emerald-600 font-medium">
                                <i class="fas fa-cog mr-2"></i>Preferences
                            </button>
                            <button onclick="switchTab('logo')" id="logo-tab" class="tab-button py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 font-medium">
                                <i class="fas fa-image mr-2"></i>Logo
                            </button>
                        </nav>
                    </div>

                    <!-- Tab Content -->
                    <div class="p-2">
                        <!-- Preferences Tab -->
                        <div id="preferences-content" class="tab-content">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_preferences">
                                
                                <!-- Theme Section -->
                                <div class="mb-4">
                                    <div class="flex items-center mb-4">
                                        <div class="w-1 h-6 bg-blue-500 mr-3"></div>
                                        <h3 class="text-lg font-semibold text-gray-900">Theme</h3>
                                    </div>
                                    <p class="text-gray-600 mb-2">Customize the appearance of your admin panel.</p>
                                    
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <!-- Green Theme -->
                                        <div class="theme-option" data-theme="green" onclick="selectTheme('green')">
                                            <input type="radio" name="theme" value="green" id="theme-green" 
                                                   <?php echo ($settings['theme'] ?? 'blue') === 'green' ? 'checked' : ''; ?> class="hidden">
                                            <label for="theme-green" class="block cursor-pointer">
                                                <div class="relative border-2 rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg border-gray-200">
                                                    <div class="h-20 bg-gradient-to-r from-lime-500 to-lime-400 relative" style="background: linear-gradient(to right, #5BC05F, #43B049);">
                                                        <div class="absolute inset-0 bg-lime-300 opacity-20"></div>
                                                        <div class="absolute top-2 left-2 w-2 h-2 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-5 w-1 h-1 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-7 w-1 h-1 bg-white rounded-full"></div>
                                                    </div>
                                                    <div class="h-12 bg-lime-50" style="background-color: #F0F9F0;"></div>
                                                    <div id="check-green" class="theme-check absolute top-2 right-2 w-5 h-5 rounded-full flex items-center justify-center" style="background-color: #5BC05F; display: none;">
                                                        <i class="fas fa-check text-white text-xs"></i>
                                                    </div>
                                                </div>
                                                <p class="text-center text-sm font-medium text-gray-700 mt-2">Green</p>
                                            </label>
                                        </div>

                                        <!-- Blue Theme -->
                                        <div class="theme-option" data-theme="blue" onclick="selectTheme('blue')">
                                            <input type="radio" name="theme" value="blue" id="theme-blue" 
                                                   <?php echo ($settings['theme'] ?? 'blue') === 'blue' ? 'checked' : ''; ?> class="hidden">
                                            <label for="theme-blue" class="block cursor-pointer">
                                                <div class="relative border-2 rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg border-gray-200">
                                                    <div class="h-20 bg-gradient-to-r from-blue-500 to-blue-400 relative">
                                                        <div class="absolute inset-0 bg-blue-300 opacity-30"></div>
                                                        <div class="absolute top-2 left-2 w-2 h-2 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-5 w-1 h-1 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-7 w-1 h-1 bg-white rounded-full"></div>
                                                    </div>
                                                    <div class="h-12 bg-blue-50"></div>
                                                    <div id="check-blue" class="theme-check absolute top-2 right-2 w-5 h-5 bg-blue-500 rounded-full flex items-center justify-center" style="display: none;">
                                                        <i class="fas fa-check text-white text-xs"></i>
                                                    </div>
                                                </div>
                                                <p class="text-center text-sm font-medium text-gray-700 mt-2">Blue</p>
                                            </label>
                                        </div>


                                        <!-- Aesthetic Brown Theme -->
                                        <div class="theme-option" data-theme="aesthetic_brown" onclick="selectTheme('aesthetic_brown')">
                                            <input type="radio" name="theme" value="aesthetic_brown" id="theme-aesthetic-brown" 
                                                   <?php echo ($settings['theme'] ?? 'blue') === 'aesthetic_brown' ? 'checked' : ''; ?> class="hidden">
                                            <label for="theme-aesthetic-brown" class="block cursor-pointer">
                                                <div class="relative border-2 rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg border-gray-200">
                                                    <div class="h-20 bg-gradient-to-r from-amber-700 to-amber-600 relative" style="background: linear-gradient(to right, #4F200D, #3D1A0A);">
                                                        <div class="absolute inset-0 bg-amber-500 opacity-30"></div>
                                                        <div class="absolute top-2 left-2 w-2 h-2 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-5 w-1 h-1 bg-white rounded-full"></div>
                                                        <div class="absolute top-2 left-7 w-1 h-1 bg-white rounded-full"></div>
                                                    </div>
                                                    <div class="h-12 bg-amber-50" style="background-color: #FDF6F0;"></div>
                                                    <div id="check-aesthetic_brown" class="theme-check absolute top-2 right-2 w-5 h-5 rounded-full flex items-center justify-center" style="background-color: #4F200D; display: none;">
                                                        <i class="fas fa-check text-white text-xs"></i>
                                                    </div>
                                                </div>
                                                <p class="text-center text-sm font-medium text-gray-700 mt-2">Brown</p>
                                            </label>
                                        </div>

                                                                                 <!-- Purple Theme -->
                                         <div class="theme-option" data-theme="purple" onclick="selectTheme('purple')">
                                             <input type="radio" name="theme" value="purple" id="theme-purple" 
                                                    <?php echo ($settings['theme'] ?? 'blue') === 'purple' ? 'checked' : ''; ?> class="hidden">
                                             <label for="theme-purple" class="block cursor-pointer">
                                                 <div class="relative border-2 rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg border-gray-200">
                                                     <div class="h-20 bg-gradient-to-r from-purple-600 to-purple-500 relative" style="background: linear-gradient(to right, #7F55B1, #6B4A96);">
                                                         <div class="absolute inset-0 bg-purple-400 opacity-30"></div>
                                                         <div class="absolute top-2 left-2 w-2 h-2 bg-white rounded-full"></div>
                                                         <div class="absolute top-2 left-5 w-1 h-1 bg-white rounded-full"></div>
                                                         <div class="absolute top-2 left-7 w-1 h-1 bg-white rounded-full"></div>
                                                     </div>
                                                     <div class="h-12 bg-purple-50" style="background-color: #F3F0F7;"></div>
                                                     <div id="check-purple" class="theme-check absolute top-2 right-2 w-5 h-5 rounded-full flex items-center justify-center" style="background-color: #7F55B1; display: none;">
                                                         <i class="fas fa-check text-white text-xs"></i>
                                                     </div>
                                                 </div>
                                                 <p class="text-center text-sm font-medium text-gray-700 mt-2">Purple</p>
                                             </label>
                                         </div>

                                         <!-- Pink Theme -->
                                         <div class="theme-option" data-theme="pink" onclick="selectTheme('pink')">
                                             <input type="radio" name="theme" value="pink" id="theme-pink" 
                                                    <?php echo ($settings['theme'] ?? 'blue') === 'pink' ? 'checked' : ''; ?> class="hidden">
                                             <label for="theme-pink" class="block cursor-pointer">
                                                 <div class="relative border-2 rounded-lg overflow-hidden transition-all duration-200 hover:shadow-lg border-gray-200">
                                                     <div class="h-20 bg-gradient-to-r from-pink-600 to-pink-500 relative" style="background: linear-gradient(to right, #F7418F, #E53888);">
                                                         <div class="absolute inset-0 bg-pink-400 opacity-30"></div>
                                                         <div class="absolute top-2 left-2 w-2 h-2 bg-white rounded-full"></div>
                                                         <div class="absolute top-2 left-5 w-1 h-1 bg-white rounded-full"></div>
                                                         <div class="absolute top-2 left-7 w-1 h-1 bg-white rounded-full"></div>
                                                     </div>
                                                     <div class="h-12 bg-pink-50" style="background-color: #FDF2F8;"></div>
                                                     <div id="check-pink" class="theme-check absolute top-2 right-2 w-5 h-5 rounded-full flex items-center justify-center" style="background-color: #F7418F; display: none;">
                                                         <i class="fas fa-check text-white text-xs"></i>
                                                     </div>
                                                 </div>
                                                 <p class="text-center text-sm font-medium text-gray-700 mt-2">Pink</p>
                                             </label>
                                         </div>
                                    </div>
                                </div>
                                
                                <div class="mt-6">
                                    <button type="submit" class="theme-primary theme-primary-hover text-white px-6 py-2 rounded-lg transition-colors">
                                        <i class="fas fa-save mr-2"></i>Save Preference
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Logo Tab -->
                        <div id="logo-content" class="tab-content hidden">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="update_logo">
                                
                                <div class="space-y-6">
                                                                         <div>
                                         <label class="block text-sm font-medium text-gray-700 mb-2">Current Logo</label>
                                         <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                                             <?php if (!empty($settings['it_logo_url'])): ?>
                                                 <img id="current-logo" src="../../<?php echo htmlspecialchars($settings['it_logo_url']); ?>" 
                                                      alt="Current Logo" class="mx-auto max-h-32 max-w-full object-contain">
                                                 <p class="text-sm text-gray-500 mt-2">Current company logo</p>
                                             <?php else: ?>
                                                 <img id="current-logo" src="" alt="Current Logo" class="mx-auto max-h-32 max-w-full object-contain" style="display: none;">
                                                 <i class="fas fa-image text-4xl text-gray-400 mb-2"></i>
                                                 <p class="text-gray-500">No logo uploaded</p>
                                             <?php endif; ?>
                                         </div>
                                     </div>
                                    
                                                                         <div>
                                         <label class="block text-sm font-medium text-gray-700 mb-2">Upload New Logo</label>
                                         <input type="file" name="logo" accept="image/*" onchange="previewLogo(this)" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                         <p class="text-sm text-gray-500 mt-1">Supported formats: JPEG, PNG, GIF. Max size: 5MB</p>
                                     </div>
                                </div>
                                
                                <div class="mt-6">
                                    <button type="submit" class="bg-emerald-600 text-white px-6 py-2 rounded-lg hover:bg-emerald-700 transition-colors">
                                        <i class="fas fa-upload mr-2"></i>Upload Logo
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active styling from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-emerald-500', 'text-emerald-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-content').classList.remove('hidden');
            
            // Add active styling to selected tab
            const activeTab = document.getElementById(tabName + '-tab');
            activeTab.classList.remove('border-transparent', 'text-gray-500');
            activeTab.classList.add('border-emerald-500', 'text-emerald-600');
        }

        // Theme selection functionality
        function selectTheme(themeName) {
            // Remove all check marks
            document.querySelectorAll('.theme-check').forEach(check => {
                check.style.display = 'none';
            });
            
            // Remove all active borders and rings
            document.querySelectorAll('.theme-option').forEach(option => {
                const card = option.querySelector('div');
                card.classList.remove('ring-2', 'ring-emerald-200', 'ring-blue-200', 'ring-amber-200', 'ring-purple-200');
                card.classList.remove('border-emerald-500', 'border-blue-500', 'border-amber-600', 'border-purple-500');
                card.classList.add('border-gray-200');
            });
            
            // Add check mark to selected theme
            const selectedCheck = document.getElementById('check-' + themeName);
            if (selectedCheck) {
                selectedCheck.style.display = 'flex';
            }
            
            // Add active styling to selected theme card
            const selectedCard = document.querySelector(`[data-theme="${themeName}"] div`);
            if (selectedCard) {
                selectedCard.classList.remove('border-gray-200');
                selectedCard.classList.add('ring-2');
                
                                 // Add appropriate ring color based on theme
                 switch(themeName) {
                     case 'green':
                         selectedCard.classList.add('ring-emerald-200', 'border-emerald-500');
                         break;
                     case 'blue':
                         selectedCard.classList.add('ring-blue-200', 'border-blue-500');
                         break;
                     case 'aesthetic_brown':
                         selectedCard.classList.add('ring-amber-200', 'border-amber-600');
                         break;
                     case 'purple':
                         selectedCard.classList.add('ring-purple-200', 'border-purple-500');
                         break;
                     case 'pink':
                         selectedCard.classList.add('ring-pink-200', 'border-pink-500');
                         break;
                 }
            }
            
            // Update the radio button
            const radioButton = document.getElementById('theme-' + themeName);
            if (radioButton) {
                radioButton.checked = true;
            }
            
            // Apply theme colors immediately
            applyThemeColors(themeName);
        }

        // Apply theme colors in real-time
        function applyThemeColors(themeName) {
            const root = document.documentElement;
            
            switch(themeName) {
                case 'green':
                    root.style.setProperty('--primary-color', '#5BC05F');
                    root.style.setProperty('--primary-hover', '#43B049');
                    root.style.setProperty('--primary-light', '#7BC87F');
                    root.style.setProperty('--primary-bg', '#F0F9F0');
                    root.style.setProperty('--primary-border', '#C8E6C9');
                    root.style.setProperty('--primary-text', '#2E5A30');
                    root.style.setProperty('--bg-main', '#F0F9F0');
                    root.style.setProperty('--bg-card', '#ffffff');
                    root.style.setProperty('--text-primary', '#1f2937');
                    root.style.setProperty('--text-secondary', '#6b7280');
                    root.style.setProperty('--border-color', '#C8E6C9');
                    break;
                    
                case 'blue':
                    root.style.setProperty('--primary-color', '#0046FF');
                    root.style.setProperty('--primary-hover', '#0039CC');
                    root.style.setProperty('--primary-light', '#3366FF');
                    root.style.setProperty('--primary-bg', '#E6F0FF');
                    root.style.setProperty('--primary-border', '#B3D1FF');
                    root.style.setProperty('--primary-text', '#001A66');
                    root.style.setProperty('--bg-main', '#E6F0FF');
                    root.style.setProperty('--bg-card', '#ffffff');
                    root.style.setProperty('--text-primary', '#1f2937');
                    root.style.setProperty('--text-secondary', '#6b7280');
                    root.style.setProperty('--border-color', '#B3D1FF');
                    break;
                    
                case 'aesthetic_brown':
                    root.style.setProperty('--primary-color', '#4F200D');
                    root.style.setProperty('--primary-hover', '#3D1A0A');
                    root.style.setProperty('--primary-light', '#6B2A11');
                    root.style.setProperty('--primary-bg', '#FDF6F0');
                    root.style.setProperty('--primary-border', '#F4E4D6');
                    root.style.setProperty('--primary-text', '#2D1207');
                    root.style.setProperty('--bg-main', '#FDF6F0');
                    root.style.setProperty('--bg-card', '#ffffff');
                    root.style.setProperty('--text-primary', '#1f2937');
                    root.style.setProperty('--text-secondary', '#6b7280');
                    root.style.setProperty('--border-color', '#F4E4D6');
                    break;
                    
                                 case 'purple':
                     root.style.setProperty('--primary-color', '#7F55B1');
                     root.style.setProperty('--primary-hover', '#6B4A96');
                     root.style.setProperty('--primary-light', '#9B7BC7');
                     root.style.setProperty('--primary-bg', '#F3F0F7');
                     root.style.setProperty('--primary-border', '#D1C4E9');
                     root.style.setProperty('--primary-text', '#4A2C6B');
                     root.style.setProperty('--bg-main', '#F3F0F7');
                     root.style.setProperty('--bg-card', '#ffffff');
                     root.style.setProperty('--text-primary', '#1f2937');
                     root.style.setProperty('--text-secondary', '#6b7280');
                     root.style.setProperty('--border-color', '#D1C4E9');
                     break;
                     
                 case 'pink':
                     root.style.setProperty('--primary-color', '#F7418F');
                     root.style.setProperty('--primary-hover', '#E53888');
                     root.style.setProperty('--primary-light', '#F9A8D4');
                     root.style.setProperty('--primary-bg', '#FDF2F8');
                     root.style.setProperty('--primary-border', '#F9A8D4');
                     root.style.setProperty('--primary-text', '#831843');
                     root.style.setProperty('--bg-main', '#FDF2F8');
                     root.style.setProperty('--bg-card', '#ffffff');
                     root.style.setProperty('--text-primary', '#1f2937');
                     root.style.setProperty('--text-secondary', '#6b7280');
                     root.style.setProperty('--border-color', '#F9A8D4');
                     break;
            }
            
            // Apply the colors to the page elements
            document.body.style.backgroundColor = 'var(--bg-main)';
            document.querySelectorAll('.bg-gray-50').forEach(el => el.style.backgroundColor = 'var(--bg-main)');
            document.querySelectorAll('.bg-white').forEach(el => el.style.backgroundColor = 'var(--bg-card)');
            document.querySelectorAll('.text-gray-900').forEach(el => el.style.color = 'var(--text-primary)');
            document.querySelectorAll('.text-gray-600').forEach(el => el.style.color = 'var(--text-secondary)');
            document.querySelectorAll('.border-gray-200').forEach(el => el.style.borderColor = 'var(--border-color)');
            document.querySelectorAll('.theme-primary').forEach(el => el.style.backgroundColor = 'var(--primary-color)');
            document.querySelectorAll('.theme-primary-hover').forEach(el => {
                el.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = 'var(--primary-hover)';
                });
                el.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = 'var(--primary-color)';
                });
            });
            document.querySelectorAll('.hero-banner').forEach(el => el.style.background = 'linear-gradient(135deg, var(--primary-color), var(--primary-hover))');
        }

                 // Logo upload preview functionality
         function previewLogo(input) {
             if (input.files && input.files[0]) {
                 const reader = new FileReader();
                 reader.onload = function(e) {
                     // Update the current logo preview
                     const currentLogo = document.querySelector('#current-logo');
                     if (currentLogo) {
                         currentLogo.src = e.target.result;
                         currentLogo.style.display = 'block';
                     }
                     
                     // Update sidebar banner background in real-time
                     const sidebarBanner = document.querySelector('.company-banner');
                     if (sidebarBanner) {
                         sidebarBanner.style.backgroundImage = `url('${e.target.result}')`;
                     }
                     
                     // Update profile photo wrapper background in real-time
                     const profilePhotoWrapper = document.querySelector('#profile-photo-wrapper');
                     if (profilePhotoWrapper) {
                         profilePhotoWrapper.style.backgroundImage = `url('${e.target.result}')`;
                         profilePhotoWrapper.style.backgroundSize = 'cover';
                         profilePhotoWrapper.style.backgroundPosition = 'center';
                         profilePhotoWrapper.style.backgroundRepeat = 'no-repeat';
                     }
                     
                     // Update profile photo background element in real-time
                     const profilePhotoBackground = document.querySelector('.profile-photo-background');
                     if (profilePhotoBackground) {
                         profilePhotoBackground.style.backgroundImage = `url('${e.target.result}')`;
                     }
                 };
                 reader.readAsDataURL(input.files[0]);
             }
         }

         // Initialize theme selection on page load
         document.addEventListener('DOMContentLoaded', function() {
             // Find the currently checked theme
             const checkedTheme = document.querySelector('input[name="theme"]:checked');
             if (checkedTheme) {
                 selectTheme(checkedTheme.value);
             }
         });
    </script>
</body>
</html>
