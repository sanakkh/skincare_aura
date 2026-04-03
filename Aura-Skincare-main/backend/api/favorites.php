<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php';

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { jsonResponse([], 200); }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $user_id = $_GET['user_id'] ?? null;
        $session_id = $_GET['session_id'] ?? null;
        
        if($user_id && $user_id !== 'null') {
            $stmt = $pdo->prepare("SELECT p.* FROM favorites f JOIN products p ON f.product_id = p.id WHERE f.user_id = ?");
            $stmt->execute([$user_id]);
        } else if($session_id) {
            $stmt = $pdo->prepare("SELECT p.* FROM favorites f JOIN products p ON f.product_id = p.id WHERE f.session_id = ?");
            $stmt->execute([$session_id]);
        } else {
            jsonResponse(["success" => false, "message" => "Unauthorized"], 401);
        }
        jsonResponse(["success" => true, "favorites" => $stmt->fetchAll()]);
    } catch (PDOException $e) {
        jsonResponse(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
    }
}

$data = json_decode(file_get_contents("php://input"));
if($data && isset($data->action)) {
    try {
        $user_id = $data->user_id ?? null;
        $session_id = $data->session_id ?? null;

        if($data->action === 'toggle') {
            $product_id = $data->product_id;
            
            if($user_id && $user_id !== 'null') {
                $stmt = $pdo->prepare("SELECT id FROM favorites WHERE product_id = ? AND user_id = ?");
                $stmt->execute([$product_id, $user_id]);
                $item = $stmt->fetch();
                if($item) {
                    $pdo->prepare("DELETE FROM favorites WHERE id = ?")->execute([$item['id']]);
                    jsonResponse(["success" => true, "status" => "removed"]);
                } else {
                    $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)")->execute([$user_id, $product_id]);
                    jsonResponse(["success" => true, "status" => "added"]);
                }
            } else if($session_id) {
                $stmt = $pdo->prepare("SELECT id FROM favorites WHERE product_id = ? AND session_id = ?");
                $stmt->execute([$product_id, $session_id]);
                $item = $stmt->fetch();
                if($item) {
                    $pdo->prepare("DELETE FROM favorites WHERE id = ?")->execute([$item['id']]);
                    jsonResponse(["success" => true, "status" => "removed"]);
                } else {
                    $pdo->prepare("INSERT INTO favorites (session_id, product_id) VALUES (?, ?)")->execute([$session_id, $product_id]);
                    jsonResponse(["success" => true, "status" => "added"]);
                }
            }
        }
    } catch (PDOException $e) {
        jsonResponse(["success" => false, "message" => "Database error: " . $e->getMessage()], 500);
    }
    jsonResponse(["success" => false, "message" => "Action not found"], 400);
}
jsonResponse(["success" => false, "message" => "No data"], 400);
?>
