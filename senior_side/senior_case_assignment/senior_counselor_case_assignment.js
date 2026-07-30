document.addEventListener('DOMContentLoaded', function () {
    // DOM elements
    var performanceBtn = document.getElementById('performance-btn');
    var reassignBtn = document.getElementById('reassign-btn');
    var autoAssignBtn = document.getElementById('auto-assign-btn');
    var refreshBtn = document.getElementById('refresh-cases-btn');
    var searchInput = document.getElementById('unassigned-search');
    var clearSearchBtn = document.getElementById('clear-search-btn');
    var sortSelect = document.getElementById('sort-priority');
    var filterPrioritySelect = document.getElementById('filter-priority');
    var selectAllCheckbox = document.getElementById('select-all-cases');
    var tableBody = document.getElementById('unassigned-case-data');

    // Utility function to show notifications
    function showNotification(message, type) {
        type = type || 'info';
        var notification = document.createElement('div');
        notification.className = 'notification notification-' + type;
        notification.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle') + '"></i> ' + message;
        notification.style.cssText = 'position:fixed;top:20px;right:20px;background:' + 
            (type === 'success' ? '#4caf50' : type === 'error' ? '#f44336' : '#2196f3') + 
            ';color:white;padding:15px 20px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);z-index:10000;display:flex;align-items:center;gap:10px;min-width:300px;animation:slideIn 0.3s ease;';
        document.body.appendChild(notification);
        setTimeout(function() {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(function() {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }

    // Scroll to unassigned cases section
    window.scrollToUnassigned = function() {
        var unassignedSection = document.querySelector('.chart-section:last-of-type');
        if (unassignedSection) {
            unassignedSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    // Assign case to counselor
    window.assignCaseToCounselor = function(selectElement, caseId) {
        var counselorId = selectElement.value;
        if (!counselorId || !caseId) {
            return;
        }

        var counselorName = selectElement.options[selectElement.selectedIndex].text;
        if (!confirm('Assign this case to ' + counselorName + '?')) {
            selectElement.value = '';
            return;
        }

        var formData = new FormData();
        formData.append('case_id', caseId);
        formData.append('user_id', counselorId);

        fetch('operators/assign_case.php', {
            method: 'POST',
            body: formData
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success) {
                    showNotification(data.message || 'Case assigned successfully!', 'success');
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Failed to assign case.', 'error');
                    selectElement.value = '';
                }
            })
            .catch(function () {
                showNotification('An error occurred while assigning the case.', 'error');
                selectElement.value = '';
            });
    };

    // Quick assign to least loaded counselor
    window.quickAssignCase = function(caseId) {
        if (!confirm('Quick assign this case to the least loaded counselor?')) {
            return;
        }

        var formData = new FormData();
        formData.append('case_id', caseId);
        formData.append('auto_assign', '1');

        fetch('operators/assign_case.php', {
            method: 'POST',
            body: formData
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success) {
                    showNotification(data.message || 'Case auto-assigned successfully!', 'success');
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                } else {
                    showNotification(data.message || 'Failed to auto-assign case.', 'error');
                }
            })
            .catch(function () {
                showNotification('An error occurred during auto-assignment.', 'error');
            });
    };

    // Filter rows based on search and priority filter
    function filterRows() {
        if (!tableBody || !searchInput) return;
        
        var searchQuery = searchInput.value.toLowerCase().trim();
        var priorityFilter = filterPrioritySelect ? filterPrioritySelect.value : 'all';
        var rows = tableBody.querySelectorAll('tr');
        var visibleCount = 0;

        rows.forEach(function (row) {
            if (row.classList.contains('empty-state')) return;
            
            var text = row.textContent.toLowerCase();
            var priority = row.dataset.priority || '';
            
            var matchesSearch = !searchQuery || text.indexOf(searchQuery) !== -1;
            var matchesPriority = priorityFilter === 'all' || priority === priorityFilter;
            
            if (matchesSearch && matchesPriority) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Show/hide clear button
        if (clearSearchBtn) {
            clearSearchBtn.style.display = searchQuery ? 'block' : 'none';
        }

        // Update count or show no results message
        updateVisibleCount(visibleCount);
    }

    function updateVisibleCount(count) {
        var paginationInfo = document.querySelector('.pagination-info');
        if (paginationInfo) {
            paginationInfo.textContent = 'Showing ' + count + ' case' + (count !== 1 ? 's' : '');
        }
    }

    // Sort rows
    function sortRows() {
        if (!tableBody || !sortSelect) return;
        var mode = sortSelect.value || 'high';
        var rows = Array.prototype.slice.call(tableBody.querySelectorAll('tr'));

        rows.sort(function (a, b) {
            if (a.classList.contains('empty-state')) return 1;
            if (b.classList.contains('empty-state')) return -1;

            if (mode === 'high') {
                // Sort by priority
                var priorityOrder = { 'high': 3, 'medium': 2, 'low': 1 };
                var pa = a.dataset.priority || 'low';
                var pb = b.dataset.priority || 'low';
                return (priorityOrder[pb] || 0) - (priorityOrder[pa] || 0);
            } else if (mode === 'newest' || mode === 'oldest') {
                // Sort by date
                var da = a.querySelector('td[data-sort]');
                var db = b.querySelector('td[data-sort]');
                var va = da ? da.getAttribute('data-sort') || '' : '';
                var vb = db ? db.getAttribute('data-sort') || '' : '';
                return mode === 'newest' ? vb.localeCompare(va) : va.localeCompare(vb);
            }
            return 0;
        });

        rows.forEach(function (row) {
            tableBody.appendChild(row);
        });
    }

    // Select all checkboxes
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            var checkboxes = document.querySelectorAll('.bulk-select-case');
            var isChecked = this.checked;
            checkboxes.forEach(function(cb) {
                if (cb.closest('tr').style.display !== 'none') {
                    cb.checked = isChecked;
                }
            });
            updateBulkActionState();
        });
    }

    // Update bulk action button state
    function updateBulkActionState() {
        var checkedCount = document.querySelectorAll('.bulk-select-case:checked').length;
        if (reassignBtn) {
            reassignBtn.textContent = checkedCount > 0 
                ? 'Bulk Assign Selected (' + checkedCount + ')' 
                : 'Bulk Assign Selected';
            reassignBtn.disabled = checkedCount === 0;
        }
    }

    // Listen to checkbox changes
    if (tableBody) {
        tableBody.addEventListener('change', function(e) {
            if (e.target.classList.contains('bulk-select-case')) {
                updateBulkActionState();
            }
        });
    }

    // Clear search
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function() {
            searchInput.value = '';
            this.style.display = 'none';
            filterRows();
        });
    }

    // Performance report button
    if (performanceBtn) {
        performanceBtn.addEventListener('click', function () {
            window.location.href = '../senior_reports/index.php';
        });
    }

    // Auto-assign all cases
    if (autoAssignBtn) {
        autoAssignBtn.addEventListener('click', function() {
            var visibleRows = Array.from(tableBody.querySelectorAll('tr')).filter(function(row) {
                return !row.classList.contains('empty-state') && row.style.display !== 'none';
            });

            if (visibleRows.length === 0) {
                showNotification('No cases available to assign.', 'error');
                return;
            }

            if (!confirm('Auto-assign all ' + visibleRows.length + ' visible case(s) to balance team workload?')) {
                return;
            }

            var caseIds = visibleRows.map(function(row) {
                var checkbox = row.querySelector('.bulk-select-case');
                return checkbox ? parseInt(checkbox.value, 10) : null;
            }).filter(function(id) { return id !== null; });

            if (caseIds.length === 0) {
                showNotification('No valid cases to assign.', 'error');
                return;
            }

            var formData = new FormData();
            formData.append('case_ids', JSON.stringify(caseIds));
            formData.append('auto_assign_all', '1');

            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning...';

            fetch('operators/auto_assign_cases.php', {
                method: 'POST',
                body: formData
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        showNotification(data.message || 'All cases auto-assigned successfully!', 'success');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        showNotification(data.message || 'Failed to auto-assign cases.', 'error');
                        autoAssignBtn.disabled = false;
                        autoAssignBtn.innerHTML = '<i class="fas fa-magic"></i> Quick Assign All (Auto-Balance)';
                    }
                })
                .catch(function () {
                    showNotification('An error occurred during auto-assignment.', 'error');
                    autoAssignBtn.disabled = false;
                    autoAssignBtn.innerHTML = '<i class="fas fa-magic"></i> Quick Assign All (Auto-Balance)';
                });
        });
    }

    // Bulk reassignment
    if (reassignBtn) {
        reassignBtn.addEventListener('click', function () {
            var bulkSelect = document.getElementById('bulk-assign-counselor');
            if (!bulkSelect || !bulkSelect.value) {
                showNotification('Please select a counselor for bulk assignment.', 'error');
                return;
            }

            var checkboxes = document.querySelectorAll('.bulk-select-case:checked');
            if (!checkboxes.length) {
                showNotification('Please select at least one case to assign.', 'error');
                return;
            }

            var counselorName = bulkSelect.options[bulkSelect.selectedIndex].text;
            if (!confirm('Assign ' + checkboxes.length + ' selected case(s) to ' + counselorName + '?')) {
                return;
            }

            var caseIds = [];
            checkboxes.forEach(function (cb) {
                caseIds.push(parseInt(cb.value, 10));
            });

            var formData = new FormData();
            formData.append('case_ids', JSON.stringify(caseIds));
            formData.append('user_id', bulkSelect.value);

            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning...';

            fetch('operators/bulk_assign_cases.php', {
                method: 'POST',
                body: formData
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        showNotification(data.message || 'Bulk assignment successful!', 'success');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        showNotification(data.message || 'Failed to perform bulk assignment.', 'error');
                        reassignBtn.disabled = false;
                        reassignBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Bulk Assign Selected';
                    }
                })
                .catch(function () {
                    showNotification('An error occurred during bulk assignment.', 'error');
                    reassignBtn.disabled = false;
                    reassignBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Bulk Assign Selected';
                });
        });
    }

    // Refresh cases button
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
            setTimeout(function() {
                window.location.reload();
            }, 500);
        });
    }

    // Event listeners
    if (searchInput) {
        searchInput.addEventListener('input', filterRows);
    }

    if (filterPrioritySelect) {
        filterPrioritySelect.addEventListener('change', filterRows);
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', sortRows);
    }

    // Initial setup
    sortRows();
    updateBulkActionState();

    // Add CSS animations
    var style = document.createElement('style');
    style.textContent = '@keyframes slideIn { from { transform: translateX(400px); opacity: 0; } to { transform: translateX(0); opacity: 1; } } @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(400px); opacity: 0; } }';
    document.head.appendChild(style);
});
