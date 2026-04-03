<?php
// اختبار الاتصال بقاعدة البيانات
header('Content-Type: application/json; charset=UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'config.php';

try {
    // اختبر الجداول الأساسية
    $products = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch();
    $cart = $pdo->query("SELECT COUNT(*) as count FROM cart")->fetch();
    $users = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch();
    
    echo json_encode([
        "success" => true,
        "database" => "Connected Successfully",
        "db_name" => "skincare_db",
        "counts" => [
            "products" => $products['count'],
            "cart" => $cart['count'],
            "users" => $users['count']
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>
