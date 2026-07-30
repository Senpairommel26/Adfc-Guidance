<?php
// admin_side/misconducts/operations/get_misconducts.php
require_once '../../../config.php';
if (!isAdmin() && !isSeniorCounselor()) die('Unauthorized');

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$course = isset($_GET['course']) ? trim($_GET['course']) : '';
$year = isset($_GET['year']) ? trim($_GET['year']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Base conditions
$where = "WHERE 1=1";
$params = [];

if ($search !== '') {
    $where .= " AND (s.SchoolID LIKE ? OR s.FName LIKE ? OR s.LName LIKE ? OR CONCAT(s.FName, ' ', s.LName) LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($course !== '') {
    $where .= " AND s.Course = ?";
    $params[] = $course;
}

if ($year !== '') {
    $where .= " AND s.YearLvl = ?";
    $params[] = $year;
}

// Count total
$countSql = "SELECT COUNT(*) FROM student s 
LEFT JOIN misconducts m ON s.SchoolID = m.student_id AND m.reason NOT LIKE '%Reported by peer (Case:%'
$where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$totalRows = $stmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// Get data - use subquery to handle potential duplicate misconduct records
$sql = "SELECT 
    s.SchoolID as student_id,
    CONCAT(s.FName, ' ', s.LName) as name,
    s.Course as course,
    s.YearLvl as year_level,
    COALESCE(latest_m.strikes, 0) as strikes,
    latest_m.reason,
    latest_m.date_recorded,
    latest_m.id as misconduct_id
FROM student s
LEFT JOIN (
    SELECT student_id, MAX(strikes) as strikes, reason, date_recorded, id
    FROM misconducts 
    WHERE reason NOT LIKE '%Reported by peer (Case:%'
    GROUP BY student_id
) latest_m ON s.SchoolID = latest_m.student_id
$where
ORDER BY s.LName, s.FName
LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="table-responsive">
    <table class="data-table misconducts-table" style="width:100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Course</th>
                <th>Year Level</th>
                <th>Strikes</th>
                <th>Reason</th>
                <th>Date Recorded</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
            <tr>
                <td colspan="8" style="text-align:center;padding:20px;color:#666;">No students found</td>
            </tr>
            <?php else: ?>
            <?php foreach ($rows as $row): ?>
            <?php $s = (int)($row['strikes'] ?? 0); $rclass = ($s >= 2 && $s <= 4) ? 'strike-' . $s : ''; ?>
            <tr class="<?= $rclass ?>">
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['course']) ?></td>
                <td><?= htmlspecialchars($row['year_level']) ?></td>
                <td style="text-align: center;"><strong><?= (int)$row['strikes'] ?></strong></td>
                <td><?= $row['reason'] ? htmlspecialchars($row['reason']) : '-' ?></td>
                <td><?= $row['date_recorded'] ? date('M d, Y h:i A', strtotime($row['date_recorded'])) : '-' ?></td>
                <td>
                    <button class="action-btn primary-btn add-strike-btn" 
                        data-student-id="<?= htmlspecialchars($row['student_id']) ?>"
                        data-name="<?= htmlspecialchars($row['name']) ?>"
                        data-course="<?= htmlspecialchars($row['course']) ?>"
                        data-year="<?= htmlspecialchars($row['year_level']) ?>">
                        <i class="fas fa-plus"></i> Add
                    </button>
                    <?php if ($s > 0): ?>
                    <button class="action-btn secondary-btn reduce-strike-btn" 
                        data-student-id="<?= htmlspecialchars($row['student_id']) ?>"
                        data-name="<?= htmlspecialchars($row['name']) ?>"
                        data-strikes="<?= $s ?>"
                        style="background:#6c757d;">
                        <i class="fas fa-minus"></i> Reduce
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination-container" style="display:flex; justify-content:center; margin-top:20px; gap:5px;">
    <?php if ($page > 1): ?>
        <button type="button" class="page-btn" onclick="loadTable(<?= $page - 1 ?>)">&laquo;</button>
    <?php endif; ?>
    
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <button type="button" class="page-btn <?= $i === $page ? 'active' : '' ?>" onclick="loadTable(<?= $i ?>)"><?= $i ?></button>
    <?php endfor; ?>
    
    <?php if ($page < $totalPages): ?>
        <button type="button" class="page-btn" onclick="loadTable(<?= $page + 1 ?>)">&raquo;</button>
    <?php endif; ?>
</div>
<style>
.page-btn {
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: #fff;
    cursor: pointer;
    border-radius: 4px;
}
.page-btn.active {
    background: #004aad;
    color: #fff;
    border-color: #004aad;
}
.page-btn:hover:not(.active) {
    background: #f0f0f0;
}
</style>
<?php endif; ?>
