document.addEventListener('DOMContentLoaded', function () {
    var customReportBtn = document.getElementById('custom-report-btn');
    var exportExcelBtn = document.getElementById('export-excel-btn');
    var compareBtn = document.getElementById('compare-periods-btn');
    var printBtn = document.getElementById('print-report-btn');

    // Quick date range buttons
    var dateQuickBtns = document.querySelectorAll('.date-quick-btn');
    dateQuickBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var range = this.dataset.range;
            dateQuickBtns.forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            
            if (range === 'custom') {
                var filterSection = document.getElementById('custom-filter-section');
                if (filterSection) {
                    filterSection.style.display = filterSection.style.display === 'none' ? 'block' : 'none';
                }
            } else {
                applyQuickDateRange(range);
            }
        });
    });

    function applyQuickDateRange(range) {
        var today = new Date();
        var startDate, endDate;
        
        switch(range) {
            case 'today':
                startDate = endDate = today;
                break;
            case 'week':
                startDate = new Date(today.setDate(today.getDate() - today.getDay()));
                endDate = new Date();
                break;
            case 'month':
                startDate = new Date(today.getFullYear(), today.getMonth(), 1);
                endDate = new Date();
                break;
            case 'quarter':
                var quarter = Math.floor(today.getMonth() / 3);
                startDate = new Date(today.getFullYear(), quarter * 3, 1);
                endDate = new Date();
                break;
            case 'year':
                startDate = new Date(today.getFullYear(), 0, 1);
                endDate = new Date();
                break;
        }
        
        if (startDate && endDate) {
            var params = new URLSearchParams(window.location.search);
            params.set('start_date', formatDate(startDate));
            params.set('end_date', formatDate(endDate));
            window.location.search = params.toString();
        }
    }

    function formatDate(date) {
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    window.resetFilters = function() {
        document.getElementById('date-start').value = '';
        document.getElementById('date-end').value = '';
        document.getElementById('filter-counselor').value = 'all';
        if (document.getElementById('filter-priority')) {
            document.getElementById('filter-priority').value = 'all';
        }
        if (document.getElementById('filter-issue')) {
            document.getElementById('filter-issue').value = 'all';
        }
        if (document.getElementById('filter-status')) {
            document.getElementById('filter-status').value = 'all';
        }
    };

    window.applyReportFilters = function applyReportFilters() {
        var startDateEl = document.getElementById('date-start');
        var endDateEl = document.getElementById('date-end');
        var counselorEl = document.getElementById('filter-counselor');
        var issueEl = document.getElementById('filter-issue');

        var params = new URLSearchParams(window.location.search);
        if (startDateEl && startDateEl.value) {
            params.set('start_date', startDateEl.value);
        } else {
            params.delete('start_date');
        }
        if (endDateEl && endDateEl.value) {
            params.set('end_date', endDateEl.value);
        } else {
            params.delete('end_date');
        }
        if (counselorEl && counselorEl.value && counselorEl.value !== 'all') {
            params.set('counselor_id', counselorEl.value);
        } else {
            params.delete('counselor_id');
        }
        // Issue filter is not yet wired to backend; keep it for future use
        if (issueEl && issueEl.value && issueEl.value !== 'all') {
            params.set('issue', issueEl.value);
        } else {
            params.delete('issue');
        }

        window.location.search = params.toString();
    }

    function downloadReport(format, reportName) {
        var startDateEl = document.getElementById('date-start');
        var endDateEl = document.getElementById('date-end');
        var counselorEl = document.getElementById('filter-counselor');

        var params = new URLSearchParams();
        if (startDateEl && startDateEl.value) {
            params.set('start_date', startDateEl.value);
        }
        if (endDateEl && endDateEl.value) {
            params.set('end_date', endDateEl.value);
        }
        if (counselorEl && counselorEl.value && counselorEl.value !== 'all') {
            params.set('counselor_id', counselorEl.value);
        }
        params.set('format', format || 'csv');

        // Currently only Team Caseload Summary exports; other report names fall back to same export
        window.location.href = 'operators/export_team_caseload.php?' + params.toString();
    }

    if (customReportBtn) {
        customReportBtn.addEventListener('click', function () {
            downloadReport('pdf', 'Team Caseload Summary');
        });
    }

    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', function() {
            downloadReport('xlsx', 'Full Intervention Report');
        });
    }

    if (compareBtn) {
        compareBtn.addEventListener('click', function() {
            alert('Period comparison feature coming soon! This will allow you to compare metrics across different time periods.');
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', function() {
            window.print();
        });
    }

    // Small workload chart using admin get_chart_data.php
    (function initWorkloadChart() {
        var canvas = document.getElementById('workloadChart');
        if (!canvas || !window.Chart) return;

        var counselorEl = document.getElementById('filter-counselor');
        var counselorId = 'all';
        if (counselorEl && counselorEl.value && counselorEl.value !== 'all') {
            counselorId = counselorEl.value;
        }

        var startDateEl = document.getElementById('date-start');
        var endDateEl = document.getElementById('date-end');

        var params = new URLSearchParams();
        params.set('chart_type', 'workload');
        params.set('counselor_id', counselorId);

        if (startDateEl && endDateEl && startDateEl.value && endDateEl.value) {
            params.set('start_date', startDateEl.value);
            params.set('end_date', endDateEl.value);
            params.set('time_range', 'custom-range');
        } else {
            params.set('time_range', 'current-year');
        }

        fetch('../../admin_side/reports/operations/get_chart_data.php?' + params.toString())
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success || !data.data) return;
                var chartData = data.data;
                var ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: chartData.type || 'bar',
                    data: {
                        labels: chartData.labels || [],
                        datasets: chartData.datasets || []
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });

                var rangeLabel = document.getElementById('workload-range-label');
                if (rangeLabel && data.date_range && data.date_range.label) {
                    rangeLabel.textContent = data.date_range.label;
                }
            })
            .catch(function () { /* silent failure */ });
    })();

    // Case type distribution chart using admin get_chart_data.php
    (function initCaseTypeChart() {
        var canvas = document.getElementById('caseTypeChart');
        if (!canvas || !window.Chart) return;

        var counselorEl = document.getElementById('filter-counselor');
        var counselorId = 'all';
        if (counselorEl && counselorEl.value && counselorEl.value !== 'all') {
            counselorId = counselorEl.value;
        }

        var startDateEl = document.getElementById('date-start');
        var endDateEl = document.getElementById('date-end');

        var params = new URLSearchParams();
        params.set('chart_type', 'case_distribution');
        params.set('counselor_id', counselorId);

        if (startDateEl && endDateEl && startDateEl.value && endDateEl.value) {
            params.set('start_date', startDateEl.value);
            params.set('end_date', endDateEl.value);
            params.set('time_range', 'custom-range');
        } else {
            params.set('time_range', 'current-year');
        }

        fetch('../../admin_side/reports/operations/get_chart_data.php?' + params.toString())
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.success || !data.data) return;
                var chartData = data.data;
                var ctx = canvas.getContext('2d');
                var labels = chartData.labels || [];
                var datasets = chartData.datasets || [];
                var dataset = datasets[0] || null;

                new Chart(ctx, {
                    type: chartData.type || 'pie',
                    data: {
                        labels: labels,
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });

                var legendContainer = document.getElementById('case-type-legend');
                if (legendContainer && dataset && dataset.data && dataset.data.length) {
                    var values = dataset.data;
                    var colors = dataset.backgroundColor || [];
                    var total = values.reduce(function (sum, v) {
                        return sum + (typeof v === 'number' ? v : 0);
                    }, 0);

                    legendContainer.innerHTML = labels.map(function (label, index) {
                        var value = typeof values[index] === 'number' ? values[index] : 0;
                        var color;
                        if (Array.isArray(colors)) {
                            color = colors[index] || colors[0] || '#1a4a8d';
                        } else {
                            color = colors || '#1a4a8d';
                        }
                        var percent = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                        return "<div class=\"legend-item\">" +
                            "<span class=\"legend-color\" style=\"background-color:" + color + ";\"></span>" +
                            "<span class=\"legend-label\">" + label + "</span>" +
                            "<span class=\"legend-value\">" + percent + "%</span>" +
                            "</div>";
                    }).join("");
                }
            })
            .catch(function () { /* silent failure */ });
    })();

    window.applyReportFilters = applyReportFilters;
    window.downloadReport = downloadReport;

    // Initialize mini trend chart
    var miniTrendCanvas = document.getElementById('miniTrendChart');
    if (miniTrendCanvas) {
        var ctx = miniTrendCanvas.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                datasets: [{
                    data: [65, 59, 80, 81, 76],
                    borderColor: '#4CAF50',
                    backgroundColor: 'rgba(76, 175, 80, 0.1)',
                    borderWidth: 2,
                    tension: 0.4,
                    pointRadius: 0,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                scales: {
                    x: { display: false },
                    y: { display: false }
                }
            }
        });
    }
});
