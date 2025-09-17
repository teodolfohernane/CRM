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
    setupOtherDropdown('sales-rep-dropdown', 'sales-rep-other-container', 'sales-rep-other-input', 'sales-rep-other-save', 'sales_rep');
    setupOtherDropdown('type-dropdown', 'type-other-container', 'type-other-input', 'type-other-save', 'type');
    setupOtherDropdown('carrier-driver-dropdown', 'carrier-driver-other-container', 'carrier-driver-other-input', 'carrier-driver-other-save', 'carrier_driver');
    setupOtherDropdown('equipment-type-dropdown', 'equipment-type-other-container', 'equipment-type-other-input', 'equipment-type-other-save', 'equipment_type');
    setupOtherDropdown('truck-dropdown', 'truck-other-container', 'truck-other-input', 'truck-other-save', 'truck');
    setupOtherDropdown('trailer-dropdown', 'trailer-other-container', 'trailer-other-input', 'trailer-other-save', 'trailer');
});

function setupOtherDropdown(dropdownId, containerId, inputId, saveBtnId, type) {
    const dropdown = document.getElementById(dropdownId);
    const container = document.getElementById(containerId);
    const input = document.getElementById(inputId);
    const saveBtn = document.getElementById(saveBtnId);
    if (!dropdown) return;
    dropdown.addEventListener('change', function() {
        if (this.value === 'other') {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    });
    saveBtn.addEventListener('click', function() {
        const newValue = input.value.trim();
        if (!newValue) return;
        fetch('ajax/save_dropdown_option.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `type=${encodeURIComponent(type)}&value=${encodeURIComponent(newValue)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const option = document.createElement('option');
                option.value = newValue;
                option.text = newValue;
                dropdown.add(option, dropdown.options.length - 1);
                dropdown.value = newValue;
                container.style.display = 'none';
                input.value = '';
            } else {
                alert('Failed to save new value.');
            }
        });
    });
} 