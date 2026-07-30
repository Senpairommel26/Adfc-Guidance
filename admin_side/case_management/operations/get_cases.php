<?php
require_once '../../../config.php';

// Allow admins and counselors (senior/general/counselor) to fetch cases
$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isAdmin() && $role !== 'senior counselor' && $role !== 'general counselor' && $role !== 'counselor') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

// Debug flag: when present, include SQL, params and sample rows in the JSON response
$debug_flag = isset($_GET['debug_cases']);

// Search and filter parameters
$search_term = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
// UI uses "priority" but values are: all, high, medium, low, closed
$status_filter = isset($_GET['priority']) ? sanitizeInput($_GET['priority']) : 'all';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$limit = 15; // Cases per page
$offset = ($page - 1) * $limit;

try {
    // Base query with proper joins (mirrors read_cases.php / getAllCases())
    $baseSql = "
        FROM cases c
        LEFT JOIN case_types ct ON c.case_type_id = ct.case_type_id
        LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        LEFT JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        LEFT JOIN student s ON sg.StudID = s.StudID
        WHERE 1=1
    ";

    $params = [];

    // Apply search filter: case ID, case number, student name, or student ID
    if ($search_term !== '') {
        $baseSql .= " AND (c.case_id LIKE :search_case_id
                        OR c.case_number LIKE :search_case
                        OR s.FName LIKE :search_fname
                        OR s.LName LIKE :search_lname
                        OR CONCAT(s.FName, ' ', s.LName) LIKE :search_fullname
                        OR CONCAT(s.LName, ' ', s.FName) LIKE :search_fullname_rev
                        OR s.SchoolID LIKE :search_school)";
        $like = '%' . $search_term . '%';
        $params[':search_case_id'] = $like;
        $params[':search_case'] = $like;
        $params[':search_fname'] = $like;
        $params[':search_lname'] = $like;
        $params[':search_fullname'] = $like;
        $params[':search_fullname_rev'] = $like;
        $params[':search_school'] = $like;
    }

    // Apply priority / status filter
    if ($status_filter !== 'all') {
        if ($status_filter === 'closed') {
            // Show only closed cases
            $baseSql .= " AND cs.status_name = 'Closed'";
        } else {
            // Filter by priority (High/Medium/Low) but exclude closed cases
            // Treat NULL status as not-Closed so unassigned-status cases are included
            $baseSql .= " AND ps.priority_name = :priority_name AND COALESCE(cs.status_name, '') != 'Closed'";
            $params[':priority_name'] = ucfirst($status_filter);
        }
    }

    // Total count for pagination
    $countSql = "SELECT COUNT(c.case_id) " . $baseSql;
    $countStmt = $pdo->prepare($countSql);
    // Normalize parameter names (strip leading colon) for binding
    foreach ($params as $key => $value) {
        $paramName = ltrim($key, ':');
        $countStmt->bindValue($paramName, $value);
    }
    $countStmt->execute();
    $totalCases = (int)$countStmt->fetchColumn();
    $totalPages = $totalCases > 0 ? (int)ceil($totalCases / $limit) : 1;

    // Fetch cases for current page
    $casesSql = "
        SELECT 
            c.case_id,
            c.case_number,
            c.case_opened_date,
            ct.type_name,
            ps.priority_name,
            cs.status_name,
            CONCAT(s.LName, ', ', s.FName, ' ', COALESCE(s.MName, '')) AS student_name
        " . $baseSql . "
        ORDER BY c.case_opened_date DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($casesSql);
    // Normalize parameter names (strip leading colon) for binding
    foreach ($params as $key => $value) {
        $paramName = ltrim($key, ':');
        $stmt->bindValue($paramName, $value);
    }
    $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    // Format response to match case_management.js expectations
    $cases = [];
    foreach ($rows as $row) {
        $cases[] = [
            'case_id' => $row['case_id'],
            'case_number' => $row['case_number'],
            'student_name' => $row['student_name'],
            'type_name' => $row['type_name'],
            'priority_name' => $row['priority_name'],
            'status_name' => $row['status_name'],
            'case_opened_date' => $row['case_opened_date'],
        ];
    }

    $response = [
        'success' => true,
        'cases' => $cases,
        'pagination' => [
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ],
    ];

    if ($debug_flag) {
        $response['debug'] = [
            'session_user_id' => $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null),
            'session_role' => $_SESSION['user_role'] ?? ($_SESSION['Role'] ?? null),
            'is_admin' => isAdmin(),
            'received_get' => $_GET,
            'count_sql' => $countSql,
            'count_params' => $params,
            'cases_sql' => $casesSql,
            'limit' => $limit,
            'offset' => $offset,
            'totalCases' => $totalCases,
            'rows_sample' => array_slice($rows, 0, 10),
        ];

        // Additional diagnostics: counts grouped by priority_name
        try {
            $grpSql = "SELECT COALESCE(ps.priority_name, 'UNMAPPED') AS priority_name, COUNT(*) AS cnt 
                       FROM cases c LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id 
                       GROUP BY COALESCE(ps.priority_name, 'UNMAPPED')";
            $grpStmt = $pdo->query($grpSql);
            $response['debug']['cases_by_priority'] = $grpStmt->fetchAll();

            // Sample cases that have no matching priority (unmapped)
            $unmappedSql = "SELECT c.case_id, c.priority_id, c.case_number FROM cases c LEFT JOIN priority_levels ps ON c.priority_id = ps.priority_id WHERE ps.priority_id IS NULL LIMIT 20";
            $unmappedStmt = $pdo->query($unmappedSql);
            $response['debug']['unmapped_cases_sample'] = $unmappedStmt->fetchAll();
        } catch (PDOException $e) {
            $response['debug']['diag_error'] = $e->getMessage();
        }
    }

    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);
    error_log('Get cases error: ' . $e->getMessage());
    $resp = [
        'success' => false,
        'message' => 'A database error occurred while fetching cases.'
    ];
    if ($debug_flag) {
        $resp['debug_error'] = $e->getMessage();
        $resp['debug_trace'] = $e->getTraceAsString();
    }
    echo json_encode($resp);
}
?>