<div class="modal fade" id="manageTemplatesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-lg-custom">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Birthday Greeting Templates</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="process/process_birthday.php" method="POST" enctype="multipart/form-data" class="mb-3">
                    <input type="hidden" name="action" value="add_template">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="title" class="form-control" placeholder="Template Title" required>
                        </div>
                        <div class="col-md-4">
                            <input type="file" name="image" class="form-control" accept="image/*,image/gif">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success w-100"><i class="fas fa-plus"></i>
                                Add
                                Template</button>
                        </div>
                    </div>
                </form>
                <div class="row">
                    <?php foreach ($templates as $t): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <?php if ($t['image']): ?>
                                    <img src="../../uploads/birthday_templates/<?php echo htmlspecialchars($t['image']); ?>"
                                        class="card-img-top template-thumb">
                                <?php endif; ?>
                                <div class="card-body p-2">
                                    <b><?php echo htmlspecialchars($t['title']); ?></b>
                                    <form action="process/process_birthday.php" method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="delete_template">
                                        <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                        <button type="button" class="btn btn-sm btn-danger float-end"
                                            onclick="setDeleteTemplateId(<?php echo $t['id']; ?>);" data-bs-toggle="modal"
                                            data-bs-target="#deleteTemplateConfirmModal">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('confirmDeleteTemplateBtn').addEventListener('click', function () {
            document.getElementById('deleteTemplateForm').dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });

        const deleteTemplateForm = document.getElementById('deleteTemplateForm');
        if (deleteTemplateForm) {
            deleteTemplateForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(deleteTemplateForm);
                fetch('process/process_birthday.php', {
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
                            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteTemplateConfirmModal'));
                            if (deleteModal) deleteModal.hide();
                            showToast(data.message || "Template deleted!");
                            setTimeout(() => { location.reload(); }, 1500);
                        } else {
                            showToast(data.message || "Failed to delete template.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }


        const addTemplateForm = document.querySelector('#manageTemplatesModal form[action="process/process_birthday.php"]');
        if (addTemplateForm) {
            addTemplateForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(addTemplateForm);
                fetch('process/process_birthday.php', {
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
                            showToast(data.message || "Template added!");
                            setTimeout(() => { location.reload(); }, 1500);
                        } else {
                            showToast(data.message || "Failed to add template.", "error");
                        }
                    })
                    .catch(err => {
                        showToast("Something went wrong: " + err, "error");
                    });
            });
        }
    });
</script>