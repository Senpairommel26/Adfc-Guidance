document.addEventListener('DOMContentLoaded', function() {
    const generateReportBtn = document.getElementById('generate-report-btn');
    const exportBtn = document.getElementById('export-btn');

    const resetFiltersBtn = document.getElementById('reset-filters');
    const timeRangeSelect = document.getElementById('time-range');

    const counselorFilterSelect = document.getElementById('counselor-filter');
    const statusFilterSelect = document.getElementById('case-status-filter');
    const exportWorkloadBtn = document.getElementById('export-workload');
    const exportDistributionBtn = document.getElementById('export-distribution');
    const exportTrendsBtn = document.getElementById('export-trends');
    const studentDemoFilterBtn = document.getElementById('student-demo-filter');

    const exportModal = document.getElementById('export-modal');
    const cancelExportBtn = document.getElementById('cancel-export');
    const confirmExportBtn = document.getElementById('confirm-export');
    const closeModalBtns = document.querySelectorAll('.close-modal');

    loadDefaultReports();

    if (generateReportBtn) generateReportBtn.addEventListener('click', generateReport);
    if (exportBtn) exportBtn.addEventListener('click', showExportModal);
    if (resetFiltersBtn) resetFiltersBtn.addEventListener('click', resetFilters);
    if (cancelExportBtn) cancelExportBtn.addEventListener('click', () => hideModal(exportModal));
    if (confirmExportBtn) confirmExportBtn.addEventListener('click', exportReport);

    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            hideModal(this.closest('.modal-overlay'));
        });
    });

    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            hideModal(event.target);
        }
    });

    if (exportWorkloadBtn) {
        exportWorkloadBtn.addEventListener('click', function() {
            showExportModal();
        });
    }

    function scrollToFilters() {
        const filterPanel = document.querySelector('.filter-panel');
        if (filterPanel) {
            filterPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    if (exportDistributionBtn) {
        exportDistributionBtn.addEventListener('click', function() {
            scrollToFilters();
        });
    }

    if (exportTrendsBtn) {
        exportTrendsBtn.addEventListener('click', function() {
            scrollToFilters();
        });
    }

    if (studentDemoFilterBtn) {
        studentDemoFilterBtn.addEventListener('click', function() {
            scrollToFilters();
        });
    }

    async function loadDefaultReports() {
        try {
            await loadCounselorWorkload();
            await loadCaseTypeDistribution();
            await loadPerformanceMetrics();
            await loadMonthlyTrends();
            await loadStudentDemographics();

        } catch (error) {
            console.error('Error loading default reports:', error);
            showNotification('Error loading reports', 'error');
        }
    }

    async function generateReport() {
        const filters = getCurrentFilters();

        try {
            showLoadingState(true);

            await Promise.all([
                loadCounselorWorkload(filters),
                loadCaseTypeDistribution(filters),
                loadPerformanceMetrics(filters),
                loadMonthlyTrends(filters),
                loadStudentDemographics(filters)
            ]);

            showNotification('Report generated successfully!', 'success');
        } catch (error) {
            console.error('Error generating report:', error);
            showNotification('Error generating report: ' + error.message, 'error');
        } finally {
            showLoadingState(false);
        }
    }

    async function loadCounselorWorkload(filters = null) {
        try {
            const params = new URLSearchParams({
                report_type: 'counselor-workload',
                time_range: filters?.time_range || 'current-year',
                counselor_filter: filters?.counselor_filter || 'all',
                status_filter: filters?.status_filter || 'all'
            });

            const response = await fetch('operations/get_statistics.php?' + params.toString());
            const data = await response.json();

            if (data.success) {
                updateCounselorWorkloadChart(data.data);
                setPeriodLabel('workload-period', data.date_range, data.filters?.time_range || (filters?.time_range || 'current-year'));
            } else {
                showChartError('counselor-workload-chart', data.message || 'Failed to load workload');
            }
        } catch (error) {
            console.error('Error loading counselor workload:', error);
            showChartError('counselor-workload-chart', 'Error loading workload');
        }
    }

    async function loadCaseTypeDistribution(filters = null) {
        try {
            const params = new URLSearchParams({
                report_type: 'case-type',
                time_range: filters?.time_range || 'current-year',
                counselor_filter: filters?.counselor_filter || 'all',
                status_filter: filters?.status_filter || 'all'
            });

            const response = await fetch('operations/get_statistics.php?' + params.toString());

            const data = await response.json();

            if (data.success) {
                updateCaseTypeDistributionChart(data.data);
                setPeriodLabel('distribution-period', data.date_range, data.filters?.time_range || (filters?.time_range || 'current-year'));
            } else {
                showChartError('case-type-chart', 'No data for selected filters');
                const legendContainer = document.getElementById('case-type-legend');
                if (legendContainer) legendContainer.innerHTML = '';
            }
        } catch (error) {
            console.error('Error loading case type distribution:', error);
            showChartError('case-type-chart', 'Error loading case distribution');
        }
    }

    async function loadPerformanceMetrics(filters = null) {
        try {
            const params = new URLSearchParams({
                report_type: 'outcome-metrics',
                time_range: filters?.time_range || 'current-year',
                counselor_filter: filters?.counselor_filter || 'all',
                status_filter: filters?.status_filter || 'all'
            });

            const response = await fetch('operations/get_statistics.php?' + params.toString());

            const data = await response.json();

            if (data.success) {
                updatePerformanceMetrics(data.data);
            } else {
                // No metrics container on this page, safe to ignore
            }
        } catch (error) {
            console.error('Error loading performance metrics:', error);
        }
    }

    async function loadMonthlyTrends(filters = null) {
        try {
            const params = new URLSearchParams({
                report_type: 'appointment-trends',
                time_range: filters?.time_range || 'current-year'
            });

            const response = await fetch('operations/get_statistics.php?' + params.toString());

            const data = await response.json();

            if (data.success) {
                updateMonthlyTrendsChart(data.data);
                const trendsLabel = document.getElementById('trends-period');
                if (trendsLabel) trendsLabel.textContent = String(new Date().getFullYear());
            } else {
                showChartError('monthly-trends-chart', 'No monthly data found');
            }
        } catch (error) {
            console.error('Error loading monthly trends:', error);
            showChartError('monthly-trends-chart', 'Error loading monthly trends');
        }
    }

    async function loadStudentDemographics(filters = null) {
        try {
            const params = new URLSearchParams({
                report_type: 'student-demographics',
                time_range: filters?.time_range || 'current-year',
                counselor_filter: filters?.counselor_filter || 'all',
                status_filter: filters?.status_filter || 'all'
            });

            const response = await fetch('operations/get_statistics.php?' + params.toString());
            const data = await response.json();

            if (data.success) {
                updateStudentDemographicsChart(data.data);
                setPeriodLabel('student-demo-period', data.date_range, data.filters?.time_range || (filters?.time_range || 'current-year'));
            } else {
                showChartError('student-demographics-chart', 'No demographics data for selected filters');
                const legendContainer = document.getElementById('student-demographics-legend');
                if (legendContainer) legendContainer.innerHTML = '';
            }
        } catch (error) {
            console.error('Error loading student demographics:', error);
            showChartError('student-demographics-chart', 'Error loading demographics');
        }
    }

    function formatShort(d) {
        return d instanceof Date && !isNaN(d) ? d.toLocaleString(undefined, { month: 'short', year: 'numeric' }) : String(d);
    }

    function setPeriodLabel(elementId, dateRange, timeRange) {
        const el = document.getElementById(elementId);
        if (!el || !dateRange) return;

        const label = formatRangeLabel(dateRange, timeRange);
        if (label) el.textContent = label;
    }

    function formatRangeLabel(dateRange, timeRange) {
        try {
            const start = new Date(dateRange.start);
            const end = new Date(dateRange.end);

            if (timeRange === 'current-year' || timeRange === 'last-year') {
                return `${start.getFullYear()}-${end.getFullYear()}`;
            }
            if (timeRange === 'current-month') {
                return start.toLocaleString(undefined, { month: 'short', year: 'numeric' });
            }
            if (timeRange === 'current-quarter' || timeRange === 'last-6months') {
                return `${formatShort(start)} - ${formatShort(end)}`;
            }
            return `${dateRange.start} - ${dateRange.end}`;
        } catch (e) {
            return `${dateRange.start} - ${dateRange.end}`;
        }
    }

    function showChartError(containerId, message) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = `<div class="empty-state">${message}</div>`;
        el.style.background = 'none';
    }

    function updateCounselorWorkloadChart(data) {
        const chartContainer = document.getElementById('counselor-workload-chart');

        if (!data.counselors || data.counselors.length === 0) {
            showChartError('counselor-workload-chart', 'No data available for selected filters');
            chartContainer.innerHTML = '<div class="empty-state">No data available for selected filters</div>';
            return;
        }

        let chartHTML = '';

        data.counselors.forEach(counselor => {
            const maxCases = Math.max(...data.counselors.map(c => c.total));

            chartHTML += `
                <div class="bar-container">
                    <div class="bar-label">${counselor.name}</div>
                    <div class="bars">
                        ${Object.entries(counselor.cases).map(([type, count]) => {
                            const percentage = maxCases > 0 ? (count / maxCases) * 100 : 0;
                            const typeClass = getTypeClass(type);
                            return `
                                <div class="bar ${typeClass}" style="--value: ${percentage}%;">
                                </div>
                            `;
                        }).join('')}
                    </div>
                    <div class="bar-total">${counselor.total} cases</div>
                </div>
            `;
        });

        chartContainer.innerHTML = chartHTML;
    }

    function updateCaseTypeDistributionChart(data) {
        const chartContainer = document.getElementById('case-type-chart');
        const legendContainer = document.getElementById('case-type-legend');

        if (!data.distribution || data.distribution.length === 0) {
            chartContainer.innerHTML = '<div class="empty-state">No data available for selected filters</div>';
            legendContainer.innerHTML = '';
            chartContainer.style.background = 'none';
            return;
        }

        legendContainer.innerHTML = data.distribution.map(item => `
            <div class="legend-item">
                <span class="legend-color ${getTypeClass(item.type)}"></span>
                <span>${item.type}</span>
                <span class="legend-value">${item.percentage}%</span>
            </div>
        `).join('');

        let currentPercentage = 0;
        const gradientStops = data.distribution.map(item => {
            const start = currentPercentage;
            const end = currentPercentage + parseFloat(item.percentage);
            currentPercentage = end;

            return `${getTypeColor(item.type)} ${start}% ${end}%`;
        }).join(', ');

        chartContainer.style.background = `conic-gradient(${gradientStops})`;
    }

    function updatePerformanceMetrics(data) {
        const metricsContainer = document.getElementById('performance-metrics');
        if (!metricsContainer) return;

        const metrics = [
            {
                icon: 'fas fa-check-circle',
                number: data.closure_rate + '%',
                label: 'Case Closure Rate',
                trend: '+3% from last year',
                trendClass: 'positive'
            },
            {
                icon: 'fas fa-clock',
                number: data.avg_resolution_time + ' days',
                label: 'Avg. Resolution Time',
                trend: '-2 days improvement',
                trendClass: 'positive'
            },
            {
                icon: 'fas fa-user-plus',
                number: data.total_referrals,
                label: 'Total New Referrals',
                trend: '+12% growth',
                trendClass: 'positive'
            },
            {
                icon: 'fas fa-star',
                number: data.satisfaction_rating + '/5',
                label: 'Student Satisfaction',
                trend: 'Based on ' + data.survey_count + ' surveys',
                trendClass: ''
            }
        ];

        metricsContainer.innerHTML = metrics.map(metric => `
            <div class="metric-item">
                <div class="metric-icon">
                    <i class="${metric.icon}"></i>
                </div>
                <div class="metric-info">
                    <span class="metric-number">${metric.number}</span>
                    <p class="metric-label">${metric.label}</p>
                    <span class="metric-trend ${metric.trendClass}">${metric.trend}</span>
                </div>
            </div>
        `).join('');
    }

    function updateMonthlyTrendsChart(data) {
        const chartContainer = document.getElementById('monthly-trends-chart');
        const legendContainer = document.getElementById('trends-legend');

        if (!data.trends || Object.keys(data.trends).length === 0) {
            chartContainer.innerHTML = '<div class="empty-state">No data available for selected filters</div>';
            legendContainer.innerHTML = '';
            return;
        }

        // Update legend
        legendContainer.innerHTML = Object.keys(data.trends).map(type => `
            <div class="legend-item">
                <span class="line-color ${getTypeClass(type)}"></span>
                <span>${type}</span>
            </div>
        `).join('');

        // Create line chart visualization
        const maxValue = Math.max(...Object.values(data.trends).flat());

        chartContainer.innerHTML = `
            <div class="chart-lines">
                ${Object.entries(data.trends).map(([type, values]) => {
                    const points = values.map(value =>
                        maxValue > 0 ? (value / maxValue) * 100 : 0
                    ).join(', ');
                    return `<div class="line ${getTypeClass(type)}" style="--points: ${points};"></div>`;
                }).join('')}
            </div>
            <div class="chart-labels">
                ${data.months.map(month => `<span>${month}</span>`).join('')}
            </div>
        `;
    }

    function updateStudentDemographicsChart(data) {
        const chartContainer = document.getElementById('student-demographics-chart');
        const legendContainer = document.getElementById('student-demographics-legend');

        if (!data.distribution || data.distribution.length === 0) {
            chartContainer.innerHTML = '<div class="empty-state">No data available for selected filters</div>';
            legendContainer.innerHTML = '';
            return;
        }

        // Update legend
        legendContainer.innerHTML = data.distribution.map(item => `
            <div class="legend-item">
                <span class="legend-color" style="background-color: ${getGenderColor(item.gender)}"></span>
                <span>${item.gender}</span>
                <span class="legend-value">${item.percentage}%</span>
            </div>
        `).join('');

        // Create pie chart gradient
        let currentPercentage = 0;
        const gradientStops = data.distribution.map(item => {
            const start = currentPercentage;
            const end = currentPercentage + parseFloat(item.percentage);
            currentPercentage = end;

            return `${getGenderColor(item.gender)} ${start}% ${end}%`;
        }).join(', ');

        chartContainer.style.background = `conic-gradient(${gradientStops})`;
    }

    // Export Functions
    function showExportModal() {
        showModal(exportModal);
    }

    async function exportReport() {
        const exportFormat = document.getElementById('export-format').value;
        const exportRange = document.getElementById('export-range').value;
        const includeCharts = document.getElementById('include-charts').checked;
        const includeRaw = document.getElementById('include-raw').checked;

        try {
            const formData = new FormData();
            formData.append('export_format', exportFormat);
            formData.append('export_range', exportRange);
            formData.append('include_charts', includeCharts);
            formData.append('include_raw', includeRaw);

            const response = await fetch('operations/export_report.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Report exported successfully!', 'success');
                hideModal(exportModal);

                // In a real implementation, this would trigger the download
                if (data.download_url && data.download_url !== '#') {
                    window.open(data.download_url, '_blank');
                }
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error exporting report:', error);
            showNotification('Error exporting report: ' + error.message, 'error');
        }
    }

    // Utility Functions
    function getCurrentFilters() {
        return {
            time_range: (timeRangeSelect && timeRangeSelect.value) || 'current-year',
            counselor_filter: (counselorFilterSelect && counselorFilterSelect.value) || 'all',
            status_filter: (statusFilterSelect && statusFilterSelect.value) || 'all'
        };
    }

    function resetFilters() {
        timeRangeSelect.value = 'current-year';
        counselorFilterSelect.value = 'all';
        statusFilterSelect.value = 'all';

        loadDefaultReports();
        showNotification('Filters reset to default', 'info');
    }

    function getTypeClass(typeName) {
        const typeMap = {
            'Academic': 'academic',
            'Behavioral': 'behavioral',
            'Personal/Social': 'personal',
            'Career Guidance': 'academic',
            'Crisis Intervention': 'behavioral',
            'Other': 'personal'
        };

        return typeMap[typeName] || 'academic';
    }

    function getTypeColor(typeName) {
        const colorMap = {
            'academic': 'var(--primary-blue)',
            'behavioral': 'var(--warning)',
            'personal': 'var(--success)'
        };

        return colorMap[getTypeClass(typeName)] || 'var(--primary-blue)';
    }

    function getGenderColor(genderLabel) {
        const normalized = (genderLabel || '').toString().toLowerCase();
        if (normalized.startsWith('m')) {
            return 'var(--primary-blue)';
        }
        if (normalized.startsWith('f')) {
            return 'var(--accent-pink, #e53e3e)';
        }
        return '#6b7280';
    }

    function showLoadingState(show) {
        const buttons = [generateReportBtn, exportBtn].filter(Boolean);
        buttons.forEach(btn => {
            if (show) {
                btn.classList.add('loading');
                btn.disabled = true;
            } else {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        });
    }

    function showModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function hideModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    function showNotification(message, type = 'success') {
        // Create notification element if it doesn't exist
        let notification = document.getElementById('success-notification');
        if (!notification) {
            notification = document.createElement('div');
            notification.id = 'success-notification';
            notification.className = 'notification';
            notification.innerHTML = `
                <div class="notification-content">
                    <i class="fas fa-check-circle"></i>
                    <div class="notification-text">
                        <h4></h4>
                        <p></p>
                    </div>
                    <button class="notification-close">&times;</button>
                </div>
            `;
            document.body.appendChild(notification);
            
            // Add close functionality
            notification.querySelector('.notification-close').addEventListener('click', () => {
                notification.classList.remove('active');
            });
        }
        
        const icon = notification.querySelector('i');
        const title = notification.querySelector('h4');
        const text = notification.querySelector('p');
        
        title.textContent = message;
        text.textContent = type === 'success' ? 'Operation completed successfully' : 'An error occurred';
        
        // Update icon based on type
        icon.className = type === 'success' ? 'fas fa-check-circle' : 
                        type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
        
        notification.className = `notification ${type} active`;
        
        setTimeout(() => {
            notification.classList.remove('active');
        }, 5000);
    }
});