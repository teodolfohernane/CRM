<?php
session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';


if (!has_access('system_settings')) {
    header("Location: forbidden.view.php");
    exit();
}

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: sign-in.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM tbladmin WHERE id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

function getSystemSetting($conn, $key, $default = '')
{
    $stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function setSystemSetting($conn, $key, $value)
{
    $stmt = $conn->prepare(
        "INSERT INTO tblsystem_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->execute([$key, $value]);
}

$settings_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quotes'])) {
        $quote = trim($_POST['quote_of_the_day']);
        $author = trim($_POST['quote_author']);

        $quote_bg_url = '';
        if (isset($_FILES['quote_bg_file']) && $_FILES['quote_bg_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/quote-bg/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_tmp = $_FILES['quote_bg_file']['tmp_name'];
            $file_name = basename($_FILES['quote_bg_file']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($file_ext, $allowed_ext)) {
                $new_name = 'quote_bg_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_name;
                if (move_uploaded_file($file_tmp, $target_path)) {
                    $quote_bg_url = $target_path;
                }
            }
        } elseif (isset($_POST['use_default_bg'])) {
            $quote_bg_url = '';
        } else {
            $quote_bg_url = isset($_POST['current_quote_bg_url']) ? $_POST['current_quote_bg_url'] : '';
        }

        $conn->exec("DELETE FROM tblquote");
        $stmt = $conn->prepare("INSERT INTO tblquote (quote, author, image) VALUES (?, ?, ?)");
        $stmt->execute([$quote, $author, $quote_bg_url]);
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }

    if (isset($_POST['update_general'])) {
        if (isset($_POST['company_name'])) {
            setSystemSetting($conn, 'company_name', trim($_POST['company_name']));
        }
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/system-settings/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_tmp = $_FILES['logo_file']['tmp_name'];
            $file_name = basename($_FILES['logo_file']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($file_ext, $allowed_ext)) {
                $new_name = 'logo_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_name;
                if (move_uploaded_file($file_tmp, $target_path)) {
                    setSystemSetting($conn, 'logo_url', $target_path);
                }
            }
        }
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }
}

$logo_url = getSystemSetting($conn, 'logo_url', '');

$latest_quote = [
    'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
    'author' => 'Albert Schweitzer',
    'image' => ''
];
$stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
if ($row = $stmt->fetch()) {
    $latest_quote = $row;
}

function logoPreview($logo_url)
{
    if ($logo_url && file_exists($logo_url)) {
        return '<img src="' . htmlspecialchars($logo_url) . '" alt="Logo" style="max-height:60px;">';
    }
    return '<span class="text-muted">No logo uploaded</span>';
}

function quoteBgPreview($quote_bg_url)
{
    if ($quote_bg_url && file_exists($quote_bg_url)) {
        return '<img src="' . htmlspecialchars($quote_bg_url) . '" alt="Quote Background" style="max-height:60px;">';
    }
    return '<span class="text-muted">No background uploaded</span>';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>System Settings Management</title>
    <?php include 'includes/header_includes.php'; ?>
    <style>
        .quote-preview {
            position: relative;
            width: 100%;
            max-width: 500px;
            min-height: 180px;
            background: #222;
            color: #fff;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quote-preview-bg {
            position: absolute;
            inset: 0;
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            width: 100%;
            height: 100%;
            opacity: 0.5;
            z-index: 1;
        }

        .quote-preview-content {
            position: relative;
            z-index: 2;
            padding: 2rem;
            width: 100%;
        }

        .quote-preview .quote-text {
            font-size: 1.2rem;
            font-style: italic;
        }

        .quote-preview .quote-author {
            font-size: 1rem;
            margin-top: 1rem;
            font-weight: 500;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>
        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4 class="mb-3"><i class="fas fa-cogs me-2"></i>System Settings</h4>
                            <?php if ($settings_message): ?>
                                <div class="alert alert-success"><?php echo htmlspecialchars($settings_message); ?></div>
                            <?php endif; ?>
                            <ul class="nav nav-tabs mb-3" id="settingsTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="quotes-tab" data-bs-toggle="tab"
                                        data-bs-target="#quotes" type="button" role="tab" aria-controls="quotes"
                                        aria-selected="true">
                                        Quotes
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="general-tab" data-bs-toggle="tab"
                                        data-bs-target="#general" type="button" role="tab" aria-controls="general"
                                        aria-selected="false">
                                        General
                                    </button>
                                </li>
                            </ul>
                            <div class="tab-content" id="settingsTabContent">
                                <div class="tab-pane fade show active" id="quotes" role="tabpanel"
                                    aria-labelledby="quotes-tab">
                                    <form method="POST" enctype="multipart/form-data" class="mb-4">
                                        <input type="hidden" name="current_quote_bg_url"
                                            value="<?php echo htmlspecialchars($latest_quote['image']); ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Quote of the Day</label>
                                            <textarea name="quote_of_the_day" class="form-control"
                                                required><?php echo htmlspecialchars($latest_quote['quote']); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Quote Author</label>
                                            <input type="text" name="quote_author" class="form-control"
                                                value="<?php echo htmlspecialchars($latest_quote['author']); ?>"
                                                required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Quote Background Image</label><br>
                                            <?php echo quoteBgPreview($latest_quote['image']); ?><br>
                                            <input type="file" name="quote_bg_file" accept=".jpg,.jpeg,.png,.gif,.webp"
                                                class="form-control mt-2">
                                            <small class="text-muted">Allowed: jpg, jpeg, png, gif, webp</small>
                                            <?php if ($latest_quote['image']): ?>
                                                <div class="form-check mt-2">
                                                    <input class="form-check-input" type="checkbox" name="use_default_bg"
                                                        value="1" id="useDefaultBg">
                                                    <label class="form-check-label" for="useDefaultBg">
                                                        Use default background (remove current)
                                                    </label>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <button type="submit" name="update_quotes" class="btn btn-primary">Save
                                            Quote</button>
                                    </form>
                                    <div>
                                        <label class="form-label">Preview:</label>
                                        <div class="quote-preview" id="quotePreview">
                                            <?php if ($latest_quote['image'] && file_exists($latest_quote['image'])): ?>
                                                <div class="quote-preview-bg" id="quotePreviewBg"
                                                    style="background-image: url('<?php echo htmlspecialchars($latest_quote['image']); ?>');">
                                                </div>
                                            <?php else: ?>
                                                <div class="quote-preview-bg" id="quotePreviewBg"
                                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                </div>
                                            <?php endif; ?>
                                            <div class="quote-preview-content">
                                                <div class="quote-text" id="quotePreviewText">
                                                    "<?php echo htmlspecialchars($latest_quote['quote']); ?>"
                                                </div>
                                                <div class="quote-author" id="quotePreviewAuthor">-
                                                    <?php echo htmlspecialchars($latest_quote['author']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="general" role="tabpanel" aria-labelledby="general-tab">
                                    <form method="POST" enctype="multipart/form-data" class="mb-4">
                                        <div class="mb-3">
                                            <label class="form-label">Company Name</label>
                                            <input type="text" name="company_name" class="form-control"
                                                value="<?php echo htmlspecialchars(getSystemSetting($conn, 'company_name', '')); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">System Logo</label><br>
                                            <?php echo logoPreview($logo_url); ?><br>
                                            <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.gif,.webp"
                                                class="form-control mt-2">
                                            <small class="text-muted">Allowed: jpg, jpeg, png, gif, webp</small>
                                        </div>
                                        <button type="submit" name="update_general" class="btn btn-primary">Save
                                            General</button>
                                    </form>
                                    <hr>
                                    <div class="alert alert-info mb-0">
                                        <strong>Coming Soon:</strong> Other system settings management forms will be
                                        available in a future update.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="footer pt-3">
                <div class="container-fluid">
                    <div class="row align-items-center justify-content-lg-between">
                        <div class="col-lg-6 mb-lg-0 mb-4">
                            <div class="copyright text-center text-sm text-muted text-lg-start">
                                ©
                                <script>
                                    document.write(new Date().getFullYear())
                                </script> System Settings Management
                            </div>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const quoteInput = document.querySelector('textarea[name="quote_of_the_day"]');
            const authorInput = document.querySelector('input[name="quote_author"]');
            const previewText = document.getElementById('quotePreviewText');
            const previewAuthor = document.getElementById('quotePreviewAuthor');
            const bgInput = document.querySelector('input[name="quote_bg_file"]');
            const previewBg = document.getElementById('quotePreviewBg');

            if (quoteInput && previewText) {
                quoteInput.addEventListener('input', function () {
                    previewText.textContent = '"' + this.value + '"';
                });
            }
            if (authorInput && previewAuthor) {
                authorInput.addEventListener('input', function () {
                    previewAuthor.textContent = '- ' + this.value;
                });
            }
            if (bgInput && previewBg) {
                bgInput.addEventListener('change', function (e) {
                    if (e.target.files && e.target.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function (ev) {
                            previewBg.style.backgroundImage = 'url(' + ev.target.result + ')';
                        };
                        reader.readAsDataURL(e.target.files[0]);
                    }
                });
            }
        });
    </script>
</body>

</html>