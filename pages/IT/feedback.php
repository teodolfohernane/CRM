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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - IT Department</title>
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
                <div class="mb-6">
                    <?php
                    $hero_title = 'Feedback System';
                    $hero_subtitle = 'Share your thoughts and suggestions';
                    $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png';
                    include __DIR__ . '/includes/hero_banner.php';
                    ?>
                </div>

                <!-- Under Construction Content -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
                    <div class="mb-6">
                        <i class="fas fa-comment-dots text-6xl text-gray-400 mb-4"></i>
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">Page Under Construction</h2>
                        <p class="text-gray-600">This feedback system is currently being developed. Please check back later.</p>
                    </div>
                    
                    <div class="flex justify-center space-x-4">
                        <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">
                            <span>🏠</span>
                            <span>Go to Dashboard</span>
                        </a>
                        <a href="announcement.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-600 text-white hover:bg-gray-700 transition">
                            <span>📢</span>
                            <span>View Announcements</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Under Construction Popup Modal -->
    <div id="constructionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-gradient-to-br from-gray-900 via-gray-800 to-black rounded-lg shadow-2xl max-w-md w-full mx-4 construction-modal border-2 border-cyan-400" style="box-shadow: 0 0 30px rgba(0, 255, 255, 0.3);">
            <div class="p-6 text-center">
                <div class="mb-4">
                    <!-- Animated Construction Site -->
                    <div class="construction-site-container mb-4">
                        <!-- Main Construction Worker GIF -->
                        <div class="main-worker">
                            <img src="https://media.giphy.com/media/v1.Y2lkPTc5MGI3NjExdTB6c2toMDU5NnQwdXI3Y3JvZHgwcDgwYmQ4YjN5MGVmMGNhdXlqbiZlcD12MV9naWZzX3NlYXJjaCZjdD1n/XZrUw9cTqJ0vi8bmV9/giphy.gif" 
                                 alt="IT Developer Animation" 
                                 class="construction-gif">
                        </div>
                        
                        <!-- AI & Tech Entities -->
                        <div class="worker-2">
                            <div class="worker-icon">🤖</div>
                        </div>
                        <div class="worker-3">
                            <div class="worker-icon">👾</div>
                        </div>
                        
                        <!-- Advanced Tech Equipment -->
                        <div class="tool-1">⚡</div>
                        <div class="tool-2">🔮</div>
                        <div class="tool-3">🌐</div>
                        
                        <!-- Floating Tech Elements -->
                        <div class="tech-orb-1">●</div>
                        <div class="tech-orb-2">●</div>
                        <div class="tech-orb-3">●</div>
                        <div class="tech-orb-4">●</div>
                        
                        <!-- Progress Indicators -->
                        <div class="progress-bar">
                            <div class="progress-fill"></div>
                        </div>
                        
                        <!-- Construction Sounds Effect -->
                        <div class="sound-waves">
                            <div class="wave wave-1"></div>
                            <div class="wave wave-2"></div>
                            <div class="wave wave-3"></div>
                        </div>
                    </div>
                    
                    <h3 class="text-2xl font-bold text-cyan-400 mb-3 bouncy-text" style="text-shadow: 0 0 10px rgba(0, 255, 255, 0.5);">🔧 Under Maintenance 🔧</h3>
                    <p class="text-gray-300 text-lg">We're working hard to improve your experience!</p>
                    <p class="text-gray-400 text-sm mt-2">Please check back soon for updates.</p>
                </div>
                
                <div class="flex justify-center space-x-3">
                    <button onclick="closeConstructionModal()" class="px-4 py-2 bg-cyan-600 text-white rounded-lg hover:bg-cyan-700 transition border border-cyan-400" style="box-shadow: 0 0 15px rgba(0, 255, 255, 0.3);">
                        Got it
                    </button>
                    <a href="dashboard.php" class="px-4 py-2 bg-gray-700 text-white rounded-lg hover:bg-gray-600 transition border border-gray-500">
                        Go to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Tech World Development Site */
        .construction-site-container {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 220px;
            width: 100%;
            background: linear-gradient(135deg, #0a0a0a, #1a1a2e, #16213e);
            border-radius: 16px;
            overflow: hidden;
            border: 2px solid #00ffff;
            box-shadow: 0 0 20px rgba(0, 255, 255, 0.5), inset 0 0 20px rgba(0, 255, 255, 0.1);
            animation: techGlow 3s ease-in-out infinite;
        }

        /* Main Worker */
        .main-worker {
            position: relative;
            z-index: 10;
        }

        .construction-gif {
            width: 160px;
            height: 160px;
            object-fit: contain;
            border-radius: 12px;
            animation: workerPulse 2s ease-in-out infinite;
            filter: drop-shadow(0 0 10px #00ffff) brightness(1.2);
        }

        /* Additional Workers */
        .worker-2, .worker-3 {
            position: absolute;
            z-index: 5;
        }

        .worker-2 {
            top: 20px;
            right: 20px;
            animation: workerMove1 3s ease-in-out infinite;
        }

        .worker-3 {
            bottom: 20px;
            left: 20px;
            animation: workerMove2 2.5s ease-in-out infinite;
        }

        .worker-icon {
            font-size: 24px;
            animation: workerBounce 1.5s ease-in-out infinite;
            filter: drop-shadow(0 0 8px #00ffff);
        }

        /* Advanced Tech Equipment */
        .tool-1, .tool-2, .tool-3 {
            position: absolute;
            font-size: 20px;
            z-index: 3;
            filter: drop-shadow(0 0 6px #00ffff);
        }

        .tool-1 {
            top: 40px;
            left: 30px;
            animation: toolSwing1 1.2s ease-in-out infinite;
        }

        .tool-2 {
            top: 60px;
            right: 40px;
            animation: toolSwing2 1.4s ease-in-out infinite;
        }

        .tool-3 {
            bottom: 40px;
            right: 30px;
            animation: toolSwing3 1.6s ease-in-out infinite;
        }

        /* Progress Bar */
        .progress-bar {
            position: absolute;
            bottom: 10px;
            left: 20px;
            right: 20px;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00ffff, #0080ff, #00ffff);
            border-radius: 3px;
            animation: progressFill 4s ease-in-out infinite;
            box-shadow: 0 0 10px #00ffff;
        }

        /* Sound Waves */
        .sound-waves {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
        }

        .wave {
            position: absolute;
            border: 2px solid #00ffff;
            border-radius: 50%;
            opacity: 0.4;
            box-shadow: 0 0 10px #00ffff;
        }

        .wave-1 {
            width: 100px;
            height: 100px;
            top: -50px;
            left: -50px;
            animation: soundWave1 2s ease-out infinite;
        }

        .wave-2 {
            width: 140px;
            height: 140px;
            top: -70px;
            left: -70px;
            animation: soundWave2 2.5s ease-out infinite;
        }

        .wave-3 {
            width: 180px;
            height: 180px;
            top: -90px;
            left: -90px;
            animation: soundWave3 3s ease-out infinite;
        }

        /* Floating Tech Orbs */
        .tech-orb-1, .tech-orb-2, .tech-orb-3, .tech-orb-4 {
            position: absolute;
            width: 8px;
            height: 8px;
            background: #00ffff;
            border-radius: 50%;
            box-shadow: 0 0 10px #00ffff;
            z-index: 2;
        }

        .tech-orb-1 {
            top: 30px;
            left: 20px;
            animation: orbFloat1 3s ease-in-out infinite;
        }

        .tech-orb-2 {
            top: 50px;
            right: 25px;
            animation: orbFloat2 2.5s ease-in-out infinite;
        }

        .tech-orb-3 {
            bottom: 40px;
            left: 15px;
            animation: orbFloat3 3.5s ease-in-out infinite;
        }

        .tech-orb-4 {
            bottom: 60px;
            right: 20px;
            animation: orbFloat4 2.8s ease-in-out infinite;
        }

        /* Animations */
        @keyframes techGlow {
            0%, 100% { box-shadow: 0 0 20px rgba(0, 255, 255, 0.5), inset 0 0 20px rgba(0, 255, 255, 0.1); }
            50% { box-shadow: 0 0 30px rgba(0, 255, 255, 0.8), inset 0 0 30px rgba(0, 255, 255, 0.2); }
        }

        @keyframes workerPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes orbFloat1 {
            0%, 100% { transform: translateY(0px) translateX(0px); opacity: 0.7; }
            50% { transform: translateY(-15px) translateX(10px); opacity: 1; }
        }

        @keyframes orbFloat2 {
            0%, 100% { transform: translateY(0px) translateX(0px); opacity: 0.6; }
            50% { transform: translateY(-20px) translateX(-8px); opacity: 1; }
        }

        @keyframes orbFloat3 {
            0%, 100% { transform: translateY(0px) translateX(0px); opacity: 0.8; }
            50% { transform: translateY(-12px) translateX(15px); opacity: 1; }
        }

        @keyframes orbFloat4 {
            0%, 100% { transform: translateY(0px) translateX(0px); opacity: 0.5; }
            50% { transform: translateY(-18px) translateX(-12px); opacity: 1; }
        }

        @keyframes workerMove1 {
            0%, 100% { transform: translateX(0) translateY(0); }
            25% { transform: translateX(10px) translateY(-5px); }
            50% { transform: translateX(5px) translateY(-10px); }
            75% { transform: translateX(-5px) translateY(-5px); }
        }

        @keyframes workerMove2 {
            0%, 100% { transform: translateX(0) translateY(0); }
            33% { transform: translateX(-8px) translateY(5px); }
            66% { transform: translateX(8px) translateY(-3px); }
        }

        @keyframes workerBounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        @keyframes toolSwing1 {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(15deg); }
        }

        @keyframes toolSwing2 {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(-20deg); }
        }

        @keyframes toolSwing3 {
            0%, 100% { transform: rotate(0deg); }
            50% { transform: rotate(25deg); }
        }

        @keyframes progressFill {
            0% { width: 0%; }
            50% { width: 75%; }
            100% { width: 100%; }
        }

        @keyframes soundWave1 {
            0% { transform: scale(0.5); opacity: 0.8; }
            100% { transform: scale(1.2); opacity: 0; }
        }

        @keyframes soundWave2 {
            0% { transform: scale(0.3); opacity: 0.6; }
            100% { transform: scale(1.4); opacity: 0; }
        }

        @keyframes soundWave3 {
            0% { transform: scale(0.2); opacity: 0.4; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        /* Bouncy Text Animation */
        .bouncy-text {
            animation: bouncyBounce 2s ease-in-out infinite;
        }

        @keyframes bouncyBounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        /* Modal Animation */
        .construction-modal {
            animation: modalSlideIn 0.5s ease-out;
        }

        @keyframes modalSlideIn {
            0% { 
                transform: scale(0.8) translateY(-50px);
                opacity: 0;
            }
            100% { 
                transform: scale(1) translateY(0);
                opacity: 1;
            }
        }
    </style>

    <script>
        // Show construction modal on page load and auto-redirect
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('constructionModal').classList.remove('hidden');
            
            // Auto-redirect to dashboard after 3 seconds
            setTimeout(function() {
                window.location.href = 'dashboard.php';
            }, 3000);
        });

        // Close construction modal and redirect immediately
        function closeConstructionModal() {
            document.getElementById('constructionModal').classList.add('hidden');
            window.location.href = 'dashboard.php';
        }

        // Close modal when clicking outside and redirect
        document.getElementById('constructionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeConstructionModal();
            }
        });
    </script>
</body>
</html>
