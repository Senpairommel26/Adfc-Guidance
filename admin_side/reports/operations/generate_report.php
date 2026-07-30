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
    $reportType = sanitizeInput($_POST['report_type']);
    $timeRange = sanitizeInput($_POST['time_range']);
    $counselorFilter = sanitizeInput($_POST['counselor_filter']);
    $statusFilter = sanitizeInput($_POST['status_filter']);
    
    // Get date range based on filter
    list($startDate, $endDate) = getDateRangeForFilter($timeRange);
    
    $reportData = [];
    $reportTitle = '';
    
    switch ($reportType) {
        case 'counselor-workload':
            $workloadData = getCounselorWorkload($pdo, $startDate, $endDate, $counselorFilter);
            $reportData = formatCounselorWorkloadReport($workloadData);
            $reportTitle = 'Counselor Workload Analysis Report';
            break;
            
        case 'case-type':
            $distributionData = getCaseTypeDistribution($pdo, $startDate, $endDate, $statusFilter);
            $reportData = formatCaseTypeReport($distributionData);
            $reportTitle = 'Case Type Distribution Report';
            break;
            
        case 'outcome-metrics':
            $metricsData = getPerformanceMetrics($pdo, $startDate, $endDate);
            $reportData = $metricsData;
            $reportTitle = 'Performance Metrics Report';
            break;
            
        default:
            throw new Exception('Invalid report type');
    }
    
    // Log report generation
    logReportActivity($pdo, $_SESSION['UserID'], $reportType, $reportTitle, [
        'time_range' => $timeRange,
        'counselor_filter' => $counselorFilter,
        'status_filter' => $statusFilter,
        'date_range' => [$startDate, $endDate]
    ]);
    
    echo json_encode([
        'success' => true,
        'report' => [
            'title' => $reportTitle,
            'data' => $reportData,
            'generated_at' => date('Y-m-d H:i:s'),
            'filters' => [
                'time_range' => $timeRange,
                'date_range' => [$startDate, $endDate],
                'counselor_filter' => $counselorFilter,
                'status_filter' => $statusFilter
            ]
        ]
    ]);

} catch (Exception $e) {
    error_log("Report generation error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate report: ' . $e->getMessage()
    ]);
}

function formatCounselorWorkloadReport($workloadData) {
    $report = [];
    $totalCases = 0;
    
    foreach ($workloadData as $row) {
        $counselorName = $row['Username'];
        $typeName = $row['type_name'] ?: 'Unknown';
        $caseCount = $row['case_count'];
        
        if (!isset($report[$counselorName])) {
            $report[$counselorName] = [
                'counselor' => $counselorName,
                'case_types' => [],
                'total_cases' => 0
            ];
        }
        
        $report[$counselorName]['case_types'][$typeName] = $caseCount;
        $report[$counselorName]['total_cases'] += $caseCount;
        $totalCases += $caseCount;
    }
    
    return [
        'counselors' => array_values($report),
        'summary' => [
            'total_cases' => $totalCases,
            'counselor_count' => count($report)
        ]
    ];
}

function formatCaseTypeReport($distributionData) {
    $report = [];
    $totalCases = 0;
    
    foreach ($distributionData as $row) {
        $report[] = [
            'case_type' => $row['type_name'],
            'case_count' => $row['case_count'],
            'percentage' => $row['percentage']
        ];
        $totalCases += $row['case_count'];
    }
    
    return [
        'distribution' => $report,
        'summary' => [
            'total_cases' => $totalCases,
            'type_count' => count($report)
        ]
    ];
}

function logReportActivity($pdo, $userId, $reportType, $reportTitle, $parameters) {
    $query = "
        INSERT INTO activity_logs (UserID, action, table_name, record_id, new_values, ip_address, user_agent) 
        VALUES (?, 'generate_report', 'reports', NULL, ?, ?, ?)
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        $userId,
        json_encode([
            'report_type' => $reportType,
            'report_title' => $reportTitle,
            'parameters' => $parameters
        ]),
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
}
?>