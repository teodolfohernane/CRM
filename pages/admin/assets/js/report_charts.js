document.addEventListener('DOMContentLoaded', function () {
    const usertypeSelect = document.getElementById('usertypeSelect');
    const departmentSelect = document.getElementById('departmentSelect');
    const userSelect = document.getElementById('userSelect');
    const reportTypeSelect = document.getElementById('reportType');
    const analyticsHeader = document.querySelector('.card-header.pb-0 h6'); // Table header title

    function getColorPalette(count) {
        const palette = [
            '#0d6efd', '#ff5e62', '#ffc107', '#28a745', '#6610f2', '#fd7e14', '#20c997', '#6f42c1',
            '#e83e8c', '#17a2b8', '#343a40', '#adb5bd', '#f8f9fa', '#6c757d', '#007bff', '#dc3545'
        ];
        let colors = [];
        for (let i = 0; i < count; i++) {
            colors.push(palette[i % palette.length]);
        }
        return colors;
    }

    // Unified chart configs
    const chartConfigs = {
        fuel: [
            {
                label: 'Gallons',
                data: rows => rows.map(row => parseFloat(row.gallons)),
                labels: rows => rows.map(row => row.fuel_date),
                color: '#0d6efd'
            },
            {
                label: 'Cost/Gallon',
                data: rows => rows.map(row => parseFloat(row.cost_per_gallon)),
                labels: rows => rows.map(row => row.fuel_date),
                color: '#ff5e62'
            },
            {
                label: 'Odometer',
                data: rows => rows.map(row => parseFloat(row.odometer)),
                labels: rows => rows.map(row => row.fuel_date),
                color: '#ffc107'
            }
        ],
        claims: [
            {
                label: 'Claim Amount',
                data: rows => rows.map(row => parseFloat(row.claim_amount)),
                labels: rows => rows.map(row => row.incident_date),
                color: '#0d6efd'
            },
            {
                label: 'Claims by Type',
                data: rows => {
                    const types = [...new Set(rows.map(row => row.claim_type))];
                    return types.map(t => rows.filter(row => row.claim_type === t).length);
                },
                labels: rows => [...new Set(rows.map(row => row.claim_type))],
                color: '#ff5e62'
            },
            {
                label: 'Claims Status',
                data: rows => {
                    const statuses = [...new Set(rows.map(row => row.status))];
                    return statuses.map(s => rows.filter(row => row.status === s).length);
                },
                labels: rows => [...new Set(rows.map(row => row.status))],
                color: '#ffc107'
            }
        ],
        maintenance: [
            {
                label: 'Maintenance Cost',
                data: rows => rows.map(row => parseFloat(row.cost)),
                labels: rows => rows.map(row => row.maintenance_date),
                color: '#0d6efd'
            },
            {
                label: 'By Maintenance Type',
                data: rows => {
                    const types = [...new Set(rows.map(row => row.maintenance_type))];
                    return types.map(t => rows.filter(row => row.maintenance_type === t).length);
                },
                labels: rows => [...new Set(rows.map(row => row.maintenance_type))],
                color: '#ff5e62'
            },
            {
                label: 'Status Distribution',
                data: rows => {
                    const statuses = [...new Set(rows.map(row => row.status))];
                    return statuses.map(s => rows.filter(row => row.status === s).length);
                },
                labels: rows => [...new Set(rows.map(row => row.status))],
                color: '#ffc107'
            }
        ],
        driver_logs: [
            {
                label: 'Actions Count',
                data: rows => {
                    const actions = [...new Set(rows.map(row => row.action))];
                    return actions.map(a => rows.filter(row => row.action === a).length);
                },
                labels: rows => [...new Set(rows.map(row => row.action))],
                color: '#0d6efd'
            },
            {
                label: 'Status Distribution',
                data: rows => {
                    const statuses = [...new Set(rows.map(row => row.status))];
                    return statuses.map(s => rows.filter(row => row.status === s).length);
                },
                labels: rows => [...new Set(rows.map(row => row.status))],
                color: '#ff5e62'
            },
            {
                label: 'Logs Per Day',
                data: rows => {
                    const days = [...new Set(rows.map(row => row.timestamp.substr(0, 10)))];
                    return days.map(d => rows.filter(row => row.timestamp.startsWith(d)).length);
                },
                labels: rows => [...new Set(rows.map(row => row.timestamp.substr(0, 10)))],
                color: '#ffc107'
            }
        ]
    };

    // Mutually exclusive filter logic
    usertypeSelect.addEventListener('change', function () {
        if (usertypeSelect.value) {
            // Clear department if usertype is chosen
            departmentSelect.value = '';
            userSelect.innerHTML = '<option value="">Choose User</option>';
            userSelect.disabled = true;
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
            reportTypeSelect.disabled = true;

            // Populate users for selected usertype
            fetch(`api/get_usertype.php?usertype=${usertypeSelect.value}`)
                .then(res => res.json())
                .then(users => {
                    users.forEach(user => {
                        userSelect.innerHTML += `<option value="${user.id}">${user.name}</option>`;
                    });
                    userSelect.disabled = false;
                });

            // Show report types for usertype (drivers only)
            let reportOptions = '';
            if (usertypeSelect.value === 'driver') {
                reportOptions += '<option value="fuel">Fuel Logs</option>';
                reportOptions += '<option value="claims">Claims</option>';
                reportOptions += '<option value="maintenance">Maintenance</option>';
                reportOptions += '<option value="driver_logs">Driver Logs</option>';
            }
            if (reportOptions) {
                reportTypeSelect.innerHTML = '<option value="">Choose Report</option>' + reportOptions;
                reportTypeSelect.disabled = false;
            }
        } else {
            // If usertype is cleared, reset user and report type
            userSelect.innerHTML = '<option value="">Choose User</option>';
            userSelect.disabled = true;
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
            reportTypeSelect.disabled = true;
        }
    });

    departmentSelect.addEventListener('change', function () {
        if (departmentSelect.value) {
            // Clear usertype and user if department is chosen
            usertypeSelect.value = '';
            userSelect.innerHTML = '<option value="">Choose User</option>';
            userSelect.disabled = true;
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
            reportTypeSelect.disabled = true;

            // Show all report types for department
            let reportOptions = '';
            reportOptions += '<option value="fuel">Fuel Logs</option>';
            reportOptions += '<option value="claims">Claims</option>';
            reportOptions += '<option value="maintenance">Maintenance</option>';
            reportOptions += '<option value="driver_logs">Driver Logs</option>';
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>' + reportOptions;
            reportTypeSelect.disabled = false;
        } else {
            // If department is cleared, reset report type
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
            reportTypeSelect.disabled = true;
        }
    });

    function fetchReport(e) {
        if (e) e.preventDefault();
        document.getElementById('reportAnalytics').style.display = 'block';
        const type = document.getElementById('reportType').value;
        const user_id = document.getElementById('userSelect').value;
        const department = document.getElementById('departmentSelect').value;
        const date_from = document.getElementById('dateFrom').value;
        const date_to = document.getElementById('dateTo').value;

        fetch(`api/get_report.php?type=${type}&user_id=${user_id}&department=${department}&date_from=${date_from}&date_to=${date_to}`)
            .then(res => res.text())
            .then(text => {
                try {
                    const res = JSON.parse(text);
                    if (res.success) {
                        renderCharts(res.data);
                        renderTable(res.data);
                    } else {
                        alert('No data found or error in response.');
                    }
                } catch (e) {
                    document.getElementById('reportAnalytics').style.display = 'none';
                    alert('Error: Response is not valid JSON.\n' + text);
                }
            });
    }

    function renderCharts(data) {
        const type = document.getElementById('reportType').value;
        const styles = [
            document.getElementById('chart1Style').value,
            document.getElementById('chart2Style').value,
            document.getElementById('chart3Style').value
        ];
        const overallStyle = document.getElementById('overallChartStyle').value;

        // Destroy previous charts
        if (window.chart1Obj) window.chart1Obj.destroy();
        if (window.chart2Obj) window.chart2Obj.destroy();
        if (window.chart3Obj) window.chart3Obj.destroy();
        if (window.overallChartObj) window.overallChartObj.destroy();

        // Overall chart config (use palette for multiple bars/slices)
        let overallConfig;
        if (type === 'fuel') {
            overallConfig = {
                label: 'Total Gallons & Cost',
                labels: ['Total Gallons', 'Total Cost'],
                data: [
                    data.reduce((sum, row) => sum + parseFloat(row.gallons || 0), 0),
                    data.reduce((sum, row) => sum + (parseFloat(row.gallons || 0) * parseFloat(row.cost_per_gallon || 0)), 0)
                ]
            };
        } else if (type === 'claims') {
            overallConfig = {
                label: 'Total Claims & Amount',
                labels: ['Total Claims', 'Total Amount'],
                data: [
                    data.length,
                    data.reduce((sum, row) => sum + parseFloat(row.claim_amount || 0), 0)
                ]
            };
        } else if (type === 'maintenance') {
            overallConfig = {
                label: 'Total Maintenance Cost',
                labels: ['Total Cost'],
                data: [
                    data.reduce((sum, row) => sum + parseFloat(row.cost || 0), 0)
                ]
            };
        } else if (type === 'driver_logs') {
            overallConfig = {
                label: 'Total Actions & Logs',
                labels: ['Total Actions', 'Total Logs'],
                data: [
                    data.reduce((sum, row) => sum + (row.action ? 1 : 0), 0),
                    data.length
                ]
            }
        } else {
            overallConfig = {
                label: 'Overall',
                labels: [],
                data: []
            };
        }

        // Render overall chart
        document.getElementById('overallChartTitle').textContent = overallConfig.label;
        const overallCtx = document.getElementById('overallChart').getContext('2d');
        window.overallChartObj = new Chart(overallCtx, {
            type: overallStyle,
            data: {
                labels: overallConfig.labels,
                datasets: [{
                    label: overallConfig.label,
                    data: overallConfig.data,
                    backgroundColor: getColorPalette(overallConfig.data.length)
                }]
            },
            options: { responsive: true }
        });

        // Render the three existing charts
        const configs = chartConfigs[type] || [];
        [1, 2, 3].forEach((num, idx) => {
            const config = configs[idx];
            if (!config) return;
            document.getElementById(`chart${num}Title`).textContent = config.label;
            const chartData = config.data(data);
            const chartLabels = config.labels(data);
            const ctx = document.getElementById(`chart${num}`).getContext('2d');
            window[`chart${num}Obj`] = new Chart(ctx, {
                type: styles[idx],
                data: {
                    labels: chartLabels,
                    datasets: [{
                        label: config.label,
                        data: chartData,
                        backgroundColor: getColorPalette(chartData.length)
                    }]
                },
                options: { responsive: true }
            });
        });
    }

    // Re-render overall chart when style changes
    document.getElementById('overallChartStyle').addEventListener('change', function () {
        if (window.lastReportData) renderCharts(window.lastReportData);
    });

    // Re-render charts when style changes
    ['chart1Style', 'chart2Style', 'chart3Style'].forEach(id => {
        document.getElementById(id).addEventListener('change', function () {
            if (window.lastReportData) renderCharts(window.lastReportData);
        });
    });

    function renderTable(data) {
        window.lastReportData = data;
        const type = document.getElementById('reportType').value;
        const table = document.getElementById('fuelLogsTable');
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');
        tbody.innerHTML = '';

        // Change table header title
        const headerTitle = document.querySelector('.card-header.pb-0 h6');
        if (type === 'claims') {
            headerTitle.textContent = 'Claims';
            thead.innerHTML = `
                <tr>
                    <th>Date</th>
                    <th>Driver</th>
                    <th>Location</th>
                    <th>Claim Type</th>
                    <th>Amount</th>
                    <th>Vehicle</th>
                    <th>Status</th>
                    <th>Claim #</th>
                    <th>Notes</th>
                    <th>Evidence</th>
                </tr>
            `;
            if (data.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="10" class="text-center">
                            <p class="text-secondary text-xs font-weight-bold">No claims found.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            data.forEach(row => {
                tbody.innerHTML += `
                    <tr>
                        <td class="align-middle">${row.incident_date}</td>
                        <td class="align-middle">${row.driver_name || row.driver_id}</td>
                        <td class="align-middle">${row.location}</td>
                        <td class="align-middle">${row.claim_type}</td>
                        <td class="align-middle">${row.claim_amount}</td>
                        <td class="align-middle">${row.vehicle_id}</td>
                        <td class="align-middle">${row.status}</td>
                        <td class="align-middle">${row.claim_number}</td>
                        <td class="align-middle">${row.notes || ''}</td>
                        <td class="align-middle">${row.evidence_files ? `<a href="../../uploads/claims_evidence/${row.evidence_files}" target="_blank" class="btn btn-sm btn-info">View</a>` : ''}</td>
                    </tr>
                `;
            });
        } else if (type === 'maintenance') {
            headerTitle.textContent = 'Maintenance';
            thead.innerHTML = `
            <tr>
                <th>Date</th>
                <th>Vehicle Type</th>
                <th>Maintenance Type</th>
                <th>Description</th>
                <th>Cost</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Picture</th>
                <th>Video</th>
            </tr>
        `;
            if (data.length === 0) {
                tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center">
                        <p class="text-secondary text-xs font-weight-bold">No maintenance records found.</p>
                    </td>
                </tr>
            `;
                return;
            }
            data.forEach(row => {
                tbody.innerHTML += `
                <tr>
                    <td class="align-middle">${row.maintenance_date}</td>
                    <td class="align-middle">${row.vehicle_type}</td>
                    <td class="align-middle">${row.maintenance_type}</td>
                    <td class="align-middle">${row.description}</td>
                    <td class="align-middle">${row.cost}</td>
                    <td class="align-middle">${row.status}</td>
                    <td class="align-middle">${row.notes || ''}</td>
                    <td class="align-middle">${row.picture ? `<a href="../../uploads/maintenance_pictures/${row.picture}" target="_blank" class="btn btn-sm btn-info">View</a>` : ''}</td>
                    <td class="align-middle">${row.video ? `<a href="../../uploads/maintenance_videos/${row.video}" target="_blank" class="btn btn-sm btn-info">View</a>` : ''}</td>
                </tr>
            `;
            });
            return;
        } else if (type === 'driver_logs') {
            headerTitle.textContent = 'Driver Logs';
            thead.innerHTML = `
        <tr>
            <th>Date/Time</th>
            <th>Action</th>
            <th>Status</th>
        </tr>
    `;
            if (data.length === 0) {
                tbody.innerHTML = `
            <tr>
                <td colspan="3" class="text-center">
                    <p class="text-secondary text-xs font-weight-bold">No driver logs found.</p>
                </td>
            </tr>
        `;
                return;
            }
            data.forEach(row => {
                tbody.innerHTML += `
            <tr>
                <td class="align-middle">${row.timestamp}</td>
                <td class="align-middle">${row.action}</td>
                <td class="align-middle">${row.status}</td>
            </tr>
        `;
            });
            return;
        } else {
            headerTitle.textContent = 'Fuel Logs';
            thead.innerHTML = `
                <tr>
                    <th>Date</th>
                    <th>Driver</th>
                    <th>Truck</th>
                    <th>Gallons</th>
                    <th>Cost/Gallon</th>
                    <th>Odometer</th>
                    <th>Notes</th>
                    <th>Receipt</th>
                </tr>
            `;
            if (data.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center">
                            <p class="text-secondary text-xs font-weight-bold">No fuel logs found.</p>
                        </td>
                    </tr>
                `;
                return;
            }
            data.forEach(row => {
                const receiptUrl = row.receipt_path ? `../../../uploads/fuel_reciepts/${row.receipt_path}` : '';
                tbody.innerHTML += `
                    <tr>
                        <td class="align-middle">${row.fuel_date}</td>
                        <td class="align-middle">${row.driver_name || row.driver_id}</td>
                        <td class="align-middle">${row.truck_id}</td>
                        <td class="align-middle">${row.gallons}</td>
                        <td class="align-middle">${row.cost_per_gallon}</td>
                        <td class="align-middle">${row.odometer}</td>
                        <td class="align-middle" style="max-width:200px; white-space:pre-line; word-break:break-word;">${row.notes || ''}</td>
                        <td class="align-middle">${receiptUrl ? `<a href="${receiptUrl}" target="_blank" class="btn btn-sm btn-info">View</a>` : ''}</td>
                    </tr>
                `;
            });
        }
    }

    document.getElementById('reportForm').addEventListener('submit', fetchReport);

    document.getElementById('reportForm').addEventListener('change', function () {
        document.getElementById('reportAnalytics').style.display = 'none';
    });
});