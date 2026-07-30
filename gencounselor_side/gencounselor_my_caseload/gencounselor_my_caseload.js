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
            tableBody.innerHTML = '<tr><td colspan="8">No cases match the current filters.</td></tr>';
            return;
        }

        tableBody.innerHTML = cases.map(function (c) {
            var caseId = c.case_id;
            var caseNumber = c.case_number || ('C-' + caseId);
            var student = c.student_name || 'Student';
            var grade = c.year_level || 'N/A';
            var issue = c.presenting_issue || c.title || 'Not specified';
            var priority = (c.priority_name || '').toLowerCase();
            var statusName = (c.status_name || '').toLowerCase();
            var updated = c.updated_at || c.case_opened_date || '';
            var elapsed = updated ? formatElapsed(updated) : '';

            var priorityClass = 'priority-low';
            var priorityLabel = 'Low';
            if (priority === 'high') {
                priorityClass = 'priority-high';
                priorityLabel = 'High';
            } else if (priority === 'medium') {
                priorityClass = 'priority-medium';
                priorityLabel = 'Medium';
            }

            var statusClass = 'open';
            var statusLabel = 'Open';
            if (statusName === 'follow-up needed') {
                statusClass = 'followup';
                statusLabel = 'Follow-up Needed';
            } else if (statusName === 'pending closure') {
                statusClass = 'pending';
                statusLabel = 'Pending Closure';
            } else if (statusName === 'closed') {
                statusClass = 'closed';
                statusLabel = 'Closed';
            }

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
                    fetchAndRenderCaseload(p);
                }
            });
        });
    }

    function fetchAndRenderCaseload(page) {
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

        tableBody.innerHTML = '<tr><td colspan="8">Loading caseload...</td></tr>';

        fetch('operators/get_caseload.php?' + params.toString())
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    tableBody.innerHTML = '<tr><td colspan="8">' + escapeHtml((data && data.message) || 'Failed to load cases.') + '</td></tr>';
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
                console.error('Failed to fetch caseload:', err);
                tableBody.innerHTML = '<tr><td colspan="8">An error occurred while loading cases.</td></tr>';
            });
    }

    var debounceTimer;
    function triggerFetch(page) {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            fetchAndRenderCaseload(page || 1);
        }, 300);
    }

    // --- Search Suggestions Logic ---
    var searchSuggestions = document.getElementById('search-suggestions');
    var suggestionTimer;

    function fetchSuggestions(query) {
        if (!query || query.length < 2) {
            if (searchSuggestions) searchSuggestions.style.display = 'none';
            return;
        }

        fetch('operators/search_suggestions.php?q=' + encodeURIComponent(query))
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.success) {
                    renderSuggestions(data.results);
                } else {
                    if (searchSuggestions) searchSuggestions.style.display = 'none';
                }
            })
            .catch(function(err) {
                console.error('Suggestion error:', err);
            });
    }

    function renderSuggestions(results) {
        if (!searchSuggestions) return;
        
        if (!results || results.length === 0) {
            searchSuggestions.innerHTML = '<div class="no-suggestions">No matches found</div>';
            searchSuggestions.style.display = 'block';
            return;
        }

        var html = results.map(function(item) {
            return (
                '<div class="suggestion-item" data-value="' + escapeHtml(item.value) + '">' +
                    '<div class="suggestion-main">' + escapeHtml(item.label) + '</div>' +
                    '<div class="suggestion-sub">' + escapeHtml(item.subtext) + '</div>' +
                '</div>'
            );
        }).join('');

        searchSuggestions.innerHTML = html;
        searchSuggestions.style.display = 'block';

        searchSuggestions.querySelectorAll('.suggestion-item').forEach(function(el) {
            el.addEventListener('click', function() {
                var val = this.getAttribute('data-value');
                if (searchInput) {
                    searchInput.value = val;
                    triggerFetch(1);
                }
                searchSuggestions.style.display = 'none';
            });
        });
    }

    // Close suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (searchSuggestions && searchInput && 
            !searchSuggestions.contains(e.target) && 
            e.target !== searchInput) {
            searchSuggestions.style.display = 'none';
        }
    });

    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                triggerFetch(1);
                if (searchSuggestions) searchSuggestions.style.display = 'none';
            }
        });

        searchInput.addEventListener('input', function () {
            var val = this.value;
            triggerFetch(1);
            
            clearTimeout(suggestionTimer);
            suggestionTimer = setTimeout(function() {
                fetchSuggestions(val);
            }, 300);
        });

        searchInput.addEventListener('focus', function() {
            if (this.value.length >= 2) {
                fetchSuggestions(this.value);
            }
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

    var applyFiltersBtn = document.getElementById('apply-filters-btn');
    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            triggerFetch(1);
        });
    }

    var clearFiltersBtn = document.getElementById('clear-filters-btn');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (searchInput) searchInput.value = '';
            if (filterPriority) filterPriority.value = 'all';
            if (filterStatus) filterStatus.value = 'all';
            triggerFetch(1);
        });
    }

    window.gcViewCase = function (caseNumber) {
        if (!caseNumber) return;
        window.location.href = 'case_details.php?case=' + encodeURIComponent(caseNumber);
    };

    window.gcUpdateCase = function (caseNumber) {
        if (!caseNumber) return;
        window.location.href = 'edit_case.php?case=' + encodeURIComponent(caseNumber);
    };

    var newCaseBtn = document.getElementById('new-case-btn');
    var viewCaseBtn = document.getElementById('view-case-btn');
    var closedCasesBtn = document.getElementById('closed-cases-btn');

    if (newCaseBtn) {
        newCaseBtn.addEventListener('click', function () {
            window.location.href = 'create_case.php';
        });
    }

    if (viewCaseBtn) {
        viewCaseBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var hiddenInput = document.getElementById('selected-case-id');
            var caseId = hiddenInput ? hiddenInput.value : null;
            
            if (caseId) {
                window.gcViewCase(caseId);
            } else {
                alert('Please select a case from the list first.');
            }
        });
    }

    // Row Selection Logic
    if (tableBody) {
        tableBody.addEventListener('click', function(e) {
            // Ignore clicks on buttons/links inside the row
            if (e.target.closest('button') || e.target.closest('a')) return;

            var tr = e.target.closest('tr');
            if (!tr || !tr.dataset.caseId) return;
            
            // Remove selected class from all rows
            var rows = tableBody.querySelectorAll('tr');
            rows.forEach(function(r) { r.classList.remove('selected'); });
            
            // Add selected class to clicked row
            tr.classList.add('selected');
            
            // Update hidden input
            var hiddenInput = document.getElementById('selected-case-id');
            if (hiddenInput) {
                hiddenInput.value = tr.dataset.caseId;
            }
        });
    }

    if (closedCasesBtn) {
        closedCasesBtn.addEventListener('click', function () {
            window.location.href = 'closed_cases.php';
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

    // Confirmation Modal Logic
    const confirmModal = document.getElementById('confirmation-modal');
    const confirmTitle = document.getElementById('confirmation-title');
    const confirmMessage = document.getElementById('confirmation-message');
    const confirmYesBtn = document.getElementById('confirm-yes-btn');
    const confirmCancelBtn = document.getElementById('confirm-cancel-btn');
    const confirmCloseBtn = confirmModal ? confirmModal.querySelector('.modal-close') : null;
    
    let onConfirmAction = null;

    window.showConfirmationModal = function(title, message, onConfirm, isDanger = false) {
        if (!confirmModal) {
            if (window.confirm(message)) {
                if (onConfirm) onConfirm();
            }
            return;
        }
        
        confirmTitle.textContent = title || 'Confirm Action';
        confirmMessage.textContent = message || 'Are you sure?';
        onConfirmAction = onConfirm;
        
        if (confirmYesBtn) {
            confirmYesBtn.className = isDanger ? 'action-btn danger' : 'action-btn primary';
            if (isDanger) {
                confirmYesBtn.style.backgroundColor = '#dc3545';
                confirmYesBtn.style.color = 'white';
            } else {
                confirmYesBtn.style.backgroundColor = '';
                confirmYesBtn.style.color = '';
            }
        }

        confirmModal.style.display = 'flex';
    };

    function closeConfirmationModal() {
        if (confirmModal) confirmModal.style.display = 'none';
        onConfirmAction = null;
    }

    if (confirmModal) {
        if (confirmYesBtn) {
            confirmYesBtn.addEventListener('click', function() {
                if (onConfirmAction) onConfirmAction();
                closeConfirmationModal();
            });
        }
        
        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', closeConfirmationModal);
        }
        
        if (confirmCloseBtn) {
            confirmCloseBtn.addEventListener('click', closeConfirmationModal);
        }
        
        window.addEventListener('click', function(e) {
            if (e.target === confirmModal) {
                closeConfirmationModal();
            }
        });
    }

    fetchAndRenderCaseload(initialPage);
});
