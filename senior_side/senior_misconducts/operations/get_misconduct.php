<?php
// admin_side/misconducts/operations/get_misconduct.php
require_once '../../../config.php';
if (!isAdmin()) die(json_encode(['error'=>'Unauthorized']));
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM misconducts WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row) {
    echo json_encode($row);
} else {
    echo json_encode(['error'=>'Not found']);
}
