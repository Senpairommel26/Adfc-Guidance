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

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
if ($limit < 1) {
    $limit = 1;
} elseif ($limit > 50) {
    $limit = 50;
}

try {
    $sql = "
        SELECT created_at, new_values
        FROM activity_logs
        WHERE UserID = :uid AND action = 'global_search'
        ORDER BY created_at DESC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid', (int)$currentUser, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    foreach ($rows as $row) {
        $payload = [];
        if (isset($row['new_values'])) {
            $decoded = json_decode($row['new_values'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $items[] = [
            'term'        => $payload['q'] ?? '',
            'case_status' => $payload['case_status'] ?? 'all',
            'counselor'   => $payload['counselor'] ?? 'all',
            'grade'       => $payload['grade'] ?? 'all',
            'results'     => isset($payload['result_count']) ? (int)$payload['result_count'] : null,
            'duration_ms' => isset($payload['duration_ms']) && is_numeric($payload['duration_ms']) ? (float)$payload['duration_ms'] : null,
            'created_at'  => $row['created_at'] ?? '',
        ];
    }

    echo json_encode([
        'success' => true,
        'items'   => $items,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('GC recent_searches error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'A database error occurred while loading recent searches.',
    ]);
}
