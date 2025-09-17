// Safety Reports JavaScript Module
// Handles safety claims and maintenance reports

function createSafetyClaimsSummaryCards(summary) {
    console.log('Creating safety claims summary cards with data:', summary);
    
    // Chart 1: Claims by Status (Bar)
    const ctx1 = document.getElementById('chart1');
    if (!ctx1) {
        console.error('Chart1 canvas element not found');
        return;
    }
    const ctx1Context = ctx1.getContext('2d');
    const statusLabels = Object.keys(summary.status_distribution || {});
    const statusData = Object.values(summary.status_distribution || {});

    chart1 = new Chart(ctx1Context, {
        type: 'bar',
        data: {
            labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
            datasets: [{
                label: 'Claims by Status',
                data: statusData.length > 0 ? statusData : [summary.total_claims || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Claims by Status' }
            }
        }
    });

    // Chart 2: Claims by Driver (Bar)
    const ctx2 = document.getElementById('chart2').getContext('2d');
    const driverLabels = Object.keys(summary.driver_distribution || {});
    const driverData = Object.values(summary.driver_distribution || {});

    chart2 = new Chart(ctx2Context, {
        type: 'bar',
        data: {
            labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
            datasets: [{
                label: 'Claims by Driver',
                data: driverData.length > 0 ? driverData : [summary.total_claims || 0],
                backgroundColor: 'rgba(255, 206, 86, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Claims by Driver' }
            }
        }
    });

    // Chart 3: Claim Amounts (Doughnut)
    const ctx3 = document.getElementById('chart3').getContext('2d');
    chart3 = new Chart(ctx3Context, {
        type: 'doughnut',
        data: {
            labels: ['Total Claims', 'Total Amount'],
            datasets: [{
                data: [summary.total_claims || 0, summary.total_amount || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Claims Overview' }
            }
        }
    });
}

function createSafetyMaintenanceSummaryCards(summary) {
    console.log('Creating safety maintenance summary cards with data:', summary);
    
    // Chart 1: Maintenance by Type (Bar)
    const ctx1 = document.getElementById('chart1');
    if (!ctx1) {
        console.error('Chart1 canvas element not found');
        return;
    }
    const ctx1Context = ctx1.getContext('2d');
    const typeLabels = Object.keys(summary.type_distribution || {});
    const typeData = Object.values(summary.type_distribution || {});

    chart1 = new Chart(ctx1Context, {
        type: 'bar',
        data: {
            labels: typeLabels.length > 0 ? typeLabels : ['Type 1'],
            datasets: [{
                label: 'Maintenance by Type',
                data: typeData.length > 0 ? typeData : [summary.total_maintenance || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Maintenance by Type' }
            }
        }
    });

    // Chart 2: Maintenance by Vehicle (Bar)
    const ctx2 = document.getElementById('chart2');
    if (!ctx2) {
        console.error('Chart2 canvas element not found');
        return;
    }
    const ctx2Context = ctx2.getContext('2d');
    const vehicleLabels = Object.keys(summary.vehicle_type_distribution || {});
    const vehicleData = Object.values(summary.vehicle_type_distribution || {});

    chart2 = new Chart(ctx2Context, {
        type: 'bar',
        data: {
            labels: vehicleLabels.length > 0 ? vehicleLabels : ['Vehicle 1'],
            datasets: [{
                label: 'Maintenance by Vehicle',
                data: vehicleData.length > 0 ? vehicleData : [summary.total_maintenance || 0],
                backgroundColor: 'rgba(255, 206, 86, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Maintenance by Vehicle' }
            }
        }
    });

    // Chart 3: Cost Analysis (Doughnut)
    const ctx3 = document.getElementById('chart3');
    if (!ctx3) {
        console.error('Chart3 canvas element not found');
        return;
    }
    const ctx3Context = ctx3.getContext('2d');
    chart3 = new Chart(ctx3Context, {
        type: 'doughnut',
        data: {
            labels: ['Total Maintenance', 'Total Cost'],
            datasets: [{
                data: [summary.total_maintenance || 0, summary.total_cost || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Maintenance Cost Overview' }
            }
        }
    });
}

// Chart recreation functions for safety reports
function recreateSafetyClaimsChart1(chartStyle) {
    if (!currentSummary) return;

    const ctx1 = document.getElementById('chart1');
    if (!ctx1) {
        console.error('Chart1 canvas element not found');
        return;
    }
    const ctx1Context = ctx1.getContext('2d');
    const statusLabels = Object.keys(currentSummary.status_distribution || {});
    const statusData = Object.values(currentSummary.status_distribution || {});

    chart1 = new Chart(ctx1Context, {
        type: chartStyle,
        data: {
            labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
            datasets: [{
                label: 'Claims by Status',
                data: statusData.length > 0 ? statusData : [currentSummary.total_claims || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Claims by Status' }
            }
        }
    });
}

function recreateSafetyClaimsChart2(chartStyle) {
    if (!currentSummary) return;

    const ctx2 = document.getElementById('chart2');
    if (!ctx2) {
        console.error('Chart2 canvas element not found');
        return;
    }
    const ctx2Context = ctx2.getContext('2d');
    const driverLabels = Object.keys(currentSummary.driver_distribution || {});
    const driverData = Object.values(currentSummary.driver_distribution || {});

    chart2 = new Chart(ctx2Context, {
        type: chartStyle,
        data: {
            labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
            datasets: [{
                label: 'Claims by Driver',
                data: driverData.length > 0 ? driverData : [currentSummary.total_claims || 0],
                backgroundColor: 'rgba(255, 206, 86, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Claims by Driver' }
            }
        }
    });
}

function recreateSafetyClaimsChart3(chartStyle) {
    if (!currentSummary) return;

    const ctx3 = document.getElementById('chart3');
    if (!ctx3) {
        console.error('Chart3 canvas element not found');
        return;
    }
    const ctx3Context = ctx3.getContext('2d');
    chart3 = new Chart(ctx3Context, {
        type: chartStyle,
        data: {
            labels: ['Total Claims', 'Total Amount'],
            datasets: [{
                data: [currentSummary.total_claims || 0, currentSummary.total_amount || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Claims Overview' }
            }
        }
    });
}

function recreateSafetyMaintenanceChart1(chartStyle) {
    if (!currentSummary) return;

    const ctx1 = document.getElementById('chart1');
    if (!ctx1) {
        console.error('Chart1 canvas element not found');
        return;
    }
    const ctx1Context = ctx1.getContext('2d');
    const typeLabels = Object.keys(currentSummary.type_distribution || {});
    const typeData = Object.values(currentSummary.type_distribution || {});

    chart1 = new Chart(ctx1Context, {
        type: chartStyle,
        data: {
            labels: typeLabels.length > 0 ? typeLabels : ['Type 1'],
            datasets: [{
                label: 'Maintenance by Type',
                data: typeData.length > 0 ? typeData : [currentSummary.total_maintenance || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Maintenance by Type' }
            }
        }
    });
}

function recreateSafetyMaintenanceChart2(chartStyle) {
    if (!currentSummary) return;

    const ctx2 = document.getElementById('chart2');
    if (!ctx2) {
        console.error('Chart2 canvas element not found');
        return;
    }
    const ctx2Context = ctx2.getContext('2d');
    const vehicleLabels = Object.keys(currentSummary.vehicle_type_distribution || {});
    const vehicleData = Object.values(currentSummary.vehicle_type_distribution || {});

    chart2 = new Chart(ctx2Context, {
        type: chartStyle,
        data: {
            labels: vehicleLabels.length > 0 ? vehicleLabels : ['Vehicle 1'],
            datasets: [{
                label: 'Maintenance by Vehicle',
                data: vehicleData.length > 0 ? vehicleData : [currentSummary.total_maintenance || 0],
                backgroundColor: 'rgba(255, 206, 86, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Maintenance by Vehicle' }
            }
        }
    });
}

function recreateSafetyMaintenanceChart3(chartStyle) {
    if (!currentSummary) return;

    const ctx3 = document.getElementById('chart3');
    if (!ctx3) {
        console.error('Chart3 canvas element not found');
        return;
    }
    const ctx3Context = ctx3.getContext('2d');
    chart3 = new Chart(ctx3Context, {
        type: chartStyle,
        data: {
            labels: ['Total Maintenance', 'Total Cost'],
            datasets: [{
                data: [currentSummary.total_maintenance || 0, currentSummary.total_cost || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Maintenance Cost Overview' }
            }
        }
    });
}

// Export functions for use in main reports file
window.createSafetyClaimsSummaryCards = createSafetyClaimsSummaryCards;
window.createSafetyMaintenanceSummaryCards = createSafetyMaintenanceSummaryCards;
window.recreateSafetyClaimsChart1 = recreateSafetyClaimsChart1;
window.recreateSafetyClaimsChart2 = recreateSafetyClaimsChart2;
window.recreateSafetyClaimsChart3 = recreateSafetyClaimsChart3;
window.recreateSafetyMaintenanceChart1 = recreateSafetyMaintenanceChart1;
window.recreateSafetyMaintenanceChart2 = recreateSafetyMaintenanceChart2;
window.recreateSafetyMaintenanceChart3 = recreateSafetyMaintenanceChart3;

