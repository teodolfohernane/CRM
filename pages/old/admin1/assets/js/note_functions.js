// Function to load notes
function loadNotes() {
    fetch('../config/get_notes.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Check and start notifications for notes
                checkAndStartNotifications(data.notes);
            }
        })
        .catch(error => {
            console.error('Error loading notes:', error);
        });
}

// Function to delete a note
function deleteNote(noteId) {
    fetch('../config/delete_note.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            noteId: noteId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Stop notification for deleted note
            stopNotificationCycle(noteId);
            loadNotes(); // Reload notes after deletion
        } else {
            alert(data.message || 'Error deleting note');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error deleting note. Please try again.');
    });
}

// Load notes when the page loads
document.addEventListener('DOMContentLoaded', function() {
    loadNotes();
}); 