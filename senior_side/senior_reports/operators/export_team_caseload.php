<?php
require_once '../../../config.php';

if (!isLoggedIn() || (($_SESSION['user_role'] ?? ($_SESSION['Role'] ?? '')) !== 'Senior Counselor')) {
    http_response_code(403);
    echo 'Unauthorized';
    exit();
}

$currentUser = $_SESSION['user_id'];

$format    = isset($_GET['format']) ? strtolower($_GET['format']) : 'csv';
$startDate = isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])
    ? $_GET['start_date']
    : date('Y-01-01');
$endDate   = isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])
    ? $_GET['end_date']
    : date('Y-m-d');
$counselor = $_GET['counselor_id'] ?? 'all';

// Build query for caseload summary
$params = [
    ':start' => $startDate,
    ':end'   => $endDate,
];

$sql = "
    SELECT 
        c.case_number,
        st.FName,
        st.LName,
        pl.priority_name,
        cs.status_name,
        c.case_opened_date,
        u.Username AS counselor_name
    FROM cases c
    LEFT JOIN student_guidance sg       ON c.StudGuidance_ID = sg.StudGuidance_ID
    LEFT JOIN student st               ON sg.StudID = st.StudID
    LEFT JOIN priority_levels pl       ON c.priority_id = pl.priority_id
    LEFT JOIN case_statuses cs         ON c.status_id = cs.status_id
    LEFT JOIN guidance_users u         ON c.assigned_to = u.UserID
    WHERE c.case_opened_date BETWEEN :start AND :end
";

if ($counselor !== 'all' && $counselor !== '' && $counselor !== null) {
    $sql .= " AND c.assigned_to = :cid";
    $params[':cid'] = (int)$counselor;
}

$sql .= " ORDER BY c.case_opened_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fileName = 'team_caseload_' . $startDate . '_to_' . $endDate . '.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// Header row
fputcsv($out, ['Case Number', 'Student Name', 'Priority', 'Status', 'Opened Date', 'Counselor']);

foreach ($rows as $row) {
    $studentName = trim(($row['FName'] ?? '') . ' ' . ($row['LName'] ?? ''));
    fputcsv($out, [
        $row['case_number'],
        $studentName,
        $row['priority_name'],
        $row['status_name'],
        $row['case_opened_date'],
        $row['counselor_name'],
    ]);
}

fclose($out);
exit();
