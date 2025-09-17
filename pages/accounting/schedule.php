<?php
session_start();
require_once '../../config/db_connect.php';


// --- USER ACCESS CHECK (adjust as needed) ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../sign-in.php");
    exit();
}
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? 'user';

$preset_gradients = [
    ["name" => "Blue Sky", "gradient" => "linear-gradient(135deg, #e3f0ff 0%, #c9e6ff 100%)"],
    ["name" => "Fresh Green", "gradient" => "linear-gradient(135deg, #e6ffe9 0%, #c6f7d4 100%)"],
    ["name" => "Lavender Dream", "gradient" => "linear-gradient(135deg, #f3e6ff 0%, #e0c6f7 100%)"],
    ["name" => "Peach", "gradient" => "linear-gradient(135deg, #fff3e6 0%, #ffe0c6 100%)"],
    ["name" => "Mint", "gradient" => "linear-gradient(135deg, #e6fff7 0%, #c6f7e7 100%)"],
    ["name" => "Sunny", "gradient" => "linear-gradient(135deg, #fffbe6 0%, #fff3c6 100%)"],
    ["name" => "Rose Blue", "gradient" => "linear-gradient(135deg, #f7cac9 0%, #92a8d1 100%)"],
    ["name" => "Sunset", "gradient" => "linear-gradient(135deg, #f9d423 0%, #ff4e50 100%)"],
    ["name" => "Ocean", "gradient" => "linear-gradient(135deg, #2193b0 0%, #6dd5ed 100%)"],
    ["name" => "Purple Bliss", "gradient" => "linear-gradient(135deg, #360033 0%, #0b8793 100%)"],
    ["name" => "Fire", "gradient" => "linear-gradient(135deg, #ff512f 0%, #dd2476 100%)"],
    ["name" => "Emerald", "gradient" => "linear-gradient(135deg, #348f50 0%, #56b4d3 100%)"],
    ["name" => "Candy", "gradient" => "linear-gradient(135deg, #ffb347 0%, #ffcc33 100%)"],
    ["name" => "Aqua", "gradient" => "linear-gradient(135deg, #43cea2 0%, #185a9d 100%)"],
    ["name" => "Pink Lemonade", "gradient" => "linear-gradient(135deg, #ffafbd 0%, #ffc3a0 100%)"]
];

$fc_events = [];
$stmt = $conn->prepare("
    SELECT s.*, 
  GROUP_CONCAT(CONCAT(u.id, ':', u.name, ':', u.profile_photo, ':', su.user_type) SEPARATOR '|') as users
FROM tbl_schedules s
LEFT JOIN tbl_schedule_users su ON s.id = su.schedule_id
LEFT JOIN (
    SELECT id, name, profile_photo, LOWER(user_type) as user_type FROM tbluser
    UNION ALL
    SELECT id, name, profile_photo, 'admin' as user_type FROM tbladmin
) u ON su.user_id = u.id AND LOWER(su.user_type) = u.user_type
GROUP BY s.id
ORDER BY s.date ASC
");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $users = [];
    if ($row['users']) {
        foreach (explode('|', $row['users']) as $userStr) {
            $parts = explode(':', $userStr);
            $uid = $parts[0] ?? '';
            $uname = $parts[1] ?? '';
            $uphoto = $parts[2] ?? '';
            $utype = $parts[3] ?? '';
            $uphoto = trim($uphoto);
            if (empty($uphoto)) {
                $uphoto = 'https://ui-avatars.com/api/?name=' . urlencode($uname);
            }
            $users[] = [
                'id' => $uid,
                'name' => $uname,
                'profile_photo' => $uphoto,
                'user_type' => $utype
            ];
        }
    }

    // Fetch creator info
    $creator_id = $row['created_by'];
    $creator_type = strtolower($row['user_type']);
    $creator = [
        'id' => $creator_id,
        'name' => '',
        'profile_photo' => '',
        'user_type' => $creator_type
    ];
    if ($creator_type === 'admin') {
        $stmt_creator = $conn->prepare("SELECT name, profile_photo FROM tbladmin WHERE id = ?");
    } else {
        $stmt_creator = $conn->prepare("SELECT name, profile_photo FROM tbluser WHERE id = ?");
    }
    $stmt_creator->execute([$creator_id]);
    $creator_row = $stmt_creator->fetch(PDO::FETCH_ASSOC);
    if ($creator_row) {
        $creator['name'] = $creator_row['name'];
        $creator['profile_photo'] = trim($creator_row['profile_photo']);
        if (empty($creator['profile_photo'])) {
            $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=' . urlencode($creator['name']);
        }
    } else {
        $creator['name'] = 'Unknown';
        $creator['profile_photo'] = 'https://ui-avatars.com/api/?name=Unknown';
    }

    // Determine if the current user is the creator (check both id and user_type)
    $is_creator = ($row['created_by'] == $user_id && strtolower($row['user_type']) == strtolower($user_type));
    $fc_events[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'start' => $row['date'] . ($row['start_time'] ? 'T' . $row['start_time'] : ''),
        'end' => $row['date'] . ($row['end_time'] ? 'T' . $row['end_time'] : ''),
        'allDay' => $row['all_day'] ? true : false,
        'event_color' => $row['event_color'] ?? $preset_gradients[0]['gradient'],
        'extendedProps' => [
            'users' => $users,
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'all_day' => $row['all_day'],
            'created_by' => $row['created_by'],
            'user_type' => $row['user_type'],
            'is_creator' => $is_creator,
            'creator' => $creator,
            'event_color' => $row['event_color'] ?? $preset_gradients[0]['gradient']
        ]
    ];
}

$fc_events_json = json_encode($fc_events, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <style>
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(120deg, #e0e7ff 0%, #f8fafc 100%);
            min-height: 100vh;
        }

        .main-content {
            padding: 2.5rem 2rem 2rem 2rem;
        }

        .page-header {
            font-size: 2rem;
            font-weight: 700;
            color: #232946;
            margin-bottom: 1.5rem;
        }

        .calendar-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 24px rgba(35, 41, 70, 0.07);
        }

        .fc .fc-button,
        .fc .fc-button-primary {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            color: #fff !important;
        }

        .fc .fc-button:disabled,
        .fc .fc-button-primary:disabled {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: #fff !important;
        }

        .fc .fc-button-active,
        .fc .fc-button-primary.fc-button-active {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            color: #fff !important;
        }

        .fc-event-title-container {
            min-width: 0;
        }

        .fc-event-custom-content {
            min-width: 0;
        }

        .fc-event {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        .fc-event-custom-card {
            width: 100%;
            height: 100%;
            min-height: 100px;
            max-height: 100px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            border-radius: .5rem;
        }

        #calendar {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            min-width: 0;
        }

        .fc-event-custom-title {
            font-weight: 700;
            font-size: 1em;
            color: #222;
            padding-top: .3rem;
            padding-left: .5rem;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 90%;
            cursor: pointer;
        }

        .fc-event-custom-time {
            color: #262525FF;
            font-size: 0.97em;
            padding-left: .5rem;
            margin-bottom: .8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .fc-event-custom-avatars {
            display: flex;
            align-items: center;
            padding-left: .5rem;
            margin-top: 1rem;
        }

        .fc-event-custom-avatar {
            width: 25px;
            height: 25px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid #fff;
            margin-left: -10px;
            background: #eee;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .fc-event-custom-avatar:first-child {
            margin-left: 0;
        }

        .fc-event-custom-more {
            font-size: 0.97em;
            color: #262525FF;
            margin-left: 7px;
            white-space: nowrap;
        }

        #creatorInfo {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1rem;
        }

        #creatorAvatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            background: #eee;
        }

        #creatorName {
            font-weight: bold;
        }

        #assignedUsersPreview {
            max-width: 100%;
            overflow-x: visible;
            display: flex;
            flex-wrap: wrap !important;
            gap: 8px;
            padding-bottom: 4px;
        }

        #assignedUsersPreview .fc-event-custom-avatar,
        #assignedUsersPreview img,
        #assignedUsersPreview .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid #fff;
            background: #eee;
            margin-left: 0;
        }


        .gradient-box.event-gradient-box {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
            margin-right: 6px;
            margin-bottom: 6px;
            display: inline-block;
            transition: border 0.2s;
        }

        .gradient-box.event-gradient-box.selected {
            border: 2px solid #f97316;
            box-shadow: 0 0 0 2px #f9731633;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <div class="flex h-screen">
        <?php include 'includes/sidebar.php'; ?>
        <div class="flex-1 p-8 transition-all duration-300 bg-gray-50 w-full">
            <div class="w-full">
                <div class="flex justify-between items-center mb-8">
                    <h2
                        class="text-3xl font-bold bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent">
                        Schedule
                    </h2>
                </div>
                <div class="bg-white rounded-xl shadow-lg p-8">
                    <div id="calendar" class="w-full min-h-[400px] rounded-lg border border-gray-200"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals (copied from scheduling.view.php, already in your folder) -->
    <?php include 'components/modals/event_modal.php'; ?>
    <?php include 'components/modals/event_user_picker_modal.php'; ?>
    <?php include 'components/modals/event_theme_picker_modal.php'; ?>

    <!-- Toast (copied from scheduling.view.php, already in your folder) -->
    <?php include 'components/toast/toast.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Pass PHP data to JS
        window.currentUserId = <?php echo json_encode($user_id); ?>;
        window.currentUserType = <?php echo json_encode(strtolower($user_type)); ?>;
        window.fc_events = <?php echo json_encode($fc_events); ?>;
        window.defaultEventColor = <?php echo json_encode($preset_gradients[0]['gradient']); ?>;
    </script>
    <script src="assets/js/toast.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // THEME PICKER LOGIC
            var allDay = document.getElementById('allDay');
            if (allDay) {
                allDay.addEventListener('change', function () {
                    var timeFields = document.getElementById('timeFields');
                    if (timeFields) timeFields.style.display = this.checked ? 'none' : '';
                });
            }

            var openThemeModalBtn = document.getElementById('openThemeModalBtn');
            if (openThemeModalBtn) {
                openThemeModalBtn.onclick = function () {
                    const current = document.getElementById('event_bg_gradient').value;
                    document.querySelectorAll('#themePickerModal .event-gradient-box').forEach(box => {
                        box.classList.toggle('selected', box.getAttribute('data-gradient') === current);
                    });
                    document.getElementById('customThemeInput').value = current && !Array.from(document.querySelectorAll('#themePickerModal .event-gradient-box')).some(b => b.getAttribute('data-gradient') === current) ? current : '';
                    new bootstrap.Modal(document.getElementById('themePickerModal')).show();
                };
            }

            document.querySelectorAll('#themePickerModal .event-gradient-box').forEach(function (box) {
                box.addEventListener('click', function () {
                    document.querySelectorAll('#themePickerModal .event-gradient-box').forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    document.getElementById('customThemeInput').value = '';
                });
            });

            var customThemeInput = document.getElementById('customThemeInput');
            if (customThemeInput) {
                customThemeInput.addEventListener('input', function () {
                    document.querySelectorAll('#themePickerModal .event-gradient-box').forEach(b => b.classList.remove('selected'));
                });
            }

            var applyThemeBtn = document.getElementById('applyThemeBtn');
            if (applyThemeBtn) {
                applyThemeBtn.onclick = function () {
                    let selected = document.querySelector('#themePickerModal .event-gradient-box.selected');
                    let val = selected ? selected.getAttribute('data-gradient') : document.getElementById('customThemeInput').value.trim();
                    if (val) {
                        document.getElementById('event_bg_gradient').value = val;
                        bootstrap.Modal.getInstance(document.getElementById('themePickerModal')).hide();
                    } else {
                        alert('Please select or enter a theme.');
                    }
                };
            }

            // USER PICKER LOGIC
            let selectedUsers = [];
            let allUserOptionsModal = [];

            var openUserModalBtn = document.getElementById('openUserModalBtn');
            if (openUserModalBtn) {
                openUserModalBtn.onclick = function () {
                    fetchUsersModal(document.getElementById('userTypeFilterModal').value, selectedUsers);
                    new bootstrap.Modal(document.getElementById('userPickerModal')).show();
                };
            }

            function fetchUsersModal(userType = '', assignedUsers = []) {
                if (!userType || userType === '') {
                    allUserOptionsModal = assignedUsers.map(u => ({
                        id: u.id,
                        name: u.name,
                        profile_photo: u.profile_photo || ('https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)),
                        user_type: u.user_type
                    }));
                    renderUserSelectModal(assignedUsers);
                    return;
                }
                fetch('api/get_users.php?user_type=' + encodeURIComponent(userType))
                    .then(res => res.json())
                    .then(users => {
                        users = users.map(u => ({
                            id: u.id,
                            name: u.name,
                            profile_photo: u.profile_photo || ('https://ui-avatars.com/api/?name=' + encodeURIComponent(u.name)),
                            user_type: u.user_type || userType
                        }))
                            .filter(u => !(u.id == window.currentUserId && u.user_type == window.currentUserType));
                        const merged = [
                            ...assignedUsers,
                            ...users.filter(u => !assignedUsers.some(sel => sel.id == u.id && sel.user_type == u.user_type))
                        ];
                        allUserOptionsModal = merged;
                        renderUserSelectModal(merged);
                    });
            }

            function renderUserSelectModal(users, filter = '') {
                let html = '';
                let filteredUsers = users;
                if (filter) {
                    const f = filter.toLowerCase();
                    filteredUsers = users.filter(u =>
                        u.name.toLowerCase().includes(f) ||
                        (u.user_type && u.user_type.toLowerCase().includes(f))
                    );
                }
                if (filteredUsers.length > 0) {
                    html += `
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="selectAllUsersModal">
                <label class="form-check-label fw-bold" for="selectAllUsersModal">Select All</label>
              </div>
            `;
                }
                filteredUsers.forEach(u => {
                    const checked = selectedUsers.some(sel => sel.id == u.id && sel.user_type == u.user_type) ? 'checked' : '';
                    html += `
            <div class="form-check">
              <input class="form-check-input" type="checkbox" value="${u.id}" data-type="${u.user_type}" data-name="${u.name}" data-photo="${u.profile_photo}" id="user_modal_${u.user_type}_${u.id}" ${checked}>
              <label class="form-check-label" for="user_modal_${u.user_type}_${u.id}">
                <img src="${u.profile_photo}" style="width:22px;height:22px;border-radius:50%;object-fit:cover;margin-right:6px;">
                ${u.name} <span class="text-muted small">(${u.user_type})</span>
              </label>
            </div>
          `;
                });
                document.getElementById('userSelectListModal').innerHTML = html;

                document.querySelectorAll('#userSelectListModal input[type=checkbox][id^="user_modal_"]').forEach(cb => {
                    cb.checked = selectedUsers.some(u => u.id == cb.value && u.user_type == cb.getAttribute('data-type'));
                    cb.onchange = function () {
                        toggleUserSelectModal(cb.value, cb.getAttribute('data-type'), cb.checked, cb.getAttribute('data-name'), cb.getAttribute('data-photo'));
                        updateSelectAllCheckboxModal();
                    };
                });

                const selectAllBox = document.getElementById('selectAllUsersModal');
                if (selectAllBox) {
                    selectAllBox.onchange = function () {
                        document.querySelectorAll('#userSelectListModal input[type=checkbox][id^="user_modal_"]').forEach(box => {
                            box.checked = selectAllBox.checked;
                            toggleUserSelectModal(box.value, box.getAttribute('data-type'), box.checked, box.getAttribute('data-name'), box.getAttribute('data-photo'));
                        });
                        updateSelectAllCheckboxModal();
                    };
                    updateSelectAllCheckboxModal();
                }
            }

            function updateSelectAllCheckboxModal() {
                const allBoxes = document.querySelectorAll('#userSelectListModal input[type=checkbox][id^="user_modal_"]');
                const selectAllBox = document.getElementById('selectAllUsersModal');
                if (!selectAllBox) return;
                if (allBoxes.length === 0) {
                    selectAllBox.checked = false;
                    selectAllBox.indeterminate = false;
                    return;
                }
                const checkedCount = Array.from(allBoxes).filter(box => box.checked).length;
                if (checkedCount === allBoxes.length) {
                    selectAllBox.checked = true;
                    selectAllBox.indeterminate = false;
                } else if (checkedCount === 0) {
                    selectAllBox.checked = false;
                    selectAllBox.indeterminate = false;
                } else {
                    selectAllBox.checked = false;
                    selectAllBox.indeterminate = true;
                }
            }

            function toggleUserSelectModal(id, user_type, checked, name, profile_photo) {
                if (checked) {
                    if (!selectedUsers.some(u => u.id == id && u.user_type == user_type)) {
                        selectedUsers.push({ id, user_type, name, profile_photo });
                    }
                } else {
                    selectedUsers = selectedUsers.filter(u => !(u.id == id && u.user_type == user_type));
                }
            }

            var userSearchInputModal = document.getElementById('userSearchInputModal');
            if (userSearchInputModal) {
                userSearchInputModal.addEventListener('input', function () {
                    renderUserSelectModal(allUserOptionsModal, this.value);
                });
            }

            var userTypeFilterModal = document.getElementById('userTypeFilterModal');
            if (userTypeFilterModal) {
                userTypeFilterModal.onchange = function () {
                    fetchUsersModal(this.value, selectedUsers);
                };
            }

            var applyUserBtn = document.getElementById('applyUserBtn');
            if (applyUserBtn) {
                applyUserBtn.onclick = function () {
                    updateAssignedUsersPreview();
                    bootstrap.Modal.getInstance(document.getElementById('userPickerModal')).hide();
                };
            }

            // Updated: Show only avatars, hide plus icon in view mode
            function updateAssignedUsersPreview(viewOnly = false) {
                const preview = document.getElementById('assignedUsersPreview');
                if (preview) {
                    preview.innerHTML = selectedUsers.map(u =>
                        `<img src="${u.profile_photo}" title="${u.name}" style="width:28px;height:28px;border-radius:50%;object-fit:cover;margin-right:4px;">`
                    ).join('');
                }
                var assignedUsersInput = document.getElementById('assignedUsersInput');
                if (assignedUsersInput) {
                    assignedUsersInput.value = JSON.stringify(selectedUsers);
                }
                var openUserModalBtn = document.getElementById('openUserModalBtn');
                if (openUserModalBtn) {
                    openUserModalBtn.style.display = viewOnly ? 'none' : '';
                }
            }

            // CALENDAR LOGIC
            let events = window.fc_events;
            const currentUserId = window.currentUserId;
            const currentUserType = window.currentUserType;
            const defaultEventColor = window.defaultEventColor;

            function formatTimeShort(t) {
                if (!t) return '';
                let [h, m] = t.split(':');
                h = parseInt(h, 10);
                let ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                return `${h.toString().padStart(2, '0')} ${ampm}`;
            }

            const calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                const calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev today',
                        center: 'title',
                        right: 'dayGridMonth,dayGridWeek,dayGridDay next'
                    },
                    firstDay: 1,
                    selectable: true,
                    select: function (info) {
                        openScheduleModal('', info.startStr);
                    },
                    eventClick: function (info) {
                        const ev = info.event;
                        openScheduleModal(ev.id);
                    },
                    events: events,
                    eventContent: function (arg) {
                        const users = arg.event.extendedProps.users || [];
                        const maxAvatars = 3;
                        let avatars = '';
                        users.slice(0, maxAvatars).forEach((u, idx) => {
                            avatars += `<img src="${u.profile_photo}" class="fc-event-custom-avatar" style="${idx === 0 ? 'margin-left:0;' : ''}">`;
                        });
                        let more = '';
                        if (users.length > maxAvatars) {
                            more = `<span class="fc-event-custom-more">+${users.length - maxAvatars} Other</span>`;
                        }
                        let timeStr = '';
                        const allDay = arg.event.extendedProps.all_day == 1 || arg.event.allDay === true;
                        if (allDay) {
                            timeStr = 'All day';
                        } else if (arg.event.extendedProps.start_time && arg.event.extendedProps.end_time) {
                            timeStr = `${formatTimeShort(arg.event.extendedProps.start_time)} - ${formatTimeShort(arg.event.extendedProps.end_time)}`;
                        } else if (arg.event.extendedProps.start_time) {
                            timeStr = `${formatTimeShort(arg.event.extendedProps.start_time)}`;
                        } else if (arg.event.extendedProps.end_time) {
                            timeStr = `${formatTimeShort(arg.event.extendedProps.end_time)}`;
                        }
                        const bgColor = arg.event.extendedProps.event_color || arg.event.event_color || defaultEventColor;
                        const borderColor = '#10b981';
                        return {
                            html: `
          <div class="fc-event-custom-card" style="background:${bgColor};border:1.5px solid ${borderColor};">
            <div class="fc-event-custom-title" title="${arg.event.title.replace(/"/g, '&quot;')}">${arg.event.title}</div>
            <div class="fc-event-custom-time">
              <i class="fa-regular fa-clock" style="font-size:1em;"></i> ${timeStr}
            </div>
            <div class="fc-event-custom-avatars">
              ${avatars}${more}
            </div>
          </div>
        `
                        };
                    },
                });
                calendar.render();
                window.fullCalendarInstance = calendar;
            }

            window.openScheduleModal = function (eventId, date = '') {
                let sch = null;
                if (eventId) {
                    sch = events.find(e => e.id == eventId);
                }
                let assignedUsers = sch ? (sch.extendedProps.users || []) : [];
                let isCreator = true;
                if (sch && sch.extendedProps && sch.extendedProps.is_creator === false) {
                    isCreator = false;
                }

                // Only show assigned users initially (empty for add, assigned for edit)
                selectedUsers = assignedUsers.map(u => ({
                    id: u.id,
                    name: u.name,
                    profile_photo: u.profile_photo,
                    user_type: u.user_type
                }));
                updateAssignedUsersPreview(!isCreator);

                document.getElementById('availabilityModalLabel').innerText = sch ? (sch.extendedProps && sch.extendedProps.is_creator ? 'Edit Schedule' : 'View Schedule') : 'Add Schedule';
                document.getElementById('eventId').value = sch ? sch.id : '';
                document.getElementById('availabilityTitle').value = sch ? sch.title : '';
                document.getElementById('allDay').checked = sch ? (sch.allDay == true || sch.extendedProps.all_day == 1) : true;
                document.getElementById('timeFields').style.display = (sch && (sch.allDay == false || sch.extendedProps.all_day == 0)) ? '' : 'none';
                document.getElementById('startTime').value = sch && sch.extendedProps.start_time ? sch.extendedProps.start_time : '';
                document.getElementById('endTime').value = sch && sch.extendedProps.end_time ? sch.extendedProps.end_time : '';
                document.getElementById('selectedDate').value = sch ? sch.start.substr(0, 10) : (date || '');

                // Hide or show the event theme section
                document.getElementById('eventThemeSection').classList.toggle('d-none', !isCreator);

                // Set event color
                let color = sch && sch.extendedProps.event_color ? sch.extendedProps.event_color : defaultEventColor;
                document.getElementById('event_bg_gradient').value = color;
                document.querySelectorAll('.event-gradient-box').forEach(function (box) {
                    if (box.getAttribute('data-gradient') === color) {
                        box.classList.add('selected');
                    } else {
                        box.classList.remove('selected');
                    }
                });

                // Show creator info if not creator (view mode)
                const creatorInfoDiv = document.getElementById('creatorInfo');
                if (sch && !isCreator && sch.extendedProps.creator) {
                    document.getElementById('creatorAvatar').src = sch.extendedProps.creator.profile_photo;
                    document.getElementById('creatorName').innerText = sch.extendedProps.creator.name + ' (' + sch.extendedProps.creator.user_type + ')';
                    creatorInfoDiv.classList.remove('d-none');
                } else {
                    creatorInfoDiv.classList.add('d-none');
                }

                // Disable all fields if not creator
                document.getElementById('availabilityTitle').readOnly = !isCreator;
                document.getElementById('allDay').disabled = !isCreator;
                document.getElementById('startTime').disabled = !isCreator;
                document.getElementById('endTime').disabled = !isCreator;
                document.getElementById('selectedDate').readOnly = !isCreator;
                document.getElementById('openUserModalBtn').disabled = !isCreator;
                document.getElementById('openThemeModalBtn').disabled = !isCreator;
                setTimeout(() => {
                    document.querySelectorAll('.event-gradient-box').forEach(i => i.style.pointerEvents = isCreator ? '' : 'none');
                }, 200);

                document.getElementById('saveBtn').classList.toggle('d-none', !isCreator);
                document.getElementById('deleteBtn').classList.toggle('d-none', !sch || !isCreator);

                new bootstrap.Modal(document.getElementById('availabilityModal')).show();
            };

            var availabilityForm = document.getElementById('availabilityForm');
            if (availabilityForm) {
                availabilityForm.onsubmit = async function (e) {
                    e.preventDefault();

                    const id = document.getElementById('eventId').value;
                    const title = document.getElementById('availabilityTitle').value.trim();
                    const allDay = document.getElementById('allDay').checked;
                    const startTime = document.getElementById('startTime').value;
                    const endTime = document.getElementById('endTime').value;
                    const date = document.getElementById('selectedDate').value;
                    const users = selectedUsers;
                    const event_color = document.getElementById('event_bg_gradient').value;

                    if (!title || !date) {
                        showToast('Please fill all required fields.', 'error');
                        return;
                    }

                    const payload = {
                        action: id ? 'update' : 'add',
                        id: id || undefined,
                        title,
                        date,
                        all_day: allDay ? 1 : 0,
                        start_time: allDay ? null : startTime,
                        end_time: allDay ? null : endTime,
                        users,
                        event_color
                    };

                    const res = await fetch('ajax/process_schedule.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (data.success) {
                        bootstrap.Modal.getInstance(document.getElementById('availabilityModal')).hide();
                        showToast(id ? "Schedule updated!" : "Schedule added!");
                        setTimeout(() => {
                            location.reload();
                        }, 1700); // Increased delay for toast visibility
                    } else {
                        showToast(data.error || 'Failed to save.', 'error');
                    }
                };
            }

            // Show confirmation modal when deleteBtn is clicked
            const deleteBtn = document.getElementById('deleteBtn');
            if (deleteBtn) {
                deleteBtn.onclick = function () {
                    const id = document.getElementById('eventId').value;
                    if (!id) return;
                    document.getElementById('deleteScheduleId').value = id;
                    new bootstrap.Modal(document.getElementById('deleteScheduleConfirmModal')).show();
                };
            }

            // Handle confirmation
            const confirmDeleteBtn = document.getElementById('confirmDeleteScheduleBtn');
            if (confirmDeleteBtn) {
                confirmDeleteBtn.onclick = async function () {
                    const id = document.getElementById('deleteScheduleId').value;
                    if (!id) return;

                    // Hide confirmation modal
                    bootstrap.Modal.getInstance(document.getElementById('deleteScheduleConfirmModal')).hide();

                    // Hide event modal if open
                    const availModal = bootstrap.Modal.getInstance(document.getElementById('availabilityModal'));
                    if (availModal) availModal.hide();

                    // Proceed with deletion
                    const res = await fetch('process/process_schedule.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', id })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showToast("Schedule deleted!");
                        setTimeout(() => {
                            location.reload();
                        }, 1700);
                    } else {
                        showToast(data.error || 'Failed to delete.', 'error');
                    }
                };
            }
            console.log(window.fc_events);
        });
    </script>
</body>

</html>