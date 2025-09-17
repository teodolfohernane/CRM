<?php

$selected = 'green';
if (isset($_SESSION['admin_id'])) {
    $user_id = $_SESSION['admin_id'];
    $usertype = $_SESSION['user_type'] ?? 'admin';
    $stmt = $conn->prepare("SELECT theme_color FROM tbl_system_theme WHERE user_id = ? AND usertype = ? LIMIT 1");
    $stmt->execute([$user_id, $usertype]);
    $theme_row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($theme_row && in_array($theme_row['theme_color'], ['green', 'blue', 'light', 'dark'])) {
        $selected = $theme_row['theme_color'];
    }
}
?>

<div class="card p-4 shadow-sm border-0 w-100">
    <h5 class="" style="border-left:4px solid #1a76bf; padding-left:10px;">Theme</h5>
    <p class="text-muted mb-4" style="font-size:15px;">Customize the appearance of your admin panel.</p>
    <form id="themeForm" method="post" action="">
        <div class="row g-3" id="theme-options">
            <?php
            $themes = [
                ['value' => 'green', 'label' => 'Green', 'img' => '../../media/green-theme.jpg'],
                ['value' => 'blue', 'label' => 'Blue', 'img' => '../../media/blue-theme.jpg'],
                ['value' => 'light', 'label' => 'Light mode', 'img' => '../../media/light-theme.jpg'],
                ['value' => 'dark', 'label' => 'Dark mode', 'img' => '../../media/black-theme.jpg'],
            ];
            ?>
            <?php foreach ($themes as $theme): ?>
                <div class="col-4 col-md-2 text-center">
                    <input type="radio" class="btn-check" name="theme" id="theme_<?php echo $theme['value']; ?>"
                        value="<?php echo $theme['value']; ?>" autocomplete="off" <?php if ($selected === $theme['value'])
                               echo 'checked'; ?>>
                    <label for="theme_<?php echo $theme['value']; ?>" class="theme-select-label d-block p-2 border rounded-3 mb-2 position-relative <?php if ($selected === $theme['value'])
                           echo 'border-dark shadow-sm selected-theme'; ?>" style="cursor:pointer;">
                        <img src="<?php echo $theme['img']; ?>" alt="<?php echo $theme['label']; ?>"
                            style="width:100%;max-width:110px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                        <span
                            class="theme-checkmark position-absolute top-0 end-0 translate-middle badge rounded-circle bg-success"
                            style="width:30px;height:30px;display:none;align-items:center;justify-content:center;">
                            <svg width="18" height="18" fill="#fff" viewBox="0 0 16 16">
                                <path
                                    d="M6.173 12.027a.75.75 0 0 1-1.06 0l-2.14-2.14a.75.75 0 1 1 1.06-1.06l1.61 1.61 4.97-4.97a.75.75 0 1 1 1.06 1.06l-5.5 5.5z" />
                            </svg>
                        </span>
                    </label>
                    <div class="fw-semibold" style="font-size:15px;">
                        <?php echo $theme['label']; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary mt-4">Save Preference</button>
    </form>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const radios = document.querySelectorAll('input[name="theme"]');
        radios.forEach(radio => {
            radio.addEventListener('change', function () {
                document.querySelectorAll('.theme-select-label').forEach(label => {
                    label.classList.remove('border-dark', 'shadow-sm', 'selected-theme');
                    label.querySelector('.theme-checkmark').style.display = 'none';
                });
                const selectedLabel = document.querySelector('label[for="' + this.id + '"]');
                selectedLabel.classList.add('border-dark', 'shadow-sm', 'selected-theme');
                selectedLabel.querySelector('.theme-checkmark').style.display = 'flex';
            });
            if (radio.checked) {
                const selectedLabel = document.querySelector('label[for="' + radio.id + '"]');
                selectedLabel.querySelector('.theme-checkmark').style.display = 'flex';
            }
        });

        const themeForm = document.getElementById('themeForm');
        if (themeForm) {
            themeForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(themeForm);
                fetch('process/process_update_theme.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast(data.message || "Theme saved!");
                            setTimeout(() => { window.location.reload(); }, 1700);
                        } else {
                            showToast(data.message || "Failed to save theme.", "error");
                        }
                    })
                    .catch(() => {
                        showToast("Network error.", "error");
                    });
            });
        }
    });
</script>