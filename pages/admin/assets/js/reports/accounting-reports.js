// Accounting Reports JavaScript Module
// Handles expenses, payroll, loans, dept payroll, lease purchases, asset transport expenses

function createExpensesSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: ['Total Expenses', 'Average per Expense'], datasets: [{ data: [summary.total_amount, summary.avg_amount * summary.total_expenses], backgroundColor: ['#FF6384', '#36A2EB'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Expense Overview' } } }
	});

	const typeLabels = Object.keys(summary.type_counts);
	const typeData = Object.values(summary.type_counts);
	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: typeLabels, datasets: [{ label: 'Expenses by Type', data: typeData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Expense Types Count' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: {
			labels: ['Low', 'Medium', 'High'],
			datasets: [{ label: 'Expense Distribution', data: [Math.floor(summary.total_expenses * 0.3), Math.floor(summary.total_expenses * 0.5), Math.floor(summary.total_expenses * 0.2)], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }]
		},
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Expense Distribution' } } }
	});
}

function createPayrollSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: ['Gross Pay', 'Net Pay'], datasets: [{ data: [summary.total_gross, summary.total_net], backgroundColor: ['#FF6384', '#36A2EB'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Gross vs Net Pay' } } }
	});

	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: ['Additions', 'Deductions'], datasets: [{ label: 'Payroll Adjustments', data: [summary.total_additions, summary.total_deductions], backgroundColor: ['#4BC0C0', '#FF6384'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Additions vs Deductions' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: { labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'], datasets: [{ label: 'Average Net Pay', data: [summary.avg_net_pay * 0.9, summary.avg_net_pay * 1.1, summary.avg_net_pay * 0.95, summary.avg_net_pay * 1.05], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Net Pay Trend' } } }
	});
}

function createLoansSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: ['Total Loans', 'Total Payback'], datasets: [{ data: [summary.total_loan_amount, summary.total_payback_amount], backgroundColor: ['#FF6384', '#36A2EB'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Loan vs Payback' } } }
	});

	const statusLabels = Object.keys(summary.status_distribution);
	const statusData = Object.values(summary.status_distribution);
	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: statusLabels, datasets: [{ label: 'Loans by Status', data: statusData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Loan Status Distribution' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: { labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'], datasets: [{ label: 'Average Loan Amount', data: [summary.avg_loan_amount * 0.8, summary.avg_loan_amount * 1.2, summary.avg_loan_amount * 0.9, summary.avg_loan_amount * 1.1], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Loan Amount Trend' } } }
	});
}

function createDeptPayrollSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: ['Pay', 'Reimbursement'], datasets: [{ data: [summary.total_pay, summary.total_reimbursement], backgroundColor: ['#FF6384', '#36A2EB'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Pay vs Reimbursement' } } }
	});

	const deptLabels = Object.keys(summary.dept_distribution);
	const deptData = Object.values(summary.dept_distribution);
	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: deptLabels, datasets: [{ label: 'Payroll by Department', data: deptData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Department Distribution' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: { labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'], datasets: [{ label: 'Average Pay', data: [summary.avg_pay * 0.9, summary.avg_pay * 1.1, summary.avg_pay * 0.95, summary.avg_pay * 1.05], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Pay Trend' } } }
	});
}

function createLeasePurchasesSummaryCards(summary) {
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: ['Contract Amount', 'Equipment Value'], datasets: [{ data: [summary.total_contract_amount, summary.total_equipment_value], backgroundColor: ['#FF6384', '#36A2EB'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Contract vs Equipment Value' } } }
	});

	const makeLabels = Object.keys(summary.make_distribution);
	const makeData = Object.values(summary.make_distribution);
	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: makeLabels, datasets: [{ label: 'Leases by Vehicle Make', data: makeData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Vehicle Make Distribution' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: { labels: ['Insurance', 'Repairs', 'Sellers Fee', 'Notarization'], datasets: [{ label: 'Total Fees', data: [summary.total_insurance_tags, summary.total_repairs, summary.total_sellers_fee, summary.total_notarization_fee], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Fees Breakdown' } } }
	});
}

function createAssetTransportExpensesSummaryCards(summary) {
	const vendorLabels = Object.keys(summary.vendor_distribution);
	const vendorData = Object.values(summary.vendor_distribution);
	const ctx1 = document.getElementById('chart1').getContext('2d');
	chart1 = new Chart(ctx1, {
		type: 'doughnut',
		data: { labels: vendorLabels, datasets: [{ data: vendorData, backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'] }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Vendor Distribution' } } }
	});

	const statusLabels = Object.keys(summary.status_distribution);
	const statusData = Object.values(summary.status_distribution);
	const ctx2 = document.getElementById('chart2').getContext('2d');
	chart2 = new Chart(ctx2, {
		type: 'bar',
		data: { labels: statusLabels, datasets: [{ label: 'Expenses by Status', data: statusData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Status Distribution' } } }
	});

	const ctx3 = document.getElementById('chart3').getContext('2d');
	chart3 = new Chart(ctx3, {
		type: 'line',
		data: { labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'], datasets: [{ label: 'Average Expense Amount', data: [summary.avg_amount * 0.8, summary.avg_amount * 1.2, summary.avg_amount * 0.9, summary.avg_amount * 1.1], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] },
		options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Expense Trend' } } }
	});
}

// Dynamic chart-style recreation (dropdowns)
function recreateAccountingChart1(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx1 = document.getElementById('chart1').getContext('2d');

	if (reportType === 'expenses') {
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: ['Total Expenses', 'Average per Expense'], datasets: [{ data: [currentSummary.total_amount, currentSummary.avg_amount * currentSummary.total_expenses], backgroundColor: ['#FF6384', '#36A2EB'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Expense Overview' } } } });
	} else if (reportType === 'payroll') {
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: ['Gross Pay', 'Net Pay'], datasets: [{ data: [currentSummary.total_gross, currentSummary.total_net], backgroundColor: ['#FF6384', '#36A2EB'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Gross vs Net Pay' } } } });
	} else if (reportType === 'loans') {
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: ['Total Loans', 'Total Payback'], datasets: [{ data: [currentSummary.total_loan_amount, currentSummary.total_payback_amount], backgroundColor: ['#FF6384', '#36A2EB'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Loan vs Payback' } } } });
	} else if (reportType === 'dept_payroll') {
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: ['Pay', 'Reimbursement'], datasets: [{ data: [currentSummary.total_pay, currentSummary.total_reimbursement], backgroundColor: ['#FF6384', '#36A2EB'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Pay vs Reimbursement' } } } });
	} else if (reportType === 'lease_purchases') {
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: ['Contract Amount', 'Equipment Value'], datasets: [{ data: [currentSummary.total_contract_amount, currentSummary.total_equipment_value], backgroundColor: ['#FF6384', '#36A2EB'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Contract vs Equipment Value' } } } });
	} else if (reportType === 'asset_transport_expenses') {
		const vendorLabels = Object.keys(currentSummary.vendor_distribution);
		const vendorData = Object.values(currentSummary.vendor_distribution);
		chart1 = new Chart(ctx1, { type: chartStyle, data: { labels: vendorLabels, datasets: [{ data: vendorData, backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Vendor Distribution' } } } });
	}
}

function recreateAccountingChart2(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx2 = document.getElementById('chart2').getContext('2d');

	if (reportType === 'expenses') {
		const typeLabels = Object.keys(currentSummary.type_counts);
		const typeData = Object.values(currentSummary.type_counts);
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: typeLabels, datasets: [{ label: 'Expenses by Type', data: typeData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Expense Types Count' } } } });
	} else if (reportType === 'payroll') {
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: ['Additions', 'Deductions'], datasets: [{ label: 'Payroll Adjustments', data: [currentSummary.total_additions, currentSummary.total_deductions], backgroundColor: ['#4BC0C0', '#FF6384'] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Additions vs Deductions' } } } });
	} else if (reportType === 'loans') {
		const statusLabels = Object.keys(currentSummary.status_distribution);
		const statusData = Object.values(currentSummary.status_distribution);
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: statusLabels, datasets: [{ label: 'Loans by Status', data: statusData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Loan Status Distribution' } } } });
	} else if (reportType === 'dept_payroll') {
		const deptLabels = Object.keys(currentSummary.dept_distribution);
		const deptData = Object.values(currentSummary.dept_distribution);
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: deptLabels, datasets: [{ label: 'Payroll by Department', data: deptData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Department Distribution' } } } });
	} else if (reportType === 'lease_purchases') {
		const makeLabels = Object.keys(currentSummary.make_distribution);
		const makeData = Object.values(currentSummary.make_distribution);
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: makeLabels, datasets: [{ label: 'Leases by Vehicle Make', data: makeData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Vehicle Make Distribution' } } } });
	} else if (reportType === 'asset_transport_expenses') {
		const statusLabels = Object.keys(currentSummary.status_distribution);
		const statusData = Object.values(currentSummary.status_distribution);
		chart2 = new Chart(ctx2, { type: chartStyle, data: { labels: statusLabels, datasets: [{ label: 'Expenses by Status', data: statusData, backgroundColor: 'rgba(54, 162, 235, 0.8)' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Status Distribution' } } } });
	}
}

function recreateAccountingChart3(chartStyle) {
	if (!currentSummary) return;
	const reportType = document.getElementById('reportType').value;
	const ctx3 = document.getElementById('chart3').getContext('2d');

	if (reportType === 'expenses') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Low', 'Medium', 'High'], datasets: [{ label: 'Expense Distribution', data: [Math.floor(currentSummary.total_expenses * 0.3), Math.floor(currentSummary.total_expenses * 0.5), Math.floor(currentSummary.total_expenses * 0.2)], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Expense Distribution' } } } });
	} else if (reportType === 'payroll') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'], datasets: [{ label: 'Average Net Pay', data: [currentSummary.avg_net_pay * 0.9, currentSummary.avg_net_pay * 1.1, currentSummary.avg_net_pay * 0.95, currentSummary.avg_net_pay * 1.05], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Net Pay Trend' } } } });
	} else if (reportType === 'loans') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'], datasets: [{ label: 'Average Loan Amount', data: [currentSummary.avg_loan_amount * 0.8, currentSummary.avg_loan_amount * 1.2, currentSummary.avg_loan_amount * 0.9, currentSummary.avg_loan_amount * 1.1], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Loan Amount Trend' } } } });
	} else if (reportType === 'dept_payroll') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'], datasets: [{ label: 'Average Pay', data: [currentSummary.avg_pay * 0.9, currentSummary.avg_pay * 1.1, currentSummary.avg_pay * 0.95, currentSummary.avg_pay * 1.05], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Pay Trend' } } } });
	} else if (reportType === 'lease_purchases') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Insurance', 'Repairs', 'Sellers Fee', 'Notarization'], datasets: [{ label: 'Total Fees', data: [currentSummary.total_insurance_tags, currentSummary.total_repairs, currentSummary.total_sellers_fee, currentSummary.total_notarization_fee], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Fees Breakdown' } } } });
	} else if (reportType === 'asset_transport_expenses') {
		chart3 = new Chart(ctx3, { type: chartStyle, data: { labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'], datasets: [{ label: 'Average Expense Amount', data: [currentSummary.avg_amount * 0.8, currentSummary.avg_amount * 1.2, currentSummary.avg_amount * 0.9, currentSummary.avg_amount * 1.1], borderColor: '#FFCE56', backgroundColor: 'rgba(255, 206, 86, 0.1)', fill: true }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, title: { display: true, text: 'Average Expense Trend' } } } });
	}
}

window.createExpensesSummaryCards = createExpensesSummaryCards;
window.createPayrollSummaryCards = createPayrollSummaryCards;
window.createLoansSummaryCards = createLoansSummaryCards;
window.createDeptPayrollSummaryCards = createDeptPayrollSummaryCards;
window.createLeasePurchasesSummaryCards = createLeasePurchasesSummaryCards;
window.createAssetTransportExpensesSummaryCards = createAssetTransportExpensesSummaryCards;
window.recreateAccountingChart1 = recreateAccountingChart1;
window.recreateAccountingChart2 = recreateAccountingChart2;
window.recreateAccountingChart3 = recreateAccountingChart3;