<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../config.php';

$data = json_decode(file_get_contents("php://input"));

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    $action = $_GET['action'] ?? null;
    if ($action === 'history' && $user_id) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll();
        
        foreach($orders as &$order) {
            $stmt = $pdo->prepare("SELECT oi.quantity, oi.price, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$order['id']]);
            $order['items'] = $stmt->fetchAll();
        }
        echo json_encode(["success" => true, "orders" => $orders]);
    }
    exit();
}

if ($data && isset($data->action) && $data->action === 'checkout') {
    $user_id = isset($data->user_id) && $data->user_id !== null ? $data->user_id : null;
    $guest_id = $data->session_id ?? null;
    
    $guest_name = $data->guest_name ?? ($data->name ?? null);
    $guest_email = $data->guest_email ?? ($data->email ?? null);
    $guest_phone = $data->guest_phone ?? ($data->phone ?? null);
    $guest_address = $data->guest_address ?? ($data->address ?? null);
    $wilaya = $data->wilaya ?? null;
    
    // Ensure one user logic
    if (!$user_id && !$guest_id) { echo json_encode(["success" => false, "message" => "سلة فارغة"]); exit(); }

    $query = "SELECT c.quantity, p.price, p.id as product_id, p.name FROM cart c JOIN products p ON c.product_id = p.id WHERE ";
    $params = [];
    if ($user_id) { $query .= "c.user_id = ?"; $params[] = $user_id; }
    else { $query .= "c.session_id = ?"; $params[] = $guest_id; }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    
    if (count($items) === 0) {
        echo json_encode(["success" => false, "message" => "السلة فارغة"]); exit();
    }
    
    $total = 0;
    foreach($items as $i) { $total += ($i['price'] * $i['quantity']); }

    // Shipping Fee
    $shipping_fee = $data->shipping_fee ?? 0;
    
    // Check for Pro Subscription
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND package = 'Pro' AND status = 'Active'");
        $stmt->execute([$user_id]);
        if ($stmt->fetchColumn() > 0) {
            $shipping_fee = 0; // Free shipping for Pro
        }
    }
    
    $total_with_shipping = $total + $shipping_fee;
    
    // Generate Tracking Code
    $tracking_code = 'AURA-' . strtoupper(bin2hex(random_bytes(3))); // e.g. AURA-A1B2C3
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, guest_name, guest_email, guest_phone, guest_address, total_amount, tracking_code, wilaya) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $guest_name, $guest_email, $guest_phone, $guest_address, $total_with_shipping, $tracking_code, $wilaya]);
        $order_id = $pdo->lastInsertId();
        
        foreach($items as $i) {
            // Add order items
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $i['product_id'], $i['quantity'], $i['price']]);
            
            // Decrement quantity (Stock management)
            $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $stmt->execute([$i['quantity'], $i['product_id']]);
        }
        
        // Clear cart
        if ($user_id) {
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);
        } else {
            $pdo->prepare("DELETE FROM cart WHERE session_id = ?")->execute([$guest_id]);
        }
        
        $pdo->commit();
        echo json_encode(["success" => true, "message" => "تم إرسال الطلب بنجاح", "order_id" => $order_id, "tracking_code" => $tracking_code]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "message" => "حدث خطأ أثناء معالجة الطلب: " . $e->getMessage()]);
    }
}
?>
