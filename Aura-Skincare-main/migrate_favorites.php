<?php
header("Content-Type: application/json");
require_once 'backend/config.php';

try {
    // 1. Make user_id nullable
    $pdo->exec("ALTER TABLE favorites MODIFY user_id INT(11) NULL");
    
    // 2. Add session_id if not exists
    $stmt = $pdo->query("SHOW COLUMNS FROM favorites LIKE 'session_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE favorites ADD COLUMN session_id VARCHAR(100) NULL AFTER user_id");
        $message = "Migration successful: Added session_id and made user_id nullable.";
    } else {
        $message = "Migration successful: user_id is now nullable. session_id already exists.";
    }
    
    echo json_encode(["success" => true, "message" => $message]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Migration failed: " . $e->getMessage()]);
}
?>
