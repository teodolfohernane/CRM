<?php
// pages/dispatch/hall_of_fame.view.php
// Dispatch Hall of Fame - View Only (fetches from admin data)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db_connect.php';

// Check if user is logged in as dispatch
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'dispatch') {
    header("Location: ../sign-in.php");
    exit();
}

// Fetch Hall of Fame entries from the same database (read-only)
$hof_entries = [];
try {
    $res = $conn->query("SELECT h.*, u.name, u.department, u.profile_photo FROM tbl_hof h JOIN tbluser u ON h.user_id = u.id ORDER BY h.created_at DESC");
    while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
        $hof_entries[] = $row;
    }
} catch (Exception $e) {
    // Handle error silently - just show empty state
    error_log("Hall of Fame fetch error: " . $e->getMessage());
}

// Fetch current dispatch user info for sidebar
$user_name = '';
$user_email = '';
$profile_photo = '';
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT name, email, profile_photo FROM tbluser WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $user_name = $user['name'];
        $user_email = $user['email'];
        $profile_photo = $user['profile_photo'];
    }
}
if (!$profile_photo) {
    $profile_photo = 'https://ui-avatars.com/api/?name=' . urlencode($user_name ?: 'User');
} else {
    $profile_photo = '../../uploads/profile_photos/' . $profile_photo;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/projectasset/assets/img/corp.jpeg">
    <title>Hall of Fame - Dispatch</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .sidebar {
            min-height: 100vh;
            background: #232946;
            color: #fff;
            padding: 2rem 1rem 1rem 1rem;
            box-shadow: 2px 0 16px rgba(35, 41, 70, 0.08);
            border-top-right-radius: 32px;
            border-bottom-right-radius: 32px;
        }

        .sidebar .sidebar-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            color: #eebbc3;
            letter-spacing: 1px;
        }

        .sidebar .nav-link {
            color: #b8c1ec;
            font-weight: 500;
            margin-bottom: 1.2rem;
            border-radius: 12px;
            transition: background 0.2s, color 0.2s;
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: linear-gradient(90deg, #eebbc3 0%, #a3cef1 100%);
            color: #232946;
        }

        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }

        .company-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            margin-right: 0.75rem;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.10);
        }

        .hero-header {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 2.5rem 2rem 2rem 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 0.5rem;
        }

        .hero-welcome {
            font-size: 1.2rem;
            color: #4f5d75;
            font-weight: 500;
        }

        /* Hall of Fame specific styles */
        .hof-main-board {
            display: flex;
            flex-wrap: wrap;
            gap: 0;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            overflow: hidden;
        }

        .hof-side-panel {
            background: linear-gradient(135deg, rgba(255, 183, 77, 1) 0%, rgba(255, 94, 98, 0.85) 100%) !important;
            color: #7c5a00;
            min-width: 340px;
            max-width: 400px;
            flex: 0 0 340px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 3rem 2rem 2rem 2rem;
            position: relative;
            z-index: 2;
        }

        .hof-side-panel .company-logo {
            width: 150px;
            height: 150px;
            object-fit: contain;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.13);
            margin-bottom: 1.5rem;
            border: 3px solid #fff;
        }

        .hof-side-panel .side-title {
            font-size: 2.5rem;
            font-weight: 900;
            letter-spacing: 2px;
            margin-bottom: 0rem;
            text-transform: uppercase;
            line-height: 1.1;
        }

        .hof-side-panel .side-sub {
            font-size: 2rem;
            font-weight: 700;
            color: #ffd700;
            margin-bottom: 2rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .hof-side-panel .side-desc {
            font-size: 1.05rem;
            color: #000;
            margin-bottom: 2rem;
            margin-top: 1.5rem;
            line-height: 1.5;
            text-align: left;
            opacity: 0.95;
        }

        .hof-board-panel {
            flex: 1 1 0;
            background: transparent;
            padding: 2.5rem 1rem 2rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            min-width: 0;
        }

        .hof-board-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #222;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.13);
            background: linear-gradient(135deg,rgba(255,183,77,1) 0%,rgba(255,94,98,0.85) 100%)!important;
            box-shadow: 0 2px 8px rgba(60,72,100,0.07);
            color: #7c5a00;
            font-size: 2rem;
            font-weight: 900;
            padding: 0.4em 2em;
            border-radius: 2em;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            letter-spacing: 2px;
            border: 2px solid #ffe082;
            text-shadow: 0 2px 8px rgba(255,255,255,0.13);
            text-align: center;
            margin: -2.5rem auto 2rem auto;
        }

        .hof-board-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2.2rem 1.5rem;
            width: 100%;
            justify-items: center;
        }

        .hof-card {
            background: var(--hof-card-gradient, #fff);
            border-radius: 1.2rem;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.10);
            border: none;
            width: 280px;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow: hidden;
            padding: 1.2rem 1rem 1.5rem 1rem;
            position: relative;
            min-height: 320px;
            transition: transform 0.18s;
        }

        .hof-card:hover {
            transform: translateY(-6px) scale(1.03);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.13);
        }

        .hof-card-img-wrap {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 0.7rem auto;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            overflow: visible;
            background: none !important;
            border: none;
        }

        .hof-card-avatar-border {
            position: absolute;
            left: 0;
            top: 0;
            width: 120px;
            height: 120px;
            z-index: 1;
            pointer-events: none;
        }

        .hof-card-img {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            transform: translate(-50%, -50%);
            z-index: 2;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.10);
        }

        .hof-card-label {
            font-weight: 800;
            font-size: 1rem;
            color: #222;
            margin-bottom: 0.2rem;
            text-align: center;
            letter-spacing: 0.5px;
            text-transform: capitalize;
        }

        .hof-card-title {
            font-size: .9rem;
            color: var(--hof-card-color, #007bff);
            margin-bottom: 1rem;
            font-weight: 600;
            text-align: center;
            letter-spacing: 0.2px;
        }

        .hof-card-category-badge {
            display: block;
            margin: 0.7rem auto 0 auto;
            background: var(--hof-card-badge, #007bff);
            color: #fff;
            font-size: 0.7rem;
            font-style: italic;
            font-weight: 400;
            border-radius: 1rem;
            padding: 0.18rem 0.8rem;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
            text-transform: none;
            text-align: center;
            max-width: 100%;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
                padding: 1rem;
                border-radius: 0 0 24px 24px;
            }

            .hero-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .hof-main-board {
                flex-direction: column;
            }

            .hof-side-panel {
                border-radius: 0;
                min-width: 0;
                max-width: 100%;
                width: 100%;
                flex: none;
                margin-bottom: 0;
                padding: 2rem 1rem 1.5rem 1rem;
            }

            .hof-board-panel {
                padding: 1.5rem 0.5rem 2rem 0.5rem;
            }

            .hof-board-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 1.2rem 0.5rem;
            }
        }

        @media (max-width: 600px) {
            .hof-board-grid {
                grid-template-columns: 1fr;
                gap: 1.2rem 0.5rem;
            }

            .hof-card {
                width: 100%;
                max-width: 280px;
            }
        }
    </style>
</head>

<body>
    <!-- Message Notification Bar -->
    <?php include 'includes/message_notification.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php include __DIR__ . '/includes/quote_of_the_day.php'; ?>
                
                <!-- Hero Header -->
                <div class="hero-header mb-4 mt-4">
                    <img src="https://cdn-icons-png.flaticon.com/512/1048/1048314.png" alt="Company Logo" class="company-logo">
                    <div>
                        <div class="hero-title">Hall of Fame</div>
                        <div class="hero-welcome">Celebrating Excellence at AssetCorp</div>
                    </div>
                </div>

                <!-- Hall of Fame Board -->
                <div class="hof-main-board">
                    <div class="hof-side-panel">
                        <img src="../../media/assetlogo-removebg-preview.png" class="company-logo" alt="AssetCorp Logo">
                        <div class="side-title">ASSETCORP</div>
                        <div class="side-sub">HALL OF FAME</div>
                        <div class="side-desc">
                            The AssetCorp Hall of Fame recognizes individuals who have made outstanding contributions to our company.
                            Hall of Fame members are selected for their excellence, dedication, and positive impact on our organization
                            and community.
                        </div>
                    </div>
                    <div class="hof-board-panel">
                        <div class="hof-board-title">
                            Hall of Fame
                        </div>
                        
                        <?php if (empty($hof_entries)): ?>
                            <div class="empty-state">
                                <i class="fas fa-trophy"></i>
                                <h4>No Hall of Fame Entries Yet</h4>
                                <p>Check back later to see our outstanding team members!</p>
                            </div>
                        <?php else: ?>
                            <div class="hof-board-grid">
                                <?php foreach ($hof_entries as $entry): ?>
                                    <div class="hof-card"
                                        style="--hof-card-gradient: <?= htmlspecialchars($entry['card_bg_color']) ?>; --hof-card-color: <?= htmlspecialchars($entry['badge_color']) ?>; --hof-card-badge: <?= htmlspecialchars($entry['badge_color']) ?>;">
                                        
                                        <div class="hof-card-img-wrap">
                                            <?php if ($entry['avatar_border']): ?>
                                                <img src="<?= htmlspecialchars($entry['avatar_border']) ?>" class="hof-card-avatar-border" alt="Border">
                                            <?php endif; ?>
                                            <img src="<?= htmlspecialchars($entry['profile_photo'] ?: '../../media/assetlogo-removebg-preview.png') ?>"
                                                class="hof-card-img" alt="<?= htmlspecialchars($entry['name']) ?>">
                                        </div>
                                        <div class="hof-card-label"><?= htmlspecialchars($entry['name']) ?></div>
                                        <div class="hof-card-title"><?= htmlspecialchars($entry['department']) ?></div>
                                        <span class="hof-card-category-badge" style="background:<?= htmlspecialchars($entry['badge_color']) ?>">
                                            "<?= htmlspecialchars($entry['badge_name']) ?>"
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add click animations to cards
        document.querySelectorAll('.hof-card').forEach(card => {
            card.addEventListener('click', function() {
                // Add a brief animation effect
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    </script>
</body>

</html> 