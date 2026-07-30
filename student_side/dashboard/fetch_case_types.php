<?php
require_once '../../config.php';

global $pdo;
if (!isset($pdo)) {
    $pdo = getDB();
}

header('Content-Type: application/json');

try {
    $stmt = $pdo->query('SELECT case_type_id, type_name FROM case_types ORDER BY type_name');
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $types]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
