// Sales Reports JavaScript Module
// Handles sales leads and followups reports

function createLeadsSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: {
			labels: ['Converted', 'Not Converted'],
			datasets: [{
				data: [summary.interested_leads, summary.total_leads - summary.interested_leads],
				backgroundColor: ['#4BC0C0', '#FF6384']
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Conversion Rate' } } }
	});

	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: {
			labels: ['New', 'Contacted', 'Interested', 'Not Interested'],
			datasets: [{
				label: 'Leads by Status',
				data: [summary.new_leads, summary.contacted_leads, summary.interested_leads, summary.total_leads - summary.new_leads - summary.contacted_leads - summary.interested_leads],
				backgroundColor: ['#36A2EB', '#FFCE56', '#4BC0C0', '#FF6384']
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Status Breakdown' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: {
			labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
			datasets: [{
				label: 'Leads per Month',
				data: [Math.floor(summary.total_leads * 0.15), Math.floor(summary.total_leads * 0.18), Math.floor(summary.total_leads * 0.22), Math.floor(summary.total_leads * 0.20), Math.floor(summary.total_leads * 0.15), Math.floor(summary.total_leads * 0.10)],
				borderColor: '#36A2EB',
				backgroundColor: 'rgba(54, 162, 235, 0.1)',
				fill: true
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Monthly Trend' } } }
	});
}

function createFollowupsSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: {
			labels: ['Viewed', 'Unviewed'],
			datasets: [{
				data: [summary.viewed_followups, summary.unviewed_followups],
				backgroundColor: ['#4BC0C0', '#FF6384']
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'View Rate' } } }
	});

	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: {
			labels: ['1 Followup', '2-3 Followups', '4+ Followups'],
			datasets: [{
				label: 'Followups Distribution',
				data: [summary.single_followup, summary.multiple_followups, summary.many_followups],
				backgroundColor: ['#36A2EB', '#FFCE56', '#FF6384']
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Followups per Lead' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: {
			labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
			datasets: [{
				label: 'Scheduled Followups',
				data: [Math.floor(summary.scheduled_followups * 0.25), Math.floor(summary.scheduled_followups * 0.3), Math.floor(summary.scheduled_followups * 0.25), Math.floor(summary.scheduled_followups * 0.2)],
				borderColor: '#FFCE56',
				backgroundColor: 'rgba(255, 206, 86, 0.1)',
				fill: true
			}]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Scheduled Followups Trend' } } }
	});
}

// Dynamic chart-style recreation (dropdowns)
function recreateSalesChart1(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx1 = document.getElementById('chart1').getContext('2d');

	if (reportType === 'leads') {
		chart1 = new Chart(ctx1, {
			type: chartStyle,
			data: {
				labels: ['Converted', 'Not Converted'],
				datasets: [{
					data: [currentSummary.interested_leads, currentSummary.total_leads - currentSummary.interested_leads],
					backgroundColor: ['#4BC0C0', '#FF6384']
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Conversion Rate' } } }
		});
	} else if (reportType === 'followups') {
		chart1 = new Chart(ctx1, {
			type: chartStyle,
			data: {
				labels: ['Viewed', 'Unviewed'],
				datasets: [{
					data: [currentSummary.viewed_followups, currentSummary.unviewed_followups],
					backgroundColor: ['#4BC0C0', '#FF6384']
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'View Rate' } } }
		});
	}
}

function recreateSalesChart2(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx2 = document.getElementById('chart2').getContext('2d');

	if (reportType === 'leads') {
		chart2 = new Chart(ctx2, {
			type: chartStyle,
			data: {
				labels: ['New', 'Contacted', 'Interested', 'Not Interested'],
				datasets: [{
					label: 'Leads by Status',
					data: [currentSummary.new_leads, currentSummary.contacted_leads, currentSummary.interested_leads, currentSummary.total_leads - currentSummary.new_leads - currentSummary.contacted_leads - currentSummary.interested_leads],
					backgroundColor: ['#36A2EB', '#FFCE56', '#4BC0C0', '#FF6384']
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Status Breakdown' } } }
		});
	} else if (reportType === 'followups') {
		chart2 = new Chart(ctx2, {
			type: chartStyle,
			data: {
				labels: ['1 Followup', '2-3 Followups', '4+ Followups'],
				datasets: [{
					label: 'Followups Distribution',
					data: [currentSummary.single_followup, currentSummary.multiple_followups, currentSummary.many_followups],
					backgroundColor: ['#36A2EB', '#FFCE56', '#FF6384']
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Followups per Lead' } } }
		});
	}
}

function recreateSalesChart3(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx3 = document.getElementById('chart3').getContext('2d');

	if (reportType === 'leads') {
		chart3 = new Chart(ctx3, {
			type: chartStyle,
			data: {
				labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
				datasets: [{
					label: 'Leads per Month',
					data: [Math.floor(currentSummary.total_leads * 0.15), Math.floor(currentSummary.total_leads * 0.18), Math.floor(currentSummary.total_leads * 0.22), Math.floor(currentSummary.total_leads * 0.20), Math.floor(currentSummary.total_leads * 0.15), Math.floor(currentSummary.total_leads * 0.10)],
					borderColor: '#36A2EB',
					backgroundColor: 'rgba(54, 162, 235, 0.1)',
					fill: true
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Monthly Trend' } } }
		});
	} else if (reportType === 'followups') {
		chart3 = new Chart(ctx3, {
			type: chartStyle,
			data: {
				labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
				datasets: [{
					label: 'Scheduled Followups',
					data: [Math.floor(currentSummary.scheduled_followups * 0.25), Math.floor(currentSummary.scheduled_followups * 0.3), Math.floor(currentSummary.scheduled_followups * 0.25), Math.floor(currentSummary.scheduled_followups * 0.2)],
					borderColor: '#FFCE56',
					backgroundColor: 'rgba(255, 206, 86, 0.1)',
					fill: true
				}]
			},
			options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Scheduled Followups Trend' } } }
		});
	}
}

window.createLeadsSummaryCards = createLeadsSummaryCards;
window.createFollowupsSummaryCards = createFollowupsSummaryCards;
window.recreateSalesChart1 = recreateSalesChart1;
window.recreateSalesChart2 = recreateSalesChart2;
window.recreateSalesChart3 = recreateSalesChart3;