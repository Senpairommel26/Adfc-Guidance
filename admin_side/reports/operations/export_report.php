<?php
require_once '../../config.php';
require_once '../includes/report_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $exportFormat = sanitizeInput($_POST['export_format']);
    $exportRange = sanitizeInput($_POST['export_range']);
    $includeCharts = isset($_POST['include_charts']) ? true : false;
    $includeRaw = isset($_POST['include_raw']) ? true : false;
    
    // In a real implementation, this would generate actual files
    // For now, we'll simulate the export process
    
    $fileName = "adfc_report_" . date('Y-m-d_H-i-s') . "." . $exportFormat;
    $filePath = "/tmp/" . $fileName; // Simulated file path
    
    // Log export activity
    $query = "
        INSERT INTO activity_logs (UserID, action, table_name, record_id, new_values, ip_address, user_agent) 
        VALUES (?, 'export_report', 'reports', NULL, ?, ?, ?)
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $_SESSION['UserID'],
        json_encode([
            'format' => $exportFormat,
            'range' => $exportRange,
            'include_charts' => $includeCharts,
            'include_raw' => $includeRaw
        ]),
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Report exported successfully',
        'file_name' => $fileName,
        'file_path' => $filePath,
        'download_url' => '#' // In real implementation, this would be the actual download URL
    ]);

} catch (Exception $e) {
    error_log("Report export error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to export report: ' . $e->getMessage()
    ]);
}
?>