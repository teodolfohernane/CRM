 <?php foreach ($greetings as $g): ?>
     <div class="modal fade" id="editBirthdayModal<?php echo $g['id']; ?>" tabindex="-1" aria-hidden="true">
         <div class="modal-dialog modal-lg modal-lg-custom">
             <div class="modal-content">
                 <form action="process/process_birthday.php" method="POST" enctype="multipart/form-data" id="editBirthdayForm<?php echo $g['id']; ?>">
                     <input type="hidden" name="action" value="edit">
                     <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                     <div class="modal-header">
                         <h5 class="modal-title">Edit Birthday Greeting</h5>
                         <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                     </div>
                     <div class="modal-body">
                         <div class="mb-2">
                             <label class="form-label">Celebrant</label>
                             <select name="user_id" class="form-select" id="editCelebrantSelect<?php echo $g['id']; ?>" required>
                                 <option value="">-- Select User --</option>
                                 <?php foreach ($users as $u): ?>
                                     <option value="<?php echo $u['id']; ?>"
                                         data-name="<?php echo htmlspecialchars($u['name']); ?>"
                                         data-photo="<?php echo htmlspecialchars($u['profile_photo']); ?>"
                                         <?php if ($u['id'] == $g['user_id']) echo 'selected'; ?>>
                                         <?php echo htmlspecialchars($u['name']); ?>
                                     </option>
                                 <?php endforeach; ?>
                             </select>
                         </div>
                         <div class="mb-2">
                             <label class="form-label">Greeting Message</label>
                             <textarea name="greeting" class="form-control" rows="3" id="editGreetingInput<?php echo $g['id']; ?>" required><?php echo htmlspecialchars($g['greeting']); ?></textarea>
                             <div class="form-text">
                                 <a href="#" id="editAutoGenerateBtn<?php echo $g['id']; ?>">Auto-generate message</a>
                             </div>
                         </div>
                         <div class="mb-2">
                             <label class="form-label">Choose Template</label>
                             <div class="d-flex flex-wrap gap-2" id="editTemplateRadioGroup<?php echo $g['id']; ?>">
                                 <?php foreach ($templates as $t): ?>
                                     <div class="form-check">
                                         <input class="form-check-input edit-template-radio<?php echo $g['id']; ?>" type="radio"
                                             name="template_id" id="editTemplate<?php echo $t['id']; ?>_<?php echo $g['id']; ?>"
                                             value="<?php echo $t['id']; ?>"
                                             data-bg="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                             <?php if ($g['template_id'] == $t['id']) echo 'checked'; ?>>
                                         <label class="form-check-label" for="editTemplate<?php echo $t['id']; ?>_<?php echo $g['id']; ?>">
                                             <?php if ($t['image']): ?>
                                                 <img src="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                                     class="template-thumb">
                                             <?php endif; ?>
                                             <span class="small"><?php echo htmlspecialchars($t['title']); ?></span>
                                         </label>
                                     </div>
                                 <?php endforeach; ?>
                                 <div class="form-check">
                                     <input class="form-check-input edit-template-radio<?php echo $g['id']; ?>" type="radio"
                                         name="template_id" id="editTemplateNone_<?php echo $g['id']; ?>" value="" data-bg=""
                                         <?php if (!$g['template_id']) echo 'checked'; ?>>
                                     <label class="form-check-label" for="editTemplateNone_<?php echo $g['id']; ?>">None</label>
                                 </div>
                             </div>
                         </div>
                         <div class="mb-2">
                             <label class="form-label">Image/GIF</label>
                             <input type="file" name="image" class="form-control" accept="image/*,image/gif" id="editImageInput<?php echo $g['id']; ?>">
                             <?php if ($g['image']): ?>
                                 <div class="mt-2">
                                     <img src="../../uploads/birthdays/<?php echo htmlspecialchars($g['image']); ?>" class="greeting-img-thumb" alt="Current Image">
                                     <div class="form-text">Current image. Upload to replace.</div>
                                 </div>
                             <?php endif; ?>
                         </div>
                         <div class="destination-checkbox-group">
                             <label class="destination-checkbox">
                                 <input type="checkbox" name="destination[]" value="Announcement Board"
                                     <?php if (strpos($g['destination'], 'Announcement Board') !== false) echo 'checked'; ?>>
                                 <i class="fas fa-bullhorn destination-icon"></i>
                                 <span>Announcement Board</span>
                             </label>
                             <label class="destination-checkbox">
                                 <input type="checkbox" name="destination[]" value="Group Chat" disabled
                                     <?php if (strpos($g['destination'], 'Group Chat') !== false) echo 'checked'; ?>>
                                 <i class="fas fa-comments destination-icon"></i>
                                 <span>Group Chat</span>
                             </label>
                             <label class="destination-checkbox">
                                 <input type="checkbox" name="destination[]" value="Dashboard Banner" disabled
                                     <?php if (strpos($g['destination'], 'Dashboard Banner') !== false) echo 'checked'; ?>>
                                 <i class="fas fa-tv destination-icon"></i>
                                 <span>Dashboard Banner</span>
                             </label>
                             <label class="destination-checkbox">
                                 <input type="checkbox" name="destination[]" value="Email" disabled
                                     <?php if (strpos($g['destination'], 'Email') !== false) echo 'checked'; ?>>
                                 <i class="fas fa-envelope destination-icon"></i>
                                 <span>Email</span>
                             </label>
                             <label class="destination-checkbox">
                                 <input type="checkbox" name="destination[]" value="SMS" disabled
                                     <?php if (strpos($g['destination'], 'SMS') !== false) echo 'checked'; ?>>
                                 <i class="fas fa-sms destination-icon"></i>
                                 <span>SMS</span>
                             </label>
                         </div>
                         <div class="form-text text-warning">
                             <i class="fas fa-exclamation-triangle"></i>
                             Only <b>Announcement Board</b> is available for now.
                         </div>
                         <div class="mb-2">
                             <label class="form-label">Schedule</label>
                             <input type="datetime-local" name="scheduled_at" class="form-control"
                                 value="<?php echo date('Y-m-d\TH:i', strtotime($g['scheduled_at'])); ?>" required>
                         </div>
                         <div class="mb-2">
                             <button type="button" class="btn btn-outline-primary" id="editPreviewBtn<?php echo $g['id']; ?>">Preview Post</button>
                         </div>
                         <div id="editPreviewArea<?php echo $g['id']; ?>" class="mt-3"></div>
                     </div>
                     <div class="modal-footer">
                         <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                         <button type="submit" class="btn btn-primary">Update Greeting</button>
                     </div>
                 </form>
             </div>
         </div>
     </div>
 <?php endforeach; ?>


 <script>
document.addEventListener('DOMContentLoaded', function () {
    <?php foreach ($greetings as $g): ?>
    (function() {
        const form = document.getElementById('editBirthdayForm<?php echo $g['id']; ?>');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            fetch(form.getAttribute('action'), {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(async r => {
                let data;
                try {
                    data = await r.json();
                } catch (err) {
                    const text = await r.text();
                    showToast("Server error: " + text, "error");
                    return;
                }
                if (data.success) {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editBirthdayModal<?php echo $g['id']; ?>'));
                    if (modal) modal.hide();
                    showToast(data.message || "Birthday greeting updated!");
                    setTimeout(() => { location.reload(); }, 1500);
                } else {
                    showToast(data.message || "Failed to update greeting.", "error");
                }
            })
            .catch(() => {
                showToast("Something went wrong.", "error");
            });
        });
    })();
    <?php endforeach; ?>
});
</script>