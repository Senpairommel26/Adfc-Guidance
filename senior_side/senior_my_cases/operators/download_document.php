<?php
require_once '../../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    http_response_code(403);
    die('Access Denied.');
}

$currentUser = $_SESSION['user_id'];
$docId = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;

if ($docId <= 0) {
    http_response_code(400);
    die('Invalid Document ID provided.');
}

try {
    $stmt = $pdo->prepare('SELECT cd.file_path, cd.document_name, cd.file_type, cd.file_size, cd.case_id, c.assigned_to FROM case_documents cd JOIN cases c ON cd.case_id = c.case_id WHERE cd.document_id = ?');
    $stmt->execute([$docId]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc || (int)$doc['assigned_to'] !== (int)$currentUser) {
        http_response_code(403);
        die('You do not have access to this document.');
    }

    $filePath = __DIR__ . '/../../../' . $doc['file_path'];

    if (!file_exists($filePath) || !is_readable($filePath)) {
        http_response_code(404);
        die('File not found on the server.');
    }

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($doc['document_name']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));

    ob_clean();
    flush();
    readfile($filePath);
    exit;
} catch (PDOException $e) {
    error_log('senior download_document error: ' . $e->getMessage());
    http_response_code(500);
    die('A database error occurred while trying to download the file.');
}
