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
            modal.style.display = 'flex';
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

            try {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

                const response = await fetch('operators/update_case.php', {
                    method: 'POST',
                    body: formData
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
                        const response = await fetch('operators/delete_case.php', {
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

    // --- Add Note ---
    const addNoteBtn = document.getElementById('add-note-btn');
    if (addNoteBtn) {
        addNoteBtn.addEventListener('click', () => showModal('add-note-modal'));
    }

    const addNoteForm = document.getElementById('add-note-form');
    if (addNoteForm) {
        addNoteForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(addNoteForm);

            try {
                const response = await fetch('operators/add_session_note.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Note added successfully!');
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
                const response = await fetch('operators/upload_document.php', {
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
                const response = await fetch('operators/delete_document.php', {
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
