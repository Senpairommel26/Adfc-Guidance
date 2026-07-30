<?php
require_once '../config.php';
header('Content-Type: application/json');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$debugEnabled = isset($_GET['debug']) && $_GET['debug'] === '1';
$debug = [];
if ($q === '') {
    echo json_encode(['success' => false, 'results' => [], 'message' => 'No search term provided.', 'debug' => $debugEnabled ? ['reason' => 'empty q'] : null]);
    exit;
}

try {
    $pdo = getDB();
    $like = "%$q%";

    $debug['q'] = $q;
    $debug['isNumeric'] = ctype_digit($q);

    if (ctype_digit($q)) {
        // Numeric query: prefer exact StudID match, also allow SchoolID partial
        $stmt = $pdo->prepare("SELECT StudID, SchoolID, FName, LName, MName, ExtName, YearLvl AS YearLevel, Course AS Program, EmailAddr FROM student WHERE StudID = ? OR SchoolID LIKE ? LIMIT 10");
        $stmt->execute([$q, $like]);
    } else {
        // Text query: match SchoolID or name parts
        $stmt = $pdo->prepare("SELECT StudID, SchoolID, FName, LName, MName, ExtName, YearLvl AS YearLevel, Course AS Program, EmailAddr FROM student WHERE SchoolID LIKE ? OR FName LIKE ? OR LName LIKE ? OR MName LIKE ? LIMIT 10");
        $stmt->execute([$like, $like, $like, $like]);
    }
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $debug['resultCount'] = is_array($results) ? count($results) : 0;
    error_log('student_autosuggest q=' . $q . ' results=' . $debug['resultCount']);

    $payload = ['success' => true, 'results' => $results];
    if ($debugEnabled) {
        $payload['debug'] = $debug;
    }
    echo json_encode($payload);
} catch (PDOException $e) {
    error_log('student_autosuggest error q=' . $q . ' msg=' . $e->getMessage());
    $payload = ['success' => false, 'results' => [], 'message' => $e->getMessage()];
    if ($debugEnabled) {
        $payload['debug'] = $debug;
    }
    echo json_encode($payload);
}
