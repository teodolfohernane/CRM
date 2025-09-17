let currentUserPermissions = {};

function initializePermissions(permissions) {
    currentUserPermissions = permissions;
}

function togglePassword(fieldId, el) {
    const input = document.getElementById(fieldId);
    if (input.type === 'password') {
        input.type = 'text';
        el.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
        input.type = 'password';
        el.innerHTML = '<i class="fas fa-eye"></i>';
    }
}

function initializeAddUserModal() {
    document.getElementById('addUserTypeSelect').addEventListener('change', function () {
        var roleTypeGroup = document.getElementById('roleTypeGroup');
        if (this.value === 'driver') {
            roleTypeGroup.style.display = '';
        } else {
            roleTypeGroup.style.display = 'none';
            document.getElementById('roleTypeSelect').value = '';
        }

        var companyGroup = document.getElementById('addCompanyGroup');
        var departmentGroup = document.getElementById('addDepartmentGroup');
        if (this.value === 'driver') {
            companyGroup.style.display = '';
            departmentGroup.style.display = 'none';
            document.getElementById('addDepartmentSelect').value = '';
        } else if (this.value === 'admin') {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = 'none';
            document.getElementById('addCompany').value = '';
            document.getElementById('addDepartmentSelect').value = '';
        } else if (this.value) {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = '';
            document.getElementById('addCompany').value = '';
        } else {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = 'none';
            document.getElementById('addCompany').value = '';
            document.getElementById('addDepartmentSelect').value = '';
        }

        var userType = this.value;
        ['addAdminModules', 'addAccountingModules', 'addDispatchModules', 'addDriverModules', 'addSafetyModules', 'addSalesModules', 'addItModules'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = 'none';
        });
        var modsSection = document.getElementById('addModuleAccessSection');
        modsSection.style.display = userType ? '' : 'none';

        if (userType === 'admin') {
            document.getElementById('addAdminModules').style.display = '';
        } else if (userType === 'accounting') {
            document.getElementById('addAccountingModules').style.display = '';
        } else if (userType === 'dispatch') {
            document.getElementById('addDispatchModules').style.display = '';
        } else if (userType === 'driver') {
            document.getElementById('addDriverModules').style.display = '';
        } else if (userType === 'safety') {
            document.getElementById('addSafetyModules').style.display = '';
        } else if (userType === 'sales') {
            document.getElementById('addSalesModules').style.display = '';
        } else if (userType === 'it') {
            document.getElementById('addItModules').style.display = '';
        }
    });
}

function initializeEditUserModal() {
    document.getElementById('editUserType').addEventListener('change', function () {
        var group = document.getElementById('editRoleTypeGroup');
        if (this.value === 'driver') {
            group.style.display = '';
        } else {
            group.style.display = 'none';
            document.getElementById('editRoleTypeSelect').value = '';
        }
        var companyGroup = document.getElementById('editCompanyGroup');
        var departmentGroup = document.getElementById('editDepartmentGroup');
        if (this.value === 'driver') {
            companyGroup.style.display = '';
            departmentGroup.style.display = 'none';
            document.getElementById('editDepartmentSelect').value = '';
        } else if (this.value === 'admin') {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = 'none';
            document.getElementById('editCompany').value = '';
            document.getElementById('editDepartmentSelect').value = '';
        } else if (this.value) {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = '';
            document.getElementById('editCompany').value = '';
        } else {
            companyGroup.style.display = 'none';
            departmentGroup.style.display = 'none';
            document.getElementById('editCompany').value = '';
            document.getElementById('editDepartmentSelect').value = '';
        }
    });
}

function openEditUserModal(userJson) {
    var user = JSON.parse(userJson);
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editName').value = user.name;
    document.getElementById('editEmail').value = user.email;
    document.getElementById('editUserType').value = user.user_type;
    document.getElementById('editBirthdate').value = user.birthdate || '';
    document.getElementById('editPassword').value = '';

    var companyGroup = document.getElementById('editCompanyGroup');
    var departmentGroup = document.getElementById('editDepartmentGroup');

    if (user.user_type === 'driver') {
        companyGroup.style.display = '';
        departmentGroup.style.display = 'none';
        document.getElementById('editCompany').value = user.company || '';
        document.getElementById('editDepartmentSelect').value = '';
    } else {
        companyGroup.style.display = 'none';
        departmentGroup.style.display = '';
        document.getElementById('editCompany').value = '';
        document.getElementById('editDepartmentSelect').value = user.department || '';
    }

    var roleTypeGroup = document.getElementById('editRoleTypeGroup');
    var roleTypeSelect = document.getElementById('editRoleTypeSelect');

    if (user.user_type === 'driver') {
        roleTypeGroup.style.display = '';
        let found = false;
        for (let i = 0; i < roleTypeSelect.options.length; i++) {
            if (roleTypeSelect.options[i].value === user.role_type) {
                found = true;
                break;
            }
        }
        if (!found && user.role_type) {
            let opt = document.createElement('option');
            opt.value = user.role_type;
            opt.text = user.role_type.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
            roleTypeSelect.appendChild(opt);
        }
        roleTypeSelect.value = user.role_type || '';
    } else {
        roleTypeGroup.style.display = 'none';
        roleTypeSelect.value = '';
    }
    var modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}

let userIdToDelete = null;

function deleteUserDirect(userId) {
    userIdToDelete = userId;
    var modal = new bootstrap.Modal(document.getElementById('deleteUserConfirmModal'));
    modal.show();
}

function deleteUser() {
    userIdToDelete = document.getElementById('editUserId').value;
    var modal = new bootstrap.Modal(document.getElementById('deleteUserConfirmModal'));
    modal.show();
}

function initializeDeleteUserModal() {
    document.getElementById('confirmDeleteUserBtn').addEventListener('click', function () {
        if (userIdToDelete) {
            document.getElementById('deleteUserId').value = userIdToDelete;
        }
    });
}

function openPermissionsModal(userId, userName) {
    const sectionPrefix = 'perm-';
    document.getElementById('permUserId').value = userId;
    document.getElementById('permUserName').textContent = userName;

    ['permAdminModules', 'permAccountingModules', 'permDispatchModules', 'permDriverModules', 'permSafetyModules'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
    document.getElementById('permModuleAccessSection').style.display = 'none';

    document.querySelectorAll('#permModuleAccessSection input[type="checkbox"]').forEach(cb => cb.checked = false);

    document.querySelectorAll('#permModuleAccessSection .module-permissions').forEach(el => el.style.display = 'none');

    fetch('api/get_user_permission.php?user_id=' + userId)
        .then(res => res.json())
        .then(data => {
            if (!data || !data.user_type) return;

            document.getElementById('permModuleAccessSection').style.display = '';
            let sectionId = '';
            switch (data.user_type) {
                case 'admin':
                    sectionId = 'permAdminModules';
                    break;
                case 'accounting':
                    sectionId = 'permAccountingModules';
                    break;
                case 'dispatch':
                    sectionId = 'permDispatchModules';
                    break;
                case 'driver':
                    sectionId = 'permDriverModules';
                    break;
                case 'safety':
                    sectionId = 'permSafetyModules';
                    break;
                case 'sales':
                    sectionId = 'permSalesModules';
                    break;
            }
            if (sectionId) {
                document.getElementById(sectionId).style.display = '';
            }

            if (data.modules) {
                Object.keys(data.modules).forEach(moduleKey => {
                    let mainCb = document.querySelector('#permModuleAccessSection input[id="' + sectionPrefix + 'perm-module-' + moduleKey + '"]');
                    if (mainCb && data.modules[moduleKey].granted) {
                        mainCb.checked = true;
                        let permContainer = document.getElementById('perm-module-permissions-' + moduleKey);
                        if (permContainer) permContainer.style.display = '';
                    }

                    if (data.modules[moduleKey].permissions) {
                        Object.keys(data.modules[moduleKey].permissions).forEach(perm => {
                            let permCb = document.querySelector('#permModuleAccessSection input[id="' + sectionPrefix + 'perm-module-' + moduleKey + '-' + perm + '"]');
                            if (permCb && data.modules[moduleKey].permissions[perm]) permCb.checked = true;
                        });
                    }
                });
            }
        });

    var modal = new bootstrap.Modal(document.getElementById('permissionsModal'));
    modal.show();
}

function permToggleModulePermissions(moduleId) {
    var moduleCheckbox = document.getElementById('perm-perm-module-' + moduleId);
    var permContainer = document.getElementById('perm-module-permissions-' + moduleId);
    if (permContainer && moduleCheckbox) {
        permContainer.style.display = moduleCheckbox.checked ? '' : 'none';
        if (!moduleCheckbox.checked) {
            permContainer.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
        }
    }
}

function adduserToggleModulePermissions(moduleId) {
    var moduleCheckbox = document.getElementById('adduser-perm-module-' + moduleId);
    var permContainer = document.getElementById('adduser-module-permissions-' + moduleId);
    if (permContainer && moduleCheckbox) {
        permContainer.style.display = moduleCheckbox.checked ? '' : 'none';
        if (!moduleCheckbox.checked) {
            permContainer.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
        }
    }
}

function permToggleSelectAllModules(section, selectAllId) {
    const sectionPrefix = 'perm-';
    const sectionDiv = document.getElementById('perm' + section);
    const selectAll = document.getElementById(selectAllId);
    if (!sectionDiv || !selectAll) return;

    sectionDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        if (cb.id.startsWith(sectionPrefix + 'perm-module-') && !cb.id.match(/-(view|update)$/)) {
            cb.checked = selectAll.checked;
            permToggleModulePermissions(cb.id.replace(sectionPrefix + 'perm-module-', ''));
            const moduleId = cb.id.replace(sectionPrefix + 'perm-module-', '');
            const permContainer = document.getElementById('perm-module-permissions-' + moduleId);
            if (permContainer) {
                permContainer.querySelectorAll('input[type="checkbox"]').forEach(subCb => {
                    subCb.checked = selectAll.checked;
                });
            }
        }
    });
}

function adduserToggleSelectAllModules(section, selectAllId) {
    const sectionPrefix = 'adduser-';
    const sectionDiv = document.getElementById('add' + section);
    const selectAll = document.getElementById(selectAllId);
    if (!sectionDiv || !selectAll) return;

    sectionDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        if (cb.id.startsWith(sectionPrefix + 'perm-module-') && !cb.id.match(/-(view|update)$/)) {
            cb.checked = selectAll.checked;
            adduserToggleModulePermissions(cb.id.replace(sectionPrefix + 'perm-module-', ''));
            const moduleId = cb.id.replace(sectionPrefix + 'perm-module-', '');
            const permContainer = document.getElementById('adduser-module-permissions-' + moduleId);
            if (permContainer) {
                permContainer.querySelectorAll('input[type="checkbox"]').forEach(subCb => {
                    subCb.checked = selectAll.checked;
                });
            }
        }
    });
}

function initializeBulkOperations() {
    document.getElementById('bulkUserType').addEventListener('change', function () {
        ['bulkAdminModules', 'bulkAccountingModules', 'bulkDispatchModules', 'bulkDriverModules', 'bulkSafetyModules'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = 'none';
        });
        document.getElementById('bulkModuleAccessSection').style.display = this.value ? '' : 'none';

        if (this.value === 'admin') {
            document.getElementById('bulkAdminModules').style.display = '';
        } else if (this.value === 'accounting') {
            document.getElementById('bulkAccountingModules').style.display = '';
        } else if (this.value === 'dispatch') {
            document.getElementById('bulkDispatchModules').style.display = '';
        } else if (this.value === 'driver') {
            document.getElementById('bulkDriverModules').style.display = '';
        } else if (this.value === 'safety') {
            document.getElementById('bulkSafetyModules').style.display = '';
        } else if (this.value === 'sales') {
            document.getElementById('bulkSalesModules').style.display = '';
        }
    });
}

function bulkToggleSelectAllModules(section, selectAllId) {
    const sectionPrefix = 'bulk-';
    const sectionDiv = document.getElementById('bulk' + section);
    const selectAll = document.getElementById(selectAllId);
    if (!sectionDiv || !selectAll) return;

    sectionDiv.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        if (cb.id.startsWith(sectionPrefix + 'perm-module-') && !cb.id.match(/-(view|update)$/)) {
            cb.checked = selectAll.checked;
            bulkToggleModulePermissions(cb.id.replace(sectionPrefix + 'perm-module-', ''));
            const moduleId = cb.id.replace(sectionPrefix + 'perm-module-', '');
            const permContainer = document.getElementById('bulk-module-permissions-' + moduleId);
            if (permContainer) {
                permContainer.querySelectorAll('input[type="checkbox"]').forEach(subCb => {
                    subCb.checked = selectAll.checked;
                });
            }
        }
    });
}

function bulkToggleModulePermissions(moduleId) {
    var moduleCheckbox = document.getElementById('bulk-perm-module-' + moduleId);
    var permContainer = document.getElementById('bulk-module-permissions-' + moduleId);
    if (permContainer && moduleCheckbox) {
        permContainer.style.display = moduleCheckbox.checked ? '' : 'none';
        if (!moduleCheckbox.checked) {
            permContainer.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    initializeAddUserModal();
    initializeEditUserModal();
    initializeDeleteUserModal();
    initializeBulkOperations();
});