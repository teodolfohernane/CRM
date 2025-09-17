<div class="modal fade" id="addBirthdayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-lg-custom">
        <div class="modal-content">
            <form action="process/process_birthday.php" method="POST" enctype="multipart/form-data"
                id="addBirthdayForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Post a Birthday Greeting</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2 position-relative">
                        <label class="form-label">Celebrant</label>
                        <input type="text" class="form-control" id="celebrantSearchInput" placeholder="Search user..."
                            autocomplete="off">
                        <input type="hidden" name="user_id" id="celebrantUserId" required>
                        <div id="celebrantSuggestions" class="autocomplete-suggestions" style="display:none;"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Greeting Message</label>
                        <textarea name="greeting" class="form-control" rows="3" id="greetingInput" required></textarea>
                        <div class="form-text">
                            <a href="#" id="autoGenerateBtn">Auto-generate message</a>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Choose Template</label>
                        <div class="d-flex flex-wrap gap-2" id="templateRadioGroup">
                            <?php foreach ($templates as $t): ?>
                                <div class="form-check">
                                    <input class="form-check-input template-radio" type="radio" name="template_id"
                                        id="template<?php echo $t['id']; ?>" value="<?php echo $t['id']; ?>"
                                        data-bg="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>">
                                    <label class="form-check-label" for="template<?php echo $t['id']; ?>">
                                        <?php if ($t['image']): ?>
                                            <img src="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                                class="template-thumb">
                                        <?php endif; ?>
                                        <span class="small"><?php echo htmlspecialchars($t['title']); ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                            <div class="form-check">
                                <input class="form-check-input template-radio" type="radio" name="template_id"
                                    id="templateNone" value="" checked data-bg="">
                                <label class="form-check-label" for="templateNone">None</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Image/GIF</label>
                        <input type="file" name="image" class="form-control" accept="image/*,image/gif">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Destination</label>
                        <div class="destination-checkbox-group">
                            <label class="destination-checkbox">
                                <input type="checkbox" name="destination[]" value="Announcement Board" checked>
                                <i class="fas fa-bullhorn destination-icon"></i>
                                <span>Announcement Board</span>
                            </label>
                            <label class="destination-checkbox">
                                <input type="checkbox" name="destination[]" value="Group Chat" disabled>
                                <i class="fas fa-comments destination-icon"></i>
                                <span>Group Chat</span>
                            </label>
                            <label class="destination-checkbox">
                                <input type="checkbox" name="destination[]" value="Dashboard Banner" disabled>
                                <i class="fas fa-tv destination-icon"></i>
                                <span>Dashboard Banner</span>
                            </label>
                            <label class="destination-checkbox">
                                <input type="checkbox" name="destination[]" value="Email" disabled>
                                <i class="fas fa-envelope destination-icon"></i>
                                <span>Email</span>
                            </label>
                            <label class="destination-checkbox">
                                <input type="checkbox" name="destination[]" value="SMS" disabled>
                                <i class="fas fa-sms destination-icon"></i>
                                <span>SMS</span>
                            </label>
                        </div>
                        <div class="form-text text-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Only <b>Announcement Board</b> is available for now.
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Schedule</label>
                        <input type="datetime-local" name="scheduled_at" class="form-control"
                            value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                    </div>
                    <div class="mb-2">
                        <button type="button" class="btn btn-outline" id="previewBtn">Preview
                            Post</button>
                    </div>
                    <div id="previewArea" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post Greeting</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('#addBirthdayForm');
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
                        const modal = bootstrap.Modal.getInstance(document.getElementById('addBirthdayModal'));
                        if (modal) modal.hide();
                        showToast(data.message || "Birthday greeting posted!");
                        setTimeout(() => { location.reload(); }, 1500);
                    } else {
                        showToast(data.message || "Failed to post greeting.", "error");
                    }
                })
                .catch(() => {
                    showToast("Something went wrong.", "error");
                });
        });
    });
</script>