let currentPage = 1;
const pageSize = 10;
let allActiveUsers = [];
let filteredActiveUsers = [];

function initializeActiveUsersData(users) {
    allActiveUsers = users;
    filteredActiveUsers = users;
}

function paginate(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderPagination(totalItems, pageSize, currentPage, onPageChange) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('activeUsersPagination');
    if (!pagination) return;
    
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
    const totalPages = Math.ceil(filteredActiveUsers.length / pageSize);
    if (page > totalPages) page = totalPages;
    currentPage = page;
    renderActiveUsersTable(paginate(filteredActiveUsers, pageSize, currentPage));
    renderPagination(filteredActiveUsers.length, pageSize, currentPage, changePage);
}

function renderActiveUsersTable(users) {
    const tbody = document.getElementById('activeUsersTableBody');
    if (!users.length) {
        tbody.innerHTML = `<tr id="noUsersRow">
            <td colspan="4" class="text-center">
                <div class="no-users py-4">
                    <i class="fas fa-user-slash fa-2x mb-2"></i>
                    <h4>No Active Users Found</h4>
                    <p>There are currently no active users matching your criteria.</p>
                </div>
            </td>
        </tr>`;
        const pagination = document.getElementById('activeUsersPagination');
        if (pagination) pagination.innerHTML = '';
        return;
    }

    tbody.innerHTML = users.map(user => {
        // Determine profile photo path
        let photo = '../../media/asset-corp.png';
        if (user.profile_photo) {
            photo = '../../uploads/profile_photos/' + htmlspecialchars(user.profile_photo);
        }
        
        return `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${photo}" class="user-img-thumb me-2" alt="User">
                        <span class="fw-bold">${htmlspecialchars(user.name)}</span>
                    </div>
                </td>
                <td>
                    <span class="status-badge badge bg-success">Online</span>
                </td>
                <td class="text-center">
                    <span class="text-xs font-weight-bold">
                        ${user.department ? user.department.charAt(0).toUpperCase() + user.department.slice(1) : 'N/A'}
                    </span>
                    <br>
                    <span class="text-muted text-xxs" style="font-size: 0.8em;">
                        ${user.user_type ? user.user_type.charAt(0).toUpperCase() + user.user_type.slice(1) : ''}
                    </span>
                </td>
                <td class="align-middle text-center">
                    <div class="btn-group">
                        ${currentUserPermissions.view ?
                        `<button class="btn btn-sm btn-info" title="View Session Details" onclick="viewUser(${parseInt(user.id)})">
                                <i class="fas fa-eye"></i>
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

function initializeSearch() {
    document.getElementById('activeUserSearch').addEventListener('input', function () {
        const search = this.value.trim();
        if (!search) {
            filteredActiveUsers = allActiveUsers;
        } else {
            const fuse = new Fuse(allActiveUsers, fuseOptions);
            const result = fuse.search(search);
            filteredActiveUsers = result.map(r => r.item);
        }
        currentPage = 1;
        renderActiveUsersTable(paginate(filteredActiveUsers, pageSize, currentPage));
        renderPagination(filteredActiveUsers.length, pageSize, currentPage, changePage);
    });
}

const fuseOptions = {
    keys: ['name', 'email', 'user_type', 'department', 'company', 'role_type'],
    threshold: 0.4
};

function initializePaginationAndSearch() {
    renderActiveUsersTable(paginate(filteredActiveUsers, pageSize, currentPage));
    renderPagination(filteredActiveUsers.length, pageSize, currentPage, changePage);
    initializeSearch();
    initializeEventListeners();
}

function initializeEventListeners() {
    document.addEventListener('click', function(e) {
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

function updateActiveUsersTable(users, totalCount) {
    initializeActiveUsersData(users);
    // Update total count display
    document.getElementById('totalOnline').textContent = totalCount || users.length;
    currentPage = 1;
    renderActiveUsersTable(paginate(filteredActiveUsers, pageSize, currentPage));
    renderPagination(filteredActiveUsers.length, pageSize, currentPage, changePage);
}

function viewUser(id) {
    window.location.href = `user_session.view.php?id=${id}`;
}

document.addEventListener('DOMContentLoaded', function () {
    initializePaginationAndSearch();
});
