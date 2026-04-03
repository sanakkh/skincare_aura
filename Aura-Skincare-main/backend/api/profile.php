<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, address, role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        if ($user) {
            echo json_encode(["success" => true, "profile" => $user]);
        } else {
            echo json_encode(["success" => false, "message" => "المستخدم غير موجود"]);
        }
    }
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action) && $data->action === 'update') {
    $user_id = $data->user_id ?? null;
    $name = $data->name;
    $email = $data->email;
    $phone = $data->phone;
    $address = $data->address;
    
    if ($user_id) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
        if ($stmt->execute([$name, $email, $phone, $address, $user_id])) {
            echo json_encode(["success" => true, "message" => "تم تحديث البيانات بنجاح"]);
        } else {
            echo json_encode(["success" => false, "message" => "خطأ أثناء التحديث"]);
        }
    }
}
?>
