    <!-- Reminder Notification Logic for Drivers -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const notificationContainer = document.createElement('div');
            notificationContainer.id = 'reminder-notification-container';
            notificationContainer.style.position = 'fixed';
            notificationContainer.style.top = '20px';
            notificationContainer.style.left = '50%';
            notificationContainer.style.transform = 'translateX(-50%)';
            notificationContainer.style.zIndex = '1050';
            notificationContainer.style.display = 'flex';
            notificationContainer.style.flexDirection = 'column';
            notificationContainer.style.gap = '10px';
            document.body.appendChild(notificationContainer);

            let activeReminders = [];
            let currentIntervalId = null;

            function displayReminders() {
                notificationContainer.innerHTML = '';
                activeReminders.forEach(reminder => {
                    const notificationDiv = document.createElement('div');
                    notificationDiv.id = `reminder-notification-${reminder.id}`;

                    let priorityBorderClass = '';
                    switch (reminder.priority_level) {
                        case 'critical':
                            priorityBorderClass = 'border-red-500';
                            break;
                        case 'medium':
                            priorityBorderClass = 'border-yellow-500';
                            break;
                        default:
                            priorityBorderClass = 'border-blue-500';
                            break;
                    }

                    notificationDiv.className = `reminder-toast bg-gray-800 text-white p-4 rounded-lg shadow-lg flex items-center justify-between gap-4 border-l-4 ${priorityBorderClass}`;
                    notificationDiv.style.minWidth = '350px';

                    notificationDiv.innerHTML = `
                    <span class=\"font-semibold\">${reminder.content}</span>
                    <button data-id=\"${reminder.id}\" class=\"mark-done-toast-btn bg-gray-200 text-gray-800 text-xs px-3 py-1 rounded-md hover:bg-gray-300 transition-colors\">
                        Mark as Done
                    </button>
                `;
                    notificationContainer.appendChild(notificationDiv);
                });

                if (currentIntervalId) {
                    clearInterval(currentIntervalId);
                }

                if (activeReminders.length > 0) {
                    notificationContainer.style.display = 'flex';
                    notificationContainer.style.visibility = 'visible';
                    currentIntervalId = setInterval(() => {
                        notificationContainer.style.visibility = notificationContainer.style.visibility === 'hidden' ? 'visible' : 'hidden';
                    }, 5000);
                } else {
                    notificationContainer.style.display = 'none';
                }
            }

            function fetchDueReminders() {
                fetch('ajax/get_due_reminders.php')
                    .then(response => {
                        if (!response.ok) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        if (data.status === 'success' && data.reminders) {
                            if (JSON.stringify(activeReminders) !== JSON.stringify(data.reminders)) {
                                activeReminders = data.reminders;
                                displayReminders();
                            }
                        } else if (data.status === 'error') {
                            console.log('Could not fetch reminders: ' + data.message);
                        }
                    })
                    .catch(error => console.error('Error fetching reminders:', error));
            }

            notificationContainer.addEventListener('click', function(e) {
                const button = e.target.closest('.mark-done-toast-btn');
                if (button) {
                    const reminderId = button.dataset.id;
                    const formData = new FormData();
                    formData.append('reminder_id', reminderId);
                    fetch('../../ajax/mark_reminder_done.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                activeReminders = activeReminders.filter(r => r.id != reminderId);
                                displayReminders();
                            } else {
                                alert('Error: ' + (data.message || 'Could not update reminder.'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An unexpected error occurred.');
                        });
                }
            });

            fetchDueReminders();
            setInterval(fetchDueReminders, 15000);
        });
    </script>