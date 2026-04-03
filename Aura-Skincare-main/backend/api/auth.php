<?php
// backend/api/auth.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';

$data = json_decode(file_get_contents("php://input"));

if (!$data || !isset($data->action)) {
    echo json_encode(["success" => false, "message" => "No action specified"]);
    exit();
}

if ($data->action === 'register') {
    $name = trim($data->name);
    $email = trim($data->email);
    $password = password_hash($data->password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "البريد الإلكتروني مسجل مسبقاً"]);
        exit();
    }
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    if ($stmt->execute([$name, $email, $password])) {
        echo json_encode(["success" => true, "message" => "تم التسجيل بنجاح"]);
    } else {
        echo json_encode(["success" => false, "message" => "حدث خطأ أثناء التسجيل"]);
    }
} elseif ($data->action === 'login') {
    $email = trim($data->email);
    $password = $data->password;
    
    $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        unset($user['password']);
        echo json_encode(["success" => true, "user" => $user, "message" => "تم تسجيل الدخول بنجاح"]);
    } else {
        echo json_encode(["success" => false, "message" => "البريد الإلكتروني أو كلمة المرور غير صحيحة"]);
    }
} elseif ($data->action === 'add_user') {
    $admin_id = $data->admin_id;
    $new_name = trim($data->name);
    $new_email = trim($data->email);
    $new_pass = password_hash($data->password, PASSWORD_DEFAULT);
    $new_role = $data->role;

    // Verify requester is Admin
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();

    if (!$admin || $admin['role'] !== 'Admin') {
        echo json_encode(["success" => false, "message" => "غير مصرح لك بإضافة مستخدمين"]);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$new_name, $new_email, $new_pass, $new_role])) {
        echo json_encode(["success" => true, "message" => "تم إضافة المستخدم بنجاح"]);
    } else {
        echo json_encode(["success" => false, "message" => "فشل في إضافة المستخدم"]);
    }
} elseif ($data->action === 'update_user') {
    $admin_id = $data->admin_id;
    $target_id = $data->id;
    $new_name = trim($data->name);
    $new_email = trim($data->email);
    $new_role = $data->role;

    // Verify requester is Admin
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();

    if (!$admin || $admin['role'] !== 'Admin') {
        echo json_encode(["success" => false, "message" => "غير مصرح"]);
        exit();
    }

    $sql = "UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?";
    $params = [$new_name, $new_email, $new_role, $target_id];

    if (!empty($data->password)) {
        $sql = "UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?";
        $params = [$new_name, $new_email, $new_role, password_hash($data->password, PASSWORD_DEFAULT), $target_id];
    }

    $stmt = $pdo->prepare($sql);
    if ($stmt->execute($params)) {
        echo json_encode(["success" => true, "message" => "تم تحديث بيانات المستخدم"]);
    } else {
        echo json_encode(["success" => false, "message" => "فشل التحديث"]);
    }
}
?>
