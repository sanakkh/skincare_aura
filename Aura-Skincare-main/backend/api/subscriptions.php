<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    $action = $_GET['action'] ?? null;

    if ($action === 'all' && isset($_GET['admin_id'])) {
        $admin_id = $_GET['admin_id'];
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$admin_id]);
        $user = $stmt->fetch();
        if($user && ($user['role'] === 'Admin' || $user['role'] === 'Supervisor')) {
            $stmt = $pdo->query("SELECT s.*, u.name as user_name, u.email as user_email FROM subscriptions s JOIN users u ON s.user_id = u.id ORDER BY s.id DESC");
            echo json_encode(["success" => true, "subscriptions" => $stmt->fetchAll()]);
        } else {
            echo json_encode(["success" => false]);
        }
        exit();
    }

    if ($user_id) {
        $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$user_id]);
        $sub = $stmt->fetch();
        
        $needs_alert = false;
        if ($sub && $sub['status'] === 'Active') {
            $end = new DateTime($sub['end_date']);
            $now = new DateTime();
            $diff = $now->diff($end);
            if ($diff->invert === 0 && $diff->days <= 3) {
                $needs_alert = true;
            } else if ($diff->invert === 1) {
                // Background actual expiration could happen via cron job, doing it lazily here
                $pdo->prepare("UPDATE subscriptions SET status = 'Expired' WHERE id = ?")->execute([$sub['id']]);
                $sub['status'] = 'Expired';
            }
        }
        
        echo json_encode(["success" => true, "subscription" => $sub, "alert_expiry" => $needs_alert]);
    }
    exit();
}

$data = json_decode(file_get_contents("php://input"));
if ($data && isset($data->action) && $data->action === 'subscribe') {
    $user_id = $data->user_id;
    $type = $data->type;
    $package = $data->package ?? 'Basic';
    
    $price = 0;
    if ($package === 'Basic') $price = ($type==='Monthly')? 2000 : 20000;
    if ($package === 'Monthly Products') $price = ($type==='Monthly')? 5000 : 50000;
    if ($package === 'Pro') $price = ($type==='Monthly')? 8000 : 80000;
    
    $start_date = date('Y-m-d');
    $end_date = ($type === 'Monthly') ? date('Y-m-d', strtotime('+1 month')) : date('Y-m-d', strtotime('+1 year'));
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'Expired' WHERE user_id = ?");
        $stmt->execute([$user_id]);

        $stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, type, package, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, 'Active')");
        $stmt->execute([$user_id, $type, $package, $start_date, $end_date]);
        $sub_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("INSERT INTO payments (subscription_id, amount) VALUES (?, ?)");
        $stmt->execute([$sub_id, $price]);
        $pay_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("INSERT INTO receipts (user_id, payment_id, type) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $pay_id, "اشتراك $package ($type)"]);
        
        $pdo->commit();
        echo json_encode(["success" => true, "message" => "تم الاشتراك في باقة $package بنجاح"]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "حدث خطأ أثناء الاشتراك"]);
    }
}
?>
