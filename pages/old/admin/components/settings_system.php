<?php
$stmt = $conn->prepare("SELECT setting_value FROM tblsystem_settings WHERE setting_key = 'logo_url' LIMIT 1");
$stmt->execute();
$logo_url = $stmt->fetchColumn();

$logo_path = $logo_url ? ('../../' . ltrim($logo_url, '/')) : '../../media/asset-corp.png';
?>
<div class="card p-4 shadow-sm border-0 w-100">
    <h5 class="" style="border-left:4px solid #1a76bf; padding-left:10px;">System Settings</h5>
    <p class="text-muted mb-4" style="font-size:15px;">
        Update your company information and logo.
    </p>
    <form id="systemForm" enctype="multipart/form-data" class="mb-4">
        <div class="mb-3 text-center">
            <div style="position:relative; display:inline-block;">
                <img id="companyLogoPreview" src="<?php echo htmlspecialchars($logo_path); ?>" alt="Logo"
                    style="width:110px;height:110px;object-fit:cover;border-radius:50%;box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                <label for="companyLogoInput"
                    style="position:absolute;bottom:0;right:0;background:#fff;border-radius:50%;padding:8px;box-shadow:0 2px 8px rgba(0,0,0,0.12);cursor:pointer;">
                    <i class="fa fa-image" style="font-size:20px;color:#222;"></i>
                    <input type="file" id="companyLogoInput" name="logo_file" accept=".jpg,.jpeg,.png,.gif,.webp"
                        style="display:none;">
                </label>
            </div>
            <div class="form-text mt-2">Allowed: jpg, jpeg, png, gif, webp</div>
        </div>
        <button type="submit" class="btn btn-primary mt-2">Save General</button>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const logoInput = document.getElementById('companyLogoInput');
        const logoPreview = document.getElementById('companyLogoPreview');
        if (logoInput && logoPreview) {
            logoInput.addEventListener('change', function (e) {
                if (e.target.files && e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        logoPreview.src = ev.target.result;
                    };
                    reader.readAsDataURL(e.target.files[0]);
                }
            });
        }

        const systemForm = document.getElementById('systemForm');
        if (systemForm) {
            systemForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(systemForm);
                fetch('process/process_update_system.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast(data.message || "System settings updated!");
                            setTimeout(() => { window.location.reload(); }, 1700);
                        } else {
                            showToast(data.message || "Failed to update settings.", "error");
                        }
                    })
                    .catch(() => {
                        showToast("Network error.", "error");
                    });
            });
        }
    });
</script>