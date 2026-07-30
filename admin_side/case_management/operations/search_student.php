<?php
// Set error handling before any output
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

session_start();

try {
    require_once '../../../config.php';

    $query = isset($_GET['q']) ? trim($_GET['q']) : '';
    if ($query === '') {
        echo json_encode(['status' => 'success', 'data' => []]);
        exit;
    }

    $isNumeric = ctype_digit($query);

    if ($isNumeric) {
        // For numeric queries, search in StudID and SchoolID more strictly
        $stmt = $pdo->prepare("SELECT 
                                st.StudID,
                                st.SchoolID,
                                CONCAT(st.LName, ', ', st.FName, ' ', COALESCE(st.MName, '')) as full_name,
                                st.YearLvl as YearLevel,
                                st.Course as Program,
                                sg.StudentPhone,
                                sg.GuardianName,
                                sg.GuardianPhone
                        FROM student st
                        LEFT JOIN student_guidance sg ON st.StudID = sg.StudID
                        WHERE (st.StudID LIKE ? OR st.SchoolID LIKE ?)
                        LIMIT 10");

        $searchTerm = $query . '%';
        $stmt->execute([$searchTerm, $searchTerm]);
    } else {
        // For non-numeric queries, search in names and other text fields
        $stmt = $pdo->prepare("SELECT 
                                st.StudID,
                                st.SchoolID,
                                CONCAT(st.LName, ', ', st.FName, ' ', COALESCE(st.MName, '')) as full_name,
                                st.YearLvl as YearLevel,
                                st.Course as Program,
                                sg.StudentPhone,
                                sg.GuardianName,
                                sg.GuardianPhone
                        FROM student st
                        LEFT JOIN student_guidance sg ON st.StudID = sg.StudID
                        WHERE (st.LName LIKE ? OR st.FName LIKE ? OR st.SchoolID LIKE ? OR st.StudID LIKE ?)
                        LIMIT 10");

        $searchTerm = '%' . $query . '%';
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'data' => $results
    ]);
} catch (PDOException $e) {
    // Log the error for server-side debugging
    error_log('[search_student.php] PDOException: ' . $e->getMessage());
    http_response_code(500);
    $resp = ['status' => 'error', 'message' => 'Database query failed'];
    if (isset($_GET['debug']) && $_GET['debug'] === '1') {
        $resp['debug'] = $e->getMessage();
    }
    echo json_encode($resp);
} catch (Exception $e) {
    error_log('[search_student.php] Exception: ' . $e->getMessage());
    http_response_code(500);
    $resp = ['status' => 'error', 'message' => 'An error occurred'];
    if (isset($_GET['debug']) && $_GET['debug'] === '1') {
        $resp['debug'] = $e->getMessage();
    }
    echo json_encode($resp);
}
?>
