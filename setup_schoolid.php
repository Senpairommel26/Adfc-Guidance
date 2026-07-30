<?php
require_once 'config.php';

try {
    $pdo = getDB();
    
    // Check if SchoolID column exists
    $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'SchoolID'");
    
    if ($checkColumn->rowCount() == 0) {
        echo "Adding SchoolID column to users table...<br>";
        $pdo->exec("ALTER TABLE users ADD COLUMN SchoolID VARCHAR(50) DEFAULT NULL AFTER Username");
        $pdo->exec("ALTER TABLE users ADD INDEX idx_schoolid (SchoolID)");
        echo "✓ SchoolID column added successfully!<br><br>";
    } else {
        echo "✓ SchoolID column already exists<br><br>";
    }
    
    echo "<strong>Setup complete!</strong><br>";
    echo "You can now:<br>";
    echo "1. Register with a custom username<br>";
    echo "2. Login using that username<br>";
    echo "3. Your profile will link to student records via SchoolID<br><br>";
    echo "<a href='index.php'>Go to Home</a>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
