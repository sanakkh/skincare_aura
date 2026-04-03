<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT * FROM companies ORDER BY name ASC");
    echo json_encode(["success" => true, "companies" => $stmt->fetchAll()]);
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action)) {
    $user_id = $data->user_id ?? null;
    if(!$user_id) { echo json_encode(["success"=>false, "message"=>"Unauthorized"]); exit(); }

    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user || ($user['role'] !== 'Admin' && $user['role'] !== 'Supervisor')) {
        echo json_encode(["success" => false, "message" => "غير مصرح لك"]);
        exit();
    }

    $action = $data->action;

    if ($action === 'add') {
        $name = $data->name;
        $desc = $data->description;
        $stmt = $pdo->prepare("INSERT INTO companies (name, description) VALUES (?, ?)");
        if ($stmt->execute([$name, $desc])) {
            echo json_encode(["success" => true, "message" => "تمت إضافة الشركة بنجاح"]);
        } else {
            echo json_encode(["success" => false, "message" => "فشل الإضافة"]);
        }
    } elseif ($action === 'update') {
        $id = $data->id;
        $name = $data->name;
        $desc = $data->description;
        $stmt = $pdo->prepare("UPDATE companies SET name = ?, description = ? WHERE id = ?");
        if ($stmt->execute([$name, $desc, $id])) {
            echo json_encode(["success" => true, "message" => "تم تحديث بيانات الشركة"]);
        } else {
            echo json_encode(["success" => false, "message" => "فشل التحديث"]);
        }
    } elseif ($action === 'delete') {
        $id = $data->id;
        $stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
        if ($stmt->execute([$id])) {
            echo json_encode(["success" => true, "message" => "تم حذف الشركة بنجاح"]);
        } else {
            echo json_encode(["success" => false, "message" => "فشل الحذف"]);
        }
    }
}
?>
