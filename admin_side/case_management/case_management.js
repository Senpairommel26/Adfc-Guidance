document.addEventListener('DOMContentLoaded', function() {
    let currentCaseId = null;
    
    // Modal functionality
    const newCaseBtn = document.getElementById('new-case-btn');
    const newCaseModal = document.getElementById('new-case-modal');
    const cancelCaseBtn = document.getElementById('cancel-case');
    const clearCaseBtn = document.getElementById('clear-case');
    const submitCaseBtn = document.getElementById('submit-case');
    
    const closeModalBtns = document.querySelectorAll('.close-modal');
    
    // Case list functionality
    const caseItems = document.querySelectorAll('.case-item');
    const caseSearch = document.getElementById('case-search');
    const statusFilterBtns = document.querySelectorAll('.status-filter-btn');
    
    // Tab functionality
    const tabBtns = document.querySelectorAll('.tab-btn');
    // Tab header actions handled per-pane (no shared actions)
    
    // Note functionality
    const addNoteBtn = document.getElementById('add-note-btn');
    const addNoteModal = document.getElementById('add-note-modal');
    const submitNoteBtn = document.getElementById('submit-note');
    const clearNoteBtn = document.getElementById('clear-note');
    
    const closeNoteModalBtns = document.querySelectorAll('.close-note-modal');
    
    // Document functionality
    const uploadDocBtn = document.getElementById('upload-doc-btn');
    const uploadDocModal = document.getElementById('upload-doc-modal');
    const submitDocBtn = document.getElementById('submit-doc');
    const clearDocBtn = document.getElementById('clear-doc');
    
    const closeDocModalBtns = document.querySelectorAll('.close-doc-modal');
    
    // Form elements
    const caseInfoForm = document.getElementById('case-info-form');
    const saveChangesBtn = document.getElementById('save-changes');

    // Delete case elements
    const deleteCaseBtn = document.getElementById('delete-case-btn');
    const deleteCaseModal = document.getElementById('delete-case-modal');
    const cancelDeleteBtn = document.getElementById('cancel-delete-case');
    const confirmDeleteBtn = document.getElementById('confirm-delete-case');
    
    // Close case elements
    const closeCaseBtn = document.getElementById('close-case-btn');
    const closeCaseModal = document.getElementById('close-case-modal');
    const cancelCloseBtn = document.getElementById('cancel-close-case');
    const confirmCloseBtn = document.getElementById('confirm-close-case');
    
    // Reopen case elements
    const reopenCaseBtn = document.getElementById('reopen-case-btn');
    const reopenCaseModal = document.getElementById('reopen-case-modal');
    const cancelReopenFormBtn = document.getElementById('cancel-reopen-form');
    const submitReopenBtn = document.getElementById('submit-reopen-case');
    const reopenReasonInput = document.getElementById('reopen-reason');
    const reopenCaseIdHidden = document.getElementById('reopen-case-id-hidden');
    
    // View notes modal elements
        // Close case form elements
        const closeCaseFormModal = document.getElementById('close-case-form-modal');
        const cancelCloseFormBtn = document.getElementById('cancel-close-form');
        const submitCloseFormBtn = document.getElementById('submit-close-case');
        const closeOutcomeSummary = document.getElementById('close-outcome-summary');
        const closeCaseIdHidden = document.getElementById('close-case-id-hidden');
    
        // View notes modal elements
    const viewFullNotesBtn = document.getElementById('view-full-notes-btn');
    const viewNotesModal = document.getElementById('view-notes-modal');
    const closeNotesModalBtn = document.getElementById('close-notes-modal');
    
    // Edit case button
    const editCaseBtn = document.getElementById('edit-case-btn');

    const studentIdInput = document.getElementById('student-id');
    const studentNameInput = document.getElementById('student-name');
    const yearLevelInput = document.getElementById('year-level');
    const programInput = document.getElementById('program');
    const studentPhoneInput = document.getElementById('contact-number');
    const guardianNameInput = document.getElementById('guardian-name');
    const guardianPhoneInput = document.getElementById('guardian-phone');
    const searchDropdown = document.getElementById('student-search-dropdown');
    const searchResults = document.getElementById('student-search-results');
    
    // Log to verify elements are found
    console.log('Program input:', programInput);

    function populateStudentFields(student) {
        console.log('Populating fields with student:', student);
        if (studentIdInput) studentIdInput.value = student.SchoolID || '';
        if (studentNameInput) studentNameInput.value = student.full_name || '';
        if (yearLevelInput) yearLevelInput.value = student.YearLevel || '';
        if (programInput) {
            programInput.value = student.Program || '';
            console.log('Program field set to:', programInput.value);
        }
        if (studentPhoneInput) studentPhoneInput.value = student.StudentPhone || '';
        if (guardianNameInput) guardianNameInput.value = student.GuardianName || '';
        if (guardianPhoneInput) guardianPhoneInput.value = student.GuardianPhone || '';
        
        // Close dropdown
        if (searchDropdown) searchDropdown.style.display = 'none';
    }

    function positionSearchDropdown() {
        if (!studentIdInput || !searchDropdown) return;
        
        const rect = studentIdInput.getBoundingClientRect();
        searchDropdown.style.position = 'fixed';
        searchDropdown.style.top = (rect.bottom + 5) + 'px';
        searchDropdown.style.left = rect.left + 'px';
        searchDropdown.style.width = rect.width + 'px';
    }

    function renderSearchResults(students) {
        if (!searchResults) return;
        
        searchResults.innerHTML = '';
        
        if (students.length === 0) {
            searchResults.innerHTML = '<div style="padding: 10px; color: #999;">No students found</div>';
            return;
        }
        
        students.forEach(student => {
            const resultItem = document.createElement('div');
            resultItem.style.cssText = 'padding: 10px; border-bottom: 1px solid #eee; cursor: pointer; display: flex; justify-content: space-between; align-items: center;';
            const yearLevel = student.YearLevel ? student.YearLevel : '';
            const program = student.Program ? student.Program : '';
            const details = [yearLevel, program].filter(Boolean).join(' - ');
            resultItem.innerHTML = `
                <div>
                    <div style="font-weight: 500;">${student.full_name}</div>
                    <div style="font-size: 12px; color: #666;">ID: ${student.SchoolID}${details ? ' | ' + details : ''}</div>
                </div>
            `;
            
            resultItem.addEventListener('click', function() {
                populateStudentFields(student);
            });
            
            resultItem.addEventListener('mouseover', function() {
                resultItem.style.backgroundColor = '#f5f5f5';
            });
            
            resultItem.addEventListener('mouseout', function() {
                resultItem.style.backgroundColor = 'transparent';
            });
            
            searchResults.appendChild(resultItem);
        });
    }

    if (studentIdInput && searchDropdown) {
        studentIdInput.addEventListener('input', debounce(async function() {
            const query = studentIdInput.value.trim();
            console.log('Search query:', query);
            
            if (query.length < 2) {
                searchDropdown.style.display = 'none';
                return;
            }
            
            try {
                const url = `operations/search_student.php?q=${encodeURIComponent(query)}`;
                console.log('Fetching from:', url);
                const response = await fetch(url);
                const text = await response.text();
                
                console.log('Response text:', text);
                
                let data;
                try {
                    data = JSON.parse(text);
                } catch (jsonError) {
                    console.error('JSON parse error. Response:', text);
                    searchDropdown.style.display = 'none';
                    return;
                }
                
                console.log('Search response:', data);
                
                if (data.status === 'success' && data.data) {
                    renderSearchResults(data.data);
                    positionSearchDropdown();
                    searchDropdown.style.display = data.data.length > 0 ? 'block' : 'none';
                } else {
                    searchDropdown.style.display = 'none';
                }
            } catch (error) {
                console.error('Error searching students:', error);
                searchDropdown.style.display = 'none';
            }
        }, 300));
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (searchDropdown && !e.target.closest('#student-id') && !e.target.closest('#student-search-dropdown')) {
                searchDropdown.style.display = 'none';
            }
        });
    } else {
        console.warn('Student search elements not found:', { studentIdInput, searchDropdown });
    }

    if (studentNameInput) {
        studentNameInput.addEventListener('blur', debounce(async function() {
            // This is now disabled since we use the search dropdown
            // Keep for backwards compatibility if needed
        }, 400));

        studentNameInput.addEventListener('blur', debounce(async function() {
            const rawName = studentNameInput.value.trim();
            if (!rawName) {
                return;
            }

            let lastName = rawName.split(',')[0].trim();
            if (!lastName) {
                lastName = rawName.split(' ')[0].trim();
            }
            if (!lastName || lastName.length < 2) {
                return;
            }

            try {
                const response = await fetch(`operations/find_student.php?last_name=${encodeURIComponent(lastName)}`);
                const data = await response.json();

                if (data.success && Array.isArray(data.students)) {
                    if (data.students.length === 1) {
                        const s = data.students[0];
                        if (s.SchoolID) {
                            studentIdInput.value = s.SchoolID;
                        } else if (s.StudID) {
                            studentIdInput.value = s.StudID;
                        }

                        const middle = s.MName ? ' ' + s.MName : '';
                        studentNameInput.value = `${s.LName}, ${s.FName}${middle}`;
                        populateGuardianFields(s);
                    } else if (data.students.length > 1) {
                        showNotification('Multiple students found with that last name. Please specify the student ID.', 'error');
                    }
                }
            } catch (error) {
                console.error('Error looking up student by last name:', error);
            }
        }, 400));
    }

    // Modal handlers
    if (newCaseBtn) {
        newCaseBtn.addEventListener('click', () => {
            var formEl = document.getElementById('new-case-form'); if (formEl) formEl.reset();
            if (newCaseModal) showModal(newCaseModal);
        });
    }

    if (cancelCaseBtn) {
        cancelCaseBtn.addEventListener('click', () => { if (newCaseModal) hideModal(newCaseModal); });
    }
    if (clearCaseBtn) {
        clearCaseBtn.addEventListener('click', () => {
            const form = document.getElementById('new-case-form');
            if (form) {
                form.reset();
            }
        });
    }

    if (submitCaseBtn) {
        submitCaseBtn.addEventListener('click', createNewCase);
    }
    
    if (addNoteBtn) {
        addNoteBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('Please select a case first.', 'error');
                return;
            }
            showModal(addNoteModal);
        });
    }
    
    if (submitNoteBtn) {
        submitNoteBtn.addEventListener('click', addCounselingNote);
    }
    
    if (clearNoteBtn) {
        clearNoteBtn.addEventListener('click', () => {
            const form = document.getElementById('add-note-form');
            if (form) {
                form.reset();
            }
        });
    }
    
    if (uploadDocBtn) {
        uploadDocBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('Please select a case first.', 'error');
                return;
            }
            showModal(uploadDocModal);
        });
    }
    
    if (submitDocBtn) {
        submitDocBtn.addEventListener('click', uploadDocument);
    }
    
    if (clearDocBtn) {
        clearDocBtn.addEventListener('click', () => {
            const form = document.getElementById('upload-doc-form');
            if (form) {
                form.reset();
            }
        });
    }

    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            hideModal(this.closest('.modal-overlay'));
        });
    });

    closeNoteModalBtns.forEach(btn => {
        btn.addEventListener('click', () => hideModal(addNoteModal));
    });

    closeDocModalBtns.forEach(btn => {
        btn.addEventListener('click', () => hideModal(uploadDocModal));
    });

    // Case selection
    caseItems.forEach(item => {
        item.addEventListener('click', function() {
            const caseId = this.getAttribute('data-id');
            selectCase(caseId);
        });
    });

    // Search functionality
    // Use a wrapper so the debounced handler doesn't receive the input Event as the `page` argument
    caseSearch.addEventListener('input', debounce(function() { fetchAndRenderCases(1); }, 300));

    // Status filter
    statusFilterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            statusFilterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            fetchAndRenderCases();
        });
    });

    // Tab switching
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabName = this.getAttribute('data-tab');
            switchTab(tabName);
        });
    });

    // Form change detection
    if (caseInfoForm) {
        caseInfoForm.addEventListener('input', function() {
            saveChangesBtn.style.display = 'block';
        });
    }

    saveChangesBtn.addEventListener('click', updateCaseInfo);

    // Modal functions
    function showModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function hideModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Case selection
    function selectCase(caseId) {
        currentCaseId = caseId;
        
        // Update UI
        document.querySelectorAll('.case-item').forEach(item => {
            item.classList.remove('active');
        });
        const targetItem = document.querySelector(`.case-item[data-id="${caseId}"]`);
        if (targetItem) {
            targetItem.classList.add('active');
        }
        
        // Load case details
        loadCaseDetails(caseId);
        // Reset detail content scroll so headers/titles appear at top
        try {
            const contentArea = document.querySelector('.tab-content-area');
            if (contentArea) contentArea.scrollTop = 0;
            const panel = document.querySelector('.case-detail-panel');
            if (panel) panel.scrollTop = 0;
        } catch (e) {
            console.warn('Could not reset detail panel scroll', e);
        }
    }

    async function loadCaseDetails(caseId) {
        try {
            const response = await fetch(`operations/get_case_details.php?id=${caseId}`);
            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message);
            }

            const details = result.data;

            // Populate the header
            const caseTitleEl = document.getElementById('detail-case-title');
            if (details.student_name) {
                caseTitleEl.textContent = 'Case for';
            } else {
                caseTitleEl.textContent = details.title || `Case #ADFC-${details.case_id}`;
            }
            document.getElementById('detail-student-name').textContent = details.student_name;
            document.getElementById('detail-student-id').textContent = `ID: ${details.SchoolID}`;
            document.getElementById('detail-student-grade').textContent = `${details.YearLevel || ''} ${details.Program || ''}`.trim();

            const counselorLabel = details.counselor_name ? `Counselor: ${details.counselor_name}` : 'Counselor: Not assigned';
            const counselorEl = document.getElementById('detail-counselor-name');
            if (counselorEl) {
                counselorEl.textContent = counselorLabel;
            }

            // Populate the form fields in the "Basic Information" tab
            document.getElementById('detail-case-type').value = details.case_type_id;
            document.getElementById('detail-case-status').value = details.status_id;
            document.getElementById('detail-priority').value = details.priority_id;
            document.getElementById('detail-assigned-counselor').value = details.assigned_to;
            document.getElementById('detail-referral-reason').value = details.description || '';
            document.getElementById('detail-case-notes').value = details.presenting_issue || '';
            
            // Disable editing by default
            document.getElementById('detail-case-type').disabled = true;
            document.getElementById('detail-case-status').disabled = true;
            document.getElementById('detail-priority').disabled = true;
            document.getElementById('detail-assigned-counselor').disabled = true;
            document.getElementById('detail-referral-reason').disabled = true;
            document.getElementById('detail-case-notes').disabled = true;

            // Hide the save button until a change is made
            saveChangesBtn.style.display = 'none';

            // Hide all action buttons if case is closed
            const statusSelect = document.getElementById('detail-case-status');
            let isClosed = false;
            if (statusSelect) {
                const selectedOption = statusSelect.options[statusSelect.selectedIndex];
                if (selectedOption && selectedOption.textContent.toLowerCase().includes('closed')) {
                    isClosed = true;
                }
            }
            if (isClosed) {
                if (deleteCaseBtn) deleteCaseBtn.style.display = 'none';
                if (closeCaseBtn) closeCaseBtn.style.display = 'none';
                if (editCaseBtn) editCaseBtn.style.display = 'none';
                if (reopenCaseBtn) reopenCaseBtn.style.display = 'inline-block';
            } else {
                if (deleteCaseBtn) deleteCaseBtn.style.display = 'inline-block';
                if (closeCaseBtn) closeCaseBtn.style.display = 'inline-block';
                if (editCaseBtn) editCaseBtn.style.display = 'inline-block';
                if (reopenCaseBtn) reopenCaseBtn.style.display = 'none';
            }

            // Load notes, documents, and activity history
            await loadCaseNotes(caseId);
            await loadCaseDocuments(caseId);
            await loadActivityHistory(caseId);

            // Set case ID in forms
            document.getElementById('current-case-id').value = caseId;
            document.getElementById('note-case-id').value = caseId;
            document.getElementById('doc-case-id').value = caseId;
            // Ensure detail panel and tab content are scrolled to top after content loads
            try {
                const contentArea = document.querySelector('.tab-content-area');
                if (contentArea) contentArea.scrollTop = 0;
                const panel = document.querySelector('.case-detail-panel');
                if (panel) panel.scrollTop = 0;
            } catch (e) {
                console.warn('Could not reset scroll after loading case details', e);
            }
            
        } catch (error) {
            console.error('Error loading case details:', error);
            showNotification('Error loading case details: ' + error.message, 'error');
        }
    }

    // Edit case functionality
    if (editCaseBtn) {
        editCaseBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('No case selected to edit.', 'error');
                return;
            }
            
            // Enable editing on form fields
            document.getElementById('detail-case-type').disabled = false;
            document.getElementById('detail-case-status').disabled = false;
            document.getElementById('detail-priority').disabled = false;
            document.getElementById('detail-assigned-counselor').disabled = false;
            document.getElementById('detail-referral-reason').disabled = false;
            document.getElementById('detail-case-notes').disabled = false;
            
            // Show save button
            saveChangesBtn.style.display = 'inline-block';
            
            // Hide edit button and show it's in edit mode
            editCaseBtn.style.display = 'none';
            
            showNotification('Case is now in edit mode. Make your changes and click Save.', 'info');
        });
    }

    // Delete case flow
    if (deleteCaseBtn) {
        deleteCaseBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('No case selected to delete.', 'error');
                return;
            }
            showModal(deleteCaseModal);
        });
    }

    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener('click', () => hideModal(deleteCaseModal));
    }

    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', async () => {
            if (!currentCaseId) {
                showNotification('No case selected to delete.', 'error');
                hideModal(deleteCaseModal);
                return;
            }

            try {
                confirmDeleteBtn.classList.add('loading');
                confirmDeleteBtn.disabled = true;

                const params = new URLSearchParams();
                params.append('case_id', currentCaseId);

                const response = await fetch('operations/delete_case.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });

                const result = await response.json();

                if (result.success) {
                    showNotification(result.message || 'Case deleted/closed successfully', 'success');
                    hideModal(deleteCaseModal);
                    // Reload the page to refresh lists and details
                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    throw new Error(result.message || 'Failed to delete case');
                }
            } catch (error) {
                console.error('Error deleting case:', error);
                showNotification('Error deleting case: ' + error.message, 'error');
            } finally {
                confirmDeleteBtn.classList.remove('loading');
                confirmDeleteBtn.disabled = false;
            }
        });
    }

    // Close case flow
    if (closeCaseBtn) {
        closeCaseBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('No case selected to close.', 'error');
                return;
            }
            // Open the close-case form modal to collect outcome summary
            if (closeCaseIdHidden) closeCaseIdHidden.value = currentCaseId;
            if (closeOutcomeSummary) closeOutcomeSummary.value = '';
            showModal(closeCaseFormModal);
        });
    }

    if (cancelCloseFormBtn) {
        cancelCloseFormBtn.addEventListener('click', () => {
            if (closeCaseFormModal) hideModal(closeCaseFormModal);
        });
    }

    if (submitCloseFormBtn) {
        submitCloseFormBtn.addEventListener('click', async () => {
            const cid = closeCaseIdHidden ? closeCaseIdHidden.value : currentCaseId;
            const outcome = closeOutcomeSummary ? closeOutcomeSummary.value.trim() : '';

            if (!cid) {
                showNotification('No case selected to close.', 'error');
                return;
            }
            if (!outcome) {
                showNotification('Please provide an outcome summary before closing the case.', 'error');
                return;
            }

            try {
                submitCloseFormBtn.classList.add('loading');
                submitCloseFormBtn.disabled = true;

                const params = new URLSearchParams();
                params.append('case_id', cid);
                params.append('outcome_summary', outcome);

                const response = await fetch('operations/close_case.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Case closed successfully', 'success');
                    if (closeCaseFormModal) hideModal(closeCaseFormModal);
                    // Reload the page to refresh lists and details
                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    throw new Error(result.message || 'Failed to close case');
                }
            } catch (error) {
                console.error('Error closing case:', error);
                showNotification('Error closing case: ' + error.message, 'error');
            } finally {
                submitCloseFormBtn.classList.remove('loading');
                submitCloseFormBtn.disabled = false;
            }
        });
    }

    // Reopen case flow
    if (reopenCaseBtn) {
        reopenCaseBtn.addEventListener('click', () => {
            if (!currentCaseId) {
                showNotification('No case selected to reopen.', 'error');
                return;
            }
            // Open the reopen case modal
            if (reopenCaseIdHidden) reopenCaseIdHidden.value = currentCaseId;
            if (reopenReasonInput) reopenReasonInput.value = '';
            showModal(reopenCaseModal);
        });
    }

    if (cancelReopenFormBtn) {
        cancelReopenFormBtn.addEventListener('click', () => {
            if (reopenCaseModal) hideModal(reopenCaseModal);
        });
    }

    if (submitReopenBtn) {
        submitReopenBtn.addEventListener('click', async () => {
            const cid = reopenCaseIdHidden ? reopenCaseIdHidden.value : currentCaseId;
            const reason = reopenReasonInput ? reopenReasonInput.value.trim() : '';

            if (!cid) {
                showNotification('No case selected to reopen.', 'error');
                return;
            }

            try {
                submitReopenBtn.classList.add('loading');
                submitReopenBtn.disabled = true;

                const params = new URLSearchParams();
                params.append('case_id', cid);
                params.append('reopen_reason', reason);

                const response = await fetch('operations/reopen_case.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Case reopened successfully', 'success');
                    if (reopenCaseModal) hideModal(reopenCaseModal);
                    // Reload the page to refresh lists and details
                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    throw new Error(result.message || 'Failed to reopen case');
                }
            } catch (error) {
                console.error('Error reopening case:', error);
                showNotification('Error reopening case: ' + error.message, 'error');
            } finally {
                submitReopenBtn.classList.remove('loading');
                submitReopenBtn.disabled = false;
            }
        });
    }

    // View full notes functionality
    if (viewFullNotesBtn) {
        viewFullNotesBtn.addEventListener('click', () => {
            showModal(viewNotesModal);
        });
    }

    if (closeNotesModalBtn) {
        closeNotesModalBtn.addEventListener('click', () => hideModal(viewNotesModal));
    }

    async function loadCaseNotes(caseId) {
        try {
            const response = await fetch(`operations/read_notes.php?case_id=${caseId}`);
            const data = await response.json();
            
            if (data.success) {
                displayNotes(data.notes);
                document.getElementById('notes-count').textContent = data.count;
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading notes:', error);
            document.getElementById('notes-container').innerHTML = '<p>Error loading notes</p>';
        }
    }

    function displayNotes(notes) {
        const container = document.getElementById('notes-container');
        const fullNotesContainer = document.getElementById('full-notes-container');
        
        if (notes.length === 0) {
            container.innerHTML = '<p>No counseling notes found.</p>';
            if (fullNotesContainer) {
                fullNotesContainer.innerHTML = '<p>No counseling notes found.</p>';
            }
            return;
        }
        
        const notesHTML = notes.map(note => `
            <div class="note-entry">
                <div class="note-header">
                    <h4>Session Note</h4>
                    <div class="note-meta">
                        <span class="note-date">${note.session_date}</span>
                        <span class="note-counselor">Counselor: ${note.counselor_name}</span>
                    </div>
                </div>
                <div class="note-content">
                    <p>${escapeHTML(note.session_notes)}</p>
                    ${note.interventions_used ? `<p><strong>Interventions:</strong> ${escapeHTML(note.interventions_used)}</p>` : ''}
                </div>
                <div class="note-actions">
                    <button class="text-btn" onclick="editNote(${note.note_id})"><i class="fas fa-edit"></i> Edit</button>
                    <button class="text-btn danger" onclick="deleteNote(${note.note_id})"><i class="fas fa-trash"></i> Delete</button>
                </div>
            </div>
        `).join('');
        
        container.innerHTML = notesHTML;
        
        // Also populate full notes modal with complete note details
        if (fullNotesContainer) {
            fullNotesContainer.innerHTML = notes.map(note => `
                <div class="note-entry" style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 6px;">
                    <div class="note-header" style="margin-bottom: 15px;">
                        <h4 style="margin: 0 0 10px 0; color: #333;">Session on ${note.session_date}</h4>
                        <div class="note-meta" style="font-size: 12px; color: #666; display: flex; gap: 15px; flex-wrap: wrap;">
                            <span>Counselor: <strong>${note.counselor_name}</strong></span>
                            ${note.duration_minutes ? `<span>Duration: <strong>${note.duration_minutes} min</strong></span>` : ''}
                            ${note.session_type ? `<span>Type: <strong>${note.session_type}</strong></span>` : ''}
                            ${note.location ? `<span>Location: <strong>${note.location}</strong></span>` : ''}
                        </div>
                    </div>
                    <div class="note-content" style="margin: 15px 0;">
                        <p style="margin: 8px 0;"><strong>Session Notes:</strong></p>
                        <p style="white-space: pre-wrap; line-height: 1.6; color: #555;">${escapeHTML(note.session_notes)}</p>
                        ${note.interventions_used ? `<p style="margin-top: 10px;"><strong>Interventions Used:</strong><br>${escapeHTML(note.interventions_used)}</p>` : ''}
                        ${note.student_response ? `<p style="margin-top: 10px;"><strong>Student Response:</strong><br>${escapeHTML(note.student_response)}</p>` : ''}
                        ${note.homework_assigned ? `<p style="margin-top: 10px;"><strong>Homework Assigned:</strong><br>${escapeHTML(note.homework_assigned)}</p>` : ''}
                        ${note.next_session_plan ? `<p style="margin-top: 10px;"><strong>Next Session Plan:</strong><br>${escapeHTML(note.next_session_plan)}</p>` : ''}
                        ${note.session_outcome ? `<p style="margin-top: 10px;"><strong>Session Outcome:</strong> ${escapeHTML(note.session_outcome)}</p>` : ''}
                    </div>
                </div>
            `).join('');
        }
    }

    async function loadCaseDocuments(caseId) {
        try {
            const response = await fetch(`operations/read_documents.php?case_id=${caseId}`);
            const data = await response.json();
            
            if (data.success) {
                displayDocuments(data.documents);
                document.getElementById('docs-count').textContent = data.count;
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading documents:', error);
            document.getElementById('documents-container').innerHTML = '<p>Error loading documents</p>';
        }
    }

    function displayDocuments(documents) {
        const container = document.getElementById('documents-container');
        
        if (documents.length === 0) {
            container.innerHTML = '<p>No documents found.</p>';
            return;
        }
        
        container.innerHTML = documents.map(doc => `
            <div class="document-card">
                <div class="doc-icon">
                    <i class="fas fa-file-${getFileIcon(doc.file_type)}"></i>
                </div>
                <div class="doc-info">
                    <h4>${doc.document_name}</h4>
                    <p>${doc.file_type.toUpperCase()} • ${formatFileSize(doc.file_size)} • Added ${formatDate(doc.upload_date)}</p>
                </div>
                <div class="doc-actions">
                    <button class="icon-btn" title="Download" onclick="downloadDocument(${doc.document_id})">
                        <i class="fas fa-download"></i>
                    </button>
                    <button class="icon-btn" title="Preview" onclick="previewDocument(${doc.document_id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="icon-btn" title="Delete" onclick="deleteDocument(${doc.document_id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }

    async function loadActivityHistory(caseId) {
        try {
            const response = await fetch(`operations/get_activity_history.php?case_id=${caseId}`);
            const data = await response.json();
            
            if (data.success) {
                displayActivityHistory(data.activities);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading activity history:', error);
            document.getElementById('activity-timeline').innerHTML = '<p>Error loading activity history</p>';
        }
    }

    function displayActivityHistory(activities) {
        const container = document.getElementById('activity-timeline');
        
        if (activities.length === 0) {
            container.innerHTML = '<p>No activity history found.</p>';
            return;
        }
        
        container.innerHTML = activities.map(activity => `
            <div class="timeline-item">
                <div class="timeline-marker"></div>
                <div class="timeline-content">
                    <div class="timeline-header">
                        <h4>${activity.action.charAt(0).toUpperCase() + activity.action.slice(1)}</h4>
                        <span class="timeline-date">${activity.created_at}</span>
                    </div>
                    <p>${activity.action} on ${activity.table_name} by ${activity.username}</p>
                </div>
            </div>
        `).join('');
    }

    // Case creation
    async function createNewCase() {
        const form = document.getElementById('new-case-form');
        const submitBtn = document.getElementById('submit-case');
        const formData = new FormData(form);

        // --- Client-side validation ---
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                // You can add visual feedback here, e.g., field.classList.add('error');
            }
        });

        if (!isValid) {
            showNotification('Please fill out all required fields.', 'error');
            return;
        }
        // --- End validation ---

        submitBtn.classList.add('loading');
        submitBtn.disabled = true;

        try {
            // The fetch call remains the same
            const response = await fetch('operations/create_case.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Case created successfully!', 'success');
                hideModal(newCaseModal);
                form.reset();
                // Refresh case list without reloading the page
                await fetchAndRenderCases();
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error creating case:', error);
            showNotification('Error creating case: ' + error.message, 'error');
        } finally {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    }

    // Note creation
    async function addCounselingNote() {
        const form = document.getElementById('add-note-form');
        const submitBtn = document.getElementById('submit-note');
        const formData = new FormData(form);

        const noteId = formData.get('note_id');
        const isEditing = noteId && noteId > 0;
        const endpoint = isEditing ? 'operations/update_note.php' : 'operations/create_note.php';
        const successMessage = isEditing ? 'Note updated successfully!' : 'Counseling note added successfully!';

        if (!formData.get('session_notes').trim()) {
            showNotification('Session notes cannot be empty.', 'error');
            return;
        }

        submitBtn.classList.add('loading');
        submitBtn.disabled = true;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification(successMessage, 'success');
                hideModal(addNoteModal);
                form.reset();
                // Reload notes
                await loadCaseNotes(currentCaseId);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error adding note:', error);
            showNotification('Error adding note: ' + error.message, 'error');
        } finally {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    }

    // Document upload
    async function uploadDocument() {
        const form = document.getElementById('upload-doc-form');
        // Auto-generate document name if missing
        const docNameInput = document.getElementById('doc-name');
        const docFileInput = document.getElementById('doc-file');
        if (docNameInput && docFileInput && !docNameInput.value.trim() && docFileInput.files.length > 0) {
            const file = docFileInput.files[0];
            const ext = file.name.split('.').pop();
            const now = new Date();
            const timestamp = now.getFullYear() + '-' + (now.getMonth()+1).toString().padStart(2,'0') + '-' + now.getDate().toString().padStart(2,'0') + '_' + now.getHours().toString().padStart(2,'0') + now.getMinutes().toString().padStart(2,'0');
            docNameInput.value = `Evidence_${timestamp}.${ext}`;
        }
        const formData = new FormData(form);
        try {
            const response = await fetch('operations/upload_document.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            if (data.success) {
                showNotification('Document uploaded successfully!', 'success');
                hideModal(uploadDocModal);
                form.reset();
                // Reload documents
                await loadCaseDocuments(currentCaseId);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error uploading document:', error);
            showNotification('Error uploading document: ' + error.message, 'error');
        }
    }

    // Case update
    async function updateCaseInfo() {
        const form = document.getElementById('case-info-form');
        const formData = new FormData(form);
        const saveBtn = document.getElementById('save-changes');
        
        saveBtn.classList.add('loading');
        saveBtn.disabled = true;

        try {
            const response = await fetch('operations/update_case.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showNotification('Case updated successfully!', 'success');
                saveChangesBtn.style.display = 'none';
                // Reload activity history to show the update
                await loadActivityHistory(currentCaseId);
                // Also refresh the case list in case priority/status changed the filter
                await fetchAndRenderCases();
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error updating case:', error);
            showNotification('Error updating case: ' + error.message, 'error');
        } finally {
            saveBtn.classList.remove('loading');
            saveBtn.disabled = false;
        }
    }

    // Utility functions
    async function fetchAndRenderCases(page = 1) {
        const searchTerm = document.getElementById('case-search').value;
        const activePriority = document.querySelector('.status-filter-btn.active').dataset.status;
        const caseListContainer = document.getElementById('case-list');

        try {
                var url = `operations/get_cases.php?search=${encodeURIComponent(searchTerm)}&priority=${encodeURIComponent(activePriority)}&page=${page}`;
                // Include debug flag when requested via page URL or console toggle
                try {
                    if (window.location && window.location.search && window.location.search.indexOf('debug_cases=1') !== -1) {
                        url += '&debug_cases=1';
                    }
                } catch (e) {}
                if (window.DEBUG_CASES === true) {
                    url += (url.indexOf('?') === -1 ? '?' : '&') + 'debug_cases=1';
                }
                const response = await fetch(url);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();

            if (data.success) {
                renderCaseList(data.cases);
                renderPagination(data.pagination);
            } else {
                caseListContainer.innerHTML = `<div class="no-data">Error: ${data.message}</div>`;
            }
        } catch (error) {
            console.error('Failed to fetch cases:', error);
            caseListContainer.innerHTML = '<div class="no-data">Failed to load cases. Please try again.</div>';
        }
    }

    function renderCaseList(cases) {
        const caseListContainer = document.getElementById('case-list');
        // Determine active filter
        const activePriority = document.querySelector('.status-filter-btn.active').dataset.status;
        // Filter cases based on active priority/status filter
        let filteredCases = cases;
        if (activePriority === 'all') {
            // show non-closed cases
            filteredCases = cases.filter(c => c.status_name !== 'Closed');
        } else if (activePriority === 'closed') {
            // show only closed cases
            filteredCases = cases.filter(c => c.status_name === 'Closed');
        } else {
            // show non-closed cases that match the selected priority (high/medium/low)
            filteredCases = cases.filter(c => {
                const priority = (c.priority_name || '').toLowerCase();
                return c.status_name !== 'Closed' && priority === activePriority;
            });
        }

        if (filteredCases.length === 0) {
            caseListContainer.innerHTML = '<div class="no-data">No cases match the current filters.</div>';
            return;
        }

        caseListContainer.innerHTML = filteredCases.map(caseData => {
            // Show 'Closed' label if closed, otherwise show priority
            let statusLabel = '';
            let statusClass = '';
            if (caseData.status_name === 'Closed') {
                statusLabel = 'Closed';
                statusClass = 'status-closed';
            } else {
                statusLabel = `${caseData.priority_name} Priority`;
                statusClass = `status-${caseData.priority_name.toLowerCase()}`;
            }
            return `
                <div class="case-item" data-id="${caseData.case_id}" data-priority="${caseData.priority_name.toLowerCase()}">
                    <div class="case-item-header">
                        <span class="case-id">#ADFC-${caseData.case_id}</span>
                        <span class="case-status ${statusClass}">
                            ${statusLabel}
                        </span>
                    </div>
                    <div class="case-name">${escapeHTML(caseData.student_name)}</div>
                    <div class="case-meta">
                        <span class="case-type"><i class="fas fa-tag"></i> ${escapeHTML(caseData.type_name)}</span>
                        <span class="case-date"><i class="fas fa-calendar"></i> ${formatDate(caseData.case_opened_date)}</span>
                    </div>
                </div>
            `;
        }).join('');

        // Re-add event listeners to the new case items
        document.querySelectorAll('.case-item').forEach(item => {
            item.addEventListener('click', function() {
                const caseId = this.getAttribute('data-id');
                selectCase(caseId);
            });
        });
    }

    function renderPagination({ currentPage, totalPages }) {
        const paginationContainer = document.getElementById('pagination-container');
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }

        let paginationHTML = '';

        // Previous button
        if (currentPage > 1) {
            paginationHTML += `<button class="pagination-btn" data-page="${currentPage - 1}">&laquo; Prev</button>`;
        }

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            paginationHTML += `<button class="pagination-btn ${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
        }

        // Next button
        if (currentPage < totalPages) {
            paginationHTML += `<button class="pagination-btn" data-page="${currentPage + 1}">Next &raquo;</button>`;
        }

        paginationContainer.innerHTML = paginationHTML;

        // Add event listeners to new buttons
        paginationContainer.querySelectorAll('.pagination-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const page = parseInt(this.dataset.page, 10);
                fetchAndRenderCases(page);
            });
        });
    }
    function switchTab(tabName) {
        // Update tab buttons
        tabBtns.forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector(`.tab-btn[data-tab="${tabName}"]`).classList.add('active');
        
        // Update tab content
        document.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.remove('active');
        });
        document.getElementById(tabName).classList.add('active');

        // Hide or show the Case Details section when switching tabs
        try {
            var caseDetails = document.getElementById('case-details-section');
            if (caseDetails) {
                if (tabName === 'info') {
                    caseDetails.style.display = '';
                } else {
                    caseDetails.style.display = 'none';
                }
            }
        } catch (e) {
            console.error('Error toggling case details visibility', e);
        }
        // Ensure the tab content area is scrolled to top so the tab header/title is visible
        try {
            const contentArea = document.querySelector('.tab-content-area');
            if (contentArea) contentArea.scrollTop = 0;
        } catch (e) {
            console.warn('Could not reset tab content scroll', e);
        }
        // Keep the detail header visible at all times; only the Case Details content
        // (the block with id "case-details-section") is toggled above.
        // Per-pane headers handle their own actions and titles
    }

    function showNotification(message, type = 'success') {
        const notification = document.getElementById('success-notification');
        const notificationText = notification.querySelector('.notification-text h4');
        
        notificationText.textContent = message;
        notification.className = `notification ${type} active`;
        
        setTimeout(() => {
            notification.classList.remove('active');
        }, 5000);
    }

    function getFileIcon(fileType) {
        const iconMap = {
            'pdf': 'pdf',
            'doc': 'word',
            'docx': 'word',
            'jpg': 'image',
            'jpeg': 'image',
            'png': 'image',
            'txt': 'alt'
        };
        return iconMap[fileType] || 'alt';
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function formatDate(dateString) {
        return new Date(dateString).toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function debounce(func, delay) {
        let timeout;
        return function(...args) {
            const context = this;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), delay);
        };
    }

    function escapeHTML(str) {
        if (str === null || str === undefined) return '';
        return str.toString().replace(/[&<>"']/g, function(match) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[match];
        });
    }

    // Global functions for document actions
    window.downloadDocument = function(docId) {
        // Trigger the download by navigating to the download script
        window.location.href = `operations/download_document.php?doc_id=${docId}`;
    };
    
    window.previewDocument = function(docId) {
        const previewUrl = `operations/preview_document.php?doc_id=${docId}`;
        window.open(previewUrl, '_blank');
    };

    window.editNote = async function(noteId) {
        const form = document.getElementById('add-note-form');
        form.reset();

        try {
            const response = await fetch(`operations/get_note_details.php?note_id=${noteId}`);
            const result = await response.json();

            if (result.success) {
                const note = result.note;
                document.getElementById('edit-note-id').value = note.note_id;
                document.getElementById('note-date').value = note.session_date || '';
                document.getElementById('note-duration').value = note.duration_minutes || '';
                document.getElementById('note-type').value = note.session_type || '';
                document.getElementById('note-location').value = note.location || '';
                document.getElementById('note-content').value = note.session_notes || '';
                document.getElementById('note-interventions').value = note.interventions_used || '';
                document.getElementById('note-response').value = note.student_response || '';
                document.getElementById('note-homework').value = note.homework_assigned || '';
                document.getElementById('note-next-session').value = note.next_session_plan || '';
                document.getElementById('note-outcome').value = note.session_outcome || '';
                
                // Update modal title for clarity
                addNoteModal.querySelector('h2').innerHTML = '<i class="fas fa-edit"></i> Edit Counseling Note';
                showModal(addNoteModal);
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            showNotification('Error fetching note details: ' + error.message, 'error');
        }
    };

    window.deleteNote = async function(noteId) {
        if (confirm('Are you sure you want to permanently delete this note? This action cannot be undone.')) {
            try {
                const response = await fetch('operations/delete_note.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ note_id: noteId })
                });

                const result = await response.json();

                if (result.success) {
                    showNotification('Note deleted successfully!', 'success');
                    // Refresh the notes list
                    await loadCaseNotes(currentCaseId);
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                showNotification('Error deleting note: ' + error.message, 'error');
            }
        }
    };

    window.deleteDocument = async function(docId) {
        if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
            try {
                const response = await fetch('operations/delete_document.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ document_id: docId })
                });
    
                const result = await response.json();
    
                if (result.success) {
                    showNotification('Document deleted successfully!', 'success');
                    // Refresh the document list for the current case
                    await loadCaseDocuments(currentCaseId);
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                showNotification('Error deleting document: ' + error.message, 'error');
            }
        }
    };

    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal-overlay')) {
            hideModal(event.target);
        }
    });

    // Deep-link: if URL contains a case_id, auto-select that case on load
    const urlParams = new URLSearchParams(window.location.search);
    const initialCaseId = urlParams.get('case_id');
    if (initialCaseId) {
        selectCase(initialCaseId);
    }
});

// Document download function
async function downloadDocument(docId) {
    try {
        window.location.href = `operations/download_document.php?id=${docId}`;
    } catch (error) {
        console.error('Error downloading document:', error);
        showNotification('Error downloading document', 'error');
    }
}

// Document preview function
async function previewDocument(docId) {
    try {
        const response = await fetch(`operations/get_document.php?id=${docId}`);
        const data = await response.json();
        
        if (!data.success) {
            showNotification('Error loading document: ' + data.message, 'error');
            return;
        }
        
        const doc = data.data;
        const fileType = doc.file_type.toLowerCase();
        
        // For PDFs and images, open in a new window
        if (['pdf', 'jpg', 'jpeg', 'png', 'gif'].includes(fileType)) {
            window.open(`operations/preview_document.php?id=${docId}`, '_blank');
        } 
        // For other file types, download instead
        else {
            downloadDocument(docId);
        }
    } catch (error) {
        console.error('Error previewing document:', error);
        showNotification('Error previewing document', 'error');
    }
}

// Notification function
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add styles if not exists
    if (!document.querySelector('.notification-styles')) {
        const styles = document.createElement('style');
        styles.className = 'notification-styles';
        styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                border-left: 4px solid #007bff;
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 10px;
                max-width: 400px;
                animation: slideIn 0.3s ease;
            }
            .notification-success { border-left-color: #28a745; }
            .notification-error { border-left-color: #dc3545; }
            .notification-info { border-left-color: #007bff; }
            .notification-warning { border-left-color: #ffc107; }
            .notification-content { display: flex; align-items: center; gap: 10px; flex: 1; }
            .notification-close { background: none; border: none; cursor: pointer; padding: 5px; }
            @keyframes slideIn { from { transform: translateX(100%); } to { transform: translateX(0); } }
        `;
        document.head.appendChild(styles);
    }
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}