<?php
require_once 'backend/config.php';

try {
    // 1. Add quantity column to products table
    $pdo->exec("ALTER TABLE products ADD COLUMN quantity INT DEFAULT 30");

    // 2. Randomly seed products with quantities 20-50
    $stmt = $pdo->query("SELECT id FROM products");
    $products = $stmt->fetchAll();
    foreach ($products as $p) {
        $qty = rand(20, 50);
        $pdo->prepare("UPDATE products SET quantity = ? WHERE id = ?")->execute([$qty, $p['id']]);
    }

    echo json_encode(["success" => true, "message" => "Database migration completed: quantity column added and seeded."]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Migration failed: " . $e->getMessage()]);
}
?>
