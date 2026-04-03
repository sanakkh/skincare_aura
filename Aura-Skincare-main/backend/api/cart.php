<?php
session_start(); // ✅ تفعيل الجلسة لكل زائر

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../config.php'; // الاتصال بقاعدة البيانات

// دالة للرد على المستخدم
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}

// التعامل مع طلب OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { 
    http_response_code(200); 
    exit(); 
}

// إنشاء السلة في session إذا لم تكن موجودة
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = []; // مصفوفة: product_id => quantity

// 1️⃣ GET: جلب السلة
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_GET['user_id'] ?? null;
    $session_id = $_GET['session_id'] ?? null;
    $cart = [];

    if($user_id) {
        // مستخدم مسجل → نقرأ من قاعدة البيانات
        $stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity as quantity, p.name, p.price, p.image, p.brand, p.category, p.quantity as stock_quantity, p.id as id
                               FROM cart c 
                               JOIN products p ON c.product_id = p.id 
                               WHERE c.user_id = ?");
        $stmt->execute([$user_id]);
        $cart = $stmt->fetchAll();
    } else if($session_id) {
        // زائر → نقرأ من قاعدة البيانات باستخدام session_id
        $stmt = $pdo->prepare("SELECT c.id as cart_id, c.quantity as quantity, p.name, p.price, p.image, p.brand, p.category, p.quantity as stock_quantity, p.id as id
                               FROM cart c 
                               JOIN products p ON c.product_id = p.id 
                               WHERE c.session_id = ?");
        $stmt->execute([$session_id]);
        $cart = $stmt->fetchAll();
    }

    jsonResponse(["success" => true, "cart" => $cart]);
}

// 2️⃣ POST: إضافة/حذف/تعديل السلة
$data = json_decode(file_get_contents("php://input"));
if($data && isset($data->action)) {
    $user_id = $data->user_id ?? null;
    $session_id = $data->session_id ?? null;

    // ➕ إضافة منتج
    if($data->action === 'add') {
        $product_id = $data->product_id;
        $quantity = isset($data->quantity) ? intval($data->quantity) : 1;

        if($user_id) {
            // مستخدم مسجل → DB
            $stmt = $pdo->prepare("SELECT * FROM cart WHERE product_id = ? AND user_id = ?");
            $stmt->execute([$product_id, $user_id]);
            $item = $stmt->fetch();

            if($item) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$quantity, $item['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $product_id, $quantity]);
            }
        } else if($session_id) {
            // زائر → DB مع session_id
            $stmt = $pdo->prepare("SELECT * FROM cart WHERE product_id = ? AND session_id = ?");
            $stmt->execute([$product_id, $session_id]);
            $item = $stmt->fetch();

            if($item) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$quantity, $item['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$session_id, $product_id, $quantity]);
            }
        }

        jsonResponse(["success" => true, "message" => "تمت إضافة المنتج للسلة"]);
    }

    // 🗑 إزالة منتج
    else if($data->action === 'remove') {
        $cart_id = $data->cart_id;
        
        if($user_id) {
            // مستخدم مسجل: نتأكد أن السجل ملكه
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
        } else {
            // زائر: نحذف بـ cart_id مباشرة (cart_id فريد)
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
            $stmt->execute([$cart_id]);
        }
        jsonResponse(["success" => true, "message" => "تم حذف المنتج من السلة"]);
    }

    // 🔄 تعديل الكمية
    else if($data->action === 'update_qty') {
        $cart_id = $data->cart_id;
        $qty = intval($data->quantity);

        if($qty <= 0) {
            // حذف المنتج إذا كانت الكمية صفر أو أقل
            $pdo->prepare("DELETE FROM cart WHERE id = ?")->execute([$cart_id]);
        } else {
            // تحديث الكمية بـ cart_id مباشرة
            $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$qty, $cart_id]);
        }

        jsonResponse(["success" => true]);
    }

    // 🔄 مزامنة السلة عند تسجيل الدخول (نقل من session_id إلى user_id)
    else if($data->action === 'sync' && $user_id && $session_id) {
        try {
            // جلب منتجات السلة من session_id
            $stmt = $pdo->prepare("SELECT id, product_id, quantity FROM cart WHERE session_id = ?");
            $stmt->execute([$session_id]);
            $items = $stmt->fetchAll();

            foreach($items as $item) {
                // التحقق من وجود المنتج في سلة المستخدم
                $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$user_id, $item['product_id']]);
                $existing = $stmt->fetch();

                if($existing) {
                    // تحديث الكمية إذا كانت موجودة
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $existing['id']]);
                } else {
                    // إضافة المنتج للسلة إذا لم يكن موجوداً
                    $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $item['product_id'], $item['quantity']]);
                }
            }

            // حذف منتجات session_id بعد المزامنة
            $pdo->prepare("DELETE FROM cart WHERE session_id = ?")->execute([$session_id]);

            jsonResponse(["success" => true, "message" => "تم مزامنة السلة بنجاح"]);
        } catch (Exception $e) {
            jsonResponse(["success" => false, "message" => "خطأ في مزامنة السلة"], 500);
        }
    } else {
        // لم يتم تمرير action معروف
        jsonResponse(["success" => false, "message" => "Invalid action"], 400);
    }
} else {
    // لا توجد بيانات POST
    jsonResponse(["success" => false, "message" => "No data received"], 400);
}
?>