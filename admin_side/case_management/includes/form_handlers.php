<?php
// Form validation and processing functions

function validateCaseForm($data) {
    $errors = [];

    // Required fields validation
    $required = [
        'student_id' => 'Student ID',
        'student_name' => 'Student Name',
        'year_level' => 'Year Level',
        'course_program' => 'Course/Program',
        'case_type' => 'Case Type',
        'priority_level' => 'Priority Level',
        'assigned_counselor' => 'Assigned Counselor',
        'initial_complaint' => 'Initial Complaint'
    ];

    foreach ($required as $field => $name) {
        if (empty(trim($data[$field]))) {
            $errors[] = "$name is required";
        }
    }

    // Student ID format validation
    if (!empty($data['student_id']) && !preg_match('/^[A-Za-z0-9\-_]+$/', $data['student_id'])) {
        $errors[] = "Student ID contains invalid characters";
    }

    // Email validation for emergency contact
    if (!empty($data['emergency_contact_email']) && !filter_var($data['emergency_contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid emergency contact email format";
    }

    // Phone number validation
    if (!empty($data['contact_number']) && !preg_match('/^[\d\s\-+()]+$/', $data['contact_number'])) {
        $errors[] = "Invalid contact number format";
    }

    return $errors;
}

function validateNoteForm($data) {
    $errors = [];

    if (empty(trim($data['session_notes']))) {
        $errors[] = "Session notes are required";
    }

    if (empty($data['case_id'])) {
        $errors[] = "Case ID is required";
    }

    return $errors;
}

function validateDocumentForm($data, $files) {
    $errors = [];

    if (empty(trim($data['document_name']))) {
        $errors[] = "Document name is required";
    }

    if (!isset($files['document_file']) || $files['document_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Please select a valid file to upload";
    }

    if (empty($data['case_id'])) {
        $errors[] = "Case ID is required";
    }

    return $errors;
}

function processStudentName($fullName) {
    // Parse "Last Name, First Name Middle Initial" format
    $nameParts = explode(',', $fullName);
    
    if (count($nameParts) < 2) {
        throw new Exception("Invalid name format. Expected: 'Last Name, First Name Middle Initial'");
    }

    $lastName = trim($nameParts[0]);
    $firstMiddle = trim($nameParts[1]);
    
    $firstMiddleParts = explode(' ', $firstMiddle);
    $firstName = trim($firstMiddleParts[0]);
    $middleName = count($firstMiddleParts) > 1 ? trim($firstMiddleParts[1]) : '';

    return [
        'last_name' => $lastName,
        'first_name' => $firstName,
        'middle_name' => $middleName
    ];
}

function generateCaseNumber($pdo) {
    $year = date('Y');
    $query = "SELECT COUNT(*) as count FROM cases WHERE case_number LIKE ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute(["ADFC-$year-%"]);
    $count = $stmt->fetch()['count'] + 1;
    
    return "ADFC-$year-" . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function sanitizeCaseData($data) {
    $sanitized = [];
    
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $sanitized[$key] = sanitizeCaseData($value);
        } else {
            $sanitized[$key] = sanitizeInput($value);
        }
    }
    
    return $sanitized;
}

function formatFileSize($bytes) {
    if ($bytes == 0) return "0 Bytes";
    
    $k = 1024;
    $sizes = ["Bytes", "KB", "MB", "GB"];
    $i = floor(log($bytes) / log($k));
    
    return round($bytes / pow($k, $i), 2) . " " . $sizes[$i];
}

function getFileIcon($fileType) {
    $iconMap = [
        'pdf' => 'file-pdf',
        'doc' => 'file-word',
        'docx' => 'file-word',
        'jpg' => 'file-image',
        'jpeg' => 'file-image',
        'png' => 'file-image',
        'txt' => 'file-alt'
    ];
    
    return $iconMap[strtolower($fileType)] ?? 'file';
}

function validateFileUpload($file) {
    $errors = [];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "File upload failed with error code: " . $file['error'];
        return $errors;
    }
    
    // Check file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $maxSize) {
        $errors[] = "File size exceeds maximum allowed size of 5MB";
    }
    
    // Check file type
    $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($fileExtension, $allowedTypes)) {
        $errors[] = "File type not allowed. Allowed types: " . implode(', ', $allowedTypes);
    }
    
    return $errors;
}
?>