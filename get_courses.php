<?php
require_once 'config.php';

echo "=== DISTINCT COURSES ===\n";
$stmt = $pdo->query('SELECT DISTINCT Course FROM students ORDER BY Course');
foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $course) {
    echo $course . "\n";
}

echo "\n=== DISTINCT YEAR LEVELS ===\n";
$stmt = $pdo->query('SELECT DISTINCT YearLevel FROM students ORDER BY YearLevel');
foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $year) {
    echo $year . "\n";
}
