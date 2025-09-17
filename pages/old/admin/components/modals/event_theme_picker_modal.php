<div class="modal fade" id="themePickerModal" tabindex="-1" aria-labelledby="themePickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="themePickerModalLabel">Choose Event Card Theme</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 d-flex flex-wrap" style="gap: 0.5rem;">
                    <?php foreach ($preset_gradients as $g): ?>
                        <span class="gradient-box event-gradient-box"
                            data-gradient="<?= htmlspecialchars($g['gradient']) ?>"
                            style="background:<?= $g['gradient'] ?>"></span>
                    <?php endforeach; ?>
                </div>
                <input type="text" id="customThemeInput" class="form-control mt-2"
                    placeholder="Or paste custom CSS gradient">
            </div>
            <div class="modal-footer">
                <button type="button" id="applyThemeBtn" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </div>
</div>