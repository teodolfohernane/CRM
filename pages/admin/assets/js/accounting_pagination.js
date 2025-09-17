
const pageSize = 10;
let loadsCurrentPage = 1;

function paginate(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderLoadsTable(data) {
    const tbody = document.querySelector('#loads tbody');
    if (!tbody) return;
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="7" class="no-record"><i class="fas fa-truck-loading"></i><h4>No Loads Found</h4></td></tr>`;
        document.getElementById('loadsTablePagination').innerHTML = '';
        return;
    }
    tbody.innerHTML = data.map(row => `
        <tr>
            <td>${row.load_number ?? ''}</td>
            <td>${row.origin ?? ''}</td>
            <td>${row.destination ?? ''}</td>
            <td>${row.driver_name ?? ''}</td>
            <td>${row.status ?? ''}</td>
            <td>${row.confirmed_by_name ?? '-'}</td>
            <td>${row.load_date ?? ''}</td>
        </tr>
    `).join('');
}

function renderLoadsPagination(totalItems, pageSize, currentPage) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('loadsTablePagination');
    let html = '';

    html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
        <a class="page-link" href="#" onclick="changeLoadsPage(${currentPage - 1});return false;">&#8249;</a>
    </li>`;
    let start = 1, end = totalPages;
    if (totalPages > 5) {
        if (currentPage <= 3) { start = 1; end = 5; }
        else if (currentPage >= totalPages - 2) { start = totalPages - 4; end = totalPages; }
        else { start = currentPage - 2; end = currentPage + 2; }
    }
    for (let i = start; i <= end; i++) {
        html += `<li class="page-item${i === currentPage ? ' active' : ''}">
            <a class="page-link" href="#" onclick="changeLoadsPage(${i});return false;">${i}</a>
        </li>`;
    }
    html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
        <a class="page-link" href="#" onclick="changeLoadsPage(${currentPage + 1});return false;">&#8250;</a>
    </li>`;
    pagination.innerHTML = html;
}

function changeLoadsPage(page) {
    const totalPages = Math.ceil(loadsData.length / pageSize);
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    loadsCurrentPage = page;
    renderLoadsTable(paginate(loadsData, pageSize, loadsCurrentPage));
    renderLoadsPagination(loadsData.length, pageSize, loadsCurrentPage);
}

document.addEventListener('DOMContentLoaded', function () {
    renderLoadsTable(paginate(loadsData, pageSize, loadsCurrentPage));
    renderLoadsPagination(loadsData.length, pageSize, loadsCurrentPage);
});




let payrollCurrentPage = 1;
const payrollPageSize = 10;

function paginatePayroll(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderPayrollTable(data) {
    const tbody = document.querySelector('#payroll tbody');
    if (!tbody) return;
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-record"><i class="fas fa-file-invoice-dollar"></i><h4>No Payroll Records Found</h4></td></tr>`;
        document.getElementById('payrollTablePagination').innerHTML = '';
        return;
    }
    tbody.innerHTML = data.map(row => `
            <tr>
                <td>${row.driver_name ?? ''}</td>
                <td>${row.settlement_week ?? ''}</td>
                <td>${row.contract_gross ?? ''}</td>
                <td>${row.total_additions ?? row.total_addition ?? '-'}</td>
                <td>${row.total_deductions ?? row.total_deduction ?? '-'}</td>
                <td>${row.net_pay ?? ''}</td>
                <td>${row.status ?? ''}</td>
                <td>${row.created_by_name ?? '-'}</td>
                <td>${row.finalized_by_name ?? '-'}</td>
                <td>${row.created_at ?? ''}</td>
            </tr>
        `).join('');
}

function renderPayrollPagination(totalItems, pageSize, currentPage) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('payrollTablePagination');
    let html = '';

    html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
            <a class="page-link" href="#" onclick="changePayrollPage(${currentPage - 1});return false;">&#8249;</a>
        </li>`;
    let start = 1, end = totalPages;
    if (totalPages > 5) {
        if (currentPage <= 3) { start = 1; end = 5; }
        else if (currentPage >= totalPages - 2) { start = totalPages - 4; end = totalPages; }
        else { start = currentPage - 2; end = currentPage + 2; }
    }
    for (let i = start; i <= end; i++) {
        html += `<li class="page-item${i === currentPage ? ' active' : ''}">
                <a class="page-link" href="#" onclick="changePayrollPage(${i});return false;">${i}</a>
            </li>`;
    }
    html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
            <a class="page-link" href="#" onclick="changePayrollPage(${currentPage + 1});return false;">&#8250;</a>
        </li>`;
    pagination.innerHTML = html;
}

function changePayrollPage(page) {
    const totalPages = Math.ceil(payrollData.length / payrollPageSize);
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    payrollCurrentPage = page;
    renderPayrollTable(paginatePayroll(payrollData, payrollPageSize, payrollCurrentPage));
    renderPayrollPagination(payrollData.length, payrollPageSize, payrollCurrentPage);
}

document.addEventListener('DOMContentLoaded', function () {
    renderPayrollTable(paginatePayroll(payrollData, payrollPageSize, payrollCurrentPage));
    renderPayrollPagination(payrollData.length, payrollPageSize, payrollCurrentPage);
});


let lampugnanoCurrentPage = 1;
const lampugnanoPageSize = 10;

function paginateLampugnano(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

function renderLampugnanoTable(data) {
    const tbody = document.getElementById('lampugnanoTableBody');
    if (!tbody) return;
    if (!data.length) {
        tbody.innerHTML = `<tr><td colspan="13" class="no-record"><i class="fas fa-hand-holding-usd"></i><h4>No Lampugnano Shares Found</h4></td></tr>`;
        document.getElementById('lampugnanoTablePagination').innerHTML = '';
        return;
    }
    tbody.innerHTML = data.map(row => `
        <tr>
            <td>${row.share_type ?? ''}</td>
            <td>${row.driver_id ?? ''}</td>
            <td>${row.contract_number ?? ''}</td>
            <td>${row.principal ?? ''}</td>
            <td>${row.interest ?? ''}</td>
            <td>${row.joes_share ?? ''}</td>
            <td>${row.terms ?? ''}</td>
            <td>${row.total_payable ?? ''}</td>
            <td>${row.weekly_payment ?? ''}</td>
            <td>${row.created_at ?? ''}</td>
            <td>${row.status ?? ''}</td>
            <td>${row.created_by ?? ''}</td>
        </tr>
    `).join('');
}

function renderLampugnanoPagination(totalItems, pageSize, currentPage) {
    const totalPages = Math.ceil(totalItems / pageSize);
    const pagination = document.getElementById('lampugnanoTablePagination');
    let html = '';

    html += `<li class="page-item${currentPage === 1 ? ' disabled' : ''}">
        <a class="page-link" href="#" onclick="changeLampugnanoPage(${currentPage - 1});return false;">&#8249;</a>
    </li>`;
    let start = 1, end = totalPages;
    if (totalPages > 5) {
        if (currentPage <= 3) { start = 1; end = 5; }
        else if (currentPage >= totalPages - 2) { start = totalPages - 4; end = totalPages; }
        else { start = currentPage - 2; end = currentPage + 2; }
    }
    for (let i = start; i <= end; i++) {
        html += `<li class="page-item${i === currentPage ? ' active' : ''}">
            <a class="page-link" href="#" onclick="changeLampugnanoPage(${i});return false;">${i}</a>
        </li>`;
    }
    html += `<li class="page-item${currentPage === totalPages ? ' disabled' : ''}">
        <a class="page-link" href="#" onclick="changeLampugnanoPage(${currentPage + 1});return false;">&#8250;</a>
    </li>`;
    pagination.innerHTML = html;
}

function changeLampugnanoPage(page) {
    const totalPages = Math.ceil(lampugnanoData.length / lampugnanoPageSize);
    if (page < 1) page = 1;
    if (page > totalPages) page = totalPages;
    lampugnanoCurrentPage = page;
    renderLampugnanoTable(paginateLampugnano(lampugnanoData, lampugnanoPageSize, lampugnanoCurrentPage));
    renderLampugnanoPagination(lampugnanoData.length, lampugnanoPageSize, lampugnanoCurrentPage);
}

document.addEventListener('DOMContentLoaded', function () {
    renderLampugnanoTable(paginateLampugnano(lampugnanoData, lampugnanoPageSize, lampugnanoCurrentPage));
    renderLampugnanoPagination(lampugnanoData.length, lampugnanoPageSize, lampugnanoCurrentPage);
});