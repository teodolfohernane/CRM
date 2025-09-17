var win = navigator.platform.indexOf('Win') > -1;
if (win && document.querySelector('#sidenav-scrollbar')) {
  var options = {
    damping: '0.5'
  }
  Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
}

// Function to load notes for dashboard display
function loadDashboardNotes() {
  fetch('../config/get_notes.php')
    .then(response => response.json())
    .then(data => {
      if (data.status === 'success') {
        const notesContainer = document.getElementById('notesContainer');
        const notesCount = document.getElementById('notesCount');

        // Update the notes count
        notesCount.textContent = data.total_count;

        notesContainer.innerHTML = '';

        data.notes.forEach(note => {
          const noteDate = new Date(note.created_at);
          const formattedDate = noteDate.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
          });

          const noteElement = document.createElement('div');
          noteElement.className = 'col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-4';
          noteElement.innerHTML = `
                <div class="note-card">
                  <div class="note-actions">
                    <button class="delete-note" data-note-id="${note.id}">
                      <i class="fas fa-times"></i>
                    </button>
                  </div>
                  <div class="note-content">${note.content}</div>
                  <div class="note-meta">
                    <div class="note-reminder">
                      <i class="fas fa-clock me-1"></i>
                      ${note.reminder_time} ${note.time_unit}
                    </div>
                    <div class="note-date">${formattedDate}</div>
                  </div>
                </div>
              `;
          notesContainer.appendChild(noteElement);
        });

        // Add event listeners for delete buttons
        document.querySelectorAll('.delete-note').forEach(button => {
          button.addEventListener('click', function () {
            const noteId = this.dataset.noteId;
            if (confirm('Are you sure you want to delete this note?')) {
              deleteNote(noteId);
            }
          });
        });
      }
    })
    .catch(error => {
      console.error('Error loading notes:', error);
    });
}

function deleteNote(noteId) {
  fetch('../config/delete_note.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ noteId: noteId })
  })
    .then(response => response.json())
    .then(data => {
      if (data.status === 'success') {
        loadDashboardNotes(); // Reload notes after deletion
      } else {
        alert('Error deleting note: ' + data.message);
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error deleting note');
    });
}

// Load dashboard notes when the page loads
document.addEventListener('DOMContentLoaded', function () {
  loadDashboardNotes();
});