<?php
require_once '../../../config.php';

header('Content-Type: application/json');

$role = strtolower($_SESSION['user_role'] ?? '');
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'min') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$doc_id = isset($input['document_id']) ? (int)$input['document_id'] : 0;

if ($doc_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid Document ID.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Get the document details, especially the file path
    $stmt = $pdo->prepare("SELECT file_path, case_id FROM case_documents WHERE document_id = ?");
    $stmt->execute([$doc_id]);
    $document = $stmt->fetch();

    if (!$document) {
        throw new Exception('Document not found.');
    }

    // 2. Delete the physical file from the server
    // Assumes an 'uploads' directory in the project root.
    $file_to_delete = __DIR__ . '/../../../../uploads/' . $document['file_path'];
    if (file_exists($file_to_delete)) {
        unlink($file_to_delete);
    }

    // 3. Delete the record from the database
    $delete_stmt = $pdo->prepare("DELETE FROM case_documents WHERE document_id = ?");
    $delete_stmt->execute([$doc_id]);

    // 4. Log the activity
    logActivity('delete_document', 'case_documents', $doc_id, json_encode(['case_id' => $document['case_id']]));

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Document deleted successfully.']);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Document deletion error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to delete document: ' . $e->getMessage()]);
}
?>