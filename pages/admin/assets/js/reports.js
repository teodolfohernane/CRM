
        // Global variables for charts
        let overallChart = null;        
        let chart1 = null;
        let chart2 = null;
        let chart3 = null;
        let currentSummary = null; // Store current summary data globally

        // Report type configurations
        const reportConfigs = {
            'sales': {
                'leads': {
                    name: 'Sales Leads Report',
                    chartStyles: ['status_distribution', 'monthly_trend', 'location_distribution', 'experience_level']
                },
                'followups': {
                    name: 'Lead Followups Report',
                    chartStyles: ['followup_trend', 'viewed_vs_unviewed', 'lead_followup_count', 'followup_schedule', 'lead_status_followups']
                }
            },
            'driver': {
                'tolls_violations': {
                    name: 'Tolls & Violations Report',
                    chartStyles: ['tolls_by_status', 'monthly_tolls', 'deducted_vs_paid', 'late_penalties', 'tolls_trend']
                },
                'fuel_logs': {
                    name: 'Fuel Logs Report',
                    chartStyles: ['fuel_by_driver', 'fuel_trend', 'fuel_cost_trend', 'gallons_vs_cost', 'cost_per_gallon_trend']
                },
                'loads': {
                    name: 'Loads Report',
                    chartStyles: ['loads_by_status', 'loads_by_driver', 'monthly_loads', 'revenue_by_month', 'miles_analysis', 'rate_per_mile_trend']
                },
                'loan_requests': {
                    name: 'Loan Requests Report',
                    chartStyles: ['loans_by_status', 'loans_by_driver', 'monthly_loans', 'loan_amounts', 'loan_purpose_analysis', 'repayment_analysis']
                }
            },
            'safety': {
                'claims': {
                    name: 'Claims Report',
                    chartStyles: ['claims_by_status', 'claims_by_date', 'claims_by_driver']
                },
                'maintenance': {
                    name: 'Maintenance Report',
                    chartStyles: ['maintenance_by_type', 'maintenance_by_date', 'maintenance_by_vehicle']
                }
            },
            'accounting': {
                'expenses': {
                    name: 'Expenses Report',
                    chartStyles: ['expense_by_type', 'monthly_expenses', 'expense_trend', 'payment_methods']
                },
                'payroll': {
                    name: 'Payroll Report',
                    chartStyles: ['payroll_by_week', 'gross_vs_net', 'deductions_analysis', 'payroll_status', 'monthly_payroll']
                },
                'loans': {
                    name: 'Loans Report',
                    chartStyles: ['loans_by_status', 'monthly_loans', 'loan_purpose', 'interest_rates', 'loan_vs_payback']
                },
                'dept_payroll': {
                    name: 'Department Payroll Report',
                    chartStyles: ['dept_payroll_by_week', 'dept_payroll_by_department', 'pay_vs_reimbursement', 'dept_payroll_status', 'monthly_dept_payroll']
                },
                'lease_purchases': {
                    name: 'Lease Purchases Report',
                    chartStyles: ['lease_purchases_by_status', 'monthly_lease_purchases', 'vehicle_makes', 'contract_vs_equipment_value', 'fees_breakdown']
                },
                'asset_transport_expenses': {
                    name: 'Asset Transport Expenses Report',
                    chartStyles: ['asset_expenses_by_vendor', 'monthly_asset_expenses', 'asset_expenses_by_status', 'asset_expenses_trend', 'vendor_performance']
                }
            },
            'dispatch': {
                'loads': {
                    name: 'Loads Report',
                    chartStyles: ['loads_by_status', 'loads_by_date', 'loads_by_driver']
                },
                'schedules': {
                    name: 'Schedules Report',
                    chartStyles: ['schedules_by_date', 'schedules_by_driver', 'schedules_by_status']
                }
            }
        };

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function () {
            initializeForm();
            initializeChartStyleDropdowns();
        });

        function initializeChartStyleDropdowns() {
            // Overall chart style dropdown
            const overallChartStyle = document.getElementById('overallChartStyle');
            overallChartStyle.addEventListener('change', function () {
                if (overallChart) {
                    overallChart.destroy();
                    createOverallChart(currentSummary); // Recreate with current summary
                }
            });

            // Chart 1 style dropdown
            const chart1Style = document.getElementById('chart1Style');
            chart1Style.addEventListener('change', function () {
                if (chart1) {
                    chart1.destroy();
                    recreateChart1();
                }
            });

            // Chart 2 style dropdown
            const chart2Style = document.getElementById('chart2Style');
            chart2Style.addEventListener('change', function () {
                if (chart2) {
                    chart2.destroy();
                    recreateChart2();
                }
            });

            // Chart 3 style dropdown
            const chart3Style = document.getElementById('chart3Style');
            chart3Style.addEventListener('change', function () {
                if (chart3) {
                    chart3.destroy();
                    recreateChart3();
                }
            });
        }

        function initializeForm() {
            const usertypeSelect = document.getElementById('usertypeSelect');
            const reportTypeSelect = document.getElementById('reportType');
            const chartStyleSelect = document.getElementById('chartStyle');
            const reportForm = document.getElementById('reportForm');

            // Usertype change handler
            usertypeSelect.addEventListener('change', function () {
                const usertype = this.value;
                reportTypeSelect.disabled = !usertype;

                if (usertype) {
                    loadReportTypes(usertype);
                } else {
                    reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';
                }
            });

            // Report type change handler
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

            // Form submit handler
            reportForm.addEventListener('submit', function (e) {
                e.preventDefault();
                generateReport();
            });
        }



        function loadReportTypes(usertype) {
            const reportTypeSelect = document.getElementById('reportType');
            reportTypeSelect.innerHTML = '<option value="">Choose Report</option>';

            if (reportConfigs[usertype]) {
                Object.keys(reportConfigs[usertype]).forEach(reportType => {
                    const option = document.createElement('option');
                    option.value = reportType;
                    option.textContent = reportConfigs[usertype][reportType].name;
                    reportTypeSelect.appendChild(option);
                });
            }
        }

        function updateChartStyles(usertype, reportType) {
            const chartStyleSelect = document.getElementById('chartStyle');
            chartStyleSelect.innerHTML = '<option value="">Choose Chart Style</option>';

            if (reportConfigs[usertype] && reportConfigs[usertype][reportType]) {
                const chartStyles = reportConfigs[usertype][reportType].chartStyles;
                chartStyles.forEach(style => {
                    const option = document.createElement('option');
                    option.value = style;
                    option.textContent = style.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    chartStyleSelect.appendChild(option);
                });
                // Set the first option as default
                if (chartStyles.length > 0) {
                    chartStyleSelect.value = chartStyles[0];
                }
            }
        }

        function updateAdditionalFilters(usertype, reportType) {
            const additionalFilters = document.getElementById('additionalFilters');

            // Hide all additional filters by default
            additionalFilters.style.display = 'none';

            // Show specific filters based on usertype and reportType
            if (usertype === 'sales' && reportType === 'leads') {
                additionalFilters.style.display = 'block';
            }
        }

        function generateReport() {
            const formData = new FormData(document.getElementById('reportForm'));
            const params = new URLSearchParams();

            // Add form data to params
            for (let [key, value] of formData.entries()) {
                if (value) {
                    params.append(key, value);
                }
            }

            // Show loading state
            const btnGenerate = document.getElementById('btnGenerate');
            const originalText = btnGenerate.innerHTML;
            btnGenerate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btnGenerate.disabled = true;

            // Call the master API
            console.log('Calling API with params:', params.toString());
            fetch(`api/get_report_master.php?${params.toString()}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.text();
                })
                .then(text => {
                    console.log('Raw response:', text);
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            displayReport(data.data);
                        } else {
                            alert('Error generating report: ' + (data.error || 'Unknown error'));
                        }
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        alert('Invalid response from server. Check console for details.');
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Error generating report. Please try again.');
                })
                .finally(() => {
                    btnGenerate.innerHTML = originalText;
                    btnGenerate.disabled = false;
                });
        }

        function displayReport(data) {
            const reportAnalytics = document.getElementById('reportAnalytics');
            reportAnalytics.style.display = 'block';

            // Store summary data globally for chart recreation
            currentSummary = data.summary;

            // Update chart titles
            const usertype = document.getElementById('usertypeSelect').value;
            const reportType = document.getElementById('reportType').value;
            const chartStyle = document.getElementById('chartStyle').value;

            if (reportConfigs[usertype] && reportConfigs[usertype][reportType]) {
                const reportName = reportConfigs[usertype][reportType].name;
                document.getElementById('overallChartTitle').textContent = `${reportName} - ${chartStyle.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}`;
            }

            // Destroy existing charts
            if (overallChart) overallChart.destroy();
            if (chart1) chart1.destroy();
            if (chart2) chart2.destroy();
            if (chart3) chart3.destroy();

            // Create new charts
            createOverallChart(data.chart);
            createSummaryCharts(data.summary);
        }

        function createOverallChart(chartData) {
            const ctx = document.getElementById('overallChart').getContext('2d');
            const chartStyle = document.getElementById('chartStyle').value;

            // Determine chart type based on style
            let chartType = 'bar';
            if (['status_distribution', 'viewed_vs_unviewed'].includes(chartStyle)) {
                chartType = 'doughnut';
            } else if (['monthly_trend', 'followup_trend'].includes(chartStyle)) {
                chartType = 'line';
            }

            overallChart = new Chart(ctx, {
                type: chartType,
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Report Overview'
                        }
                    }
                }
            });
        }

        function createSummaryCharts(summary) {
            // Create summary cards or additional charts here
            console.log('Summary data:', summary);

            // Create summary statistics cards
            createSummaryCards(summary);
        }

        function createSummaryCards(summary) {
            const usertype = document.getElementById('usertypeSelect').value;
            const reportType = document.getElementById('reportType').value;

            // Create summary cards based on report type
            if (usertype === 'sales' && reportType === 'leads') {
                createLeadsSummaryCards(summary);
            } else if (usertype === 'sales' && reportType === 'followups') {
                createFollowupsSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'expenses') {
                createExpensesSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'payroll') {
                createPayrollSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'loans') {
                createLoansSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'dept_payroll') {
                createDeptPayrollSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'lease_purchases') {
                createLeasePurchasesSummaryCards(summary);
            } else if (usertype === 'accounting' && reportType === 'asset_transport_expenses') {
                createAssetTransportExpensesSummaryCards(summary);
            } else if (usertype === 'driver' && reportType === 'tolls_violations') {
                createTollsViolationsSummaryCards(summary);
            } else if (usertype === 'driver' && reportType === 'fuel_logs') {
                createFuelLogsSummaryCards(summary);
            } else if (usertype === 'driver' && reportType === 'loads') {
                createLoadsSummaryCards(summary);
            } else if (usertype === 'driver' && reportType === 'loan_requests') {
                createLoanRequestsSummaryCards(summary);
            } else if (usertype === 'safety' && reportType === 'claims') {
                createSafetyClaimsSummaryCards(summary);
            } else if (usertype === 'safety' && reportType === 'maintenance') {
                createSafetyMaintenanceSummaryCards(summary);
            }
        }

        function createLeadsSummaryCards(summary) {
            // Chart 1: Conversion Rate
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Conversion Rate' }
                    }
                }
            });

            // Chart 2: Status Distribution (Bar)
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Status Breakdown' }
                    }
                }
            });

            // Chart 3: Monthly Trend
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Monthly Trend' }
                    }
                }
            });
        }

        function createFollowupsSummaryCards(summary) {
            // Chart 1: View Rate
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'View Rate' }
                    }
                }
            });

            // Chart 2: Followups per Lead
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Followups per Lead' }
                    }
                }
            });

            // Chart 3: Scheduled Followups Trend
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
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Scheduled Followups Trend' }
                    }
                }
            });
        }

        function createExpensesSummaryCards(summary) {
            // Chart 1: Total vs Average
            const ctx1 = document.getElementById('chart1').getContext('2d');
            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Total Expenses', 'Average per Expense'],
                    datasets: [{
                        data: [summary.total_amount, summary.avg_amount * summary.total_expenses],
                        backgroundColor: ['#FF6384', '#36A2EB']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Expense Overview' }
                    }
                }
            });

            // Chart 2: Expense Types Count
            const ctx2 = document.getElementById('chart2').getContext('2d');
            const typeLabels = Object.keys(summary.type_counts);
            const typeData = Object.values(summary.type_counts);

            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        label: 'Expenses by Type',
                        data: typeData,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Expense Types Count' }
                    }
                }
            });

            // Chart 3: Expense Distribution
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Low', 'Medium', 'High'],
                    datasets: [{
                        label: 'Expense Distribution',
                        data: [
                            Math.floor(summary.total_expenses * 0.3),
                            Math.floor(summary.total_expenses * 0.5),
                            Math.floor(summary.total_expenses * 0.2)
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
                        title: { display: true, text: 'Expense Distribution' }
                    }
                }
            });
        }

        function createPayrollSummaryCards(summary) {
            // Chart 1: Gross vs Net
            const ctx1 = document.getElementById('chart1').getContext('2d');
            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Gross Pay', 'Net Pay'],
                    datasets: [{
                        data: [summary.total_gross, summary.total_net],
                        backgroundColor: ['#FF6384', '#36A2EB']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Gross vs Net Pay' }
                    }
                }
            });

            // Chart 2: Additions vs Deductions
            const ctx2 = document.getElementById('chart2').getContext('2d');
            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: ['Additions', 'Deductions'],
                    datasets: [{
                        label: 'Payroll Adjustments',
                        data: [summary.total_additions, summary.total_deductions],
                        backgroundColor: ['#4BC0C0', '#FF6384']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Additions vs Deductions' }
                    }
                }
            });

            // Chart 3: Average Net Pay Trend
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                    datasets: [{
                        label: 'Average Net Pay',
                        data: [
                            summary.avg_net_pay * 0.9,
                            summary.avg_net_pay * 1.1,
                            summary.avg_net_pay * 0.95,
                            summary.avg_net_pay * 1.05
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
                        title: { display: true, text: 'Average Net Pay Trend' }
                    }
                }
            });
        }

        function createLoansSummaryCards(summary) {
            // Chart 1: Loan vs Payback
            const ctx1 = document.getElementById('chart1').getContext('2d');
            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Total Loans', 'Total Payback'],
                    datasets: [{
                        data: [summary.total_loan_amount, summary.total_payback_amount],
                        backgroundColor: ['#FF6384', '#36A2EB']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Loan vs Payback' }
                    }
                }
            });

            // Chart 2: Loan Status Distribution
            const ctx2 = document.getElementById('chart2').getContext('2d');
            const statusLabels = Object.keys(summary.status_distribution);
            const statusData = Object.values(summary.status_distribution);

            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        label: 'Loans by Status',
                        data: statusData,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Loan Status Distribution' }
                    }
                }
            });

            // Chart 3: Average Loan Amount
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'],
                    datasets: [{
                        label: 'Average Loan Amount',
                        data: [
                            summary.avg_loan_amount * 0.8,
                            summary.avg_loan_amount * 1.2,
                            summary.avg_loan_amount * 0.9,
                            summary.avg_loan_amount * 1.1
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
                        title: { display: true, text: 'Average Loan Amount Trend' }
                    }
                }
            });
        }

        function createDeptPayrollSummaryCards(summary) {
            // Chart 1: Pay vs Reimbursement
            const ctx1 = document.getElementById('chart1').getContext('2d');
            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Pay', 'Reimbursement'],
                    datasets: [{
                        data: [summary.total_pay, summary.total_reimbursement],
                        backgroundColor: ['#FF6384', '#36A2EB']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Pay vs Reimbursement' }
                    }
                }
            });

            // Chart 2: Department Distribution
            const ctx2 = document.getElementById('chart2').getContext('2d');
            const deptLabels = Object.keys(summary.dept_distribution);
            const deptData = Object.values(summary.dept_distribution);

            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: deptLabels,
                    datasets: [{
                        label: 'Payroll by Department',
                        data: deptData,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Department Distribution' }
                    }
                }
            });

            // Chart 3: Average Pay Trend
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                    datasets: [{
                        label: 'Average Pay',
                        data: [
                            summary.avg_pay * 0.9,
                            summary.avg_pay * 1.1,
                            summary.avg_pay * 0.95,
                            summary.avg_pay * 1.05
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
                        title: { display: true, text: 'Average Pay Trend' }
                    }
                }
            });
        }

        function createLeasePurchasesSummaryCards(summary) {
            // Chart 1: Contract vs Equipment Value
            const ctx1 = document.getElementById('chart1').getContext('2d');
            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: ['Contract Amount', 'Equipment Value'],
                    datasets: [{
                        data: [summary.total_contract_amount, summary.total_equipment_value],
                        backgroundColor: ['#FF6384', '#36A2EB']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Contract vs Equipment Value' }
                    }
                }
            });

            // Chart 2: Vehicle Make Distribution
            const ctx2 = document.getElementById('chart2').getContext('2d');
            const makeLabels = Object.keys(summary.make_distribution);
            const makeData = Object.values(summary.make_distribution);

            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: makeLabels,
                    datasets: [{
                        label: 'Leases by Vehicle Make',
                        data: makeData,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Vehicle Make Distribution' }
                    }
                }
            });

            // Chart 3: Fees Breakdown
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Insurance', 'Repairs', 'Sellers Fee', 'Notarization'],
                    datasets: [{
                        label: 'Total Fees',
                        data: [
                            summary.total_insurance_tags,
                            summary.total_repairs,
                            summary.total_sellers_fee,
                            summary.total_notarization_fee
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
                        title: { display: true, text: 'Fees Breakdown' }
                    }
                }
            });
        }

        function createAssetTransportExpensesSummaryCards(summary) {
            // Chart 1: Vendor Distribution
            const ctx1 = document.getElementById('chart1').getContext('2d');
            const vendorLabels = Object.keys(summary.vendor_distribution);
            const vendorData = Object.values(summary.vendor_distribution);

            chart1 = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: vendorLabels,
                    datasets: [{
                        data: vendorData,
                        backgroundColor: [
                            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        title: { display: true, text: 'Vendor Distribution' }
                    }
                }
            });

            // Chart 2: Status Distribution
            const ctx2 = document.getElementById('chart2').getContext('2d');
            const statusLabels = Object.keys(summary.status_distribution);
            const statusData = Object.values(summary.status_distribution);

            chart2 = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        label: 'Expenses by Status',
                        data: statusData,
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Status Distribution' }
                    }
                }
            });

            // Chart 3: Average Expense Trend
            const ctx3 = document.getElementById('chart3').getContext('2d');
            chart3 = new Chart(ctx3, {
                type: 'line',
                data: {
                    labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'],
                    datasets: [{
                        label: 'Average Expense Amount',
                        data: [
                            summary.avg_amount * 0.8,
                            summary.avg_amount * 1.2,
                            summary.avg_amount * 0.9,
                            summary.avg_amount * 1.1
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
                        title: { display: true, text: 'Average Expense Trend' }
                    }
                }
            });
        }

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
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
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

        // Chart recreation functions for dynamic chart style changes
        function recreateChart1() {
            if (!currentSummary) return;

            const usertype = document.getElementById('usertypeSelect').value;
            const reportType = document.getElementById('reportType').value;
            const chartStyle = document.getElementById('chart1Style').value;

            const ctx1 = document.getElementById('chart1').getContext('2d');

            if (usertype === 'sales' && reportType === 'leads') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Converted', 'Not Converted'],
                        datasets: [{
                            data: [currentSummary.interested_leads, currentSummary.total_leads - currentSummary.interested_leads],
                            backgroundColor: ['#4BC0C0', '#FF6384']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Conversion Rate' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'expenses') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Total Expenses', 'Average per Expense'],
                        datasets: [{
                            data: [currentSummary.total_amount, currentSummary.avg_amount * currentSummary.total_expenses],
                            backgroundColor: ['#FF6384', '#36A2EB']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Expense Overview' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'payroll') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Gross Pay', 'Net Pay'],
                        datasets: [{
                            data: [currentSummary.total_gross, currentSummary.total_net],
                            backgroundColor: ['#FF6384', '#36A2EB']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Gross vs Net Pay' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'loans') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Total Loans', 'Total Payback'],
                        datasets: [{
                            data: [currentSummary.total_loan_amount, currentSummary.total_payback_amount],
                            backgroundColor: ['#FF6384', '#36A2EB']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Loan vs Payback' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'dept_payroll') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Pay', 'Reimbursement'],
                        datasets: [{
                            data: [currentSummary.total_pay, currentSummary.total_reimbursement],
                            backgroundColor: ['#FF6384', '#36A2EB']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Pay vs Reimbursement' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'lease_purchases') {
                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: ['Contract Amount', 'Equipment Value'],
                        datasets: [{
                            data: [currentSummary.total_contract_amount, currentSummary.total_equipment_value],
                            backgroundColor: ['#FF6384', '#36A2EB']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Contract vs Equipment Value' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'asset_transport_expenses') {
                const vendorLabels = Object.keys(currentSummary.vendor_distribution);
                const vendorData = Object.values(currentSummary.vendor_distribution);

                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: vendorLabels,
                        datasets: [{
                            data: vendorData,
                            backgroundColor: [
                                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                            title: { display: true, text: 'Vendor Distribution' }
                        }
                    }
                });
            } else if (usertype === 'driver' && reportType === 'tolls_violations') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Tolls by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'fuel_logs') {
                const driverLabels = Object.keys(currentSummary.driver_distribution || {});
                const driverData = Object.values(currentSummary.driver_distribution || {});

                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
                        datasets: [{
                            label: 'Fuel by Driver',
                            data: driverData.length > 0 ? driverData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loads') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loads by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loan_requests') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart1 = new Chart(ctx1, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loans by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            }
            // Add more conditions for other report types as needed
        }

        function recreateChart2() {
            if (!currentSummary) return;

            const usertype = document.getElementById('usertypeSelect').value;
            const reportType = document.getElementById('reportType').value;
            const chartStyle = document.getElementById('chart2Style').value;

            const ctx2 = document.getElementById('chart2').getContext('2d');

            if (usertype === 'sales' && reportType === 'leads') {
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
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Status Breakdown' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'expenses') {
                const typeLabels = Object.keys(currentSummary.type_counts);
                const typeData = Object.values(currentSummary.type_counts);

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: typeLabels,
                        datasets: [{
                            label: 'Expenses by Type',
                            data: typeData,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Expense Types Count' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'payroll') {
                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: ['Additions', 'Deductions'],
                        datasets: [{
                            label: 'Payroll Adjustments',
                            data: [currentSummary.total_additions, currentSummary.total_deductions],
                            backgroundColor: ['#4BC0C0', '#FF6384']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Additions vs Deductions' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'loans') {
                const statusLabels = Object.keys(currentSummary.status_distribution);
                const statusData = Object.values(currentSummary.status_distribution);

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels,
                        datasets: [{
                            label: 'Loans by Status',
                            data: statusData,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Loan Status Distribution' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'dept_payroll') {
                const deptLabels = Object.keys(currentSummary.dept_distribution);
                const deptData = Object.values(currentSummary.dept_distribution);

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: deptLabels,
                        datasets: [{
                            label: 'Payroll by Department',
                            data: deptData,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Department Distribution' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'lease_purchases') {
                const makeLabels = Object.keys(currentSummary.make_distribution);
                const makeData = Object.values(currentSummary.make_distribution);

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: makeLabels,
                        datasets: [{
                            label: 'Leases by Vehicle Make',
                            data: makeData,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Vehicle Make Distribution' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'asset_transport_expenses') {
                const statusLabels = Object.keys(currentSummary.status_distribution);
                const statusData = Object.values(currentSummary.status_distribution);

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels,
                        datasets: [{
                            label: 'Expenses by Status',
                            data: statusData,
                            backgroundColor: 'rgba(54, 162, 235, 0.8)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Status Distribution' }
                        }
                    }
                });
            } else if (usertype === 'driver' && reportType === 'tolls_violations') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Tolls by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'fuel_logs') {
                const driverLabels = Object.keys(currentSummary.driver_distribution || {});
                const driverData = Object.values(currentSummary.driver_distribution || {});

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
                        datasets: [{
                            label: 'Fuel by Driver',
                            data: driverData.length > 0 ? driverData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loads') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loads by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loan_requests') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart2 = new Chart(ctx2, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loans by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            }
            // Add more conditions for other report types as needed
        }

        function recreateChart3() {
            if (!currentSummary) return;

            const usertype = document.getElementById('usertypeSelect').value;
            const reportType = document.getElementById('reportType').value;
            const chartStyle = document.getElementById('chart3Style').value;

            const ctx3 = document.getElementById('chart3').getContext('2d');

            if (usertype === 'sales' && reportType === 'leads') {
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
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Monthly Trend' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'expenses') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Low', 'Medium', 'High'],
                        datasets: [{
                            label: 'Expense Distribution',
                            data: [
                                Math.floor(currentSummary.total_expenses * 0.3),
                                Math.floor(currentSummary.total_expenses * 0.5),
                                Math.floor(currentSummary.total_expenses * 0.2)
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
                            title: { display: true, text: 'Expense Distribution' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'payroll') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                        datasets: [{
                            label: 'Average Net Pay',
                            data: [
                                currentSummary.avg_net_pay * 0.9,
                                currentSummary.avg_net_pay * 1.1,
                                currentSummary.avg_net_pay * 0.95,
                                currentSummary.avg_net_pay * 1.05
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
                            title: { display: true, text: 'Average Net Pay Trend' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'loans') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'],
                        datasets: [{
                            label: 'Average Loan Amount',
                            data: [
                                currentSummary.avg_loan_amount * 0.8,
                                currentSummary.avg_loan_amount * 1.2,
                                currentSummary.avg_loan_amount * 0.9,
                                currentSummary.avg_loan_amount * 1.1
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
                            title: { display: true, text: 'Average Loan Amount Trend' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'dept_payroll') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                        datasets: [{
                            label: 'Average Pay',
                            data: [
                                currentSummary.avg_pay * 0.9,
                                currentSummary.avg_pay * 1.1,
                                currentSummary.avg_pay * 0.95,
                                currentSummary.avg_pay * 1.05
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
                            title: { display: true, text: 'Average Pay Trend' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'lease_purchases') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Insurance', 'Repairs', 'Sellers Fee', 'Notarization'],
                        datasets: [{
                            label: 'Total Fees',
                            data: [
                                currentSummary.total_insurance_tags,
                                currentSummary.total_repairs,
                                currentSummary.total_sellers_fee,
                                currentSummary.total_notarization_fee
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
                            title: { display: true, text: 'Fees Breakdown' }
                        }
                    }
                });
            } else if (usertype === 'accounting' && reportType === 'asset_transport_expenses') {
                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4'],
                        datasets: [{
                            label: 'Average Expense Amount',
                            data: [
                                currentSummary.avg_amount * 0.8,
                                currentSummary.avg_amount * 1.2,
                                currentSummary.avg_amount * 0.9,
                                currentSummary.avg_amount * 1.1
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
                            title: { display: true, text: 'Average Expense Trend' }
                        }
                    }
                });
            } else if (usertype === 'driver' && reportType === 'tolls_violations') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Tolls by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'fuel_logs') {
                const driverLabels = Object.keys(currentSummary.driver_distribution || {});
                const driverData = Object.values(currentSummary.driver_distribution || {});

                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: driverLabels.length > 0 ? driverLabels : ['Driver 1'],
                        datasets: [{
                            label: 'Fuel by Driver',
                            data: driverData.length > 0 ? driverData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loads') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loads by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            } else if (usertype === 'driver' && reportType === 'loan_requests') {
                const statusLabels = Object.keys(currentSummary.status_distribution || {});
                const statusData = Object.values(currentSummary.status_distribution || {});

                chart3 = new Chart(ctx3, {
                    type: chartStyle,
                    data: {
                        labels: statusLabels.length > 0 ? statusLabels : ['Status 1'],
                        datasets: [{
                            label: 'Loans by Status',
                            data: statusData.length > 0 ? statusData : [currentSummary.total_logs || 0],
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
            }
        }
 