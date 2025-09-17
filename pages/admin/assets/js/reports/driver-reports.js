// Driver Reports JavaScript Module
// Handles driver tolls, fuel logs, loads, and loan requests reports

function createTollsViolationsSummaryCards(summary) {
    // Chart 1: Tolls by Status (Bar)
    const ctx1 = document.getElementById('chart1').getContext('2d');
    const statusLabels = Object.keys(summary.status_distribution || {});
    const statusData = Object.values(summary.status_distribution || {});

    chart1 = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
            datasets: [{
                label: 'Tolls by Status',
                data: statusData.length > 0 ? statusData : [summary.total_logs || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Tolls by Status' }
            }
        }
    });

    // Chart 2: Monthly Tolls (Line)
    const ctx2 = document.getElementById('chart2').getContext('2d');
    chart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Monthly Tolls',
                data: [
                    summary.total_amount * 0.15, summary.total_amount * 0.18, summary.total_amount * 0.22, 
                    summary.total_amount * 0.20, summary.total_amount * 0.15, summary.total_amount * 0.10
                ],
                borderColor: '#FFCE56',
                backgroundColor: 'rgba(255, 206, 86, 0.1)',
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Monthly Tolls Trend' }
            }
        }
    });

    // Chart 3: Deducted vs Paid (Doughnut)
    const ctx3 = document.getElementById('chart3').getContext('2d');
    chart3 = new Chart(ctx3, {
        type: 'doughnut',
        data: {
            labels: ['Deducted', 'Paid'],
            datasets: [{
                data: [summary.total_deducted || 0, summary.total_paid || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Deducted vs Paid' }
            }
        }
    });
}

function createFuelLogsSummaryCards(summary) {
    // Chart 1: Fuel by Driver (Bar)
    const ctx1 = document.getElementById('chart1').getContext('2d');
    const driverLabels = Object.keys(summary.driver_distribution || {});
    const driverData = Object.values(summary.driver_distribution || {});

    chart1 = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
            datasets: [{
                label: 'Fuel by Driver',
                data: driverData.length > 0 ? driverData : [summary.total_logs || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Fuel by Driver' }
            }
        }
    });

    // Chart 2: Fuel Cost Trend (Line)
    const ctx2 = document.getElementById('chart2').getContext('2d');
    chart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Fuel Cost Trend',
                data: [
                    summary.total_cost * 0.15, summary.total_cost * 0.18, summary.total_cost * 0.22, 
                    summary.total_cost * 0.20, summary.total_cost * 0.15, summary.total_cost * 0.10
                ],
                borderColor: '#FFCE56',
                backgroundColor: 'rgba(255, 206, 86, 0.1)',
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Fuel Cost Trend' }
            }
        }
    });

    // Chart 3: Gallons vs Cost (Doughnut)
    const ctx3 = document.getElementById('chart3').getContext('2d');
    chart3 = new Chart(ctx3, {
        type: 'doughnut',
        data: {
            labels: ['Gallons', 'Cost'],
            datasets: [{
                data: [summary.total_gallons || 0, summary.total_cost || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Gallons vs Cost' }
            }
        }
    });
}

function createLoadsSummaryCards(summary) {
    // Chart 1: Loads by Status (Bar)
    const ctx1 = document.getElementById('chart1').getContext('2d');
    const statusLabels = Object.keys(summary.status_distribution || {});
    const statusData = Object.values(summary.status_distribution || {});

    chart1 = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
            datasets: [{
                label: 'Loads by Status',
                data: statusData.length > 0 ? statusData : [summary.total_logs || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Loads by Status' }
            }
        }
    });

    // Chart 2: Loads by Driver (Bar)
    const ctx2 = document.getElementById('chart2').getContext('2d');
    const driverLabels = Object.keys(summary.driver_distribution || {});
    const driverData = Object.values(summary.driver_distribution || {});

    chart2 = new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
            datasets: [{
                label: 'Loads by Driver',
                data: driverData.length > 0 ? driverData : [summary.total_logs || 0],
                backgroundColor: 'rgba(255, 206, 86, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Loads by Driver' }
            }
        }
    });

    // Chart 3: Monthly Loads (Line)
    const ctx3 = document.getElementById('chart3').getContext('2d');
    chart3 = new Chart(ctx3, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Monthly Loads',
                data: [
                    summary.total_logs * 0.15, summary.total_logs * 0.18, summary.total_logs * 0.22, 
                    summary.total_logs * 0.20, summary.total_logs * 0.15, summary.total_logs * 0.10
                ],
                borderColor: '#FFCE56',
                backgroundColor: 'rgba(255, 206, 86, 0.1)',
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Monthly Loads Trend' }
            }
        }
    });
}

function createLoanRequestsSummaryCards(summary) {
    // Chart 1: Loans by Status (Bar)
    const ctx1 = document.getElementById('chart1').getContext('2d');
    const statusLabels = Object.keys(summary.status_distribution || {});
    const statusData = Object.values(summary.status_distribution || {});

    chart1 = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
            datasets: [{
                label: 'Loans by Status',
                data: statusData.length > 0 ? statusData : [summary.total_logs || 0],
                backgroundColor: 'rgba(54, 162, 235, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Loans by Status' }
            }
        }
    });

    // Chart 2: Monthly Loans (Line)
    const ctx2 = document.getElementById('chart2').getContext('2d');
    chart2 = new Chart(ctx2, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Monthly Loans',
                data: [
                    summary.total_logs * 0.15, summary.total_logs * 0.18, summary.total_logs * 0.22, 
                    summary.total_logs * 0.20, summary.total_logs * 0.15, summary.total_logs * 0.10
                ],
                borderColor: '#FFCE56',
                backgroundColor: 'rgba(255, 206, 86, 0.1)',
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Monthly Loans Trend' }
            }
        }
    });

    // Chart 3: Loan Amounts (Doughnut)
    const ctx3 = document.getElementById('chart3').getContext('2d');
    chart3 = new Chart(ctx3, {
        type: 'doughnut',
        data: {
            labels: ['Loan Amounts', 'Repayment Amounts'],
            datasets: [{
                data: [summary.total_loan_amount || 0, summary.total_repayment_amount || 0],
                backgroundColor: ['#4BC0C0', '#FF6384']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Loan Amounts vs Repayment Amounts' }
            }
        }
    });
}

// Export functions for use in main reports file
window.createTollsViolationsSummaryCards = createTollsViolationsSummaryCards;
window.createFuelLogsSummaryCards = createFuelLogsSummaryCards;
window.createLoadsSummaryCards = createLoadsSummaryCards;
window.createLoanRequestsSummaryCards = createLoanRequestsSummaryCards;

