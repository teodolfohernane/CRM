<?php

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule</title>
    <?php include '../includes/header_includes.php'; ?>
    <style>
        .calendar-card {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 24px rgba(35, 41, 70, 0.07);
        }
    </style>

</head>

<body class="g-sidenav-show bg-gray-100">
    <?php include_once 'includes/sidenav.php'; ?>
    <?php include 'includes/floating_action_button.php'; ?>
    <?php include 'includes/note_notification.php'; ?>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
        <div class="container-fluid py-4">
            <div class="page-header mb-4">
                <i class="fas fa-calendar-alt me-2"></i>Schedule
            </div>
            <div class="calendar-card">
                <div id='calendar'></div>
            </div>
        </div>
    </main>
    <!-- Add Event Modal -->
    <div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventModalLabel">Set Availability</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="eventForm">
                        <input type="hidden" id="eventStartDate" name="startDate">
                        <input type="hidden" id="eventEndDate" name="endDate">
                        <div class="mb-3">
                            <label for="eventTitle" class="form-label">Title / Note</label>
                            <input type="text" class="form-control" id="eventTitle" name="title"
                                placeholder="e.g., Personal day, On duty">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="availability" id="statusAvailable"
                                    value="Available" checked>
                                <label class="form-check-label" for="statusAvailable">Available</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="availability" id="statusUnavailable"
                                    value="Unavailable">
                                <label class="form-check-label" for="statusUnavailable">Unavailable</label>
                            </div>
                        </div>
                        <div class="mb-3 form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="allDaySwitch" checked>
                            <label class="form-check-label" for="allDaySwitch">All day</label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveEvent">Save</button>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var calendarEl = document.getElementById('calendar');
            var eventModal = new bootstrap.Modal(document.getElementById('eventModal'));
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                editable: true,
                selectable: true,
                select: function (info) {
                    document.getElementById('eventForm').reset();
                    document.getElementById('eventStartDate').value = info.startStr;
                    document.getElementById('eventEndDate').value = info.endStr;
                    eventModal.show();
                },
                events: [
                    { title: 'Available', start: '2024-07-29', end: '2024-08-02', backgroundColor: '#28a745', borderColor: '#28a745' },
                    { title: 'Unavailable', start: '2024-08-05', backgroundColor: '#dc3545', borderColor: '#dc3545' }
                ]
            });
            calendar.render();
            document.getElementById('saveEvent').addEventListener('click', function () {
                const title = document.getElementById('eventTitle').value;
                const status = document.querySelector('input[name="availability"]:checked').value;
                const startDate = document.getElementById('eventStartDate').value;
                const endDate = document.getElementById('eventEndDate').value;
                const allDay = document.getElementById('allDaySwitch').checked;
                if (status) {
                    calendar.addEvent({
                        title: title || status,
                        start: startDate,
                        end: endDate,
                        allDay: allDay,
                        backgroundColor: status === 'Available' ? '#28a745' : '#dc3545',
                        borderColor: status === 'Available' ? '#28a745' : '#dc3545'
                    });
                }
                eventModal.hide();
            });
        });
    </script>
</body>

</html>