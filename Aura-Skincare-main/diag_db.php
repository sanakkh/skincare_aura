<?php
require_once 'backend/config.php';
$stmt = $pdo->query("DESCRIBE favorites");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
