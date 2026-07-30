<?php
require_once '../../../config.php';
require_once '../includes/report_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

header('Content-Type: application/json');

try {
    $reportType = isset($_GET['report_type']) ? sanitizeInput($_GET['report_type']) : 'counselor-workload';
    $timeRange = isset($_GET['time_range']) ? sanitizeInput($_GET['time_range']) : 'current-year';
    $counselorFilter = isset($_GET['counselor_filter']) ? sanitizeInput($_GET['counselor_filter']) : 'all';
    $statusFilter = isset($_GET['status_filter']) ? sanitizeInput($_GET['status_filter']) : 'all';
    
    // Get date range based on filter
    list($startDate, $endDate) = getDateRangeForFilter($timeRange);
    
    $data = [];
    
    switch ($reportType) {
        case 'counselor-workload':
            $workloadData = getCounselorWorkload($pdo, $startDate, $endDate, $counselorFilter);
            $data = formatCounselorWorkloadData($workloadData);
            break;
            
        case 'case-type':
            $distributionData = getCaseTypeDistribution($pdo, $startDate, $endDate, $statusFilter, $counselorFilter);
            $data = formatCaseTypeDistributionData($distributionData);
            break;
            
        case 'outcome-metrics':
            $metricsData = getPerformanceMetrics($pdo, $startDate, $endDate);
            $data = $metricsData;
            break;
            
        case 'appointment-trends':
            $trendsData = getMonthlyTrends($pdo, $startDate, $endDate);
            $data = formatMonthlyTrendsData($trendsData);
            break;

        case 'student-demographics':
            $genderData = getStudentGenderDistribution($pdo, $startDate, $endDate, $statusFilter, $counselorFilter);
            $data = formatStudentGenderDistributionData($genderData);
            break;
            
        default:
            throw new Exception('Invalid report type');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'date_range' => [
            'start' => $startDate,
            'end' => $endDate
        ],
        'filters' => [
            'report_type' => $reportType,
            'time_range' => $timeRange,
            'counselor_filter' => $counselorFilter,
            'status_filter' => $statusFilter
        ]
    ]);

} catch (Exception $e) {
    error_log("Statistics error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch statistics: ' . $e->getMessage()
    ]);
}

// Helper functions to format data for frontend
function formatCounselorWorkloadData($workloadData) {
    $counselors = [];
    $caseTypes = [];
    
    // Organize data by counselor
    foreach ($workloadData as $row) {
        $counselorId = $row['UserID'];
        $typeName = $row['type_name'] ?: 'Unknown';
        
        if (!isset($counselors[$counselorId])) {
            // Format name as "Username (Role)"
            $role = $row['Role'] ?: 'Counselor';
            $displayName = $row['Username'] . ' (' . $role . ')';
            
            $counselors[$counselorId] = [
                'name' => $displayName,
                'cases' => [],
                'total' => 0
            ];
        }
        
        $counselors[$counselorId]['cases'][$typeName] = $row['case_count'];
        $counselors[$counselorId]['total'] += $row['case_count'];
        
        // Track all case types
        if (!in_array($typeName, $caseTypes)) {
            $caseTypes[] = $typeName;
        }
    }
    
    return [
        'counselors' => array_values($counselors),
        'case_types' => $caseTypes
    ];
}

function formatCaseTypeDistributionData($distributionData) {
    $totalCases = array_sum(array_column($distributionData, 'case_count'));
    $distribution = [];

    foreach ($distributionData as $row) {
        $count = (int)$row['case_count'];
        $percentage = $totalCases > 0 ? round(($count / $totalCases) * 100, 1) : 0;

        $distribution[] = [
            'type' => $row['type_name'],
            'count' => $count,
            'percentage' => $percentage
        ];
    }

    return [
        'distribution' => $distribution,
        'total_cases' => $totalCases
    ];
}

function formatMonthlyTrendsData($trendsData) {
    if (empty($trendsData)) {
        return [
            'trends' => [],
            'case_types' => [],
            'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
        ];
    }
    
    $caseTypes = [];
    $trends = [];
    $monthSet = []; // To track actual months in data
    
    // Collect all case types and months from data
    foreach ($trendsData as $row) {
        $typeName = $row['type_name'] ?: 'Unknown';
        if (!in_array($typeName, $caseTypes)) {
            $caseTypes[] = $typeName;
        }
        
        $monthKey = str_pad($row['month'], 2, '0', STR_PAD_LEFT);
        $monthSet[$row['year'] . '-' . $monthKey] = [
            'year' => $row['year'],
            'month' => $row['month']
        ];
    }
    
    // Sort month keys chronologically
    ksort($monthSet);
    $monthKeys = array_keys($monthSet);
    
    // Generate short month labels
    $months = [];
    foreach ($monthSet as $key => $dateInfo) {
        $month = $dateInfo['month'];
        $year = $dateInfo['year'];
        $monthStr = date('M', mktime(0, 0, 0, $month, 1));
        $months[] = $monthStr; // Just month abbr for now
    }
    
    // Initialize trends with correct number of months
    foreach ($caseTypes as $type) {
        $trends[$type] = array_fill(0, count($monthKeys), 0);
    }
    
    // Fill in actual data
    foreach ($trendsData as $row) {
        $typeName = $row['type_name'] ?: 'Unknown';
        $monthKey = $row['year'] . '-' . str_pad($row['month'], 2, '0', STR_PAD_LEFT);
        $monthIndex = array_search($monthKey, $monthKeys);
        
        if ($monthIndex !== false && isset($trends[$typeName])) {
            $trends[$typeName][$monthIndex] = (int)$row['case_count'];
        }
    }
    
    return [
        'trends' => $trends,
        'case_types' => $caseTypes,
        'months' => $months
    ];
}

function formatStudentGenderDistributionData($genderData) {
    $totalStudents = array_sum(array_column($genderData, 'student_count'));
    $distribution = [];

    foreach ($genderData as $row) {
        $count = (int)$row['student_count'];
        $percentage = $totalStudents > 0 ? round(($count / $totalStudents) * 100, 1) : 0;

        $distribution[] = [
            'gender' => $row['gender'],
            'count' => $count,
            'percentage' => $percentage
        ];
    }

    return [
        'distribution' => $distribution,
        'total_students' => $totalStudents
    ];
}
?>