'use strict';

(function () {
    var currentPage = 1;
    var perPage = 25;
    var recentSearchItems = [];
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

    function getStatusClass(status) {
        if (!status) return 'open';
        var s = status.toLowerCase();
        if (s === 'active') return 'open';
        if (s === 'follow-up needed') return 'followup';
        if (s === 'pending closure') return 'pending';
        if (s === 'closed') return 'closed';
        if (s === 'no active case') return 'no-active-case';
        return 'open';
    }

    // Search suggestions
    var searchSuggestions = document.getElementById('search-suggestions');
    var searchInput = document.getElementById('global-search-input');
    var suggestionTimer;

    function fetchSuggestions(query) {
        if (!query || query.length < 2) {
            if (searchSuggestions) searchSuggestions.style.display = 'none';
            return;
        }

        // Use shared admin student search for suggestions
        fetch('../../admin_side/case_management/operations/search_student.php?q=' + encodeURIComponent(query))
            .then(function(res) { return res.text(); })
            .then(function(text) {
                try {
                    var data = JSON.parse(text);
                    if (data && data.status === 'success' && data.data) {
                        renderSuggestions(data.data);
                    } else {
                        if (searchSuggestions) searchSuggestions.style.display = 'none';
                    }
                } catch (e) {
                    console.error('Invalid JSON response:', text);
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
            var label = item.full_name;
            var sub = 'ID: ' + item.SchoolID;
            if (item.Program) sub += ' | ' + item.Program;

            return (
                '<div class="suggestion-item" data-value="' + escapeHtml(item.SchoolID) + '" data-name="' + escapeHtml(item.full_name) + '">' +
                    '<div class="suggestion-main">' + escapeHtml(label) + '</div>' +
                    '<div class="suggestion-sub">' + escapeHtml(sub) + '</div>' +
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
                }
                searchSuggestions.style.display = 'none';
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var val = this.value;
            clearTimeout(suggestionTimer);
            suggestionTimer = setTimeout(function() {
                fetchSuggestions(val);
            }, 300);
        });
        
        // Close suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (searchSuggestions && searchInput && 
                !searchSuggestions.contains(e.target) && 
                e.target !== searchInput) {
                searchSuggestions.style.display = 'none';
            }
        });
    }

    function performGlobalSearch(page, filterOnly) {
        var searchInput = document.getElementById('global-search-input');
        var caseStatus = document.getElementById('filter-case-status');
        var counselor = document.getElementById('filter-counselor');
        var grade = document.getElementById('filter-grade');
        var resultsBody = document.getElementById('results-data-body');
        var resultCount = document.getElementById('result-count');
        var paginationInfo = document.querySelector('.pagination-info');
        var paginationControls = document.querySelector('.pagination-controls');

        if (!searchInput || !resultsBody || !resultCount || !paginationInfo) {
            return;
        }

        var searchTerm = searchInput.value || '';
        if (!filterOnly && !searchTerm.trim()) {
            alert('Please enter a search term');
            return;
        }

        if (!page || page < 1) {
            page = 1;
        }
        currentPage = page;

        var params = new URLSearchParams();
        params.set('q', searchTerm);
        params.set('page', String(page));
        params.set('per_page', String(perPage));
        if (caseStatus && caseStatus.value) {
            params.set('case_status', caseStatus.value);
        }
        if (counselor && counselor.value) {
            params.set('counselor', counselor.value);
        }
        if (grade && grade.value && grade.value !== 'all') {
            params.set('grade', grade.value);
        }

        resultsBody.innerHTML = '<tr><td colspan="8">Searching...</td></tr>';
        resultCount.textContent = 'Searching...';
        paginationInfo.textContent = '';
        if (paginationControls) {
            paginationControls.innerHTML = '';
        }

        fetch('operators/search.php?' + params.toString())
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    resultsBody.innerHTML = '<tr><td colspan="8">' +
                        escapeHtml((data && data.message) || 'Search failed.') +
                        '</td></tr>';
                    resultCount.textContent = '0 matches';
                    paginationInfo.textContent = 'Showing 0 of 0 results';
                    return;
                }

                var results = data.results || [];
                if (results.length === 0) {
                    resultsBody.innerHTML = '' +
                        '<tr class="no-results-row">' +
                        '  <td colspan="8">' +
                        '    <div class="empty-state">' +
                        '      <i class="fas fa-search"></i>' +
                        '      <h4>No results found</h4>' +
                        '      <p>Try different search terms or filters</p>' +
                        '    </div>' +
                        '  </td>' +
                        '</tr>';
                    resultCount.textContent = '0 matches';
                    paginationInfo.textContent = 'Showing 0 of 0 results';
                    return;
                }

                resultsBody.innerHTML = results.map(function (r) {
                    var matchType = (r.match_type === 'student') ? 'Student' : 'Case';
                    var matchTagClass = (r.match_type === 'student') ? 'tag-student' : 'tag-case';
                    var caseNumber = r.case_number || '';
                    var studentName = r.student_name || '';
                    var studentId = (typeof r.student_id === 'number') ? String(r.student_id) : (r.student_id || '');
                    var gradeVal = r.grade || '';
                    var primaryIssue = r.primary_issue || '';
                    var statusText = r.status || '';
                    var priorityText = r.priority || '';
                    var counselorName = r.counselor || '';
                    var statusClass = getStatusClass(statusText);
                    var assignedTo = r.assigned_to || 0;
                    var currentUserId = data.current_user_id || 0;
                    var userRole = (data.user_role || '').toLowerCase();

                    // Debug logging
                    if (r.match_type === 'case') {
                        console.log('Case:', caseNumber, 'Assigned to:', assignedTo, 'Current user:', currentUserId, 'Role:', userRole);
                    }

                    var statusHtml = '';
                    if (statusText) {
                        statusHtml = '<span class="status-badge ' + statusClass + '">' +
                            escapeHtml(statusText) +
                            '</span>';
                        if (priorityText) {
                            statusHtml += ' / ' + escapeHtml(priorityText);
                        }
                    } else if (priorityText) {
                        statusHtml = escapeHtml(priorityText);
                    } else {
                        statusHtml = '&mdash;';
                    }

                    var actionHtml = '';
                    // For General Counselors, only show action button if case is assigned to them
                    var canView = true;
                    if (userRole === 'general counselor' && r.match_type === 'case') {
                        canView = (assignedTo === currentUserId);
                        console.log('Permission check - Can view:', canView, '(', assignedTo, '===', currentUserId, ')');
                    }

                    if (canView) {
                        if (r.match_type === 'case' && caseNumber) {
                            actionHtml =
                                '<button class="action-btn small-btn" data-action="view-case" data-case-number="' +
                                encodeURIComponent(caseNumber) + '">' +
                                '<i class="fas fa-eye"></i> View' +
                                '</button>';
                        } else {
                            actionHtml =
                                '<button class="action-btn small-btn" data-action="view-student" data-student-id="' +
                                encodeURIComponent(studentId) + '">' +
                                '<i class="fas fa-eye"></i> View' +
                                '</button>';
                        }
                    } else {
                        actionHtml = '<span style="color: #999; font-size: 0.85em;">Not Assigned</span>';
                    }

                    return '' +
                        '<tr>' +
                        '  <td><span class="match-tag ' + matchTagClass + '">' + matchType + '</span></td>' +
                        '  <td><strong>' + escapeHtml(caseNumber || '\u2014') + '</strong></td>' +
                        '  <td>' + escapeHtml(studentName || '\u2014') + '</td>' +
                        '  <td>' + escapeHtml(gradeVal || '\u2014') + '</td>' +
                        '  <td>' + escapeHtml(primaryIssue || '\u2014') + '</td>' +
                        '  <td>' + statusHtml + '</td>' +
                        '  <td>' + escapeHtml(counselorName || '\u2014') + '</td>' +
                        '  <td class="actions-cell">' + actionHtml + '</td>' +
                        '</tr>';
                }).join('');

                resultsBody.querySelectorAll('button[data-action="view-case"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var num = this.getAttribute('data-case-number');
                        if (num) {
                            window.location.href = '../gencounselor_my_caseload/case_details.php?case=' + num;
                        }
                    });
                });

                resultsBody.querySelectorAll('button[data-action="view-student"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = this.getAttribute('data-student-id');
                        if (id) {
                            window.location.href = 'student_profile.php?stud=' + id;
                        }
                    });
                });

                var meta = data.meta || {};
                var total = (typeof meta.total === 'number') ? meta.total : results.length;
                var pageVal = meta.page || page || 1;
                var perPageVal = meta.per_page || perPage;
                var totalPages = meta.total_pages || (perPageVal ? Math.max(1, Math.ceil(total / perPageVal)) : 1);

                var startIndex = total === 0 ? 0 : ((pageVal - 1) * perPageVal + 1);
                var endIndex = Math.min(pageVal * perPageVal, total);

                resultCount.textContent = total + (total === 1 ? ' match' : ' matches');
                paginationInfo.textContent = 'Showing ' + (total === 0 ? 0 : startIndex) + '–' + (total === 0 ? 0 : endIndex) + ' of ' + total + ' result(s)';

                if (paginationControls) {
                    if (totalPages <= 1) {
                        paginationControls.innerHTML = '';
                    } else {
                        var html = '';
                        var prevDisabled = pageVal <= 1;
                        var nextDisabled = pageVal >= totalPages;

                        html += '<button class="pagination-btn" data-page="' + (prevDisabled ? '' : (pageVal - 1)) + '" ' + (prevDisabled ? 'disabled' : '') + '>&laquo; Prev</button>';
                        html += '<span class="page-number">Page ' + pageVal + ' of ' + totalPages + '</span>';
                        html += '<button class="pagination-btn" data-page="' + (nextDisabled ? '' : (pageVal + 1)) + '" ' + (nextDisabled ? 'disabled' : '') + '>Next &raquo;</button>';

                        paginationControls.innerHTML = html;

                        paginationControls.querySelectorAll('.pagination-btn').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                var pAttr = this.getAttribute('data-page');
                                if (!pAttr) return;
                                var p = parseInt(pAttr, 10);
                                if (!isNaN(p) && p >= 1 && p <= totalPages) {
                                    performGlobalSearch(p);
                                }
                            });
                        });
                    }
                }
            })
            .catch(function (err) {
                console.error('Search error', err);
                resultsBody.innerHTML = '<tr><td colspan="8">An error occurred while performing the search.</td></tr>';
                resultCount.textContent = '0 matches';
                paginationInfo.textContent = 'Showing 0 of 0 results';
            });
    }

    function clearSearch() {
        var searchInput = document.getElementById('global-search-input');
        var caseStatus = document.getElementById('filter-case-status');
        var counselor = document.getElementById('filter-counselor');
        var grade = document.getElementById('filter-grade');
        var resultsBody = document.getElementById('results-data-body');
        var resultCount = document.getElementById('result-count');
        var paginationInfo = document.querySelector('.pagination-info');

        if (!searchInput || !resultsBody || !resultCount || !paginationInfo) {
            return;
        }

        searchInput.value = '';
        if (caseStatus) caseStatus.value = 'active';
        if (counselor) counselor.value = 'all';
        if (grade) grade.value = 'all';

        resultsBody.innerHTML = '' +
            '<tr class="no-results-row">' +
            '  <td colspan="8">' +
            '    <div class="empty-state">' +
            '      <i class="fas fa-search"></i>' +
            '      <h4>No search performed</h4>' +
            "      <p>Enter a search term and click 'Search' to view results</p>" +
            '    </div>' +
            '  </td>' +
            '</tr>';
        resultCount.textContent = '0 matches';
        paginationInfo.textContent = 'Showing 0 of 0 results';
    }

    function performFilterOnly(page) {
        var caseStatus = document.getElementById('filter-case-status');
        var counselor = document.getElementById('filter-counselor');
        var grade = document.getElementById('filter-grade');
        var resultsBody = document.getElementById('results-data-body');
        var resultCount = document.getElementById('result-count');
        var paginationInfo = document.querySelector('.pagination-info');
        var paginationControls = document.querySelector('.pagination-controls');

        if (!resultsBody || !resultCount || !paginationInfo) {
            return;
        }

        // Check if at least one filter is selected (any value other than 'all')
        var hasFilter = (caseStatus && caseStatus.value) ||
                (counselor && counselor.value && counselor.value !== 'all') ||
                (grade && grade.value && grade.value !== 'all');

        if (!hasFilter) {
            alert('Please select at least one filter to apply');
            return;
        }

        if (!page || page < 1) {
            page = 1;
        }
        currentPage = page;

        var params = new URLSearchParams();
        params.set('filter_only', 'true');
        params.set('page', String(page));
        params.set('per_page', String(perPage));
        if (caseStatus && caseStatus.value) {
            params.set('case_status', caseStatus.value);
        }
        if (counselor && counselor.value) {
            params.set('counselor', counselor.value);
        }
        if (grade && grade.value && grade.value !== 'all') {
            params.set('grade', grade.value);
        }

        resultsBody.innerHTML = '<tr><td colspan="8">Filtering...</td></tr>';
        resultCount.textContent = 'Filtering...';
        paginationInfo.textContent = '';
        if (paginationControls) {
            paginationControls.innerHTML = '';
        }

        fetch('operators/search.php?' + params.toString())
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    resultsBody.innerHTML = '<tr><td colspan="8">' +
                        escapeHtml((data && data.message) || 'Filter failed.') +
                        '</td></tr>';
                    resultCount.textContent = '0 matches';
                    paginationInfo.textContent = 'Showing 0 of 0 results';
                    return;
                }

                var results = data.results || [];
                if (results.length === 0) {
                    resultsBody.innerHTML = '' +
                        '<tr class="no-results-row">' +
                        '  <td colspan="8">' +
                        '    <div class="empty-state">' +
                        '      <i class="fas fa-search"></i>' +
                        '      <h4>No results found</h4>' +
                        '      <p>Try different filters</p>' +
                        '    </div>' +
                        '  </td>' +
                        '</tr>';
                    resultCount.textContent = '0 matches';
                    paginationInfo.textContent = 'Showing 0 of 0 results';
                    return;
                }

                resultsBody.innerHTML = results.map(function (r) {
                    var matchType = (r.match_type === 'student') ? 'Student' : 'Case';
                    var matchTagClass = (r.match_type === 'student') ? 'tag-student' : 'tag-case';
                    var caseNumber = r.case_number || '';
                    var caseId = (typeof r.case_id === 'number') ? r.case_id : null;
                    var studentName = r.student_name || '';
                    var studentId = (typeof r.student_id === 'number') ? String(r.student_id) : (r.student_id || '');
                    var gradeVal = r.grade || '';
                    var primaryIssue = r.primary_issue || '';
                    var statusText = r.status || '';
                    var priorityText = r.priority || '';
                    var counselorName = r.counselor || '';
                    var statusClass = getStatusClass(statusText);
                    var assignedTo = r.assigned_to || 0;
                    var currentUserId = data.current_user_id || 0;
                    var userRole = (data.user_role || '').toLowerCase();

                    var statusHtml = '';
                    if (statusText) {
                        statusHtml = '<span class="status-badge ' + statusClass + '">' +
                            escapeHtml(statusText) +
                            '</span>';
                        if (priorityText) {
                            statusHtml += ' / ' + escapeHtml(priorityText);
                        }
                    } else if (priorityText) {
                        statusHtml = escapeHtml(priorityText);
                    } else {
                        statusHtml = '&mdash;';
                    }

                    var actionHtml = '';
                    // For General Counselors, only show action button if case is assigned to them
                    var canView = true;
                    if (userRole === 'general counselor' && r.match_type === 'case') {
                        canView = (assignedTo === currentUserId);
                    }

                    if (canView) {
                        if (r.match_type === 'case' && caseNumber) {
                            actionHtml =
                                '<button class="action-btn small-btn" data-action="view-case" data-case-number="' +
                                encodeURIComponent(caseNumber) + '">' +
                                '<i class="fas fa-eye"></i> View' +
                                '</button>';
                        } else {
                            actionHtml =
                                '<button class="action-btn small-btn" data-action="view-student" data-student-id="' +
                                encodeURIComponent(studentId) + '">' +
                                '<i class="fas fa-eye"></i> View' +
                                '</button>';
                        }
                    } else {
                        actionHtml = '<span style="color: #999; font-size: 0.85em;">Not Assigned</span>';
                    }

                    return '' +
                        '<tr>' +
                        '  <td><span class="match-tag ' + matchTagClass + '">' + matchType + '</span></td>' +
                        '  <td><strong>' + escapeHtml(caseNumber || '\u2014') + '</strong></td>' +
                        '  <td>' + escapeHtml(studentName || '\u2014') + '</td>' +
                        '  <td>' + escapeHtml(gradeVal || '\u2014') + '</td>' +
                        '  <td>' + escapeHtml(primaryIssue || '\u2014') + '</td>' +
                        '  <td>' + statusHtml + '</td>' +
                        '  <td>' + escapeHtml(counselorName || '\u2014') + '</td>' +
                        '  <td class="actions-cell">' + actionHtml + '</td>' +
                        '</tr>';
                }).join('');

                resultsBody.querySelectorAll('button[data-action="view-case"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var num = this.getAttribute('data-case-number');
                        if (num) {
                            window.location.href = '../gencounselor_my_caseload/case_details.php?case=' + num;
                        }
                    });
                });

                resultsBody.querySelectorAll('button[data-action="view-student"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = this.getAttribute('data-student-id');
                        if (id) {
                            window.location.href = 'student_profile.php?stud=' + id;
                        }
                    });
                });

                var meta = data.meta || {};
                var total = (typeof meta.total === 'number') ? meta.total : results.length;
                var pageVal = meta.page || page || 1;
                var perPageVal = meta.per_page || perPage;
                var totalPages = meta.total_pages || (perPageVal ? Math.max(1, Math.ceil(total / perPageVal)) : 1);

                var startIndex = total === 0 ? 0 : ((pageVal - 1) * perPageVal + 1);
                var endIndex = Math.min(pageVal * perPageVal, total);

                resultCount.textContent = total + (total === 1 ? ' match' : ' matches');
                paginationInfo.textContent = 'Showing ' + (total === 0 ? 0 : startIndex) + '–' + (total === 0 ? 0 : endIndex) + ' of ' + total + ' result(s)';

                if (paginationControls) {
                    if (totalPages <= 1) {
                        paginationControls.innerHTML = '';
                    } else {
                        var html = '';
                        var prevDisabled = pageVal <= 1;
                        var nextDisabled = pageVal >= totalPages;

                        html += '<button class="pagination-btn" data-page="' + (prevDisabled ? '' : (pageVal - 1)) + '" ' + (prevDisabled ? 'disabled' : '') + '>&laquo; Prev</button>';
                        html += '<span class="page-number">Page ' + pageVal + ' of ' + totalPages + '</span>';
                        html += '<button class="pagination-btn" data-page="' + (nextDisabled ? '' : (pageVal + 1)) + '" ' + (nextDisabled ? 'disabled' : '') + '>Next &raquo;</button>';

                        paginationControls.innerHTML = html;

                        paginationControls.querySelectorAll('.pagination-btn').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                var pAttr = this.getAttribute('data-page');
                                if (!pAttr) return;
                                var p = parseInt(pAttr, 10);
                                if (!isNaN(p) && p >= 1 && p <= totalPages) {
                                    performFilterOnly(p);
                                }
                            });
                        });
                    }
                }
            })
            .catch(function (err) {
                console.error('Filter error', err);
                resultsBody.innerHTML = '<tr><td colspan="8">An error occurred while applying the filter.</td></tr>';
                resultCount.textContent = '0 matches';
                paginationInfo.textContent = 'Showing 0 of 0 results';
            });
    }

    function openAdvancedSearch() {
        var filters = document.querySelector('.advanced-filters');
        if (!filters) return;

        filters.scrollIntoView({ behavior: 'smooth', block: 'start' });
        filters.classList.add('highlight');

        setTimeout(function () {
            filters.classList.remove('highlight');
        }, 1200);
    }

    function showRecentSearches() {
        var existing = document.getElementById('recent-searches-modal');
        if (existing && existing.parentNode) {
            existing.parentNode.removeChild(existing);
        }

        fetch('operators/recent_searches.php?limit=10')
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    alert((data && data.message) || 'Failed to load recent searches.');
                    return;
                }

                recentSearchItems = data.items || [];

                var modal = document.createElement('div');
                modal.className = 'modal';
                modal.id = 'recent-searches-modal';

                var rowsHtml;
                if (!recentSearchItems.length) {
                    rowsHtml = '<tr><td colspan="7">No recent searches found.</td></tr>';
                } else {
                    rowsHtml = recentSearchItems.map(function (item, index) {
                        var term = escapeHtml(item.term || '');
                        var status = escapeHtml(item.case_status || 'all');
                        var counselor = escapeHtml(item.counselor || 'all');
                        var grade = escapeHtml(item.grade || 'all');
                        var results = (typeof item.results === 'number') ? String(item.results) : '-';
                        var createdAt = escapeHtml(item.created_at || '');

                        return '' +
                            '<tr>' +
                            '  <td>' + term + '</td>' +
                            '  <td>' + status + '</td>' +
                            '  <td>' + counselor + '</td>' +
                            '  <td>' + grade + '</td>' +
                            '  <td>' + results + '</td>' +
                            '  <td>' + createdAt + '</td>' +
                            '  <td>' +
                            '    <button class="action-btn small-btn" data-action="run-search" data-index="' + index + '">' +
                            '      <i class="fas fa-play"></i> Run' +
                            '    </button>' +
                            '  </td>' +
                            '</tr>';
                    }).join('');
                }

                modal.innerHTML = '' +
                    '<div class="modal-content">' +
                    '  <div class="modal-header">' +
                    '    <h3>Recent Searches</h3>' +
                    '    <span class="modal-close" role="button">&times;</span>' +
                    '  </div>' +
                    '  <div class="modal-body">' +
                    '    <table class="data-table">' +
                    '      <thead>' +
                    '        <tr>' +
                    '          <th>Search Term</th>' +
                    '          <th>Case Status</th>' +
                    '          <th>Counselor</th>' +
                    '          <th>Grade</th>' +
                    '          <th>Results</th>' +
                    '          <th>Date</th>' +
                    '          <th>Action</th>' +
                    '        </tr>' +
                    '      </thead>' +
                    '      <tbody>' + rowsHtml + '</tbody>' +
                    '    </table>' +
                    '  </div>' +
                    '</div>';

                document.body.appendChild(modal);

                var closeModal = function () {
                    if (modal && modal.parentNode) {
                        modal.parentNode.removeChild(modal);
                    }
                };

                modal.addEventListener('click', function (e) {
                    if (e.target === modal || (e.target.classList && e.target.classList.contains('modal-close'))) {
                        closeModal();
                    }
                });

                modal.querySelectorAll('button[data-action="run-search"]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var idx = parseInt(this.getAttribute('data-index'), 10);
                        if (isNaN(idx) || !recentSearchItems[idx]) return;

                        var item = recentSearchItems[idx];
                        var searchInput = document.getElementById('global-search-input');
                        var caseStatus = document.getElementById('filter-case-status');
                        var counselor = document.getElementById('filter-counselor');
                        var grade = document.getElementById('filter-grade');

                        if (searchInput) searchInput.value = item.term || '';
                        if (caseStatus && item.case_status) caseStatus.value = item.case_status;
                        if (counselor && item.counselor) counselor.value = item.counselor;
                        if (grade && item.grade) grade.value = item.grade;

                        closeModal();
                        performGlobalSearch(1);
                    });
                });
            })
            .catch(function (err) {
                console.error('Recent searches error', err);
                alert('Failed to load recent searches.');
            });
    }

    function exportResults() {
        var searchInput = document.getElementById('global-search-input');
        var caseStatus = document.getElementById('filter-case-status');
        var counselor = document.getElementById('filter-counselor');
        var grade = document.getElementById('filter-grade');

        if (!searchInput || !searchInput.value.trim()) {
            alert('Please enter a search term before exporting results.');
            return;
        }

        var params = new URLSearchParams();
        params.set('q', searchInput.value || '');
        if (caseStatus && caseStatus.value) {
            params.set('case_status', caseStatus.value);
        }
        if (counselor && counselor.value) {
            params.set('counselor', counselor.value);
        }
        if (grade && grade.value && grade.value !== 'all') {
            params.set('grade', grade.value);
        }

        window.location.href = 'operators/export_results.php?' + params.toString();
    }

    function sortResults() {
        alert('Opening sort options...');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var searchBtn = document.getElementById('search-btn');
        var clearBtn = document.getElementById('clear-search-btn');
        var advBtn = document.getElementById('advanced-search-btn');
        var recentBtn = document.getElementById('recent-searches-btn');
        var exportBtn = document.getElementById('export-results-btn');
        var sortBtn = document.getElementById('sort-results-btn');
        var filterBtn = document.getElementById('filter-btn');
        var searchInput = document.getElementById('global-search-input');

        if (searchBtn) searchBtn.addEventListener('click', performGlobalSearch);
        if (clearBtn) clearBtn.addEventListener('click', clearSearch);
        if (advBtn) advBtn.addEventListener('click', openAdvancedSearch);
        if (recentBtn) recentBtn.addEventListener('click', showRecentSearches);
        if (exportBtn) exportBtn.addEventListener('click', exportResults);
        if (sortBtn) sortBtn.addEventListener('click', sortResults);
        if (filterBtn) filterBtn.addEventListener('click', function () { performFilterOnly(1); });

        if (searchInput) {
            searchInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    performGlobalSearch();
                }
            });
        }

        window.showMisconductsRecordInline = window.showMisconductsRecordInline || function(backLabel){};

        // Add event handler for misconducts record button
        var misconductsBtn = document.getElementById('misconducts-record-btn');
        if (misconductsBtn) {
            misconductsBtn.onclick = function(e) {
                e.preventDefault();
                showMisconductsRecordInline('Back to Search Cases and Students');
            };
        }
    });
})();
