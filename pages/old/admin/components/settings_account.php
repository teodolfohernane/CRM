<div class="card p-4 shadow-sm border-0 w-100">
    <h5 class="" style="border-left:4px solid var(--profile-border-color); padding-left:10px;">Your Profile</h5>
    <p class="text-muted mb-4" style="font-size:15px;">
        Update your account details and profile picture.
    </p>
    <form method="post" id="profileForm" action="" enctype="multipart/form-data">
        <div class="mb-3 row align-items-center">
            <div class="col-sm-8">
                <label for="name" class="form-label mb-1" style="font-weight:600;">Name</label>
                <input type="text" class="form-control mb-3" id="name" name="name" value="" required>
                <label for="email" class="form-label mb-1" style="font-weight:600;">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="" required>
            </div>
            <div class="col-sm-4 text-center">
                <label class="form-label d-block mb-2" style="font-weight:400;color:#666;">Profile Picture</label>
                <div class="position-relative d-inline-block" style="width:90px;height:90px;">
                    <img id="profile_photo_img" src="../../media/asset-corp.png" alt="Profile Picture"
                        class="rounded-circle" width="100" height="100"
                        style="object-fit:cover; background:#f3f3f3; border:none; box-shadow:0 4px 16px rgba(0,0,0,0.10), 0 0 0 3px #fff;">
                    <label for="profile_photo" class="position-absolute"
                        style="right:-1px; bottom:-20px; background:#222; border-radius:50%; width:28px; height:28px; display:flex; align-items:center; justify-content:center; cursor:pointer; border:2px solid #fff; box-shadow:0 2px 6px rgba(0,0,0,0.08);">
                        <svg width="16" height="16" fill="#fff" viewBox="0 0 16 16">
                            <circle cx="8" cy="8" r="7" fill="none" />
                            <path d="M8 11V5M8 5l-3 3M8 5l3 3" stroke="#fff" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*" class="d-none">
                    </label>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-2" style="font-weight:500;">
            <span class="me-1"></span>Save Changes
        </button>
    </form>

    <hr class="my-2">

    <h5 class="mb-3" style="border-left:4px solid var(--profile-border-color); padding-left:10px;">Your Password</h5>
    <form id="passwordForm" method="post" action="">
        <div class="mb-3">
            <label for="new_password" class="form-label">New Password</label>
            <input type="password" class="form-control" id="new_password" name="new_password"
                autocomplete="new-password">
        </div>
        <div class="mb-4">
            <label for="confirm_password" class="form-label">Confirm Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                autocomplete="new-password">
            <div class="invalid-feedback">Passwords do not match.</div>
            <div class="valid-feedback">Passwords match.</div>
        </div>
        <button type="submit" class="btn btn-outline">Change Password</button>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        fetch('api/session_info.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success' && data.admin) {
                    document.getElementById('name').value = data.admin.name || '';
                    document.getElementById('email').value = data.admin.email || '';
                    if (data.admin.profile_photo) {
                        document.getElementById('profile_photo_img').src = '../../uploads/profile_photos/' + data.admin.profile_photo;
                    }
                }
            });


        const photoInput = document.getElementById('profile_photo');
        const photoImg = document.getElementById('profile_photo_img');
        if (photoInput && photoImg) {
            photoInput.addEventListener('change', function (e) {
                if (e.target.files && e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        photoImg.src = ev.target.result;
                    };
                    reader.readAsDataURL(e.target.files[0]);
                }
            });
        }
    });

    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(profileForm);
            fetch('process/process_update_profile.php', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message || "Operation completed successfully!");
                        setTimeout(() => {
                            window.location.replace(window.location.href.split('?')[0]);
                        }, 1700);
                    } else {
                        alert(data.message);
                    }
                });
        });
    }


    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');

    function checkPasswordMatch() {
        if (!newPassword.value && !confirmPassword.value) {
            confirmPassword.classList.remove('is-invalid', 'is-valid');
            return;
        }
        if (newPassword.value === confirmPassword.value) {
            confirmPassword.classList.remove('is-invalid');
            confirmPassword.classList.add('is-valid');
        } else {
            confirmPassword.classList.remove('is-valid');
            confirmPassword.classList.add('is-invalid');
        }
    }

    newPassword.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);


    const passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(passwordForm);
            fetch('process/process_update_password.php', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showToast(data.message || "Password changed successfully!");
                        setTimeout(() => {
                            window.location.replace(window.location.href.split('?')[0]);
                        }, 1700);
                    } else {
                        showToast(data.message || "Failed to change password.", "error");
                    }
                });
        });
    }   
</script>