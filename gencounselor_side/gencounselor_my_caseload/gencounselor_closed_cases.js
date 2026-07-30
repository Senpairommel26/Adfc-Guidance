document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('case-search');
    var filterPriority = document.getElementById('filter-priority');
    var filterStatus = document.getElementById('filter-status');
    var tableBody = document.getElementById('case-data-body');
    var paginationInfo = document.querySelector('.pagination-info');
    var paginationControls = document.querySelector('.pagination-controls');
    var sectionBadge = document.querySelector('.section-badge');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, function (ch) {
            return ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[ch];
        });
    }

    function formatElapsed(dateString) {
        var d = new Date(dateString);
        if (isNaN(d.getTime())) {
            return dateString || '';
        }
        var now = new Date();
        var diffMs = now - d;
        var diffMins = Math.floor(diffMs / 60000);
        if (diffMins < 1) return 'just now';

        var units = [
            { label: 'year', value: 60 * 24 * 365 },
            { label: 'month', value: 60 * 24 * 30 },
            { label: 'day', value: 60 * 24 },
            { label: 'hour', value: 60 },
            { label: 'minute', value: 1 }
        ];

        for (var i = 0; i < units.length; i++) {
            var unitMins = units[i].value;
            if (diffMins >= unitMins) {
                var val = Math.floor(diffMins / unitMins);
                return val + ' ' + units[i].label + (val > 1 ? 's' : '') + ' ago';
            }
        }

        return 'just now';
    }

    function renderCaseTable(cases) {
        if (!tableBody) return;

        if (!cases || cases.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="8">No closed cases match the current filters.</td></tr>';
            return;
        }

        tableBody.innerHTML = cases.map(function (c) {
            var caseId = c.case_id;
            var caseNumber = c.case_number || ('C-' + caseId);
            var student = c.student_name || 'Student';
            var grade = c.year_level || 'N/A';
            var issue = c.presenting_issue || c.title || 'Not specified';
            var priority = (c.priority_name || '').toLowerCase();
            var closedAt = c.case_closed_date || c.updated_at || '';
            var elapsed = closedAt ? formatElapsed(closedAt) : '';

            var priorityClass = 'priority-low';
            var priorityLabel = 'Low';
            if (priority === 'high') {
                priorityClass = 'priority-high';
                priorityLabel = 'High';
            } else if (priority === 'medium') {
                priorityClass = 'priority-medium';
                priorityLabel = 'Medium';
            }

            var rawStatus = c.status_name || 'Closed';
            var statusClass = 'closed';
            var statusLabel = rawStatus;

            var safeCaseNumber = encodeURIComponent(caseNumber);

            return (
                '<tr data-case-id="' + escapeHtml(caseNumber) + '">' +
                    '<td><strong>' + escapeHtml(caseNumber) + '</strong></td>' +
                    '<td><strong>' + escapeHtml(student) + '</strong></td>' +
                    '<td>' + escapeHtml(grade) + '</td>' +
                    '<td>' + escapeHtml(issue) + '</td>' +
                    '<td class="' + priorityClass + '"><i class="fas fa-circle"></i> ' + priorityLabel + '</td>' +
                    '<td>' + escapeHtml(elapsed) + '</td>' +
                    '<td><span class="status-badge ' + statusClass + '">' + statusLabel + '</span></td>' +
                    '<td class="actions-cell">' +
                        '<button class="action-btn secondary-btn small-btn" data-action="view" data-case-number="' + safeCaseNumber + '"><i class="fas fa-eye"></i> View</button>' +
                    '</td>' +
                '</tr>'
            );
        }).join('');

        tableBody.querySelectorAll('button[data-action="view"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var num = decodeURIComponent(this.getAttribute('data-case-number'));
                window.gcViewCase(num);
            });
        });
    }

    function renderPagination(pagination) {
        if (!paginationControls || !paginationInfo) return;

        var currentPage = pagination.currentPage || 1;
        var totalPages = pagination.totalPages || 1;
        var totalCases = typeof pagination.totalCases === 'number' ? pagination.totalCases : 0;

        paginationInfo.textContent = 'Showing page ' + currentPage + ' of ' + totalPages + ' (' + totalCases + ' case(s))';

        if (totalPages <= 1) {
            paginationControls.innerHTML = '';
            return;
        }

        var html = '';

        if (currentPage > 1) {
            html += '<button class="pagination-btn" data-page="' + (currentPage - 1) + '">&laquo; Prev</button>';
        }

        for (var i = 1; i <= totalPages; i++) {
            html += '<button class="pagination-btn' + (i === currentPage ? ' active' : '') + '" data-page="' + i + '">' + i + '</button>';
        }

        if (currentPage < totalPages) {
            html += '<button class="pagination-btn" data-page="' + (currentPage + 1) + '">Next &raquo;</button>';
        }

        paginationControls.innerHTML = html;

        paginationControls.querySelectorAll('.pagination-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var p = parseInt(this.getAttribute('data-page'), 10);
                if (!isNaN(p)) {
                    fetchAndRenderClosedCaseload(p);
                }
            });
        });
    }

    function fetchAndRenderClosedCaseload(page) {
        if (!tableBody) return;
        if (!page || page < 1) page = 1;

        var params = new URLSearchParams();
        params.set('page', String(page));

        if (searchInput && searchInput.value) {
            params.set('search', searchInput.value);
        }
        if (filterPriority && filterPriority.value && filterPriority.value !== 'all') {
            params.set('priority', filterPriority.value);
        }
        if (filterStatus && filterStatus.value && filterStatus.value !== 'all') {
            params.set('status', filterStatus.value);
        }

        tableBody.innerHTML = '<tr><td colspan="8">Loading closed cases...</td></tr>';

        fetch('operators/get_closed_caseload.php?' + params.toString())
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    tableBody.innerHTML = '<tr><td colspan="8">' + escapeHtml((data && data.message) || 'Failed to load closed cases.') + '</td></tr>';
                    return;
                }

                var cases = data.cases || [];
                renderCaseTable(cases);

                var pagination = data.pagination || {};
                renderPagination(pagination);

                if (sectionBadge) {
                    var total = (pagination && typeof pagination.totalCases === 'number') ? pagination.totalCases : cases.length;
                    sectionBadge.textContent = total + ' cases';
                }
            })
            .catch(function (err) {
                console.error('Failed to fetch closed caseload:', err);
                tableBody.innerHTML = '<tr><td colspan="8">An error occurred while loading closed cases.</td></tr>';
            });
    }

    var debounceTimer;
    function triggerFetch(page) {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            fetchAndRenderClosedCaseload(page || 1);
        }, 300);
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            triggerFetch(1);
        });
    }
    if (filterPriority) {
        filterPriority.addEventListener('change', function () {
            triggerFetch(1);
        });
    }
    if (filterStatus) {
        filterStatus.addEventListener('change', function () {
            triggerFetch(1);
        });
    }

    window.gcViewCase = function (caseNumber) {
        if (!caseNumber) return;
        window.location.href = 'case_details.php?case=' + encodeURIComponent(caseNumber);
    };

    // Reopen Case Modal
    var reopenModal = document.getElementById('reopen-case-modal');
    var reopenForm = document.getElementById('reopen-case-form');
    var submitReopenBtn = document.getElementById('submit-reopen');
    var reopenMessage = document.getElementById('reopen-message');

    // Handle reopen case button clicks (use event delegation since buttons are dynamically loaded)
    document.addEventListener('click', function(e) {
        if (e.target.closest('.reopen-case-btn')) {
            var btn = e.target.closest('.reopen-case-btn');
            var caseId = btn.getAttribute('data-case-id');
            var caseNumber = btn.getAttribute('data-case-number');
            
            if (reopenForm) {
                document.getElementById('reopen-case-id').value = caseId;
            }
            if (reopenModal) {
                reopenModal.style.display = 'flex';
            }
            if (reopenMessage) reopenMessage.innerHTML = '';
            if (reopenForm) reopenForm.reset();
            document.getElementById('reopen-case-id').value = caseId;
        }
    });

    // Close modal handlers
    if (reopenModal) {
        document.querySelectorAll('#reopen-case-modal .close-modal').forEach(function(btn) {
            btn.addEventListener('click', function() {
                reopenModal.style.display = 'none';
                if (reopenForm) reopenForm.reset();
                if (reopenMessage) reopenMessage.innerHTML = '';
            });
        });

        // Close on outside click
        reopenModal.addEventListener('click', function(e) {
            if (e.target === reopenModal) {
                reopenModal.style.display = 'none';
                if (reopenForm) reopenForm.reset();
                if (reopenMessage) reopenMessage.innerHTML = '';
            }
        });
    }

    // Handle reopen case form submission
    if (submitReopenBtn) {
        submitReopenBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            var caseId = document.getElementById('reopen-case-id').value;
            var reopenReason = document.getElementById('reopen-reason').value;
            
            if (!caseId) {
                if (reopenMessage) {
                    reopenMessage.innerHTML = '<span style="color:red;">Invalid case ID.</span>';
                }
                return;
            }

            // Show loading state
            var btnText = this.querySelector('.btn-text');
            var btnSpinner = this.querySelector('.btn-spinner');
            if (btnText) btnText.style.display = 'none';
            if (btnSpinner) btnSpinner.style.display = 'inline-block';
            this.disabled = true;

            var formData = new FormData();
            formData.append('case_id', caseId);
            formData.append('reopen_reason', reopenReason);

            fetch('operators/reopen_case.php', {
                method: 'POST',
                body: formData
            })
            .then(function(response) { return response.json(); })
            .then(function(result) {
                if (result.success) {
                    if (reopenMessage) {
                        reopenMessage.innerHTML = '<span style="color:green;">' + result.message + '</span>';
                    }
                    
                    // Redirect to active cases after short delay
                    setTimeout(function() {
                        window.location.href = 'index.php';
                    }, 1000);
                } else {
                    if (reopenMessage) {
                        reopenMessage.innerHTML = '<span style="color:red;">' + (result.message || 'Failed to reopen case.') + '</span>';
                    }
                    
                    // Reset button state
                    if (btnText) btnText.style.display = 'inline-block';
                    if (btnSpinner) btnSpinner.style.display = 'none';
                    submitReopenBtn.disabled = false;
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                if (reopenMessage) {
                    reopenMessage.innerHTML = '<span style="color:red;">An error occurred. Please try again.</span>';
                }
                
                // Reset button state
                if (btnText) btnText.style.display = 'inline-block';
                if (btnSpinner) btnSpinner.style.display = 'none';
                submitReopenBtn.disabled = false;
            });
        });
    }

    var initialPage = 1;
    var pageNumberSpan = document.querySelector('.page-number');
    if (pageNumberSpan) {
        var parts = pageNumberSpan.textContent.split('/');
        if (parts.length === 2) {
            var p = parseInt(parts[0], 10);
            if (!isNaN(p) && p > 0) {
                initialPage = p;
            }
        }
    }

    fetchAndRenderClosedCaseload(initialPage);
});
