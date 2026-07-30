<?php
require_once '../../../config.php';

if (!isLoggedIn()) {
    http_response_code(403);
    die('Access Denied. Please log in.');
}

$doc_id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_GET['doc_id']) ? (int) $_GET['doc_id'] : 0);

if ($doc_id <= 0) {
    http_response_code(400);
    die('Invalid Document ID provided.');
}

try {
    // Get the document details from the database
    $stmt = $pdo->prepare("SELECT file_path, original_filename, case_id FROM case_documents WHERE document_id = ?");
    $stmt->execute([$doc_id]);
    $document = $stmt->fetch();

    if (!$document) {
        http_response_code(404);
        die('Document not found in the database.');
    }

    // Check if user has permission to access this case
    $user_role = strtolower($_SESSION['user_role'] ?? $_SESSION['Role'] ?? '');
    $user_id = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;
    
    if ($user_role !== 'admin') {
        // For counselors, verify they are assigned to this case
        $check_stmt = $pdo->prepare("SELECT c.case_id FROM cases c WHERE c.case_id = ? AND c.assigned_to = ?");
        $check_stmt->execute([$document['case_id'], $user_id]);
        if (!$check_stmt->fetch()) {
            http_response_code(403);
            die('Access Denied. You do not have permission to access this document.');
        }
    }

    // Construct the full path to the file
    $file_path = __DIR__ . '/../../../uploads/' . $document['file_path'];
    
    // Try alternative paths if the first one doesn't work
    if (!file_exists($file_path)) {
        // Maybe it's stored as just the filename
        $alt_path = __DIR__ . '/../../../../uploads/case_documents/' . basename($document['file_path']);
        if (file_exists($alt_path)) {
            $file_path = $alt_path;
        }
    }

    if (!file_exists($file_path) || !is_readable($file_path)) {
        http_response_code(404);
        error_log("Preview file not found at: " . $file_path);
        die('File not found on the server.');
    }

    // Log the preview activity
    logActivity('preview_document', 'case_documents', $doc_id, json_encode(['case_id' => $document['case_id']]));

    // Determine the MIME type from the file extension
    $file_extension = strtolower(pathinfo($document['original_filename'], PATHINFO_EXTENSION));
    $mime_types = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'txt' => 'text/plain',
    ];

    $content_type = $mime_types[$file_extension] ?? 'application/octet-stream';

    // Set headers for inline display
    header('Content-Type: ' . $content_type);
    header('Content-Disposition: inline; filename="' . basename($document['original_filename']) . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Clear output buffer and read the file
    ob_clean();
    flush();
    readfile($file_path);
    exit;

} catch (PDOException $e) {
    error_log("Document preview error: " . $e->getMessage());
    http_response_code(500);
    die('A database error occurred while trying to preview the file.');
}
?>