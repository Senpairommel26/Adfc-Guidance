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
    $chartType = isset($_GET['chart_type']) ? sanitizeInput($_GET['chart_type']) : 'workload';
    $timeRange = isset($_GET['time_range']) ? sanitizeInput($_GET['time_range']) : 'current-year';
    $counselorId = isset($_GET['counselor_id']) ? sanitizeInput($_GET['counselor_id']) : 'all';
    $statusFilter = isset($_GET['status_filter']) ? sanitizeInput($_GET['status_filter']) : 'all';

    // Optional explicit date override (used by senior reports)
    $explicitStart = isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])
        ? $_GET['start_date']
        : null;
    $explicitEnd = isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])
        ? $_GET['end_date']
        : null;

    if ($explicitStart && $explicitEnd) {
        $startDate = $explicitStart;
        $endDate = $explicitEnd;
        $effectiveRangeKey = 'custom-range';
    } else {
        // Get date range based on filter
        list($startDate, $endDate) = getDateRangeForFilter($timeRange);
        $effectiveRangeKey = $timeRange;
    }

    $chartData = [];

    switch ($chartType) {
        case 'workload':
            $chartData = getCounselorWorkloadChartData($pdo, $startDate, $endDate, $counselorId);
            break;

        case 'case_distribution':
            $chartData = getCaseDistributionChartData($pdo, $startDate, $endDate, $statusFilter, $counselorId);
            break;

        case 'monthly_trends':
            $year = date('Y');
            $chartData = getMonthlyTrendsChartData($pdo, $year);
            break;

        case 'referral_sources':
            $chartData = getReferralSourcesChartData($pdo, $startDate, $endDate);
            break;

        case 'appointment_types':
            $chartData = getAppointmentTypesChartData($pdo, $startDate, $endDate);
            break;

        default:
            throw new Exception('Invalid chart type');
    }

    echo json_encode([
        'success' => true,
        'chart_type' => $chartType,
        'data' => $chartData,
        'date_range' => [
            'start' => $startDate,
            'end' => $endDate,
            'label' => getDateRangeLabel($effectiveRangeKey)
        ]
    ]);

} catch (Exception $e) {
    error_log("Chart data error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch chart data: ' . $e->getMessage()
    ]);
}

// Chart-specific data functions
function getCounselorWorkloadChartData($pdo, $startDate, $endDate, $counselorId) {
    $workloadData = getCounselorWorkload($pdo, $startDate, $endDate, $counselorId);
    
    $counselors = [];
    $caseTypes = [];
    $datasets = [];
    
    // Organize data for chart
    foreach ($workloadData as $row) {
        $counselorName = $row['Username'];
        $typeName = $row['type_name'] ?: 'Other';
        $caseCount = $row['case_count'];
        
        if (!in_array($counselorName, $counselors)) {
            $counselors[] = $counselorName;
        }
        
        if (!in_array($typeName, $caseTypes)) {
            $caseTypes[] = $typeName;
        }
        
        if (!isset($datasets[$typeName])) {
            $datasets[$typeName] = [
                'label' => $typeName,
                'data' => array_fill(0, count($counselors), 0),
                'backgroundColor' => getChartColor($typeName),
                'borderColor' => getChartColor($typeName),
                'borderWidth' => 1
            ];
        }
        
        $counselorIndex = array_search($counselorName, $counselors);
        $datasets[$typeName]['data'][$counselorIndex] = $caseCount;
    }
    
    return [
        'labels' => $counselors,
        'datasets' => array_values($datasets),
        'type' => 'bar'
    ];
}

function getCaseDistributionChartData($pdo, $startDate, $endDate, $statusFilter, $counselorId) {
    $distributionData = getCaseTypeDistribution($pdo, $startDate, $endDate, $statusFilter, $counselorId);
    
    $labels = [];
    $data = [];
    $backgroundColors = [];
    $borderColors = [];
    
    foreach ($distributionData as $row) {
        $labels[] = $row['type_name'];
        $data[] = $row['case_count'];
        $color = getChartColor($row['type_name']);
        $backgroundColors[] = $color . '80'; // Add transparency
        $borderColors[] = $color;
    }
    
    return [
        'labels' => $labels,
        'datasets' => [[
            'data' => $data,
            'backgroundColor' => $backgroundColors,
            'borderColor' => $borderColors,
            'borderWidth' => 2
        ]],
        'type' => 'pie'
    ];
}

function getMonthlyTrendsChartData($pdo, $year) {
    $trendsData = getMonthlyTrends($pdo, $year);
    
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $caseTypes = [];
    $datasets = [];
    
    // Initialize datasets
    foreach ($trendsData as $row) {
        if (!in_array($row['type_name'], $caseTypes)) {
            $caseTypes[] = $row['type_name'];
        }
    }
    
    foreach ($caseTypes as $type) {
        $datasets[$type] = [
            'label' => $type,
            'data' => array_fill(0, 12, 0),
            'borderColor' => getChartColor($type),
            'backgroundColor' => 'transparent',
            'borderWidth' => 2,
            'tension' => 0.4
        ];
    }
    
    // Fill data
    foreach ($trendsData as $row) {
        $monthIndex = $row['month'] - 1;
        $datasets[$row['type_name']]['data'][$monthIndex] = $row['case_count'];
    }
    
    return [
        'labels' => $months,
        'datasets' => array_values($datasets),
        'type' => 'line'
    ];
}

function getReferralSourcesChartData($pdo, $startDate, $endDate) {
    $query = "
        SELECT 
            COALESCE(referral_source, 'Not Specified') as source,
            COUNT(*) as count
        FROM cases 
        WHERE case_opened_date BETWEEN ? AND ?
        GROUP BY referral_source
        ORDER BY count DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$startDate, $endDate]);
    $sourcesData = $stmt->fetchAll();
    
    $labels = [];
    $data = [];
    $backgroundColors = [];
    
    $colorPalette = ['#1a4a8d', '#2a6fc8', '#4a90e2', '#6cb4ee', '#8ed1fc'];
    
    foreach ($sourcesData as $index => $row) {
        $labels[] = $row['source'];
        $data[] = $row['count'];
        $backgroundColors[] = $colorPalette[$index % count($colorPalette)];
    }
    
    return [
        'labels' => $labels,
        'datasets' => [[
            'data' => $data,
            'backgroundColor' => $backgroundColors,
            'borderWidth' => 1
        ]],
        'type' => 'doughnut'
    ];
}

function getAppointmentTypesChartData($pdo, $startDate, $endDate) {
    $query = "
        SELECT 
            appointment_type,
            COUNT(*) as count
        FROM appointments 
        WHERE appointment_date BETWEEN ? AND ?
        AND status != 'cancelled'
        GROUP BY appointment_type
        ORDER BY count DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $appointmentsData = $stmt->fetchAll();
    
    $labels = [];
    $data = [];
    $backgroundColors = [];
    
    $typeColors = [
        'counseling' => '#1a4a8d',
        'followup' => '#d69e2e',
        'admin' => '#38a169',
        'emergency' => '#e53e3e'
    ];
    
    foreach ($appointmentsData as $row) {
        $labels[] = ucfirst($row['appointment_type']);
        $data[] = $row['count'];
        $backgroundColors[] = $typeColors[$row['appointment_type']] ?? '#6b7280';
    }
    
    return [
        'labels' => $labels,
        'datasets' => [[
            'data' => $data,
            'backgroundColor' => $backgroundColors,
            'borderWidth' => 1
        ]],
        'type' => 'polarArea'
    ];
}

// Utility functions
function getChartColor($typeName) {
    $colorMap = [
        'Academic' => 'rgba(26, 74, 141, 1)',
        'Behavioral' => 'rgba(214, 158, 46, 1)',
        'Personal/Social' => 'rgba(56, 161, 105, 1)',
        'Career Guidance' => 'rgba(101, 52, 255, 1)',
        'Crisis Intervention' => 'rgba(229, 62, 62, 1)',
        'Other' => 'rgba(107, 114, 128, 1)'
    ];
    
    return $colorMap[$typeName] ?? 'rgba(26, 74, 141, 1)';
}

function getDateRangeLabel($timeRange) {
    $labels = [
        'current-month' => 'Current Month',
        'current-quarter' => 'Current Quarter',
        'current-year' => 'Current School Year',
        'last-6months' => 'Last 6 Months',
        'last-year' => 'Previous School Year'
    ];
    
    return $labels[$timeRange] ?? 'Custom Range';
}
?>