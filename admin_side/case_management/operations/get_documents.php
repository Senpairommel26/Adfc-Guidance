<?php
require_once '../../../config.php';
require_once '../includes/case_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $caseId = intval($_GET['case_id']);
    $documents = getCaseDocuments($pdo, $caseId);
    
    $formattedDocs = [];
    foreach ($documents as $doc) {
        $formattedDocs[] = [
            'document_id' => $doc['document_id'],
            'document_name' => $doc['document_name'],
            'file_name' => $doc['file_name'],
            'file_size' => $doc['file_size'],
            'file_type' => $doc['file_type'],
            'upload_date' => date('F j, Y', strtotime($doc['upload_date'])),
            'uploaded_by' => $doc['uploaded_by']
        ];
    }

    echo json_encode([
        'success' => true,
        'documents' => $formattedDocs,
        'count' => count($formattedDocs)
    ]);

} catch (Exception $e) {
    error_log("Documents read error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch documents: ' . $e->getMessage()
    ]);
}
?>
