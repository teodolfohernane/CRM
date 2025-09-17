let currentPage = 1;
const pageSize = 10;
let allLogs = [];
let filteredLogs = [];

function initializeLogsData(logs) {
    allLogs = logs;
    filteredLogs = logs;
}

function paginate(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderPagination(totalItems, pageSize, currentPage, onPageChange) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('logsPagination');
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
    const totalPages = Math.ceil(filteredLogs.length / pageSize);
    if (page > totalPages) page = totalPages;
    currentPage = page;
    renderLogsTable(paginate(filteredLogs, pageSize, currentPage));
    renderPagination(filteredLogs.length, pageSize, currentPage, changePage);
}

function renderLogsTable(logs) {
    const tbody = document.querySelector('#logsTable tbody');
    if (!logs.length) {
        tbody.innerHTML = `<tr id="noLogsRow">
            <td colspan="7" class="text-center">
                <div class="no-logs py-4">
                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                    <h4>No User Logs Found</h4>
                    <p>No user logs match your search criteria.</p>
                </div>
            </td>
        </tr>`;
        const pagination = document.getElementById('logsPagination');
        if (pagination) pagination.innerHTML = '';
        return;
    }

    tbody.innerHTML = logs.map(log => {
        return `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${log.profile_photo ? '../../uploads/profile_photos/' + htmlspecialchars(log.profile_photo) : '../../media/asset-corp.png'}"
                            class="user-img-thumb me-2" alt="User">
                        <span class="fw-bold">${htmlspecialchars(log.name)}</span>
                    </div>
                </td>
                <td>
                    <div class="d-flex flex-column">
                        <span class="text-xs fw-bold">
                            ${log.user_type === 'driver' ? 'Driver' : (log.user_type.charAt(0).toUpperCase() + log.user_type.slice(1))}
                        </span>
                        ${log.user_type === 'driver' && log.role_type ? `<span class="text-muted text-xs">${log.role_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</span>` : ''}
                    </div>
                </td>
                <td>
                    <span class="text-xs font-weight-bold">${htmlspecialchars(log.log_action)}</span>
                </td>
                <td style="max-width:220px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    <span class="text-xs" title="${htmlspecialchars(log.log_description)}">
                        ${log.log_description.length > 60 ? htmlspecialchars(log.log_description.substring(0, 60)) + '...' : htmlspecialchars(log.log_description)}
                    </span>
                </td>
                <td>
                    <span class="text-xs">${htmlspecialchars(log.log_module)}</span>
                </td>
                <td>
                    <span class="text-xs">${formatDateTime(log.log_time)}</span>
                </td>
                <td class="align-middle text-center">
                    <div class="btn-group">
                        ${currentUserPermissions.view ?
                        `<button class="btn btn-sm btn-info" title="View" onclick="viewLogDetails(${log.user_id})">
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

function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', { 
        month: 'short', 
        day: '2-digit', 
        year: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit', 
        hour12: true 
    });
}

function initializeSearch() {
    document.getElementById('userSearch').addEventListener('input', function () {
        const search = this.value.trim();
        if (!search) {
            filteredLogs = allLogs;
        } else {
            const fuse = new Fuse(allLogs, fuseOptions);
            const result = fuse.search(search);
            filteredLogs = result.map(r => r.item);
        }
        currentPage = 1;
        renderLogsTable(paginate(filteredLogs, pageSize, currentPage));
        renderPagination(filteredLogs.length, pageSize, currentPage, changePage);
    });
}

const fuseOptions = {
    keys: ['name', 'company', 'user_type', 'role_type', 'log_action', 'log_description', 'log_module'],
    threshold: 0.4
};

function initializePaginationAndSearch() {
    renderLogsTable(paginate(filteredLogs, pageSize, currentPage));
    renderPagination(filteredLogs.length, pageSize, currentPage, changePage);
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

function updateLogsTable(logs) {
    initializeLogsData(logs);
    currentPage = 1;
    renderLogsTable(paginate(filteredLogs, pageSize, currentPage));
    renderPagination(filteredLogs.length, pageSize, currentPage, changePage);
}

function viewLogDetails(user_id) {
    window.location.href = 'user_logs_record.view.php?id=' + user_id;
}

document.addEventListener('DOMContentLoaded', function () {
    initializePaginationAndSearch();
});
