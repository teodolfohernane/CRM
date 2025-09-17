<?php
session_start();
require_once 'config/db_connect.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['admin_id']) || $_SESSION['user_type'] !== 'admin') {
  header('Location: ../signin.php');
  exit();
}

$user_id = $_SESSION['admin_id'];
$user_type = $_SESSION['user_type'];

$admin = getAdminInfo($conn, $user_id);

if (!isset($pdo)) {
  $pdo = $conn;
}

$fc_events = [];
$stmt = $pdo->prepare("SELECT * FROM schedules WHERE user_id = :user_id AND user_type = :user_type ORDER BY date ASC");
$stmt->execute(['user_id' => $user_id, 'user_type' => $user_type]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $fc_events[] = [
    'id' => $row['id'],
    'title' => $row['title'],
    'start' => $row['date'],
    'extendedProps' => [
      'time' => $row['all_day'] ? 'All day' : '',
      'brand' => $row['status'],
      'brand_logo' => $row['status'] === 'Available'
        ? 'https://cdn-icons-png.flaticon.com/512/190/190411.png'
        : 'https://cdn-icons-png.flaticon.com/512/1828/1828843.png',
      'color' => $row['status'] === 'Available' ? 'bg-info' : 'bg-danger text-white'
    ]
  ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Availability</title>

  <?php include 'includes/header_includes.php'; ?>
  <style>
    fc .fc-button,
    .fc .fc-button-primary {
      background-color: #f97316 !important;
      border-color: #FF6C02FF !important;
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
      background-color: #f97316 !important;
      border-color: #FF6C02FF !important;
      color: #fff !important;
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
        <div class="hero">
          <h2>Manage Schedules</h2>
          <p class="mb-0">
            Manage all schedules in your organization.
          </p>
        </div>
      </div>
      <div class="row g-4">
        <div class="col-lg-12">
          <div id="calendar" class="bg-white rounded-xl shadow p-3"></div>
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
                </script>
                Availability
              </div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </main>

  <!-- Modal for Set Availability -->
  <div class="modal fade" id="availabilityModal" tabindex="-1" aria-labelledby="availabilityModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content shadow">
        <div class="modal-header border-b-0">
          <h5 class="modal-title fw-bold text-primary" id="availabilityModalLabel">Set Availability</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="availabilityForm">
            <input type="hidden" id="eventId" value="">
            <div class="mb-3">
              <label for="availabilityTitle" class="form-label fw-medium text-secondary">Title / Note</label>
              <input type="text" class="form-control" id="availabilityTitle" placeholder="e.g., Personal day, On duty">
            </div>
            <div class="mb-3">
              <label class="form-label fw-medium text-secondary">Status</label>
              <div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="availabilityStatus" id="statusAvailable"
                    value="Available" checked>
                  <label class="form-check-label" for="statusAvailable">Available</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="availabilityStatus" id="statusUnavailable"
                    value="Unavailable">
                  <label class="form-check-label" for="statusUnavailable">Unavailable</label>
                </div>
              </div>
            </div>
            <div class="mb-3 form-check">
              <input type="checkbox" class="form-check-input" id="allDay" checked>
              <label class="form-check-label" for="allDay">All day</label>
            </div>
            <input type="hidden" id="selectedDate" value="">
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary w-100" id="saveBtn">Save</button>
              <button type="button" class="btn btn-danger w-100 d-none" id="deleteBtn">Delete</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>


  <script>
    let events = <?php echo json_encode($fc_events); ?>;

    function getEventsByDate(dateStr) {

      return events.filter(ev => {

        let eventDate;
        if (typeof ev.start === 'string') {

          eventDate = ev.start.length === 10 ? ev.start : new Date(ev.start).toISOString().slice(0, 10);
        } else {

          eventDate = new Date(ev.start.getTime() - ev.start.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        }
        return eventDate === dateStr;
      });
    }

    document.addEventListener('DOMContentLoaded', function () {
      const calendarEl = document.getElementById('calendar');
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

          const eventsOnDay = getEventsByDate(info.startStr);
          if (eventsOnDay.length > 0) {
            const event = eventsOnDay[0];
            document.getElementById('availabilityModalLabel').innerText = 'Edit Availability';
            document.getElementById('eventId').value = event.id;
            document.getElementById('availabilityTitle').value = event.title;
            document.getElementById('statusAvailable').checked = event.extendedProps.brand === 'Available';
            document.getElementById('statusUnavailable').checked = event.extendedProps.brand === 'Unavailable';
            document.getElementById('allDay').checked = event.extendedProps.time === 'All day';
            document.getElementById('selectedDate').value = info.startStr;
            document.getElementById('deleteBtn').classList.remove('d-none');
          } else {

            document.getElementById('availabilityModalLabel').innerText = 'Set Availability';
            document.getElementById('eventId').value = '';
            document.getElementById('availabilityTitle').value = '';
            document.getElementById('statusAvailable').checked = true;
            document.getElementById('statusUnavailable').checked = false;
            document.getElementById('allDay').checked = true;
            document.getElementById('selectedDate').value = info.startStr;
            document.getElementById('deleteBtn').classList.add('d-none');
          }
          const modal = new bootstrap.Modal(document.getElementById('availabilityModal'));
          modal.show();
        },
        eventClick: function (info) {

          const ev = info.event;
          document.getElementById('availabilityModalLabel').innerText = 'Edit Availability';
          document.getElementById('eventId').value = ev.id;
          document.getElementById('availabilityTitle').value = ev.title;
          document.getElementById('statusAvailable').checked = ev.extendedProps.brand === 'Available';
          document.getElementById('statusUnavailable').checked = ev.extendedProps.brand === 'Unavailable';
          document.getElementById('allDay').checked = ev.extendedProps.time === 'All day';
          document.getElementById('selectedDate').value = ev.startStr;
          document.getElementById('deleteBtn').classList.remove('d-none');
          const modal = new bootstrap.Modal(document.getElementById('availabilityModal'));
          modal.show();
        },
        events: events,
        eventContent: function (arg) {
          if (arg.event.extendedProps.brand === 'Available') {
            colorClass = 'badge text-white';
          } else if (arg.event.extendedProps.brand === 'Unavailable') {
            colorClass = 'badge text-white';
          }
          return {
            html: `<span class="${colorClass}">${arg.event.title}</span>`
          };
        },
        dayCellClassNames: function (arg) {

          const pad = n => n < 10 ? '0' + n : n;
          const dateStr = arg.date.getFullYear() + '-' + pad(arg.date.getMonth() + 1) + '-' + pad(arg.date.getDate());
          const eventsOnDay = getEventsByDate(dateStr);
          if (eventsOnDay.length > 0) {
            if (eventsOnDay.some(ev => ev.extendedProps.brand === 'Unavailable')) {
              return ['bg-danger', 'bg-opacity-25'];
            } else {
              return ['bg-info', 'bg-opacity-25'];
            }
          }
          return [];
        },
      });
      calendar.render();
      window.fullCalendarInstance = calendar;
    });

    function renderUpcoming(events) {
      const sorted = [...events].sort((a, b) => new Date(a.start) - new Date(b.start));
      let html = '';
      sorted.forEach(ev => {
        let badgeClass = ev.extendedProps && ev.extendedProps.brand === 'Available' ?
          'bg-info' :
          'bg-danger';
        let statusText = ev.extendedProps && ev.extendedProps.brand === 'Available' ?
          'Available' :
          'Unavailable';
        html += `
        <div class="card shadow-sm border-0 mb-2">
          <div class="card-body d-flex align-items-center justify-content-between py-2 px-3">
            <div>
              <div class="fw-semibold text-dark mb-1">${ev.title}</div>
              <span class="badge ${badgeClass}">${statusText}</span>
            </div>
            <div class="text-end text-muted small">
              ${new Date(ev.start).toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' })}
              <div class="small">${ev.extendedProps && ev.extendedProps.time ? ev.extendedProps.time : ''}</div>
            </div>
          </div>
        </div>
      `;
      });
      if (document.getElementById('upcomingEvents')) {
        document.getElementById('upcomingEvents').innerHTML = html;
      }
    }
    renderUpcoming(events);

    document.getElementById('availabilityForm').onsubmit = function (e) {
      e.preventDefault();
      const id = document.getElementById('eventId').value;
      const date = document.getElementById('selectedDate').value;
      const title = document.getElementById('availabilityTitle').value || 'Available';
      const status = document.querySelector('input[name="availabilityStatus"]:checked').value;
      const allDay = document.getElementById('allDay').checked ? 1 : 0;

      const payload = {
        id,
        date,
        title,
        status,
        all_day: allDay,
        action: id ? 'update' : 'add'
      };

      fetch('process/process_schedule.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            // Remove old event if updating
            if (id) {
              events = events.filter(ev => ev.id != id);
              if (window.fullCalendarInstance) {
                const oldEv = window.fullCalendarInstance.getEventById(id);
                if (oldEv) oldEv.remove();
              }
            }
            // Add new/updated event
            const newEvent = {
              id: data.id,
              title: title,
              start: date,
              extendedProps: {
                time: allDay ? 'All day' : '',
                brand: status
              }
            };
            events.push(newEvent);
            if (window.fullCalendarInstance) {
              window.fullCalendarInstance.addEvent(newEvent);
            }
            renderUpcoming(events);
            bootstrap.Modal.getInstance(document.getElementById('availabilityModal')).hide();
            document.getElementById('availabilityForm').reset();
          } else {
            alert('Failed to save availability.');
          }
        });
    };

    document.getElementById('deleteBtn').onclick = function () {
      const id = document.getElementById('eventId').value;
      if (!id) return;
      if (!confirm('Are you sure you want to delete this event?')) return;

      fetch('process/process_schedule.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          id,
          action: 'delete'
        })
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            events = events.filter(ev => ev.id != id);
            if (window.fullCalendarInstance) {
              const oldEv = window.fullCalendarInstance.getEventById(id);
              if (oldEv) oldEv.remove();
            }
            renderUpcoming(events);
            bootstrap.Modal.getInstance(document.getElementById('availabilityModal')).hide();
            document.getElementById('availabilityForm').reset();
          } else {
            alert('Failed to delete availability.');
          }
        });
    };
  </script>
</body>

</html>