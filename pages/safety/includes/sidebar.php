<?php
$current = basename($_SERVER['SCRIPT_NAME']);

// Fetch current safety user info
$user_name = '';
$user_email = '';

$profile_photo = '';
$profile_bg = '../../media/assetlogo-removebg-preview.png';

// Debug: Check if session is working
if (!isset($_SESSION['user_id'])) {
    error_log("Safety sidebar: No user_id in session");
}

// $user = $_SESSION['user_id'];
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    if (!isset($conn)) {
        require_once __DIR__ . '/../../../config/db_connect.php';
    }

    // Debug: Check database connection
    if (!$conn) {
        error_log("Safety sidebar: Database connection failed");
    } else {
        $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbluser WHERE id = ? AND user_type = 'safety'");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $user_name = $user['name'];
            $user_email = $user['email'];
            $profile_photo = $user['profile_photo'];

            // Debug: Log the profile photo value
            error_log("Safety sidebar: User ID: $user_id, Profile photo: $profile_photo");
        } else {
            error_log("Safety sidebar: No user found for ID: $user_id");
        }
    }
}
$_SESSION['safety_name'] = $user['name'];
$_SESSION['safety_email'] = $user['email'];

if (!$profile_photo) {
    $profile_photo = 'https://ui-avatars.com/api/?name=' . urlencode($user_name ?: 'User');
} else {
    // Check if the path already starts with 'uploads/' or is a full URL
    if (strpos($profile_photo, 'uploads/') === 0) {
        $profile_photo = '../../' . $profile_photo;
    } elseif (strpos($profile_photo, 'http') === 0) {
        // It's already a full URL (like ui-avatars)
        $profile_photo = $profile_photo;
    } else {
        // Fallback to default
        $profile_photo = '../../media/assetlogo.jpg';
    }
}

// Debug: Log final profile photo path
error_log("Safety sidebar: Final profile photo path: $profile_photo");
?>
<!-- Sidebar Toggle Button for Mobile -->
<button class="btn btn-primary d-md-none position-fixed top-0 start-0 m-2" type="button" data-bs-toggle="offcanvas" style="z-index: 1100;">
    <i class="bi bi-list" style="font-size: 1.5rem;"></i>
</button>

<!-- Backdrop for mobile sidebar -->
<div class="sidebar-backdrop"></div>
<!-- Desktop Sidebar -->
<div class="col-md-2 sidebar bg-dark d-flex flex-column p-0" style="background: linear-gradient(135deg, #232946 0%, #2d3748 100%) !important; overflow-y: auto; height: 100vh; position: fixed; top: 0; left: 0; z-index: 1000;">
    <div style="position:relative; background: url('<?php echo $profile_bg; ?>') center center/cover no-repeat; min-height: 140px; border-radius: 1.2rem 1.2rem 0 0; margin-bottom: 2.5rem;">
        <div style="position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(30,40,50,0.55);border-radius:1.2rem 1.2rem 0 0;z-index:1;"></div>
        <form id="sidebarPhotoForm" enctype="multipart/form-data" style="position:absolute;left:50%;bottom:-50px;transform:translateX(-50%);width:100px;height:100px;z-index:2;">
            <div style="width:100px;height:100px;background:#fff;border-radius:50%;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.10);display:flex;align-items:center;justify-content:center;position:relative;">
                <img id="sidebarProfilePhoto" src="<?php echo $profile_photo; ?>" alt="Profile Photo" style="width:100px;height:100px;object-fit:cover;border-radius:50%;display:block;">
                <input type="file" name="profile_photo" id="sidebarPhotoInput" accept="image/*" style="display:none;">
                <span id="sidebarPhotoEdit" style="position:absolute;bottom:8px;right:8px;background:#0ea5e9;color:#fff;border-radius:50%;padding:8px;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,0.12);font-size:1.3rem;">
                    <i class="bi bi-camera"></i>
                </span>
            </div>
        </form>
        <?= isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '' ?>
    </div>
    <!--<div class="text-center mb-4" style="margin-top:100px;">-->
    <!--    <div class="fw-bold" style="font-size:1rem;color:#fff;"> <?php echo htmlspecialchars($user_name); ?> </div>-->
    <!--    <div style="font-size:0.8rem;color:#e0e0e0;"> <?php echo htmlspecialchars($user_email); ?> </div>-->
    <!--</div>-->
    <h3 class="text-white text-center py-4 mb-0 border-bottom" style="color:#eebbc3 !important;font-weight:700;letter-spacing:1px;">Asset Transport Safety</h3>
    <nav class="nav nav-pills flex-column px-2 mt-3 gap-1">
        <div class="text-uppercase text-secondary-emphasis small px-2 pt-2 pb-1">Main</div>
        <a href="index.php" class="nav-link<?php if ($current == 'index.php') echo ' active'; ?>">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a href="safety_compliance.php" class="nav-link<?php if ($current == 'safety_compliance.php') echo ' active'; ?>">
            <i class="bi bi-shield-check me-2"></i> Safety Compliance
        </a>
        <a href="claim.php" class="nav-link<?php if ($current == 'claim.php') echo ' active'; ?>">
            <i class="bi bi-file-earmark-text me-2"></i> Claims
        </a>
        <a href="maintenance.php" class="nav-link<?php if ($current == 'maintenance.php') echo ' active'; ?>">
            <i class="bi bi-tools me-2"></i> Maintenance
        </a>
        <div class="border-top my-2"></div>
        <div class="text-uppercase text-secondary-emphasis small px-2 pt-2 pb-1">Driver</div>
        <a href="driver_hiring.php" class="nav-link<?php if ($current == 'driver_hiring.php') echo ' active'; ?>">
            <i class="bi bi-person-plus me-2"></i> Driver Hiring
        </a>
        <a href="driver_profile.php" class="nav-link<?php if ($current == 'driver_profile.php') echo ' active'; ?>">
            <i class="bi bi-person-badge me-2"></i> Driver | Equipment
        </a>
        <a href="driver_tracking.php" class="nav-link<?php if ($current == 'driver_tracking.php') echo ' active'; ?>">
            <i class="bi bi-geo-alt me-2"></i> Driver Tracking
        </a>
        <a href="hall_of_fame.php" class="nav-link<?php if ($current == 'hall_of_fame.php') echo ' active'; ?>">
            <i class="bi bi-trophy me-2"></i> Hall of Fame
        </a>
        <div class="border-top my-2"></div>
        <div class="text-uppercase text-secondary-emphasis small px-2 pt-2 pb-1">Communication</div>
        <a href="announcement.php" class="nav-link<?php if ($current == 'announcement.php') echo ' active'; ?>">
            <i class="bi bi-megaphone me-2"></i> Announcement
        </a>
        <a href="messages.php" class="nav-link<?php if ($current == 'messages.php') echo ' active'; ?>">
            <i class="bi bi-chat-dots me-2"></i> Messaging
        </a>
        <a href="feedback.php" class="nav-link<?php if ($current == 'feedback.php') echo ' active'; ?>">
            <i class="bi bi-chat-square-text me-2"></i> Feedback Center
        </a>
        <div class="border-top my-2"></div>
        <div class="text-uppercase text-secondary-emphasis small px-2 pt-2 pb-1">Task Management</div>
        <a href="to.do.list.php" class="nav-link<?php if ($current == 'to.do.list.php') echo ' active'; ?>">
            <i class="bi bi-list-task me-2"></i> To Do List
        </a>
        <a href="complete_task.php" class="nav-link<?php if ($current == 'complete_task.php') echo ' active'; ?>">
            <i class="bi bi-check-circle me-2"></i> Complete Task
        </a>
        <div class="border-top my-2"></div>
        <a href="schedule.php" class="nav-link<?php if ($current == 'schedule.php') echo ' active'; ?>">
            <i class="bi bi-calendar-event me-2"></i> My Schedule
        </a>
        <div class="border-top my-2"></div>
        <div class="text-uppercase text-secondary-emphasis small px-2 pt-2 pb-1">Reminders</div>
        <a href="notes_reminder.php" class="nav-link<?php if ($current == 'notes_reminder.php') echo ' active'; ?>">
            <i class="bi bi-sticky me-2"></i> Notes & Reminders
        </a>
        <a href="renewals.php" class="nav-link<?php if ($current == 'renewals.php') echo ' active'; ?>">
            <i class="bi bi-alarm me-2"></i> Renewals
        </a>
    </nav>
    <div class="mt-auto px-2 pb-4">
        <a href="safetyprofile.php" class="nav-link text-primary-emphasis<?php if ($current == 'safetyprofile.php') echo ' active'; ?>">
            <i class="bi bi-person-circle me-2"></i> Profile
        </a>
        <a href="../../logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </div>
</div>
<script>
    document.getElementById('sidebarPhotoEdit').onclick = function() {
        document.getElementById('sidebarPhotoInput').click();
    };
    document.getElementById('sidebarPhotoInput').onchange = function() {
        var formData = new FormData(document.getElementById('sidebarPhotoForm'));
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'ajax/upload_sidebar_photo.php', true);
        xhr.onload = function() {
            try {
                var res = JSON.parse(xhr.responseText);
                if (res.success && res.photo_url) {
                    document.getElementById('sidebarProfilePhoto').src = res.photo_url + '?t=' + Date.now();
                } else {
                    alert(res.error || 'Failed to update photo.');
                }
            } catch (e) {
                alert('Failed to update photo.');
            }
        };
        xhr.send(formData);
    };

    // Mobile sidebar toggle functionality
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarToggle = document.querySelector('[data-bs-toggle="offcanvas"]');
        const sidebar = document.querySelector('.sidebar');
        const backdrop = document.querySelector('.sidebar-backdrop');

        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                if (backdrop) {
                    backdrop.classList.toggle('show');
                }
            });

            // Close sidebar when clicking backdrop
            if (backdrop) {
                backdrop.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    backdrop.classList.remove('show');
                });
            }

            // Close sidebar when clicking outside
            document.addEventListener('click', function(e) {
                if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    sidebar.classList.remove('show');
                    if (backdrop) {
                        backdrop.classList.remove('show');
                    }
                }
            });
        }
    });
</script>
<!-- Offcanvas Sidebar for Mobile -->
<!-- (Mobile sidebar unchanged for now) -->
<style>
    .sidebar {
        color: #fff !important;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.18);
        -webkit-font-smoothing: antialiased;
    }

    .sidebar .nav-link {
        color: #fff !important;
        font-weight: 600;
        font-size: 1.05rem;
        border-radius: 8px;
        transition: background 0.2s, color 0.2s;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.18);
        letter-spacing: 0.01em;
    }

    .sidebar .nav-link.active,
    .sidebar .nav-link:hover {
        background: rgba(14, 165, 233, 0.18) !important;
        color: #fff !important;
        text-shadow: 0 2px 8px rgba(14, 165, 233, 0.18);
        font-weight: 700;
    }

    .sidebar .nav-link i {
        color: #fff !important;
        filter: drop-shadow(0 1px 2px #0002);
    }

    .sidebar .text-uppercase {
        color: #60a5fa !important;
        font-weight: 700;
        letter-spacing: 0.08em;
        font-size: 0.85rem;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
    }

    .sidebar h3 {
        color: #eebbc3 !important;
        text-shadow: 0 2px 8px #0002;
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: 0.04em;
    }

    .sidebar .fw-bold,
    .sidebar .text-center {
        color: #fff !important;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.18);
    }

    .sidebar .nav-link.text-danger {
        color: #f87171 !important;
    }

    .sidebar .nav-link.text-primary-emphasis {
        color: #38bdf8 !important;
    }

    /* Ensure main content is properly positioned */
    .main-content {
        margin-left: 16.666667%;
        /* col-md-2 width */
        min-height: 100vh;
    }

    /* Mobile responsive adjustments */
    @media (max-width: 767.98px) {
        .main-content {
            margin-left: 0;
        }

        .sidebar {
            position: fixed !important;
            top: 0;
            left: -100%;
            transition: left 0.3s ease;
            z-index: 1050;
            width: 280px !important;
        }

        .sidebar.show {
            left: 0;
        }

        /* Backdrop overlay */
        .sidebar-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            display: none;
        }

        .sidebar-backdrop.show {
            display: block;
        }
    }
</style>