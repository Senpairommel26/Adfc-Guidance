<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['UserID'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

try {
    $caseId = isset($_POST['case_id']) ? intval($_POST['case_id']) : 0;
    $documentName = sanitizeInput($_POST['document_name'] ?? '');
    $documentCategory = sanitizeInput($_POST['document_category'] ?? '');

    if ($caseId <= 0) {
        throw new Exception('Invalid case ID.');
    }
    if ($documentName === '') {
        throw new Exception('Document name is required.');
    }

    // File upload handling
    if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
        $errorCode = isset($_FILES['document_file']) ? $_FILES['document_file']['error'] : 'No file sent';
        throw new Exception('File upload failed. Error code: ' . $errorCode);
    }

    // Build absolute upload directory: <project_root>/uploads/case_documents/
    // We are in gencounselor_side/gencounselor_my_caseload/operators/
    // So root is ../../../
    $projectRoot = dirname(__DIR__, 3);
    $uploadDir = $projectRoot . '/uploads/case_documents/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $originalName = basename($_FILES['document_file']['name']);
    $fileName = time() . '_' . $originalName;
    $filePath = $uploadDir . $fileName; // absolute path for moving file

    $fileType = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $fileSize = $_FILES['document_file']['size'];

    // Validate file type
    $allowedTypes = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt'];
    if (!in_array($fileType, $allowedTypes)) {
        throw new Exception('File type not allowed. Allowed types: ' . implode(', ', $allowedTypes));
    }

    // Validate file size (5MB max)
    if ($fileSize > 5 * 1024 * 1024) {
        throw new Exception('File size too large. Maximum size is 5MB.');
    }

    if (!move_uploaded_file($_FILES['document_file']['tmp_name'], $filePath)) {
        throw new Exception('Failed to move uploaded file');
    }

    // Save to database
    // Store file_path relative to uploads/ directory so preview/download can resolve
    $dbPath = 'case_documents/' . $fileName;
    $query = "
        INSERT INTO case_documents (case_id, UserID, document_name, original_filename, file_path, file_type, file_size, document_category)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $caseId,
        $_SESSION['UserID'],
        $documentName,
        $originalName,
        $dbPath,
        $fileType,
        $fileSize,
        $documentCategory
    ]);

    $documentId = $pdo->lastInsertId();

    // Log activity (case document uploaded)
    if (function_exists('logActivity')) {
        logActivity('create_case_document', 'case_documents', $documentId);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Document uploaded successfully',
        'document_id' => $documentId
    ]);

} catch (Exception $e) {
    error_log("Document upload error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to upload document: ' . $e->getMessage()
    ]);
}
?>