let currentPage = 1;
const pageSize = 10;
let allUsers = [];
let filteredUsers = [];

function initializeUsersData(users) {
    allUsers = users;
    filteredUsers = users;
}

function paginate(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderPagination(totalItems, pageSize, currentPage, onPageChange) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('tablePagination');
    let html = '';

    html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
        <a class="page-link custom-page-link arrow" href="#" tabindex="-1" data-page="${currentPage - 1}">
            &#8249;
        </a>
    </li>`;
    
    let start = 1;
    let end = totalPages;
    if (totalPages > 5) {
        if (currentPage <= 3) {
            start = 1;
            end = 5;
        } else if (currentPage >= totalPages - 2) {
            start = totalPages - 4;
            end = totalPages;
        } else {
            start = currentPage - 2;
            end = currentPage + 2;
        }
    }

    for (let i = start; i <= end; i++) {
        html += `<li class="page-item${i === currentPage ? ' active' : ''}">
            <a class="page-link custom-page-link" href="#" data-page="${i}">${i}</a>
        </li>`;
    }

    html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
        <a class="page-link custom-page-link arrow" href="#" data-page="${currentPage + 1}">
            &#8250;
        </a>
    </li>`;

    pagination.innerHTML = html;
}

function changePage(page) {
    if (page < 1) page = 1;
    const totalPages = Math.ceil(filteredUsers.length / pageSize);
    if (page > totalPages) page = totalPages;
    currentPage = page;
    renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
    renderPagination(filteredUsers.length, pageSize, currentPage, changePage);
}

function renderUsersTable(users) {
    const tbody = document.querySelector('#regularUsersTable tbody');
    if (!users.length) {
        tbody.innerHTML = `<tr id="noUsersRow">
            <td colspan="7" class="text-center">
                <div class="no-users py-4">
                    <i class="fas fa-user-slash fa-2x mb-2"></i>
                    <h4>No Users Found</h4>
                    <p>There are currently no users in the system.</p>
                </div>
            </td>
        </tr>`;
        document.getElementById('tablePagination').innerHTML = '';
        return;
    }

    tbody.innerHTML = users.map(user => {
        const role = user.user_type;
        const roleLabel = getUserRoleLabel(role);

        return `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="/projectasset/media/assetlogo.jpg" class="user-img-thumb me-2" alt="User">
                        <span class="text-xs fw-bold">${user.name}</span>
                    </div>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.email}</span>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.department
                        ? user.department.replace(/\b\w/g, l => l.toUpperCase())
                        : 'N/A'
                    }</span>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${user.company
                        ? user.company.replace(/\b\w/g, l => l.toUpperCase())
                        : 'N/A'
                    }</span>
                </td>
                <td>
                    <div class="d-flex flex-column">
                        <span class="text-xs font-weight-bold">${roleLabel}</span>
                        ${role === 'driver' && user.role_type ? `<span class="text-muted text-xs">${user.role_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</span>` : ''}
                    </div>
                </td>
                <td>
                    <span class="status-badge badge ${user.status === 'active' ? 'bg-success' : 'bg-danger'}">
                        ${user.status ? user.status.charAt(0).toUpperCase() + user.status.slice(1) : 'Inactive'}
                    </span>
                </td>
                <td class="align-middle text-center">
                    <div class="btn-group">
                        ${currentUserPermissions.view ?
                        `<button class="btn btn-sm btn-info permissions-btn" title="Permissions" data-user-id="${user.id}" data-user-name="${user.name.replace(/"/g, '&quot;')}">
                                <i class="fas fa-key"></i>
                            </button>` :
                        `<button class="btn btn-sm btn-secondary" title="No Access" disabled style="cursor: not-allowed;">
                                <i class="fas fa-lock"></i>
                            </button>`
                    }
                        ${currentUserPermissions.update ?
                        `<button class="btn btn-sm btn-warning edit-btn" title="Edit" data-user='${htmlspecialchars(JSON.stringify(user))}'>
                                <i class="fas fa-edit"></i>
                            </button>` :
                        `<button class="btn btn-sm btn-secondary" title="No Access" disabled style="cursor: not-allowed;">
                                <i class="fas fa-lock"></i>
                            </button>`
                    }
                        ${currentUserPermissions.update ?
                        `<button class="btn btn-sm btn-danger delete-btn" title="Delete" data-user-id="${user.id}">
                                <i class="fas fa-trash-alt"></i>
                            </button>` :
                        `<button class="btn btn-sm btn-secondary" title="No Access" disabled style="cursor: not-allowed;">
                                <i class="fas fa-lock"></i>
                            </button>`
                    }
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function getUserRoleLabel(role) {
    const userRoles = {
        'safety': 'Safety',
        'driver': 'Driver', 
        'dispatch': 'Dispatch',
        'accounting': 'Accounting',
        'sales': 'Sales',
        'admin': 'Admin'
    };
    return userRoles[role] || (role.charAt(0).toUpperCase() + role.slice(1));
}

function initializeSearch() {
    document.getElementById('userSearch').addEventListener('input', function () {
        const search = this.value.trim();
        if (!search) {
            filteredUsers = allUsers;
        } else {
            const fuse = new Fuse(allUsers, fuseOptions);
            const result = fuse.search(search);
            filteredUsers = result.map(r => r.item);
        }
        currentPage = 1;
        renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
        renderPagination(filteredUsers.length, pageSize, currentPage, changePage);
    });
}

const fuseOptions = {
    keys: ['name', 'email', 'department', 'company', 'user_type', 'role_type'],
    threshold: 0.4
};

function initializePaginationAndSearch() {
    renderUsersTable(paginate(filteredUsers, pageSize, currentPage));
    renderPagination(filteredUsers.length, pageSize, currentPage, changePage);
    initializeSearch();
    initializeEventListeners();
}

function initializeEventListeners() {
    document.addEventListener('click', function(e) {
        if (e.target.closest('.permissions-btn')) {
            const btn = e.target.closest('.permissions-btn');
            const userId = btn.getAttribute('data-user-id');
            const userName = btn.getAttribute('data-user-name');
            openPermissionsModal(parseInt(userId), userName);
        }
        
        if (e.target.closest('.edit-btn')) {
            const btn = e.target.closest('.edit-btn');
            const userData = btn.getAttribute('data-user');
            openEditUserModal(userData);
        }
        
        if (e.target.closest('.delete-btn')) {
            const btn = e.target.closest('.delete-btn');
            const userId = btn.getAttribute('data-user-id');
            deleteUserDirect(parseInt(userId));
        }
        
        if (e.target.closest('[data-page]')) {
            e.preventDefault();
            const page = parseInt(e.target.closest('[data-page]').getAttribute('data-page'));
            changePage(page);
        }
    });
}

function htmlspecialchars(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

document.addEventListener('DOMContentLoaded', function () {
    initializePaginationAndSearch();
});