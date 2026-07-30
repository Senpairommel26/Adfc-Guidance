document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('senior-create-case-form');
    if (!form) return;

    // --- Student Auto-Predict Logic ---
    var studentIdInput = document.getElementById('student-id');
    var studentNameInput = document.getElementById('student-name');
    var searchDropdown = document.getElementById('student-search-dropdown');
    var yearLevelSelect = document.getElementById('year-level');
    var courseSelect = document.getElementById('course-program');
    var contactInput = document.getElementById('contact-number');
    var emergencyNameInput = document.getElementById('emergency-contact-name');
    var emergencyNumberInput = document.getElementById('emergency-contact-number');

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
            .then(function(res) { return res.text(); })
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
        if (emergencyNameInput && student.GuardianName) {
            emergencyNameInput.value = student.GuardianName;
        }
        if (emergencyNumberInput && student.GuardianPhone) {
            emergencyNumberInput.value = student.GuardianPhone;
        }
    }

    if (studentIdInput) {
        studentIdInput.addEventListener('input', debounce(function() {
            performStudentSearch(this.value);
        }, 300));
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

    var clearBtn = document.getElementById('senior-clear-case');
    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            form.reset();

            var allFields = form.querySelectorAll('.field-error');
            allFields.forEach(function (field) {
                field.classList.remove('field-error');
            });

            var groups = form.querySelectorAll('.input-group.field-error');
            groups.forEach(function (group) {
                group.classList.remove('field-error');
                var msgEl = group.querySelector('.field-error-text');
                if (msgEl) {
                    msgEl.textContent = '';
                }
            });
        });
    }

    var requiredFields = form.querySelectorAll('[required]');
    var optionalValidatedFields = [];

    ['contact-number', 'emergency-contact-number', 'emergency-contact-email'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            optionalValidatedFields.push(el);
        }
    });

    // Remove error highlighting when the user fixes a field
    requiredFields.forEach(function (field) {
        field.addEventListener('input', clearFieldError);
        field.addEventListener('change', clearFieldError);
    });
    optionalValidatedFields.forEach(function (field) {
        field.addEventListener('input', clearFieldError);
        field.addEventListener('change', clearFieldError);
    });

    function getFieldErrorMessage(field) {
        var id = field.id || '';
        switch (id) {
            case 'student-id':
                return 'Student ID is required.';
            case 'student-name':
                return 'Student name is required (Last Name, First Name Middle Initial).';
            case 'year-level':
                return 'Please select the student\'s year level.';
            case 'course-program':
                return 'Please select the student\'s course or program.';
            case 'case-type':
                return 'Please select a case type.';
            case 'priority-level':
                return 'Please select a priority level for this case.';
            case 'assigned-counselor':
                return 'Please select which counselor will be assigned to this case.';
            case 'initial-complaint':
                return 'Please describe the initial complaint or reason for referral.';
            case 'contact-number':
                return 'Contact number must contain only digits, spaces, +, or dashes.';
            case 'emergency-contact-number':
                return 'Emergency contact number must contain only digits, spaces, +, or dashes.';
            case 'emergency-contact-email':
                return 'Please enter a valid email address (e.g., name@example.com).';
            default:
                return 'This field is required.';
        }
    }

    function setFieldError(field, message) {
        field.classList.add('field-error');
        var group = field.closest('.input-group');
        if (group) {
            group.classList.add('field-error');

            var msgEl = group.querySelector('.field-error-text');
            if (!msgEl) {
                msgEl = document.createElement('div');
                msgEl.className = 'field-error-text';
                group.appendChild(msgEl);
            }
            msgEl.textContent = message || getFieldErrorMessage(field);
        }
    }

    function clearFieldError(event) {
        var field = event.target;
        field.classList.remove('field-error');
        var group = field.closest('.input-group');
        if (group) {
            group.classList.remove('field-error');
            var msgEl = group.querySelector('.field-error-text');
            if (msgEl) {
                msgEl.textContent = '';
            }
        }
    }

    function isValidStudentId(value) {
        // Allow any non-empty string for Student ID since it comes from the database
        // and might not strictly follow YYYY-##### in all legacy cases.
        // If you want to enforce a format, uncomment the regex below.
        // return /^\d{4}-\d{5}$/.test(value);
        return value && value.trim().length > 0;
    }

    function isValidPhone(value) {
        // Basic phone check: digits, spaces, +, - with reasonable length
        return /^[0-9+\-\s]{7,20}$/.test(value);
    }

    function isValidEmail(value) {
        // Simple email pattern
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var submitBtn = form.querySelector('button[type="submit"]');
        var formData = new FormData(form);

        var isValid = true;
        var firstInvalid = null;
        requiredFields.forEach(function (field) {
            // Clear previous error state
            field.classList.remove('field-error');
            var group = field.closest('.input-group');
            if (group) {
                group.classList.remove('field-error');
                var oldMsg = group.querySelector('.field-error-text');
                if (oldMsg) {
                    oldMsg.textContent = '';
                }
            }

            var value = field.value.trim();
            var message = '';

            if (!value) {
                isValid = false;
                message = getFieldErrorMessage(field);
            } else if (field.id === 'student-id' && !isValidStudentId(value)) {
                isValid = false;
                message = getFieldErrorMessage(field);
            }

            if (message) {
                setFieldError(field, message);
                if (!firstInvalid) {
                    firstInvalid = field;
                }
            }
        });

        // Validate optional phone fields if provided
        optionalValidatedFields.forEach(function (field) {
            // Clear previous error state
            field.classList.remove('field-error');
            var group = field.closest('.input-group');
            if (group) {
                group.classList.remove('field-error');
                var oldMsg = group.querySelector('.field-error-text');
                if (oldMsg) {
                    oldMsg.textContent = '';
                }
            }

            var value = field.value.trim();
            if (!value) {
                return; // optional and empty is fine
            }

            var invalid = false;
            if ((field.id === 'contact-number' || field.id === 'emergency-contact-number') && !isValidPhone(value)) {
                invalid = true;
            }
            if (field.id === 'emergency-contact-email' && !isValidEmail(value)) {
                invalid = true;
            }

            if (invalid) {
                isValid = false;
                setFieldError(field, getFieldErrorMessage(field));
                if (!firstInvalid) {
                    firstInvalid = field;
                }
            }
        });

        if (!isValid) {
            alert('Please fill out all required fields highlighted in red.');
            if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return;
        }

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
