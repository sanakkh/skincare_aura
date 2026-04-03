<?php
// backend/config.php - Set headers first before anything else
header('Content-Type: application/json; charset=UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', 0); // لا نعرض الأخطاء كـ HTML

$host = 'localhost';
$db   = 'skincare_db';  // اسم قاعدة البيانات الصحيح
$user = 'root'; // Default XAMPP/WAMP
$pass = ''; // Default XAMPP/WAMP
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     http_response_code(500);
     echo json_encode(["success" => false, "message" => "خطأ في الاتصال بقاعدة البيانات"]);
     exit;
}
?>
