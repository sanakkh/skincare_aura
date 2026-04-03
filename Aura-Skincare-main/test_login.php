<?php
require_once 'backend/config.php';

$email = 'admin@skincare.com';
$password = 'password';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

$result = [
    "user_found" => !!$user,
    "email" => $email,
    "role" => $user['role'] ?? 'N/A',
];

if ($user) {
    $result["hash_in_db"] = $user['password'];
    $result["verify_test"] = password_verify($password, $user['password']);
    
    // Check for spaces
    $result["email_length"] = strlen($user['email']);
    $result["password_hash_length"] = strlen($user['password']);
}

echo json_encode($result);
?>
