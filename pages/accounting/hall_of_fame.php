<?php
// pages/accounting/hall_of_fame.php
require_once __DIR__ . '/../../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'accounting') {
    header("Location: ../sign-in.php");
    exit();
}

try {
    $hof_query = "SELECT h.id, h.user_id, h.title, h.card_bg_color, h.avatar_border, h.badge_name, h.badge_color, h.created_at, u.name as user_name, u.user_type, u.profile_photo FROM tbl_hof h LEFT JOIN tbluser u ON h.user_id = u.id ORDER BY h.created_at DESC";
    $hof_stmt = $conn->prepare($hof_query);
    $hof_stmt->execute();
    $hof_entries = $hof_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Hall of Fame database error: " . $e->getMessage());
    $hof_entries = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel ="icon" type="image/png" href"/projectasset/assets/img/corp.jpeg">
    <title>Hall of Fame - Accounting</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: #f5f6fa;
            min-height: 100vh;
        }
        .hof-container {
            display: flex;
            flex-wrap: wrap;
            gap: 2.5rem;
            margin-left: 256px;
            padding: 2.5rem 2rem 2rem 2rem;
        }
        .hof-left {
            background: linear-gradient(135deg, #ffb75e 0%, #ed8f03 100%);
            border-radius: 32px;
            padding: 2.5rem 2rem 2rem 2rem;
            min-width: 340px;
            max-width: 380px;
            flex: 1 1 340px;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
        }
        .hof-logo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        .hof-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #6b4f00;
            letter-spacing: 1px;
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .hof-subtitle {
            font-size: 2rem;
            font-weight: 700;
            color: #ffe066;
            letter-spacing: 1px;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .hof-desc {
            color: #222;
            font-size: 1.1rem;
            text-align: left;
            margin-top: 1rem;
        }
        .hof-right {
            flex: 4 1 600px;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .hof-header {
            font-size: 2.2rem;
            font-weight: 700;
            color: #6b4f00;
            margin-bottom: 2.5rem;
            align-self: flex-start;
            background: linear-gradient(90deg, #ffb75e 0%, #ed8f03 100%);
            padding: 0.5rem 2.5rem;
            border-radius: 2rem;
            box-shadow: 0 2px 8px rgba(44,62,80,0.08);
            display: inline-block;
        }
        .hof-cards-row {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
        }
        .hof-card {
            border-radius: 2rem;
            box-shadow: 0 4px 24px rgba(44,62,80,0.10);
            padding: 2.5rem 2rem 2rem 2rem;
            min-width: 260px;
            max-width: 320px;
            flex: 1 1 260px;
            background: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .hof-card[style*="background"] {
            color: #222;
        }
        .hof-card:hover {
            transform: translateY(-6px) scale(1.03);
            box-shadow: 0 12px 40px rgba(44,62,80,0.15);
        }
        .hof-badge-img {
            width: 90px;
            height: 90px;
            object-fit: contain;
            margin-bottom: 1.2rem;
            border-radius: 50%;
            border: 5px solid #fff;
            box-shadow: 0 2px 8px rgba(44,62,80,0.10);
        }
        .hof-card .hof-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #222;
            margin-bottom: 0.2rem;
        }
        .hof-card .hof-dept {
            font-size: 1.1rem;
            color: #3b82f6;
            margin-bottom: 1.1rem;
        }
        .hof-card .hof-badge {
            display: inline-block;
            font-size: 1rem;
            font-weight: 600;
            padding: 0.35rem 1.2rem;
            border-radius: 1.2rem;
            margin-top: 0.5rem;
            color: #fff;
            background: #222;
            box-shadow: 0 2px 8px rgba(44,62,80,0.10);
            font-style: italic;
        }
        @media (max-width: 1200px) {
            .hof-container { flex-direction: column; margin-left: 0; }
            .hof-left { max-width: 100%; margin-bottom: 2rem; }
            .hof-right { width: 100%; }
        }
        @media (max-width: 900px) {
            .hof-cards-row { flex-direction: column; align-items: center; }
            .hof-card { max-width: 100%; width: 100%; }
        }
        @media (max-width: 768px) {
            .hof-container { padding: 1.2rem 0.5rem; }
            .hof-header { font-size: 1.3rem; padding: 0.5rem 1.2rem; }
            .hof-title { font-size: 1.5rem; }
            .hof-subtitle { font-size: 1.2rem; }
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<div class="hof-container">
    <div class="hof-left">
        <img src="../../media/assetlogo.jpg" alt="AssetCorp Logo" class="hof-logo">
        <div class="hof-title">ASSETCORP</div>
        <div class="hof-subtitle">HALL OF FAME</div>
        <div class="hof-desc">
            The AssetCorp Hall of Fame recognizes individuals who have made outstanding contributions to our company. Hall of Fame members are selected for their excellence, dedication, and positive impact on our organization and community.
        </div>
    </div>
    <div class="hof-right">
        <div class="hof-header">Hall of Fame</div>
        <div class="hof-cards-row">
            <?php if (empty($hof_entries)): ?>
                <div class="no-data">
                    <i class="fas fa-trophy"></i>
                    <h3>No Achievements Yet</h3>
                    <p>No hall of fame entries have been added yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($hof_entries as $entry): ?>
                    <div class="hof-card" style="background: <?= $entry['card_bg_color'] ? htmlspecialchars($entry['card_bg_color']) : '#fff' ?>;">
                        <img src="<?= $entry['profile_photo'] ? '../../uploads/profile_photos/' . htmlspecialchars($entry['profile_photo']) : '../../media/assetlogo.jpg' ?>" alt="<?= htmlspecialchars($entry['user_name'] ?? 'User') ?>'s Profile" class="hof-badge-img" style="border-color: <?= $entry['avatar_border'] ? htmlspecialchars($entry['avatar_border']) : '#fff' ?>;">
                        <div class="hof-name"><?= htmlspecialchars($entry['user_name'] ?? 'N/A') ?></div>
                        <div class="hof-dept"><?= htmlspecialchars($entry['user_type'] ?? 'N/A') ?></div>
                        <?php if ($entry['badge_name']): ?>
                            <div class="hof-badge" style="background: <?= $entry['badge_color'] ? htmlspecialchars($entry['badge_color']) : '#222' ?>;">
                                "<?= htmlspecialchars($entry['badge_name']) ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html> 