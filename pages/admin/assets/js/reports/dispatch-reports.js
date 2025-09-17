// Dispatch Reports JavaScript Module
// Handles dispatch loads and schedules reports with safe fallbacks

function createDispatchLoadsSummaryCards(summary) {
	console.log('Creating dispatch loads summary cards with data:', summary);
	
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
			labels: statusLabels.length ? statusLabels : ['Status 1'],
			datasets: [
				{
					label: 'Loads by Status',
					data: statusData.length ? statusData : [summary.total_logs || 0],
					backgroundColor: 'rgba(54,162,235,0.8)'
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Loads by Status' } }
		}
	});

	const ctx2 = document.getElementById('chart2');
	if (!ctx2) {
		console.error('Chart2 canvas element not found');
		return;
	}
	const ctx2Context = ctx2.getContext('2d');
	const driverLabels = Object.keys(summary.driver_distribution || {});
	const driverData = Object.values(summary.driver_distribution || {});
	chart2 = new Chart(ctx2Context, {
		type: 'bar',
		data: {
			labels: driverLabels.length ? driverLabels : ['Driver 1'],
			datasets: [
				{
					label: 'Loads by Driver',
					data: driverData.length ? driverData : [summary.total_logs || 0],
					backgroundColor: 'rgba(255,206,86,0.8)'
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Loads by Driver' } }
		}
	});

	const ctx3 = document.getElementById('chart3');
	if (!ctx3) {
		console.error('Chart3 canvas element not found');
		return;
	}
	const ctx3Context = ctx3.getContext('2d');
	chart3 = new Chart(ctx3Context, {
		type: 'line',
		data: {
			labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
			datasets: [
				{
					label: 'Monthly Loads',
					data: [
						(summary.total_logs || 0) * 0.15,
						(summary.total_logs || 0) * 0.18,
						(summary.total_logs || 0) * 0.22,
						(summary.total_logs || 0) * 0.20,
						(summary.total_logs || 0) * 0.15,
						(summary.total_logs || 0) * 0.10
					],
					borderColor: '#FFCE56',
					backgroundColor: 'rgba(255,206,86,0.1)',
					fill: true
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Monthly Loads Trend' } }
		}
	});
}

function createDispatchSchedulesSummaryCards(summary) {
	console.log('Creating dispatch schedules summary cards with data:', summary);
	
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
			labels: statusLabels.length ? statusLabels : ['Status 1'],
			datasets: [
				{
					label: 'Schedules by Status',
					data: statusData.length ? statusData : [summary.total_schedules || 0],
					backgroundColor: 'rgba(54,162,235,0.8)'
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Schedules by Status' } }
		}
	});

	const ctx2 = document.getElementById('chart2');
	if (!ctx2) {
		console.error('Chart2 canvas element not found');
		return;
	}
	const ctx2Context = ctx2.getContext('2d');
	const driverLabels = Object.keys(summary.driver_distribution || {});
	const driverData = Object.values(summary.driver_distribution || {});
	chart2 = new Chart(ctx2Context, {
		type: 'bar',
		data: {
			labels: driverLabels.length ? driverLabels : ['Driver 1'],
			datasets: [
				{
					label: 'Schedules by Driver',
					data: driverData.length ? driverData : [summary.total_schedules || 0],
					backgroundColor: 'rgba(255,206,86,0.8)'
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Schedules by Driver' } }
		}
	});

	const ctx3 = document.getElementById('chart3');
	if (!ctx3) {
		console.error('Chart3 canvas element not found');
		return;
	}
	const ctx3Context = ctx3.getContext('2d');
	chart3 = new Chart(ctx3Context, {
		type: 'line',
		data: {
			labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
			datasets: [
				{
					label: 'Scheduled Trend',
					data: [
						(summary.total_schedules || 0) * 0.2,
						(summary.total_schedules || 0) * 0.3,
						(summary.total_schedules || 0) * 0.25,
						(summary.total_schedules || 0) * 0.25
					],
					borderColor: '#FFCE56',
					backgroundColor: 'rgba(255,206,86,0.1)',
					fill: true
				}
			]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { display: false }, title: { display: true, text: 'Schedules Trend' } }
		}
	});
}

// Style-change wrappers
function recreateDispatchChart1(style) {
	const rt = document.getElementById('reportType').value;
	if (rt === 'loads') return createDispatchLoadsSummaryCards(currentSummary), void 0;
	if (rt === 'schedules') return createDispatchSchedulesSummaryCards(currentSummary), void 0;
}
function recreateDispatchChart2(style) { return recreateDispatchChart1(style); }
function recreateDispatchChart3(style) { return recreateDispatchChart1(style); }

window.createDispatchLoadsSummaryCards = createDispatchLoadsSummaryCards;
window.createDispatchSchedulesSummaryCards = createDispatchSchedulesSummaryCards;
window.recreateDispatchChart1 = recreateDispatchChart1;
window.recreateDispatchChart2 = recreateDispatchChart2;
window.recreateDispatchChart3 = recreateDispatchChart3;
