// Globals used across modules
var overallChart = overallChart || null;
var chart1 = chart1 || null;
var chart2 = chart2 || null;
var chart3 = chart3 || null;
var currentSummary = currentSummary || null;
var currentChartData = currentChartData || null; // holds last chart dataset for re-rendering

// Report type configurations (drives the Report Type dropdown)
const reportConfigs = {
  sales: {
    leads:  { name: 'Sales Leads Report', chartStyles: ['status_distribution','monthly_trend','location_distribution','experience_level'] },
    followups: { name: 'Lead Followups Report', chartStyles: ['followup_trend','viewed_vs_unviewed','lead_followup_count','followup_schedule','lead_status_followups'] }
  },
  driver: {
    tolls_violations: { name: 'Tolls & Violations Report', chartStyles: ['tolls_by_status','monthly_tolls','deducted_vs_paid','late_penalties','tolls_trend'] },
    fuel_logs: { name: 'Fuel Logs Report', chartStyles: ['fuel_by_driver','fuel_trend','fuel_cost_trend','gallons_vs_cost','cost_per_gallon_trend'] },
    loads: { name: 'Loads Report', chartStyles: ['loads_by_status','loads_by_driver','monthly_loads','revenue_by_month','miles_analysis','rate_per_mile_trend'] },
    loan_requests: { name: 'Loan Requests Report', chartStyles: ['loans_by_status','loans_by_driver','monthly_loans','loan_amounts','loan_purpose_analysis','repayment_analysis'] }
  },
  safety: {
    claims: { name: 'Claims Report', chartStyles: ['claims_by_status','claims_by_date','claims_by_driver'] },
    maintenance: { name: 'Maintenance Report', chartStyles: ['maintenance_by_type','maintenance_by_date','maintenance_by_vehicle'] }
  },
  accounting: {
    expenses: { name: 'Expenses Report', chartStyles: ['expense_by_type','monthly_expenses','expense_trend','payment_methods'] },
    payroll: { name: 'Payroll Report', chartStyles: ['payroll_by_week','gross_vs_net','deductions_analysis','payroll_status','monthly_payroll'] },
    loans: { name: 'Loans Report', chartStyles: ['loans_by_status','monthly_loans','loan_purpose','interest_rates','loan_vs_payback'] },
    dept_payroll: { name: 'Department Payroll Report', chartStyles: ['dept_payroll_by_week','dept_payroll_by_department','pay_vs_reimbursement','dept_payroll_status','monthly_dept_payroll'] },
    lease_purchases: { name: 'Lease Purchases Report', chartStyles: ['lease_purchases_by_status','monthly_lease_purchases','vehicle_makes','contract_vs_equipment_value','fees_breakdown'] },
    asset_transport_expenses: { name: 'Asset Transport Expenses Report', chartStyles: ['asset_expenses_by_vendor','monthly_asset_expenses','asset_expenses_by_status','asset_expenses_trend','vendor_performance'] }
  },
  dispatch: {
    loads: { name: 'Dispatch Loads Report', chartStyles: ['loads_by_status','loads_by_date','loads_by_driver'] },
    schedules: { name: 'Dispatch Schedules Report', chartStyles: ['schedules_by_date','schedules_by_driver','schedules_by_status'] }
  }
};

function initializeReports() {
  initializeForm();
  initializeChartStyleDropdowns();
  // Hook export button if present
  const exportBtn = document.getElementById('btnExportCsv');
  if (exportBtn) {
    exportBtn.addEventListener('click', function () {
      if (window.exportCurrentTableToCSV) {
        window.exportCurrentTableToCSV();
      }
    });
  }
}

function initializeChartStyleDropdowns() {
  const overallChartStyle = document.getElementById('overallChartStyle');
  const chart1Style = document.getElementById('chart1Style');
  const chart2Style = document.getElementById('chart2Style');
  const chart3Style = document.getElementById('chart3Style');

  overallChartStyle && overallChartStyle.addEventListener('change', function () {
    if (overallChart) {
      overallChart.destroy();
    }
    // Recreate using the same data but different chart.js type
    createOverallChart(currentChartData);
  });
  chart1Style && chart1Style.addEventListener('change', function () {
    if (chart1) { chart1.destroy(); }
    if (window.recreateChart1) window.recreateChart1();
  });
  chart2Style && chart2Style.addEventListener('change', function () {
    if (chart2) { chart2.destroy(); }
    if (window.recreateChart2) window.recreateChart2();
  });
  chart3Style && chart3Style.addEventListener('change', function () {
    if (chart3) { chart3.destroy(); }
    if (window.recreateChart3) window.recreateChart3();
  });
}

function initializeForm() {
  const usertypeSelect = document.getElementById('usertypeSelect');
  const reportTypeSelect = document.getElementById('reportType');
  const chartStyleSelect = document.getElementById('chartStyle');
  const reportForm = document.getElementById('reportForm');

  if (!usertypeSelect || !reportTypeSelect || !chartStyleSelect || !reportForm) return;

  usertypeSelect.addEventListener('change', function () {
    const usertype = this.value;
    reportTypeSelect.disabled = !usertype;
    if (usertype) {
      loadReportTypes(usertype);
    } else {
      reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
    }
  });

  reportTypeSelect.addEventListener('change', function () {
    const usertype = usertypeSelect.value;
    const reportType = this.value;
    chartStyleSelect.disabled = !reportType;
    if (reportType) {
      updateChartStyles(usertype, reportType);
      updateAdditionalFilters(usertype, reportType);
    } else {
      chartStyleSelect.innerHTML = '<option value="">Choose Chart Style</option>';
    }
  });

  reportForm.addEventListener('submit', function (e) {
    e.preventDefault();
    generateReport();
  });
}

function loadReportTypes(usertype) {
  const reportTypeSelect = document.getElementById('reportType');
  if (!reportTypeSelect) return;
  reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
  if (reportConfigs[usertype]) {
    Object.keys(reportConfigs[usertype]).forEach(rt => {
      const option = document.createElement('option');
      option.value = rt;
      option.textContent = reportConfigs[usertype][rt].name;
      reportTypeSelect.appendChild(option);
    });
  }
}

function updateChartStyles(usertype, reportType) {
  const chartStyleSelect = document.getElementById('chartStyle');
  if (!chartStyleSelect) return;
  chartStyleSelect.innerHTML = '<option value="">Choose Chart Style</option>';
  if (reportConfigs[usertype] && reportConfigs[usertype][reportType]) {
    const chartStyles = reportConfigs[usertype][reportType].chartStyles;
    chartStyles.forEach(style => {
      const option = document.createElement('option');
      option.value = style;
      option.textContent = style.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
      chartStyleSelect.appendChild(option);
    });
    if (chartStyles.length > 0) chartStyleSelect.value = chartStyles[0];
  }
}

function updateAdditionalFilters(usertype, reportType) {
  const additionalFilters = document.getElementById('additionalFilters');
  if (!additionalFilters) return;
  additionalFilters.style.display = 'none';
  if (usertype === 'sales' && reportType === 'leads') {
    additionalFilters.style.display = 'block';
  }
}

function generateReport() {
  const formData = new FormData(document.getElementById('reportForm'));
  const params = new URLSearchParams();
  for (let [key, value] of formData.entries()) {
    if (value) params.append(key, value);
  }

  const btnGenerate = document.getElementById('btnGenerate');
  if (!btnGenerate) return;
  const originalText = btnGenerate.innerHTML;
  btnGenerate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
  btnGenerate.disabled = true;

  fetch(`api/get_report_master.php?${params.toString()}`)
    .then(r => r.text())
    .then(text => {
      let data;
      try { data = JSON.parse(text); } catch (e) { throw new Error('Invalid JSON'); }
      if (data.success) {
        displayReport(data.data);
      } else {
        alert('Error generating report: ' + (data.error || 'Unknown error'));
      }
    })
    .catch(err => {
      console.error(err);
      alert('Error generating report. Please try again.');
    })
    .finally(() => {
      btnGenerate.innerHTML = originalText;
      btnGenerate.disabled = false;
    });
}

function displayReport(data) {
  const reportAnalytics = document.getElementById('reportAnalytics');
  if (!reportAnalytics) return;
  reportAnalytics.style.display = 'block';

  currentSummary = data.summary;
  currentChartData = data.chart;

  const usertype = document.getElementById('usertypeSelect').value;
  const reportType = document.getElementById('reportType').value;
  const chartStyle = document.getElementById('chartStyle').value;

  const titleElement = document.getElementById('overallChartTitle');
  if (reportConfigs[usertype] && reportConfigs[usertype][reportType] && titleElement) {
    const reportName = reportConfigs[usertype][reportType].name;
    titleElement.textContent = `${reportName} - ${chartStyle.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}`;
  }

  if (overallChart) overallChart.destroy();
  if (chart1) chart1.destroy();
  if (chart2) chart2.destroy();
  if (chart3) chart3.destroy();

  createOverallChart(data.chart);
  createSummaryCharts(data.summary);
  renderReportTable(data);
  
  // Show summary charts row
  const summaryChartsRow = document.getElementById('summaryChartsRow');
  if (summaryChartsRow) {
    summaryChartsRow.style.display = 'block';
  }
}

function createOverallChart(chartData) {
  const canvas = document.getElementById('overallChart');
  const styleSel = document.getElementById('chartStyle');
  const overallTypeSel = document.getElementById('overallChartStyle');
  if (!canvas || !styleSel) return;

  let chartType = 'bar';
  // Prefer explicit chart.js type selected in the card header
  if (overallTypeSel && overallTypeSel.value) {
    chartType = overallTypeSel.value;
  } else {
    // Fallback: infer from selected analytical style
    const style = styleSel.value;
    if ([
      'status_distribution',
      'viewed_vs_unviewed',
      'loads_by_status',
      'schedules_by_status',
      'expense_by_type',
      'payment_methods'
    ].includes(style)) chartType = 'doughnut';
    else if ([
      'monthly_trend',
      'followup_trend',
      'loads_by_date',
      'schedules_by_date',
      'monthly_loads',
      'revenue_by_month',
      'rate_per_mile_trend',
      'fuel_trend',
      'fuel_cost_trend',
      'cost_per_gallon_trend'
    ].includes(style)) chartType = 'line';
    else chartType = 'bar';
  }

  overallChart = new Chart(canvas.getContext('2d'), {
    type: chartType,
    data: chartData,
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        title: { display: true, text: 'Report Overview' }
      }
    }
  });
}

function createSummaryCharts(summary) {
  const usertype = document.getElementById('usertypeSelect').value;
  const reportType = document.getElementById('reportType').value;

  if (usertype === 'safety' && reportType === 'claims') {
    if (window.createSafetyClaimsSummaryCards) {
      window.createSafetyClaimsSummaryCards(summary);
    }
  } else if (usertype === 'safety' && reportType === 'maintenance') {
    if (window.createSafetyMaintenanceSummaryCards) {
      window.createSafetyMaintenanceSummaryCards(summary);
    }
  } else if (usertype === 'dispatch' && reportType === 'loads') {
    if (window.createDispatchLoadsSummaryCards) {
      window.createDispatchLoadsSummaryCards(summary);
    }
  } else if (usertype === 'dispatch' && reportType === 'schedules') {
    if (window.createDispatchSchedulesSummaryCards) {
      window.createDispatchSchedulesSummaryCards(summary);
    }
  } else {
    createSummaryCards(summary);
  }
}

// Extend existing dispatcher with Dispatch routes
const _origCreateSummaryCards = typeof createSummaryCards === 'function' ? createSummaryCards : null;
window.createSummaryCards = function (summary) {
  const usertype = document.getElementById('usertypeSelect').value;
  const reportType = document.getElementById('reportType').value;

  if (usertype === 'dispatch' && reportType === 'loads') {
    if (window.createDispatchLoadsSummaryCards) window.createDispatchLoadsSummaryCards(summary);
    return;
  }
  if (usertype === 'dispatch' && reportType === 'schedules') {
    if (window.createDispatchSchedulesSummaryCards) window.createDispatchSchedulesSummaryCards(summary);
    return;
  }
  if (_origCreateSummaryCards) return _origCreateSummaryCards(summary);
};

// Wire initializer
window.initializeReports = initializeReports;

// ---- Tabular rendering and CSV export ----
var currentTabularRows = [];

function renderReportTable(reportData) {
  const card = document.getElementById('reportTableCard');
  const container = document.getElementById('tableContainer');
  if (!card || !container) return;

  // Find first array of objects in reportData that isn't chart/summary
  let rows = [];
  for (const key in reportData) {
    if (!Object.prototype.hasOwnProperty.call(reportData, key)) continue;
    if (key === 'chart' || key === 'summary') continue;
    const val = reportData[key];
    if (Array.isArray(val) && val.length > 0 && typeof val[0] === 'object') {
      rows = val;
      break;
    }
  }

  if (!rows || rows.length === 0) {
    card.style.display = 'none';
    currentTabularRows = [];
    return;
  }

  currentTabularRows = rows;
  card.style.display = '';

  // Build table
  const columns = Object.keys(rows[0]);
  let html = '';
  html += '<div class="table-responsive">';
  html += '<table class="table table-sm table-striped" id="reportTable">';
  html += '<thead><tr>' + columns.map(c => `<th>${escapeHtml(c)}</th>`).join('') + '</tr></thead>';
  html += '<tbody>';
  for (const row of rows) {
    html += '<tr>' + columns.map(c => `<td>${escapeHtml(valueToString(row[c]))}</td>`).join('') + '</tr>';
  }
  html += '</tbody></table></div>';
  container.innerHTML = html;
}

function valueToString(v) {
  if (v === null || v === undefined) return '';
  if (typeof v === 'object') return JSON.stringify(v);
  return String(v);
}

function escapeHtml(s) {
  return String(s)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function exportCurrentTableToCSV() {
  if (!currentTabularRows || currentTabularRows.length === 0) {
    alert('No data to export');
    return;
  }
  const columns = Object.keys(currentTabularRows[0]);
  const lines = [];
  lines.push(columns.map(csvEscape).join(','));
  for (const row of currentTabularRows) {
    const vals = columns.map(c => csvEscape(valueToString(row[c])));
    lines.push(vals.join(','));
  }
  const csv = lines.join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  const usertype = document.getElementById('usertypeSelect')?.value || 'report';
  const reportType = document.getElementById('reportType')?.value || 'data';
  a.href = url;
  a.download = `${usertype}_${reportType}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

function csvEscape(s) {
  let v = String(s);
  if (/[",\n]/.test(v)) {
    v = '"' + v.replace(/"/g, '""') + '"';
  }
  return v;
}

window.exportCurrentTableToCSV = exportCurrentTableToCSV;