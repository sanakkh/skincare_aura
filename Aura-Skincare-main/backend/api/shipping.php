<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT * FROM shipping_rates ORDER BY wilaya_name ASC");
    echo json_encode(["success" => true, "rates" => $stmt->fetchAll()]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action)) {
    $user_id = $data->user_id ?? null;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user || ($user['role'] !== 'Admin' && $user['role'] !== 'Supervisor')) {
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit();
    }

    if ($data->action === 'update') {
        $stmt = $pdo->prepare("UPDATE shipping_rates SET price = ? WHERE id = ?");
        if ($stmt->execute([$data->price, $data->id])) {
            echo json_encode(["success" => true, "message" => "تم تحديث سعر الشحن"]);
        } else {
            echo json_encode(["success" => false, "message" => "فشل التحديث"]);
        }
    }
}
?>
