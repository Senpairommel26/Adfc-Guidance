// Global functions for onclick handlers
window.viewCase = function (id) {
    if (!id) return;
    window.location.href = 'case_details.php?case=' + encodeURIComponent(id);
};

window.updateCase = function (id) {
    if (!id) return;
    window.location.href = 'edit_case.php?case=' + encodeURIComponent(id);
};

window.uploadDoc = function (id) {
    if (!id) return;
    window.location.href = 'case_details.php?case=' + encodeURIComponent(id) + '#documents';
};

window.resolveCase = function (id) {
    if (!id) return;
    window.location.href = 'edit_case.php?case=' + encodeURIComponent(id);
};

document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('case-search');
    var filterPriority = document.getElementById('filter-priority');
    var filterStatus = document.getElementById('filter-status');
    var tableBody = document.getElementById('case-data-body');

    function filterRows() {
        if (!tableBody) return;
        var q = (searchInput && searchInput.value.toLowerCase().trim()) || '';
        var pr = (filterPriority && filterPriority.value) || 'all';
        var st = (filterStatus && filterStatus.value) || 'all';

        var rows = tableBody.querySelectorAll('tr');
        rows.forEach(function (row) {
            var text = row.textContent.toLowerCase();
            var priorityCell = row.querySelector('td:nth-child(5)');
            var statusCell = row.querySelector('td:nth-child(7) .status-badge');

            var matchesSearch = !q || text.indexOf(q) !== -1;

            var priorityVal = 'all';
            if (priorityCell) {
                if (priorityCell.classList.contains('priority-high')) priorityVal = 'high';
                else if (priorityCell.classList.contains('priority-medium')) priorityVal = 'medium';
                else if (priorityCell.classList.contains('priority-low')) priorityVal = 'low';
            }

            var statusVal = 'all';
            if (statusCell) {
                if (statusCell.classList.contains('open')) statusVal = 'open';
                else if (statusCell.classList.contains('followup')) statusVal = 'followup';
                else if (statusCell.classList.contains('pending')) statusVal = 'pending';
            }

            var matchesPriority = pr === 'all' || pr === priorityVal;
            var matchesStatus = st === 'all' || st === statusVal;

            row.style.display = (matchesSearch && matchesPriority && matchesStatus) ? '' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                filterRows();
            }
        });
        searchInput.addEventListener('input', filterRows);
    }
    if (filterPriority) {
        filterPriority.addEventListener('change', filterRows);
    }
    if (filterStatus) {
        filterStatus.addEventListener('change', filterRows);
    }

    var applyFiltersBtn = document.getElementById('apply-filters-btn');
    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            filterRows();
        });
    }

    var clearFiltersBtn = document.getElementById('clear-filters-btn');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (searchInput) searchInput.value = '';
            if (filterPriority) filterPriority.value = 'all';
            if (filterStatus) filterStatus.value = 'all';
            filterRows();
        });
    }

    var newCaseBtn = document.getElementById('new-case-btn');
    var searchBtn = document.getElementById('search-btn');
    var closedCasesBtn = document.getElementById('closed-cases-btn');

    if (newCaseBtn) {
        newCaseBtn.addEventListener('click', function () {
            window.location.href = 'create_case.php';
        });
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            // Focus and scroll to the built-in My Cases search box
            if (searchInput) {
                searchInput.focus();
                searchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    if (closedCasesBtn) {
        closedCasesBtn.addEventListener('click', function () {
            // Navigate to the dedicated Closed Cases listing
            window.location.href = 'closed_cases.php';
        });
    }

    // Reopen Case Modal
    var reopenModal = document.getElementById('reopen-case-modal');
    var reopenForm = document.getElementById('reopen-case-form');
    var submitReopenBtn = document.getElementById('submit-reopen');
    var reopenMessage = document.getElementById('reopen-message');

    // Handle reopen case button clicks (use event delegation for dynamically loaded buttons)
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
});
