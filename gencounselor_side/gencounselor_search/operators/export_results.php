<?php
require_once '../../../config.php';

$role = strtolower($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? ''));
if (!isLoggedIn() || !in_array($role, ['general counselor', 'senior counselor', 'admin'], true)) {
    http_response_code(403);
    echo 'Access denied';
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo 'Method not allowed';
    exit();
}

$currentUser = $_SESSION['user_id'] ?? ($_SESSION['UserID'] ?? null);
if (!$currentUser) {
    http_response_code(400);
    echo 'Invalid session user';
    exit();
}

$qRaw = isset($_GET['q']) ? $_GET['q'] : '';
$qRaw = is_string($qRaw) ? $qRaw : '';
$q = trim($qRaw);

if ($q === '') {
    http_response_code(400);
    echo 'Please provide a search term before exporting results.';
    exit();
}

$caseStatus      = isset($_GET['case_status']) ? $_GET['case_status'] : 'all';
$counselorFilter = isset($_GET['counselor']) ? $_GET['counselor'] : 'all';
$gradeFilter     = isset($_GET['grade']) ? $_GET['grade'] : 'all';

$maxExport = 1000;

try {
    $termSanitized = sanitizeInput($q);
    $like = '%' . $termSanitized . '%';

    header('Content-Type: text/csv; charset=utf-8');
    $filename = 'gc_search_export_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    if (!$out) {
        throw new RuntimeException('Failed to open output stream');
    }

    fputcsv($out, [
        'Match Type',
        'Case Number',
        'Student Name',
        'Student ID',
        'Grade',
        'Primary Issue',
        'Status',
        'Priority',
        'Assigned Counselor',
    ]);

    if ($caseStatus === 'students') {
        $baseSql = "
            FROM student_guidance s
            WHERE (
                s.FName LIKE :t1
                OR s.LName LIKE :t2
                OR s.SchoolID LIKE :t3
            )
                            AND NOT EXISTS (
                                SELECT 1
                                FROM cases c2
                                LEFT JOIN case_statuses cs2 ON c2.status_id = cs2.status_id
                                WHERE c2.StudID = s.StudID
                                AND (cs2.status_name IS NULL OR TRIM(cs2.status_name) = '' OR cs2.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))
                        )
        ";

        $paramsStud = [
            ':t1' => $like,
            ':t2' => $like,
            ':t3' => $like,
        ];

        $dataSql = "
            SELECT
                s.StudID,
                s.SchoolID,
                s.FName,
                s.LName
            " . $baseSql . "
            ORDER BY s.LName, s.FName
            LIMIT " . (int)$maxExport . "
        ";

        $stmtStud = $pdo->prepare($dataSql);
        foreach ($paramsStud as $key => $value) {
            $stmtStud->bindValue($key, $value);
        }
        $stmtStud->execute();
        $rowsStud = $stmtStud->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rowsStud as $row) {
            $studentName = trim(($row['FName'] ?? '') . ' ' . ($row['LName'] ?? ''));

            fputcsv($out, [
                'Student',
                '',
                $studentName,
                $row['StudID'] ?? '',
                '',
                '',
                'No Active Case',
                '',
                '',
            ]);
        }
    } else {
        $baseSql = "
            FROM cases c
            INNER JOIN student_guidance s ON c.StudGuidance_ID = s.StudGuidance_ID
            LEFT JOIN case_statuses cs ON c.status_id = cs.status_id
            LEFT JOIN priority_levels pl ON c.priority_id = pl.priority_id
            LEFT JOIN staff_profiles sp ON c.assigned_to = sp.UserID
            WHERE (
                c.case_number LIKE :t1
                OR s.FName LIKE :t2
                OR s.LName LIKE :t3
                OR s.SchoolID LIKE :t4
                OR c.presenting_issue LIKE :t5
                OR c.title LIKE :t6
            )
        ";

        $params = [
            ':t1' => $like,
            ':t2' => $like,
            ':t3' => $like,
            ':t4' => $like,
            ':t5' => $like,
            ':t6' => $like,
        ];

        if ($caseStatus === 'active') {
            $baseSql .= " AND (cs.status_name IS NULL OR TRIM(cs.status_name) = '' OR cs.status_name IN ('Active', 'Follow-up Needed', 'Pending Closure'))";
        } elseif ($caseStatus === 'closed') {
            $baseSql .= " AND cs.status_name = 'Closed'";
        }

        if ($counselorFilter === 'me') {
            $baseSql .= ' AND c.assigned_to = :uid';
            $params[':uid'] = (int)$currentUser;
        }

        // Grade filtering disabled (no YearLevel column)

        $dataSql = "
            SELECT
                c.case_number,
                c.title,
                c.presenting_issue,
                s.StudID,
                s.SchoolID,
                s.FName,
                s.LName,
                cs.status_name,
                pl.priority_name,
                CONCAT(sp.FName, ' ', sp.LName) AS counselor_name
            " . $baseSql . "
            ORDER BY c.case_opened_date DESC, c.case_id DESC
            LIMIT " . (int)$maxExport . "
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

            fputcsv($out, [
                'Case',
                $row['case_number'] ?? '',
                $studentName,
                $row['StudID'] ?? '',
                '',
                $issue,
                $row['status_name'] ?? '',
                $row['priority_name'] ?? '',
                $row['counselor_name'] ?? '',
            ]);
        }
    }

    fclose($out);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('GC export_results error: ' . $e->getMessage());
    echo 'A database error occurred while exporting results.';
}

