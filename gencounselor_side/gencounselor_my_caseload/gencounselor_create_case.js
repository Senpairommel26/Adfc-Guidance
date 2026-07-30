document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('gc-create-case-form');
    if (!form) return;

    // --- Student Auto-Predict Logic ---
    var studentIdInput = document.getElementById('student-id');
    var studentNameInput = document.getElementById('student-name');
    var searchDropdown = document.getElementById('student-search-dropdown');
    var yearLevelSelect = document.getElementById('year-level');
    var courseSelect = document.getElementById('course-program');
    var contactInput = document.getElementById('contact-number');
    var guardianNameInput = document.getElementById('guardian-name');
    var guardianPhoneInput = document.getElementById('guardian-phone');

    function debounce(func, wait) {
        var timeout;
        return function() {
            var context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, wait);
        };
    }

    function performStudentSearch(query) {
        if (!query || query.length < 2) {
            if (searchDropdown) searchDropdown.style.display = 'none';
            return;
        }

        // Use the Admin side search endpoint
        fetch('../../admin_side/case_management/operations/search_student.php?q=' + encodeURIComponent(query))
            .then(function(res) { return res.text(); }) // Change to text() first to debug
            .then(function(text) {
                try {
                    var data = JSON.parse(text);
                    if (data && data.status === 'success' && data.data) {
                        renderStudentResults(data.data);
                    } else {
                        if (searchDropdown) searchDropdown.style.display = 'none';
                    }
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                }
            })
            .catch(function(err) {
                console.error('Student search error:', err);
            });
    }

    function renderStudentResults(students) {
        if (!searchDropdown) return;
        
        if (!students || students.length === 0) {
            searchDropdown.innerHTML = '<div class="no-suggestions">No students found</div>';
            searchDropdown.style.display = 'block';
            return;
        }

        var html = students.map(function(student) {
            var label = student.full_name;
            var sub = 'ID: ' + student.SchoolID;
            if (student.Program) sub += ' | ' + student.Program;

            // Store student data in a data attribute (JSON stringified)
            var studentData = JSON.stringify(student).replace(/"/g, '&quot;');

            return (
                '<div class="suggestion-item" data-student="' + studentData + '">' +
                    '<div class="suggestion-main">' + label + '</div>' +
                    '<div class="suggestion-sub">' + sub + '</div>' +
                '</div>'
            );
        }).join('');

        searchDropdown.innerHTML = html;
        searchDropdown.style.display = 'block';

        searchDropdown.querySelectorAll('.suggestion-item').forEach(function(el) {
            el.addEventListener('click', function() {
                var dataStr = this.getAttribute('data-student');
                try {
                    var student = JSON.parse(dataStr.replace(/&quot;/g, '"'));
                    populateStudentFields(student);
                } catch (e) {
                    console.error('Error parsing student data', e);
                }
                searchDropdown.style.display = 'none';
            });
        });
    }

    function populateStudentFields(student) {
        if (studentIdInput) studentIdInput.value = student.SchoolID || '';
        if (studentNameInput) studentNameInput.value = student.full_name || '';
        
        if (yearLevelSelect && student.YearLevel) {
            yearLevelSelect.value = student.YearLevel;
        }
        if (courseSelect && student.Program) {
            // Try to match program value
            var options = courseSelect.options;
            for (var i = 0; i < options.length; i++) {
                if (options[i].value === student.Program) {
                    courseSelect.selectedIndex = i;
                    break;
                }
            }
        }
        if (contactInput && student.StudentPhone) {
            contactInput.value = student.StudentPhone;
        }
        if (guardianNameInput && student.GuardianName) {
            guardianNameInput.value = student.GuardianName;
        }
        if (guardianPhoneInput && student.GuardianPhone) {
            guardianPhoneInput.value = student.GuardianPhone;
        }
    }

    if (studentIdInput) {
        studentIdInput.addEventListener('input', debounce(function() {
            performStudentSearch(this.value);
        }, 300));
        
        // Also allow searching by name if typed in ID field? 
        // The user said "type the student ID or the name".
        // The backend search_student.php likely searches both.
    }

    if (studentNameInput) {
        studentNameInput.addEventListener('input', debounce(function() {
            performStudentSearch(this.value);
        }, 300));
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (searchDropdown && 
            !searchDropdown.contains(e.target) && 
            e.target !== studentIdInput && 
            e.target !== studentNameInput) {
            searchDropdown.style.display = 'none';
        }
    });

    var clearBtn = document.getElementById('gc-clear-case');
    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            form.reset();
            var errored = form.querySelectorAll('.field-error');
            errored.forEach(function (field) {
                field.classList.remove('field-error');
            });
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var requiredFields = form.querySelectorAll('[required]');
        var isValid = true;
        var firstInvalid = null;

        requiredFields.forEach(function (field) {
            field.classList.remove('field-error');
            var value = field.value.trim();
            if (!value) {
                isValid = false;
                if (!firstInvalid) firstInvalid = field;
                field.classList.add('field-error');
            }
        });

        if (!isValid) {
            alert('Please fill out all required fields.');
            if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }

        var formData = new FormData(form);
        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
        }

        fetch('../../admin_side/case_management/operations/create_case.php', {
            method: 'POST',
            body: formData
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.success) {
                    var caseNumber = data.case_number;
                    alert(data.message || 'Case created successfully.');
                    if (caseNumber) {
                        window.location.href = 'case_details.php?case=' + encodeURIComponent(caseNumber);
                    } else {
                        window.location.href = 'index.php';
                    }
                } else {
                    alert((data && data.message) || 'Failed to create case.');
                }
            })
            .catch(function () {
                alert('An error occurred while creating the case.');
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            });
    });
});
