<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

$role = $_GET['role'] ?? 'Member';

if ($role !== 'Admin' && $role !== 'Supervisor') {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit();
}

try {
    $productsCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $companiesCount = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
    $usersCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Member'")->fetchColumn();
    $activeSubs = $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'Active'")->fetchColumn();
    $proSubs = $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE package = 'Pro'")->fetchColumn();

    echo json_encode([
        "success" => true,
        "stats" => [
            "products" => $productsCount,
            "companies" => $companiesCount,
            "users" => $usersCount,
            "active_subs" => $activeSubs,
            "pro_subs" => $proSubs
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Error fetching stats"]);
}
?>
