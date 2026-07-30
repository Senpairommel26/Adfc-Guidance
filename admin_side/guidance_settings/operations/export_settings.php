<?php
require_once __DIR__ . '/../../../config.php';

if (!isAdmin()) {
	http_response_code(403);
	header('Content-Type: application/json');
	echo json_encode(['success' => false, 'message' => 'Forbidden']);
	exit();
}

try {
	if (!$pdo instanceof PDO) {
		throw new RuntimeException('Database connection not available');
	}

	$stmt = $pdo->query('SELECT setting_key, setting_value, description, category, updated_by, updated_at FROM guidance_settings ORDER BY category, setting_id');
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	header('Content-Type: application/json');
	header('Content-Disposition: attachment; filename="guidance_settings.json"');
	echo json_encode([
		'exported_at' => date('c'),
		'count' => count($rows),
		'settings' => $rows
	], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
	error_log('export_settings.php error: ' . $e->getMessage());
	http_response_code(500);
	header('Content-Type: application/json');
	echo json_encode(['success' => false, 'message' => 'Failed to export settings']);
}

