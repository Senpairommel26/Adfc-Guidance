// admin_side/misconducts/misconducts.js
document.addEventListener('DOMContentLoaded', function() {
    console.log('Misconducts.js loaded!');
    
    // Global click listener for debugging
    document.body.addEventListener('click', function(e) {
        console.log('Global click:', e.target, e.target.className);
    }, true);
    
    const modal = document.getElementById('misconduct-modal');
    const historyModal = document.getElementById('history-modal');
    const reductionModal = document.getElementById('reduction-modal');
    const closeBtn = document.querySelector('.close-modal');
    const closeHistoryBtn = document.querySelector('.close-history-modal');
    const closeReductionBtn = document.querySelector('.close-reduction-modal');
    const form = document.getElementById('misconduct-form');
    const historyBtn = document.getElementById('view-history-btn');
    const reductionForm = document.getElementById('reduction-form');
    const tableContainer = document.getElementById('misconducts-table-container');
    const searchBar = document.getElementById('search-bar');
    const courseFilter = document.getElementById('course-filter');
    const yearFilter = document.getElementById('year-filter');
    const activeCasesAlert = document.getElementById('active-cases-alert');
    const activeCasesList = document.getElementById('active-cases-list');
    const previousStrikesInfo = document.getElementById('previous-strikes-info');
    const caseSelect = document.getElementById('case-select');

    let currentStudentId = '';

    function loadTable(page = 1) {
        const search = searchBar ? searchBar.value : '';
        const course = courseFilter ? courseFilter.value : '';
        const year = yearFilter ? yearFilter.value : '';
        
        const params = new URLSearchParams();
        params.append('page', page);
        if (search) params.append('search', search);
        if (course) params.append('course', course);
        if (year) params.append('year', year);
        
        console.log('Loading table with URL:', 'operations/get_misconducts.php?' + params.toString());
        
        fetch('operations/get_misconducts.php?' + params.toString())
            .then(res => {
                console.log('Response status:', res.status);
                return res.text();
            })
            .then(html => { 
                console.log('Response HTML length:', html.length);
                console.log('First 200 chars:', html.substring(0, 200));
                tableContainer.innerHTML = html; 
                // Events are handled via delegation below, no need to re-attach
            })
            .catch(err => {
                console.error('Error loading table:', err);
                tableContainer.innerHTML = '<div style="color:red;padding:20px;">Error loading data. Check console for details.</div>';
            });
    }

    // Expose loadTable to global scope so pagination buttons can call it
    window.loadTable = loadTable;

    // Debug: Check if tableContainer exists
    console.log('Table container:', tableContainer);
    
    // Use event delegation for dynamically loaded table buttons
    if (tableContainer) {
        tableContainer.addEventListener('click', function(e) {
            console.log('Click detected on table container', e.target);
            
            // Handle Add Strike button
            const addBtn = e.target.closest('.add-strike-btn');
            if (addBtn) {
                console.log('Add button clicked!');
                e.preventDefault();
                e.stopPropagation();
            
            const studentId = addBtn.dataset.studentId;
            const name = addBtn.dataset.name;
            const course = addBtn.dataset.course;
            const year = addBtn.dataset.year;
            
            currentStudentId = studentId;
            
            // Reset form
            form.reset();
            activeCasesAlert.style.display = 'none';
            caseSelect.innerHTML = '<option value="">-- Not linked to any case --</option>';
            
            // Populate hidden and display fields
            document.getElementById('misconduct-student-id').value = studentId;
            document.getElementById('display-name').textContent = name;
            document.getElementById('display-student-id-text').textContent = studentId;
            document.getElementById('display-course-text').textContent = course;
            document.getElementById('display-year-text').textContent = year;
            
            // Check for active cases and previous strikes
            fetch('operations/check_student_cases.php?student_id=' + encodeURIComponent(studentId))
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Show alert if there are active behavioral cases
                        if (data.active_cases && data.active_cases.length > 0) {
                            let casesHtml = '<ul style="margin:5px 0; padding-left:20px;">';
                            data.active_cases.forEach(c => {
                                casesHtml += `<li><strong>${c.case_number}</strong>: ${c.type_name} - ${c.title || c.presenting_issue}</li>`;
                            });
                            casesHtml += '</ul>';
                            activeCasesList.innerHTML = casesHtml;
                            activeCasesAlert.style.display = 'block';
                        }
                        
                        // Show previous strikes
                        if (data.previous_strikes > 0) {
                            let strikeMsg = `<strong>⚠️ Current Strikes: ${data.previous_strikes}</strong>`;
                            if (data.previous_strikes >= 3) {
                                strikeMsg += ' <span style="color:#dc3545;">(Approaching Expulsion)</span>';
                            }
                            previousStrikesInfo.innerHTML = strikeMsg;
                            if (!activeCasesAlert.style.display || activeCasesAlert.style.display === 'none') {
                                activeCasesAlert.style.display = 'block';
                            }
                            
                            // Dispatch custom event to update consequence preview
                            document.dispatchEvent(new CustomEvent('currentStrikesUpdated', {
                                detail: { strikes: data.previous_strikes }
                            }));
                        } else {
                            previousStrikesInfo.innerHTML = '';
                            document.dispatchEvent(new CustomEvent('currentStrikesUpdated', {
                                detail: { strikes: 0 }
                            }));
                        }
                        
                        // Populate case dropdown with all active cases
                        if (data.all_cases && data.all_cases.length > 0) {
                            console.log('Found cases:', data.all_cases.length, data.all_cases);
                            data.all_cases.forEach(c => {
                                const option = document.createElement('option');
                                option.value = c.case_id;
                                const involvementLabel = c.involvement_type === 'reported' ? ' [Reported in this case]' : '';
                                const caseTitle = c.title || c.presenting_issue || 'Untitled';
                                option.textContent = `${c.case_number} - ${c.type_name}: ${caseTitle}${involvementLabel}`;
                                caseSelect.appendChild(option);
                            });
                        } else {
                            console.log('No cases found. Response data:', data);
                        }
                    }
                })
                .catch(err => console.error('Error checking cases:', err));
            
            modal.classList.add('active');
            return;
        }
        
        // Handle Reduce Strike button
        const reduceBtn = e.target.closest('.reduce-strike-btn');
        console.log('Looking for reduce button:', reduceBtn);
        
        if (reduceBtn) {
            console.log('REDUCE BUTTON CLICKED!', reduceBtn);
            e.preventDefault();
            e.stopPropagation();
            
            const studentId = reduceBtn.dataset.studentId;
            const name = reduceBtn.dataset.name;
            const strikes = parseInt(reduceBtn.dataset.strikes) || 0;
            
            console.log('Reduce button clicked:', studentId, name, strikes); // Debug log
            
            if (strikes === 0) {
                alert('This student has no strikes to reduce');
                return;
            }
            
            // Get modal elements
            const reductionModalEl = document.getElementById('reduction-modal');
            if (!reductionModalEl) {
                alert('Reduction modal not found. Please refresh the page.');
                return;
            }
            
            const studentIdInput = document.getElementById('reduction-student-id');
            const currentStrikesInput = document.getElementById('reduction-current-strikes');
            const studentNameSpan = document.getElementById('reduction-student-name');
            const currentDisplaySpan = document.getElementById('reduction-current-display');
            const newStrikesInput = document.getElementById('reduction-new-strikes');
            
            if (studentIdInput) studentIdInput.value = studentId;
            if (currentStrikesInput) currentStrikesInput.value = strikes;
            if (studentNameSpan) studentNameSpan.textContent = name + ' (' + studentId + ')';
            if (currentDisplaySpan) currentDisplaySpan.textContent = strikes;
            if (newStrikesInput) {
                newStrikesInput.max = strikes - 1;
                newStrikesInput.value = strikes - 1;
                newStrikesInput.min = 0;
            }
            
            reductionModalEl.classList.add('active');
            return;
        }
    });
} else {
    console.error('Table container not found!');
}

// View History Button
if (historyBtn) {
        historyBtn.onclick = function(e) {
            e.preventDefault();
            if (!currentStudentId) return;
            
            historyModal.classList.add('active');
            document.getElementById('history-content').innerHTML = '<div style="text-align:center; padding:30px;"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Loading history...</p></div>';
            
            fetch('operations/get_history.php?student_id=' + encodeURIComponent(currentStudentId))
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        let html = '';
                        
                        // Show current record
                        if (data.current) {
                            html += '<div style="background:#f8f9fa; padding:15px; border-radius:6px; margin-bottom:20px;">';
                            html += '<h4 style="margin-top:0;">Current Record</h4>';
                            html += `<p><strong>Strikes:</strong> ${data.current.strikes}</p>`;
                            html += `<p><strong>Reason:</strong> ${data.current.reason || 'N/A'}</p>`;
                            html += `<p><strong>Date:</strong> ${new Date(data.current.date_recorded).toLocaleString()}</p>`;
                            html += '</div>';
                        }
                        
                        // Show linked cases
                        if (data.linked_cases && data.linked_cases.length > 0) {
                            html += '<div style="background:#e7f3ff; padding:15px; border-radius:6px; margin-bottom:20px;">';
                            html += '<h4 style="margin-top:0;"><i class="fas fa-link"></i> Linked Cases</h4>';
                            data.linked_cases.forEach(c => {
                                html += `<p><strong>${c.case_number}:</strong> ${c.title || c.presenting_issue}</p>`;
                            });
                            html += '</div>';
                        }
                        
                        // Show history timeline
                        if (data.history && data.history.length > 0) {
                            html += '<h4><i class="fas fa-history"></i> Activity History</h4>';
                            html += '<div class="timeline" style="border-left:2px solid #ddd; padding-left:20px;">';
                            data.history.forEach(h => {
                                html += '<div style="margin-bottom:20px; position:relative;">';
                                html += '<div style="position:absolute; left:-27px; width:10px; height:10px; background:#004aad; border-radius:50%;"></div>';
                                html += `<div style="font-size:0.9em; color:#666;">${new Date(h.created_at).toLocaleString()}</div>`;
                                html += `<div style="font-weight:600;">${h.action}</div>`;
                                html += `<div>${h.description || h.new_values || ''}</div>`;
                                if (h.modified_by) html += `<div style="font-size:0.85em; color:#666; margin-top:3px;">By: ${h.modified_by}</div>`;
                                html += '</div>';
                            });
                            html += '</div>';
                        } else {
                            html += '<p style="text-align:center; color:#666; padding:20px;">No history available</p>';
                        }
                        
                        document.getElementById('history-content').innerHTML = html;
                    } else {
                        document.getElementById('history-content').innerHTML = '<p style="color:red; text-align:center;">Error loading history</p>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('history-content').innerHTML = '<p style="color:red; text-align:center;">Error loading history</p>';
                });
        };
    }

    // Search and filter handlers
    let searchTimeout;
    if (searchBar) {
        searchBar.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => loadTable(1), 300);
        });
    }
    
    if (courseFilter) {
        courseFilter.addEventListener('change', () => loadTable(1));
    }
    
    if (yearFilter) {
        yearFilter.addEventListener('change', () => loadTable(1));
    }

    // Close modals
    const closeBtns = document.querySelectorAll('.close-modal');
    closeBtns.forEach(btn => {
        btn.onclick = function() { 
            modal.classList.remove('active'); 
        };
    });
    
    const closeHistoryBtns = document.querySelectorAll('.close-history-modal');
    closeHistoryBtns.forEach(btn => {
        btn.onclick = function() { 
            historyModal.classList.remove('active'); 
        };
    });
    
    const closeReductionBtns = document.querySelectorAll('.close-reduction-modal');
    closeReductionBtns.forEach(btn => {
        btn.onclick = function(e) { 
            e.preventDefault();
            e.stopPropagation();
            const reductionModalEl = document.getElementById('reduction-modal');
            if (reductionModalEl) reductionModalEl.classList.remove('active'); 
        };
    });
    
    // Also add delegation listener for dynamically loaded close buttons
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('close-reduction-modal')) {
            e.preventDefault();
            e.stopPropagation();
            const reductionModalEl = document.getElementById('reduction-modal');
            if (reductionModalEl) reductionModalEl.classList.remove('active');
        }
    });
    
    window.onclick = function(e) { 
        if (e.target === modal) modal.classList.remove('active');
        if (e.target === historyModal) historyModal.classList.remove('active');
        const reductionModalEl = document.getElementById('reduction-modal');
        if (reductionModalEl && e.target === reductionModalEl) reductionModalEl.classList.remove('active');
    };

    // Submit misconduct form
    form.onsubmit = function(e) {
        e.preventDefault();
        const fd = new FormData(form);
        fetch('operations/save_misconduct.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(resp => {
                if (resp.success) {
                    modal.classList.remove('active');
                    loadTable();
                    const msg = `Misconduct record saved successfully. Total strikes: ${resp.new_strikes}`;
                    alert(msg);
                    
                    // Show guardian notification alert
                    if (resp.new_strikes >= 2) {
                        let notifMsg = '';
                        if (resp.new_strikes == 2) notifMsg = '⚠️ Guardian will be notified about DETENTION.';
                        else if (resp.new_strikes == 3) notifMsg = '⚠️ Guardian will be notified - LAST WARNING before expulsion.';
                        else if (resp.new_strikes >= 4) notifMsg = '🚨 Guardian will be notified - EXPULSION LEVEL.';
                        if (notifMsg) alert(notifMsg);
                    }
                } else {
                    alert(resp.error || 'Failed to save.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred while saving.');
            });
    };

    // Submit reduction form
    if (reductionForm) {
        reductionForm.onsubmit = function(e) {
            e.preventDefault();
            if (!confirm('Are you sure you want to reduce strikes? This action will be logged.')) {
                return;
            }
            
            const fd = new FormData(reductionForm);
            fetch('operations/reduce_strikes.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(resp => {
                    if (resp.success) {
                        const reductionModalEl = document.getElementById('reduction-modal');
                        if (reductionModalEl) reductionModalEl.classList.remove('active');
                        loadTable();
                        alert('Strikes reduced successfully');
                    } else {
                        alert(resp.error || 'Failed to reduce strikes');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('An error occurred');
                });
        };
    }

    loadTable();
});
