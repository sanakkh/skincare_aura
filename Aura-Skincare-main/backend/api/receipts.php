<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
require_once '../config.php';

$user_id = $_GET['user_id'] ?? null;
$role = $_GET['role'] ?? 'Member';

if ($role === 'Admin' || $role === 'Supervisor') {
    $stats = [];
    $stats['users'] = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'Member'")->fetch()['total'];
    $stats['active_subs'] = $pdo->query("SELECT COUNT(*) as act FROM subscriptions WHERE status = 'Active'")->fetch()['act'];
    $stats['revenue'] = $pdo->query("SELECT SUM(amount) as rev FROM payments")->fetch()['rev'] ?? 0;
    
    $stats['companies'] = $pdo->query("SELECT COUNT(*) as total FROM companies")->fetch()['total'];
    $stats['products'] = $pdo->query("SELECT COUNT(*) as total FROM products")->fetch()['total'];
    $stats['pro_subs'] = $pdo->query("SELECT COUNT(*) as total FROM subscriptions WHERE package = 'Pro' AND status = 'Active'")->fetch()['total'];
    
    echo json_encode(["success" => true, "stats" => $stats]);
} else if ($user_id) {
    // Return receipts with enough info for PDF generation
    $stmt = $pdo->prepare("SELECT r.id, r.type, p.amount, p.date, s.type as sub_type, s.package FROM receipts r JOIN payments p ON r.payment_id = p.id JOIN subscriptions s ON p.subscription_id = s.id WHERE r.user_id = ? ORDER BY p.date DESC");
    $stmt->execute([$user_id]);
    echo json_encode(["success" => true, "receipts" => $stmt->fetchAll()]);
} else {
    echo json_encode(["success" => false]);
}
?>
