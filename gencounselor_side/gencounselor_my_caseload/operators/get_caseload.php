<?php
require_once '../../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'General Counselor')) {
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

$search   = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$priority = isset($_GET['priority']) ? sanitizeInput($_GET['priority']) : 'all';
$status   = isset($_GET['status']) ? sanitizeInput($_GET['status']) : 'all';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$limit  = 25;
$offset = ($page - 1) * $limit;

try {
    $baseSql = "
        FROM cases c
        INNER JOIN student_guidance sg ON c.StudGuidance_ID = sg.StudGuidance_ID
        INNER JOIN student st ON sg.StudID = st.StudID
        LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
        LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
        WHERE c.assigned_to = :uid
    ";

    $params = [
        ':uid' => (int)$currentUser,
    ];

    if ($search !== '') {
        $baseSql .= " AND (
            c.case_number LIKE :search_case
            OR st.FName LIKE :search_name
            OR st.LName LIKE :search_name
            OR st.SchoolID LIKE :search_school
            OR c.presenting_issue LIKE :search_issue
            OR CONCAT(st.FName, ' ', st.LName) LIKE :search_full
        )";
        $like = '%' . $search . '%';
        $params[':search_case']   = $like;
        $params[':search_name']   = $like;
        $params[':search_school'] = $like;
        $params[':search_issue']  = $like;
        $params[':search_full']   = $like;
    }

    if ($priority !== 'all') {
        $baseSql .= " AND pl.priority_name = :priority_name";
        $params[':priority_name'] = ucfirst(strtolower($priority));
    }

    if ($status !== 'all') {
        if ($status === 'closed') {
            $baseSql .= " AND cs.status_name = 'Closed'";
        } elseif ($status === 'open') {
            // Treat 'open' as any non-closed status (Active)
            $baseSql .= " AND (cs.status_name IS NULL OR cs.status_name != 'Closed')";
        }
    }

    $countSql  = "SELECT COUNT(c.case_id) " . $baseSql;
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalCases = (int)$countStmt->fetchColumn();
    $totalPages = $totalCases > 0 ? (int)ceil($totalCases / $limit) : 1;

    $casesSql = "
        SELECT
            c.case_id,
            c.case_number,
            c.title,
            c.presenting_issue,
            c.updated_at,
            c.case_opened_date,
            st.YearLvl AS year_level,
            CONCAT(st.FName, ' ', st.LName) AS student_name,
            pl.priority_name,
            cs.status_name
        " . $baseSql . "
        ORDER BY c.updated_at DESC, c.case_opened_date DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($casesSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $cases = [];
    foreach ($rows as $row) {
        $cases[] = [
            'case_id'         => (int)$row['case_id'],
            'case_number'     => $row['case_number'],
            'title'           => $row['title'],
            'presenting_issue'=> $row['presenting_issue'],
            'updated_at'      => $row['updated_at'],
            'case_opened_date'=> $row['case_opened_date'],
            'year_level'      => $row['year_level'],
            'student_name'    => $row['student_name'],
            'priority_name'   => $row['priority_name'],
            'status_name'     => $row['status_name'],
        ];
    }

    echo json_encode([
        'success'    => true,
        'cases'      => $cases,
        'pagination' => [
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'totalCases'  => $totalCases,
            'perPage'     => $limit,
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('GC get_caseload error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred while fetching caseload.',
    ]);
}
