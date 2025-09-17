<?php
session_start();
require_once 'config/db_connect.php';

// Fetch users with birthdays
$users = $conn->query("SELECT id, name, department, birthdate, email, profile_photo FROM tbluser WHERE birthdate IS NOT NULL AND birthdate != '0000-00-00' ORDER BY MONTH(birthdate), DAY(birthdate)")->fetchAll(PDO::FETCH_ASSOC);

// Fetch templates
$templates = $conn->query("SELECT * FROM birthday_templates ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch posted greetings
$greetings = $conn->query("SELECT b.*, u.name as celebrant_name, u.profile_photo, u.department FROM birthdays b LEFT JOIN tbluser u ON b.user_id = u.id ORDER BY b.scheduled_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Error/success messages
$msg = $_GET['msg'] ?? '';
$error = '';
$success = '';
if ($msg === 'empty_fields')
    $error = "Greeting message cannot be empty.";
if ($msg === 'invalid_image')
    $error = "Invalid image file.";
if ($msg === 'added')
    $success = "Birthday greeting posted!";
if ($msg === 'updated')
    $success = "Birthday greeting updated!";
if ($msg === 'deleted')
    $success = "Birthday greeting deleted!";
if ($msg === 'scheduled')
    $success = "Birthday greeting scheduled!";

// Helper: format date
function formatDate($date)
{
    return date('M d, Y h:i A', strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <?php include 'includes/header_includes.php'; ?>
    <title>Birthday Greetings Management</title>
    <style>
        .btn-bday {
            background-color: #ec4899 !important;
            color: #fff !important;
            border: none !important;
        }

        .btn-bday:hover,
        .btn-bday:focus {
            background-color: #db2777 !important;
            color: #fff !important;
        }

        .profile-thumb {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid #eee;
        }

        .greeting-img-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .template-thumb {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .modal-lg-custom {
            max-width: 650px;
        }

        .badge-birthday {
            background: #ec4899;
        }

        .preview-card {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 16px;
            background: #fff0f6;
            position: relative;
            min-height: 180px;
            overflow: hidden;
            color: #222;
        }

        .preview-card.with-bg {
            background-size: cover !important;
            background-repeat: no-repeat !important;
            background-position: center !important;
            color: #fff;
            text-shadow: 0 1px 4px #0007;
        }

        .preview-card .assetcorp-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: #fff;
            border-radius: 50%;
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px #0002;
            border: 2px solid #ec4899;
        }

        .preview-card .assetcorp-badge img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }

        .preview-card .profile-thumb {
            border: 2px solid #fff;
            box-shadow: 0 2px 8px #0003;
        }

        .preview-card .preview-destinations {
            margin-top: 12px;
        }

        .preview-card .preview-destinations .badge {
            margin-right: 6px;
            background: #f3e8ff;
            color: #7c3aed;
            font-size: 0.95em;
        }

        .destination-checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        .destination-checkbox {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid #eee;
            background: #f9f9f9;
            cursor: pointer;
            min-width: 160px;
            margin-bottom: 6px;
            transition: background 0.2s, border 0.2s;
        }

        .destination-checkbox input[type="checkbox"] {
            margin-right: 6px;
        }

        .destination-checkbox input[type="checkbox"]:checked+.fa {
            color: #ec4899;
        }

        .destination-checkbox input[type="checkbox"]:checked~span {
            font-weight: bold;
            color: #db2777;
        }

        .destination-checkbox input[type="checkbox"]:focus-visible {
            outline: 2px solid #ec4899;
        }

        .destination-icon {
            font-size: 1.2em;
            min-width: 22px;
        }

        .preview-destinations {
            margin-top: 8px;
        }

        .preview-destinations .destination-icon {
            margin-right: 4px;
        }

        .preview-destinations .badge {
            margin-right: 6px;
            background: #f3e8ff;
            color: #7c3aed;
            font-size: 0.95em;
        }
    </style>
</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include 'includes/header_includes.php'; ?>
    <?php include 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>

    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <?php include 'includes/header.php'; ?>

        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="hero">
                    <h2>Manage Birthday</h2>
                    <p class="mb-0">
                        Manage all birthdays in your organization.
                    </p>
                </div>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="mb-3 d-flex justify-content-between align-items-center">
                <button class="btn btn-bday" data-bs-toggle="modal" data-bs-target="#addBirthdayModal">
                    <i class="fas fa-plus me-2"></i>Post A Birthday
                </button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#manageTemplatesModal">
                    <i class="fas fa-images me-2"></i>Manage Templates
                </button>
            </div>

            <div class="card mb-4">
                <div class="card-header pb-0">
                    <h6>Birthday Greetings</h6>
                </div>
                <div class="card-body px-0 pt-0 pb-2">
                    <div class="table-responsive p-0">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                        Celebrant</th>
                                    <th
                                        class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                        Greeting</th>
                                    <th
                                        class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                        Image</th>
                                    <th
                                        class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">
                                        Destination</th>
                                    <th
                                        class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                        Scheduled</th>
                                    <th
                                        class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                        Status</th>
                                    <th
                                        class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                        Points</th>
                                    <th
                                        class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($greetings)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            <p class="text-secondary text-xs font-weight-bold">No greetings posted yet.</p>
                                        </td>
                                    </tr>
                                <?php else:
                                    foreach ($greetings as $g): ?>
                                        <tr>
                                            <td>
                                                <?php if ($g['profile_photo']): ?>
                                                    <img src="../../uploads/profile/<?php echo htmlspecialchars($g['profile_photo']); ?>"
                                                        class="profile-thumb me-2" alt="Profile">
                                                <?php endif; ?>
                                                <span
                                                    class="text-dark font-weight-bold"><?php echo htmlspecialchars($g['celebrant_name']); ?></span>
                                                <br>
                                                <span
                                                    class="text-secondary text-xs"><?php echo htmlspecialchars($g['department']); ?></span>
                                            </td>
                                            <td
                                                style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                <span title="<?php echo htmlspecialchars($g['greeting']); ?>">
                                                    <?php
                                                    $greeting = htmlspecialchars($g['greeting']);
                                                    if (mb_strlen($g['greeting']) > 40) {
                                                        echo mb_substr($greeting, 0, 40) . '...';
                                                    } else {
                                                        echo $greeting;
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($g['image']): ?>
                                                    <img src="../../uploads/birthdays/<?php echo htmlspecialchars($g['image']); ?>"
                                                        class="greeting-img-thumb" alt="Greeting Image">
                                                <?php else: ?>
                                                    <img src="../../media/asset-corp.png" class="greeting-img-thumb"
                                                        alt="Default Image">
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-gradient-info"><?php echo htmlspecialchars($g['destination']); ?></span>
                                            </td>
                                            <td class="align-middle text-center">
                                                <span
                                                    class="text-secondary text-xs font-weight-bold"><?php echo formatDate($g['scheduled_at']); ?></span>
                                            </td>
                                            <td class="align-middle text-center">
                                                <?php if ($g['status'] == 'posted'): ?>
                                                    <span class="badge bg-success">Posted</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Scheduled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <?php if ($g['points_awarded']): ?>
                                                    <span class="badge bg-primary">
                                                        <img src="../media/asset-corp.png" alt="Asset Corp Badge"
                                                            style="width:20px;height:20px;border-radius:50%;vertical-align:middle;">
                                                        Asset Corp Badge
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                        data-bs-target="#editBirthdayModal<?php echo $g['id']; ?>" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="process/process_birthday.php?action=delete&id=<?php echo $g['id']; ?>"
                                                        class="btn btn-sm btn-danger" title="Delete"
                                                        onclick="return confirm('Delete this greeting?');">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <!-- Edit Modal ... (keep your existing modal code here) -->
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add Birthday Modal -->
            <div class="modal fade" id="addBirthdayModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-lg-custom">
                    <div class="modal-content">
                        <form action="process/process_birthday.php" method="POST" enctype="multipart/form-data"
                            id="addBirthdayForm">
                            <input type="hidden" name="action" value="add">
                            <div class="modal-header">
                                <h5 class="modal-title">Post a Birthday Greeting</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-2">
                                    <label class="form-label">Celebrant</label>
                                    <select name="user_id" class="form-select" id="celebrantSelect" required>
                                        <option value="">-- Select User --</option>
                                        <?php foreach ($users as $u): ?>
                                            <option value="<?php echo $u['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($u['name']); ?>"
                                                data-photo="<?php echo htmlspecialchars($u['profile_photo']); ?>">
                                                <?php echo htmlspecialchars($u['name']); ?>
                                                (<?php echo htmlspecialchars($u['department']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Greeting Message</label>
                                    <textarea name="greeting" class="form-control" rows="3" id="greetingInput"
                                        required></textarea>
                                    <div class="form-text">
                                        <a href="#" id="autoGenerateBtn">Auto-generate message</a>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Choose Template</label>
                                    <div class="d-flex flex-wrap gap-2" id="templateRadioGroup">
                                        <?php foreach ($templates as $t): ?>
                                            <div class="form-check">
                                                <input class="form-check-input template-radio" type="radio"
                                                    name="template_id" id="template<?php echo $t['id']; ?>"
                                                    value="<?php echo $t['id']; ?>"
                                                    data-bg="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>">
                                                <label class="form-check-label" for="template<?php echo $t['id']; ?>">
                                                    <?php if ($t['image']): ?>
                                                        <img src="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                                            class="template-thumb">
                                                    <?php endif; ?>
                                                    <span class="small"><?php echo htmlspecialchars($t['title']); ?></span>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="form-check">
                                            <input class="form-check-input template-radio" type="radio"
                                                name="template_id" id="templateNone" value="" checked data-bg="">
                                            <label class="form-check-label" for="templateNone">None</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Image/GIF</label>
                                    <input type="file" name="image" class="form-control" accept="image/*,image/gif">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Destination</label>
                                    <div class="destination-checkbox-group">
                                        <label class="destination-checkbox">
                                            <input type="checkbox" name="destination[]" value="Announcement Board">
                                            <i class="fas fa-bullhorn destination-icon"></i>
                                            <span>Announcement Board</span>
                                        </label>
                                        <label class="destination-checkbox">
                                            <input type="checkbox" name="destination[]" value="Group Chat">
                                            <i class="fas fa-comments destination-icon"></i>
                                            <span>Group Chat</span>
                                        </label>
                                        <label class="destination-checkbox">
                                            <input type="checkbox" name="destination[]" value="Dashboard Banner">
                                            <i class="fas fa-tv destination-icon"></i>
                                            <span>Dashboard Banner</span>
                                        </label>
                                        <label class="destination-checkbox">
                                            <input type="checkbox" name="destination[]" value="Email">
                                            <i class="fas fa-envelope destination-icon"></i>
                                            <span>Email</span>
                                        </label>
                                        <label class="destination-checkbox">
                                            <input type="checkbox" name="destination[]" value="SMS">
                                            <i class="fas fa-sms destination-icon"></i>
                                            <span>SMS</span>
                                        </label>
                                    </div>
                                    <div class="form-text">Select one or more destinations.</div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Schedule</label>
                                    <input type="datetime-local" name="scheduled_at" class="form-control"
                                        value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Award Badge?</label>
                                    <select name="points_awarded" class="form-select" id="pointsAwardedSelect">
                                        <option value="0">No</option>
                                        <option value="1">Yes</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <button type="button" class="btn btn-outline-primary" id="previewBtn">Preview
                                        Post</button>
                                </div>
                                <div id="previewArea" class="mt-3"></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Post Greeting</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Manage Templates Modal -->
            <div class="modal fade" id="manageTemplatesModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-lg-custom">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Birthday Greeting Templates</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form action="process/process_birthday.php" method="POST" enctype="multipart/form-data"
                                class="mb-3">
                                <input type="hidden" name="action" value="add_template">
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <input type="text" name="title" class="form-control"
                                            placeholder="Template Title" required>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="file" name="image" class="form-control" accept="image/*,image/gif">
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" class="btn btn-success w-100"><i class="fas fa-plus"></i>
                                            Add
                                            Template</button>
                                    </div>
                                </div>
                            </form>
                            <div class="row">
                                <?php foreach ($templates as $t): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="card">
                                            <?php if ($t['image']): ?>
                                                <img src="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                                    class="card-img-top template-thumb">
                                            <?php endif; ?>
                                            <div class="card-body p-2">
                                                <b><?php echo htmlspecialchars($t['title']); ?></b>
                                                <form action="process/process_birthday.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="delete_template">
                                                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger float-end"
                                                        onclick="return confirm('Delete this template?');"><i
                                                            class="fas fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <script>
            // Auto-generate greeting
            document.getElementById('autoGenerateBtn').addEventListener('click', function (e) {
                e.preventDefault();
                var select = document.getElementById('celebrantSelect');
                var name = select.options[select.selectedIndex]?.getAttribute('data-name') || 'the celebrant';
                var msg = "Happy Birthday, " + name + "! 🎉 Wishing you a fantastic year ahead from all of us!";
                document.getElementById('greetingInput').value = msg;
            });

            // Preview post
            function updatePreview() {
                var select = document.getElementById('celebrantSelect');
                var name = select.options[select.selectedIndex]?.getAttribute('data-name') || '';
                var photo = select.options[select.selectedIndex]?.getAttribute('data-photo') || '';
                var greeting = document.getElementById('greetingInput').value;
                var templateRadio = document.querySelector('input[name="template_id"]:checked');
                var templateBg = templateRadio ? templateRadio.getAttribute('data-bg') : '';
                var destinations = [];
                document.querySelectorAll('input[name="destination[]"]:checked').forEach(function (el) {
                    destinations.push(el.value);
                });
                var badge = document.getElementById('pointsAwardedSelect').value;

                // Map for icons
                var destIcons = {
                    "Announcement Board": '<i class="fas fa-bullhorn destination-icon"></i>',
                    "Group Chat": '<i class="fas fa-comments destination-icon"></i>',
                    "Dashboard Banner": '<i class="fas fa-tv destination-icon"></i>',
                    "Email": '<i class="fas fa-envelope destination-icon"></i>',
                    "SMS": '<i class="fas fa-sms destination-icon"></i>'
                };

                var preview = '<div class="preview-card' + (templateBg ? ' with-bg' : '') + '" ' +
                    (templateBg ? 'style="background-image:url(' + templateBg + ');"' : '') + '>';
                if (badge == "1") {
                    preview += '<div class="assetcorp-badge"><img src="../media/asset-corp.png" alt="Asset Corp Badge"></div>';
                }
                if (photo) preview += '<img src="../uploads/profile/' + photo + '" class="profile-thumb mb-2"><br>';
                preview += '<b>' + name + '</b><br>';
                preview += '<p style="margin-top:8px;">' + greeting.replace(/\n/g, "<br>") + '</p>';
                if (destinations.length > 0) {
                    preview += '<div class="preview-destinations">';
                    destinations.forEach(function (dest) {
                        preview += '<span class="badge">' + (destIcons[dest] || '') + ' ' + dest + '</span>';
                    });
                    preview += '</div>';
                }
                preview += '</div>';
                document.getElementById('previewArea').innerHTML = preview;
            }

            document.getElementById('previewBtn').addEventListener('click', updatePreview);

            // Live update preview on template, badge, or greeting change
            document.querySelectorAll('.template-radio').forEach(function (el) {
                el.addEventListener('change', updatePreview);
            });
            document.getElementById('pointsAwardedSelect').addEventListener('change', updatePreview);
            document.getElementById('greetingInput').addEventListener('input', updatePreview);
            document.getElementById('celebrantSelect').addEventListener('change', updatePreview);
            document.querySelectorAll('input[name="destination[]"]').forEach(function (el) {
                el.addEventListener('change', updatePreview);
            });
        </script>
</body>

</html>