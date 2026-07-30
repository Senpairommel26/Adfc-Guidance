<?php
require_once '../../../config.php';

header('Content-Type: application/json');

$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isLoggedIn() || !in_array($role, ['general counselor', 'senior counselor', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
if (!$currentUser) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid session user']);
    exit();
}

$qRaw = isset($_GET['q']) ? $_GET['q'] : '';
$qRaw = is_string($qRaw) ? $qRaw : '';
$q = trim($qRaw);

$caseStatus      = isset($_GET['case_status']) ? $_GET['case_status'] : 'all';
$counselorFilter = isset($_GET['counselor']) ? $_GET['counselor'] : 'all';
$gradeFilter     = isset($_GET['grade']) ? $_GET['grade'] : 'all';
$filterOnly      = isset($_GET['filter_only']) && $_GET['filter_only'] === 'true';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if ($perPage < 1) {
    $perPage = 1;
} elseif ($perPage > 100) {
    $perPage = 100;
}

$offset = ($page - 1) * $perPage;

if ($q === '' && !$filterOnly) {
    echo json_encode([
        'success' => true,
        'results' => [],
        'meta'    => ['total' => 0],
    ]);
    exit();
}

$results = [];
$total   = 0;

$startTime = microtime(true);

try {
    $termSanitized = $filterOnly && $q === '' ? '' : sanitizeInput($q);
    $like = $termSanitized === '' ? '' : '%' . $termSanitized . '%';

    if ($caseStatus === 'everything') {
        // UNION SEARCH: Students with no active case + All Cases
        
        // Part 1: Students with no active case
        $sqlStudents = "
            SELECT
                'student' as match_type,
                st.StudID, st.SchoolID, st.FName, st.LName, st.YearLvl as YearLevel,
                NULL as case_id, NULL as case_number, NULL as title, NULL as presenting_issue,
                'No Active Case' as status_name, NULL as priority_name, NULL as counselor_name,
                NULL as case_opened_date
            FROM student st
            INNER JOIN users u ON st.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
            WHERE u.Role = 'Student'
            AND NOT EXISTS (
                SELECT 1
                FROM cases c2
                LEFT JOIN student_guidance sg2 ON c2.StudGuidance_ID = sg2.StudGuidance_ID
                LEFT JOIN case_statuses cs2 ON c2.status_id = cs2.status_id
                WHERE sg2.StudID = st.StudID
                AND c2.status_id IS NOT NULL
                AND (cs2.status_name IS NULL OR TRIM(cs2.status_name) = '' OR cs2.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))
            )
        ";

        // Part 2: All Cases
        $sqlCases = "
            SELECT
                'case' as match_type,
                st.StudID, st.SchoolID, st.FName, st.LName, st.YearLvl as YearLevel,
                c.case_id, c.case_number, c.title, c.presenting_issue,
                cs.status_name, pl.priority_name, 
                COALESCE(CONCAT(u.FirstName, ' ', u.LastName), CONCAT(cc_u.FirstName, ' ', cc_u.LastName)) as counselor_name,
                c.case_opened_date, c.assigned_to
            FROM cases c
            INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
            INNER JOIN student st ON sg.StudID = st.StudID
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN users u ON c.assigned_to = u.UserID
            LEFT JOIN case_counselors cc ON c.case_id = cc.case_id AND cc.removed_date IS NULL
            LEFT JOIN users cc_u ON cc.UserID = cc_u.UserID
            WHERE 1=1
        ";

        $params = [];

        // Apply search filter to both parts
        if ($q !== '') {
            $studentFilter = " AND (
                st.FName LIKE :term1
                OR st.LName LIKE :term2
                OR st.SchoolID LIKE :term3
                OR CONCAT(st.FName, ' ', st.LName) LIKE :term4
            )";
            
            $caseFilter = " AND (
                c.case_number LIKE :t1
                OR st.FName LIKE :t2
                OR st.LName LIKE :t3
                OR st.SchoolID LIKE :t4
                OR c.presenting_issue LIKE :t5
                OR c.title LIKE :t6
                OR CONCAT(st.FName, ' ', st.LName) LIKE :t7
            )";

            $sqlStudents .= $studentFilter;
            $sqlCases    .= $caseFilter;

            $params[':term1'] = $like;
            $params[':term2'] = $like;
            $params[':term3'] = $like;
            $params[':term4'] = $like;
            
            $params[':t1'] = $like;
            $params[':t2'] = $like;
            $params[':t3'] = $like;
            $params[':t4'] = $like;
            $params[':t5'] = $like;
            $params[':t6'] = $like;
            $params[':t7'] = $like;
        }

        // Apply other filters to Cases part only (Students part doesn't have these fields)
        if ($counselorFilter === 'me') {
            $sqlCases .= " AND c.assigned_to = :uid";
            $params[':uid'] = (int)$currentUser;
        }

        // Combine with UNION
        $unionSql = "($sqlStudents) UNION ALL ($sqlCases)";
        
        // Count Total
        $countSql = "SELECT COUNT(*) FROM ($unionSql) as combined_table";
        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        // Fetch Data
        $dataSql = "SELECT * FROM ($unionSql) as combined_table 
                    ORDER BY 
                        CASE WHEN match_type = 'case' THEN 1 ELSE 2 END, 
                        case_opened_date DESC, 
                        LName ASC 
                    LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        
        $stmt = $pdo->prepare($dataSql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $studentName = trim(($row['FName'] ?? '') . ' ' . ($row['LName'] ?? ''));
            $issue       = $row['presenting_issue'] ?: ($row['title'] ?? '');

            $results[] = [
                'match_type'   => $row['match_type'],
                'student_id'   => (int)$row['StudID'],
                'case_id'      => $row['case_id'] ? (int)$row['case_id'] : null,
                'case_number'  => $row['case_number'],
                'student_name' => $studentName,
                'grade'        => $row['YearLevel'] ?? '',
                'primary_issue'=> $issue,
                'status'       => $row['status_name'] ?? '',
                'priority'     => $row['priority_name'] ?? '',
                'counselor'    => $row['counselor_name'] ?? '',
                'assigned_to'  => isset($row['assigned_to']) ? (int)$row['assigned_to'] : 0,
            ];
        }

    } elseif ($caseStatus === 'students') {
        // STUDENT RESULTS (students with no active case)
            $baseSql = "
            FROM student st
            INNER JOIN users u ON st.SchoolID = IF(u.Username LIKE 'g-%', SUBSTRING(u.Username, 3), u.Username)
            WHERE u.Role = 'Student'
            AND NOT EXISTS (
                SELECT 1
                FROM cases c2
                INNER JOIN student_guidance sg2 ON c2.StudGuidance_ID = sg2.StudGuidance_ID
                LEFT JOIN case_statuses cs2 ON c2.status_id = cs2.status_id
                WHERE sg2.StudID = st.StudID
                AND c2.status_id IS NOT NULL
                AND (cs2.status_name IS NULL OR TRIM(cs2.status_name) = '' OR cs2.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))
            )
        ";

        $paramsStud = [];

        if ($q !== '') {
            $baseSql .= " AND (
                st.FName LIKE :term1
                OR st.LName LIKE :term2
                OR st.SchoolID LIKE :term3
                OR CONCAT(st.FName, ' ', st.LName) LIKE :term4
            )";
            $paramsStud[':term1'] = $like;
            $paramsStud[':term2'] = $like;
            $paramsStud[':term3'] = $like;
            $paramsStud[':term4'] = $like;
        }

        // Note: Grade filtering disabled (YearLevel not present in schema)

        $countSql = "SELECT COUNT(*) " . $baseSql;
        $countStmt = $pdo->prepare($countSql);
        foreach ($paramsStud as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $dataSql = "
            SELECT
                st.StudID,
                st.SchoolID,
                st.FName,
                st.LName,
                st.YearLvl as YearLevel
            " . $baseSql . "
            ORDER BY st.LName, st.FName
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";

        $stmtStud = $pdo->prepare($dataSql);
        foreach ($paramsStud as $key => $value) {
            $stmtStud->bindValue($key, $value);
        }
        $stmtStud->execute();
        $rowsStud = $stmtStud->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rowsStud as $row) {
            $studentName = trim(($row['FName'] ?? '') . ' ' . ($row['LName'] ?? ''));

            $results[] = [
                'match_type'   => 'student',
                'student_id'   => (int)$row['StudID'],
                'case_id'      => null,
                'case_number'  => null,
                'student_name' => $studentName,
                'grade'        => $row['YearLevel'] ?? '',
                'primary_issue'=> '',
                'status'       => 'No Active Case',
                'priority'     => '',
                'counselor'    => '',
            ];
        }
    } else {
        // CASE RESULTS
            $baseSql = "
            FROM cases c
            INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
            INNER JOIN student st ON sg.StudID = st.StudID
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN users u ON c.assigned_to = u.UserID
            LEFT JOIN case_counselors cc ON c.case_id = cc.case_id AND cc.removed_date IS NULL
            LEFT JOIN users cc_u ON cc.UserID = cc_u.UserID
            WHERE 1=1
        ";

        $params = [];

        if ($q !== '') {
            $baseSql .= " AND (
                c.case_number LIKE :t1
                OR st.FName LIKE :t2
                OR st.LName LIKE :t3
                OR st.SchoolID LIKE :t4
                OR c.presenting_issue LIKE :t5
                OR c.title LIKE :t6
                OR CONCAT(st.FName, ' ', st.LName) LIKE :t7
            )";
            $params[':t1'] = $like;
            $params[':t2'] = $like;
            $params[':t3'] = $like;
            $params[':t4'] = $like;
            $params[':t5'] = $like;
            $params[':t6'] = $like;
            $params[':t7'] = $like;
        }

        if ($caseStatus === 'active') {
            $baseSql .= " AND c.status_id IS NOT NULL AND (cs.status_name IS NULL OR TRIM(cs.status_name) = '' OR cs.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))";
        } elseif ($caseStatus === 'closed') {
            $baseSql .= " AND cs.status_name = 'Closed'";
        }

        if ($counselorFilter === 'me') {
            $baseSql .= " AND c.assigned_to = :uid";
            $params[':uid'] = (int)$currentUser;
        }

        // Note: Grade filtering disabled (YearLevel not present in schema)

        $countSql = "SELECT COUNT(*) " . $baseSql;
        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $dataSql = "
            SELECT
                c.case_id,
                c.case_number,
                c.title,
                c.presenting_issue,
                c.assigned_to,
                st.StudID,
                st.SchoolID,
                st.FName,
                st.LName,
                st.YearLvl as YearLevel,
                cs.status_name,
                pl.priority_name,
                COALESCE(CONCAT(u.FirstName, ' ', u.LastName), CONCAT(cc_u.FirstName, ' ', cc_u.LastName)) AS counselor_name
            " . $baseSql . "
            ORDER BY c.case_opened_date DESC, c.case_id DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";

        $stmt = $pdo->prepare($dataSql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $studentName = trim(($row['FName'] ?? '') . ' ' . ($row['LName'] ?? ''));
            $issue       = $row['presenting_issue'] ?: ($row['title'] ?? '');

            $results[] = [
                'match_type'   => 'case',
                'student_id'   => (int)$row['StudID'],
                'case_id'      => (int)$row['case_id'],
                'case_number'  => $row['case_number'],
                'student_name' => $studentName,
                'grade'        => $row['YearLevel'] ?? '',
                'primary_issue'=> $issue,
                'status'       => $row['status_name'] ?? '',
                'priority'     => $row['priority_name'] ?? '',
                'counselor'    => $row['counselor_name'] ?? '',
                'assigned_to'  => (int)($row['assigned_to'] ?? 0),
            ];
        }
    }

    $totalPages = $perPage > 0 ? (int)max(1, ceil($total / $perPage)) : 1;

    $durationMs = (microtime(true) - $startTime) * 1000.0;
    // Use centralized logger to avoid schema mismatch issues
    $payload = [
        'q'            => $q,
        'case_status'  => $caseStatus,
        'counselor'    => $counselorFilter,
        'grade'        => $gradeFilter,
        'page'         => $page,
        'per_page'     => $perPage,
        'result_count' => $total,
        'duration_ms'  => $durationMs,
    ];
    // Store minimal metadata using helper (details may be ignored by helper implementation)
    logActivity('global_search', 'search', null, json_encode($payload));

    echo json_encode([
        'success' => true,
        'current_user_id' => (int)$currentUser,
        'user_role' => $role,
        'results' => $results,
        'meta'    => [
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('GC global search error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred while performing the search.',
    ]);
}
