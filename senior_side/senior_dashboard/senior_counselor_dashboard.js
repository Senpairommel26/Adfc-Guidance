// Senior counselor dashboard
function createNewCase() {
    window.location.href = 'operators/create_case.php';
}

function searchRecords() {
    const searchTerm = prompt('Enter search term (student name, case number, or counselor):');
    if (searchTerm) {
        alert(`Searching for: ${searchTerm}\nThis would redirect to search results page.`);
        // window.location.href = `../senior_search/index.php?q=${encodeURIComponent(searchTerm)}`;
    }
}

function assignCase(caseId) {
    if (confirm(`Assign Case ID: ${caseId} to a counselor?`)) {
        window.location.href = `../senior_case_assignment/index.php?case_id=${caseId}`;
    }
}

function viewCase(caseNumber) {
    window.location.href = `../senior_my_cases/case_details.php?case=${caseNumber}`;
}

function closeCase(caseId) {
    if (confirm(`Are you sure you want to close Case ID: ${caseId}?`)) {
        fetch('operators/close_case.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `case_id=${caseId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Case closed successfully!');
                location.reload();
            } else {
                alert('Error closing case: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error closing case. Please try again.');
        });
    }
}

function viewActivity(recordId) {
    window.location.href = `../senior_activity_details/index.php?id=${recordId}`;
}

function generateReport() {
    window.location.href = '../senior_reports/index.php';
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Senior Counselor Dashboard loaded');
    
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('click', function() {
            const statType = this.querySelector('p').textContent.toLowerCase();
            if (statType.includes('case')) {
                window.location.href = '../senior_my_cases/index.php';
            } else if (statType.includes('priority')) {
                window.location.href = '../senior_my_cases/index.php?filter=high_priority';
            }
        });
    });
    
    initializeSeniorProfileUpload();

    initializeDashboard();

    setupEventListeners();

    loadDashboardData();
});

function initializeDashboard() {
    console.log('Senior Counselor Dashboard initialized');
}

function setupEventListeners() {
    const newCaseBtn = document.getElementById('new-case-btn');
    const searchBtn = document.getElementById('search-btn');
    
    if (newCaseBtn) {
        newCaseBtn.addEventListener('click', function() {
            window.location.href = '../senior_my_cases/create_case.php';
        });
    }
    
    if (searchBtn) {
        searchBtn.addEventListener('click', function(e) {
            if (!window.location.href.includes('senior_my_cases') && !window.location.href.includes('senior_search')) {
                e.preventDefault();
                window.location.href = '../senior_search/index.php';
            }
        });
    }
    
    if (!window.location.href.includes('senior_my_cases') && !window.location.href.includes('senior_search')) {
        const filterButtons = document.querySelectorAll('.filter-btn:not(#apply-filters-btn):not(#clear-filters-btn)');
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                const exportTableId = this.getAttribute('data-export-table');
                const exportFilename = this.getAttribute('data-export-filename') || 'export';

                if (exportTableId) {
                    exportTableData(exportTableId, exportFilename);
                    return;
                }

                window.location.href = '../senior_reports/index.php';
            });
        });
    }
}

function loadDashboardData() {
    console.log('Loading dashboard data...');
}

function initializeSeniorProfileUpload() {
    setTimeout(() => {
        const avatarContainers = document.querySelectorAll('.user-avatar');
        const modal = document.getElementById('profileUploadModal');
        const modalClose = document.querySelector('.modal-close');
        const uploadDropzone = document.getElementById('uploadDropzone');
        const fileInput = document.getElementById('profileFileInput');
        const uploadPreview = document.getElementById('uploadPreview');
        const previewImage = document.getElementById('previewImage');
        const cancelUpload = document.getElementById('cancelUpload');
        const confirmUpload = document.getElementById('confirmUpload');
        const uploadProgress = document.getElementById('uploadProgress');
        const progressFill = document.getElementById('progressFill');
        const progressText = document.getElementById('progressText');
        
        let selectedFile = null;
        let currentUserId = null;
        
        avatarContainers.forEach(container => {
            const userProfile = container.closest('.user-profile');
            const userId = userProfile ? userProfile.getAttribute('data-user-id') : null;
            
            container.addEventListener('click', (e) => {
                e.stopPropagation();
                currentUserId = userId;
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            });
        });
        
        function closeModal() {
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
                resetModal();
            }
        }
        
        if (modalClose) {
            modalClose.addEventListener('click', closeModal);
        }
        
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }
        
        if (uploadDropzone) {
            uploadDropzone.addEventListener('click', () => {
                if (fileInput) fileInput.click();
            });
            
            uploadDropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                uploadDropzone.classList.add('dragover');
            });
            
            uploadDropzone.addEventListener('dragleave', () => {
                uploadDropzone.classList.remove('dragover');
            });
        }
        
        uploadDropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadDropzone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelection(files[0]);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelection(e.target.files[0]);
            }
        });
        
        function handleFileSelection(file) {
            if (!file.type.startsWith('image/')) {
                alert('Please select a valid image file.');
                return;
            }
            
            if (file.size > 2000000) {
                alert('File size must be less than 2MB.');
                return;
            }
            
            selectedFile = file;
            
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImage.src = e.target.result;
                document.querySelector('.upload-area').style.display = 'none';
                uploadPreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
        
        cancelUpload.addEventListener('click', resetModal);
        
        confirmUpload.addEventListener('click', () => {
            if (!selectedFile || !currentUserId) return;
            
            uploadPreview.style.display = 'none';
            uploadProgress.style.display = 'block';
            
            let progress = 0;
            const progressInterval = setInterval(() => {
                progress += 10;
                progressFill.style.width = progress + '%';
                if (progress >= 90) {
                    clearInterval(progressInterval);
                }
            }, 100);
            
            const formData = new FormData();
            formData.append('profile_picture', selectedFile);
            formData.append('user_id', currentUserId);
            
            fetch('../../admin_side/admin_dashboard/upload_user_picture.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                clearInterval(progressInterval);
                progressFill.style.width = '100%';
                
                if (data.success) {
                    progressText.textContent = 'Upload successful!';
                    
                    // Update all profile pictures on the page
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        document.querySelectorAll('.user-avatar img').forEach(img => {
                            img.src = e.target.result;
                        });
                        document.getElementById('modalProfilePreview').src = e.target.result;
                    };
                    reader.readAsDataURL(selectedFile);
                    
                    setTimeout(() => {
                        closeModal();
                    }, 1500);
                } else {
                    progressText.textContent = 'Upload failed: ' + (data.message || 'Unknown error');
                    setTimeout(() => {
                        resetModal();
                    }, 2000);
                }
            })
            .catch(error => {
                clearInterval(progressInterval);
                console.error('Upload error:', error);
                progressText.textContent = 'Upload failed. Please try again.';
                setTimeout(() => {
                    resetModal();
                }, 2000);
            });
        });
        
        // Reset modal to initial state
        function resetModal() {
            selectedFile = null;
            document.querySelector('.upload-area').style.display = 'grid';
            uploadPreview.style.display = 'none';
            uploadProgress.style.display = 'none';
            progressFill.style.width = '0%';
            progressText.textContent = 'Uploading...';
            fileInput.value = '';
        }
    }, 100);
}

// Manual refresh function (only called when needed)
function manualRefreshDashboard() {
    if (confirm('Refresh dashboard data? This will reload the page.')) {
        location.reload();
    }
}

// Additional utility functions
function refreshDashboard() {
    location.reload();
}

function showNotification(message, type = 'info') {
    // Simple notification system
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Export functionality for tables
function exportTableData(tableId, filename) {
    const table = document.getElementById(tableId);
    let csv = [];
    
    // Get headers
    const headers = [];
    for (let i = 0; i < table.rows[0].cells.length; i++) {
        headers.push(table.rows[0].cells[i].innerText);
    }
    csv.push(headers.join(','));
    
    // Get rows
    for (let i = 1; i < table.rows.length; i++) {
        const row = [];
        for (let j = 0; j < table.rows[i].cells.length; j++) {
            row.push(table.rows[i].cells[j].innerText);
        }
        csv.push(row.join(','));
    }
    
    // Download CSV
    const csvContent = "data:text/csv;charset=utf-8," + csv.join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", filename + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}