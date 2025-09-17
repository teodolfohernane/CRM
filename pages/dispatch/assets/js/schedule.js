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

            const res = await fetch('process/process_schedule.php', {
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
});