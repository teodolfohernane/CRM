<?php

session_start();
require_once 'config/db_connect.php';
require_once 'helper/user_access.php';
require_once 'helper/theme.php';


// Check user access
if (!has_access('announcement')) {
    header("Location: forbidden.view.php");
    exit();
}


// Security: Only allow logged-in admin
if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['user_type']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: sign-in.php");
    exit();
}

// Fetch users with birthdays
$users = $conn->query("SELECT id, name, department, birthdate, email, profile_photo FROM tbluser WHERE birthdate IS NOT NULL AND birthdate != '0000-00-00' ORDER BY MONTH(birthdate), DAY(birthdate)")->fetchAll(PDO::FETCH_ASSOC);

// Find users with upcoming birthdays (next 7 days)
$upcoming_birthdays = [];
$today = new DateTime();
foreach ($users as $u) {
    if (!$u['birthdate'])
        continue;
    $bday = DateTime::createFromFormat('Y-m-d', $u['birthdate']);
    if (!$bday)
        continue;
    $bday_this_year = DateTime::createFromFormat('Y-m-d', $today->format('Y') . '-' . $bday->format('m-d'));
    if ($bday_this_year < $today) {
        $bday_this_year->modify('+1 year');
    }
    $interval = $today->diff($bday_this_year)->days;
    if ($interval <= 7) {
        $upcoming_birthdays[] = $u['id'];
    }
}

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
            border-radius: 18px;
            padding: 36px 28px 28px 28px;
            background: #fff0f6;
            position: relative;
            min-height: 320px;
            overflow: hidden;
            color: #222;
            max-width: 500px !important;
            margin: 0 auto;
            box-shadow: 0 6px 32px #0001;
        }

        .preview-card.with-bg {
            background-size: cover !important;
            background-repeat: no-repeat !important;
            background-position: center !important;
            color: #fff;
            text-shadow: 0 1px 4px #0007;
            position: relative;
            overflow: hidden;
        }

        .preview-card.with-bg::before {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.55);
            /* black with 55% opacity */
            z-index: 0;
            border-radius: 18px;
        }

        .preview-card.with-bg>* {
            position: relative;
            z-index: 1;
        }

        .preview-card .profile-thumb {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow: 0 2px 8px #0003;
            margin-bottom: 12px;
        }

        .preview-card .greeting-img-thumb {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 14px;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px #0002;
            margin-top: 18px;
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

        /* --- Celebrant Autocomplete --- */
        .autocomplete-suggestions {
            position: absolute;
            background: #fff;
            border: 1px solid #eee;
            z-index: 1000;
            width: 100%;
            max-height: 180px;
            overflow-y: auto;
            border-radius: 8px;
            box-shadow: 0 2px 8px #0001;
        }

        .autocomplete-suggestion {
            padding: 8px 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .autocomplete-suggestion:hover {
            background: #f3e8ff;
        }

        .autocomplete-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #eee;
            background: #eee;
        }

        .upcoming-badge {
            background: #fbbf24;
            color: #fff;
            font-size: 0.85em;
            border-radius: 6px;
            padding: 2px 7px;
            margin-left: 8px;
        }
    </style>
</head>

<body<?php echo !empty($theme_color) ? ' class="' . htmlspecialchars($theme_color) . '-theme"' : ''; ?>>
    <!-- <?php include 'includes/header_includes.php'; ?> -->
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
                                                <span
                                                    class="text-xs font-weight-bold"><?php echo htmlspecialchars($g['celebrant_name']); ?></span>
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
                                                    class="text-secondary text-xs font-weight-bold"><?php echo formatDateTime($g['scheduled_at']); ?></span>
                                            </td>
                                            <td class="align-middle text-center">
                                                <?php if ($g['status'] == 'posted'): ?>
                                                    <span class="badge bg-success">Posted</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Scheduled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                        data-bs-target="#editBirthdayModal<?php echo $g['id']; ?>" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="#" class="btn btn-sm btn-danger" title="Delete"
                                                        onclick="setDeleteBirthdayId(<?php echo $g['id']; ?>); return false;"
                                                        data-bs-toggle="modal" data-bs-target="#deleteBirthdayConfirmModal">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Add Birthday Modal -->
            <?php include_once 'components/modals/add_birthday_modal.php'; ?>

            <!-- Edit Birthday Modal (per greeting) -->
            <?php include_once 'components/modals/edit_birthday_modal.php'; ?>

            <!-- Manage Templates Modal -->
            <?php include_once 'components/modals/manage_template_birthday_modal.php'; ?>
            <!-- Delete Confirmation Modal -->
            <?php include_once 'components/modals/delete_birthday_modal.php'; ?>
            <?php include_once 'components/modals/delete_template_modal.php'; ?>
        </div>




        <script>

            function setDeleteBirthdayId(id) {
                document.getElementById('deleteBirthdayId').value = id;
            }

            function setDeleteTemplateId(id) {
                document.getElementById('deleteTemplateId').value = id;
            }
            const users = <?php echo json_encode($users); ?>;
            const upcomingIds = <?php echo json_encode($upcoming_birthdays); ?>;
            const celebrantInput = document.getElementById('celebrantSearchInput');
            const celebrantUserId = document.getElementById('celebrantUserId');
            const suggestionsBox = document.getElementById('celebrantSuggestions');

            function renderSuggestions(val) {
                let html = '';
                let filtered = users.filter(u =>
                    u.name.toLowerCase().includes(val.toLowerCase()) ||
                    (u.department && u.department.toLowerCase().includes(val.toLowerCase()))
                );
                // Show upcoming birthdays first
                filtered.sort((a, b) => {
                    const aUpcoming = upcomingIds.includes(a.id);
                    const bUpcoming = upcomingIds.includes(b.id);
                    if (aUpcoming && !bUpcoming) return -1;
                    if (!aUpcoming && bUpcoming) return 1;
                    return a.name.localeCompare(b.name);
                });
                filtered.forEach(u => {
                    html += `<div class="autocomplete-suggestion" data-id="${u.id}" data-name="${u.name}" data-photo="${u.profile_photo || ''}">
                        <img src="${u.profile_photo ? '../uploads/profile/' + u.profile_photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)}" class="autocomplete-avatar">
                        <span>${u.name} <small class="text-muted">${u.department || ''}</small>
                        ${upcomingIds.includes(u.id) ? '<span class="upcoming-badge">Upcoming Birthday</span>' : ''}
                        </span>
                    </div>`;
                });
                suggestionsBox.innerHTML = html || '<div class="autocomplete-suggestion">No user found.</div>';
                suggestionsBox.style.display = html ? 'block' : 'none';
            }

            celebrantInput.addEventListener('input', function () {
                const val = celebrantInput.value.trim();
                if (val.length === 0) {
                    suggestionsBox.style.display = 'none';
                    celebrantUserId.value = '';
                    return;
                }
                renderSuggestions(val);
            });

            suggestionsBox.addEventListener('mousedown', function (e) {
                const target = e.target.closest('.autocomplete-suggestion');
                if (target && target.dataset.id) {
                    celebrantInput.value = target.dataset.name;
                    celebrantUserId.value = target.dataset.id;
                    suggestionsBox.style.display = 'none';
                }
            });

            celebrantInput.addEventListener('blur', function () {
                setTimeout(() => { suggestionsBox.style.display = 'none'; }, 150);
            });

            // --- Auto-generate greeting ---
            const birthdayMessages = [
                "Happy Birthday, {name}! 🎉 Wishing you a fantastic year ahead from all of us!",
                "Cheers to you, {name}! May your birthday be filled with joy and laughter.",
                "Wishing you a wonderful birthday, {name}! Enjoy your special day!",
                "Happy Birthday, {name}! May all your dreams come true this year.",
                "Have a fabulous birthday, {name}! You deserve all the best.",
                "Happy Birthday, {name}! 🎂 Hope your day is as amazing as you are.",
                "Sending warm wishes to you, {name}, on your birthday. Have a great one!",
                "Happy Birthday, {name}! May your day be filled with happiness and success."
            ];

            document.getElementById('autoGenerateBtn').addEventListener('click', function (e) {
                e.preventDefault();
                let name = celebrantInput.value || 'the celebrant';
                let msgTemplate = birthdayMessages[Math.floor(Math.random() * birthdayMessages.length)];
                let msg = msgTemplate.replace('{name}', name);
                document.getElementById('greetingInput').value = msg;
            });

            // --- Preview post ---
            function updatePreview() {
                let name = celebrantInput.value || '';
                let user = users.find(u => u.name === name);
                // let photo = user && user.profile_photo ? '../uploads/profile/' + user.profile_photo : (user ? 'https://ui-avatars.com/api/?name=' + encodeURIComponent(user.name) : '');
                let greeting = document.getElementById('greetingInput').value;
                let templateRadio = document.querySelector('input[name="template_id"]:checked');
                let templateBg = templateRadio ? templateRadio.getAttribute('data-bg') : '';

                // Uploaded image preview
                let imageInput = document.querySelector('input[name="image"]');
                if (imageInput && imageInput.files && imageInput.files[0]) {
                    let reader = new FileReader();
                    reader.onload = function (e) {
                        renderPreview(e.target.result);
                    };
                    reader.readAsDataURL(imageInput.files[0]);
                    return;
                } else {
                    renderPreview('');
                }

                function renderPreview(uploadedImage) {
                    let preview = '<div class="preview-card' + (templateBg ? ' with-bg' : '') + '" ' +
                        (templateBg ? 'style="background-image:url(' + templateBg + ');"' : '') + '>';
                    // if (photo) preview += '<img src="' + photo + '" class="profile-thumb mb-2" style="border:3px solid #fff;box-shadow:0 2px 8px #0003;"><br>';
                    preview += '<b style="font-size:1.2em;">Happy Birthday</b><br>';
                    preview += '<p style="margin-top:12px;font-size:1.1em;">' + greeting.replace(/\n/g, "<br>") + '</p>';
                    if (uploadedImage) {
                        preview += '<img src="' + uploadedImage + '" class="greeting-img-thumb mt-2" style="max-width:120px;max-height:120px;border-radius:10px;border:2px solid #fff;box-shadow:0 2px 8px #0002;">';
                    }
                    preview += '</div>';
                    document.getElementById('previewArea').innerHTML = preview;
                }
            }

            document.getElementById('previewBtn').addEventListener('click', updatePreview);
            document.querySelectorAll('.template-radio').forEach(function (el) {
                el.addEventListener('change', updatePreview);
            });
            document.getElementById('greetingInput').addEventListener('input', updatePreview);
            celebrantInput.addEventListener('input', updatePreview);
            document.querySelectorAll('input[name="destination[]"]').forEach(function (el) {
                el.addEventListener('change', updatePreview);
            });
            document.querySelector('input[name="image"]').addEventListener('change', updatePreview);

            // Reset modal on open
            document.getElementById('addBirthdayModal').addEventListener('show.bs.modal', function () {
                celebrantInput.value = '';
                celebrantUserId.value = '';
                document.getElementById('greetingInput').value = '';
                document.getElementById('previewArea').innerHTML = '';
            });
        </script>

        <?php foreach ($greetings as $g): ?>
            <script>
                (function () {
                    const id = <?php echo json_encode($g['id']); ?>;
                    const birthdayMessages = [
                        "Happy Birthday, {name}! 🎉 Wishing you a fantastic year ahead from all of us!",
                        "Cheers to you, {name}! May your birthday be filled with joy and laughter.",
                        "Wishing you a wonderful birthday, {name}! Enjoy your special day!",
                        "Happy Birthday, {name}! May all your dreams come true this year.",
                        "Have a fabulous birthday, {name}! You deserve all the best.",
                        "Happy Birthday, {name}! 🎂 Hope your day is as amazing as you are.",
                        "Sending warm wishes to you, {name}, on your birthday. Have a great one!",
                        "Happy Birthday, {name}! May your day be filled with happiness and success."
                    ];

                    document.getElementById('editAutoGenerateBtn' + id).addEventListener('click', function (e) {
                        e.preventDefault();
                        var select = document.getElementById('editCelebrantSelect' + id);
                        var name = select.options[select.selectedIndex]?.getAttribute('data-name') || 'the celebrant';
                        var msgTemplate = birthdayMessages[Math.floor(Math.random() * birthdayMessages.length)];
                        var msg = msgTemplate.replace('{name}', name);
                        document.getElementById('editGreetingInput' + id).value = msg;
                    });

                    function updateEditPreview() {
                        var select = document.getElementById('editCelebrantSelect' + id);
                        var name = select.options[select.selectedIndex]?.getAttribute('data-name') || '';
                        var photo = select.options[select.selectedIndex]?.getAttribute('data-photo') || '';
                        var greeting = document.getElementById('editGreetingInput' + id).value;
                        var templateRadio = document.querySelector('#editTemplateRadioGroup' + id + ' input[name="template_id"]:checked');
                        var templateBg = templateRadio ? templateRadio.getAttribute('data-bg') : '';

                        // Uploaded image preview
                        var imageInput = document.getElementById('editImageInput' + id);
                        var imagePreview = '';
                        if (imageInput && imageInput.files && imageInput.files[0]) {
                            var reader = new FileReader();
                            reader.onload = function (e) {
                                renderPreview(e.target.result);
                            };
                            reader.readAsDataURL(imageInput.files[0]);
                            return;
                        } else {
                            // Use current image if exists
                            var currentImg = <?php echo json_encode($g['image'] ? "../../uploads/birthdays/" . htmlspecialchars($g['image']) : ""); ?>;
                            renderPreview(currentImg);
                        }

                        function renderPreview(uploadedImage) {
                            var preview = '<div class="preview-card' + (templateBg ? ' with-bg' : '') + '" ' +
                                (templateBg ? 'style="background-image:url(' + templateBg + ');"' : '') + '>';
                            if (photo) preview += '<img src="../uploads/profile/' + photo + '" class="profile-thumb mb-2" style="border:3px solid #fff;box-shadow:0 2px 8px #0003;"><br>';
                            preview += '<b style="font-size:1.2em;">Happy Birthday</b><br>';
                            preview += '<p style="margin-top:12px;font-size:1.1em;">' + greeting.replace(/\n/g, "<br>") + '</p>';
                            if (uploadedImage) {
                                preview += '<img src="' + uploadedImage + '" class="greeting-img-thumb mt-2" style="max-width:120px;max-height:120px;border-radius:10px;border:2px solid #fff;box-shadow:0 2px 8px #0002;">';
                            }
                            preview += '</div>';
                            document.getElementById('editPreviewArea' + id).innerHTML = preview;
                        }
                    }

                    document.getElementById('editPreviewBtn' + id).addEventListener('click', updateEditPreview);
                    document.querySelectorAll('.edit-template-radio' + id).forEach(function (el) {
                        el.addEventListener('change', updateEditPreview);
                    });
                    document.getElementById('editGreetingInput' + id).addEventListener('input', updateEditPreview);
                    document.getElementById('editCelebrantSelect' + id).addEventListener('change', updateEditPreview);
                    document.querySelectorAll('#editBirthdayModal' + id + ' input[name="destination[]"]').forEach(function (el) {
                        el.addEventListener('change', updateEditPreview);
                    });
                    document.getElementById('editImageInput' + id).addEventListener('change', updateEditPreview);

                    // Optionally, show preview on modal open
                    document.getElementById('editBirthdayModal' + id).addEventListener('shown.bs.modal', updateEditPreview);

                })();
            </script>
        <?php endforeach; ?>

        <?php include_once 'components/toast/toast.php' ?>
        <script src="assets/js/TOAST.js"></script>

        </body>

</html>