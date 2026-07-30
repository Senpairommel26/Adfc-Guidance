document.addEventListener('DOMContentLoaded', function() {
    // --- Tab Switching ---
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            // Remove active class from all
            tabBtns.forEach(b => b.classList.remove('active'));
            tabPanes.forEach(p => p.classList.remove('active'));

            // Add active class to clicked
            btn.classList.add('active');
            const tabId = btn.getAttribute('data-tab');
            document.getElementById(tabId).classList.add('active');
        });
    });

    // --- Modals ---
    function showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            modal.style.display = 'flex'; // Ensure flex display
        }
    }

    function hideModal(modal) {
        if (modal) {
            modal.classList.remove('active');
            modal.style.display = 'none';
        }
    }

    // Close buttons
    document.querySelectorAll('.close-modal, .close-modal-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal-overlay');
            hideModal(modal);
        });
    });

    // Close on click outside
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                hideModal(this);
            }
        });
    });

    // --- Edit Case ---
    const editBtn = document.getElementById('edit-case-btn');
    const saveBtn = document.getElementById('save-changes-btn');
    const formInputs = document.querySelectorAll('#case-info-form select, #case-info-form textarea');

    if (editBtn) {
        editBtn.addEventListener('click', () => {
            // Enable inputs
            formInputs.forEach(input => input.disabled = false);
            // Show save button, hide edit button
            saveBtn.style.display = 'inline-flex';
            editBtn.style.display = 'none';
        });
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', async () => {
            const form = document.getElementById('case-info-form');
            const formData = new FormData(form);
            
            // Add case_id manually if not in form (it is in hidden input)
            // formData.append('case_id', document.getElementById('current-case-id').value);

            try {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

                const response = await fetch('../../admin_side/case_management/operations/update_case.php', {
                    method: 'POST',
                    body: formData // FormData automatically sets Content-Type to multipart/form-data
                });

                const result = await response.json();

                if (result.success) {
                    alert('Case updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<span class="btn-text"><i class="fas fa-save"></i> Save Changes</span>';
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while saving.');
                saveBtn.disabled = false;
                saveBtn.innerHTML = '<span class="btn-text"><i class="fas fa-save"></i> Save Changes</span>';
            }
        });
    }

    // --- Confirmation Modal ---
    const confirmModal = document.getElementById('confirmation-modal');
    const confirmTitle = document.getElementById('confirm-title');
    const confirmMessage = document.getElementById('confirm-message');
    const confirmActionBtn = document.getElementById('confirm-action-btn');
    let pendingAction = null;

    function showConfirmation(title, message, onConfirm, buttonText = 'Confirm', buttonColor = 'var(--primary-blue)') {
        confirmTitle.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${title}`;
        confirmMessage.textContent = message;
        confirmActionBtn.textContent = buttonText;
        confirmActionBtn.style.backgroundColor = buttonColor;
        pendingAction = onConfirm;
        showModal('confirmation-modal');
    }

    if (confirmActionBtn) {
        confirmActionBtn.addEventListener('click', async () => {
            if (pendingAction) {
                hideModal(confirmModal);
                await pendingAction();
                pendingAction = null;
            }
        });
    }

    // --- Close Case ---
    const closeBtn = document.getElementById('close-case-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            document.getElementById('close-case-modal').style.display = 'block';
        });
    }

    // Handle close case form submission
    const closeCaseForm = document.getElementById('close-case-form');
    if (closeCaseForm) {
        closeCaseForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const caseId = document.getElementById('current-case-id').value;
            const outcome = document.getElementById('close-outcome-summary').value.trim();
            if (!outcome) {
                alert('Please provide a case outcome summary.');
                return;
            }
            const formData = new FormData();
            formData.append('case_id', caseId);
            formData.append('outcome_summary', outcome);
            try {
                const response = await fetch('operators/close_case.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    alert('Case closed successfully.');
                    window.location.href = 'index.php';
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while closing the case.');
            }
        });
    }

    // --- Delete Case ---
    const deleteBtn = document.getElementById('delete-case-btn');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', () => {
            showConfirmation(
                'Delete Case',
                'Are you sure you want to delete this case? This action cannot be undone and will permanently remove all case data.',
                async () => {
                    const caseId = document.getElementById('current-case-id').value;
                    const formData = new FormData();
                    formData.append('case_id', caseId);

                    try {
                        const response = await fetch('../../admin_side/case_management/operations/delete_case.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();

                        if (result.success) {
                            alert('Case deleted successfully.');
                            window.location.href = 'index.php';
                        } else {
                            alert('Error: ' + result.message);
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('An error occurred while deleting.');
                    }
                },
                'Delete Case',
                '#dc3545'
            );
        });
    }

    // --- View Note Toggle ---
    document.querySelectorAll('.view-note-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const noteEntry = this.closest('.note-entry');
            const noteContent = noteEntry.querySelector('.note-content');
            const icon = this.querySelector('i');
            
            if (noteContent.style.display === 'none') {
                noteContent.style.display = 'block';
                this.innerHTML = '<i class="fas fa-eye-slash"></i> Hide';
            } else {
                noteContent.style.display = 'none';
                this.innerHTML = '<i class="fas fa-eye"></i> View';
            }
        });
    });

    // --- Add Note ---
    const addNoteBtn = document.getElementById('add-note-btn');
    if (addNoteBtn) {
        addNoteBtn.addEventListener('click', () => showModal('add-note-modal'));
    }

    const addNoteForm = document.getElementById('add-note-form');
    const submitNoteBtn = document.getElementById('submit-note');
    const clearNoteBtn = document.getElementById('clear-note');
    const closeNoteModals = document.querySelectorAll('.close-note-modal');

    if (submitNoteBtn) {
        submitNoteBtn.addEventListener('click', async () => {
            if (!addNoteForm.checkValidity()) {
                addNoteForm.reportValidity();
                return;
            }

            const formData = new FormData(addNoteForm);

            try {
                submitNoteBtn.disabled = true;
                submitNoteBtn.querySelector('.btn-text').style.display = 'none';
                submitNoteBtn.querySelector('.btn-spinner').style.display = 'inline-block';

                const response = await fetch('../../admin_side/case_management/operations/create_note.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert(result.message);
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred.');
            } finally {
                submitNoteBtn.disabled = false;
                submitNoteBtn.querySelector('.btn-text').style.display = 'inline';
                submitNoteBtn.querySelector('.btn-spinner').style.display = 'none';
            }
        });
    }

    if (clearNoteBtn) {
        clearNoteBtn.addEventListener('click', () => {
            if (confirm('Clear all fields?')) {
                addNoteForm.reset();
                document.getElementById('edit-note-id').value = '';
            }
        });
    }

    closeNoteModals.forEach(btn => {
        btn.addEventListener('click', () => {
            hideModal('add-note-modal');
            addNoteForm.reset();
            document.getElementById('edit-note-id').value = '';
        });
    });

    // --- Edit Note ---
    document.querySelectorAll('.edit-note-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const noteData = JSON.parse(this.getAttribute('data-note'));
            const noteId = this.getAttribute('data-note-id');
            
            // Populate form with existing data
            document.getElementById('note-date').value = noteData.session_date ? noteData.session_date.replace(' ', 'T').substring(0, 16) : '';
            document.getElementById('note-duration').value = noteData.duration_minutes || '';
            document.getElementById('note-type').value = noteData.session_type || '';
            document.getElementById('note-location').value = noteData.location || '';
            document.getElementById('note-content').value = noteData.session_notes || '';
            document.getElementById('note-interventions').value = noteData.interventions_used || '';
            document.getElementById('note-response').value = noteData.student_response || '';
            document.getElementById('note-homework').value = noteData.homework_assigned || '';
            document.getElementById('note-next-session').value = noteData.next_session_plan || '';
            document.getElementById('note-outcome').value = noteData.session_outcome || '';
            document.getElementById('edit-note-id').value = noteId;
            
            showModal('add-note-modal');
        });
    });

    // --- Delete Note ---
    document.querySelectorAll('.delete-note-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            if (!confirm('Are you sure you want to delete this counseling note? This action cannot be undone.')) return;

            const noteId = this.getAttribute('data-note-id');
            const formData = new FormData();
            formData.append('note_id', noteId);

            try {
                const response = await fetch('../../admin_side/case_management/operations/delete_note.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Note deleted successfully.');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while deleting the note.');
            }
        });
    });

    // --- Upload Document ---
    const uploadDocBtn = document.getElementById('upload-doc-btn');
    if (uploadDocBtn) {
        uploadDocBtn.addEventListener('click', () => showModal('upload-doc-modal'));
    }

    const uploadDocForm = document.getElementById('upload-doc-form');
    if (uploadDocForm) {
        uploadDocForm.addEventListener('submit', async (e) => {
            e.preventDefault();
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
            const formData = new FormData(uploadDocForm);
            try {
                const response = await fetch('../../admin_side/case_management/operations/upload_document.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    alert('Document uploaded successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred.');
            }
        });
    }

    // --- Delete Document ---
    document.querySelectorAll('.delete-doc-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            if (!confirm('Are you sure you want to delete this document?')) return;

            const docId = this.getAttribute('data-id');
            const formData = new FormData();
            formData.append('document_id', docId);

            try {
                const response = await fetch('../../admin_side/case_management/operations/delete_document.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Document deleted.');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred.');
            }
        });
    });
});
